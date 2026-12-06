<?php
declare(strict_types=1);
namespace Beluga\Core;

/** Input access with sanitization. Reads are cleaned; writes use prepared statements. */
final class Request {

  public static function wantsJson(): bool {
    return str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')
      || str_contains($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '', 'XMLHttpRequest')
      || str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/api/');
  }

  public static function method(): string { return $_SERVER['REQUEST_METHOD'] ?? 'GET'; }
  public static function isPost(): bool { return self::method() === 'POST'; }

  public static function input(string $key, mixed $default = null): mixed {
    static $json = null;
    if ($json === null) {
      $raw = file_get_contents('php://input');
      $decoded = json_decode($raw ?: '[]', true);
      $json = is_array($decoded) ? $decoded : [];
    }
    $v = $_POST[$key] ?? $json[$key] ?? $_GET[$key] ?? $default;
    if (is_string($v)) return trim($v);
    return $v;
  }

  public static function str(string $key, string $default = ''): string {
    return (string)self::input($key, $default);
  }

  public static function int(string $key, int $default = 0): int {
    return filter_var(self::input($key, $default), FILTER_VALIDATE_INT) ?: $default;
  }

  public static function float(string $key, float $default = 0.0): float {
    $v = filter_var(self::input($key, $default), FILTER_VALIDATE_FLOAT);
    return $v === false ? $default : (float)$v;
  }

  public static function email(string $key): ?string {
    $v = filter_var(self::str($key), FILTER_VALIDATE_EMAIL);
    return $v === false ? null : strtolower($v);
  }

  public static function jsonBody(): array {
    static $json = null;
    if ($json === null) {
      $raw = file_get_contents('php://input');
      $decoded = json_decode($raw ?: '[]', true);
      $json = is_array($decoded) ? $decoded : [];
    }
    return $json;
  }
}
