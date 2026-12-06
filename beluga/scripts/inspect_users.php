<?php
$pdo = new PDO('mysql:host=127.0.0.1;port=3306;dbname=beluga;charset=utf8mb4', 'root', '');
$stmt = $pdo->query("DESCRIBE users");
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    echo "{$row['Field']} - {$row['Type']}\n";
}
echo "\nLATEST 5 USERS:\n";
$stmt = $pdo->query("SELECT * FROM users ORDER BY id DESC LIMIT 5");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
