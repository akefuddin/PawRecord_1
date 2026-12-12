<?php
require 'includes/db.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $q = $pdo->prepare('SELECT * FROM users WHERE email = ?'); $q->execute([trim($_POST['email'])]);
    $u = $q->fetch();
    if ($u && password_verify($_POST['password'], $u['password'])) {
        if ($u['role'] !== 'owner') {
            $error = 'This is the patient login. Admins, please use the Admin tab above.';
        } else {
            session_regenerate_id(true);
            $_SESSION['uid'] = $u['id']; $_SESSION['name'] = $u['name']; $_SESSION['role'] = $u['role'];
            go('dashboard.php');
        }
    } else {
        $error = 'Wrong email or password.';
    }
}
include 'includes/header.php';
?>
<div class="login-box">
<div class="tabs"><a class="on" href="login.php">🐾 Patient</a><a href="admin/login.php">🛡️ Admin</a></div>
<h2>Patient Login</h2>
<?php if (isset($_GET['registered'])): ?><p class="msg ok">Account created. Please log in.</p><?php endif; ?>
<?php if ($error): ?><p class="msg error"><?= h($error) ?></p><?php endif; ?>
<form method="post">
  <label>Email</label><input type="email" name="email" required>
  <label>Password</label><input type="password" name="password" required>
  <button type="submit" class="wide">Login</button>
</form>
<p>New here? <a href="register.php">Create an account</a></p>
</div>
<?php include 'includes/footer.php'; ?>
