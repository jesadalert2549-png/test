<?php
declare(strict_types=1);
namespace Beluga\Core;

/**
 * Server-side authorization middleware.
 * Every protected request MUST call one of the can/guard methods — client-side
 * menu hiding is cosmetic only.
 */
final class RBAC {

  /** Permission codes held by the current user (cached per request). */
  public static function permissions(): array {
    static $perms = null;
    if ($perms !== null) return $perms;
    $uid = Auth::id();
    if (!$uid) return $perms = [];
    $perms = array_column(Database::i()->all(
      "SELECT p.code FROM permissions p
       JOIN role_permissions rp ON rp.permission_id = p.id
       WHERE rp.role_id = ?", [$_SESSION['role_id'] ?? 0]), 'code');
    return $perms;
  }

  public static function can(string $permission): bool {
    return in_array($permission, self::permissions(), true);
  }

  /** Guard: abort with 403 (JSON or redirect) when permission is missing. */
  public static function guard(string $permission): void {
    if (!Auth::isStaff() || !self::can($permission)) {
      Audit::log('rbac.denied', 'permission', null, ['needed' => $permission]);
      if (Request::wantsJson()) {
        Response::json(['ok' => false, 'error' => 'คุณไม่มีสิทธิ์เข้าถึงส่วนนี้'], 403);
      }
      http_response_code(403);
      exit(require BELUGA_ROOT . '/views/errors/403.php');
    }
  }

  /** Guard: must be logged-in staff. */
  public static function guardStaff(): void {
    if (!Auth::isStaff()) {
      if (Request::wantsJson()) {
        Response::json(['ok' => false, 'error' => 'ต้องเข้าสู่ระบบด้วยบัญชีทีมงาน'], 401);
      }
      header('Location: ' . BASE_URL . '/login');
      exit;
    }
  }

  /** Guard: any logged-in user. */
  public static function guardUser(): void {
    if (!Auth::check()) {
      if (Request::wantsJson()) {
        Response::json(['ok' => false, 'error' => 'กรุณาเข้าสู่ระบบ'], 401);
      }
      header('Location: ' . BASE_URL . '/login');
      exit;
    }
  }

  /** Staff cannot elevate their own role (anti self-privilege-escalation). */
  public static function assertNotSelfRoleChange(int $targetUserId, ?int $newRoleId): void {
    if (Auth::id() === $targetUserId && $newRoleId !== ($_SESSION['role_id'] ?? null)) {
      Response::json(['ok' => false, 'error' => 'ห้ามเปลี่ยนบทบาทของตัวเอง'], 403);
    }
  }
}
