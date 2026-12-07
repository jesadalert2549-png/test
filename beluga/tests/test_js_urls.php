<?php
$urls = [
  'https://standardproperty.cloud/js/site-controls.js',
  'https://standardproperty.cloud/js/instant-page.js',
  'https://standardproperty.cloud/js/favorites.js',
  'https://standardproperty.cloud/js/page-transition.js',
  'https://standardproperty.cloud/js/app.js'
];
foreach ($urls as $u) {
  $ctx = stream_context_create(['http' => ['ignore_errors' => true]]);
  $res = file_get_contents($u, false, $ctx);
  echo "$u -> " . substr($http_response_header[0] ?? '', 0, 30) . " (len: " . strlen((string)$res) . ")\n";
}
