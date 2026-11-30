<?php
declare(strict_types=1);
use Beluga\Core\{Response, Database};

if (!Beluga\Core\Auth::check()) Response::fail('กรุณาเข้าสู่ระบบ', 401);
$uid = Beluga\Core\Auth::id();
$rows = Database::i()->all(
  "SELECT id, type, title, body, link_url, is_read, created_at FROM notifications
   WHERE user_id=? ORDER BY created_at DESC LIMIT 50", [$uid]);
$unread = (int)Database::i()->val("SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0", [$uid]);
Response::ok(['notifications' => $rows, 'unread' => $unread]);
