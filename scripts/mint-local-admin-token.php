<?php

declare(strict_types=1);

/**
 * Mints a one-time admin sign-in link for a LOCAL deployment.
 *
 * OAuth callbacks are registered against one origin, so a second local
 * deployment on another port cannot sign in through a provider. This issues the
 * same magic-link token the app would email, without needing SMTP.
 *
 * Usage:
 *   php scripts/mint-local-admin-token.php [email] [port]
 *
 * Both arguments are optional. The email defaults to the first entry in
 * ADMIN_EMAILS; the port defaults to 8081, the testing deployment.
 *
 * It replaces a copy-paste one-liner that had four ways to fail silently:
 * an unsubstituted placeholder, `echo` adding a newline before hashing, a
 * mismatched database name, and bracketed-paste escape codes mangling the
 * command. Every one of those is now impossible or reported.
 *
 * SAFETY: refuses to run unless DB_HOST is local. Minting an admin session
 * against a remote database is never the intent here.
 */

$root = dirname(__DIR__);
chdir($root);

require_once $root . '/public/app/helpers/env.php';
ah_load_env_file($root . '/.env');

function mint_fail(string $message, string ...$hints): never
{
    fwrite(STDERR, $message . PHP_EOL);
    foreach ($hints as $hint) {
        fwrite(STDERR, '  ' . $hint . PHP_EOL);
    }
    exit(1);
}

// ── Safety: local databases only ─────────────────────────────────────────────
$dbHost = strtolower(trim((string) ah_env('DB_HOST')));
if (!in_array($dbHost, ['127.0.0.1', 'localhost', '::1'], true)) {
    mint_fail(
        'Refusing to mint an admin token against a non-local database (DB_HOST=' . ($dbHost ?: 'unset') . ').',
        'This helper is for local deployments only.',
        'Run it from the testing deployment folder, whose .env points at 127.0.0.1.'
    );
}

// ── Who ──────────────────────────────────────────────────────────────────────
$allowlistRaw = trim((string) ah_env('ADMIN_EMAILS'));
$allowlist = array_values(array_filter(array_map('trim', explode(',', $allowlistRaw))));
if ($allowlist === []) {
    mint_fail(
        'ADMIN_EMAILS is empty, so no address can sign in.',
        'Set it in this deployment\'s .env — NOT on the launch command.',
        'A process-environment value silently overrides .env for the life of the server.'
    );
}

// Warn when the value came from the process environment: it wins over .env, and
// a stale or placeholder value there produces "That account is not approved for
// admin access" against a perfectly correct .env.
$processAllowlist = getenv('ADMIN_EMAILS');
if (is_string($processAllowlist) && trim($processAllowlist) !== '' && trim($processAllowlist) !== $allowlistRaw) {
    fwrite(STDERR, 'Warning: ADMIN_EMAILS is being read from the process environment, which overrides .env.' . PHP_EOL);
}

require_once $root . '/public/app/helpers/magic-link.php';

$requested = $argv[1] ?? $allowlist[0];
$email = magic_link_normalize_email((string) $requested);
if ($email === '') {
    mint_fail('Not a valid email address: ' . (string) $requested);
}

// Mirrors oauth_allowed_identity(): case-insensitive membership. Checking here
// turns a confusing post-click rejection into an up-front error.
$allowedLower = array_map('strtolower', $allowlist);
if (!in_array($email, $allowedLower, true)) {
    mint_fail(
        $email . ' is not in ADMIN_EMAILS, so the link would be rejected after you click it.',
        'ADMIN_EMAILS currently lists: ' . implode(', ', $allowlist)
    );
}

$port = (int) ($argv[2] ?? 8081);
if ($port < 1024 || $port > 65535) {
    mint_fail('Invalid port: ' . (string) ($argv[2] ?? ''));
}

// ── Mint ─────────────────────────────────────────────────────────────────────
require_once $root . '/public/app/config/database.php';

$token = bin2hex(random_bytes(32));          // 64 lowercase hex, as validated on consume
$identifier = $email . '|admin';

try {
    db()->prepare('DELETE FROM verification_tokens WHERE identifier = ?')->execute([$identifier]);
    db()->prepare(
        'INSERT INTO verification_tokens (identifier, token, expires)
         VALUES (?, ?, DATE_ADD(NOW(3), INTERVAL 900 SECOND))'
    )->execute([$identifier, hash('sha256', $token)]);
} catch (Throwable $error) {
    mint_fail(
        'Could not write the token: ' . $error->getMessage(),
        'Confirm the database in this deployment\'s .env exists and has had scripts/setup-database.php run.'
    );
}

echo 'Signed-in link for ' . $email . ' on ' . ah_env('DB_NAME') . ' (valid 15 minutes, single use):' . PHP_EOL;
echo PHP_EOL;
echo 'http://127.0.0.1:' . $port . '/auth/email/verify?token=' . $token . '&context=admin' . PHP_EOL;
echo PHP_EOL;
echo 'If it is rejected, the server is almost certainly running with an ADMIN_EMAILS' . PHP_EOL;
echo 'process override. Relaunch it with: php scripts/serve-local.php ' . $port . PHP_EOL;
