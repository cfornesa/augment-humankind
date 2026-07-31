<?php

/**
 * Covers the offline hand-tracking route in an exported bundle.
 *
 * Hand steering never worked in a double-clicked export. sonic-controller.js
 * reaches the vision bundle with `await import(...)`, and a browser fetches
 * module scripts with CORS applied — a page loaded from disk has a null
 * origin, so the import is refused and steering dies before the camera is ever
 * requested. The README blamed the camera, which is wrong: browsers do allow
 * camera access for a local file.
 *
 * The fix converts the vision bundle to a classic script and ships the three
 * MediaPipe binaries through the media registry. These tests pin the parts that
 * can be checked server-side; whether Chrome accepts a Blob URL for the wasm
 * loader can only be confirmed in a browser.
 *
 * Run with: php tests/mediapipe-offline-export.php
 */

declare(strict_types=1);

$passed = 0;
$failed = 0;

function test(string $label, callable $fn): void {
    global $passed, $failed;
    try {
        $fn();
        echo "  \u{2713} {$label}\n";
        $passed++;
    } catch (Throwable $e) {
        echo "  \u{2717} {$label}: {$e->getMessage()}\n";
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

function assert_contains(string $haystack, string $needle): void {
    if (!str_contains($haystack, $needle)) {
        throw new RuntimeException('Expected to contain: ' . $needle);
    }
}

function assert_not_contains(string $haystack, string $needle): void {
    if (str_contains($haystack, $needle)) {
        throw new RuntimeException('Expected NOT to contain: ' . $needle);
    }
}

require_once __DIR__ . '/../public/app/helpers/piece-render.php';

test('the vision module converts to a classic script exposing the names the loader calls', function () {
    $source = piece_export_mediapipe_vision_global_source();

    assert_contains($source, 'window.__CREATR_MEDIAPIPE_VISION = {');
    // The two the hand-tracking loader actually reaches for.
    assert_contains($source, 'FilesetResolver:');
    assert_contains($source, 'HandLandmarker:');
    // Wrapped so the module body's top-level declarations stay off window.
    assert_contains($source, "(function(){\n'use strict';");
});

test('the converted vision bundle carries no surviving module syntax', function () {
    // A single stray export/import would be a parse error that kills the whole
    // file in the browser, which is the failure this conversion exists to
    // avoid. piece_export_mediapipe_vision_global_source() asserts this
    // internally; proven here against the real vendor file.
    piece_export_assert_no_module_syntax(
        piece_export_mediapipe_vision_global_source(),
        'vision_bundle.global.js'
    );
    assert_true(true, 'conversion left no module syntax');
});

test('the offline bundle ships the classic script plus a registry copy of each binary', function () {
    $files = piece_export_mediapipe_hands_offline_files();
    $paths = array_map(static fn(array $file): string => (string) $file['zip_path'], $files);

    assert_same([
        'runtime/mediapipe-hands/vision_bundle.global.js',
        'runtime/mediapipe-hands/vision_wasm_internal.js.js',
        'runtime/mediapipe-hands/vision_wasm_internal.wasm.js',
        'runtime/mediapipe-hands/hand_landmarker.task.js',
    ], $paths, 'offline hand-tracking files');
});

test('each registry copy decodes to the vendored file byte for byte', function () {
    $vendorRoot = dirname(__DIR__) . '/public/assets/vendor/mediapipe-hands';
    $expected = [
        'runtime/mediapipe-hands/vision_wasm_internal.js.js' => $vendorRoot . '/vision_wasm_internal.js',
        'runtime/mediapipe-hands/vision_wasm_internal.wasm.js' => $vendorRoot . '/vision_wasm_internal.wasm',
        'runtime/mediapipe-hands/hand_landmarker.task.js' => $vendorRoot . '/hand_landmarker.task',
    ];

    foreach (piece_export_mediapipe_hands_offline_files() as $file) {
        $zipPath = (string) $file['zip_path'];
        if (!isset($expected[$zipPath])) {
            continue;
        }

        // Pull the base64 payload straight back out of the generated script.
        assert_true(
            (bool) preg_match('/base64:\s*"([A-Za-z0-9+\/=]*)"/', (string) $file['data'], $matches),
            "registry script for {$zipPath} carries a base64 payload"
        );
        $decoded = base64_decode($matches[1], true);
        assert_true(
            $decoded === file_get_contents($expected[$zipPath]),
            "registry copy of {$zipPath} decodes to the vendored file exactly"
        );
    }
});

test('the registry key is the served path, so a request for it resolves offline', function () {
    // The key MediaPipe will ask for is the path in wasmDir, not the ".js"
    // wrapper the bytes travel in. Getting this wrong means the transport
    // interception never matches and steering silently does nothing.
    foreach (piece_export_mediapipe_hands_offline_files() as $file) {
        $zipPath = (string) $file['zip_path'];
        if (!str_ends_with($zipPath, '.js') || str_ends_with($zipPath, '.global.js')) {
            continue;
        }
        $servedPath = substr($zipPath, 0, -3);
        assert_contains((string) $file['data'], 'registry["' . $servedPath . '"]');
    }
});

test('a served export still uses the module, and only a bundle gets the classic build', function () {
    // Rule 7: the live site, the immersive gallery and start-server must keep
    // the exact path they had. The classic build is bundle-only.
    $render = file_get_contents(__DIR__ . '/../public/app/helpers/piece-render.php');
    assert_contains($render, "\$mediaPipeVisionGlobalSrc = \$isBundle ? 'runtime/mediapipe-hands/vision_bundle.global.js' : '';");

    $sonic = file_get_contents(__DIR__ . '/../public/assets/js/sonic-controller.js');
    // Every offline branch hangs off this one flag.
    assert_contains($sonic, 'global.creatrBundleIsOffline()');
    // A srcdoc iframe (the immersive room) reports "about:" but still cannot
    // fetch a neighbour, so the protocol alone is the wrong question.
    $registry = file_get_contents(__DIR__ . '/../public/assets/js/media-registry.js');
    assert_contains($registry, "base.indexOf('file:') === 0");
    assert_contains($sonic, 'if (!offlineBundle) return await import(visionSrc);');
    assert_contains($sonic, 'if (!offlineBundle) return await vision.FilesetResolver.forVisionTasks(wasmDir);');
});

test('an offline failure is reported instead of silently steering nothing', function () {
    $sonic = file_get_contents(__DIR__ . '/../public/assets/js/sonic-controller.js');
    assert_contains($sonic, 'Hand steering could not start: ');
    assert_contains($sonic, 'start-server.command');
    // No CDN retry offline — there is nothing to reach, and the delay only
    // postpones the message.
    assert_contains($sonic, 'if (offlineBundle) {');
});

test('the export README blames the module loader, not the camera', function () {
    $render = file_get_contents(__DIR__ . '/../public/app/helpers/piece-render.php');
    assert_not_contains($render, 'permanently block camera access for a raw local file');
    assert_contains($render, 'Your camera is not the problem');
});

test('every export document emits the offline registry, not just the regular one', function () {
    // The first version of this built the tags inline in piece_export_document,
    // so the immersive download shipped the registry files and never loaded
    // them — the model failed with the very CORS error the registry exists to
    // prevent. Both builders must go through the one shared helper.
    $render = file_get_contents(__DIR__ . '/../public/app/helpers/piece-render.php');

    assert_same(
        2,
        substr_count($render, 'piece_export_media_registry_tags($mediaMap, $version)'),
        'both the regular and immersive documents build registry tags'
    );
    // One implementation, so the ordering rule cannot drift between surfaces.
    assert_same(
        1,
        substr_count($render, "return \$tags . '<script src=\"runtime/media-registry.js\"></script>'"),
        'a single place emits the runtime tag'
    );
    // Both documents interpolate them.
    assert_same(2, substr_count($render, '{$mediaRegistryTags}'), 'both documents emit the tags');
});

test('every bundle ships the registry runtime it references', function () {
    // A tag pointing at a file the ZIP does not contain is a 404 offline, which
    // reads exactly like the bug it was meant to fix.
    $render = file_get_contents(__DIR__ . '/../public/app/helpers/piece-render.php');
    assert_same(
        2,
        substr_count($render, "'zip_path' => 'runtime/media-registry.js',"),
        'the regular and immersive runtime file lists both ship media-registry.js'
    );
});

echo "\n{$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
