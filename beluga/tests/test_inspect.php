<?php
$res = file_get_contents('https://standardproperty.cloud/');
if (strpos($res, 'Fatal error') !== false || strpos($res, 'Exception') !== false) {
  echo "PHP ERROR FOUND IN HTML:\n";
  preg_match_all('/(Fatal error|Exception|Warning|Notice)[^\n<]*/i', $res, $errs);
  print_r($errs[0]);
} else {
  echo "No obvious text errors. Checking if HTML contains listings:\n";
  preg_match_all('/class="[^"]*card[^"]*"/i', $res, $cards);
  echo "Found " . count($cards[0]) . " card elements in HTML.\n";
}
