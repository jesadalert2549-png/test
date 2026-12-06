<?php
declare(strict_types=1);
use Beluga\Core\{Auth, RBAC, Database, Request, Response};

RBAC::guardUser();
$id = Request::int('id');
$favorite = !empty(Request::jsonBody()['favorite']);
if ($id < 1) Response::fail('ต้องระบุประกาศ', 422);
$db = Database::i();
$listing = $db->one("SELECT id, user_id FROM listings WHERE id=? AND status='active'", [$id]);
if (!$listing) Response::fail('ไม่พบประกาศที่เปิดขาย', 404);
if ((int)$listing['user_id'] === Auth::id()) Response::fail('ไม่สามารถเพิ่มประกาศของตัวเองเป็นรายการโปรด', 422);
if ($favorite) {
  $db->q('INSERT IGNORE INTO listing_favorites (user_id, listing_id) VALUES (?,?)', [Auth::id(), $id]);
} else {
  $db->q('DELETE FROM listing_favorites WHERE user_id=? AND listing_id=?', [Auth::id(), $id]);
}
Response::ok(['id' => $id, 'favorite' => $favorite]);
