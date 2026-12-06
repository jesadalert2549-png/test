<?php
define('BELUGA_ROOT', 'c:/xampp/htdocs/test/beluga');
require_once BELUGA_ROOT . '/app/Core/bootstrap.php';
$db = Beluga\Core\Database::i();

echo "--- Packages ---\n";
print_r($db->all('SELECT id, code, name_th, max_images_per_listing, allow_video FROM packages'));

echo "--- User Packages ---\n";
print_r($db->all('SELECT up.*, u.username, u.email, u.role FROM user_packages up JOIN users u ON u.id=up.user_id'));

echo "--- Users without active package ---\n";
print_r($db->all("SELECT id, username, email, role FROM users WHERE id NOT IN (SELECT user_id FROM user_packages WHERE status='active' AND expires_at>NOW())"));

echo "--- Upload Dir Writability ---\n";
$uploadDir = UPLOAD_DIR;
echo "UPLOAD_DIR: $uploadDir\n";
echo "Exists: " . (is_dir($uploadDir) ? 'Yes' : 'No') . "\n";
echo "Writable: " . (is_writable($uploadDir) ? 'Yes' : 'No') . "\n";
$imagesDir = $uploadDir . '/images';
$videosDir = $uploadDir . '/videos';
echo "images/ exists: " . (is_dir($imagesDir) ? 'Yes' : 'No') . ", writable: " . (is_writable($imagesDir) ? 'Yes' : 'No') . "\n";
echo "videos/ exists: " . (is_dir($videosDir) ? 'Yes' : 'No') . ", writable: " . (is_writable($videosDir) ? 'Yes' : 'No') . "\n";
