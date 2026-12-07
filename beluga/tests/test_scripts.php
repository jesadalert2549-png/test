<?php
$res = file_get_contents('https://standardproperty.cloud/');
preg_match_all('/<script[^>]*src="([^"]*)"[^>]*>/i', $res, $scripts);
print_r($scripts[1]);
