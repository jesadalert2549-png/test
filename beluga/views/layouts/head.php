<?php
/** Shared <head>. Expects $title, optional $bodyClass. */
use Beluga\Core\Security;
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($locale ?? 'th') ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light">
<meta name="csrf-token" content="<?= Security::csrfToken() ?>">
<title><?= Security::e($title ?? 'Beluga.com') ?></title>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/tokens.css">
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/beluga.css">
<script>window.BELUGA_BASE = '<?= BASE_URL ?>';</script>
<script defer src="<?= BASE_URL ?>/assets/js/beluga.js"></script>
</head>
<body>
