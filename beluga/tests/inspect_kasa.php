<?php
$pdo = new PDO('mysql:host=localhost;dbname=property_test;charset=utf8mb4', 'root', '');
$tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
echo "Tables in property_test:\n";
foreach ($tables as $t) {
    $count = $pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn();
    echo "  - $t ($count rows)\n";
}
