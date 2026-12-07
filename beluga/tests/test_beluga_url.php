<?php
$ctx = stream_context_create(['http' => ['ignore_errors' => true]]);
$res = file_get_contents('https://standardproperty.cloud/beluga/public/index.php', false, $ctx);
echo implode("\n", $http_response_header);
echo "\n\nBODY LENGTH: " . strlen((string)$res) . "\n";
echo substr((string)$res, 0, 500);
