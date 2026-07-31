<?php

declare(strict_types=1);

require_once __DIR__ . '/../scripts/serve-local.php';

$passed = 0;
$failed = 0;

function test(string $label, callable $fn): void
{
    global $passed, $failed;
    try {
        $fn();
        echo "  ✓ {$label}\n";
        $passed++;
    } catch (Throwable $error) {
        echo "  ✗ {$label}: {$error->getMessage()}\n";
        $failed++;
    }
}

function assert_same(mixed $actual, mixed $expected, string $message): void
{
    if ($actual !== $expected) {
        throw new RuntimeException($message);
    }
}

echo "=== serve-local ===\n";

test('detects every DB process override, including an empty password', function (): void {
    assert_same(
        serve_local_database_overrides(['DB_HOST' => '127.0.0.1', 'DB_PASS' => '', 'UNRELATED' => 'yes']),
        ['DB_HOST', 'DB_PASS'],
        'Expected DB overrides only.'
    );
});

test('recognizes literal IP hosts without a DNS lookup', function (): void {
    assert_same(serve_local_hostname_resolves('127.0.0.1'), true, 'Expected an IPv4 literal to be accepted.');
});

test('labels authentication failures without exposing credentials', function (): void {
    $message = serve_local_pdo_diagnostic(new PDOException('sensitive connection details', 1045));
    assert_same($message, 'Database authentication failed. Verify the credentials in the root .env against Hostinger.', 'Expected authentication guidance.');
    if (str_contains($message, 'sensitive')) {
        throw new RuntimeException('Raw PDO details must not be exposed.');
    }
});

test('labels connection failures without exposing raw PDO details', function (): void {
    $message = serve_local_pdo_diagnostic(new PDOException('sensitive connection details', 2002));
    assert_same($message, 'The database connection failed. Verify the Hostinger host, port, and TLS requirements in the root .env.', 'Expected connection guidance.');
});

test('builds the documented PHP server command', function (): void {
    $command = serve_local_server_command('/usr/local/bin/php', '/project');
    assert_same($command, "'/usr/local/bin/php' -S 127.0.0.1:8080 -t '/project/public' '/project/public/index.php'", 'Unexpected PHP server command.');
});

test('serves an explicit port when one is given', function (): void {
    $command = serve_local_server_command('/usr/local/bin/php', '/project', 8081);
    assert_same($command, "'/usr/local/bin/php' -S 127.0.0.1:8081 -t '/project/public' '/project/public/index.php'", 'Expected the requested port.');
});

test('no port argument means the main deployment on 8080', function (): void {
    assert_same(serve_local_port_from_argv(['scripts/serve-local.php']), 8080, 'Expected the default port.');
    assert_same(serve_local_port_from_argv(['scripts/serve-local.php', '  ']), 8080, 'Blank should fall back to the default.');
});

test('accepts a valid alternate port', function (): void {
    assert_same(serve_local_port_from_argv(['scripts/serve-local.php', '8081']), 8081, 'Expected 8081.');
    assert_same(serve_local_port_from_argv(['scripts/serve-local.php', ' 9000 ']), 9000, 'Surrounding space should be tolerated.');
});

test('rejects an unusable port rather than silently serving 8080', function (): void {
    // Serving the wrong port silently is the failure mode worth preventing:
    // it would put the testing deployment on the public deployment's port.
    foreach (['80', '0', '65536', 'abc', '8081x', '-1', '80.5'] as $bad) {
        assert_same(serve_local_port_from_argv(['scripts/serve-local.php', $bad]), null, "Expected {$bad} to be rejected.");
    }
});

test('a blank password is fine on a local host — passwordless root is normal there', function (): void {
    $local = ['DB_HOST' => '127.0.0.1', 'DB_NAME' => 'ah_test', 'DB_USER' => 'root', 'DB_PASS' => ''];
    assert_same(serve_local_missing_database_settings($local), [], 'A local passwordless database is a valid setup.');

    unset($local['DB_PASS']);
    assert_same(serve_local_missing_database_settings($local), [], 'An absent DB_PASS is equally fine locally.');
});

test('a blank password is still rejected on a remote host', function (): void {
    // This is where the check earns its keep: against Hostinger a blank
    // password means the value was never filled in.
    assert_same(
        serve_local_missing_database_settings(['DB_HOST' => 'srv1819.hstgr.io', 'DB_NAME' => 'live', 'DB_USER' => 'u1', 'DB_PASS' => '']),
        ['DB_PASS'],
        'Expected a remote host to require a password.'
    );
});

test('reports every genuinely missing setting, local or not', function (): void {
    assert_same(
        serve_local_missing_database_settings(['DB_HOST' => '127.0.0.1', 'DB_NAME' => '', 'DB_USER' => '  ']),
        ['DB_NAME', 'DB_USER'],
        'Blank and whitespace-only values are both missing.'
    );
    assert_same(
        serve_local_missing_database_settings([]),
        ['DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASS'],
        'An empty host is not local, so the password is required too.'
    );
});

test('an exported .env does not count as a DB override', function (): void {
    // The real report: `set -a && . ./.env` exports every key, and the launcher
    // then refused to start while protecting against nothing.
    $env  = ['DB_HOST' => 'srv1819.hstgr.io', 'DB_NAME' => 'live', 'DB_USER' => 'u1', 'DB_PASS' => 'p'];
    $file = ['DB_HOST' => 'srv1819.hstgr.io', 'DB_NAME' => 'live', 'DB_USER' => 'u1', 'DB_PASS' => 'p'];
    assert_same(serve_local_database_overrides($env, $file), [], 'Identical values override nothing.');

    $file['DB_PASS'] = ' p ';
    assert_same(serve_local_database_overrides($env, $file), [], 'Surrounding space is not a difference.');
});

test('a genuine DB override is still refused', function (): void {
    $env  = ['DB_HOST' => '127.0.0.1', 'DB_NAME' => 'scratch'];
    $file = ['DB_HOST' => 'srv1819.hstgr.io', 'DB_NAME' => 'live'];
    assert_same(serve_local_database_overrides($env, $file), ['DB_HOST', 'DB_NAME'], 'A differing value must be refused.');

    // A key absent from .env cannot be compared, so it counts as an override.
    assert_same(serve_local_database_overrides(['DB_PORT' => '3307'], []), ['DB_PORT'], 'Unknown-to-.env values are overrides.');
});

test('says nothing when ADMIN_EMAILS is not in the process environment', function (): void {
    assert_same(serve_local_admin_email_warnings(null, 'me@example.com'), [], 'Expected no warning.');
    assert_same(serve_local_admin_email_warnings('', 'me@example.com'), [], 'An empty override is not an override.');
    assert_same(serve_local_admin_email_warnings('   ', 'me@example.com'), [], 'Whitespace is not an override.');
});

test('warns, and names the conflict, when the process environment overrides .env', function (): void {
    // The real failure: a server launched with the placeholder rejected the
    // address sitting in .env, saying only "not approved for admin access".
    $lines = serve_local_admin_email_warnings('YOUR_EMAIL', 'real@example.com');
    assert_same(count($lines), 3, 'Expected the warning, the conflict, and the fix.');
    if (!str_contains($lines[0], 'process environment')) {
        throw new RuntimeException('Expected the first line to name the source.');
    }
    if (!str_contains($lines[1], 'overrides the .env value')) {
        throw new RuntimeException('Expected the conflict to be spelled out.');
    }
    if (!str_contains($lines[2], 'without the ADMIN_EMAILS= prefix')) {
        throw new RuntimeException('Expected the remedy to be stated.');
    }
});

test('stays silent when the process value merely duplicates .env', function (): void {
    // Sourcing .env into a shell exports every key. Warning then would fire on
    // every normal launch and train the reader to ignore it.
    assert_same(serve_local_admin_email_warnings('same@example.com', 'same@example.com'), [], 'Identical values override nothing.');
    assert_same(serve_local_admin_email_warnings(' same@example.com ', 'same@example.com'), [], 'Surrounding space is not a difference.');
});

test('masks addresses so a warning never logs a full email', function (): void {
    assert_same(serve_local_mask_emails('alice@example.com'), 'a***@example.com', 'Expected the local part masked.');
    assert_same(serve_local_mask_emails('a@x.io, bob@y.org'), 'a***@x.io, b***@y.org', 'Expected each entry masked.');
    assert_same(serve_local_mask_emails('YOUR_EMAIL'), 'Y***', 'A value with no @ is still masked.');
    assert_same(serve_local_mask_emails(''), '(empty)', 'Expected an explicit empty marker.');
});

test('reads a .env value directly, ignoring process-environment precedence', function (): void {
    $path = tempnam(sys_get_temp_dir(), 'serve-local-env');
    file_put_contents($path, "# comment\nADMIN_EMAILS=\"quoted@example.com\"\nDB_NAME=plain\nMALFORMED\n");
    try {
        assert_same(serve_local_env_file_value($path, 'ADMIN_EMAILS'), 'quoted@example.com', 'Outer quotes should be stripped.');
        assert_same(serve_local_env_file_value($path, 'DB_NAME'), 'plain', 'Expected the plain value.');
        assert_same(serve_local_env_file_value($path, 'ABSENT'), null, 'A missing key is null.');
    } finally {
        @unlink($path);
    }
    assert_same(serve_local_env_file_value('/nonexistent/.env', 'ADMIN_EMAILS'), null, 'An unreadable file is null, not an error.');
});

test('recognizes local database hosts, so the live-write warning is accurate', function (): void {
    foreach (['127.0.0.1', 'localhost', 'LOCALHOST', '::1', ' 127.0.0.1 '] as $local) {
        assert_same(serve_local_host_is_local($local), true, "Expected {$local} to be local.");
    }
    foreach (['srv1819.hstgr.io', 'db.example.com', '10.0.0.5'] as $remote) {
        assert_same(serve_local_host_is_local($remote), false, "Expected {$remote} to be treated as remote.");
    }
});

echo "\nPassed: {$passed}\n";
exit($failed === 0 ? 0 : 1);
