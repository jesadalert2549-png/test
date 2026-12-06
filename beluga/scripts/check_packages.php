<?php
define('BELUGA_ROOT', 'c:/xampp/htdocs/test/beluga');
require_once BELUGA_ROOT . '/app/Core/bootstrap.php';
$db = Beluga\Core\Database::i();

echo "=== USERS ===\n";
print_r($db->all('SELECT id, email, role, status FROM users'));

echo "=== PACKAGES ===\n";
print_r($db->all('SELECT * FROM packages'));

echo "=== USER PACKAGES ===\n";
print_r($db->all('SELECT * FROM user_packages'));
