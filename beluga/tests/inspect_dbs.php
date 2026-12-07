<?php
$pdo = new PDO('mysql:host=127.0.0.1;charset=utf8mb4', 'root', '');
$dbs = $pdo->query('SHOW DATABASES')->fetchAll(PDO::FETCH_COLUMN);
echo "Databases:\n";
foreach ($dbs as $db) {
    if (in_array($db, ['information_schema', 'mysql', 'performance_schema', 'sys', 'phpmyadmin', 'mysql_bak'])) continue;
    echo "  - $db\n";
    $tables = $pdo->query("SHOW TABLES FROM `$db`")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($tables as $t) {
        try {
            $count = $pdo->query("SELECT COUNT(*) FROM `$db`.`$t`")->fetchColumn();
            echo "      $t ($count rows)\n";
        } catch (Exception $e) {
            echo "      $t (error: " . $e->getMessage() . ")\n";
        }
    }
}
