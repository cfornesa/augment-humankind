<?php

declare(strict_types=1);

// S3-02 image input probe (docs/ISSUES.md, GitHub issue #55).
// Host-side probe tooling, not app code: placed beside probe-image.png in
// <account home>/ah-probe, run once from the command line, then removed.
// Its only write is result.txt in its own folder.

ini_set('display_errors', '0');

$accountHome = dirname(__DIR__);
$resultFile = fopen(__DIR__ . '/result.txt', 'w');
$secrets = [];

// Every output line passes through here: the key, the account home path and
// the account name are replaced before anything is printed or written.
$emit = static function (string $line) use ($accountHome, $resultFile, &$secrets): void {
    foreach ($secrets as $secret) {
        $line = str_replace([$secret, urlencode($secret)], '[redacted]', $line);
    }
    $line = str_replace($accountHome, 'account home', $line);
    $line = str_replace(basename($accountHome), '[account]', $line);
    echo $line, PHP_EOL;
    if ($resultFile !== false) {
        fwrite($resultFile, $line . PHP_EOL);
    }
};

register_shutdown_function(static function () use ($emit): void {
    $error = error_get_last();
    if ($error !== null && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
        $emit('result: failure');
        $emit('error_class: PHP fatal error');
        $emit('error_message: ' . $error['message']);
    }
});

// 1. Preflight.
$emit('php_version: ' . PHP_VERSION);
$openBasedir = (string) ini_get('open_basedir');
$emit('open_basedir: ' . ($openBasedir === '' ? 'empty' : $openBasedir));

$appRoot = null;
foreach (
    [
        $accountHome . '/public_html',
        $accountHome . '/domains/augmenthumankind.com',
        $accountHome . '/domains/augmenthumankind.com/public_html',
    ] as $candidate
) {
    if (is_file($candidate . '/app/lib/ai/AiProviderClient.php')) {
        $appRoot = $candidate;
        break;
    }
}

if ($appRoot === null) {
    $emit('app_path: not found in any candidate folder; no probe call made');
    exit(1);
}
$emit('app_path: ' . $appRoot);

try {
    // 2. The app's own configuration, profile lookup and decryption path.
    require $appRoot . '/vendor/autoload.php';
    require $appRoot . '/app/helpers/env.php';
    // Same two locations, same order, as public/index.php.
    ah_load_env_file($appRoot . '/.env');
    ah_load_env_file(dirname($appRoot) . '/.env');
    require $appRoot . '/app/config/database.php';
    require $appRoot . '/app/helpers/schema.php';
    require $appRoot . '/app/helpers/encryption.php';
    require $appRoot . '/app/models/PlatformUser.php';
    require $appRoot . '/app/models/UserAiSettings.php';
    require $appRoot . '/app/lib/ai/AiProviderClient.php';

    // Connect now: the table checks below swallow connection errors and would
    // otherwise report a failed connection as a missing profile.
    db();

    // The profile the admin screen preselects for image description: the
    // owner's "Alt Text Generation" preference. No fallback to another one.
    $owner = PlatformUser::owner();
    $profileId = (int) ($owner['preferred_alt_text_profile_id'] ?? 0);
    $profile = $profileId > 0 ? UserAiVendorSettings::find($profileId) : false;
    if (!$profile) {
        $emit('profile: no Alt Text Generation profile is set for the owner; no probe call made');
        exit(1);
    }
    $keyRow = UserAiVendorKeys::findForUserVendor($profile['user_id'], $profile['vendor']);
    if (!$keyRow) {
        $emit('profile: no stored key for the profile vendor; no probe call made');
        exit(1);
    }

    // 3. The probe image.
    $imagePath = __DIR__ . '/probe-image.png';
    $blob = is_file($imagePath) ? file_get_contents($imagePath) : false;
    if ($blob === false || $blob === '') {
        $emit('image: probe-image.png is missing or unreadable; no probe call made');
        exit(1);
    }

    $apiKey = decrypt_string($keyRow['encrypted_api_key'], ai_encryption_key());
    if ($apiKey !== '') {
        $secrets[] = $apiKey;
    }
    $client = new \App\Lib\Ai\AiProviderClient($profile['vendor'], $profile['model'], $profile['endpoint_kind'], $apiKey);

    // 4. One call.
    $systemPrompt = 'This is an image input probe. Its subject is art piece 124 and the C2.js runtime '
        . 'contract that the piece proved (docs/c2js-runtime-contract.md). Describe what you see in the '
        . 'attached image and say whether it could inform a C2.js piece of that kind.';
    $emit('call: describeImage, image/png, ' . strlen($blob) . ' bytes');
    $response = $client->describeImage(base64_encode($blob), 'image/png', $systemPrompt);

    // 5. Result.
    if ($response['ok']) {
        $emit('result: success');
        $emit('text: ' . $response['text']);
    } else {
        $emit('result: failure');
        $emit('error_class: ' . ($response['status'] === null ? 'no HTTP status' : 'HTTP ' . $response['status']));
        $emit('error_message: ' . $response['error']);
    }
} catch (Throwable $e) {
    $emit('result: failure');
    $emit('error_class: ' . get_class($e));
    // A database error message can carry connection settings, so only its code is printed.
    $emit($e instanceof PDOException ? 'error_code: ' . $e->getCode() : 'error_message: ' . $e->getMessage());
    exit(1);
}
