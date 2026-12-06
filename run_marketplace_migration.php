<?php
declare(strict_types=1);
error_reporting(E_ALL);
ini_set('display_errors', '1');
if (PHP_SAPI !== 'cli') {
  http_response_code(404);
  exit;
}

define('BELUGA_ROOT', __DIR__ . '/beluga');
require_once BELUGA_ROOT . '/app/Core/bootstrap.php';

use Beluga\Core\Database;

try {
  $db = Database::i();
  $columns = array_column($db->all('SHOW COLUMNS FROM category_attributes'), 'Field');
  if (!in_array('is_filterable', $columns, true)) {
    $db->q('ALTER TABLE category_attributes ADD COLUMN is_filterable TINYINT(1) NOT NULL DEFAULT 1 AFTER is_required');
    echo "Added category_attributes.is_filterable\n";
  }
  $type = $db->one("SHOW COLUMNS FROM category_attributes LIKE 'attr_type'");
  if ($type && strpos((string)$type['Type'], "'range'") === false) {
    $db->q("ALTER TABLE category_attributes MODIFY attr_type ENUM('text','number','select','multiselect','boolean','range','date') NOT NULL DEFAULT 'text'");
    echo "Enabled range category attribute type\n";
  }
  $listingColumns = array_column($db->all('SHOW COLUMNS FROM listings'), 'Field');
  if (!in_array('boosted_at', $listingColumns, true)) {
    $db->q('ALTER TABLE listings ADD COLUMN boosted_at DATETIME NULL AFTER published_at');
    echo "Added listings.boosted_at\n";
  }
  if (!in_array('boost_count', $listingColumns, true)) {
    $db->q('ALTER TABLE listings ADD COLUMN boost_count INT UNSIGNED NOT NULL DEFAULT 0 AFTER boosted_at');
    echo "Added listings.boost_count\n";
  }
  $boostIndexes = array_column($db->all("SHOW INDEX FROM listings WHERE Key_name='idx_listings_boosted'"), 'Key_name');
  if (!$boostIndexes) {
    $db->q('CREATE INDEX idx_listings_boosted ON listings (category_id, status, boosted_at, published_at)');
    echo "Added listing boost index\n";
  }
  $sql = file_get_contents(BELUGA_ROOT . '/database/marketplace_features_migration.sql');
  if ($sql === false) {
    throw new RuntimeException('Cannot read marketplace migration');
  }
  foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) {
    $db->q($statement);
  }
  $omniColumns = array_column($db->all('SHOW COLUMNS FROM omnichannel_messages'), 'Field');
  if (!in_array('external_event_id', $omniColumns, true)) {
    $db->q('ALTER TABLE omnichannel_messages ADD COLUMN external_event_id VARCHAR(190) NULL AFTER external_reference');
    echo "Added omnichannel event deduplication\n";
  }
  $eventIndexes = array_column($db->all("SHOW INDEX FROM omnichannel_messages WHERE Key_name='uq_omni_event'"), 'Key_name');
  if (!$eventIndexes) $db->q('CREATE UNIQUE INDEX uq_omni_event ON omnichannel_messages (channel, external_event_id)');
  $db->q(
    "INSERT IGNORE INTO category_attributes
     (category_id, attr_key, attr_label, attr_type, is_required, is_filterable, is_comparable, sort_order)
     SELECT id, 'location', 'ทำเล / สถานีใกล้เคียง', 'text', 0, 1, 1, 5
     FROM categories WHERE code='estates'"
  );
  $db->q("INSERT IGNORE INTO permissions (code, description) VALUES
    ('categories.attributes','จัดการตัวกรองและสเปกหมวดหมู่'),
    ('verifications.review','ตรวจสอบเอกสารยืนยันตัวตน')");
  foreach (['founder', 'admin'] as $roleCode) {
    $db->q(
      "INSERT IGNORE INTO role_permissions (role_id, permission_id)
       SELECT r.id, p.id FROM roles r JOIN permissions p
       ON p.code IN ('categories.attributes','verifications.review')
       WHERE r.code=?",
      [$roleCode]
    );
  }
  echo "Marketplace migration completed successfully.\n";
} catch (Throwable $e) {
  fwrite(STDERR, "Migration failed: " . $e->getMessage() . "\n");
  exit(1);
}
