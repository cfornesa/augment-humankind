<?php

declare(strict_types=1);

/**
 * The canonical local development launcher.
 *
 * It deliberately targets the root .env database and refuses DB_* process
 * overrides that DISAGREE with it. That keeps normal local work on one
 * explicit, verified backend, without punishing a shell that merely has .env
 * exported into it.
 *
 * Usage: php scripts/serve-local.php [port]
 *
 * The port defaults to 8080 — the main/public deployment, and the port the
 * OAuth apps' callbacks are registered against. A second deployment (see
 * scripts/sync-test-deployment.sh) runs the SAME script from its own folder
 * with its own .env, e.g. `php scripts/serve-local.php 8081`. The DB_* override
 * refusal below applies in both: each folder's backend comes from that folder's
 * .env, never from a conflicting environment value.
 */

const SERVE_LOCAL_DEFAULT_PORT = 8080;

const SERVE_LOCAL_DATABASE_KEYS = [
    'DB_HOST',
    'DB_NAME',
    'DB_USER',
    'DB_PASS',
    'DB_PORT',
    'DB_SSL',
];

/**
 * Which DB_* values in the process environment would actually point this
 * server somewhere other than its .env says.
 *
 * A value identical to .env overrides nothing, so it must not be refused.
 * Sourcing .env into a shell — `set -a && . ./.env` — exports every key for the
 * rest of that terminal's life, and blocking the launcher afterwards makes it
 * look broken while protecting against nothing. Only a genuine difference is
 * dangerous, because only that silently redirects the server to another
 * database.
 *
 * @param  array<string, string> $environment process values, keyed by name
 * @param  array<string, string> $fileValues  the same keys as read from .env
 * @return string[] keys whose process value differs from .env
 */
function serve_local_database_overrides(array $environment, array $fileValues = []): array
{
    $overrides = [];
    foreach (SERVE_LOCAL_DATABASE_KEYS as $key) {
        if (!array_key_exists($key, $environment)) {
            continue;
        }
        if (array_key_exists($key, $fileValues) && trim($fileValues[$key]) === trim($environment[$key])) {
            continue;
        }
        $overrides[] = $key;
    }
    return $overrides;
}

/**
 * Which required database settings are blank.
 *
 * DB_PASS is deliberately NOT required for a local host. A passwordless `root`
 * is the ordinary macOS/Homebrew MySQL setup, and a testing deployment pointed
 * at 127.0.0.1 legitimately runs that way. On a remote host a blank password
 * means the value was never filled in, so it is still required there — which is
 * where the check actually earns its keep.
 *
 * @param  array<string, string>|null $env Injectable for tests; reads the
 *                                         process/.env values when null.
 * @return string[]
 */
function serve_local_missing_database_settings(?array $env = null): array
{
    $read = static function (string $key) use ($env): string {
        if ($env !== null) {
            return (string) ($env[$key] ?? '');
        }
        $value = $_ENV[$key] ?? getenv($key);
        return is_string($value) ? $value : '';
    };

    $required = ['DB_HOST', 'DB_NAME', 'DB_USER'];
    if (!serve_local_host_is_local($read('DB_HOST'))) {
        $required[] = 'DB_PASS';
    }

    $missing = [];
    foreach ($required as $key) {
        if (trim($read($key)) === '') {
            $missing[] = $key;
        }
    }
    return $missing;
}

/**
 * Whether the configured database lives on this machine. Used only to pick the
 * right warning — a local backend does not carry production write risk.
 */
function serve_local_host_is_local(string $host): bool
{
    $host = strtolower(trim($host));
    return in_array($host, ['127.0.0.1', '::1', 'localhost'], true);
}

function serve_local_hostname_resolves(string $host): bool
{
    if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
        return true;
    }

    return gethostbyname($host) !== $host;
}

function serve_local_pdo_diagnostic(PDOException $error): string
{
    return match ((int) $error->getCode()) {
        1045 => 'Database authentication failed. Verify the credentials in the root .env against Hostinger.',
        1049 => 'The configured database was not found. Verify DB_NAME in the root .env against Hostinger.',
        2002, 2003 => 'The database connection failed. Verify the Hostinger host, port, and TLS requirements in the root .env.',
        default => 'The database connection failed. Verify the root .env against Hostinger; credentials are not shown.',
    };
}

function serve_local_server_command(string $phpBinary, string $root, int $port = SERVE_LOCAL_DEFAULT_PORT): string
{
    return implode(' ', [
        escapeshellarg($phpBinary),
        '-S',
        '127.0.0.1:' . $port,
        '-t',
        escapeshellarg($root . '/public'),
        escapeshellarg($root . '/public/index.php'),
    ]);
}

/**
 * Reads the optional port argument. Returns null when the value is present but
 * unusable, so the caller can fail loudly rather than silently serving 8080.
 *
 * @param string[] $argv
 */
function serve_local_port_from_argv(array $argv): ?int
{
    $raw = $argv[1] ?? null;
    if ($raw === null || trim((string) $raw) === '') {
        return SERVE_LOCAL_DEFAULT_PORT;
    }

    $raw = trim((string) $raw);
    if (preg_match('/^\d+$/', $raw) !== 1) {
        return null;
    }

    $port = (int) $raw;
    // Below 1024 needs root; above 65535 is not a port.
    return ($port >= 1024 && $port <= 65535) ? $port : null;
}

/**
 * Masks an email list so a warning can name the value without logging the
 * whole address.
 */
function serve_local_mask_emails(string $value): string
{
    $parts = array_map(static function (string $email): string {
        $email = trim($email);
        if ($email === '') {
            return '(empty)';
        }
        if (!str_contains($email, '@')) {
            return substr($email, 0, 1) . '***';
        }
        [$local, $domain] = explode('@', $email, 2);
        return substr($local, 0, 1) . '***@' . $domain;
    }, explode(',', $value));

    return implode(', ', $parts);
}

/**
 * Reads one key straight out of a .env file, bypassing the process-environment
 * precedence in ah_load_env_file(). Needed to report what .env *says* when the
 * process environment has already won.
 */
function serve_local_env_file_value(string $path, string $key): ?string
{
    if (!is_readable($path)) {
        return null;
    }
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }
        [$name, $value] = explode('=', $line, 2);
        if (trim($name) !== $key) {
            continue;
        }
        $value = trim($value);
        if (
            (str_starts_with($value, '"') && str_ends_with($value, '"')) ||
            (str_starts_with($value, "'") && str_ends_with($value, "'"))
        ) {
            $value = substr($value, 1, -1);
        }
        return $value;
    }
    return null;
}

/**
 * ADMIN_EMAILS in the process environment silently beats the .env value, since
 * env.php gives the process environment precedence. That produced a genuinely
 * confusing failure: a server launched with a placeholder
 * (`ADMIN_EMAILS='YOUR_EMAIL' php -S …`) rejected the real address sitting in
 * .env with nothing but "That account is not approved for admin access."
 *
 * Warn rather than refuse — unlike DB_*, a mismatch here is confusing, not
 * dangerous, and someone may deliberately want a one-off allowlist.
 *
 * @return string[] warning lines, empty when there is nothing to say
 */
function serve_local_admin_email_warnings(?string $processValue, string $effectiveValue): array
{
    if ($processValue === null || trim($processValue) === '') {
        return [];
    }

    // Identical to .env overrides nothing. Sourcing .env into a shell exports
    // every key, so warning here would fire on every normal launch afterwards
    // and train the reader to ignore it.
    if (trim($processValue) === trim($effectiveValue)) {
        return [];
    }

    return [
        'Warning: ADMIN_EMAILS came from the process environment, not .env: ' . serve_local_mask_emails($processValue),
        'It overrides the .env value (' . serve_local_mask_emails($effectiveValue) . '), so admin sign-in will use the process value.',
        'Relaunch without the ADMIN_EMAILS= prefix to use .env instead.',
    ];
}

function serve_local_main(): int
{
    $root = dirname(__DIR__);
    chdir($root);

    // Captured before .env loads, because ah_load_env_file() copies the process
    // value into $_ENV and the distinction is then invisible.
    $adminEmailsFromProcess = getenv('ADMIN_EMAILS');
    $adminEmailsFromProcess = $adminEmailsFromProcess === false ? null : $adminEmailsFromProcess;

    $port = serve_local_port_from_argv($_SERVER['argv'] ?? []);
    if ($port === null) {
        fwrite(STDERR, 'Invalid port. Usage: php scripts/serve-local.php [port]  (1024-65535, default ' . SERVE_LOCAL_DEFAULT_PORT . ')' . PHP_EOL);
        return 1;
    }

    $environment = [];
    $fileValues = [];
    foreach (SERVE_LOCAL_DATABASE_KEYS as $key) {
        $value = getenv($key);
        if ($value !== false) {
            $environment[$key] = $value;
        }
        // Read .env directly, before ah_load_env_file() folds the process value
        // into $_ENV and the two become indistinguishable.
        $fromFile = serve_local_env_file_value($root . '/.env', $key);
        if ($fromFile !== null) {
            $fileValues[$key] = $fromFile;
        }
    }
    $overrides = serve_local_database_overrides($environment, $fileValues);
    if ($overrides !== []) {
        fwrite(STDERR, 'Refusing DB_* process overrides that disagree with the root .env: ' . implode(', ', $overrides) . PHP_EOL);
        fwrite(STDERR, 'Those would silently point this server at a different database. Either unset them' . PHP_EOL);
        fwrite(STDERR, 'in this shell, or update the root .env to match.' . PHP_EOL);
        return 1;
    }

    require_once $root . '/public/app/helpers/env.php';
    ah_load_env_file($root . '/.env');

    foreach (serve_local_admin_email_warnings(
        $adminEmailsFromProcess,
        (string) (serve_local_env_file_value($root . '/.env', 'ADMIN_EMAILS') ?? '')
    ) as $line) {
        fwrite(STDERR, $line . PHP_EOL);
    }

    $missing = serve_local_missing_database_settings();
    if ($missing !== []) {
        fwrite(STDERR, 'The root .env is missing required database settings: ' . implode(', ', $missing) . PHP_EOL);
        return 1;
    }

    $host = (string) $_ENV['DB_HOST'];
    if (!serve_local_hostname_resolves($host)) {
        fwrite(STDERR, 'The configured database hostname does not resolve from this Mac.' . PHP_EOL);
        fwrite(STDERR, 'Check Hostinger for the current database host, port, and TLS requirements, then update the root .env.' . PHP_EOL);
        return 1;
    }

    require_once $root . '/public/app/config/database.php';
    try {
        $pdo = db();
        $pdo->query('SELECT 1')->fetchColumn();
        $connectedDatabase = $pdo->query('SELECT DATABASE()')->fetchColumn();
        if (!is_string($connectedDatabase) || $connectedDatabase !== $_ENV['DB_NAME']) {
            throw new RuntimeException('The connected database does not match DB_NAME.');
        }
    } catch (PDOException $error) {
        fwrite(STDERR, serve_local_pdo_diagnostic($error) . PHP_EOL);
        return 1;
    } catch (Throwable $error) {
        fwrite(STDERR, 'Live database preflight failed: ' . $error->getMessage() . PHP_EOL);
        return 1;
    }

    echo 'Database preflight passed for ' . $_ENV['DB_NAME'] . ' on ' . $host . '.' . PHP_EOL;
    if (serve_local_host_is_local($host)) {
        echo 'This is a local database, so writes stay on this Mac.' . PHP_EOL;
    } else {
        echo 'Warning: this local server has normal production write capability through the configured live database.' . PHP_EOL;
    }
    echo 'Serving http://127.0.0.1:' . $port . ' (Ctrl-C to stop).' . PHP_EOL;

    passthru(serve_local_server_command(PHP_BINARY, $root, $port), $exitCode);
    return (int) $exitCode;
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    exit(serve_local_main());
}
