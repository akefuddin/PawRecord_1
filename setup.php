<?php
require '../includes/db.php';
if ((int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn() > 0) go('admin/login.php');
$admin_login = true; $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']); $email = trim($_POST['email']); $pass = $_POST['password'];
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 8) {
        $error = 'Enter a name, a valid email and a password of at least 8 characters.';
    } else {
        try {
            $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'admin')")
                ->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT)]);
            go('admin/login.php');
        } catch (PDOException $e) { $error = 'That email is already registered as a patient. Use another email.'; }
    }
}
include '../includes/header.php';
?>
<div class="login-box">
<h2>Create Admin Account</h2>
<p class="muted">This page works only once, before any admin exists.</p>
<?php if ($error): ?><p class="msg error"><?= h($error) ?></p><?php endif; ?>
<form method="post">
  <label>Name</label><input type="text" name="name" required>
  <label>Email</label><input type="email" name="email" required>
  <label>Password (min 8 characters)</label><input type="password" name="password" required>
  <button type="submit" class="wide">Create Admin</button>
</form>
</div>
<?php include '../includes/footer.php'; ?>
