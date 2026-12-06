<?php
define('BELUGA_ROOT', 'c:/xampp/htdocs/test/beluga');
require_once BELUGA_ROOT . '/app/Core/bootstrap.php';
$db = Beluga\Core\Database::i();

echo "=== TABLES ===\n";
$tables = $db->all("SHOW TABLES");
foreach ($tables as $t) {
    echo array_values($t)[0] . "\n";
}

echo "\n=== USERS COLUMNS ===\n";
print_r($db->all("DESCRIBE users"));

echo "\n=== PACKAGES COLUMNS ===\n";
print_r($db->all("DESCRIBE packages"));

echo "\n=== USER_PACKAGES COLUMNS ===\n";
print_r($db->all("DESCRIBE user_packages"));

echo "\n=== LISTINGS COLUMNS ===\n";
print_r($db->all("DESCRIBE listings"));

echo "\n=== LISTING_IMAGES COLUMNS ===\n";
print_r($db->all("DESCRIBE listing_images"));
