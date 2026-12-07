<?php
$res = file_get_contents('https://standardproperty.cloud/');
preg_match_all('/([^{};]+)\{[^}]*opacity:\s*0[^}]*\}/i', $res, $rules);
print_r(array_slice($rules[1], 0, 10));
