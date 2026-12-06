<?php
declare(strict_types=1);
namespace Beluga\Core;

/**
 * MediaService
 * Secure media handling: image validation, WebP conversion, thumbnail generation,
 * video upload processing, and external video URL sanitization.
 */
class MediaService {

  public const ALLOWED_IMAGE_MIMES = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
    'image/gif'  => 'gif',
  ];

  public const ALLOWED_VIDEO_MIMES = [
    'video/mp4'  => 'mp4',
    'video/webm' => 'webm',
    'video/quicktime' => 'mov',
  ];

  /**
   * Process an uploaded image from $_FILES entry
   * Validates MIME with finfo, verifies with getimagesize, resizes max 1920x1080 and creates WebP + Thumb
   */
  public static function processImageUpload(array $file): array {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
      throw new \RuntimeException('การอัปโหลดไฟล์ล้มเหลว (Error code: ' . ($file['error'] ?? -1) . ')');
    }

    $tmpPath = $file['tmp_name'];
    $fileSize = (int)$file['size'];

    if ($fileSize <= 0 || $fileSize > UPLOAD_MAX_IMAGE_BYTES) {
      $maxMb = round(UPLOAD_MAX_IMAGE_BYTES / (1024 * 1024));
      throw new \RuntimeException("ขนาดไฟล์รูปภาพเกินกำหนด (สูงสุด {$maxMb}MB)");
    }

    // Strict MIME detection via finfo
    $finfo = new \finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmpPath);

    if (!array_key_exists($mime, self::ALLOWED_IMAGE_MIMES)) {
      throw new \RuntimeException('รูปแบบไฟล์รูปภาพไม่ถูกต้อง รองรับเฉพาะ JPG, PNG, WEBP, GIF');
    }

    // Verify it is genuinely an image
    $imgInfo = @getimagesize($tmpPath);
    if ($imgInfo === false) {
      throw new \RuntimeException('ไฟล์รูปภาพเสียหายหรือไม่ถูกต้อง');
    }

    [$origWidth, $origHeight] = $imgInfo;

    // Build directory by year/month
    $subDir = 'images/' . date('Y/m');
    $uploadBase = UPLOAD_DIR . '/' . $subDir;
    if (!is_dir($uploadBase)) {
      @mkdir($uploadBase, 0775, true);
    }

    $hash = bin2hex(random_bytes(16));
    $destRelPath = 'uploads/' . $subDir . '/' . $hash . '.webp';
    $destFullPath = UPLOAD_DIR . '/' . $subDir . '/' . $hash . '.webp';

    $thumbRelPath = 'uploads/' . $subDir . '/' . $hash . '_thumb.webp';
    $thumbFullPath = UPLOAD_DIR . '/' . $subDir . '/' . $hash . '_thumb.webp';

    // Convert / resize image
    self::convertAndResizeImage($tmpPath, $mime, $destFullPath, 1920, 1080);
    self::convertAndResizeImage($tmpPath, $mime, $thumbFullPath, 480, 360, false);

    return [
      'url' => $destRelPath,
      'thumb_url' => $thumbRelPath,
      'width' => $origWidth,
      'height' => $origHeight,
      'mime' => 'image/webp',
      'size' => is_file($destFullPath) ? filesize($destFullPath) : $fileSize,
    ];
  }

  /**
   * Process an image (alias for processImageUpload / testing with subfolder)
   */
  public static function processAndSaveImage(array $file, string $subfolder = ''): array {
    return self::processImageUpload($file);
  }

  /**
   * Process an uploaded video file from $_FILES entry
   */
  public static function processVideoUpload(array $file): array {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
      throw new \RuntimeException('การอัปโหลดไฟล์วิดีโอล้มเหลว (Error code: ' . ($file['error'] ?? -1) . ')');
    }

    $tmpPath = $file['tmp_name'];
    $fileSize = (int)$file['size'];

    if ($fileSize <= 0 || $fileSize > UPLOAD_MAX_VIDEO_BYTES) {
      $maxMb = round(UPLOAD_MAX_VIDEO_BYTES / (1024 * 1024));
      throw new \RuntimeException("ขนาดไฟล์วิดีโอเกินกำหนด (สูงสุด {$maxMb}MB)");
    }

    $finfo = new \finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmpPath);

    if (!array_key_exists($mime, self::ALLOWED_VIDEO_MIMES)) {
      throw new \RuntimeException('รูปแบบไฟล์วิดีโอไม่ถูกต้อง รองรับเฉพาะ MP4, WebM, MOV');
    }

    $ext = self::ALLOWED_VIDEO_MIMES[$mime];
    $subDir = 'videos/' . date('Y/m');
    $uploadBase = UPLOAD_DIR . '/' . $subDir;
    if (!is_dir($uploadBase)) {
      @mkdir($uploadBase, 0775, true);
    }

    $hash = bin2hex(random_bytes(16));
    $destRelPath = 'uploads/' . $subDir . '/' . $hash . '.' . $ext;
    $destFullPath = UPLOAD_DIR . '/' . $subDir . '/' . $hash . '.' . $ext;

    if (!@move_uploaded_file($tmpPath, $destFullPath)) {
      // Fallback in test/CLI environments
      if (!@rename($tmpPath, $destFullPath) && !@copy($tmpPath, $destFullPath)) {
        throw new \RuntimeException('ไม่สามารถบันทึกไฟล์วิดีโอลงในเซิร์ฟเวอร์ได้');
      }
    }

    return [
      'type' => 'upload',
      'url' => $destRelPath,
      'size' => $fileSize,
      'mime' => $mime,
    ];
  }

  /**
   * Parse and validate external video URL (YouTube, Vimeo, TikTok, direct mp4/webm)
   */
  public static function parseVideoUrl(string $url): array {
    $url = trim($url);
    if ($url === '') {
      return ['type' => 'none', 'url' => '', 'embed_url' => ''];
    }

    if (!filter_var($url, FILTER_VALIDATE_URL)) {
      throw new \InvalidArgumentException('รูปแบบ URL วิดีโอไม่ถูกต้อง');
    }

    // YouTube regex patterns
    // https://www.youtube.com/watch?v=VIDEO_ID
    // https://youtu.be/VIDEO_ID
    // https://www.youtube.com/shorts/VIDEO_ID
    if (preg_match('/(?:youtube\.com\/(?:watch\?v=|shorts\/|embed\/)|youtu\.be\/)([a-zA-Z0-9_\-]{11})/', $url, $m)) {
      $id = $m[1];
      return [
        'type' => 'youtube',
        'url' => $url,
        'embed_url' => 'https://www.youtube-nocookie.com/embed/' . $id,
        'video_id' => $id,
      ];
    }

    // Vimeo regex pattern
    // https://vimeo.com/123456789
    if (preg_match('/vimeo\.com\/(?:channels\/(?:\w+\/)?|groups\/[^\/]*\/videos\/|album\/(?:\d+\/)?video\/|video\/|)(\d+)/', $url, $m)) {
      $id = $m[1];
      return [
        'type' => 'vimeo',
        'url' => $url,
        'embed_url' => 'https://player.vimeo.com/video/' . $id,
        'video_id' => $id,
      ];
    }

    // Direct MP4 or WebM URL
    if (preg_match('/\.(mp4|webm|mov)(\?.*)?$/i', $url)) {
      return [
        'type' => 'direct',
        'url' => $url,
        'embed_url' => $url,
      ];
    }

    // TikTok URL
    if (preg_match('/tiktok\.com\/@([^\/]+)\/video\/(\d+)/', $url, $m)) {
      return [
        'type' => 'tiktok',
        'url' => $url,
        'embed_url' => 'https://www.tiktok.com/embed/v2/' . $m[2],
        'video_id' => $m[2],
      ];
    }

    // General fallback: if valid https URL, return as direct/generic
    return [
      'type' => 'external',
      'url' => $url,
      'embed_url' => $url,
    ];
  }

  /**
   * Helper to resize & convert to WebP using GD library
   */
  private static function convertAndResizeImage(
    string $sourcePath,
    string $mime,
    string $destPath,
    int $maxWidth,
    int $maxHeight,
    bool $allowEnlarge = false
  ): bool {
    if (!extension_loaded('gd')) {
      // If GD is missing, fallback to copying
      return @copy($sourcePath, $destPath);
    }

    $srcImg = null;
    switch ($mime) {
      case 'image/jpeg':
        $srcImg = @imagecreatefromjpeg($sourcePath);
        break;
      case 'image/png':
        $srcImg = @imagecreatefrompng($sourcePath);
        break;
      case 'image/webp':
        if (function_exists('imagecreatefromwebp')) {
          $srcImg = @imagecreatefromwebp($sourcePath);
        }
        break;
      case 'image/gif':
        $srcImg = @imagecreatefromgif($sourcePath);
        break;
    }

    if (!$srcImg) {
      return @copy($sourcePath, $destPath);
    }

    $w = imagesx($srcImg);
    $h = imagesy($srcImg);

    // Calculate bounding box keeping aspect ratio
    $ratio = min($maxWidth / $w, $maxHeight / $h);
    if (!$allowEnlarge && $ratio > 1.0) {
      $ratio = 1.0;
    }

    $newW = (int)round($w * $ratio);
    $newH = (int)round($h * $ratio);

    $dstImg = imagecreatetruecolor($newW, $newH);

    // Preserve alpha transparency for PNG / WebP
    imagealphablending($dstImg, false);
    imagesavealpha($dstImg, true);
    $transparent = imagecolorallocatealpha($dstImg, 255, 255, 255, 127);
    imagefilledrectangle($dstImg, 0, 0, $newW, $newH, $transparent);

    imagecopyresampled($dstImg, $srcImg, 0, 0, 0, 0, $newW, $newH, $w, $h);

    $success = false;
    if (function_exists('imagewebp')) {
      $success = @imagewebp($dstImg, $destPath, 85);
    } else {
      $success = @imagejpeg($dstImg, $destPath, 85);
    }

    imagedestroy($srcImg);
    imagedestroy($dstImg);

    return $success;
  }
}
