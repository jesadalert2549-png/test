<?php
declare(strict_types=1);
namespace Beluga\Core;

final class SearchParser {
  private const CATEGORY_TERMS = [
    'estates' => ['คอนโด', 'บ้าน', 'ที่ดิน', 'อสังหา', 'อสังหาริมทรัพย์'],
    'motors' => ['รถยนต์', 'รถ', 'มอเตอร์ไซค์', 'มอเตอร์ไซ', 'จักรยานยนต์'],
    'tech' => ['ไอโฟน', 'iphone', 'แมคบุ๊ค', 'macbook', 'มือถือ', 'โทรศัพท์', 'โน้ตบุ๊ก', 'แล็ปท็อป'],
    'everything' => ['กล้อง', 'นาฬิกา', 'จิวเวลรี', 'สนีกเกอร์', 'แฟชั่น', 'ของแต่งบ้าน'],
  ];

  public static function parse(string $query): array {
    $remaining = trim(preg_replace('/\s+/u', ' ', $query) ?? $query);
    $parsed = [
      'category' => null,
      'min_price' => null,
      'max_price' => null,
      'condition' => null,
      'year' => null,
      'location' => null,
      'search_text' => $remaining,
    ];

    $atom = '(\d+(?:[.,]\d+)?)\s*(ล้าน|แสน|หมื่น|พัน)?';
    if (preg_match('/' . $atom . '\s*(?:-|ถึง)\s*' . $atom . '(?:\s*บาท)?/u', $remaining, $match, PREG_OFFSET_CAPTURE)) {
      $leftUnit = $match[2][0] !== '' ? $match[2][0] : $match[4][0];
      $rightUnit = $match[4][0] !== '' ? $match[4][0] : $leftUnit;
      $left = self::amount($match[1][0], $leftUnit);
      $right = self::amount($match[3][0], $rightUnit);
      $parsed['min_price'] = min($left, $right);
      $parsed['max_price'] = max($left, $right);
      $remaining = self::removeMatch($remaining, $match[0]);
    } elseif (preg_match('/(?:ไม่เกิน|ต่ำกว่า|งบ(?:ประมาณ)?|ราคาไม่เกิน)\s*' . $atom . '(?:\s*บาท)?/u', $remaining, $match, PREG_OFFSET_CAPTURE)) {
      $parsed['max_price'] = self::amount($match[1][0], $match[2][0]);
      $remaining = self::removeMatch($remaining, $match[0]);
    }

    foreach (self::CATEGORY_TERMS as $category => $terms) {
      foreach ($terms as $term) {
        if (preg_match('/' . preg_quote($term, '/') . '/iu', $remaining, $match, PREG_OFFSET_CAPTURE)) {
          $parsed['category'] = $category;
          $remaining = self::removeMatch($remaining, $match[0]);
          break 2;
        }
      }
    }

    foreach (['มือสอง', 'ป้ายแดง'] as $condition) {
      if (preg_match('/' . preg_quote($condition, '/') . '/u', $remaining, $match, PREG_OFFSET_CAPTURE)) {
        $parsed['condition'] = $condition;
        $remaining = self::removeMatch($remaining, $match[0]);
        break;
      }
    }
    if (preg_match('/ปี\s*(20\d{2})/u', $remaining, $match, PREG_OFFSET_CAPTURE)) {
      $parsed['year'] = $match[1][0];
      $remaining = self::removeMatch($remaining, $match[0]);
    }
    if (preg_match('/(?:ใกล้\s*)?(BTS|MRT)\s*([\p{L}\p{M}\d-]+(?:\s+[\p{L}\p{M}\d-]+){0,2})/iu', $remaining, $match, PREG_OFFSET_CAPTURE)) {
      $parsed['location'] = trim($match[1][0] . ' ' . $match[2][0]);
      if ($parsed['category'] === null) $parsed['category'] = 'estates';
      $remaining = self::removeMatch($remaining, $match[0]);
    }

    $remaining = trim(preg_replace('/[\s,，]+/u', ' ', $remaining) ?? $remaining);
    $parsed['search_text'] = $remaining;
    return $parsed;
  }

  private static function amount(string $number, string $unit): float {
    $value = (float)str_replace(',', '.', $number);
    return $value * match ($unit) {
      'ล้าน' => 1000000,
      'แสน' => 100000,
      'หมื่น' => 10000,
      'พัน' => 1000,
      default => 1,
    };
  }

  private static function removeMatch(string $text, array $match): string {
    return substr_replace($text, ' ', $match[1], strlen($match[0]));
  }
}
