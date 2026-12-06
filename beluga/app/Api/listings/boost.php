<?php
declare(strict_types=1);
use Beluga\Core\{Request, Response, RBAC, Database, Auth, Audit};

RBAC::guardUser();
$id = Request::int('id');
if ($id < 1) Response::fail('ต้องระบุประกาศที่ต้องการดัน', 422);

$db = Database::i();
$result = $db->transaction(function () use ($db, $id): array {
  $listing = $db->one('SELECT id, status, boosted_at FROM listings WHERE id=? AND user_id=? FOR UPDATE', [$id, Auth::id()]);
  if (!$listing) return ['error' => 'ไม่พบประกาศของคุณ', 'status' => 404];
  if ($listing['status'] !== 'active') return ['error' => 'ดันได้เฉพาะประกาศที่กำลังออนไลน์', 'status' => 422];
  if (!empty($listing['boosted_at'])) {
    $nextAt = strtotime((string)$listing['boosted_at'] . ' +12 hours');
    if ($nextAt > time()) return ['error' => 'ประกาศนี้ยังอยู่ในช่วงพักการดัน', 'status' => 429, 'next_at' => date('c', $nextAt)];
  }
  $db->q('UPDATE listings SET boosted_at=NOW(), boost_count=boost_count+1 WHERE id=? AND user_id=?', [$id, Auth::id()]);
  Audit::log('listings.boost', 'listings', $id, ['cooldown_hours' => 12]);
  return ['ok' => true, 'next_at' => date('c', time() + 12 * 3600)];
});

if (empty($result['ok'])) {
  Response::json(['ok' => false, 'error' => $result['error'], 'next_at' => $result['next_at'] ?? null], $result['status']);
}
Response::ok(['next_at' => $result['next_at'], 'message' => 'ดันประกาศสำเร็จ']);
