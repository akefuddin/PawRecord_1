<?php
require '../includes/db.php';
if (is_admin()) go('admin/schedule.php');
$admin_login = true; $error = '';
$has_admin = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $q = $pdo->prepare("SELECT * FROM users WHERE email = ? AND role = 'admin'"); $q->execute([trim($_POST['email'])]);
    $u = $q->fetch();
    if ($u && password_verify($_POST['password'], $u['password'])) {
        session_regenerate_id(true);
        $_SESSION['uid'] = $u['id']; $_SESSION['name'] = $u['name']; $_SESSION['role'] = 'admin';
        go('admin/schedule.php');
    }
    $error = 'Wrong email or password, or this is not an admin account.';
}
include '../includes/header.php';
?>
<div class="login-box">
<div class="tabs"><a href="../login.php">🐾 Patient</a><a class="on" href="login.php">🛡️ Admin</a></div>
<h2>Admin Login</h2>
<?php if ($error): ?><p class="msg error"><?= h($error) ?></p><?php endif; ?>
<form method="post">
  <label>Admin email</label><input type="email" name="email" required>
  <label>Password</label><input type="password" name="password" required>
  <button type="submit" class="wide">Login as Admin</button>
</form>
<?php if (!$has_admin): ?><p>First time? <a href="setup.php">Create the admin account</a></p><?php endif; ?>
</div>
<?php include '../includes/footer.php'; ?>
