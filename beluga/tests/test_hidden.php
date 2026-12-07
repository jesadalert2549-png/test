<?php
$res = file_get_contents('https://standardproperty.cloud/');
preg_match_all('/(opacity:\s*0|visibility:\s*hidden|display:\s*none)[^;\}]*/i', $res, $hidden);
print_r(array_slice($hidden[0], 0, 15));
