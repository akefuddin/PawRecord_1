<?php
require 'includes/db.php';
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']); $email = trim($_POST['email']); $pass = $_POST['password'];
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 6) {
        $error = 'Enter a name, a valid email and a password of at least 6 characters.';
    } else {
        $q = $pdo->prepare('SELECT id FROM users WHERE email = ?'); $q->execute([$email]);
        if ($q->fetch()) {
            $error = 'That email is already registered.';
        } else {
            $pdo->prepare('INSERT INTO users (name, email, password) VALUES (?, ?, ?)')
                ->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT)]);
            go('login.php?registered=1');
        }
    }
}
include 'includes/header.php';
?>
<div class="login-box">
<h2>Create an account</h2>
<p class="muted">Register to manage your pets and book appointments.</p>
<?php if ($error): ?><p class="msg error"><?= h($error) ?></p><?php endif; ?>
<form method="post">
  <label>Full name</label><input type="text" name="name" value="<?= h($_POST['name'] ?? '') ?>" required>
  <label>Email</label><input type="email" name="email" value="<?= h($_POST['email'] ?? '') ?>" required>
  <label>Password (min 6 characters)</label><input type="password" name="password" required>
  <button type="submit" class="wide">Register</button>
</form>
<p>Already registered? <a href="login.php">Patient login</a></p>
</div>
<?php include 'includes/footer.php'; ?>
