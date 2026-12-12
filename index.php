<?php require 'includes/db.php'; include 'includes/header.php'; ?>
<div class="hero">
  <h1>Pet care, booked in minutes</h1>
  <p>Vaccination records, checkup bookings and easy UPI payments – all in one place.<br>
     Open Mon–Sat, <?= date('g A', strtotime(OPEN_TIME)) ?> – <?= date('g A', strtotime(CLOSE_TIME)) ?>.</p>
  <?php if (empty($_SESSION['uid'])): ?>
    <a class="btn" href="login.php">Patient Login</a>
    <a class="btn alt" href="register.php">New? Register</a>
    <a class="btn alt" href="admin/login.php">Admin Login</a>
  <?php else: ?>
    <a class="btn" href="<?= is_admin() ? 'admin/schedule.php' : 'dashboard.php' ?>">Go to Dashboard</a>
  <?php endif; ?>
</div>
<div class="features">
  <div class="feature"><div class="ico">💉</div><h3>Vaccination records</h3><p>Every vaccine stored safely, with next-due dates and overdue alerts.</p></div>
  <div class="feature"><div class="ico">📅</div><h3>Easy booking</h3><p>Pick a service, see free time slots and get a printable appointment slip.</p></div>
  <div class="feature"><div class="ico">📲</div><h3>UPI payments</h3><p>Scan the QR code to pay. Cancel any time and get a refund as per policy.</p></div>
</div>
<?php include 'includes/footer.php'; ?>
