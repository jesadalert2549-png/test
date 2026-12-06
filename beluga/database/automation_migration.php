<?php
declare(strict_types=1);

define('BELUGA_ROOT', __DIR__ . '/..');
require_once BELUGA_ROOT . '/config/config.php';
require_once BELUGA_ROOT . '/app/Core/bootstrap.php';

use Beluga\Core\Database;

$db = Database::i();

// Ensure listing_auto_approve setting exists
$existing = $db->one("SELECT id FROM settings WHERE group_name='system' AND key_name='listing_auto_approve'");
if (!$existing) {
    $db->q("INSERT INTO settings (group_name, key_name, value_text) VALUES ('system', 'listing_auto_approve', '1')");
    echo "Added setting: listing_auto_approve = 1\n";
} else {
    echo "Setting listing_auto_approve already exists.\n";
}

// Ensure payment_auto_approve setting exists
$existingPayment = $db->one("SELECT id FROM settings WHERE group_name='system' AND key_name='payment_auto_approve'");
if (!$existingPayment) {
    $db->q("INSERT INTO settings (group_name, key_name, value_text) VALUES ('system', 'payment_auto_approve', '1')");
    echo "Added setting: payment_auto_approve = 1\n";
} else {
    echo "Setting payment_auto_approve already exists.\n";
}

echo "Automation migration done.\n";
