<?php
define('BELUGA_ROOT', 'c:/xampp/htdocs/test/beluga');
require_once BELUGA_ROOT . '/app/Core/bootstrap.php';
$db = Beluga\Core\Database::i();

echo "--- Users ---\n";
print_r($db->all("SELECT id, email, first_name, last_name, is_staff, status FROM users"));

echo "--- Packages ---\n";
print_r($db->all("SELECT id, slug, name_th, max_images_per_listing, allow_video, is_active FROM packages"));

echo "--- User Packages ---\n";
print_r($db->all("SELECT * FROM user_packages"));

echo "--- Upload Dir Writability ---\n";
$uploadDir = UPLOAD_DIR;
echo "UPLOAD_DIR: $uploadDir\n";
echo "Exists: " . (is_dir($uploadDir) ? 'Yes' : 'No') . "\n";
echo "Writable: " . (is_writable($uploadDir) ? 'Yes' : 'No') . "\n";
$imagesDir = $uploadDir . '/images';
$videosDir = $uploadDir . '/videos';
echo "images/ exists: " . (is_dir($imagesDir) ? 'Yes' : 'No') . ", writable: " . (is_writable($imagesDir) ? 'Yes' : 'No') . "\n";
echo "videos/ exists: " . (is_dir($videosDir) ? 'Yes' : 'No') . ", writable: " . (is_writable($videosDir) ? 'Yes' : 'No') . "\n";
