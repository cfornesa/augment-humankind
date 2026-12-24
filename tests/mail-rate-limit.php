<?php
/**
 * S1F-08: the rate limit on the anonymous sign-in mail path.
 * Run with: php tests/mail-rate-limit.php
 *
 * Drives the same two calls the member and admin email routes make
 * (magic_link_rate_limited, then magic_link_issue) with an in-memory database
 * and a counting stand-in for the mail send. No mail leaves the process.
 *
 * rate_limit_table_exists() memoizes in a static, so the missing-table case
 * runs as a subprocess of this file.
 */

declare(strict_types=1);

$missingTable = getenv('MAIL_LIMIT_TEST_MODE') === 'missing-table';

final class FakeDb
{
    public array $buckets = [];
    public bool $tableExists = true;
    public bool $failLimitQueries = false;
    public int $lastInsertId = 0;

    public function prepare(string $sql): object
    {
        return new class ($this, $sql) {
            private int $affected = 0;

            public function __construct(private FakeDb $db, private string $sql)
            {
            }

            public function execute(array $params = []): bool
            {
                if (str_starts_with($this->sql, 'INSERT INTO request_rate_limits')) {
                    if ($this->db->failLimitQueries || !$this->db->tableExists) {
                        throw new RuntimeException('simulated database failure');
                    }
                    $key = $params[0] . '|' . $params[1] . '|' . $params[2];
                    $this->db->buckets[$key] = ($this->db->buckets[$key] ?? 0) + 1;
                    $this->affected = $this->db->buckets[$key] === 1 ? 1 : 2;
                    $this->db->lastInsertId = $this->db->buckets[$key];
                }
                return true;
            }

            public function fetchColumn(): mixed
            {
                return $this->db->tableExists ? 1 : false;
            }

            public function rowCount(): int
            {
                return $this->affected;
            }
        };
    }

    public function lastInsertId(): string
    {
        return (string) $this->lastInsertId;
    }
}

function db(): FakeDb
{
    static $db = null;
    return $db ??= new FakeDb();
}

// magic_link_issue sends nothing without a configured site address (S1F-09).
$_ENV['PUBLIC_SITE_URL'] = 'https://site.example';

$sent = [];
function app_send_mail(string $to, string $subject, string $body): bool
{
    global $sent;
    $sent[] = $to;
    return true;
}

require __DIR__ . '/../public/app/helpers/audit-log.php';
require __DIR__ . '/../public/app/helpers/rate-limit.php';
require __DIR__ . '/../public/app/helpers/magic-link.php';

/** One request as the sign-in routes handle it. Returns true if mail was sent. */
function request_link(string $email, string $ip, string $userAgent = 'browser', string $context = 'member'): bool
{
    global $sent;
    $_SERVER['REMOTE_ADDR'] = $ip;
    $_SERVER['HTTP_USER_AGENT'] = $userAgent;
    $before = count($sent);
    if (!magic_link_rate_limited($email)) {
        magic_link_issue($email, $context);
    }
    return count($sent) > $before;
}

$passed = 0;
$failed = 0;
function check(string $label, bool $ok): void
{
    global $passed, $failed;
    echo ($ok ? '  ✓ ' : '  ✗ ') . $label . "\n";
    $ok ? $passed++ : $failed++;
}

if ($missingTable) {
    db()->tableExists = false;
    check('missing store: sign-in request is refused without a send', !request_link('a@example.com', '192.0.2.1'));
    $default = rate_limit_consume('ai_process_text', 'x');
    check('missing store: the default (OAuth, AI) still allows', $default['allowed']);
    exit($failed > 0 ? 1 : 0);
}

check('first request from a fresh address reaches the send step', request_link('owner@example.com', '192.0.2.10'));

$count = 0;
for ($i = 0; $i < 25; $i++) {
    $count += (int) request_link("target{$i}@example.com", '192.0.2.20', "agent-{$i}", $i % 2 ? 'admin' : 'member');
}
check("per-visitor cap holds while user agent, address and context vary (10 of 25 sent, got {$count})", $count === 10);

$count = 0;
for ($i = 0; $i < 6; $i++) {
    $count += (int) request_link('same@example.com', "198.51.100.{$i}");
}
check("per-address cap stays at 3 across network addresses (got {$count})", $count === 3);

db()->failLimitQueries = true;
check('failing limit query: sign-in request is refused without a send', !request_link('b@example.com', '192.0.2.30'));
check('failing limit query: the default (OAuth, AI) still allows', rate_limit_consume('admin_oauth_start', 'x')['allowed']);
db()->failLimitQueries = false;

$_SERVER['REMOTE_ADDR'] = '192.0.2.40';
$_SERVER['HTTP_USER_AGENT'] = 'one';
$sharedBefore = rate_limit_subject_for_scope('admin_oauth_start');
$_SERVER['HTTP_USER_AGENT'] = 'two';
check('shared visitor key (OAuth, AI) is unchanged', $sharedBefore !== rate_limit_subject_for_scope('admin_oauth_start'));

passthru('MAIL_LIMIT_TEST_MODE=missing-table ' . escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__), $exitCode);
check('missing-store subprocess passed', $exitCode === 0);

echo "\n{$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
