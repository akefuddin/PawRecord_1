<?php
function navlink($path, $label) {
    $on = ($_SERVER['SCRIPT_NAME'] ?? '') === BASE . $path;
    return '<a href="' . BASE . $path . '"' . ($on ? ' class="on"' : '') . '>' . $label . '</a>';
}
$is_admin_ui = is_admin() || !empty($admin_login);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>PawRecord – Pet Care</title>
<link rel="stylesheet" href="<?= BASE ?>css/style.css">
</head>
<body class="<?= $is_admin_ui ? 'admin' : '' ?>">
<nav>
  <a class="brand" href="<?= BASE ?>index.php">🐾 PawRecord<?= $is_admin_ui ? ' <span class="tag">ADMIN</span>' : '' ?></a>
  <input type="checkbox" id="nt"><label for="nt" class="burger">☰</label>
  <div class="links">
  <?php if (is_admin()): ?>
    <?= navlink('admin/schedule.php', 'Dashboard') . navlink('admin/bookings.php', 'Bookings') . navlink('admin/services.php', 'Services') . navlink('admin/index.php', 'Users') . navlink('dashboard.php', 'Pets') . navlink('logout.php', 'Logout') ?>
  <?php elseif (!empty($_SESSION['uid'])): ?>
    <?= navlink('dashboard.php', 'My Pets') . navlink('book/list.php', 'Appointments') . navlink('logout.php', 'Logout (' . h($_SESSION['name']) . ')') ?>
  <?php else: ?>
    <?= navlink('login.php', 'Patient Login') . navlink('register.php', 'Register') . navlink('admin/login.php', 'Admin Login') ?>
  <?php endif; ?>
  </div>
</nav>
<main>
