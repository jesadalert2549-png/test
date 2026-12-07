<?php
$css_files = [
  'site-controls.css', 'seo-footer.css', 'promo-banners.css',
  'ios-buttons.css', 'a11y.css', 'ios-card.css',
  'header-tidy.css', 'ios-liquid-glass.css'
];
foreach ($css_files as $f) {
  $c = @file_get_contents('https://standardproperty.cloud/css/' . $f);
  echo '=== ' . $f . ' (' . strlen($c) . ' bytes) ===' . PHP_EOL;
  if (preg_match_all('/(body|html|\.[\w-]+)\s*\{[^}]*(opacity\s*:\s*0|visibility\s*:\s*hidden|display\s*:\s*none)[^}]*\}/i', $c, $m)) {
    foreach ($m[0] as $match) {
      echo '  ' . substr($match, 0, 100) . PHP_EOL;
    }
  }
}
