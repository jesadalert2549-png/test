<?php
declare(strict_types=1);
namespace Beluga\Core;

/**
 * Hardened session bootstrap + authentication guard.
 * Session data lives in DB (user_sessions) so it survives restarts and can be revoked.
 */
final class Auth {

  public static function bootSession(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    if (headers_sent()) {
      if (session_status() !== PHP_SESSION_ACTIVE) {
        @session_start();
      }
      return;
    }
    session_name('BELUGA_SID');
    session_set_cookie_params([
      'lifetime' => 0,
      'path' => '/',
      'domain' => '',
      'secure' => !empty($_SERVER['HTTPS']),
      'httponly' => true,
      'samesite' => 'Lax',
    ]);
    session_start();

    // Absolute timeout
    $now = time();
    if (isset($_SESSION['login_at']) && ($now - (int)$_SESSION['login_at']) > SESSION_ABSOLUTE_TIMEOUT) {
      self::logout();
      return;
    }
    // Idle timeout
    if (isset($_SESSION['last_activity']) && ($now - (int)$_SESSION['last_activity']) > SESSION_IDLE_TIMEOUT) {
      self::logout();
      return;
    }
    $_SESSION['last_activity'] = $now;
  }

  /**
   * Release session lock so concurrent requests (page views, assets, ajax) are not blocked.
   * Session data remains in memory for reading via $_SESSION.
   */
  public static function releaseSessionLock(): void {
    if (session_status() === PHP_SESSION_ACTIVE) {
      session_write_close();
    }
  }

  public static function login(string $email, string $password): array {
    $db = Database::i();

    // Rate limit per IP (exempt local dev testing from strict lockout)
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $isLocalDev = in_array($ip, ['127.0.0.1', '::1', 'localhost'], true);
    if (!$isLocalDev && !Security::rateLimit('login:' . $ip, LOGIN_MAX_ATTEMPTS, LOGIN_LOCKOUT_SECONDS)) {
      return ['ok' => false, 'error' => 'ลองเข้าสู่ระบบหลายครั้งเกินไป ลองอีกครั้งใน 10 นาที'];
    }

    $user = $db->one("SELECT * FROM users WHERE email = ?", [trim(strtolower($email))]);
    if (!$user || !Security::verifyPassword($password, (string)$user['password_hash'])) {
      return ['ok' => false, 'error' => 'อีเมลหรือรหัสผ่านไม่ถูกต้อง'];
    }
    if ($user['status'] !== 'active') {
      return ['ok' => false, 'error' => 'บัญชีนี้ถูกระงับการใช้งาน'];
    }

    self::bootSession();
    if (session_status() === PHP_SESSION_ACTIVE) {
      session_regenerate_id(true);                       // anti session-fixation
    }
    $_SESSION['uid'] = (int)$user['id'];
    $_SESSION['role_id'] = $user['role_id'] ? (int)$user['role_id'] : null;
    $_SESSION['is_staff'] = (int)$user['is_staff'] === 1;
    $_SESSION['login_at'] = time();
    $_SESSION['last_activity'] = time();
    unset($_SESSION['csrf']);                          // rotate CSRF after login

    $db->q("UPDATE users SET last_login_at = NOW() WHERE id = ?", [$user['id']]);
    $db->q("DELETE FROM rate_limits WHERE rate_key = ?", ['login:' . $ip]);
    Audit::log('auth.login', 'user', (int)$user['id'], []);
    return ['ok' => true, 'user' => $user];
  }

  public static function loginAsUser(int $userId): ?array {
    $db = Database::i();
    $user = $db->one("SELECT * FROM users WHERE id = ?", [$userId]);
    if (!$user || $user['status'] !== 'active') return null;

    self::bootSession();
    if (session_status() === PHP_SESSION_ACTIVE) {
      session_regenerate_id(true);
    }
    $_SESSION['uid'] = (int)$user['id'];
    $_SESSION['role_id'] = $user['role_id'] ? (int)$user['role_id'] : null;
    $_SESSION['is_staff'] = (int)$user['is_staff'] === 1;
    $_SESSION['login_at'] = time();
    $_SESSION['last_activity'] = time();
    unset($_SESSION['csrf']);

    $db->q("UPDATE users SET last_login_at = NOW() WHERE id = ?", [$user['id']]);
    Audit::log('auth.social_login', 'user', (int)$user['id'], []);
    return $user;
  }

  public static function logout(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
      $p = session_get_cookie_params();
      setcookie(session_name(), '', time() - 42000,
        $p['path'], $p['domain'], (bool)$p['secure'], (bool)$p['httponly']);
    }
    session_destroy();
  }

  public static function user(): ?array {
    if (empty($_SESSION['uid'])) return null;
    static $cache = null;
    return $cache ??= Database::i()->one(
      "SELECT u.*, r.code AS role_code, r.name_th AS role_name_th
       FROM users u LEFT JOIN roles r ON r.id = u.role_id WHERE u.id = ?",
      [(int)$_SESSION['uid']]
    );
  }

  public static function id(): ?int { return isset($_SESSION['uid']) ? (int)$_SESSION['uid'] : null; }
  public static function check(): bool { return self::id() !== null; }
  public static function isStaff(): bool { return self::check() && !empty($_SESSION['is_staff']); }
  public static function role(): ?string { $u = self::user(); return $u['role_code'] ?? null; }
}
