<?php
try {
  require __DIR__ . '/beluga/config/config.php';
  echo "Config loaded\n";
  require __DIR__ . '/beluga/app/Core/Database.php';
  echo "Database class loaded\n";
  $db = Beluga\Core\Database::i();
  echo "Connected to DB\n";
  $res = $db->all('SELECT l.id, l.title, limg.all_gallery_images FROM listings l LEFT JOIN (SELECT listing_id, GROUP_CONCAT(COALESCE(file_path, image_url, thumb_url) ORDER BY is_cover DESC, sort_order ASC, id ASC SEPARATOR "||") AS all_gallery_images FROM listing_images GROUP BY listing_id) limg ON limg.listing_id=l.id WHERE l.status="active" LIMIT 5');
  foreach ($res as $r) {
    echo "ID: " . $r['id'] . " | " . $r['title'] . "\nImages: " . $r['all_gallery_images'] . "\n\n";
  }
} catch (\Throwable $e) {
  echo "Error: " . $e->getMessage() . "\n" . $e->getTraceAsString();
}
