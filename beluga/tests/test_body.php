<?php
$res = file_get_contents('https://standardproperty.cloud/');
preg_match('/<body[^>]*>/i', $res, $m);
echo "BODY TAG: " . ($m[0] ?? 'not found') . "\n";
preg_match_all('/<link[^>]*rel="stylesheet"[^>]*>/i', $res, $links);
echo "STYLESHEETS:\n" . implode("\n", $links[0]) . "\n";
