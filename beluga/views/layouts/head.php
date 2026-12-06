<?php
/** Shared <head>. Expects $title, optional $bodyClass. */
use Beluga\Core\{Security, Database};

// Dynamic theme settings from DB
$dbSettings = Database::i()->all("SELECT key_name, value_text FROM settings WHERE group_name='site'");
$siteTheme = array_column($dbSettings, 'value_text', 'key_name');
$primaryColor = !empty($siteTheme['primary_color']) ? $siteTheme['primary_color'] : '#0071e3';
$sellerColor = !empty($siteTheme['seller_color']) ? $siteTheme['seller_color'] : '#ff6b00';
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($locale ?? 'th') ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light">
<meta name="csrf-token" content="<?= Security::csrfToken() ?>">
<title><?= Security::e($title ?? 'Beluga.com') ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@500;600&family=Inter:wght@400;500;600;700;800&family=Noto+Sans+Thai:wght@400;500;600;700;800&display=swap">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/tokens.css?v=<?= filemtime(BELUGA_ROOT . '/public/assets/css/tokens.css') ?>">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/beluga.css?v=<?= filemtime(BELUGA_ROOT . '/public/assets/css/beluga.css') ?>">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/apple.css?v=<?= filemtime(BELUGA_ROOT . '/public/assets/css/apple.css') ?>">
<script defer src="https://cdn.tailwindcss.com"></script>
<script>
  tailwind.config = {
    corePlugins: { preflight: false },
    theme: {
      extend: {
        colors: {
          apple: {
            blue: '#0071e3',
            'blue-hover': '#0077ed',
            canvas: '#fbfbfd',
            subtle: '#f5f5f7',
            slate: '#1d1d1f',
            muted: '#86868b',
          }
        }
      }
    }
  };
</script>
<style>
:root {
  --c-primary: <?= htmlspecialchars($primaryColor, ENT_QUOTES, 'UTF-8') ?>;
  --c-seller: <?= htmlspecialchars($sellerColor, ENT_QUOTES, 'UTF-8') ?>;
}
</style>
<script>
window.BELUGA_BASE = '<?= BASE_URL ?>';
window.BELUGA_AUTH = <?= \Beluga\Core\Auth::check() ? 'true' : 'false' ?>;
window.BELUGA_USER = <?= \Beluga\Core\Auth::check() ? json_encode(['id' => \Beluga\Core\Auth::id(), 'role' => \Beluga\Core\Auth::role()]) : 'null' ?>;
</script>
<?php if (($bodyClass ?? '') === 'dashboard-embed'): ?>
<script defer src="<?= BASE_URL ?>/assets/js/dashboard-embed.js"></script>
<?php endif; ?>
</head>
<body<?= !empty($bodyClass) ? ' class="' . Security::e($bodyClass) . '"' : '' ?>>
