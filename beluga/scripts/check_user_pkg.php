<?php
define('BELUGA_ROOT', 'c:/xampp/htdocs/test/beluga');
require_once BELUGA_ROOT . '/app/Core/bootstrap.php';
$db = Beluga\Core\Database::i();

echo "--- PACKAGES ---\n";
$pkgs = $db->all("SELECT id, slug, name_th, max_listings, max_images_per_listing, allow_video, is_active FROM packages");
foreach ($pkgs as $p) {
    print_r($p);
}

echo "--- USER 13 (jesada) PACKAGE ---\n";
$u13 = $db->one(
  "SELECT up.*, p.name_th, p.max_images_per_listing, p.allow_video
   FROM user_packages up JOIN packages p ON p.id=up.package_id
   WHERE up.user_id=13 AND up.status='active' AND up.expires_at>NOW()
   ORDER BY up.expires_at DESC LIMIT 1"
);
print_r($u13);

echo "--- USER 1 (founder) PACKAGE ---\n";
$u1 = $db->one(
  "SELECT up.*, p.name_th, p.max_images_per_listing, p.allow_video
   FROM user_packages up JOIN packages p ON p.id=up.package_id
   WHERE up.user_id=1 AND up.status='active' AND up.expires_at>NOW()
   ORDER BY up.expires_at DESC LIMIT 1"
);
print_r($u1);
