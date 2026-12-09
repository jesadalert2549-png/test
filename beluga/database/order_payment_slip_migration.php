<?php
declare(strict_types=1);
define('BELUGA_ROOT', dirname(__DIR__));
require_once BELUGA_ROOT . '/app/Core/bootstrap.php';
$db = Beluga\Core\Database::i();

$existing = $db->all("SHOW COLUMNS FROM orders");
$cols = array_column($existing, 'Field');

if (!in_array('payment_method', $cols, true)) {
  $db->q("ALTER TABLE orders ADD COLUMN payment_method VARCHAR(50) NOT NULL DEFAULT 'qr_promptpay' AFTER payment_status");
  echo "Added payment_method column\n";
}
if (!in_array('slip_path', $cols, true)) {
  $db->q("ALTER TABLE orders ADD COLUMN slip_path VARCHAR(255) NULL DEFAULT NULL AFTER payment_method");
  echo "Added slip_path column\n";
}
if (!in_array('paid_at', $cols, true)) {
  $db->q("ALTER TABLE orders ADD COLUMN paid_at DATETIME NULL DEFAULT NULL AFTER slip_path");
  echo "Added paid_at column\n";
}
if (!in_array('order_notes', $cols, true)) {
  $db->q("ALTER TABLE orders ADD COLUMN order_notes TEXT NULL DEFAULT NULL AFTER shipping_address");
  echo "Added order_notes column\n";
}
echo "Migration finished successfully.\n";
