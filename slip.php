<?php
require '../includes/db.php'; require_login();
$a = get_appt($_GET['id'] ?? 0);
if (!in_array($a['status'], ['confirmed', 'completed'])) go('book/list.php');
$mins = (strtotime($a['end_time']) - strtotime($a['start_time'])) / 60;
include '../includes/header.php';
?>
<div class="card slip">
  <h2>🐾 PawRecord – Appointment Slip</h2>
  <p>Booking Ref: <b><?= ref_no($a['id']) ?></b></p>
  <p><b>Pet:</b> <?= h($a['pet']) ?> &nbsp; <b>Owner:</b> <?= h($a['owner']) ?></p>
  <p><b>Service:</b> <?= h($a['service']) ?></p>
  <p><b>Date:</b> <?= date('l, d M Y', strtotime($a['appt_date'])) ?></p>
  <p><b>Time:</b> <?= date('g:i A', strtotime($a['start_time'])) ?> – <?= date('g:i A', strtotime($a['end_time'])) ?> (about <?= $mins ?> minutes)</p>
  <p><b>Fee:</b> <?= money($a['fee']) ?> – <?= $a['payment_status'] === 'paid' ? 'Paid' : 'To be paid at the clinic' ?></p>
  <?php if ($a['notes']): ?><p><b>Reason:</b> <?= h($a['notes']) ?></p><?php endif; ?>
  <p class="muted">Please arrive 10 minutes early and show this slip at the counter.</p>
  <button class="noprint" onclick="window.print()">🖨 Print Slip</button>
  <a class="btn-link noprint" href="list.php">Back</a>
</div>
<?php include '../includes/footer.php'; ?>
