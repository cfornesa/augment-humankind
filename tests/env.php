<?php

declare(strict_types=1);

require_once __DIR__ . '/../public/app/helpers/env.php';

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

echo "=== env ===\n";

test('an intentionally empty process value overrides .env', function (): void {
    $key = 'AH_ENV_EMPTY_OVERRIDE_TEST';
    $path = tempnam(sys_get_temp_dir(), 'ah-env-');
    if ($path === false) {
        throw new RuntimeException('Could not create temporary env file.');
    }

    try {
        file_put_contents($path, $key . '=from-file' . PHP_EOL);
        putenv($key . '=');
        $_ENV[$key] = '';

        ah_load_env_file($path);
        assert_same($_ENV[$key] ?? null, '', 'An empty process override must not fall back to .env.');
    } finally {
        putenv($key);
        unset($_ENV[$key]);
        unlink($path);
    }
});

test('a missing value is loaded from .env', function (): void {
    $key = 'AH_ENV_FILE_VALUE_TEST';
    $path = tempnam(sys_get_temp_dir(), 'ah-env-');
    if ($path === false) {
        throw new RuntimeException('Could not create temporary env file.');
    }

    try {
        file_put_contents($path, $key . '=from-file' . PHP_EOL);
        putenv($key);
        unset($_ENV[$key]);

        ah_load_env_file($path);
        assert_same($_ENV[$key] ?? null, 'from-file', 'A missing value should load from .env.');
    } finally {
        putenv($key);
        unset($_ENV[$key]);
        unlink($path);
    }
});

echo "\nPassed: {$passed}\n";
exit($failed === 0 ? 0 : 1);
