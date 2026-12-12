<?php
require '../includes/db.php'; require_admin();
$a = get_appt($_GET['id'] ?? $_POST['id'] ?? 0);
$services = $pdo->query('SELECT * FROM services ORDER BY id')->fetchAll();
$sid = (int)($_GET['service'] ?? $_POST['service'] ?? $a['service_id']);
$svc = null;
foreach ($services as $s) if ($s['id'] == $sid) $svc = $s;
if (!$svc) go('admin/bookings.php');
$date = $_GET['date'] ?? $_POST['date'] ?? $a['appt_date'];
$valid = (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', $date);
$slots = $valid ? free_slots($date, $svc['avg_minutes'], $a['id'], false) : [];
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $start = $_POST['slot'] ?? '';
    $fee = (float)$_POST['fee'];
    if (!in_array($start, $slots, true)) $error = 'Choose a free time slot.';
    elseif ($fee < 0 || !in_array($_POST['status'], ['pending', 'confirmed', 'completed', 'cancelled'])
        || !in_array($_POST['payment_status'], ['unpaid', 'verifying', 'paid', 'refunded'])) $error = 'Invalid fee, status or payment status.';
    else {
        $end = date('H:i:s', strtotime("$date $start") + $svc['avg_minutes'] * 60);
        $pdo->prepare('UPDATE appointments SET service_id = ?, appt_date = ?, start_time = ?, end_time = ?, fee = ?, status = ?, payment_status = ?, notes = ? WHERE id = ?')
            ->execute([$svc['id'], $date, $start, $end, $fee, $_POST['status'], $_POST['payment_status'], substr(trim($_POST['notes']), 0, 255), $a['id']]);
        go('admin/bookings.php');
    }
}
$fee_default = $svc['id'] == $a['service_id'] ? $a['fee'] : $svc['fee'];
include '../includes/header.php';
?>
<h2>Edit Booking <?= ref_no($a['id']) ?></h2>
<p class="muted"><?= h($a['pet']) ?> · owner <?= h($a['owner']) ?></p>
<?php if ($error): ?><p class="msg error"><?= h($error) ?></p><?php endif; ?>
<form method="get">
  <input type="hidden" name="id" value="<?= $a['id'] ?>">
  <label>Service</label>
  <select name="service"><?php foreach ($services as $s): ?>
    <option value="<?= $s['id'] ?>" <?= $s['id'] == $svc['id'] ? 'selected' : '' ?>><?= h($s['name']) ?> (<?= $s['avg_minutes'] ?> min)</option><?php endforeach; ?>
  </select>
  <label>Date</label><input type="date" name="date" value="<?= h($date) ?>" required>
  <button type="submit" class="alt">Load Free Slots</button>
</form>
<form method="post">
  <input type="hidden" name="id" value="<?= $a['id'] ?>"><input type="hidden" name="service" value="<?= $svc['id'] ?>"><input type="hidden" name="date" value="<?= h($date) ?>">
  <label>Time slot on <?= h($date) ?></label>
  <select name="slot" required>
    <?php foreach ($slots as $t): ?>
    <option value="<?= $t ?>" <?= ($t === $a['start_time'] && $date === $a['appt_date']) ? 'selected' : '' ?>><?= date('g:i A', strtotime($t)) ?> – <?= date('g:i A', strtotime($t) + $svc['avg_minutes'] * 60) ?></option>
    <?php endforeach; ?>
  </select>
  <label>Fee</label><input type="number" name="fee" step="0.01" min="0" value="<?= h($fee_default) ?>">
  <label>Booking status</label>
  <select name="status"><?php foreach (['pending', 'confirmed', 'completed', 'cancelled'] as $s): ?>
    <option <?= $a['status'] === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select>
  <label>Payment status</label>
  <select name="payment_status"><?php foreach (['unpaid', 'verifying', 'paid', 'refunded'] as $s): ?>
    <option <?= $a['payment_status'] === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?></select>
  <label>Notes</label><input type="text" name="notes" maxlength="255" value="<?= h($a['notes']) ?>">
  <button type="submit">Save Changes</button>
  <a class="btn-link" href="bookings.php">Cancel</a>
</form>
<?php include '../includes/footer.php'; ?>
