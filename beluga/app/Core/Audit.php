<?php
declare(strict_types=1);
namespace Beluga\Core;

/** Immutable, hash-chained audit log. Rows must never be updated or deleted. */
final class Audit {

  public static function log(string $action, string $entityType, ?int $entityId, array $details = []): void {
    $db = Database::i();
    $uid = Auth::id();
    $roleCode = (string)($db->val(
      "SELECT r.code FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ?",
      [$uid ?? 0]) ?? '');
    $prevHash = (string)$db->val("SELECT this_hash FROM audit_logs ORDER BY id DESC LIMIT 1") ?: str_repeat('0', 64);
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $ua = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);

    $payload = json_encode([
      'actor' => $uid, 'role' => $roleCode, 'action' => $action,
      'entity' => [$entityType, $entityId], 'details' => $details,
      'ip' => $ip, 'at' => date('c'),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($payload === false) $payload = '{}';

    // Hash the exact details_json payload stored in DB
    $thisHash = hash_hmac('sha256', $payload . '|' . $prevHash, APP_KEY);

    // Enforce immutability: users (even staff) cannot touch audit_logs via app.
    $db->insert(
      "INSERT INTO audit_logs
        (actor_id, actor_role, action, entity_type, entity_id, details_json, ip_address, user_agent, prev_hash, this_hash)
       VALUES (?,?,?,?,?,?,?,?,?,?)",
      [$uid, $roleCode, $action, $entityType, $entityId, $payload, $ip, $ua, $prevHash, $thisHash]
    );
  }

  /** Verify the whole chain (for admin integrity check). */
  public static function verifyChain(): array {
    $db = Database::i();
    $rows = $db->all("SELECT * FROM audit_logs ORDER BY id ASC");
    $prev = str_repeat('0', 64);
    $brokenAt = null;
    foreach ($rows as $i => $r) {
      $expected = hash_hmac('sha256', (string)$r['details_json'] . '|' . $prev, APP_KEY);
      if ($expected !== $r['this_hash']) { $brokenAt = (int)$r['id']; break; }
      $prev = (string)$r['this_hash'];
    }
    return ['ok' => $brokenAt === null, 'broken_at' => $brokenAt, 'entries' => count($rows)];
  }
}
