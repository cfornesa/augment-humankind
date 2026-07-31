<?php
/**
 * Tests the request rate limiter: window bucketing, the allow/deny verdict
 * boundary, retry_after, and both fail-open paths.
 * Run with: php tests/rate-limit.php
 *
 * The limiter is fail-open by design — a database problem must never lock a
 * visitor out — so the fail-open assertions here are load-bearing, not
 * defensive extras.
 *
 * rate_limit_table_exists() memoizes in a static, so one process can only
 * exercise one branch of it. The table-missing case runs as a subprocess of
 * this file under RATE_LIMIT_TEST_MODE=missing-table.
 */

declare(strict_types=1);

$passed = 0;
$failed = 0;

function test(string $label, callable $fn): void {
    global $passed, $failed;
    try {
        $fn();
        echo "  ✓ {$label}\n";
        $passed++;
    } catch (Throwable $e) {
        echo "  ✗ {$label}: {$e->getMessage()}\n";
        $failed++;
    }
}

function assert_true(bool $cond, string $msg): void {
    if (!$cond) {
        throw new RuntimeException($msg);
    }
}

function assert_same(mixed $expected, mixed $actual, string $msg): void {
    if ($expected !== $actual) {
        throw new RuntimeException($msg . ' — expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
    }
}

$mode = getenv('RATE_LIMIT_TEST_MODE') ?: 'default';

/**
 * Minimal stand-in for the PDO handle, backed by an in-memory bucket table.
 * Only the three statements rate-limit.php issues are understood; anything
 * else throws, so a future query cannot pass silently untested.
 */
final class FakeDb
{
    /** @var array<string, array{request_count: int, last_request_at: string}> */
    public array $buckets = [];

    public bool $tableExists = true;

    /** Forces the next statement to throw, for the fail-open path. */
    public bool $throwOnNextStatement = false;

    public int $deletedRows = 0;

    /** How many DELETE statements have been issued, for the cron-move check. */
    public int $deleteCalls = 0;

    /** Every statement executed this run, for round-trip counting. */
    public int $statementCount = 0;

    /**
     * Mirrors MySQL's per-connection LAST_INSERT_ID().
     *
     * On a fresh insert it is the new row's AUTO_INCREMENT id; on an update
     * using the LAST_INSERT_ID(expr) form it is that expression's value. The
     * distinction is the whole point of the branch under test, so the fake
     * models it rather than always returning the count.
     */
    public int $lastInsertId = 0;

    /** Next AUTO_INCREMENT value, deliberately far from any plausible count. */
    public int $nextRowId = 5000;

    public function prepare(string $sql): FakeStatement
    {
        return new FakeStatement($this, $sql);
    }

    public function lastInsertId(): string
    {
        return (string) $this->lastInsertId;
    }
}

final class FakeStatement
{
    private mixed $column = false;

    private int $affected = 0;

    public function __construct(private FakeDb $db, private string $sql)
    {
    }

    /** @param array<int, mixed> $params */
    public function execute(array $params = []): bool
    {
        if ($this->db->throwOnNextStatement) {
            $this->db->throwOnNextStatement = false;
            throw new RuntimeException('simulated database failure');
        }

        $this->db->statementCount++;

        if (str_contains($this->sql, 'INFORMATION_SCHEMA.TABLES')) {
            $this->column = $this->db->tableExists ? 1 : false;
            return true;
        }

        if (str_starts_with($this->sql, 'DELETE FROM request_rate_limits')) {
            $this->db->deleteCalls++;
            $this->affected = $this->db->deletedRows;
            return true;
        }

        if (str_starts_with($this->sql, 'INSERT INTO request_rate_limits')) {
            $key = $params[0] . '|' . $params[1] . '|' . $params[2];
            $usesLastInsertId = str_contains($this->sql, 'LAST_INSERT_ID(request_count + 1)');

            if (isset($this->db->buckets[$key])) {
                $this->db->buckets[$key]['request_count']++;
                $this->db->buckets[$key]['last_request_at'] = (string) $params[4];
                // MySQL reports 2 affected rows for the update branch.
                $this->affected = 2;
                if ($usesLastInsertId) {
                    $this->db->lastInsertId = $this->db->buckets[$key]['request_count'];
                }
            } else {
                $this->db->buckets[$key] = [
                    'request_count' => 1,
                    'last_request_at' => (string) $params[4],
                ];
                // Fresh insert: 1 affected row, and the insert id is the new
                // row's AUTO_INCREMENT value — emphatically not the count.
                $this->affected = 1;
                $this->db->lastInsertId = $this->db->nextRowId++;
            }
            return true;
        }

        if (str_starts_with($this->sql, 'SELECT request_count FROM request_rate_limits')) {
            $key = $params[0] . '|' . $params[1] . '|' . $params[2];
            $this->column = $this->db->buckets[$key]['request_count'] ?? false;
            return true;
        }

        throw new RuntimeException('Unhandled fake SQL: ' . $this->sql);
    }

    public function fetchColumn(): mixed
    {
        return $this->column;
    }

    public function rowCount(): int
    {
        return $this->affected;
    }
}

function db(): FakeDb
{
    static $db = null;
    if ($db === null) {
        $db = new FakeDb();
    }
    return $db;
}

if ($mode === 'missing-table') {
    db()->tableExists = false;
}

require __DIR__ . '/../public/app/helpers/rate-limit.php';

// ---------------------------------------------------------------------------
// Subprocess branch: the table-missing fail-open path only.
// ---------------------------------------------------------------------------

if ($mode === 'missing-table') {
    test('missing table fails open with a zero count', function () {
        $result = rate_limit_consume('contact_submit', 'subject-a');
        assert_same(true, $result['allowed'], 'must allow when the table is absent');
        assert_same(0, $result['request_count'], 'count is zero when unrecorded');
        assert_same(0, $result['retry_after'], 'no retry hint when allowed');
        assert_same(5, $result['max_requests'], 'rule still reported');
        assert_true(db()->buckets === [], 'no bucket written when the table is absent');
    });

    test('missing table makes the prune a no-op', function () {
        assert_same(0, rate_limit_prune_expired(), 'prune returns zero, does not throw');
    });

    echo "\n{$passed} passed, {$failed} failed\n";
    exit($failed > 0 ? 1 : 0);
}

// ---------------------------------------------------------------------------
// Main run: the table-present paths.
// ---------------------------------------------------------------------------

test('rules resolve per scope, with a default arm', function () {
    assert_same(
        ['max_requests' => 5, 'window_seconds' => 3600],
        rate_limit_rule('contact_submit'),
        'contact_submit rule'
    );
    assert_same(
        ['max_requests' => 4, 'window_seconds' => 900],
        rate_limit_rule('ai_generate_piece'),
        'ai_generate_piece rule'
    );
    assert_same(
        ['max_requests' => 10, 'window_seconds' => 300],
        rate_limit_rule('no_such_scope_defined'),
        'unknown scope falls back to the default arm'
    );
});

test('a first request returns the full result shape', function () {
    $result = rate_limit_consume('contact_submit', 'shape-subject');

    assert_same(
        ['allowed', 'scope', 'subject_hash', 'request_count', 'max_requests', 'window_seconds', 'retry_after'],
        array_keys($result),
        'result keys and order'
    );
    assert_same(true, $result['allowed'], 'first request allowed');
    assert_same('contact_submit', $result['scope'], 'scope echoed back');
    assert_same('shape-subject', $result['subject_hash'], 'subject echoed back');
    assert_same(1, $result['request_count'], 'count is post-increment');
    assert_same(5, $result['max_requests'], 'max from the rule');
    assert_same(3600, $result['window_seconds'], 'window from the rule');
    assert_same(0, $result['retry_after'], 'no retry hint while allowed');
});

test('the verdict boundary is count <= max, on the post-increment count', function () {
    // contact_submit allows 5. The count is read back *after* incrementing,
    // so calls 1..5 are allowed and the 6th is the first denial.
    $subject = 'boundary-subject';
    for ($i = 1; $i <= 5; $i++) {
        $result = rate_limit_consume('contact_submit', $subject);
        assert_same($i, $result['request_count'], "call {$i} counts as {$i}");
        assert_same(true, $result['allowed'], "call {$i} of 5 must be allowed");
        assert_same(0, $result['retry_after'], "call {$i} carries no retry hint");
    }

    $denied = rate_limit_consume('contact_submit', $subject);
    assert_same(6, $denied['request_count'], 'sixth call counts as 6');
    assert_same(false, $denied['allowed'], 'sixth call must be denied');
    assert_true($denied['retry_after'] > 0, 'a denial must carry a retry hint');
    assert_true($denied['retry_after'] <= 3600, 'retry hint cannot exceed the window');
});

test('a consume costs one statement, not two', function () {
    // The count comes back from the upsert itself; there is no follow-up
    // SELECT. This fails if the read-back is ever reinstated.
    db()->statementCount = 0;
    rate_limit_consume('contact_submit', 'round-trip-subject');
    assert_same(1, db()->statementCount, 'first consume issues exactly one statement');

    db()->statementCount = 0;
    rate_limit_consume('contact_submit', 'round-trip-subject');
    assert_same(1, db()->statementCount, 'repeat consume issues exactly one statement');
});

test('the insert branch does not mistake the row id for the count', function () {
    // On a fresh insert MySQL's LAST_INSERT_ID() holds the new row's
    // AUTO_INCREMENT id. The fake returns 5000+, so reading it here instead
    // of using 1 would produce an absurd count and an immediate denial.
    $before = db()->nextRowId;
    $result = rate_limit_consume('ai_generate_piece', 'insert-branch-subject');

    assert_same(1, $result['request_count'], 'a first request counts as 1, not the row id');
    assert_same(true, $result['allowed'], 'a first request is allowed');
    assert_true(db()->nextRowId === $before + 1, 'the fake did allocate a row id');
    assert_true(db()->lastInsertId >= 5000, 'and the insert id is the row id, not the count');
});

test('the update branch reads the count from the upsert', function () {
    $subject = 'update-branch-subject';
    rate_limit_consume('ai_refine_piece', $subject);          // insert
    $second = rate_limit_consume('ai_refine_piece', $subject); // update
    $third = rate_limit_consume('ai_refine_piece', $subject);  // update

    assert_same(2, $second['request_count'], 'second consume counts as 2');
    assert_same(3, $third['request_count'], 'third consume counts as 3');
    assert_same(3, db()->lastInsertId, 'the update branch stashes the count in the insert id');
});

test('subjects and scopes are counted independently', function () {
    $a = rate_limit_consume('magic_link_email', 'subject-one');
    $b = rate_limit_consume('magic_link_email', 'subject-two');
    assert_same(1, $a['request_count'], 'first subject starts at 1');
    assert_same(1, $b['request_count'], 'second subject starts at 1, not 2');

    $other = rate_limit_consume('contact_submit', 'subject-one');
    assert_same(1, $other['request_count'], 'a different scope has its own bucket');
});

test('the bucket key is the floored window start', function () {
    $subject = 'window-subject';
    rate_limit_consume('magic_link_email', $subject);

    // magic_link_email uses a 900s window.
    $expectedStart = gmdate('Y-m-d H:i:s', (int) (floor(time() / 900) * 900));
    $key = 'magic_link_email|' . $subject . '|' . $expectedStart;
    assert_true(isset(db()->buckets[$key]), 'bucket keyed on the floored window start');
});

test('a database failure fails open rather than denying', function () {
    db()->throwOnNextStatement = true;
    $result = rate_limit_consume('contact_submit', 'failure-subject');

    assert_same(true, $result['allowed'], 'a broken database must not lock visitors out');
    assert_same(0, $result['request_count'], 'count is zero when it could not be read');
    assert_same(0, $result['retry_after'], 'no retry hint on the fail-open path');
    assert_same(5, $result['max_requests'], 'rule still reported on the fail-open path');
});

test('consuming issues no cleanup DELETE', function () {
    // The prune moved to cron; a visitor request must not pay for it. This
    // fails if the DELETE is ever put back into rate_limit_consume().
    db()->deleteCalls = 0;
    $result = rate_limit_consume('contact_submit', 'no-cleanup-subject');
    assert_same(true, $result['allowed'], 'consume still works');
    assert_same(0, db()->deleteCalls, 'consume must issue no DELETE');
});

test('the prune reports the rows it removed', function () {
    db()->deleteCalls = 0;
    db()->deletedRows = 7;
    assert_same(7, rate_limit_prune_expired(), 'prune returns the affected row count');
    assert_same(1, db()->deleteCalls, 'the prune is where the DELETE now lives');
});

test('a prune failure fails open', function () {
    db()->throwOnNextStatement = true;
    assert_same(0, rate_limit_prune_expired(), 'prune swallows failures and returns zero');
});

// ---------------------------------------------------------------------------
// Subprocess: the table-missing branch, which this process cannot reach.
// ---------------------------------------------------------------------------

echo "\n  — missing-table branch (subprocess) —\n";
$command = 'RATE_LIMIT_TEST_MODE=missing-table ' . escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__);
exec($command, $lines, $exitCode);
foreach ($lines as $line) {
    if (trim($line) === '' || str_contains($line, 'passed,')) {
        continue;
    }
    echo $line . "\n";
    if (str_contains($line, '✓')) {
        $passed++;
    } elseif (str_contains($line, '✗')) {
        $failed++;
    }
}
if ($exitCode !== 0 && $lines === []) {
    echo "  ✗ missing-table subprocess did not run\n";
    $failed++;
}

echo "\n{$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
