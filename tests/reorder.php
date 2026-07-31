<?php
/**
 * Tests reorder_shift_position(): the ordering invariant, the self-repair of
 * drifted orders, and the all-or-nothing transaction around the rewrite.
 * Run with: php tests/reorder.php
 *
 * This helper had no test coverage at all — tests/art-piece-ordering.php is a
 * source-text test that never calls it — while being the ordering path behind
 * art_pieces, exhibits, collections, and platform_collections.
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

/**
 * Stands in for the PDO handle. Models rows as id => sort_order, and records
 * transaction calls so the all-or-nothing behaviour can be asserted.
 */
final class FakeDb extends PDO
{
    /** @var array<int, int> id => sort_order */
    public array $rows = [];

    public array $log = [];

    private bool $inTransaction = false;

    /** Throw on the Nth UPDATE (1-based), to test rollback. 0 = never. */
    public int $failOnUpdate = 0;

    public int $updateCount = 0;

    public function __construct() {}

    public function beginTransaction(): bool
    {
        if ($this->inTransaction) {
            throw new RuntimeException('nested beginTransaction — PDO would fatal here');
        }
        $this->inTransaction = true;
        $this->log[] = 'begin';
        return true;
    }

    public function commit(): bool
    {
        $this->inTransaction = false;
        $this->log[] = 'commit';
        return true;
    }

    public function rollBack(): bool
    {
        $this->inTransaction = false;
        $this->log[] = 'rollback';
        return true;
    }

    public function inTransaction(): bool
    {
        return $this->inTransaction;
    }

    /** Pretend a caller already owns a transaction. */
    public function forceInTransaction(): void
    {
        $this->inTransaction = true;
    }

    // Returns the fake statement rather than a PDOStatement; the helper only
    // ever calls execute()/fetchAll() on it.
    #[\ReturnTypeWillChange]
    public function prepare(string $query, array $options = [])
    {
        return new FakeStatement($this, $query);
    }
}

final class FakeStatement
{
    public function __construct(private FakeDb $db, private string $sql) {}

    public function execute(?array $params = null): bool
    {
        $params ??= [];

        if (str_starts_with($this->sql, 'SELECT id FROM')) {
            return true;
        }

        if (str_contains($this->sql, 'SET sort_order = ?')) {
            $this->db->updateCount++;
            if ($this->db->failOnUpdate > 0 && $this->db->updateCount === $this->db->failOnUpdate) {
                throw new RuntimeException('simulated write failure');
            }
            $this->db->rows[(int) $params[1]] = (int) $params[0];
            $this->db->log[] = 'update';
            return true;
        }

        throw new RuntimeException('Unhandled fake SQL: ' . $this->sql);
    }

    public function fetchAll(int $mode = PDO::FETCH_BOTH, mixed ...$args): array
    {
        // Mirrors "ORDER BY sort_order ASC, id ASC".
        $rows = $this->db->rows;
        $ids = array_keys($rows);
        usort($ids, static function (int $a, int $b) use ($rows): int {
            return [$rows[$a], $a] <=> [$rows[$b], $b];
        });
        return $ids;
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

require __DIR__ . '/../public/app/helpers/reorder.php';

/** Resets the fake table to ids 1..n with contiguous sort_order. */
function seed(int $count): void
{
    $rows = [];
    for ($i = 0; $i < $count; $i++) {
        $rows[$i + 1] = $i;
    }
    db()->rows = $rows;
    db()->log = [];
    db()->updateCount = 0;
    db()->failOnUpdate = 0;
}

/** Current ids in stored order. */
function orderedIds(): array
{
    $rows = db()->rows;
    $ids = array_keys($rows);
    usort($ids, static fn (int $a, int $b): int => [$rows[$a], $a] <=> [$rows[$b], $b]);
    return $ids;
}

function assertContiguous(string $context): void
{
    $values = array_values(db()->rows);
    sort($values);
    assert_same(range(0, count($values) - 1), $values, "{$context}: sort_order must be a contiguous 0..n-1 run");
}

// ---------------------------------------------------------------------------

test('moving to the first position reorders and stays contiguous', function () {
    seed(5);
    reorder_shift_position(4, 0, 'art_pieces');
    assert_same([4, 1, 2, 3, 5], orderedIds(), 'item 4 should lead');
    assertContiguous('move to first');
});

test('moving to a middle position reorders and stays contiguous', function () {
    seed(5);
    reorder_shift_position(1, 2, 'art_pieces');
    assert_same([2, 3, 1, 4, 5], orderedIds(), 'item 1 should sit third');
    assertContiguous('move to middle');
});

test('moving to the last position reorders and stays contiguous', function () {
    seed(5);
    reorder_shift_position(2, 4, 'art_pieces');
    assert_same([1, 3, 4, 5, 2], orderedIds(), 'item 2 should trail');
    assertContiguous('move to last');
});

test('moving to the position it already holds still renumbers (self-repair)', function () {
    seed(4);
    // Drift the stored order: gaps and a duplicate, same relative sequence.
    db()->rows = [1 => 0, 2 => 5, 3 => 5, 4 => 40];
    db()->log = [];

    reorder_shift_position(1, 0, 'art_pieces');

    assert_same([1, 2, 3, 4], orderedIds(), 'relative order preserved');
    assertContiguous('same-position self-repair');
});

test('an out-of-range position is clamped, not rejected', function () {
    seed(4);
    reorder_shift_position(1, 99, 'art_pieces');
    assert_same([2, 3, 4, 1], orderedIds(), 'clamped to last');
    assertContiguous('clamp high');

    seed(4);
    reorder_shift_position(4, -7, 'art_pieces');
    assert_same([4, 1, 2, 3], orderedIds(), 'clamped to first');
    assertContiguous('clamp low');
});

test('an unknown item writes nothing at all', function () {
    seed(3);
    $before = db()->rows;
    reorder_shift_position(999, 0, 'art_pieces');

    assert_same($before, db()->rows, 'rows must be untouched');
    assert_same([], db()->log, 'no transaction and no writes for an unknown item');
});

test('the rewrite runs inside one transaction and commits', function () {
    seed(4);
    reorder_shift_position(1, 3, 'art_pieces');

    $log = db()->log;
    assert_same('begin', $log[0], 'must open a transaction first');
    assert_same('commit', $log[count($log) - 1], 'must commit last');
    assert_same(1, count(array_filter($log, static fn (string $e): bool => $e === 'begin')), 'exactly one transaction');
    assert_same(4, count(array_filter($log, static fn (string $e): bool => $e === 'update')), 'every row rewritten');
});

test('a mid-rewrite failure rolls back and rethrows', function () {
    seed(5);
    db()->failOnUpdate = 3;

    $threw = false;
    try {
        reorder_shift_position(1, 4, 'art_pieces');
    } catch (Throwable $e) {
        $threw = true;
        assert_true(str_contains($e->getMessage(), 'simulated write failure'), 'the original error must propagate');
    }

    assert_true($threw, 'the failure must not be swallowed');
    assert_same('rollback', db()->log[count(db()->log) - 1], 'must roll back, not leave the order half-rewritten');
    assert_true(!db()->inTransaction(), 'no transaction may be left open');
});

test('a caller-owned transaction is joined, never nested', function () {
    seed(4);
    db()->forceInTransaction();
    db()->log = [];

    // FakeDb::beginTransaction() throws if called while already open, which is
    // what PDO would fatal on.
    reorder_shift_position(1, 2, 'art_pieces');

    assert_true(!in_array('begin', db()->log, true), 'must not open a nested transaction');
    assert_true(!in_array('commit', db()->log, true), 'must not commit a transaction it does not own');
    assert_true(db()->inTransaction(), "the caller's transaction must still be open");
    assertContiguous('inside a caller transaction');
});

echo "\n{$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
