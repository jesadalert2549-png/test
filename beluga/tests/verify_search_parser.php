<?php
declare(strict_types=1);
define('BELUGA_ROOT', dirname(__DIR__));
require_once BELUGA_ROOT . '/app/Core/SearchParser.php';
use Beluga\Core\SearchParser;

$cases = [
  ['ไม่เกิน 3 ล้าน', null, null, 3000000.0],
  ['งบ 5 หมื่น', null, null, 50000.0],
  ['1 - 2 ล้าน', null, 1000000.0, 2000000.0],
  ['คอนโดใกล้ BTS สุขุมวิท งบ 3 ล้าน', 'estates', null, 3000000.0],
  ['รถมือสอง ปี 2023', 'motors', null, null],
  ['ไอโฟน 1 - 2 หมื่น', 'tech', 10000.0, 20000.0],
  ['ไม่เกิน 3 ล้านบาท', null, null, 3000000.0],
];
foreach ($cases as [$query, $category, $min, $max]) {
  $parsed = SearchParser::parse($query);
  if ($category !== null && $parsed['category'] !== $category) {
    throw new RuntimeException("Category parse failed for {$query}");
  }
  if ($min !== null && $parsed['min_price'] !== $min) {
    throw new RuntimeException("Minimum price parse failed for {$query}");
  }
  if ($max !== null && $parsed['max_price'] !== $max) {
    throw new RuntimeException("Maximum price parse failed for {$query}");
  }
}
foreach ([
  ['คอนโดใกล้ BTS สุขุมวิท', 'BTS สุขุมวิท'],
  ['บ้านใกล้ MRT ศูนย์วัฒนธรรม', 'MRT ศูนย์วัฒนธรรม'],
] as [$query, $expectedLocation]) {
  $location = SearchParser::parse($query);
  if ($location['category'] !== 'estates' || $location['location'] !== $expectedLocation) {
    throw new RuntimeException('Thai location/category parse failed');
  }
}
echo 'Search parser cases passed: ' . count($cases) . PHP_EOL;
