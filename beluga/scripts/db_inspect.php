<?php
try {
    $pdo = new PDO('mysql:host=127.0.0.1;port=3306;dbname=beluga;charset=utf8mb4', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    echo "=== DESCRIBE packages ===\n";
    $stmt = $pdo->query("DESCRIBE packages");
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        echo "{$row['Field']} - {$row['Type']}\n";
    }

    echo "\n=== DESCRIBE user_packages ===\n";
    $stmt = $pdo->query("DESCRIBE user_packages");
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        echo "{$row['Field']} - {$row['Type']}\n";
    }

    echo "\n=== PACKAGES DATA ===\n";
    $stmt = $pdo->query("SELECT * FROM packages");
    print_r($stmt->fetchAll(PDO::FETCH_ASSOC));

    echo "\n=== USER_PACKAGES DATA ===\n";
    $stmt = $pdo->query("SELECT * FROM user_packages");
    print_r($stmt->fetchAll(PDO::FETCH_ASSOC));

    echo "\n=== USERS DATA ===\n";
    $stmt = $pdo->query("SELECT id, email, role, status FROM users");
    print_r($stmt->fetchAll(PDO::FETCH_ASSOC));

} catch (\Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
