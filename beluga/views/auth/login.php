<?php
use Beluga\Core\Auth;
// Redirect to Home page with Auth popup triggered
if (Auth::check()) {
  header('Location: ' . BASE_URL . (Auth::isStaff() ? '/admin' : '/dashboard'));
  exit;
}

$query = !empty($_GET['invite']) ? '?invite=1' : (!empty($_GET['register']) ? '?register=1' : '?auth=1');
header('Location: ' . BASE_URL . '/' . $query);
exit;
