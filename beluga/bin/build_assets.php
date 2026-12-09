<?php
declare(strict_types=1);

/**
 * Beluga Asset Bundler & Minifier
 * Run this anytime CSS or JS files are updated:
 * php beluga/bin/build_assets.php
 */

define('BELUGA_ROOT', dirname(__DIR__));

function minifyCss(string $css): string {
    // 1. Remove comments
    $css = preg_replace('!/\*[^*]*\*+([^/][^*]*\*+)*/!', '', $css);
    // 2. Normalize whitespace
    $css = preg_replace('/\s+/', ' ', $css);
    // 3. Remove space around symbols
    $css = preg_replace('/\s*([:;{}])\s*/', '$1', $css);
    $css = str_replace(';}', '}', $css);
    $css = str_replace(' > ', '>', $css);
    $css = str_replace(' + ', '+', $css);
    $css = str_replace(' {', '{', $css);
    $css = str_replace('{ ', '{', $css);
    $css = str_replace(' }', '}', $css);
    return trim($css);
}

function minifyJs(string $js): string {
    $lines = explode("\n", $js);
    $out = [];
    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '//')) continue;
        $out[] = $trimmed;
    }
    $js = implode("\n", $out);
    $js = preg_replace('!/\*[^*]*\*+([^/][^*]*\*+)*/!', '', $js);
    return $js;
}

$cssDir = BELUGA_ROOT . '/public/assets/css';
$jsDir = BELUGA_ROOT . '/public/assets/js';

$tokens = file_get_contents($cssDir . '/tokens.css');
$beluga = file_get_contents($cssDir . '/beluga.css');
$apple = file_get_contents($cssDir . '/apple.css');
$utils = is_file($cssDir . '/utilities.css') ? file_get_contents($cssDir . '/utilities.css') : '';

$bundleRaw = $tokens . "\n" . $beluga . "\n" . $apple . "\n" . $utils;
$bundleMin = minifyCss($bundleRaw);

file_put_contents($cssDir . '/beluga.bundle.min.css', $bundleMin);

$rawSize = strlen($bundleRaw);
$minSize = strlen($bundleMin);
$gzSize = strlen(gzencode($bundleMin, 9));

echo "CSS BUNDLE STATS:\n";
echo "Raw combined: " . round($rawSize / 1024, 1) . " KB\n";
echo "Minified: " . round($minSize / 1024, 1) . " KB\n";
echo "Gzipped: " . round($gzSize / 1024, 1) . " KB\n\n";

$belugaJs = file_get_contents($jsDir . '/beluga.js');
$belugaJsMin = minifyJs($belugaJs);
file_put_contents($jsDir . '/beluga.min.js', $belugaJsMin);

$rawJs = strlen($belugaJs);
$minJs = strlen($belugaJsMin);
$gzJs = strlen(gzencode($belugaJsMin, 9));

echo "JS STATS:\n";
echo "Raw: " . round($rawJs / 1024, 1) . " KB\n";
echo "Minified: " . round($minJs / 1024, 1) . " KB\n";
echo "Gzipped: " . round($gzJs / 1024, 1) . " KB\n";
