<?php
declare(strict_types=1);
namespace Beluga\Core;

final class PackagePricing {
  public const VAT_RATE = 0.07;

  public static function quote(float $price): array {
    if (!is_finite($price) || $price < 0) {
      throw new \InvalidArgumentException('Package price must be a non-negative finite amount');
    }
    $subtotal = round($price, 2);
    $vat = round($subtotal * self::VAT_RATE, 2);
    return [
      'subtotal' => $subtotal,
      'vat' => $vat,
      'total' => round($subtotal + $vat, 2),
    ];
  }
}
