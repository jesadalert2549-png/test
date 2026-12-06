<?php
define('BELUGA_ROOT', 'c:/xampp/htdocs/test/beluga');
require_once BELUGA_ROOT . '/app/Core/bootstrap.php';
$db = Beluga\Core\Database::i();

echo "=== SUB-CATEGORIES GROUPED BY CATEGORY ===\n";
$subs = $db->all("SELECT s.*, c.code as cat_code, c.name_th as cat_name FROM subcategories s JOIN categories c ON s.category_id=c.id ORDER BY c.sort_order ASC, s.sort_order ASC");
$curCat = '';
foreach ($subs as $s) {
    if ($curCat !== $s['cat_code']) {
        $curCat = $s['cat_code'];
        echo "\n[{$s['cat_name']} ({$s['cat_code']})]\n";
    }
    echo "  -> {$s['name_th']} ({$s['code']}) [active={$s['is_active']}]\n";
}
