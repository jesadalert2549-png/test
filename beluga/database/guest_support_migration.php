<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/Core/Database.php';

$db = Beluga\Core\Database::i();
$pdo = $db->pdo();

echo "Updating issue_reports table for Guest & Page Context support...\n";

// Drop foreign key fk_issue_user temporarily to make user_id nullable with ON DELETE SET NULL
try {
  $pdo->exec("ALTER TABLE issue_reports DROP FOREIGN KEY fk_issue_user;");
  echo "✓ Foreign key dropped.\n";
} catch (Throwable $e) {
  echo "FK drop note: " . $e->getMessage() . "\n";
}

try {
  $pdo->exec("ALTER TABLE issue_reports MODIFY user_id BIGINT UNSIGNED DEFAULT NULL;");
  $pdo->exec("ALTER TABLE issue_reports ADD CONSTRAINT fk_issue_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL;");
  echo "✓ user_id modified to nullable with ON DELETE SET NULL.\n";
} catch (Throwable $e) {
  echo "user_id alter note: " . $e->getMessage() . "\n";
}

// Add guest columns if not exist
$columns = [
  'guest_name' => "VARCHAR(100) DEFAULT NULL",
  'guest_email' => "VARCHAR(190) DEFAULT NULL",
  'guest_phone' => "VARCHAR(50) DEFAULT NULL",
  'page_url' => "VARCHAR(255) DEFAULT NULL",
];

$existingCols = array_column($db->all("DESCRIBE issue_reports"), 'Field');

foreach ($columns as $col => $def) {
  if (!in_array($col, $existingCols, true)) {
    $pdo->exec("ALTER TABLE issue_reports ADD COLUMN `{$col}` {$def};");
    echo "  + Added column {$col}\n";
  } else {
    echo "  = Column {$col} already exists\n";
  }
}

echo "Guest support migration finished successfully!\n";
