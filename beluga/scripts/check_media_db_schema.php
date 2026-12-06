<?php
define('BELUGA_ROOT', 'c:/xampp/htdocs/test/beluga');
require_once BELUGA_ROOT . '/app/Core/bootstrap.php';
$db = Beluga\Core\Database::i();

echo "=== CHECK LISTING IMAGES AND VIDEO COLUMNS IN DB ===\n";
echo "listing_images columns:\n";
print_r($db->all("DESCRIBE listing_images"));

echo "listings table media-related columns:\n";
$cols = $db->all("DESCRIBE listings");
foreach ($cols as $c) {
    if (strpos($c['Field'], 'video') !== false || strpos($c['Field'], 'image') !== false) {
        echo " - {$c['Field']} ({$c['Type']})\n";
    }
}
