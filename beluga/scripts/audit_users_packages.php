<?php
define('BELUGA_ROOT', 'c:/xampp/htdocs/test/beluga');
require_once BELUGA_ROOT . '/app/Core/bootstrap.php';
$db = Beluga\Core\Database::i();

echo "=== USER LIST & PACKAGE STATUS ===\n";
$users = $db->all("SELECT id, email, first_name, last_name, is_staff, status FROM users");
foreach ($users as $u) {
    $pkg = $db->one(
      "SELECT up.id as up_id, up.package_id, up.status, up.expires_at, p.slug, p.name_th, p.max_listings, p.max_images_per_listing, p.allow_video
       FROM user_packages up JOIN packages p ON p.id=up.package_id
       WHERE up.user_id=? AND up.status='active' AND up.expires_at>NOW()
       ORDER BY up.expires_at DESC LIMIT 1", [$u['id']]);

    echo "User ID {$u['id']} ({$u['email']}): ";
    if ($pkg) {
        echo "Active Package: [{$pkg['name_th']}] (allow_video: {$pkg['allow_video']}, max_images: {$pkg['max_images_per_listing']}, expires: {$pkg['expires_at']})\n";
    } else {
        // check any package history
        $history = $db->all("SELECT up.*, p.name_th FROM user_packages up JOIN packages p ON p.id=up.package_id WHERE up.user_id=?", [$u['id']]);
        if ($history) {
            echo "NO ACTIVE PACKAGE (Expired or Inactive)! History: " . json_encode($history) . "\n";
        } else {
            echo "NO PACKAGE RECORD AT ALL!\n";
        }
    }
}
