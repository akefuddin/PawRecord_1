<?php
require '../includes/db.php'; require_admin(); expire_pending();
$date = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['date'] ?? '') ? $_GET['date'] : date('Y-m-d');
$q = $pdo->prepare('SELECT a.*, s.name AS service, p.name AS pet, u.name AS owner FROM appointments a
    JOIN services s ON s.id = a.service_id JOIN pets p ON p.id = a.pet_id JOIN users u ON u.id = p.owner_id
    WHERE a.appt_date = ? ORDER BY a.start_time');
$q->execute([$date]);
$rows = $q->fetchAll();
$st = $pdo->query("SELECT COUNT(*) AS total,
    COALESCE(SUM(CASE WHEN appt_date = CURDATE() THEN 1 ELSE 0 END), 0) AS today,
    COALESCE(AVG(TIMESTAMPDIFF(MINUTE, start_time, end_time)), 0) AS avg_min
    FROM appointments WHERE status <> 'cancelled'")->fetch();
$pay = $pdo->query("SELECT COALESCE(SUM(CASE WHEN type = 'payment' AND status = 'done' THEN amount END), 0) AS paid,
    COALESCE(SUM(CASE WHEN type = 'refund' THEN amount END), 0) AS refunded,
    COALESCE(SUM(CASE WHEN type = 'refund' AND status = 'pending' THEN amount END), 0) AS refund_due FROM payments")->fetch();
$verify = (int)$pdo->query("SELECT COUNT(*) FROM appointments WHERE payment_status = 'verifying'")->fetchColumn();
include '../includes/header.php';
?>
<h2>Admin Dashboard</h2>
<div class="stats">
  <a class="stat warn" href="bookings.php?pay=verifying"><b><?= $verify ?></b>Payments to verify</a>
  <a class="stat warn" href="bookings.php?refund=1"><b><?= money($pay['refund_due']) ?></b>Refunds to send</a>
  <div class="stat"><b><?= $st['today'] ?></b>Bookings today</div>
  <div class="stat"><b><?= $st['total'] ?></b>Active bookings</div>
  <div class="stat"><b><?= round($st['avg_min']) ?> min</b>Average hospital time</div>
  <div class="stat"><b><?= money($pay['paid'] - $pay['refunded']) ?></b>Net revenue</div>
</div>
<h3>📅 Schedule for <?= date('l, d M Y', strtotime($date)) ?></h3>
<form method="get" class="inline">
  <input type="date" name="date" value="<?= h($date) ?>"> <button type="submit">View Day</button>
  <a class="btn alt" href="bookings.php">Manage all bookings</a>
  <a class="btn alt" href="services.php">Services &amp; times</a>
</form>
<table>
  <tr><th>Time</th><th>Pet (Owner)</th><th>Service</th><th>Status</th><th>Payment</th></tr>
  <?php foreach ($rows as $a): ?>
  <tr>
    <td><b><?= date('g:i A', strtotime($a['start_time'])) ?></b> – <?= date('g:i A', strtotime($a['end_time'])) ?></td>
    <td><?= h($a['pet']) ?> <span class="muted">(<?= h($a['owner']) ?>)</span><?= $a['notes'] ? '<br><small>' . h($a['notes']) . '</small>' : '' ?></td>
    <td><?= h($a['service']) ?></td>
    <td><?= badge($a['status']) ?></td><td><?= badge($a['payment_status']) ?></td>
  </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="5" class="muted">No bookings on this day.</td></tr><?php endif; ?>
</table>
<?php include '../includes/footer.php'; ?>
