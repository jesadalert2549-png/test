<?php
declare(strict_types=1);
use Beluga\Core\{Request, Response, RBAC, Database, Auth, Audit};

RBAC::guard('payments.configure');

$payload = Request::jsonBody();
$id = (int)($payload['id'] ?? 0);
$action = (string)($payload['action'] ?? '');
if (!$id || !in_array($action, ['toggle', 'primary', 'delete'], true)) {
  Response::fail('ข้อมูลบัญชีรับเงินไม่ถูกต้อง', 422);
}

$db = Database::i();
$account = $db->one("SELECT * FROM payment_accounts WHERE id=?", [$id]);
if (!$account) Response::fail('ไม่พบบัญชีรับเงินนี้', 404);

$db->transaction(function () use ($db, $id, $action, $account) {
  if ($action === 'toggle') {
    $db->q("UPDATE payment_accounts SET is_active=?, updated_by=? WHERE id=?",
      [(int)!((bool)$account['is_active']), Auth::id(), $id]);
  } elseif ($action === 'primary') {
    $db->q("UPDATE payment_accounts SET is_primary=0 WHERE id<>?", [$id]);
    $db->q("UPDATE payment_accounts SET is_primary=1, is_active=1, updated_by=? WHERE id=?", [Auth::id(), $id]);
  } elseif ($action === 'delete') {
    $db->q("DELETE FROM payment_accounts WHERE id=?", [$id]);
  }
});

Audit::log('payment_account.' . $action, 'payment_accounts', $id, [
  'label' => $account['label'],
  'bank_name' => $account['bank_name'],
]);
Response::ok(['id' => $id, 'action' => $action]);
