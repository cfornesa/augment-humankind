<?php
// Temporary C-12 diagnostic (#17). Not a suite. Never merged.
declare(strict_types=1);
ini_set('memory_limit', '512M'); // as the suite does

require_once __DIR__ . '/public/app/helpers/art-piece-generation.php';
require_once __DIR__ . '/public/app/helpers/immersive-chrome.php';
require_once __DIR__ . '/public/app/helpers/piece-render.php';

echo 'PHP ', PHP_VERSION, ' libxml ', LIBXML_DOTTED_VERSION, PHP_EOL;

// The input is built inside the suite's closure, so it is copied here verbatim.
function scene(string $src): string
{
    return '<a-scene id="scene"><a-assets><a-asset-item id="centerpiece" src="' . $src . '" type="model/gltf-binary"></a-asset-item></a-assets>'
        . '<a-entity id="centerpiece-entity" gltf-model="#centerpiece"></a-entity><a-camera></a-camera></a-scene>';
}
$prefix = 'data:model/gltf-binary;base64,';
$bigDataUri = $prefix . str_repeat('AAAA', 6_500_000);
$html = scene($bigDataUri);

function short(string $s): string
{
    return preg_replace_callback('/A{64,}/', static fn(array $m): string => '[A x ' . strlen($m[0]) . ']', $s) ?? substr($s, 0, 600);
}
function show_errors(array $errors): void
{
    echo '  libxml errors: ', count($errors), PHP_EOL;
    foreach ($errors as $e) {
        echo '    level=', $e->level, ' code=', $e->code, ' line=', $e->line, ' column=', $e->column, ' message=', substr(trim($e->message), 0, 300), PHP_EOL;
    }
}

echo "\n=== 1. The real call, as the case makes it ===\n";
$internal = libxml_use_internal_errors(true);
libxml_clear_errors();
$result = piece_aframe_normalize_texture_assets($html, static fn(string $src): string => $src);
$after = libxml_get_errors();
libxml_use_internal_errors($internal);
echo '  input length: ', strlen($html), ' (data URI value: ', strlen($bigDataUri), ')', PHP_EOL;
echo '  output length: ', strlen($result), PHP_EOL;
echo '  contains centerpiece-entity: ', str_contains($result, 'centerpiece-entity') ? 'yes' : 'no', PHP_EOL;
echo '  contains the data URI prefix: ', str_contains($result, $prefix) ? 'yes' : 'no', PHP_EOL;
$out = short($result);
$at = strpos($out, $prefix);
echo '  output (A runs collapsed)', $at === false ? ', whole: ' : ', around the data URI: ', PHP_EOL;
echo '  >>>', $at === false ? substr($out, 0, 1500) : substr($out, max(0, $at - 200), 700), '<<<', PHP_EOL;
show_errors($after);
echo "  (the function calls libxml_use_internal_errors(true), then libxml_clear_errors() right after loadHTML)\n";

// 2 onwards mirror the function's parse step so errors can be read before they are cleared.
function parse(string $html, int $extraFlags, string $label): void
{
    $html = preg_replace('#</a-asset-item\s*>#i', '', $html) ?? $html;
    $html = preg_replace('#<a-asset-item\b([^>]*?)/?>#i', '<a-asset-item$1></a-asset-item>', $html) ?? $html;
    $dom = new DOMDocument('1.0', 'UTF-8');
    $internal = libxml_use_internal_errors(true);
    libxml_clear_errors();
    $loaded = $dom->loadHTML(
        '<?xml encoding="utf-8" ?><div id="creatr-aframe-root">' . $html . '</div>',
        LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | $extraFlags
    );
    $errors = libxml_get_errors();
    libxml_clear_errors();
    libxml_use_internal_errors($internal);
    $xpath = new DOMXPath($dom);
    $kept = 0;
    foreach ($xpath->query('//a-asset-item') as $node) {
        $kept += strlen($node->getAttribute('src'));
    }
    echo '  [', $label, '] loadHTML returned ', var_export($loaded, true),
        ', entity in DOM: ', $xpath->query('//*[@id="centerpiece-entity"]')->length > 0 ? 'yes' : 'no',
        ', src chars kept: ', $kept, PHP_EOL;
    show_errors($errors);
}

echo "\n=== 2. Mirrored loadHTML, same flags ===\n";
parse($html, 0, 'as the function');

echo "\n=== 3. Control: same, plus LIBXML_PARSEHUGE ===\n";
parse($html, LIBXML_PARSEHUGE, 'PARSEHUGE');

echo "\n=== 4. Size threshold (one attribute value of exactly N chars) ===\n";
foreach ([5_600_000, 9_999_000, 10_000_000, 10_000_001, 10_001_000] as $n) {
    parse(scene($prefix . str_repeat('A', $n - strlen($prefix))), 0, "N={$n}");
}

echo "\n=== 5. Three values of 5,600,000 chars in one document ===\n";
$items = '';
foreach ([1, 2, 3] as $i) {
    $items .= '<a-asset-item id="m' . $i . '" src="' . $prefix . str_repeat('A', 5_600_000 - strlen($prefix)) . '"></a-asset-item>';
}
parse('<a-scene><a-assets>' . $items . '</a-assets><a-entity id="centerpiece-entity"></a-entity></a-scene>', 0, '3 x 5.6M');
