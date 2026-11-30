<?php
declare(strict_types=1);
use Beluga\Core\{Request, Response, RBAC, Database, Audit};

RBAC::guard('listings.moderate');
$payload = Request::jsonBody();
$id = (int)($payload['id'] ?? 0);
$decision = $payload['decision'] ?? '';          // approve | reject
$reason = trim((string)($payload['reason'] ?? ''));

if (!$id || !in_array($decision, ['approve', 'reject'], true)) Response::fail('ข้อมูลไม่ครบ', 422);
if ($decision === 'reject' && mb_strlen($reason) < 5) Response::fail('ต้องระบุเหตุผลการปฏิเสธ', 422);

$db = Database::i();
$newStatus = $decision === 'approve' ? 'active' : 'rejected';
$old = $db->one("SELECT user_id, title, status FROM listings WHERE id=?", [$id]);
if (!$old) Response::fail('ไม่พบประกาศ', 404);

$db->q("UPDATE listings SET status=?, rejection_reason=?, published_at=" . ($newStatus === 'active' ? 'NOW()' : 'NULL') . " WHERE id=?",
  [$newStatus, $reason ?: null, $id]);

$db->q("INSERT INTO notifications (user_id, type, title, body) VALUES (?,?,?,?)",
  [$old['user_id'], 'listing_' . $decision, $decision === 'approve' ? 'ประกาศผ่านการตรวจสอบแล้ว' : 'ประกาศถูกปฏิเสธ',
   $old['title'] . ($reason ? ' — ' . $reason : '')]);

Audit::log('listings.moderate', 'listings', $id, ['decision' => $decision, 'reason' => $reason]);
Response::ok(['status' => $newStatus]);
