<?php
$res = file_get_contents('https://standardproperty.cloud/');
preg_match('/<head>([\s\S]*?)<\/head>/i', $res, $m);
echo substr($m[1] ?? 'not found', 0, 1500);
