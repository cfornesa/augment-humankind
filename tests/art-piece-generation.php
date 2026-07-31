<?php
/**
 * Simple CLI test for art piece generation helpers.
 * Run with: php tests/art-piece-generation.php
 */

declare(strict_types=1);

require_once __DIR__ . '/../public/app/helpers/art-piece-generation.php';
require_once __DIR__ . '/../public/app/helpers/database-errors.php';
require_once __DIR__ . '/../public/app/helpers/slugify.php';
require_once __DIR__ . '/../public/app/helpers/piece-render.php';

if (!function_exists('seo_origin')) {
    function seo_origin(): string
    {
        $envPublic = trim((string) ($_ENV['PUBLIC_SITE_URL'] ?? getenv('PUBLIC_SITE_URL') ?: ''));
        if ($envPublic !== '') {
            return rtrim($envPublic, '/');
        }

        $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        $scheme = $https ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost:8000';
        return $scheme . '://' . $host;
    }
}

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

function assert_eq($actual, $expected, string $msg = ''): void {
    if ($actual !== $expected) {
        throw new RuntimeException($msg . " Expected: " . var_export($expected, true) . " Got: " . var_export($actual, true));
    }
}

function assert_contains(string $haystack, string $needle, string $msg = ''): void {
    if (str_contains($haystack, $needle) === false) {
        throw new RuntimeException($msg . " Expected to contain: {$needle}");
    }
}

function assert_not_contains(string $haystack, string $needle, string $msg = ''): void {
    if (str_contains($haystack, $needle) === true) {
        throw new RuntimeException($msg . " Expected NOT to contain: {$needle}");
    }
}

function assert_true(bool $actual, string $msg = ''): void {
    if ($actual !== true) {
        throw new RuntimeException($msg !== '' ? $msg : 'Expected condition to be true.');
    }
}

function assert_throws(callable $fn, string $expectedMsg = ''): void {
    try {
        $fn();
        throw new RuntimeException("Expected exception was not thrown");
    } catch (Throwable $e) {
        if ($expectedMsg !== '' && !str_contains($e->getMessage(), $expectedMsg)) {
            throw new RuntimeException("Expected exception containing '{$expectedMsg}', got: {$e->getMessage()}");
        }
    }
}

function assert_node_parses(string $source, string $label, bool $module = false): void {
    if (trim((string) shell_exec('command -v node 2>/dev/null')) === '') {
        return;
    }

    $command = $module
        ? ['node', '--check', '--input-type=module', '-']
        : ['node', '--check', '-'];
    $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
    $process = proc_open($command, $descriptors, $pipes);
    assert_true(is_resource($process), "Could not start node --check for {$label}.");
    fwrite($pipes[0], $source);
    fclose($pipes[0]);
    stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[2]);
    $exitCode = proc_close($process);
    assert_eq($exitCode, 0, "node --check failed for {$label}: {$stderr}");
}

echo "=== art_piece_extract_code_blocks ===\n";

// 1. Full extraction
test('Extracts all three blocks', function () {
    $raw = "```html\n<div id='canvas-container'></div>\n```\n\n```css\nbody { margin: 0; }\n```\n\n```javascript\nwindow.sketch = () => {};\n```";
    $blocks = art_piece_extract_code_blocks($raw);
    assert_eq($blocks['htmlCode'], "<div id='canvas-container'></div>");
    assert_eq($blocks['cssCode'], "body { margin: 0; }");
    assert_eq($blocks['generatedCode'], "window.sketch = () => {};");
});

test('Sonic params expose stored feel text for piece documentation', function () {
    $sonic = validate_art_piece_sonic_params('{"tempo":72,"scale":"minor","instrument":"synth","feel":"ethereal, slow, minor pentatonic"}');
    assert_eq(art_piece_sonic_feel($sonic), 'ethereal, slow, minor pentatonic');
    assert_eq(art_piece_sonic_feel(null), '');
    assert_eq(art_piece_sonic_feel('not json'), '');
});

test('Tone feel helper maps minor theremin wording to supported sonic params', function () {
    $sonic = art_piece_sonic_params_from_feel('Ethereal, minor scale theremin sound.');
    $decoded = json_decode((string) $sonic, true);
    assert_eq($decoded['tempo'] ?? null, 90);
    assert_eq($decoded['scale'] ?? null, 'minor');
    assert_eq($decoded['instrument'] ?? null, 'fmsynth');
    assert_eq($decoded['feel'] ?? null, 'Ethereal, minor scale theremin sound.');
});

test('Admin piece edit surfaces expose Tone controls only via AI Refine, not a manual Metadata toggle', function () {
    $form = file_get_contents(__DIR__ . '/../public/app/views/admin/pieces/form.php');
    // Sound is created/updated only through generation and AI Refine — the
    // manual Metadata-tab checkbox was removed, so no id="sound_enabled"
    // control should exist here.
    assert_not_contains($form, 'id="sound_enabled"');
    assert_contains($form, 'Tone Feel');
    assert_contains($form, 'id="ai_sound_enabled"');
    assert_contains($form, 'basePayload.sound_enabled = true');
    assert_contains($form, 'sonic_params: lastProposedSonicParams');
});

test('Admin version form has no manual Tone controls', function () {
    $form = file_get_contents(__DIR__ . '/../public/app/views/admin/pieces/version-form.php');
    // Per-version sound toggles were removed — versions only carry
    // sonic_params created upstream by generation or AI Refine.
    assert_not_contains($form, 'id="sound_enabled"');
    assert_not_contains($form, 'Tone Feel');
});

test('Controller treats Tone metadata as version-changing state', function () {
    $controller = file_get_contents(__DIR__ . '/../public/app/controllers/Admin/PiecesAdminController.php');
    assert_contains($controller, '$sonicChanged');
    assert_contains($controller, "'sonic_params' => \$nextSonicParams");
    assert_contains($controller, '$hasSubmittedSonic');
    assert_contains($controller, 'sonic_params\' => $sonicParams');
    assert_contains($controller, '$soundEnabled');
});

// 2. JS alias
test('Extracts js alias block', function () {
    $raw = "```js\nwindow.sketch = () => {};\n```";
    $blocks = art_piece_extract_code_blocks($raw);
    assert_eq($blocks['generatedCode'], "window.sketch = () => {};");
    assert_eq($blocks['htmlCode'], null);
});

// 3. Missing blocks
test('Returns null for missing blocks', function () {
    $raw = "```html\n<div></div>\n```";
    $blocks = art_piece_extract_code_blocks($raw);
    assert_eq($blocks['htmlCode'], "<div></div>");
    assert_eq($blocks['cssCode'], null);
    assert_eq($blocks['generatedCode'], null);
});

// 4. Empty input
test('Handles empty input', function () {
    $blocks = art_piece_extract_code_blocks('');
    assert_eq($blocks['htmlCode'], null);
    assert_eq($blocks['cssCode'], null);
    assert_eq($blocks['generatedCode'], null);
});

echo "\n=== validate_art_piece_code ===\n";

// 5. Basic validation
test('Validates window.sketch', function () {
    $result = validate_art_piece_code("window.sketch = () => {};");
    assert_eq($result, "window.sketch = () => {};");
});

// 6. Disallowed patterns
test('Rejects fetch', function () {
    assert_throws(fn() => validate_art_piece_code("fetch('/api')"), 'fetch');
});

test('Rejects import', function () {
    assert_throws(fn() => validate_art_piece_code("import THREE from 'three'"), 'import');
});

test('Rejects dynamic import', function () {
    assert_throws(fn() => validate_art_piece_code("import('/module.js')"), 'dynamic imports');
});

test('Rejects empty code', function () {
    assert_throws(fn() => validate_art_piece_code(''), 'empty');
});

test('Rejects oversized code', function () {
    assert_throws(fn() => validate_art_piece_code(str_repeat('a', 120001)), 'too large');
});

echo "\n=== art_piece_preflight_code ===\n";

// 7. SVG no-op stub
test('SVG allows window.sketch = () => {};', function () {
    $result = art_piece_preflight_code('svg', 'window.sketch = () => {};');
    assert_eq($result, 'window.sketch = () => {};');
});

// 8. SVG requires window.sketch for non-no-op
test('SVG requires window.sketch for non-trivial code', function () {
    assert_throws(fn() => art_piece_preflight_code('svg', 'console.log("hello")'), 'window.sketch');
});

// 9. C2 rejects disallowed patterns
test('C2 rejects Ease.linear', function () {
    assert_throws(fn() => art_piece_preflight_code('c2', 'c2.Ease.linear'), 'c2.Ease');
});

// 10. p5 requires window.sketch
test('p5 requires window.sketch', function () {
    assert_throws(fn() => art_piece_preflight_code('p5', 'function draw() {}'), 'window.sketch');
});

// 11. three requires window.sketch
test('three requires window.sketch', function () {
    assert_throws(fn() => art_piece_preflight_code('three', 'const scene = new THREE.Scene()'), 'window.sketch');
});

// 12. three with window.sketch passes
test('three with window.sketch passes', function () {
    $result = art_piece_preflight_code('three', 'window.sketch = (runtime) => { const { THREE } = runtime; };');
    assert_contains($result, 'window.sketch');
});

// 13. window.sketch referenced but never assigned still fails (regression
// guard: the runtime requires typeof window.sketch === 'function', and
// silently no-ops with no error and no canvas if it's only read, not set)
test('three rejects window.sketch that is referenced but never assigned', function () {
    assert_throws(fn() => art_piece_preflight_code('three', "if (typeof window.sketch === 'function') { console.log('noop'); }"), 'window.sketch');
});

// 14. three has NO mesh/object-count rejection of any kind (explicit,
// deliberate decision — tried at two thresholds, 150 then 1000, both
// directly falsified by live evidence: a 728-object piece under the 1000
// cap still failed to render, while a 1400+ object piece rendered fine.
// Object count does not predict renderability, so no fixed number can
// work; the person reviewing each piece decides, not a static check. This
// regression-guards the removal itself: even a very large count (well
// above either retired threshold) must pass cleanly, not just "still under
// some new higher number")
test('three has no mesh-count rejection — even a very large object count passes', function () {
    $code = "window.sketch = (runtime) => {\n  for (let i = 0; i < 2500; i++) {\n    const strand = new THREE.Mesh(geo, mat);\n    root.add(strand);\n  }\n};";
    $result = art_piece_preflight_code('three', $code);
    assert_contains($result, 'window.sketch');
});

// 16. art_piece_count_three_object_calls multiplies loop-bound mesh calls
// rather than just counting source call sites
test('art_piece_count_three_object_calls multiplies by the loop bound', function () {
    $code = "for (let i = 0; i < 900; i++) { const s = new THREE.Mesh(geo, mat); }\nconst single = new THREE.Mesh(geo2, mat2);";
    assert_eq(art_piece_count_three_object_calls($code), 901);
});

echo "\n=== art_piece_refine_system_prompt ===\n";

// 13. System prompts exist for all engines
test('p5 system prompt exists', function () {
    $prompt = art_piece_refine_system_prompt('p5');
    assert_contains($prompt, 'p5');
    assert_contains($prompt, 'window.sketch');
});

test('three system prompt exists', function () {
    $prompt = art_piece_refine_system_prompt('three');
    assert_contains($prompt, 'THREE');
    assert_contains($prompt, 'WebGLRenderer');
});

test('svg system prompt exists', function () {
    $prompt = art_piece_refine_system_prompt('svg');
    assert_contains($prompt, 'svg');
    assert_contains($prompt, '@keyframes');
});

test('c2 system prompt exists', function () {
    $prompt = art_piece_refine_system_prompt('c2');
    assert_contains($prompt, 'c2');
    assert_contains($prompt, 'c2.Renderer');
});

test('Unknown engine throws', function () {
    assert_throws(fn() => art_piece_refine_system_prompt('unknown'), 'Unknown engine');
});

test('Refine system prompt requires a plan-then-patch response, not a full-file rewrite', function () {
    // Regression guard: a minimal-edit *instruction* alone wasn't enough —
    // the AI still rewrote nearly an entire piece from scratch even with
    // that wording in place. The actual fix is structural: the AI must
    // name what it intends to touch (PLAN) and express every change as an
    // exact find-and-replace (PATCH ... SEARCH/REPLACE) against the current
    // code, never a regenerated file — see art_piece_apply_refine_patches().
    $prompt = art_piece_refine_system_prompt('p5');
    assert_contains($prompt, 'STEP 1');
    assert_contains($prompt, 'STEP 2');
    assert_contains($prompt, 'PLAN');
    assert_contains($prompt, 'PATCH');
    assert_contains($prompt, 'SEARCH');
    assert_contains($prompt, 'REPLACE');
    assert_contains($prompt, 'NEVER rewrite or regenerate a file in full');
});

test('Refine system prompt includes a worked PLAN/PATCH example', function () {
    // Few-shot examples are far more reliable than an abstract format
    // description at getting a model to produce parseable, exactly-matching
    // SEARCH/REPLACE blocks.
    $prompt = art_piece_refine_system_prompt('p5');
    assert_contains($prompt, 'EXAMPLE');
    assert_contains($prompt, '<<<<<<< SEARCH');
    assert_contains($prompt, '=======');
    assert_contains($prompt, '>>>>>>> REPLACE');
});

echo "\n=== generation_mode compatibility ===\n";

test('Version select columns include generation_mode when supported', function () {
    $sql = art_piece_version_select_columns(true, true, true);
    assert_contains($sql, 'v.generation_mode');
    assert_contains($sql, 'v.created_at');
    assert_contains($sql, 'v.is_draft_attempt');
});

test('Version select columns omit generation_mode when unsupported', function () {
    $sql = art_piece_version_select_columns(false, true, true);
    assert_not_contains($sql, "v.generation_mode,\n");
    assert_contains($sql, 'v.generation_model');
    assert_contains($sql, 'v.validation_status');
});

test('Version storage columns include generation_mode when supported', function () {
    $columns = art_piece_version_storage_columns(true);
    if (!in_array('generation_mode', $columns, true)) {
        throw new RuntimeException('Expected generation_mode column to be present');
    }
});

test('Version storage columns omit generation_mode when unsupported', function () {
    $columns = art_piece_version_storage_columns(false);
    if (in_array('generation_mode', $columns, true)) {
        throw new RuntimeException('Did not expect generation_mode column to be present');
    }
    assert_eq(in_array('generation_model', $columns, true), true, 'generation_model should still be present.');
});

test('Legacy C2 interactive backfill SQL upgrades only heuristic matches', function () {
    $sql = art_piece_c2_interactive_backfill_sql();
    assert_contains($sql, "SET generation_mode = 'c2_interactive'");
    assert_contains($sql, "WHERE engine = 'c2'");
    assert_contains($sql, "generation_mode IS NULL OR generation_mode = '' OR generation_mode = 'c2'");
    assert_contains($sql, "LOWER(CONCAT(COALESCE(generated_code, '')");
    assert_contains($sql, "COALESCE(html_code, '')))");
    assert_contains($sql, 'REGEXP');
    assert_contains($sql, 'pointerdown');
});

echo "\n=== pdo error classification ===\n";

test('PDO connection classifier recognizes DNS lookup failure', function () {
    $e = new PDOException('SQLSTATE[HY000] [2002] php_network_getaddresses: getaddrinfo for host failed', 2002);
    assert_eq(ah_is_pdo_connection_failure($e), true);
});

test('PDO connection classifier rejects unknown column query failure', function () {
    $e = new PDOException("SQLSTATE[42S22]: Column not found: 1054 Unknown column 'generation_mode' in 'field list'");
    assert_eq(ah_is_pdo_connection_failure($e), false);
});

echo "\n=== art_piece_refine_user_prompt ===\n";

// 14. User prompt format
test('User prompt includes all sections based on purpose domain', function () {
    // For SVG pieces, visual sections are present under visual purpose
    $svgPrompt = art_piece_refine_user_prompt('svg', 'Make it blue', '<div></div>', 'body{}', 'window.sketch = () => {};', purposeDomain: 'visual');
    assert_contains($svgPrompt, 'PURPOSE: VISUAL ONLY');
    assert_contains($svgPrompt, 'CURRENT HTML CODE');
    assert_contains($svgPrompt, 'CURRENT CSS CODE');
    assert_contains($svgPrompt, 'CURRENT JAVASCRIPT CODE');

    // For non-SVG pieces (like p5), HTML is excluded and forbidden reminder is added
    $p5Prompt = art_piece_refine_user_prompt('p5', 'Make it blue', '<div></div>', 'body{}', 'window.sketch = () => {};', purposeDomain: 'visual');
    assert_contains($p5Prompt, 'PURPOSE: VISUAL ONLY');
    assert_not_contains($p5Prompt, 'CURRENT HTML CODE');
    assert_contains($p5Prompt, 'CURRENT CSS CODE');
    assert_contains($p5Prompt, 'CURRENT JAVASCRIPT CODE');
    assert_contains($p5Prompt, 'STRICTLY FORBIDDEN from editing or adding HTML patches');

    // For audio purpose (sound-only), visual code blocks are excluded
    $audioPrompt = art_piece_refine_user_prompt('p5', 'Make a sound', '<div></div>', 'body{}', 'window.sketch = () => {};', purposeDomain: 'audio');
    assert_contains($audioPrompt, 'PURPOSE: AUDIO ONLY');
    assert_not_contains($audioPrompt, 'CURRENT HTML CODE');
    assert_not_contains($audioPrompt, 'CURRENT CSS CODE');
    assert_not_contains($audioPrompt, 'CURRENT JAVASCRIPT CODE');

    // For audio_visual purpose, both visual and audio are in scope
    $avPrompt = art_piece_refine_user_prompt('p5', 'Make both changes', '<div></div>', 'body{}', 'window.sketch = () => {};', purposeDomain: 'audio_visual');
    assert_contains($avPrompt, 'PURPOSE: AUDIO + VISUAL');
    assert_not_contains($avPrompt, 'CURRENT HTML CODE');
    assert_contains($avPrompt, 'CURRENT CSS CODE');
    assert_contains($avPrompt, 'CURRENT JAVASCRIPT CODE');
});

test('User prompt repeats the minimal-edit reminder next to the instruction', function () {
    $prompt = art_piece_refine_user_prompt('p5', 'Make it blue', '<div></div>', 'body{}', 'window.sketch = () => {};');
    assert_contains($prompt, 'REMINDER');
    assert_contains($prompt, 'PATCH blocks');
    assert_contains($prompt, 'never as a rewritten file');
});

test('User prompt includes the original creative prompt as context when given', function () {
    $prompt = art_piece_refine_user_prompt('p5', 'Make it blue', '<div></div>', 'body{}', 'window.sketch = () => {};', 'A dream-like landscape');
    assert_contains($prompt, 'ORIGINAL CREATIVE PROMPT');
    assert_contains($prompt, 'A dream-like landscape');
});

test('User prompt handles null inputs', function () {
    $svgPrompt = art_piece_refine_user_prompt('svg', 'test', null, null, null);
    assert_contains($svgPrompt, '```html');
    assert_contains($svgPrompt, '```css');
    assert_contains($svgPrompt, '```javascript');

    $p5Prompt = art_piece_refine_user_prompt('p5', 'test', null, null, null);
    assert_not_contains($p5Prompt, '```html');
    assert_contains($p5Prompt, '```css');
    assert_contains($p5Prompt, '```javascript');
});

echo "\n=== art_piece_repair_prompt ===\n";

// 15. Repair prompt format
test('Repair prompt includes failure context', function () {
    $prompt = art_piece_repair_prompt('three', 'Create a sphere', 'bad response', 'Missing window.sketch');
    assert_contains($prompt, 'Target engine: three');
    assert_contains($prompt, 'Create a sphere');
    assert_contains($prompt, 'Missing window.sketch');
    assert_contains($prompt, 'bad response');
});

test('Repair prompt handles null previous response', function () {
    $prompt = art_piece_repair_prompt('p5', 'test', null, 'error');
    assert_contains($prompt, 'Target engine: p5');
    assert_contains($prompt, 'test');
    assert_contains($prompt, 'error');
});

echo "\n=== art_piece_refine_repair_prompt ===\n";

test('Refine repair prompt includes the failure and the format reminder, not generation-specific framing', function () {
    // Distinct from art_piece_repair_prompt(): a rejected patch has nothing
    // to do with "animations must be infinite" or visual fidelity to a
    // creative prompt, so this must not reuse that wording.
    $prompt = art_piece_refine_repair_prompt('svg', 'make it blue', 'bad response', "A patch's SEARCH text did not match");
    assert_contains($prompt, 'Target engine: svg');
    assert_contains($prompt, 'make it blue');
    assert_contains($prompt, "A patch's SEARCH text did not match");
    assert_contains($prompt, 'PLAN:');
    assert_contains($prompt, 'SEARCH');
    assert_contains($prompt, 'copied character-for-character');
    assert_not_contains($prompt, 'infinite');
});

test('Refine repair prompt handles null previous response', function () {
    $prompt = art_piece_refine_repair_prompt('p5', 'test', null, 'error');
    assert_contains($prompt, 'Target engine: p5');
    assert_contains($prompt, 'error');
});

test('Refine repair prompt re-includes the current code on retry', function () {
    // For SVG pieces, HTML is included
    $svgPrompt = art_piece_refine_repair_prompt('svg', 'darken the skin', 'bad response', 'mismatch', '<div id="container"></div>', 'body{}', 'const x = 1;');
    assert_contains($svgPrompt, 'CURRENT HTML CODE');
    assert_contains($svgPrompt, '<div id="container"></div>');
    assert_contains($svgPrompt, 'CURRENT CSS CODE');
    assert_contains($svgPrompt, 'body{}');
    assert_contains($svgPrompt, 'CURRENT JAVASCRIPT CODE');
    assert_contains($svgPrompt, 'const x = 1;');

    // For non-SVG pieces (like three), HTML is excluded
    $threePrompt = art_piece_refine_repair_prompt('three', 'darken the skin', 'bad response', 'mismatch', '<div id="container"></div>', 'body{}', 'const x = 1;');
    assert_not_contains($threePrompt, 'CURRENT HTML CODE');
    assert_not_contains($threePrompt, '<div id="container"></div>');
    assert_contains($threePrompt, 'CURRENT CSS CODE');
    assert_contains($threePrompt, 'body{}');
    assert_contains($threePrompt, 'CURRENT JAVASCRIPT CODE');
    assert_contains($threePrompt, 'const x = 1;');
});

echo "\n=== art_piece_extract_refine_plan ===\n";

test('Extracts the PLAN section', function () {
    $raw = "PLAN:\n- change the circle color\n\nPATCH html:\n<<<<<<< SEARCH\nfoo\n=======\nbar\n>>>>>>> REPLACE";
    assert_eq(art_piece_extract_refine_plan($raw), '- change the circle color');
});

test('Returns empty string when no PLAN section is present', function () {
    assert_eq(art_piece_extract_refine_plan('PATCH html:\n<<<<<<< SEARCH\nfoo\n=======\nbar\n>>>>>>> REPLACE'), '');
});

echo "\n=== art_piece_extract_refine_patches ===\n";

test('Extracts a single patch for one file', function () {
    $raw = "PLAN:\n- x\n\nPATCH html:\n<<<<<<< SEARCH\n<circle/>\n=======\n<circle fill=\"blue\"/>\n>>>>>>> REPLACE";
    $patches = art_piece_extract_refine_patches($raw);
    assert_eq(count($patches['html']), 1);
    assert_eq($patches['html'][0]['search'], '<circle/>');
    assert_eq($patches['html'][0]['replace'], '<circle fill="blue"/>');
    assert_eq(count($patches['css']), 0);
    assert_eq(count($patches['js']), 0);
});

test('Extracts multiple patches across multiple files', function () {
    $raw = "PLAN:\n- x\n\n"
        . "PATCH html:\n<<<<<<< SEARCH\na\n=======\nb\n>>>>>>> REPLACE\n\n"
        . "PATCH html:\n<<<<<<< SEARCH\nc\n=======\nd\n>>>>>>> REPLACE\n\n"
        . "PATCH css:\n<<<<<<< SEARCH\ne\n=======\nf\n>>>>>>> REPLACE";
    $patches = art_piece_extract_refine_patches($raw);
    assert_eq(count($patches['html']), 2);
    assert_eq(count($patches['css']), 1);
    assert_eq(count($patches['js']), 0);
});

test('A file with no PATCH block has no patches', function () {
    $raw = "PLAN:\n- x\n\nPATCH css:\n<<<<<<< SEARCH\na\n=======\nb\n>>>>>>> REPLACE";
    $patches = art_piece_extract_refine_patches($raw);
    assert_eq(count($patches['html']), 0);
    assert_eq(count($patches['js']), 0);
});

test('Lowercase search/replace markers still parse', function () {
    // Regression guard: a real model response that used lowercase markers
    // silently produced zero patches (treated as "succeeded, no changes"
    // instead of being parsed or rejected) until this was made case-insensitive.
    $raw = "PLAN:\n- x\n\nPATCH html:\n<<<<<<< search\n<circle/>\n=======\n<circle fill=\"blue\"/>\n>>>>>>> replace";
    $patches = art_piece_extract_refine_patches($raw);
    assert_eq(count($patches['html']), 1);
    assert_eq($patches['html'][0]['replace'], '<circle fill="blue"/>');
});

test('"PATCH javascript:" is treated as a synonym for "PATCH js:"', function () {
    // The real bug behind every Three.js refinement failing: the prompt asks
    // for the label "js", but models reliably write "javascript" instead
    // (observed consistently — every Three.js refinement is JS-only, and the
    // worked example in the system prompt only demonstrated an HTML patch).
    // Rejecting this label discards an otherwise perfectly valid,
    // correctly-targeted patch over a spelling mismatch, not a real problem.
    $raw = "PLAN:\n- x\n\nPATCH javascript:\n<<<<<<< SEARCH\nconst speed = 0.5;\n=======\nconst speed = 1.2;\n>>>>>>> REPLACE";
    $patches = art_piece_extract_refine_patches($raw);
    assert_eq(count($patches['js']), 1);
    assert_eq($patches['js'][0]['search'], 'const speed = 0.5;');
    assert_eq($patches['js'][0]['replace'], 'const speed = 1.2;');
    assert_eq(count($patches['html']), 0);
    assert_eq(count($patches['css']), 0);
});

test('Multiple "PATCH javascript:" blocks all parse, alongside an "html" block', function () {
    $raw = "PLAN:\n- x\n\n"
        . "PATCH javascript:\n<<<<<<< SEARCH\na\n=======\nb\n>>>>>>> REPLACE\n\n"
        . "PATCH javascript:\n<<<<<<< SEARCH\nc\n=======\nd\n>>>>>>> REPLACE\n\n"
        . "PATCH html:\n<<<<<<< SEARCH\ne\n=======\nf\n>>>>>>> REPLACE";
    $patches = art_piece_extract_refine_patches($raw);
    assert_eq(count($patches['js']), 2);
    assert_eq(count($patches['html']), 1);
});

test('A response with a PLAN but no PATCH blocks at all yields zero patches in every file', function () {
    // This is the exact shape of the real failure: refineAi() must treat
    // "all three arrays empty" as a failed attempt, not a success with no
    // changes — see the guard added around art_piece_extract_refine_patches()
    // in PiecesAdminController::refineAi().
    $raw = "PLAN:\n- I will add glasses and shorten the beard.\n\nNo patches follow.";
    $patches = art_piece_extract_refine_patches($raw);
    assert_eq(count($patches['html']), 0);
    assert_eq(count($patches['css']), 0);
    assert_eq(count($patches['js']), 0);
    $allEmpty = !$patches['html'] && !$patches['css'] && !$patches['js'];
    assert_eq($allEmpty, true, 'The all-empty condition used as the refineAi() guard must detect this case');
});

echo "\n=== art_piece_apply_refine_patches ===\n";

test('Applies a patch, leaving everything else byte-for-byte unchanged', function () {
    $original = "before <circle fill=\"red\"/> after";
    $patches = [['search' => '<circle fill="red"/>', 'replace' => '<circle fill="blue"/>']];
    assert_eq(art_piece_apply_refine_patches($original, $patches), 'before <circle fill="blue"/> after');
});

test('Applies multiple non-overlapping patches in one pass', function () {
    $original = "AAA BBB CCC";
    $patches = [
        ['search' => 'AAA', 'replace' => 'XXX'],
        ['search' => 'CCC', 'replace' => 'ZZZ'],
    ];
    assert_eq(art_piece_apply_refine_patches($original, $patches), 'XXX BBB ZZZ');
});

test('No patches returns the original code unchanged', function () {
    assert_eq(art_piece_apply_refine_patches('untouched code', []), 'untouched code');
});

test('Null original code with no patches returns an empty string', function () {
    assert_eq(art_piece_apply_refine_patches(null, []), '');
});

test('Throws when a SEARCH block is empty', function () {
    assert_throws(fn() => art_piece_apply_refine_patches('abc', [['search' => '  ', 'replace' => 'x']]), 'empty SEARCH');
});

test('Throws when SEARCH text is not found in the current code', function () {
    assert_throws(fn() => art_piece_apply_refine_patches('abc', [['search' => 'NOPE', 'replace' => 'x']]), 'did not match');
});

test('Throws when SEARCH text matches more than one location (ambiguous)', function () {
    assert_throws(fn() => art_piece_apply_refine_patches('abc abc', [['search' => 'abc', 'replace' => 'x']]), 'ambiguous');
});

test('Reconstructed regression case: a 3-item instruction only touches the named elements', function () {
    // Mirrors the actual failure this protocol was built to fix: a refine
    // instruction asking only to add glasses, add a mouth, and shorten the
    // hair/beard came back having rewritten the gradients, deleted the
    // abstract background shapes, deleted the body/clothing, and rewritten
    // the particle system — none of which were named. With patches, content
    // outside a matched SEARCH block cannot change, by construction.
    $original = implode("\n", [
        '<radialGradient id="bgGrad"><stop stop-color="#3a1a5a"/></radialGradient>',
        '<g id="bgShapes"><circle cx="120" cy="120" r="90" fill="#ff3366"/></g>',
        '<ellipse cx="400" cy="540" rx="200" ry="140" fill="#8b5a3c"/>', // body/clothing
        '<circle cx="370" cy="295" r="9" fill="#fff"/>', // eye
        '<path d="M 330 350 Q 315 410 320 470" fill="url(#beardGrad)"/>', // beard
    ]);
    $patches = [
        // Add glasses near the eye (additive, anchored to existing text).
        ['search' => '<circle cx="370" cy="295" r="9" fill="#fff"/>', 'replace' => '<circle cx="370" cy="295" r="9" fill="#fff"/><rect x="350" y="290" width="100" height="20" class="glasses"/>'],
        // Shorten the beard path.
        ['search' => 'M 330 350 Q 315 410 320 470', 'replace' => 'M 330 350 Q 320 380 322 410'],
    ];
    $result = art_piece_apply_refine_patches($original, $patches);

    // Untouched, unrequested elements survive byte-for-byte.
    assert_contains($result, '<radialGradient id="bgGrad"><stop stop-color="#3a1a5a"/></radialGradient>');
    assert_contains($result, '<g id="bgShapes"><circle cx="120" cy="120" r="90" fill="#ff3366"/></g>');
    assert_contains($result, '<ellipse cx="400" cy="540" rx="200" ry="140" fill="#8b5a3c"/>');
    // The named changes did apply.
    assert_contains($result, 'class="glasses"');
    assert_contains($result, 'M 330 350 Q 320 380 322 410');
    assert_not_contains($result, 'Q 315 410 320 470');
});

echo "\n=== art_piece_find_patch_match (whitespace-tolerant fallback) ===\n";

test('Tolerates the AI adding whitespace the original code does not have', function () {
    // The actual reported failure: the AI's SEARCH had spaces around the
    // braces that the real code did not.
    $original = 'const skinMaterial = new THREE.MeshStandardMaterial({color: 0xffdbac});';
    $patches = [['search' => 'const skinMaterial = new THREE.MeshStandardMaterial({ color: 0xffdbac });', 'replace' => 'const skinMaterial = new THREE.MeshStandardMaterial({color: 0xfff0d0});']];
    $result = art_piece_apply_refine_patches($original, $patches);
    assert_contains($result, '0xfff0d0');
});

test('Tolerates the AI removing whitespace the original code has', function () {
    // The reverse direction — must not require "more" whitespace either.
    $original = 'const skinMaterial = new THREE.MeshStandardMaterial({ color: 0xffdbac });';
    $patches = [['search' => 'const skinMaterial = new THREE.MeshStandardMaterial({color: 0xffdbac});', 'replace' => 'const skinMaterial = new THREE.MeshStandardMaterial({color: 0xfff0d0});']];
    $result = art_piece_apply_refine_patches($original, $patches);
    assert_contains($result, '0xfff0d0');
});

test('Tolerates indentation/newline differences in a multi-line SEARCH block', function () {
    $original = "line1\n    line2WithIndent\nline3";
    $patches = [['search' => "line1\nline2WithIndent\nline3", 'replace' => 'REPLACED']];
    assert_eq(art_piece_apply_refine_patches($original, $patches), 'REPLACED');
});

test('Whitespace tolerance still preserves everything outside the match exactly', function () {
    $original = 'BEFORE_UNTOUCHED const m = new THREE.MeshStandardMaterial({color: 0xffdbac}); AFTER_UNTOUCHED';
    $patches = [['search' => '{ color: 0xffdbac }', 'replace' => '{color: 0xfff0d0}']];
    $result = art_piece_apply_refine_patches($original, $patches);
    assert_contains($result, 'BEFORE_UNTOUCHED');
    assert_contains($result, 'AFTER_UNTOUCHED');
    assert_contains($result, '0xfff0d0');
});

test('A genuine content difference (not just whitespace) is still rejected', function () {
    // The fallback must not become content-fuzzy — every actual token must
    // still match, only whitespace between tokens is flexible.
    assert_throws(fn() => art_piece_apply_refine_patches('color: 0xffdbac', [['search' => 'color: 0xAAAAAA', 'replace' => 'x']]), 'did not match');
});

test('Ambiguous matches are still rejected even via the whitespace-tolerant path', function () {
    // Neither occurrence is an *exact* match for the single-spaced search
    // (both have two spaces), so this only reaches the fallback path — which
    // must still correctly detect that it now matches two locations.
    assert_throws(fn() => art_piece_apply_refine_patches("a  b\na  b", [['search' => 'a b', 'replace' => 'x']]), 'ambiguous');
});

test('c2 generation prompt still mandates canvas.width/height over hardcoded pixels', function () {
    // Regression guard: future c2 pieces stay consistent across rendering
    // surfaces (public view, admin preview, thumbnail, Immersive) because
    // piece-runtime.js's sizeCanvas() now gives c2 a fixed canonical
    // intrinsic resolution everywhere — but that guarantee is only useful
    // if the AI keeps being told to read canvas.width/height dynamically
    // rather than hardcoding numbers. If this instruction is ever removed
    // from the prompt, future pieces could still vary in *other* ways this
    // fix doesn't cover (e.g. literally different canvas APIs).
    $prompt = art_piece_generation_system_prompt('c2');
    assert_contains($prompt, 'new c2.Renderer(canvas)');
    assert_contains($prompt, 'canvas.width');
    assert_contains($prompt, 'canvas.height');
});

test('c2 refine prompt still forbids hardcoded pixel values', function () {
    // Same guarantee, for the AI Refine path — a refinement could otherwise
    // silently reintroduce hardcoded-pixel positioning into an
    // already-working piece.
    $prompt = art_piece_refine_system_prompt('c2');
    assert_contains($prompt, 'canvas.width');
});

test('c2 interactive prompt requires native pointer interaction while preserving c2 runtime constraints', function () {
    $prompt = art_piece_generation_system_prompt('c2_interactive');
    assert_contains($prompt, 'canvas.addEventListener()');
    assert_contains($prompt, 'pointerdown');
    assert_contains($prompt, 'touchstart');
    assert_contains($prompt, 'const { c2, canvas, startFrame } = runtime');
    assert_contains($prompt, 'NEVER use');
    assert_contains($prompt, 'c2.Mouse');
});

test('c2 interactive mode persists as c2 engine', function () {
    assert_eq(art_piece_generation_mode_to_engine('c2_interactive'), 'c2');
    assert_eq(art_piece_generation_mode_to_engine('aframe'), 'aframe');
});

test('generation mode helpers preserve explicit c2 interactive mode and legacy fallback', function () {
    assert_eq(art_piece_normalize_generation_mode('c2_interactive', 'c2'), 'c2_interactive');
    assert_eq(art_piece_version_generation_mode(['generation_mode' => 'c2_interactive', 'engine' => 'c2']), 'c2_interactive');
    assert_true(art_piece_is_c2_interactive_code("canvas.addEventListener('pointerdown', () => {});"), 'Expected direct pointer listener to count as interactive C2 code.');
    assert_eq(
        art_piece_version_generation_mode([
            'engine' => 'c2',
            'html_code' => '<canvas id="piece-canvas"></canvas>',
            'generated_code' => "canvas.addEventListener('pointerdown', () => {});",
        ]),
        'c2_interactive'
    );
});

test('generation mode labels expose C2.js Interactive distinctly', function () {
    assert_eq(art_piece_generation_mode_label('c2_interactive'), 'C2.js Interactive');
    assert_eq(art_piece_generation_mode_label('c2'), 'C2.js');
});

test('all piece modes offer camera by default with engine-aware placement', function () {
    foreach (['p5', 'c2', 'svg', 'c2_interactive', 'three', 'aframe'] as $mode) {
        assert_eq(art_piece_camera_overlay_default($mode), 1, "Expected {$mode} camera overlay to default on.");
        $capabilities = piece_sound_capability_contract($mode, [], (bool) art_piece_camera_overlay_default($mode));
        assert_true($capabilities['camera_view'], "Expected {$mode} camera view capability.");
        assert_true($capabilities['camera_opacity'], "Expected {$mode} camera opacity capability.");
        assert_true(!$capabilities['sound'], "Expected {$mode} camera capability without fabricated sound.");
        $expectedPlacement = in_array($mode, ['three', 'aframe'], true) ? 'background' : 'overlay';
        assert_eq($capabilities['camera_placement'], $expectedPlacement, "Expected {$mode} placement default.");
    }
});

test('2D camera overlay backfill is dual-shipped and preserves explicit choices', function () {
    $migration = file_get_contents(__DIR__ . '/../docs/migrations/2026-07-11-default-2d-camera-overlay.sql');
    $setup = file_get_contents(__DIR__ . '/../scripts/setup-database.php');
    foreach ([$migration, $setup] as $source) {
        assert_contains($source, 'SET camera_overlay = 1');
        assert_contains($source, 'WHERE camera_overlay IS NULL');
        assert_contains($source, "IN ('p5', 'c2', 'svg')");
    }
    assert_not_contains($migration, "IN ('p5', 'c2', 'c2_interactive', 'svg')");
});

test('regular piece camera and opacity controls share the existing piece-controls panel', function () {
    $view = file_get_contents(__DIR__ . '/../public/app/views/partials/piece-stage.php');
    $panelAt = strpos($view, 'data-piece-sound-panel role="region" aria-label="Piece controls"');
    $cameraAt = strpos($view, 'data-piece-sound-camera-bg-row');
    $opacityAt = strpos($view, 'data-piece-sound-camera-opacity-row');
    assert_true($panelAt !== false && $cameraAt !== false && $opacityAt !== false);
    assert_true($panelAt < $cameraAt && $cameraAt < $opacityAt, 'Expected camera approval and opacity inside the shared regular-view controls panel.');

    $form = file_get_contents(__DIR__ . '/../public/app/views/admin/pieces/form.php');
    assert_contains($form, "background = ['three', 'aframe'].includes(engine || '')");
    assert_contains($form, 'cameraOverlayWasChanged = true;');
});

test('A-Frame system prompt exists', function () {
    $prompt = art_piece_generation_system_prompt('aframe');
    assert_contains($prompt, 'A-Frame');
    assert_contains($prompt, '<a-scene id="scene" embedded>');
    assert_contains($prompt, 'window.sketch');
    assert_contains($prompt, 'Do NOT include <script>');
    assert_contains($prompt, 'ONLY when the user prompt explicitly names');
});

test('A-Frame prompt names the valid easing vocabulary', function () {
    $prompt = art_piece_generation_system_prompt('aframe');
    assert_contains($prompt, 'easeInOutQuad');
    assert_contains($prompt, 'ease-in-out');
    assert_contains($prompt, 'c.easing is not a function');
});

test('A-Frame easing validator accepts every name A-Frame resolves', function () {
    foreach (['linear', 'easeInQuad', 'easeOutCubic', 'easeInOutSine', 'easeOutElastic', 'easeInOutBounce'] as $easing) {
        validate_aframe_animation_easings('<a-box animation="property: rotation; easing: ' . $easing . '"></a-box>');
    }
    // No easing at all is valid — the attribute is optional.
    validate_aframe_animation_easings('<a-box animation="property: rotation; dur: 2000"></a-box>');
});

test('A-Frame easing validator rejects CSS easing names, which throw at runtime', function () {
    // Observed on piece 120: six stored versions used `ease-in-out`, A-Frame's
    // anime.js lookup returned undefined, and `c.easing is not a function`
    // killed entity init — leaving a bare sky and a flat cyan thumbnail.
    foreach (['ease-in-out', 'ease-in', 'ease-out', 'ease'] as $easing) {
        assert_throws(
            fn() => validate_aframe_animation_easings('<a-entity animation__spin="easing: ' . $easing . '"></a-entity>'),
            'easing is not supported'
        );
    }
});

test('A-Frame easing failure names the offending value so one repair fixes it', function () {
    assert_throws(
        fn() => validate_aframe_animation_easings('<a-box animation="easing: ease-in-out"></a-box>'),
        'ease-in-out'
    );
    // Every bad value at once, not just the first.
    assert_throws(
        fn() => validate_aframe_animation_easings('<a-box animation="easing: ease-in"></a-box><a-box animation="easing: bogus"></a-box>'),
        'bogus'
    );
});

test('A-Frame easing is validated by the document preflight, not just in isolation', function () {
    // Mirrors the piece-120 markup that shipped six times.
    $bad = '<a-scene id="scene" embedded><a-box position="0 1 -3" animation="property: rotation; to: 0 360 0; loop: true; dur: 4000; easing: ease-in-out"></a-box></a-scene>';
    $css = '#scene { width: 100%; height: 100%; }';
    $js = 'window.sketch = ({ AFRAME, scene, startFrame }) => { startFrame(() => {}); };';
    assert_throws(
        fn() => art_piece_preflight_document('aframe', $bad, $css, $js),
        'easing is not supported'
    );

    // The same scene with a valid easing still passes, so the check is not
    // simply rejecting animated A-Frame scenes.
    $good = str_replace('easing: ease-in-out', 'easing: easeInOutQuad', $bad);
    $result = art_piece_preflight_document('aframe', $good, $css, $js);
    assert_eq($result['html'], $good);
});

test('generation prompts document same-origin CMS media for each engine', function () {
    assert_contains(art_piece_generation_system_prompt('p5'), "p.loadImage('/image/{id}')");
    assert_contains(art_piece_generation_system_prompt('p5'), "p.loadImage('/api/media-assets/{id}')");
    assert_contains(art_piece_generation_system_prompt('p5'), 'drawImageCover');
    assert_contains(art_piece_generation_system_prompt('three'), "new THREE.TextureLoader().load('/image/{id}')");
    assert_contains(art_piece_generation_system_prompt('three'), "new THREE.TextureLoader().load('/api/media-assets/{id}')");
    assert_contains(art_piece_generation_system_prompt('three'), 'coverTexture');
    assert_contains(art_piece_generation_system_prompt('c2'), "runtime.loadImage('/image/{id}')");
    assert_contains(art_piece_generation_system_prompt('c2'), "runtime.loadImage('/api/media-assets/{id}')");
    assert_contains(art_piece_generation_system_prompt('c2'), 'runtime.drawImageCover');
    assert_contains(art_piece_generation_system_prompt('c2_interactive'), "runtime.loadImage('/image/{id}')");
    assert_contains(art_piece_generation_system_prompt('c2_interactive'), "runtime.loadImage('/api/media-assets/{id}')");
    assert_contains(art_piece_generation_system_prompt('c2_interactive'), 'runtime.drawImageCover');
    assert_contains(art_piece_generation_system_prompt('svg'), '<image href="/image/{id}"');
    assert_contains(art_piece_generation_system_prompt('svg'), '<image href="/api/media-assets/{id}"');
    assert_contains(art_piece_generation_system_prompt('aframe'), '<img id="asset-id" src="/image/{id}">');
    assert_contains(art_piece_generation_system_prompt('aframe'), '<img id="asset-id" src="/api/media-assets/{id}">');
});

test('Three.js model capability prompt preserves uploaded model materials', function () {
    $prompt = art_piece_model_capability_prompt('three');
    assert_contains($prompt, 'Preserve the loaded model');
    assert_contains($prompt, 'embedded materials');
    assert_contains($prompt, 'textures');
    assert_contains($prompt, 'do NOT replace loaded meshes');
});

test('prompt media intent parser accepts loose image and photo ID phrasing', function () {
    assert_eq(art_piece_extract_prompt_media_refs('integrate image ID 94 as the background'), ['/image/94']);
    assert_eq(art_piece_extract_prompt_media_refs('integrate image with an ID of 94 as the background'), ['/image/94']);
    assert_eq(art_piece_extract_prompt_media_refs('integrate image 94 as the background'), ['/image/94']);
    assert_eq(art_piece_extract_prompt_media_refs('integrate photo ID 94 as the background'), ['/image/94']);
    assert_eq(art_piece_extract_prompt_media_refs('apply picture ID 94 as the texture'), ['/image/94']);
    assert_eq(art_piece_extract_prompt_media_refs('use /image/94 and /media/12'), ['/image/94', '/media/12']);
});

test('prompt media intent parser accepts media asset ID phrasing', function () {
    assert_eq(art_piece_extract_prompt_media_refs('use media asset ID 77'), ['/api/media-assets/77']);
    assert_eq(art_piece_extract_prompt_media_refs('use media asset with an ID of 77 as the background'), ['/api/media-assets/77']);
    assert_eq(art_piece_extract_prompt_media_refs('apply media asset 77 as the texture'), ['/api/media-assets/77']);
    assert_eq(art_piece_extract_prompt_media_refs('use image ID 3 and media asset ID 4'), ['/image/3', '/api/media-assets/4']);
});

test('prompt media intent parser accepts native uploaded media ID phrasing', function () {
    assert_eq(art_piece_extract_prompt_media_refs('use media ID 194'), ['/media/194']);
    assert_eq(art_piece_extract_prompt_media_refs('load media 194 as the GLB model'), ['/media/194']);
    assert_eq(art_piece_extract_prompt_media_refs('use /media/194 as the 3D model'), ['/media/194']);
});

test('prompt media policy rejects unprompted CMS media', function () {
    assert_throws(
        fn() => validate_art_piece_prompted_media_refs([], '<div id="canvas-container"></div>', '', "window.sketch = (p) => { p.preload = () => { p.loadImage('/image/3'); }; };"),
        'explicitly names'
    );
});

test('prompt media policy accepts explicitly requested CMS media', function () {
    $allowed = art_piece_extract_prompt_media_refs('make image ID 94 the background');
    validate_art_piece_prompted_media_refs($allowed, '<div id="canvas-container"></div>', '', "window.sketch = (p) => { p.preload = () => { p.loadImage('/image/94'); }; };", [], true);
});

test('prompt media policy accepts image with an ID phrasing', function () {
    $allowed = art_piece_extract_prompt_media_refs('make the image with an ID of 94 the background');
    validate_art_piece_prompted_media_refs($allowed, '<div id="canvas-container"></div>', '', "window.sketch = (p) => { p.preload = () => { p.loadImage('/image/94'); }; };", [], true);
});

test('prompt media policy accepts media asset with an ID phrasing', function () {
    $allowed = art_piece_extract_prompt_media_refs('apply media asset ID 94 as the texture');
    validate_art_piece_prompted_media_refs($allowed, '<div id="canvas-container"></div>', '', "window.sketch = (p) => { p.preload = () => { p.loadImage('/api/media-assets/94'); }; };", [], true);
});

test('prompt media policy accepts native uploaded media model paths', function () {
    $allowed = art_piece_extract_prompt_media_refs('use media ID 194 as the GLB model');
    validate_art_piece_prompted_media_refs(
        $allowed,
        '<div id="container"></div>',
        '',
        "window.sketch = ({ THREE }) => { new THREE.GLTFLoader().load('/media/194', gltf => {}); };",
        [],
        true
    );
});

test('prompt media policy rejects a different image than the one requested', function () {
    $allowed = art_piece_extract_prompt_media_refs('make image ID 94 the background');
    assert_throws(
        fn() => validate_art_piece_prompted_media_refs($allowed, '<div id="canvas-container"></div>', '', "window.sketch = (p) => { p.preload = () => { p.loadImage('/image/3'); }; };", [], true),
        'Unexpected reference'
    );
});

test('prompt media policy rejects media asset path when only image/photo prompt was given', function () {
    $allowed = art_piece_extract_prompt_media_refs('make photo ID 94 the background');
    assert_throws(
        fn() => validate_art_piece_prompted_media_refs($allowed, '<div id="canvas-container"></div>', '', "window.sketch = (p) => { p.preload = () => { p.loadImage('/api/media-assets/94'); }; };", [], true),
        'Unexpected reference'
    );
});

test('prompt media policy rejects image path when only media asset prompt was given', function () {
    $allowed = art_piece_extract_prompt_media_refs('apply media asset ID 94 as the texture');
    assert_throws(
        fn() => validate_art_piece_prompted_media_refs($allowed, '<div id="canvas-container"></div>', '', "window.sketch = (p) => { p.preload = () => { p.loadImage('/image/94'); }; };", [], true),
        'Unexpected reference'
    );
});

test('prompt media policy accepts both route families when both are explicitly requested', function () {
    $allowed = art_piece_extract_prompt_media_refs('use image ID 94 and media asset ID 77 in the piece');
    validate_art_piece_prompted_media_refs(
        $allowed,
        '<div id="canvas-container"></div>',
        '',
        "window.sketch = (p) => { p.preload = () => { p.loadImage('/image/94'); p.loadImage('/api/media-assets/77'); }; };",
        [],
        true
    );
});

test('prompt media policy allows existing refine media but rejects newly introduced unprompted media', function () {
    validate_art_piece_prompted_media_refs([], '<div id="canvas-container"></div>', '', "window.sketch = (p) => { p.preload = () => { p.loadImage('/image/2'); }; };", ['/image/2'], false);
    assert_throws(
        fn() => validate_art_piece_prompted_media_refs([], '<div id="canvas-container"></div>', '', "window.sketch = (p) => { p.preload = () => { p.loadImage('/image/2'); p.loadImage('/image/3'); }; };", ['/image/2'], false),
        'Unexpected reference'
    );
});

test('p5 preflight accepts same-origin CMS image loading', function () {
    $html = '<div id="canvas-container"></div>';
    $js = "let img; window.sketch = (p) => { p.preload = () => { img = p.loadImage('/image/2'); }; p.setup = () => { p.createCanvas(400, 300); }; p.draw = () => { if (img) p.image(img, 0, 0, p.width, p.height); }; };";
    $result = art_piece_preflight_document('p5', $html, '#canvas-container{width:100%;height:100%;}', $js);
    assert_eq($result['js'], $js);
});

test('p5 preflight accepts local cover-image helper using CMS media', function () {
    $html = '<div id="canvas-container"></div>';
    $js = "let img; window.sketch = (p) => { p.preload = () => { img = p.loadImage('/image/3'); }; p.setup = () => { p.createCanvas(400, 300); }; function drawImageCover(image, x, y, width, height) { p.image(image, x, y, width, height, 0, 0, image.width, image.height); } p.draw = () => { if (img) drawImageCover(img, 0, 0, p.width, p.height); }; };";
    $result = art_piece_preflight_document('p5', $html, '#canvas-container{width:100%;height:100%;}', $js);
    assert_contains($result['js'], 'drawImageCover');
});

test('p5 preflight rejects remote image loading', function () {
    assert_throws(
        fn() => art_piece_preflight_document('p5', '<div id="canvas-container"></div>', '', "window.sketch = (p) => { p.preload = () => { p.loadImage('https://example.com/cat.png'); }; };"),
        'same-origin CMS media'
    );
});

test('Three.js preflight accepts same-origin CMS texture loading', function () {
    $html = '<div id="container"></div>';
    $js = "window.sketch = (runtime) => { const { THREE, canvas } = runtime; const texture = new THREE.TextureLoader().load('/image/2'); texture.colorSpace = THREE.SRGBColorSpace; const material = new THREE.MeshBasicMaterial({ map: texture }); };";
    $result = art_piece_preflight_document('three', $html, '#container{width:100%;height:100%;}', $js);
    assert_contains($result['js'], "TextureLoader");
});

test('Three.js preflight accepts GLB model loading while preserving materials', function () {
    $html = '<div id="container"></div>';
    $js = "window.sketch = ({ THREE }) => { const scene = new THREE.Scene(); new THREE.GLTFLoader().load('/media/194', gltf => { gltf.scene.traverse(child => { if (child.isMesh) { child.castShadow = true; child.receiveShadow = true; } }); scene.add(gltf.scene); }); };";
    $result = art_piece_preflight_document('three', $html, '#container{width:100%;height:100%;}', $js);
    assert_contains($result['js'], "GLTFLoader");
});

test('Three.js preflight rejects GLB model material replacement', function () {
    assert_throws(
        fn() => art_piece_preflight_document('three', '<div id="container"></div>', '', "window.sketch = ({ THREE }) => { const loader = new THREE.GLTFLoader(); loader.load('/media/194', gltf => { gltf.scene.traverse(child => { if (child.isMesh) { child.material = new THREE.MeshStandardMaterial({ color: 0xffffff }); } }); }); };"),
        'model materials must be preserved'
    );
});

test('Three.js preflight accepts camera-frame cover texture helper', function () {
    $html = '<div id="container"></div>';
    $js = "window.sketch = (runtime) => { const { THREE } = runtime; function coverTexture(texture, backgroundWidth, backgroundHeight) { texture.repeat.set(1, 1); texture.offset.set(0, 0); } const texture = new THREE.TextureLoader().load('/image/3', () => coverTexture(texture, 16, 9)); const plane = new THREE.Mesh(new THREE.PlaneGeometry(16, 9), new THREE.MeshBasicMaterial({ map: texture })); };";
    $result = art_piece_preflight_document('three', $html, '#container{width:100%;height:100%;}', $js);
    assert_contains($result['js'], 'coverTexture');
});

test('Three.js preflight rejects remote texture loading', function () {
    assert_throws(
        fn() => art_piece_preflight_document('three', '<div id="container"></div>', '', "window.sketch = (runtime) => { const texture = new THREE.TextureLoader().load('https://example.com/texture.png'); };"),
        'same-origin CMS media'
    );
});

test('C2 preflight accepts runtime media helpers', function () {
    $html = '<canvas id="piece-canvas"></canvas>';
    $js = "window.sketch = (runtime) => { const { c2, canvas, startFrame } = runtime; const renderer = new c2.Renderer(canvas); const img = runtime.loadImage('/image/2'); startFrame(() => { renderer.clear('#000'); runtime.drawImage(img, 0, 0, canvas.width, canvas.height); }); };";
    $result = art_piece_preflight_document('c2', $html, '#piece-canvas{width:100%;height:100%;}', $js);
    assert_contains($result['js'], 'runtime.drawImage');
});

test('C2 preflight accepts runtime cover media helper', function () {
    $html = '<canvas id="piece-canvas"></canvas>';
    $js = "window.sketch = (runtime) => { const { c2, canvas, startFrame } = runtime; const renderer = new c2.Renderer(canvas); const img = runtime.loadImage('/image/3'); startFrame(() => { renderer.clear('#000'); runtime.drawImageCover(img, 0, 0, canvas.width, canvas.height); }); };";
    $result = art_piece_preflight_document('c2', $html, '#piece-canvas{width:100%;height:100%;}', $js);
    assert_contains($result['js'], 'runtime.drawImageCover');
});

test('C2 preflight rejects raw canvas image APIs', function () {
    assert_throws(
        fn() => art_piece_preflight_document('c2', '<canvas id="piece-canvas"></canvas>', '', "window.sketch = (runtime) => { const ctx = runtime.canvas.getContext('2d'); const img = new Image(); ctx.drawImage(img, 0, 0); };"),
        'raw canvas image APIs'
    );
});

test('C2 preflight rejects remote runtime media loading', function () {
    assert_throws(
        fn() => art_piece_preflight_document('c2', '<canvas id="piece-canvas"></canvas>', '', "window.sketch = (runtime) => { runtime.loadImage('https://example.com/x.png'); };"),
        'same-origin CMS media'
    );
});

test('C2 interactive preflight rejects code with no direct interaction hooks', function () {
    assert_throws(
        fn() => art_piece_preflight_document(
            'c2',
            '<canvas id="piece-canvas"></canvas>',
            '',
            "window.sketch = (runtime) => { const { c2, canvas, startFrame } = runtime; const renderer = new c2.Renderer(canvas); startFrame(() => { renderer.clear('#000'); renderer.circle(canvas.width / 2, canvas.height / 2, 40); }); };",
            'c2_interactive'
        ),
        'requires explicit pointer, mouse, touch, or click interaction hooks'
    );
});

test('C2 interactive preflight accepts code with direct interaction hooks', function () {
    $js = "window.sketch = (runtime) => { const { c2, canvas, startFrame } = runtime; const renderer = new c2.Renderer(canvas); let burst = 0; canvas.addEventListener('pointerdown', () => { burst = 1; }); startFrame(() => { renderer.clear('#000'); renderer.circle(canvas.width / 2, canvas.height / 2, 40 + burst * 20); burst *= 0.96; }); };";
    $result = art_piece_preflight_document(
        'c2',
        '<canvas id="piece-canvas"></canvas>',
        '',
        $js,
        'c2_interactive'
    );
    assert_contains($result['js'], "canvas.addEventListener('pointerdown'");
});

test('SVG preflight accepts same-origin CMS image elements', function () {
    $html = '<svg viewBox="0 0 800 600" xmlns="http://www.w3.org/2000/svg" width="100%" height="100%"><image href="/image/2" x="0" y="0" width="800" height="600"/></svg>';
    $result = art_piece_preflight_document('svg', $html, 'svg { display:block; width:100%; height:100%; }', 'window.sketch = () => {};');
    assert_eq($result['html'], $html);
});

test('SVG preflight rejects remote image elements', function () {
    assert_throws(
        fn() => art_piece_preflight_document('svg', '<svg viewBox="0 0 800 600" xmlns="http://www.w3.org/2000/svg"><image href="https://example.com/x.png"/></svg>', '', 'window.sketch = () => {};'),
        'same-origin CMS media'
    );
});

test('A-Frame preflight accepts a minimal safe scene', function () {
    $html = '<a-scene id="scene" embedded><a-sky color="#101014"></a-sky><a-box position="0 1 -3" color="#ffcc00" animation="property: rotation; to: 0 360 0; loop: true; dur: 4000"></a-box></a-scene>';
    $css = '#scene { width: 100%; height: 100%; }';
    $js = 'window.sketch = ({ AFRAME, scene, startFrame }) => { startFrame(() => {}); };';
    $result = art_piece_preflight_document('aframe', $html, $css, $js);
    assert_eq($result['html'], $html);
});

test('A-Frame preflight rejects missing scene root', function () {
    assert_throws(
        fn() => art_piece_preflight_document('aframe', '<a-box></a-box>', '', 'window.sketch = ({ scene }) => {};'),
        '<a-scene'
    );
});

test('A-Frame preflight rejects external assets', function () {
    assert_throws(
        fn() => art_piece_preflight_document('aframe', '<a-scene id="scene" embedded><a-image src="https://example.com/x.png"></a-image></a-scene>', '', 'window.sketch = ({ scene }) => {};'),
        'same-origin CMS media'
    );
});

test('A-Frame preflight accepts same-origin CMS image assets', function () {
    $html = '<a-scene id="scene" embedded><a-assets><img id="my-logo" src="/image/2"></a-assets><a-plane src="#my-logo" rotation="-90 0 0" width="9" height="9"></a-plane></a-scene>';
    $result = art_piece_preflight_document('aframe', $html, '', 'window.sketch = ({ scene }) => {};');
    assert_eq($result['html'], $html);
});

test('A-Frame preflight accepts same-origin uploaded model assets', function () {
    $html = '<a-scene id="scene" embedded><a-assets><a-asset-item id="model" src="/media/194"></a-asset-item></a-assets><a-entity gltf-model="#model" position="0 1 -3"></a-entity></a-scene>';
    $result = art_piece_preflight_document('aframe', $html, '', 'window.sketch = ({ scene }) => {};');
    assert_eq($result['html'], $html);
});

test('A-Frame refine rejects removing the identity scale as a visual no-op', function () {
    $before = '<a-entity id="center" gltf-model="#centerpiece" position="0 0 -3" scale="1 1 1"></a-entity>';
    $after = '<a-entity id="center" gltf-model="#centerpiece" position="0 0 -3"></a-entity>';
    assert_eq(
        art_piece_refine_has_meaningful_change('aframe', $before, $after, '', '', '', ''),
        false
    );
});

test('A-Frame refine accepts a real model placement change', function () {
    $before = '<a-entity id="center" gltf-model="#centerpiece" position="0 0 -3"></a-entity>';
    $after = '<a-entity id="center" gltf-model="#centerpiece" position="0 1 -4" scale="2 2 2"></a-entity>';
    assert_eq(
        art_piece_refine_has_meaningful_change('aframe', $before, $after, '', '', '', ''),
        true
    );
});

test('A-Frame runtime and export bootstrap include model fit diagnostics', function () {
    $runtime = (string) file_get_contents(__DIR__ . '/../public/assets/js/piece-runtime.js');
    assert_contains($runtime, 'installAFrameModelDiagnostics(scene);');
    assert_contains($runtime, "entity.addEventListener('model-loaded'");
    assert_contains($runtime, "entity.addEventListener('model-error'");
    assert_contains($runtime, 'recoverBinaryModel');
    assert_contains($runtime, 'GLTFLoader.parse');
    assert_contains($runtime, 'targetSize = 3');

    $export = piece_export_aframe_model_diagnostics_script();
    assert_contains($export, 'installAFrameModelDiagnostics(scene)');
    assert_contains($export, "entity.addEventListener('model-loaded'");
    assert_contains($export, "entity.addEventListener('model-error'");
    assert_contains($export, 'recoverBinaryModel');
    assert_contains($export, 'GLTFLoader.parse');
    assert_contains($export, 'targetSize = 3');
});

test('A-Frame preflight rejects remote model assets', function () {
    assert_throws(
        fn() => art_piece_preflight_document('aframe', '<a-scene id="scene" embedded><a-assets><a-asset-item id="model" src="https://example.com/model.glb"></a-asset-item></a-assets><a-entity gltf-model="#model"></a-entity></a-scene>', '', 'window.sketch = ({ scene }) => {};'),
        'same-origin uploaded GLTF/GLB'
    );
});

test('A-Frame preflight rejects undefined asset references', function () {
    assert_throws(
        fn() => art_piece_preflight_document('aframe', '<a-scene id="scene" embedded><a-plane src="#missing"></a-plane></a-scene>', '', 'window.sketch = ({ scene }) => {};'),
        'defined in <a-assets>'
    );
});

test('A-Frame preflight rejects webcam or media capture', function () {
    assert_throws(
        fn() => art_piece_preflight_document('aframe', '<a-scene id="scene" embedded></a-scene>', '', 'window.sketch = () => { navigator.mediaDevices.getUserMedia({ video: true }); };'),
        'webcam'
    );
});

test('A-Frame preflight rejects hidden scene CSS', function () {
    assert_throws(
        fn() => art_piece_preflight_document('aframe', '<a-scene id="scene" embedded></a-scene>', '#scene { display: none; }', 'window.sketch = ({ scene }) => {};'),
        'display: none'
    );
});

test('default art starter templates pass preflight', function () {
    $templates = require __DIR__ . '/../public/app/config/art-starter-templates.php';
    assert_eq(count($templates), 6);
    foreach ($templates as $template) {
        $engine = (string) $template['engine'];
        art_piece_preflight_document(
            $engine,
            (string) $template['html_code'],
            (string) $template['css_code'],
            (string) $template['js_code']
        );
    }
});

test('starter templates demonstrate CMS foreground photo ID 2', function () {
    $templates = require __DIR__ . '/../public/app/config/art-starter-templates.php';
    foreach ($templates as $template) {
        $combined = (string) $template['html_code'] . "\n" . (string) $template['css_code'] . "\n" . (string) $template['js_code'];
        assert_contains($combined, '/image/2', (string) ($template['template_key'] ?? 'template'));
    }
});

test('starter templates demonstrate full-frame CMS background photo ID 3', function () {
    $templates = require __DIR__ . '/../public/app/config/art-starter-templates.php';
    foreach ($templates as $template) {
        $combined = (string) $template['html_code'] . "\n" . (string) $template['css_code'] . "\n" . (string) $template['js_code'];
        assert_contains($combined, '/image/3', (string) ($template['template_key'] ?? 'template'));
    }
});

test('starter templates expose editable foreground and full-frame background sizing', function () {
    $templates = require __DIR__ . '/../public/app/config/art-starter-templates.php';
    $byKey = [];
    foreach ($templates as $template) {
        $byKey[(string) $template['template_key']] = (string) $template['html_code'] . "\n" . (string) $template['css_code'] . "\n" . (string) $template['js_code'];
    }

    foreach (['p5_default', 'c2_default', 'c2_interactive_default'] as $key) {
        assert_contains($byKey[$key], 'backgroundWidth');
        assert_contains($byKey[$key], 'backgroundHeight');
        assert_contains($byKey[$key], 'portraitWidth');
        assert_contains($byKey[$key], 'portraitHeight');
    }

    assert_contains($byKey['three_default'], 'backgroundDepth');
    assert_contains($byKey['three_default'], 'backgroundWidth');
    assert_contains($byKey['three_default'], 'backgroundHeight');
    assert_contains($byKey['three_default'], 'PlaneGeometry(backgroundWidth, backgroundHeight)');

    assert_contains($byKey['aframe_default'], 'id="background-plane"');
    assert_contains($byKey['aframe_default'], 'backgroundDistance');
    assert_contains($byKey['aframe_default'], 'backgroundWidth');
    assert_contains($byKey['aframe_default'], 'backgroundHeight');
    assert_contains($byKey['aframe_default'], "backgroundPlane.setAttribute('width', backgroundWidth)");
    assert_contains($byKey['aframe_default'], 'portraitWidth');
    assert_contains($byKey['aframe_default'], 'portraitHeight');

    assert_contains($byKey['svg_default'], '<image href="/image/3" x="0" y="0" width="800" height="600"');
    assert_contains($byKey['svg_default'], '<image href="/image/2" x="312" y="212" width="176" height="176"');
});

test('starter templates use cover helpers for full-frame raster backgrounds', function () {
    $templates = require __DIR__ . '/../public/app/config/art-starter-templates.php';
    $byKey = [];
    foreach ($templates as $template) {
        $byKey[(string) $template['template_key']] = (string) $template['html_code'] . "\n" . (string) $template['css_code'] . "\n" . (string) $template['js_code'];
    }

    assert_contains($byKey['p5_default'], 'function drawImageCover');
    assert_contains($byKey['p5_default'], 'drawImageCover(backdrop, 0, 0, backgroundWidth, backgroundHeight)');
    assert_contains($byKey['c2_default'], 'runtime.drawImageCover(backdrop, 0, 0, backgroundWidth, backgroundHeight)');
    assert_contains($byKey['three_default'], 'function coverTexture');
    assert_contains($byKey['three_default'], "textureLoader.load('/image/3'");
    assert_contains($byKey['three_default'], 'camera.add(backgroundPlane)');
});

test('piece export document creates standalone download HTML without presentation controls', function () {
    $_ENV['PUBLIC_SITE_URL'] = '';
    putenv('PUBLIC_SITE_URL');
    $_SERVER['HTTP_HOST'] = 'example.test';
    $_SERVER['HTTPS'] = 'on';
    $piece = ['id' => 42, 'title' => 'Portable Test Piece', 'engine' => 'p5'];
    $version = [
        'engine' => 'p5',
        'html_code' => '<div id="canvas-container"></div>',
        'css_code' => '#canvas-container{width:100%;height:100%;background:url("media/example.png");}',
        'generated_code' => "let img; window.sketch = (p) => { p.preload = () => { img = p.loadImage('image/83'); }; p.setup = () => { p.createCanvas(100, 100); }; p.draw = () => { p.background(0); }; }; const asset = 'api/media-assets/83';",
    ];

    $document = piece_export_document($piece, $version);
    assert_contains($document, '<!DOCTYPE html>');
    assert_contains($document, '<body>');
    assert_contains($document, '<div id="runtime-root"><div id="canvas-container"></div></div>');
    assert_contains($document, 'https://cdnjs.cloudflare.com/ajax/libs/p5.js/1.9.0/p5.min.js');
    assert_contains($document, 'https://example.test/image/83');
    assert_contains($document, 'https://example.test/media/example.png');
    assert_contains($document, 'https://example.test/api/media-assets/83');
    assert_contains($document, 'window.sketch = (p)');
    assert_contains($document, 'window.__creatrExportCapture = {');
    assert_not_contains($document, 'window.CreatrPieceDownload = {');
    assert_not_contains($document, 'if (!supportsScreenshot || !button) return;');
    assert_not_contains($document, 'Immersive View');
    assert_not_contains($document, 'copyEmbed');
    assert_eq(piece_export_filename($piece), 'portable-test-piece.zip');
});

test('piece export document uses CDN imports for every engine', function () {
    $_ENV['PUBLIC_SITE_URL'] = '';
    putenv('PUBLIC_SITE_URL');
    $cases = [
        'p5' => 'https://cdnjs.cloudflare.com/ajax/libs/p5.js/1.9.0/p5.min.js',
        'c2' => 'https://cdn.jsdelivr.net/npm/c2.js@1.0.9/dist/c2.min.js',
        'three' => 'https://cdn.jsdelivr.net/npm/three@0.160.0/build/three.module.js',
        'aframe' => 'https://aframe.io/releases/1.6.0/aframe.min.js',
    ];

    foreach ($cases as $engine => $cdn) {
        $document = piece_export_document(
            ['id' => 7, 'title' => strtoupper($engine), 'engine' => $engine],
            [
                'engine' => $engine,
                'html_code' => $engine === 'aframe'
                    ? '<a-scene id="scene" embedded><a-box position="0 1 -3"></a-box></a-scene>'
                    : ($engine === 'c2' ? '<canvas id="piece-canvas"></canvas>' : '<div id="' . ($engine === 'three' ? 'container' : 'canvas-container') . '"></div>'),
                'css_code' => '',
                'generated_code' => $engine === 'aframe'
                    ? 'window.sketch = ({ AFRAME, scene, startFrame }) => { startFrame(() => {}); };'
                    : 'window.sketch = () => {};',
            ]
        );
        assert_contains($document, $cdn, $engine);
    }

    $aframeDocument = piece_export_document(
        ['id' => 90, 'title' => 'A-Frame Piece', 'engine' => 'aframe'],
        [
            'engine' => 'aframe',
            'html_code' => '<a-scene id="scene" embedded><a-sky color="#000"></a-sky></a-scene>',
            'css_code' => '#scene{width:100%;height:100%;}',
            'generated_code' => 'window.sketch = ({ AFRAME, scene, startFrame }) => { startFrame(() => {}); };',
        ]
    );
    assert_not_contains($aframeDocument, '/assets/js/aframe.min.js');
    assert_contains($aframeDocument, 'window.__creatrAframeCapturePatched = true');
    assert_contains($aframeDocument, "preserveDrawingBuffer: true");
    assert_contains($aframeDocument, '<a-scene id="scene" embedded>');
    assert_contains($aframeDocument, 'window.sketch = ({ AFRAME, scene, startFrame })');
    assert_contains($aframeDocument, 'window.sketch({ AFRAME: window.AFRAME, scene, startFrame })');
});

test('piece render and export documents base media on request host, not public URL', function () {
    $_ENV['PUBLIC_SITE_URL'] = 'https://example.test';
    putenv('PUBLIC_SITE_URL=https://example.test');
    $_SERVER['HTTP_HOST'] = '127.0.0.1:8080';
    $_SERVER['HTTPS'] = 'off';

    $document = piece_render_document(
        ['id' => 94, 'title' => 'Local Preview Piece', 'engine' => 'aframe'],
        [
            'engine' => 'aframe',
            'html_code' => '<a-scene id="scene" embedded><a-assets><img id="texture" src="/api/media-assets/1"></a-assets></a-scene>',
            'css_code' => '',
            'generated_code' => 'window.sketch = ({ scene }) => {};',
        ]
    );

    assert_contains($document, '<base href="http://127.0.0.1:8080/">');
    assert_not_contains($document, '<base href="https://example.test/">');

    $exported = piece_export_document(
        ['id' => 94, 'title' => 'Local Download Piece', 'engine' => 'aframe'],
        [
            'engine' => 'aframe',
            'html_code' => '<a-scene id="scene" embedded><a-assets><img id="texture" src="/api/media-assets/1"></a-assets></a-scene>',
            'css_code' => '.frame{background:url("media/example.png");}',
            'generated_code' => "window.sketch = ({ scene }) => {}; const asset = 'image/83';",
        ]
    );

    assert_contains($exported, 'http://127.0.0.1:8080/api/media-assets/1');
    assert_contains($exported, 'http://127.0.0.1:8080/media/example.png');
    assert_contains($exported, 'http://127.0.0.1:8080/image/83');
    assert_not_contains($exported, 'https://example.test/api/media-assets/1');
});

test('A-Frame render and export documents add crossorigin to asset images', function () {
    $_SERVER['HTTP_HOST'] = 'example.test';
    $_SERVER['HTTPS'] = 'on';
    $piece = ['id' => 94, 'title' => 'A-Frame Texture Piece', 'engine' => 'aframe'];
    $version = [
        'engine' => 'aframe',
        'html_code' => '<a-scene id="scene" embedded><a-assets><img id="texture" src="/api/media-assets/1"></a-assets><a-plane material="src: #texture"></a-plane></a-scene>',
        'css_code' => '#scene{width:100%;height:100%;}',
        'generated_code' => 'window.sketch = ({ scene }) => {};',
    ];

    $rendered = piece_render_document($piece, $version);
    assert_contains($rendered, 'window.__creatrAframeCapturePatched = true');
    assert_contains($rendered, '<a-scene id="scene" embedded>');
    assert_contains($rendered, '<img id="texture" src="https://example.test/api/media-assets/1" crossorigin="anonymous">');

    $exported = piece_export_document($piece, $version);
    assert_contains($exported, 'window.__creatrAframeCapturePatched = true');
    assert_contains($exported, '<a-scene id="scene" embedded>');
    assert_contains($exported, '<img id="texture" src="https://example.test/api/media-assets/1" crossorigin="anonymous">');
});

test('A-Frame render document normalizes direct texture refs into asset images', function () {
    $_SERVER['HTTP_HOST'] = 'example.test';
    $_SERVER['HTTPS'] = 'on';
    $piece = ['id' => 95, 'title' => 'A-Frame Direct Texture Piece', 'engine' => 'aframe'];
    $version = [
        'engine' => 'aframe',
        'html_code' => '<a-scene id="scene" embedded><a-image src="/image/2"></a-image><a-plane material="src: /api/media-assets/1"></a-plane></a-scene>',
        'css_code' => '#scene{width:100%;height:100%;}',
        'generated_code' => 'window.sketch = ({ scene }) => {};',
    ];

    $rendered = piece_render_document($piece, $version);
    assert_contains($rendered, 'window.__creatrAframeCapturePatched = true');
    assert_contains($rendered, '<a-scene id="scene" embedded><a-assets>');
    assert_contains($rendered, 'src="https://example.test/image/2" crossorigin="anonymous"');
    assert_contains($rendered, 'src="https://example.test/api/media-assets/1" crossorigin="anonymous"');
    assert_contains($rendered, '<a-image src="#creatr-export-asset-1"></a-image>');
    assert_contains($rendered, 'material="src: #creatr-export-asset-2"');
});

test('A-Frame model assets retain GLB URLs instead of becoming image asset ids', function () {
    $_SERVER['HTTP_HOST'] = 'example.test';
    $_SERVER['HTTPS'] = 'on';
    $piece = ['id' => 117, 'title' => 'A-Frame GLB Piece', 'engine' => 'aframe'];
    $version = [
        'engine' => 'aframe',
        'html_code' => '<a-scene id="scene" embedded><a-assets><a-asset-item id="centerpiece" src="/media/196"></a-asset-item></a-assets><a-entity id="center" gltf-model="#centerpiece"></a-entity></a-scene>',
        'css_code' => '',
        'generated_code' => 'window.sketch = ({ scene }) => {};',
    ];

    $rendered = piece_render_document($piece, $version);
    assert_contains($rendered, '<a-asset-item id="centerpiece" src="https://example.test/media/196" type="model/gltf-binary">');
    assert_not_contains($rendered, 'src="#creatr-export-asset-1"');

    $exported = piece_export_document($piece, $version);
    assert_contains($exported, '<a-asset-item id="centerpiece" src="https://example.test/media/196" type="model/gltf-binary">');
    assert_not_contains($exported, 'src="#creatr-export-asset-1"');
});

test('A-Frame export maps binary GLB media to a .glb resource', function () {
    assert_eq(piece_export_filename_extension('model/gltf-binary', ''), 'glb');
});

test('A-Frame export rejects invalid GLB payloads before packaging', function () {
    assert_throws(
        fn() => piece_export_validate_media_payload('/media/196', [
            'mime_type' => 'model/gltf-binary',
            'data' => '<!doctype html>',
        ]),
        'valid glTF binary header'
    );
});

test('A-Frame bundle export embeds supported CMS media for direct-open screenshots', function () {
    $piece = ['id' => 96, 'title' => 'A-Frame Bundle Piece', 'engine' => 'aframe'];
    $version = [
        'engine' => 'aframe',
        'html_code' => '<a-scene id="scene" embedded><a-image src="/image/2"></a-image><a-plane material="src: /api/media-assets/1"></a-plane></a-scene>',
        'css_code' => '#scene{width:100%;height:100%;}',
        'generated_code' => 'window.sketch = ({ scene }) => {};',
    ];
    $mediaMap = [
        '/image/2' => ['path' => 'media/image-2.png', 'data_url' => piece_export_data_url('image/png', 'img-two')],
        '/api/media-assets/1' => ['path' => 'media/media-asset-1.png', 'data_url' => piece_export_data_url('image/png', 'asset-one')],
    ];

    $exported = piece_export_document($piece, $version, [
        'runtime_mode' => 'bundle',
        'media_map' => $mediaMap,
        'embed_media' => true,
    ]);
    assert_contains($exported, 'window.__creatrAframeCapturePatched = true');
    assert_contains($exported, '<a-scene id="scene" embedded><a-assets>');
    assert_contains($exported, 'data:image/png;base64,aW1nLXR3bw==');
    assert_contains($exported, 'data:image/png;base64,YXNzZXQtb25l');
    assert_contains($exported, '<a-image src="data:image/png;base64,aW1nLXR3bw=="></a-image>');
    assert_contains($exported, 'material="src: data:image/png;base64,YXNzZXQtb25l"');
    assert_not_contains($exported, '/image/2');
    assert_not_contains($exported, '/api/media-assets/1');
    assert_contains($exported, 'A-Frame could not produce a nonblank screenshot right now.');
});

test('source-map stripping preserves directive-shaped JavaScript strings', function () {
    $inlineDirective = 'const map = "/*# sourceMappingURL=data:application/json;base64,abc */";';
    $source = $inlineDirective
        . "\n//# sourceMappingURL=runtime.js.map\n"
        . "/*# sourceMappingURL=runtime-alt.js.map */\n";
    $stripped = piece_export_strip_source_maps($source);

    assert_contains($stripped, $inlineDirective);
    assert_not_contains($stripped, 'runtime.js.map');
    assert_not_contains($stripped, 'runtime-alt.js.map');
    assert_node_parses($stripped, 'source-map stripper fixture');
});

test('prepared A-Frame runtime remains valid and removes file URL self-load cleanup', function () {
    $runtime = piece_export_runtime_source_file('assets/js/aframe.min.js');

    assert_contains($runtime, '/*# sourceMappingURL=data:application/json;base64,');
    assert_not_contains($runtime, 'sourceMappingURL=aframe-master.min.js.map');
    assert_not_contains($runtime, 'this.release=function(){e.pause(),e.src=""}');
    assert_contains($runtime, 'this.release=function(){e.pause(),e.removeAttribute("src"),e.load()}');
    assert_node_parses($runtime, 'prepared A-Frame runtime');
});

test('A-Frame compatibility transform fails closed when the vendor signature changes', function () {
    assert_throws(
        fn() => piece_export_prepare_aframe_runtime('window.AFRAME = {};'),
        'expected exactly one empty audio source cleanup'
    );
});

test('manifest validation rejects empty exported resource references', function () {
    assert_throws(
        fn() => piece_export_validate_manifest([
            'document' => '<!doctype html><img src="">',
            'bundle_files' => [],
            'runtime_files' => [],
        ], 'empty HTML fixture'),
        'empty resource URL attributes'
    );
    assert_throws(
        fn() => piece_export_validate_manifest([
            'document' => '<!doctype html><title>Fixture</title>',
            'bundle_files' => [['zip_path' => 'styles/piece.css', 'data' => '.x{background:url("")}']],
            'runtime_files' => [],
        ], 'empty CSS fixture'),
        'empty CSS url() references'
    );
    assert_throws(
        fn() => piece_export_validate_manifest([
            'document' => '<!doctype html><title>Fixture</title>',
            'bundle_files' => [],
            'runtime_files' => [['zip_path' => 'runtime/empty.js', 'data' => '']],
        ], 'empty runtime fixture'),
        'packaged runtime/empty.js is empty'
    );
});

test('regular and immersive A-Frame bundles package the same valid runtime', function () {
    $piece = ['id' => 196, 'title' => 'Portable A-Frame', 'engine' => 'aframe'];
    $version = [
        'engine' => 'aframe',
        'generation_mode' => 'aframe',
        'html_code' => '<a-scene id="scene" embedded><a-box position="0 1 -3"></a-box></a-scene>',
        'css_code' => '',
        'generated_code' => 'window.sketch = ({ scene, startFrame }) => { startFrame(() => {}); };',
    ];
    $runtimes = [];

    foreach ([[], ['surface' => 'immersive']] as $options) {
        $bundle = piece_export_bundle($piece, $version, $options);
        $zip = new ZipArchive();
        $zip->open($bundle['path']);
        $runtime = $zip->getFromName('runtime/aframe/aframe.min.js');
        $zip->close();
        unlink($bundle['path']);
        assert_true(is_string($runtime) && $runtime !== '', 'Expected packaged A-Frame runtime.');
        assert_not_contains($runtime, 'e.src=""');
        assert_contains($runtime, 'e.removeAttribute("src"),e.load()');
        assert_node_parses($runtime, 'packaged A-Frame runtime');
        $runtimes[] = $runtime;
    }

    assert_eq($runtimes[0], $runtimes[1], 'Regular and immersive A-Frame runtime preparation diverged.');
});

test('immersive A-Frame bundles resolve the model runtime from the ZIP', function () {
    $piece = ['id' => 197, 'title' => 'Portable Immersive A-Frame', 'engine' => 'aframe'];
    $version = [
        'engine' => 'aframe',
        'generation_mode' => 'aframe',
        'html_code' => '<a-scene id="scene" embedded></a-scene>',
        'css_code' => '',
        'generated_code' => 'window.sketch = ({ scene, startFrame }) => { startFrame(() => {}); };',
    ];

    $bundle = piece_export_bundle($piece, $version, ['surface' => 'immersive']);
    $zip = new ZipArchive();
    $zip->open($bundle['path']);
    $index = (string) $zip->getFromName('index.html');
    $modelRuntime = $zip->getFromName('runtime/aframe-model-runtime.js');
    $zip->close();
    unlink($bundle['path']);

    assert_contains($index, "window.__creatrAFrameModelRuntimeSrc = 'runtime/aframe-model-runtime.js';");
    assert_true(is_string($modelRuntime) && $modelRuntime !== '', 'Expected the immersive ZIP to contain the A-Frame model runtime.');
});

test('all piece modes emit syntactically valid authored and runtime JavaScript', function () {
    $cases = [
        'p5' => ['p5', '<div id="canvas-container"></div>', 'window.sketch = (p) => {};'],
        'c2' => ['c2', '<canvas id="piece-canvas"></canvas>', 'window.sketch = ({ canvas }) => {};'],
        'c2_interactive' => ['c2', '<canvas id="piece-canvas"></canvas>', 'window.sketch = ({ canvas }) => { canvas.addEventListener("pointermove", () => {}); };'],
        'three' => ['three', '<div id="container"></div>', 'window.sketch = ({ THREE, canvas }) => {};'],
        'svg' => ['svg', '<svg id="piece-svg" viewBox="0 0 10 10"></svg>', 'window.sketch = () => {};'],
        'aframe' => ['aframe', '<a-scene id="scene" embedded><a-box></a-box></a-scene>', 'window.sketch = ({ scene }) => {};'],
    ];

    foreach ($cases as $mode => [$engine, $html, $script]) {
        $manifest = piece_export_build_manifest(
            ['id' => 500, 'title' => "Syntax {$mode}", 'engine' => $engine],
            [
                'engine' => $engine,
                'generation_mode' => $mode,
                'html_code' => $html,
                'css_code' => '',
                'generated_code' => $script,
            ]
        );

        foreach (array_merge($manifest['bundle_files'], $manifest['runtime_files']) as $file) {
            $zipPath = (string) ($file['zip_path'] ?? '');
            $extension = strtolower((string) pathinfo($zipPath, PATHINFO_EXTENSION));
            if (!in_array($extension, ['js', 'mjs'], true)) {
                continue;
            }
            $source = isset($file['data'])
                ? (string) $file['data']
                : (string) file_get_contents((string) $file['source_path']);
            assert_node_parses(
                $source,
                "{$mode} {$zipPath}",
                !piece_export_runtime_is_classic_script($zipPath)
            );
        }
    }
});

test('bundle export keeps index.html as the only manual entry point', function () {
    $piece = ['id' => 97, 'title' => 'Bundle Entry Point Piece', 'engine' => 'three'];
    $version = [
        'engine' => 'three',
        'html_code' => '<div id="container"></div>',
        'css_code' => '#container{width:100%;height:100%;}',
        'generated_code' => 'window.sketch = ({ THREE, canvas }) => { const scene = new THREE.Scene(); const camera = new THREE.PerspectiveCamera(60, 1, 0.1, 100); const renderer = new THREE.WebGLRenderer({ canvas }); renderer.render(scene, camera); };',
    ];

    $bundle = piece_export_bundle($piece, $version);
    $zip = new ZipArchive();
    $zip->open($bundle['path']);
    $index = $zip->getFromName('index.html');
    $threeGlobal = $zip->getFromName('runtime/three/three.global.js');
    $gltfGlobal = $zip->getFromName('runtime/three/GLTFLoader.global.js');
    $orbitGlobal = $zip->getFromName('runtime/three/OrbitControls.global.js');
    $zip->close();
    unlink($bundle['path']);

    assert_contains($index, 'creatr-piece-export');
    assert_not_contains($index, 'preview/');
    assert_contains($index, '<script src="runtime/three/three.global.js"></script>');
    assert_contains($index, '<script src="runtime/three/GLTFLoader.global.js"></script>');
    assert_contains($index, '<script src="runtime/three/OrbitControls.global.js"></script>');
    assert_not_contains($index, 'creatrThreeUrl');
    assert_not_contains($index, 'new Blob([creatrThreeSource]');
    assert_contains($threeGlobal, "(function(){\n'use strict';");
    assert_contains($threeGlobal, 'window.THREE = {');
    assert_contains($gltfGlobal, "(function(){\n'use strict';");
    assert_contains($gltfGlobal, 'window.GLTFLoader = GLTFLoader;');
    assert_contains($gltfGlobal, 'window.THREE.GLTFLoader = GLTFLoader;');
    assert_contains($orbitGlobal, "(function(){\n'use strict';");
    assert_contains($orbitGlobal, 'window.OrbitControls = OrbitControls;');
    assert_contains($index, 'piece-export-fullscreen-btn');
    assert_contains($index, 'aria-label="Enter fullscreen"');
    assert_contains($index, '<link rel="icon" href="data:,">');
});

test('GLTFLoader/three/OrbitControls global bundle scripts are valid classic-script JavaScript', function () {
    $piece = ['id' => 197, 'title' => 'Global Script Syntax Piece', 'engine' => 'three'];
    $version = [
        'engine' => 'three',
        'html_code' => '<div id="container"></div>',
        'css_code' => '#container{width:100%;height:100%;}',
        'generated_code' => 'window.sketch = ({ THREE, canvas }) => { const scene = new THREE.Scene(); const camera = new THREE.PerspectiveCamera(60, 1, 0.1, 100); const renderer = new THREE.WebGLRenderer({ canvas }); renderer.render(scene, camera); };',
    ];

    $bundle = piece_export_bundle($piece, $version);
    $zip = new ZipArchive();
    $zip->open($bundle['path']);
    $globals = [
        'runtime/three/three.global.js' => $zip->getFromName('runtime/three/three.global.js'),
        'runtime/three/GLTFLoader.global.js' => $zip->getFromName('runtime/three/GLTFLoader.global.js'),
        'runtime/three/OrbitControls.global.js' => $zip->getFromName('runtime/three/OrbitControls.global.js'),
    ];
    $zip->close();
    unlink($bundle['path']);

    $gltfGlobal = $globals['runtime/three/GLTFLoader.global.js'];

    // Fast, no-Node fallback signal: the specific gap this test guards
    // against (BufferGeometryUtils.js's mid-file `export function`
    // declarations leaking into the classic-script bundle verbatim).
    assert_not_contains($gltfGlobal, "\nexport function ");
    assert_contains($gltfGlobal, 'function deepCloneAttribute(');
    assert_not_contains($gltfGlobal, 'export function deepCloneAttribute(');
    assert_contains($gltfGlobal, 'function deinterleaveAttribute(');
    assert_contains($gltfGlobal, 'function deinterleaveGeometry(');

    // Execution-level check: `node --check` is a pure syntax parse (no DOM
    // globals needed), catching exactly the class of SyntaxError that plain
    // string assertions can't (a stray `export`/`import` anywhere else in a
    // future upstream vendor file shape).
    $nodeAvailable = trim((string) shell_exec('command -v node 2>/dev/null')) !== '';
    if (!$nodeAvailable) {
        return;
    }

    foreach ($globals as $zipPath => $source) {
        assert_true(is_string($source) && $source !== '', "Expected non-empty {$zipPath} in bundle.");
        $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
        $process = proc_open('node --check -', $descriptors, $pipes);
        assert_true(is_resource($process), "Could not start node --check for {$zipPath}.");
        fwrite($pipes[0], $source);
        fclose($pipes[0]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);
        assert_eq($exitCode, 0, "node --check failed for {$zipPath}: {$stderr}");
    }
});

test('piece_export_assert_no_module_syntax throws on stray export/import syntax', function () {
    assert_throws(function () {
        piece_export_assert_no_module_syntax("function ok() {}\nexport function leaky() {}\n", 'test.global.js');
    }, 'still contains ES module syntax');

    assert_throws(function () {
        piece_export_assert_no_module_syntax("import { THREE } from 'three';\n", 'test.global.js');
    }, 'still contains ES module syntax');

    // Must not false-positive on identifiers that merely contain the words
    // "export"/"import" as a substring, or property access like `.export`.
    piece_export_assert_no_module_syntax("const exportSomething = 1;\nconsole.log(foo.export);\n", 'test.global.js');
});

test('sound-bearing C2 interactive bundle export loads Tone.js from the ZIP and ships a worklet-free PluckSynth replacement', function () {
    $piece = ['id' => 197, 'title' => 'Sound C2 Bundle Piece', 'engine' => 'c2'];
    $version = [
        'engine' => 'c2',
        'generation_mode' => 'c2_interactive',
        'html_code' => '<canvas id="piece-canvas"></canvas>',
        'css_code' => '#piece-canvas{width:100%;height:100%;}',
        'generated_code' => 'window.sketch = ({ canvas, startFrame }) => { canvas.addEventListener("pointermove", () => {}); startFrame(() => {}); };',
        'sonic_params' => '{"tempo":90,"scale":"minor","instrument":"plucksynth","enabled":true,"extras":{"voices":{"hand_tracking":true}}}',
    ];

    $bundle = piece_export_bundle($piece, $version);
    $zip = new ZipArchive();
    $zip->open($bundle['path']);
    $index = $zip->getFromName('index.html');
    $tone = $zip->getFromName('runtime/tone/Tone.js');
    $sonicController = $zip->getFromName('runtime/sonic-controller.js');
    $zip->close();
    unlink($bundle['path']);

    assert_contains($index, 'runtime\/tone\/Tone.js');
    assert_not_contains($index, '__creatrToneInlineSource');
    assert_not_contains($index, 'new Blob([window.__creatrToneInlineSource]');
    assert_not_contains($index, 'avoidPluckSynthWorklet');
    assert_contains($index, '__creatrSonicSetMover');
    assert_contains($index, "handControlLabel.textContent = 'Hand control'");
    assert_contains($index, "cameraBgLabel.textContent = 'Camera view'");
    assert_contains($index, "cameraOpacityLabel.textContent = 'Camera opacity'");
    assert_contains($index, "engine: 'c2_interactive'");
    assert_contains($index, 'setBackgroundOpacity: function (value)');
    assert_contains($index, 'cameraSourceVideo = video;');
    assert_contains($index, 'getBackgroundVideo: function () { return cameraSourceVideo || cameraOverlay; }');
    assert_contains($index, "typeof baseHooks.getBackgroundVideo==='function'?baseHooks.getBackgroundVideo():baseHooks._cameraOverlay||null");
    assert_true(
        strpos($index, 'getBackgroundVideo: function () { return cameraSourceVideo || cameraOverlay; }')
            < strpos($index, "typeof baseHooks.getBackgroundVideo==='function'?baseHooks.getBackgroundVideo():baseHooks._cameraOverlay||null"),
        'Expected the Full ZIP camera adapter to install its video accessor before the spatial compositor captures it.'
    );
    assert_contains($index, 'window.__creatrComposeCapture');
    assert_contains($index, 'surface = await window.__creatrComposeCapture(surface)');
    assert_contains($index, "soundSwitch.textContent = 'Off'");
    assert_true(is_string($tone) && strlen($tone) > 1000, 'Expected bundled Tone.js runtime file.');
    assert_contains($sonicController, 'createPluckVoice');
    assert_not_contains($sonicController, 'avoidPluckSynthWorklet');
});

test('piece sound capability contract preserves sensible engine parity', function () {
    $sonic = ['enabled' => true, 'extras' => ['voices' => ['melodic' => true, 'hand_tracking' => true, 'hand_control' => true]]];
    $c2 = piece_sound_capability_contract('c2_interactive', $sonic);
    assert_true($c2['keyboard'] && $c2['hand_tracking'] && $c2['hand_control'] && $c2['camera_view'] && $c2['camera_opacity'] && $c2['microphone']);

    foreach (['three', 'aframe'] as $mode) {
        $caps = piece_sound_capability_contract($mode, $sonic);
        assert_true($caps['hand_control'] && $caps['camera_view']);
        // Opacity blends everywhere now — three/aframe use a camera-attached
        // blended quad instead of an opaque scene background.
        assert_true($caps['camera_opacity']);
    }

    foreach (['p5', 'c2', 'svg'] as $mode) {
        $caps = piece_sound_capability_contract($mode, $sonic);
        assert_true($caps['hand_control'] && $caps['camera_view'] && $caps['camera_opacity']);
        assert_true($caps['keyboard'] && $caps['hand_tracking'] && $caps['microphone']);
    }

    $narrowed = piece_sound_capability_contract('c2_interactive', ['enabled' => true, 'extras' => ['voices' => ['melodic' => false, 'hand_tracking' => false]]]);
    assert_true(!$narrowed['keyboard'] && !$narrowed['hand_tracking'] && $narrowed['hand_control'] && $narrowed['camera_view']);

    $ctrlDisabled = piece_sound_capability_contract('c2_interactive', ['enabled' => true, 'extras' => ['voices' => ['melodic' => true, 'hand_tracking' => true, 'hand_control' => false]]], null, null, false);
    assert_true($ctrlDisabled['hand_tracking'] && !$ctrlDisabled['hand_control']);
});

test('download exports keep silent camera controls and expose size estimates', function () {
    $render = file_get_contents(__DIR__ . '/../public/app/helpers/piece-render.php');
    $stage = file_get_contents(__DIR__ . '/../public/app/views/partials/piece-stage.php');
    $immersive = file_get_contents(__DIR__ . '/../public/app/views/immersive/piece.php');
    $chrome = file_get_contents(__DIR__ . '/../public/app/helpers/immersive-chrome.php');
    assert_contains($render, 'if (!sonicParams && !capabilities.camera_view && !capabilities.hand_control) return;');
    assert_contains($render, 'function piece_export_estimated_zip_bytes');
    assert_contains($render, 'function piece_export_download_estimates');
    assert_contains($stage, 'data-download-estimate-full');
    assert_contains($stage, 'data-piece-download-label="full"');
    assert_contains($immersive, "'estimates' => \$pieceDownloadEstimates");
    assert_contains($chrome, 'data-download-estimate-no-camera=');
    assert_contains($chrome, 'data-piece-download-label=');
});

test('immersive bundle export keeps index.html as the immersive manual entry point', function () {
    $piece = ['id' => 98, 'title' => 'Immersive Bundle Piece', 'engine' => 'three'];
    $version = [
        'id' => 198,
        'engine' => 'three',
        'html_code' => '<div id="container"></div>',
        'css_code' => '#container{width:100%;height:100%;}',
        'generated_code' => 'window.sketch = ({ THREE, canvas, startFrame }) => { const scene = new THREE.Scene(); const camera = new THREE.PerspectiveCamera(60, canvas.width / canvas.height, 0.1, 100); camera.position.z = 5; const renderer = new THREE.WebGLRenderer({ canvas }); renderer.render(scene, camera); };',
    ];
    $stateJson = json_encode(['camera' => ['x' => 1, 'y' => 2, 'z' => 3], 'target' => ['x' => 0, 'y' => 1, 'z' => 0]]);
    $state = rtrim(strtr(base64_encode((string) $stateJson), '+/', '-_'), '=');

    $bundle = piece_export_bundle($piece, $version, [
        'surface' => 'immersive',
        'view_state' => $state,
    ]);
    $zip = new ZipArchive();
    $zip->open($bundle['path']);
    $index = $zip->getFromName('index.html');
    $runtime = $zip->getFromName('runtime/immersive-gallery.js');
    $globalRuntime = $zip->getFromName('runtime/immersive-gallery.global.js');
    $sonicRuntime = $zip->getFromName('runtime/sonic-controller.js');
    $gltfLoader = $zip->getFromName('runtime/three/GLTFLoader.js');
    $gltfUtils = $zip->getFromName('runtime/three/utils/BufferGeometryUtils.js');
    $gltfGlobal = $zip->getFromName('runtime/three/GLTFLoader.global.js');
    $orbitControls = $zip->getFromName('runtime/three/addons/controls/OrbitControls.js');
    $orbitGlobal = $zip->getFromName('runtime/three/OrbitControls.global.js');
    $deviceGlobal = $zip->getFromName('runtime/three-device-orientation-controls.global.js');
    $regularScript = $zip->getFromName('scripts/piece.js');
    $zip->close();
    unlink($bundle['path']);

    assert_contains($index, 'portable-immersive-bundle');
    assert_contains($index, '<script src="runtime/three/GLTFLoader.global.js"></script>');
    assert_contains($index, '<script src="runtime/immersive-gallery.global.js"></script>');
    assert_contains($index, 'window.CreatrImmersiveGallery');
    assert_not_contains($index, "await import('./runtime/immersive-gallery.js')");
    assert_not_contains($index, 'embeddedRuntimeSources');
    assert_not_contains($index, 'createRuntimeModuleUrl');
    assert_contains($index, 'mountThreeImmersivePiece');
    assert_contains($index, 'fullscreen-toggle-btn');
    assert_contains($index, 'immersive-stage-toolbar');
    assert_contains($index, 'data-immersive-download-png');
    assert_not_contains($index, 'data-immersive-download-piece');
    assert_not_contains($index, 'data-piece-download-link');
    assert_contains($index, 'setupImmersiveStageChrome');
    assert_contains($index, '"camera":{"x":1,"y":2,"z":3}');
    assert_contains($index, 'window.CreatrPieceDownload = {');
    assert_true(strpos($index, 'window.CreatrPieceDownload = {') < strpos($index, '<script src="runtime/immersive-gallery.global.js"></script>'));
    assert_contains($runtime, "from './three/three.module.js'");
    assert_contains($runtime, "await import('./three/GLTFLoader.js')");
    assert_contains($runtime, 'bakeOrbitHandPose(state.camera, controls, gyroController)');
    assert_contains($runtime, 'bakeOrbitHandPose(shell.camera, shell.controls, gyroController)');
    assert_contains($runtime, 'releaseHandOffset()');
    assert_contains($globalRuntime, 'bakeOrbitHandPose(state.camera, controls, gyroController)');
    assert_contains($globalRuntime, 'bakeOrbitHandPose(shell.camera, shell.controls, gyroController)');
    assert_contains($sonicRuntime, 'sampleFrameScale = sampleDelta / nominalFrameMs');
    assert_contains($sonicRuntime, 'queueCadencedCommands(spatialCommands, cadenceSteps)');
    assert_contains($sonicRuntime, 'classificationGraceMs');
    assert_contains($globalRuntime, "(function(){\n'use strict';");
    assert_contains($globalRuntime, 'window.CreatrImmersiveGallery = {');
    assert_contains($globalRuntime, 'const THREE = window.THREE;');
    assert_contains($globalRuntime, 'let _GLTFLoaderCtor = window.GLTFLoader || null;');
    assert_contains($globalRuntime, 'const DeviceOrientationControls = window.DeviceOrientationControls;');
    assert_not_contains($globalRuntime, 'avoidPluckSynthWorklet');
    assert_contains($runtime, 'runtime/p5/p5.min.js');
    assert_contains($gltfLoader, "from './utils/BufferGeometryUtils.js';");
    assert_contains($gltfUtils, 'toTrianglesDrawMode');
    assert_contains($gltfGlobal, 'window.THREE.GLTFLoader = GLTFLoader;');
    assert_contains($orbitControls, "from '../../three.module.js';");
    assert_not_contains($orbitControls, "from 'three';");
    assert_contains($orbitGlobal, "(function(){\n'use strict';");
    assert_contains($orbitGlobal, 'window.OrbitControls = OrbitControls;');
    assert_contains($deviceGlobal, "(function(){\n'use strict';");
    assert_contains($deviceGlobal, 'window.DeviceOrientationControls = DeviceOrientationControls;');
    assert_contains($regularScript, 'window.sketch');
});

test('regular bundle export does not switch to immersive markup without surface flag', function () {
    $bundle = piece_export_bundle(
        ['id' => 99, 'title' => 'Regular Bundle Piece', 'engine' => 'p5'],
        [
            'engine' => 'p5',
            'html_code' => '<div id="canvas-container"></div>',
            'css_code' => '',
            'generated_code' => 'window.sketch = (p) => { p.setup = () => p.createCanvas(100, 100); };',
        ]
    );
    $zip = new ZipArchive();
    $zip->open($bundle['path']);
    $index = $zip->getFromName('index.html');
    $zip->close();
    unlink($bundle['path']);

    assert_contains($index, 'portable-bundle');
    assert_not_contains($index, 'portable-immersive-bundle');
});

test('collection bundle export keeps all pieces in one immersive gallery entry point', function () {
    $pieceA = ['id' => 201, 'title' => 'Collection Piece A', 'engine' => 'p5'];
    $versionA = [
        'id' => 301,
        'engine' => 'p5',
        'html_code' => '<div id="canvas-container"></div>',
        'css_code' => '',
        'generated_code' => 'window.sketch = (p) => { p.setup = () => p.createCanvas(100, 100); };',
    ];
    $pieceB = ['id' => 202, 'title' => 'Collection Piece B', 'engine' => 'c2'];
    $versionB = [
        'id' => 302,
        'engine' => 'c2',
        'html_code' => '<canvas id="piece-canvas"></canvas>',
        'css_code' => '',
        'generated_code' => 'window.sketch = ({ canvas, startFrame }) => { startFrame(() => {}); };',
    ];
    $pieceC = ['id' => 203, 'title' => 'Collection A-Frame Piece', 'engine' => 'aframe'];
    $versionC = [
        'id' => 303,
        'engine' => 'aframe',
        'generation_mode' => 'aframe',
        'html_code' => '<a-scene id="scene" embedded><a-box></a-box></a-scene>',
        'css_code' => '',
        'generated_code' => 'window.sketch = ({ scene }) => {};',
    ];
    $stateJson = json_encode(['camera' => ['x' => 4, 'y' => 2, 'z' => 8], 'target' => ['x' => 0, 'y' => 1, 'z' => 0], 'activeIndex' => 1]);
    $state = rtrim(strtr(base64_encode((string) $stateJson), '+/', '-_'), '=');

    $bundle = collection_export_bundle(
        ['id' => 3, 'slug' => 'collection-export', 'name' => 'Collection Export', 'rows' => 1, 'cols' => 3],
        [
            ['type' => 'art_piece', 'piece' => $pieceA, 'version' => $versionA],
            ['type' => 'art_piece', 'piece' => $pieceB, 'version' => $versionB],
            ['type' => 'art_piece', 'piece' => $pieceC, 'version' => $versionC],
        ],
        ['view_state' => $state]
    );
    $zip = new ZipArchive();
    $zip->open($bundle['path']);
    $index = $zip->getFromName('index.html');
    $runtime = $zip->getFromName('runtime/immersive-gallery.js');
    $globalRuntime = $zip->getFromName('runtime/immersive-gallery.global.js');
    $gltfLoader = $zip->getFromName('runtime/three/GLTFLoader.js');
    $gltfGlobal = $zip->getFromName('runtime/three/GLTFLoader.global.js');
    $nestedAframe = $zip->getFromName('pieces/collection-a-frame-piece/runtime/aframe/aframe.min.js');
    $readme = $zip->getFromName('README.txt');
    $zip->close();
    unlink($bundle['path']);

    assert_contains($index, 'portable-immersive-collection');
    assert_contains($index, 'mountExhibitWall');
    assert_contains($index, 'Collection Piece A');
    assert_contains($index, 'Collection Piece B');
    assert_contains($index, 'Collection A-Frame Piece');
    assert_contains($index, '"activeIndex":1');
    assert_contains($index, 'fullscreen-toggle-btn');
    assert_contains($index, 'immersive-stage-toolbar');
    assert_contains($index, 'data-immersive-download-png');
    assert_contains($index, 'setupImmersiveStageChrome');
    assert_contains($index, '<script src="runtime/three/GLTFLoader.global.js"></script>');
    assert_contains($index, 'window.CreatrPieceDownload = {');
    assert_true(strpos($index, 'window.CreatrPieceDownload = {') < strpos($index, '<script src="runtime/immersive-gallery.global.js"></script>'));
    assert_contains($runtime, "from './three/three.module.js'");
    assert_contains($runtime, "await import('./three/GLTFLoader.js')");
    assert_contains($globalRuntime, "(function(){\n'use strict';");
    assert_contains($globalRuntime, 'window.CreatrImmersiveGallery = {');
    assert_contains($globalRuntime, 'let _GLTFLoaderCtor = window.GLTFLoader || null;');
    assert_contains($gltfLoader, "from './utils/BufferGeometryUtils.js';");
    assert_contains($gltfGlobal, 'window.THREE.GLTFLoader = GLTFLoader;');
    assert_true(is_string($nestedAframe) && $nestedAframe !== '', 'Expected nested collection A-Frame runtime.');
    assert_not_contains($nestedAframe, 'e.src=""');
    assert_contains($nestedAframe, 'e.removeAttribute("src"),e.load()');
    assert_node_parses($nestedAframe, 'nested collection A-Frame runtime');
    assert_contains($readme, 'This is a collection-wall export, not a single-piece export.');
});

test('piece export document keeps Three, A-Frame, and C2 interactive in downloaded HTML', function () {
    $threeDocument = piece_export_document(
        ['id' => 83, 'title' => 'Interactive Three', 'engine' => 'three'],
        [
            'engine' => 'three',
            'html_code' => '<div id="container"></div>',
            'css_code' => '#container{width:100%;height:100%;}',
            'generated_code' => "window.sketch = ({ THREE, canvas, startFrame }) => { const scene = new THREE.Scene(); const camera = new THREE.PerspectiveCamera(60, canvas.width / canvas.height, 0.1, 100); camera.position.z = 5; const renderer = new THREE.WebGLRenderer({ canvas }); renderer.setSize(canvas.width, canvas.height); startFrame(() => renderer.render(scene, camera)); };",
        ]
    );
    assert_contains($threeDocument, 'instrumentedThree.WebGLRenderer');
    assert_contains($threeDocument, 'new OrbitControls(state.camera, canvas)');
    assert_contains($threeDocument, 'userHasInteracted');
    assert_contains($threeDocument, "canvas.style.touchAction = 'none'");

    $aframeDocument = piece_export_document(
        ['id' => 90, 'title' => 'Interactive A-Frame', 'engine' => 'aframe'],
        [
            'engine' => 'aframe',
            'html_code' => '<a-scene id="scene" embedded><a-box id="target" position="0 1 -3"></a-box></a-scene>',
            'css_code' => '#scene{width:100%;height:100%;}',
            'generated_code' => "window.sketch = ({ scene }) => { scene.querySelector('#target')?.addEventListener('click', () => {}); };",
        ]
    );
    assert_contains($aframeDocument, 'https://aframe.io/releases/1.6.0/aframe.min.js');
    assert_contains($aframeDocument, "addEventListener('click'");
    assert_contains($aframeDocument, 'window.sketch({ AFRAME: window.AFRAME, scene, startFrame })');

    $c2Document = piece_export_document(
        ['id' => 91, 'title' => 'Interactive C2', 'engine' => 'c2'],
        [
            'engine' => 'c2',
            'html_code' => '<canvas id="piece-canvas"></canvas>',
            'css_code' => '#piece-canvas{width:100%;height:100%;}',
            'generated_code' => "window.sketch = ({ canvas, startFrame }) => { canvas.addEventListener('pointerdown', () => {}); startFrame(() => {}); };",
        ]
    );
    assert_contains($c2Document, 'https://cdn.jsdelivr.net/npm/c2.js@1.0.9/dist/c2.min.js');
    assert_contains($c2Document, "canvas.addEventListener('pointerdown'");
    assert_contains($c2Document, 'window.sketch({ c2: window.c2, canvas, startFrame, loadImage, drawImage, drawImageCover })');
});

echo "\n=== validate_art_piece_sonic_extras (ambient_sample) ===\n";

test('ambient_sample defaults to disabled with no media_id when absent', function () {
    $extras = validate_art_piece_sonic_extras(null);
    assert_true($extras['synth']['ambient_sample']['enabled'] === false, 'expected ambient_sample disabled by default');
    assert_true($extras['synth']['ambient_sample']['media_id'] === null, 'expected null media_id by default');
});

test('ambient_sample coerces a numeric-string media_id to int', function () {
    $extras = validate_art_piece_sonic_extras(['synth' => ['ambient_sample' => ['enabled' => true, 'media_id' => '42']]]);
    assert_true($extras['synth']['ambient_sample']['media_id'] === 42, 'expected media_id coerced to int 42');
});

test('ambient_sample rejects a non-positive media_id', function () {
    $extras = validate_art_piece_sonic_extras(['synth' => ['ambient_sample' => ['enabled' => true, 'media_id' => 0]]]);
    assert_true($extras['synth']['ambient_sample']['media_id'] === null, 'expected zero media_id dropped to null');
    assert_true($extras['synth']['ambient_sample']['enabled'] === false, 'expected enabled forced false when media_id is invalid');

    $extrasNegative = validate_art_piece_sonic_extras(['synth' => ['ambient_sample' => ['enabled' => true, 'media_id' => -5]]]);
    assert_true($extrasNegative['synth']['ambient_sample']['media_id'] === null, 'expected negative media_id dropped to null');
});

test('ambient_sample forces enabled false when media_id is missing even if enabled is truthy', function () {
    $extras = validate_art_piece_sonic_extras(['synth' => ['ambient_sample' => ['enabled' => true]]]);
    assert_true($extras['synth']['ambient_sample']['enabled'] === false, 'expected enabled forced false with no media_id');
});

test('ambient_sample rejects a non-numeric media_id', function () {
    $extras = validate_art_piece_sonic_extras(['synth' => ['ambient_sample' => ['enabled' => true, 'media_id' => 'not-a-number']]]);
    assert_true($extras['synth']['ambient_sample']['media_id'] === null, 'expected non-numeric media_id dropped to null');
});

test('hand-tracking bundle export includes MediaPipe, fallback loading, and troubleshooting banner', function () {
    $piece = ['id' => 110, 'title' => 'Hand Tracking Bundle Piece', 'engine' => 'c2'];
    $version = [
        'engine' => 'c2',
        'generation_mode' => 'c2_interactive',
        'html_code' => '<canvas id="piece-canvas"></canvas>',
        'css_code' => '#piece-canvas{width:100%;height:100%;}',
        'generated_code' => 'window.sketch = ({ canvas, startFrame }) => { canvas.addEventListener("pointermove", () => {}); startFrame(() => {}); };',
        'sonic_params' => '{"tempo":90,"scale":"minor","instrument":"synth","enabled":true,"extras":{"voices":{"hand_tracking":{"enabled":true}}}}',
    ];

    $bundle = piece_export_bundle($piece, $version);
    $zip = new ZipArchive();
    $zip->open($bundle['path']);
    $index = $zip->getFromName('index.html');
    $visionBundle = $zip->getFromName('runtime/mediapipe-hands/vision_bundle.mjs');
    $sonicController = $zip->getFromName('runtime/sonic-controller.js');
    $zip->close();
    unlink($bundle['path']);

    // Verify MediaPipe files are present in the ZIP
    assert_true(is_string($visionBundle) && strlen($visionBundle) > 1000, 'Expected bundled vision_bundle.mjs runtime file.');

    // Verify index.html contains event listeners and troubleshooting UI function
    assert_contains($index, 'showOfflineTroubleshooting');
    assert_contains($index, 'creatr-hand-tracking-failed');
    assert_contains($index, 'creatr-mic-failed');
    assert_contains($index, 'npx http-server .');

    // Verify sonic-controller.js contains local-first Try/Catch block and fallbacks
    assert_contains($sonicController, 'Local MediaPipe assets failed to load. Attempting CDN fallback...');
    assert_contains($sonicController, 'https://cdn.jsdelivr.net/npm/@mediapipe/tasks-vision@0.10.8/wasm');
    assert_contains($sonicController, 'https://storage.googleapis.com/mediapipe-models/hand_landmarker/');
    assert_contains($sonicController, 'creatr-hand-tracking-failed');
    assert_contains($sonicController, 'creatr-mic-failed');
    assert_contains($sonicController, 'Local Tone.js failed to load. Attempting CDN fallback...');
    assert_contains($sonicController, 'https://cdnjs.cloudflare.com/ajax/libs/tone/14.8.49/Tone.js');
});

test('hand-enabled exports include steering and camera UI across 3D and flat engines', function () {
    $piece = ['id' => 111, 'title' => 'A-Frame Camera Piece', 'engine' => 'aframe'];
    $version = [
        'engine' => 'aframe',
        'generation_mode' => 'aframe',
        'html_code' => '<a-scene id="scene"><a-entity camera position="0 1.6 4"></a-entity></a-scene>',
        'css_code' => 'a-scene{display:block;}',
        'generated_code' => 'window.sketch = ({ scene }) => {};',
        'sonic_params' => '{"tempo":90,"scale":"minor","instrument":"synth","enabled":true,"extras":{"voices":{"hand_tracking":{"enabled":true}}}}',
    ];

    $cdn = piece_export_document($piece, $version, ['runtime_mode' => 'cdn']);
    assert_contains($cdn, 'Steer the piece');
    assert_contains($cdn, 'Show camera');
    assert_contains($cdn, "engine: 'aframe'");
    assert_contains($cdn, "cameraObject.rotation.order = 'YXZ'");
    // Camera feed renders as a blended camera-attached quad (opacity
    // support), not an opaque scene.background swap.
    assert_contains($cdn, 'quadCamera.add(quad);');
    assert_contains($cdn, 'getBackgroundOpacity()');

    $bundle = piece_export_bundle($piece, $version);
    $zip = new ZipArchive();
    $zip->open($bundle['path']);
    $index = $zip->getFromName('index.html');
    $vision = $zip->getFromName('runtime/mediapipe-hands/vision_bundle.mjs');
    $zip->close();
    unlink($bundle['path']);
    assert_contains($index, 'Steer the piece');
    assert_contains($index, 'Show camera');
    assert_contains($index, 'runtime/sonic-controller.js');
    assert_contains($index, 'runtime/mediapipe-hands/vision_bundle.mjs');
    assert_not_contains($index, "turningOn && window.location && window.location.protocol === 'file:'");
    $handReadyAt = strpos($index, 'await eng.enableHandControl()');
    $steeringOnAt = strpos($index, 'activeHooks.setHandSteering(true)');
    assert_true($handReadyAt !== false && $steeringOnAt !== false && $handReadyAt < $steeringOnAt, 'Regular export must acquire hand control before activating steering hooks.');
    assert_contains($index, 'setHandSteering(active)');
    assert_contains($index, 'handSteeringExclusive');
    assert_contains($index, 'aframeLookControlsEnabledBeforeHand');
    assert_contains($index, 'aframeControlsBeforeHand');
    assert_contains($index, "if (!activeHooks || typeof activeHooks.setHandSteering !== 'function') controlOk = false;");
    $regularAudioBootstrap = substr($index, strpos($index, 'async function ensureEnabled()'));
    assert_contains($regularAudioBootstrap, 'allowHandControl: !!capabilities.hand_control,', 'Regular ZIP must retain steering permission when Sound or Live mic creates the shared controller before steering.');
    assert_not_contains($index, 'Camera steering requires the included local server.');
    assert_contains($index, 'engine.onHandFrame(null); engine.disableHandControl();');
    assert_true(is_string($vision) && strlen($vision) > 1000, 'Expected A-Frame export to bundle MediaPipe.');

    $immersiveSource = file_get_contents(__DIR__ . '/../public/app/helpers/piece-render.php');
    assert_contains($immersiveSource, "<script src=\"runtime/sonic-controller.js\"></script>");
    assert_contains($immersiveSource, "window.__creatrMediaPipeVisionSrc = 'runtime/mediapipe-hands/vision_bundle.mjs';");
    assert_contains($immersiveSource, 'handControlAllowed: piece.handControl');

    $unsupported = $version;
    $unsupported['engine'] = 'svg';
    $unsupported['generation_mode'] = 'svg';
    $unsupported['html_code'] = '<svg id="piece-svg"></svg>';
    $unsupported['generated_code'] = 'window.sketch = () => {};';
    $unsupportedDocument = piece_export_document(['id' => 112, 'title' => 'SVG', 'engine' => 'svg'], $unsupported);
    assert_contains($unsupportedDocument, 'Steer the piece');
    assert_contains($unsupportedDocument, 'perspective(900px)');
    assert_contains($unsupportedDocument, 'Show camera');
});

test('non-camera export removes inference and camera UI while retaining non-camera sound', function () {
    $piece = ['id' => 197, 'title' => 'Split Export', 'engine' => 'p5'];
    $version = [
        'engine' => 'p5',
        'generation_mode' => 'p5',
        'html_code' => '<div id="canvas-container"></div>',
        'css_code' => '',
        'generated_code' => 'window.sketch = function (p) { p.setup = function () { p.createCanvas(320, 240); }; };',
        'camera_overlay' => 1,
        'sonic_params' => '{"tempo":90,"scale":"minor","instrument":"synth","enabled":true,"extras":{"voices":{"ambient":true,"melodic":true,"hand_tracking":true}}}',
    ];
    $full = piece_export_build_manifest($piece, $version);
    $light = piece_export_build_manifest($piece, $version, ['exclude_camera' => true]);
    $fullPaths = array_column($full['runtime_files'], 'zip_path');
    $lightPaths = array_column($light['runtime_files'], 'zip_path');
    assert_true(in_array('runtime/mediapipe-hands/hand_landmarker.task', $fullPaths, true));
    assert_true(!in_array('runtime/mediapipe-hands/hand_landmarker.task', $lightPaths, true));
    assert_not_contains($light['document'], 'Show camera');
    assert_not_contains($light['document'], 'Camera theremin');
    assert_contains($light['document'], 'Sound');
});

echo "\n=== Results ===\n";
echo "Passed: {$passed}\n";
echo "Failed: {$failed}\n";

if ($failed > 0) {
    exit(1);
}
echo "All tests passed!\n";
