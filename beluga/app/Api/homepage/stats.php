<?php
declare(strict_types=1);
use Beluga\Core\{Response, Database};

$db = Database::i();

$users = (int)$db->val("SELECT COUNT(*) FROM users WHERE status='active'");
$listings = (int)$db->val("SELECT COUNT(*) FROM listings WHERE status='active'");
$verified = (int)$db->val("SELECT COUNT(DISTINCT user_id) FROM user_verifications WHERE status='approved'");

Response::ok([
  'users' => $users,
  'listings' => $listings,
  'verified_sellers' => $verified,
  'updated_at' => date('Y-m-d H:i:s'),
]);
