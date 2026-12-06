<?php
define('BELUGA_ROOT', 'c:/xampp/htdocs/test/beluga');
require_once BELUGA_ROOT . '/app/Core/bootstrap.php';

use Beluga\Core\MediaService;

echo "--- Testing MediaService Image Upload ---\n";

// Create a dummy image
$testImgPath = sys_get_temp_dir() . '/test_beluga_img.jpg';
$im = imagecreatetruecolor(200, 200);
$red = imagecolorallocate($im, 255, 0, 0);
imagefill($im, 0, 0, $red);
imagejpeg($im, $testImgPath, 90);
imagedestroy($im);

$file = [
    'name' => 'test.jpg',
    'type' => 'image/jpeg',
    'tmp_name' => $testImgPath,
    'error' => UPLOAD_ERR_OK,
    'size' => filesize($testImgPath),
];

try {
    $res = MediaService::processImageUpload($file);
    echo "[SUCCESS] Image processed: " . json_encode($res, JSON_UNESCAPED_SLASHES) . "\n";
    echo "Dest full path exists? " . (file_exists(BELUGA_ROOT . '/public/' . $res['url']) ? 'YES' : 'NO') . "\n";
    echo "Thumb full path exists? " . (file_exists(BELUGA_ROOT . '/public/' . $res['thumb_url']) ? 'YES' : 'NO') . "\n";
} catch (\Throwable $e) {
    echo "[FAIL] Image upload exception: " . $e->getMessage() . "\n" . $e->getTraceAsString() . "\n";
}

// Test Video Upload
echo "\n--- Testing MediaService Video Upload ---\n";
$testVidPath = sys_get_temp_dir() . '/test_beluga_vid.mp4';
// Minimal dummy mp4 or copy an existing or write dummy bytes
// Let's see if finfo requires real MP4 headers
file_put_contents($testVidPath, "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00isommp42");

$vidFile = [
    'name' => 'test.mp4',
    'type' => 'video/mp4',
    'tmp_name' => $testVidPath,
    'error' => UPLOAD_ERR_OK,
    'size' => filesize($testVidPath),
];

try {
    $resVid = MediaService::processVideoUpload($vidFile);
    echo "[SUCCESS] Video processed: " . json_encode($resVid, JSON_UNESCAPED_SLASHES) . "\n";
} catch (\Throwable $e) {
    echo "[FAIL] Video upload exception: " . $e->getMessage() . "\n";
}

// Test Video Parse URL
echo "\n--- Testing MediaService Parse Video URL ---\n";
try {
    $yt = MediaService::parseVideoUrl('https://www.youtube.com/watch?v=dQw4w9WgXcQ');
    echo "[SUCCESS] YouTube parse: " . json_encode($yt, JSON_UNESCAPED_SLASHES) . "\n";
} catch (\Throwable $e) {
    echo "[FAIL] YouTube parse: " . $e->getMessage() . "\n";
}
