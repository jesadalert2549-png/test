<?php
define('BELUGA_ROOT', 'c:/xampp/htdocs/test/beluga');
require_once BELUGA_ROOT . '/app/Core/bootstrap.php';
$db = Beluga\Core\Database::i();

echo "--- USERS ---\n";
$users = $db->all('SELECT id, email, role_id, is_staff, status FROM users');
print_r($users);

echo "--- PACKAGES ---\n";
$pkgs = $db->all('SELECT id, code, name_th, max_images_per_listing, allow_video, is_active FROM packages');
print_r($pkgs);

echo "--- USER_PACKAGES ---\n";
$userPkgs = $db->all('SELECT id, user_id, package_id, status, expires_at, NOW() as current_time FROM user_packages');
print_r($userPkgs);
