<?php
declare(strict_types=1);
define('BELUGA_ROOT', dirname(__DIR__));
require_once BELUGA_ROOT . '/app/Core/bootstrap.php';
$db = Beluga\Core\Database::i();

$defaultSettings = [
  ['group_name' => 'site', 'key_name' => 'traffic_counter_enabled', 'value_text' => '1'],
  ['group_name' => 'site', 'key_name' => 'traffic_counter_mode', 'value_text' => 'simulated'],
  ['group_name' => 'site', 'key_name' => 'traffic_base_count', 'value_text' => '1450'],
  ['group_name' => 'site', 'key_name' => 'traffic_fluctuation_range', 'value_text' => '18'],
  ['group_name' => 'site', 'key_name' => 'traffic_multiplier', 'value_text' => '3.5'],
  ['group_name' => 'site', 'key_name' => 'traffic_category_ratios', 'value_text' => json_encode([
    'motors' => 0.32,
    'estates' => 0.28,
    'tech' => 0.22,
    'everything' => 0.12,
    'fashion' => 0.06
  ])],
];

foreach ($defaultSettings as $s) {
  $existing = $db->val(
    "SELECT id FROM settings WHERE group_name = ? AND key_name = ?",
    [$s['group_name'], $s['key_name']]
  );
  if (!$existing) {
    $db->insert(
      "INSERT INTO settings (group_name, key_name, value_text, is_secret, updated_at) VALUES (?, ?, ?, 0, NOW())",
      [$s['group_name'], $s['key_name'], $s['value_text']]
    );
    echo "Inserted setting: {$s['key_name']}\n";
  } else {
    echo "Setting {$s['key_name']} already exists.\n";
  }
}
echo "Traffic settings setup completed successfully.\n";
