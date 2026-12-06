<?php
define('BELUGA_ROOT', 'c:/xampp/htdocs/test/beluga');
require_once BELUGA_ROOT . '/app/Core/bootstrap.php';
$db = Beluga\Core\Database::i();

echo "=== USERS & USER PACKAGES ===\n";
$users = $db->all("SELECT id, email, role FROM users LIMIT 10");
foreach ($users as $u) {
    echo "User ID: {$u['id']} | Email: {$u['email']} | Role: {$u['role']}\n";
    $pkgs = $db->all("SELECT up.*, p.name_th, p.allow_video, p.max_images_per_listing 
                      FROM user_packages up 
                      JOIN packages p ON p.id = up.package_id 
                      WHERE up.user_id = ?", [$u['id']]);
    if (empty($pkgs)) {
        echo "   -> No packages found!\n";
    } else {
        foreach ($pkgs as $p) {
            echo "   -> Package: {$p['name_th']} (ID: {$p['package_id']}), Status: {$p['status']}, Expires: {$p['expires_at']}, allow_video: {$p['allow_video']}, max_images: {$p['max_images_per_listing']}\n";
        }
    }
}
