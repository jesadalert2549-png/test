<?php
declare(strict_types=1);
namespace Beluga\Core;

/** XSS output escaping, CSRF tokens, password hashing, rate limiting. */
final class Security {

  /** Escape for HTML output — use on EVERY dynamic value echoed to a page. */
  public static function e(?string $v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
  }

  public static function csrfToken(): string {
    if (empty($_SESSION['csrf'])) {
      $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
  }

  public static function csrfField(): string {
    return '<input type="hidden" name="_csrf" value="' . self::e(self::csrfToken()) . '">';
  }

  /** Validate CSRF for any state-changing request (POST/PUT/DELETE). */
  public static function checkCsrf(): void {
    if (in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD', 'OPTIONS'], true)) return;
    $sent = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!$sent || !hash_equals($_SESSION['csrf'] ?? '', (string)$sent)) {
      http_response_code(419);
      Response::json(['ok' => false, 'error' => 'CSRF token ไม่ถูกต้อง กรุณารีเฟรชหน้า'], 419);
    }
  }

  public static function hashPassword(string $plain): string {
    return password_hash($plain . APP_KEY, PASSWORD_DEFAULT);
  }

  public static function verifyPassword(string $plain, string $hash): bool {
    return password_verify($plain . APP_KEY, $hash);
  }

  /** Simple DB-backed rate limiter (per key + window). Returns true if allowed. */
  public static function rateLimit(string $key, int $max, int $windowSec): bool {
    $db = Database::i();
    $row = $db->one(
      "SELECT hits, window_start FROM rate_limits WHERE rate_key=?",
      [$key]
    );
    $now = time();
    if (!$row || ($now - strtotime((string)$row['window_start'])) > $windowSec) {
      $db->q(
        "INSERT INTO rate_limits (rate_key, hits, window_start) VALUES (?,1,FROM_UNIXTIME(?))
         ON DUPLICATE KEY UPDATE hits=1, window_start=FROM_UNIXTIME(?)",
        [$key, $now, $now]
      );
      return true;
    }
    if ((int)$row['hits'] >= $max) return false;
    $db->q("UPDATE rate_limits SET hits=hits+1 WHERE rate_key=?", [$key]);
    return true;
  }

  /** Format a datetime string into a human-friendly Thai relative time string. */
  public static function timeAgo(?string $datetime): string {
    if (!$datetime) return 'เมื่อเร็วๆ นี้';
    $time = strtotime($datetime);
    if (!$time) return 'เมื่อเร็วๆ นี้';
    $diff = time() - $time;
    if ($diff < 60) return 'เมื่อสักครู่';
    if ($diff < 3600) return max(1, (int)floor($diff / 60)) . ' นาทีที่แล้ว';
    if ($diff < 86400) return max(1, (int)floor($diff / 3600)) . ' ชม. ที่แล้ว';
    if ($diff < 604800) return max(1, (int)floor($diff / 86400)) . ' วันที่แล้ว';
    if ($diff < 2592000) return max(1, (int)floor($diff / 604800)) . ' สัปดาห์ที่แล้ว';
    return date('d/m/Y', $time);
  }
}
