<?php
use Beluga\Core\{Auth, Audit};
if (Auth::check()) Audit::log('auth.logout', 'user', Auth::id(), []);
Auth::logout();
header('Location: ' . BASE_URL . '/login');
