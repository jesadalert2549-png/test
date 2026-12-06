<?php
$pdo = new PDO('mysql:host=127.0.0.1;port=3306;dbname=beluga;charset=utf8mb4', 'root', '');
$stmt = $pdo->query("SELECT u.id, u.email, u.first_name, u.role_id, up.package_id, up.status, up.expires_at 
                     FROM users u 
                     LEFT JOIN user_packages up ON u.id = up.user_id 
                     WHERE up.id IS NULL OR up.status != 'active' OR up.expires_at < NOW()");
$usersWithoutActivePkg = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo "Users WITHOUT active package: " . count($usersWithoutActivePkg) . "\n";
print_r(array_slice($usersWithoutActivePkg, 0, 15));
