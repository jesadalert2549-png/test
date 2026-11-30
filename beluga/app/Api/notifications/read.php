<?php
declare(strict_types=1);
use Beluga\Core\{Request, Response, Database};

if (!Beluga\Core\Auth::check()) Response::fail('กรุณาเข้าสู่ระบบ', 401);
$id = Request::int('id') ?: (int)(Request::jsonBody()['id'] ?? 0);
$uid = Beluga\Core\Auth::id();
if ($id) {
  Database::i()->q("UPDATE notifications SET is_read=1 WHERE id=? AND user_id=?", [$id, $uid]);
} else {
  Database::i()->q("UPDATE notifications SET is_read=1 WHERE user_id=? AND is_read=0", [$uid]);
}
Response::ok();
