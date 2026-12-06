<?php
error_reporting(E_ALL);
ini_set('display_errors', '1');

define('BELUGA_ROOT', __DIR__ . '/beluga');
require_once BELUGA_ROOT . '/app/Core/bootstrap.php';

try {
  $db = Beluga\Core\Database::i();
  echo "Connected successfully to database.\n";

  // Check columns on packages
  $pkgCols = array_column($db->all('SHOW COLUMNS FROM packages'), 'Field');
  if (!in_array('slug', $pkgCols)) {
    $db->query("ALTER TABLE packages ADD COLUMN slug VARCHAR(64) NULL AFTER code");
    echo "Added slug to packages\n";
  }
  $db->query("UPDATE packages SET slug='starter' WHERE code='starter' OR name_en LIKE '%Starter%'");
  $db->query("UPDATE packages SET slug='pro-seller', allow_video=1, max_images_per_listing=15 WHERE code='pro' OR code='pro-seller' OR name_en LIKE '%Pro%'");
  $db->query("UPDATE packages SET slug=code WHERE slug IS NULL OR slug=''");

  // Check columns on listings
  $listingCols = array_column($db->all('SHOW COLUMNS FROM listings'), 'Field');
  if (!in_array('slug', $listingCols)) {
    $db->query("ALTER TABLE listings ADD COLUMN slug VARCHAR(255) NULL AFTER title");
    echo "Added slug to listings\n";
  }
  if (!in_array('video_url', $listingCols)) {
    $db->query("ALTER TABLE listings ADD COLUMN video_url VARCHAR(500) NULL AFTER video_path");
    echo "Added video_url to listings\n";
  }

  // Check columns on listing_images
  $imgCols = array_column($db->all('SHOW COLUMNS FROM listing_images'), 'Field');
  if (!in_array('image_url', $imgCols)) {
    $db->query("ALTER TABLE listing_images ADD COLUMN image_url VARCHAR(255) NULL AFTER listing_id");
    echo "Added image_url to listing_images\n";
  }
  if (!in_array('thumb_url', $imgCols)) {
    $db->query("ALTER TABLE listing_images ADD COLUMN thumb_url VARCHAR(255) NULL AFTER image_url");
    echo "Added thumb_url to listing_images\n";
  }
  if (in_array('file_path', $imgCols)) {
    $db->query("ALTER TABLE listing_images MODIFY COLUMN file_path VARCHAR(255) NULL");
    echo "Modified file_path to be NULL\n";
  }

  echo "Migration completed successfully!\n";
} catch (\Throwable $e) {
  echo "ERROR: " . $e->getMessage() . "\n" . $e->getTraceAsString() . "\n";
}
