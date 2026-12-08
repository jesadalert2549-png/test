<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/Core/Database.php';
$db = Beluga\Core\Database::i();
print_r($db->all("SELECT id, ticket_no, category, status, subject FROM issue_reports"));
