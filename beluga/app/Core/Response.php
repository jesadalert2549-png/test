<?php
declare(strict_types=1);
namespace Beluga\Core;

/** Uniform JSON responses + redirects. Never echo raw success before backend confirm. */
final class Response {

  public static function json(array $data, int $status = 200): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
  }

  public static function ok(array $data = []): never { self::json(['ok' => true] + $data); }
  public static function fail(string $error, int $status = 400): never { self::json(['ok' => false, 'error' => $error], $status); }

  public static function redirect(string $path): never {
    header('Location: ' . $path);
    exit;
  }
}
