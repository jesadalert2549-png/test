<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

register_shutdown_function(function() {
    $err = error_get_last();
    if ($err) {
        echo "\nFATAL SHUTDOWN ERROR:\n";
        print_r($err);
    }
});

$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = '/test/beluga/public/';
$_SERVER['SCRIPT_NAME'] = '/test/beluga/public/index.php';
$_SERVER['HTTP_HOST'] = '127.0.0.1';
$_SERVER['DOCUMENT_ROOT'] = 'C:/xampp/htdocs';

try {
    require_once __DIR__ . '/public/index.php';
} catch (\Throwable $e) {
    echo "\nCAUGHT THROWABLE:\n" . $e->getMessage() . "\n" . $e->getTraceAsString();
}
