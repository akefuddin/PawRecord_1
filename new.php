<?php
require '../includes/db.php'; require_login();
$pet = get_pet($_GET['pet_id'] ?? $_POST['pet_id'] ?? 0);
$services = $pdo->query('SELECT * FROM services ORDER BY id')->fetchAll();
$sid = (int)($_GET['service'] ?? $_POST['service'] ?? 0);
$date = $_GET['date'] ?? $_POST['date'] ?? '';
$svc = null;
foreach ($services as $s) if ($s['id'] == $sid) $svc = $s;
$valid_date = preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) && $date >= date('Y-m-d') && $date <= date('Y-m-d', strtotime('+30 days'));
$slots = ($svc && $valid_date) ? free_slots($date, $svc['avg_minutes']) : [];
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $svc && $valid_date) {
    $start = $_POST['slot'] ?? '';
    $pdo->query("SELECT GET_LOCK('pawrecord_booking', 5)");   // one booking at a time, so two people cannot take the same slot
    $slots = free_slots($date, $svc['avg_minutes']);
    if (in_array($start, $slots, true)) {
        $end = date('H:i:s', strtotime("$date $start") + $svc['avg_minutes'] * 60);
        $pdo->prepare('INSERT INTO appointments (pet_id, service_id, appt_date, start_time, end_time, fee, notes) VALUES (?, ?, ?, ?, ?, ?, ?)')
            ->execute([$pet['id'], $svc['id'], $date, $start, $end, $svc['fee'], substr(trim($_POST['notes'] ?? ''), 0, 255)]);
        $new_id = $pdo->lastInsertId();
        $pdo->query("SELECT RELEASE_LOCK('pawrecord_booking')");
        go('book/pay.php?id=' . $new_id);
    }
    $pdo->query("SELECT RELEASE_LOCK('pawrecord_booking')");
    $error = 'That slot was just taken. Please choose another.';
}
include '../includes/header.php';
?>
<div class="pet-head">
  <div class="avatar"><?= pet_emoji($pet['species']) ?></div>
  <div><h2>Book an appointment</h2><p class="muted">for <?= h($pet['name']) ?></p></div>
</div>
<?php if ($error): ?><p class="msg error"><?= h($error) ?></p><?php endif; ?>
<form method="get">
  <input type="hidden" name="pet_id" value="<?= $pet['id'] ?>">
  <label>1. Choose a service</label>
  <select name="service" required>
    <option value="">-- choose --</option>
    <?php foreach ($services as $s): ?>
    <option value="<?= $s['id'] ?>" <?= $sid == $s['id'] ? 'selected' : '' ?>><?= h($s['name']) ?> – <?= money($s['fee']) ?> (about <?= $s['avg_minutes'] ?> min)</option>
    <?php endforeach; ?>
  </select>
  <label>2. Pick a date <small>(next 30 days · closed Sundays · lunch 1–2 PM)</small></label>
  <input type="date" name="date" value="<?= h($date) ?>" min="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d', strtotime('+30 days')) ?>" required>
  <button type="submit">Show Available Slots</button>
</form>
<?php if ($svc && $valid_date): ?>
  <h3>3. Available slots on <?= date('l, d M Y', strtotime($date)) ?></h3>
  <?php if (!$slots): ?><p class="msg error">No free slots on this date. Try another day.</p>
  <?php else: ?>
  <form method="post" class="slots">
    <input type="hidden" name="pet_id" value="<?= $pet['id'] ?>">
    <input type="hidden" name="service" value="<?= $svc['id'] ?>">
    <input type="hidden" name="date" value="<?= h($date) ?>">
    <?php foreach ($slots as $i => $t): ?>
      <label><input type="radio" name="slot" value="<?= $t ?>" <?= $i === 0 ? 'checked' : '' ?> required>
        <?= date('g:i A', strtotime($t)) ?> – <?= date('g:i A', strtotime($t) + $svc['avg_minutes'] * 60) ?><?= $i === 0 ? ' · earliest' : '' ?></label>
    <?php endforeach; ?>
    <p class="lbl">Reason for visit / symptoms <small>(optional)</small></p>
    <input type="text" name="notes" maxlength="255">
    <p>Fee: <b><?= money($svc['fee']) ?></b> &nbsp;·&nbsp; Average time at the hospital: <b><?= $svc['avg_minutes'] ?> minutes</b></p>
    <button type="submit">Continue to Payment →</button>
  </form>
  <?php endif; ?>
<?php endif; ?>
<?php include '../includes/footer.php'; ?>
