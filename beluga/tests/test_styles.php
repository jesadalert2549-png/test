<?php
$res = file_get_contents('https://standardproperty.cloud/');
preg_match_all('/<style[^>]*>([\s\S]*?)<\/style>/i', $res, $styles);
foreach ($styles[1] as $idx => $s) {
  echo "STYLE $idx:\n" . substr($s, 0, 400) . "\n---\n";
}
