<?php
require '../includes/db.php'; require_login(); expire_pending();
$q = $pdo->prepare("SELECT a.*, s.name AS service, p.name AS pet,
      (SELECT SUM(amount) FROM payments WHERE appointment_id = a.id AND type = 'refund') AS refunded,
      (SELECT COUNT(*) FROM payments WHERE appointment_id = a.id AND type = 'refund' AND status = 'pending') AS refund_pending
    FROM appointments a JOIN services s ON s.id = a.service_id JOIN pets p ON p.id = a.pet_id
    WHERE (p.owner_id = ? OR ? = 1) ORDER BY a.appt_date DESC, a.start_time DESC");
$q->execute([$_SESSION['uid'], is_admin() ? 1 : 0]);
$rows = $q->fetchAll();
$msgs = ['verify' => 'Payment submitted. The clinic will verify it and confirm your booking.', 'clinic' => 'Booking confirmed. Please pay at the clinic.'];
include '../includes/header.php';
?>
<h2><?= is_admin() ? 'All Appointments' : 'My Appointments' ?></h2>
<?php if (isset($msgs[$_GET['done'] ?? ''])): ?><p class="msg ok"><?= $msgs[$_GET['done']] ?></p><?php endif; ?>
<?php if (isset($_GET['cancelled'])): ?><p class="msg ok">Booking cancelled. Refunds (if any) are listed below.</p><?php endif; ?>
<p class="muted">To book, open <a href="../dashboard.php">My Pets</a> and click "Book" on a pet.</p>
<table>
  <tr><th>Booking</th><th>Pet</th><th>Service</th><th>Fee</th><th>Status</th><th>Payment</th><th></th></tr>
  <?php foreach ($rows as $a): $upcoming = in_array($a['status'], ['pending', 'confirmed']) && strtotime($a['appt_date'] . ' ' . $a['start_time']) > time(); ?>
  <tr>
    <td><b><?= ref_no($a['id']) ?></b><br><?= date('d M Y', strtotime($a['appt_date'])) ?><br><small><?= date('g:i A', strtotime($a['start_time'])) ?> – <?= date('g:i A', strtotime($a['end_time'])) ?></small></td>
    <td><?= h($a['pet']) ?></td><td><?= h($a['service']) ?></td><td><?= money($a['fee']) ?></td>
    <td><?= badge($a['status']) ?></td>
    <td><?= badge($a['payment_status']) ?><?= $a['refunded'] ? '<br><small>Refund ' . money($a['refunded']) . ($a['refund_pending'] ? ' (processing)' : ' (sent)') . '</small>' : '' ?></td>
    <td>
      <?php if ($a['status'] === 'pending' && in_array($a['payment_status'], ['unpaid', 'verifying'])): ?><a class="btn small" href="pay.php?id=<?= $a['id'] ?>"><?= $a['payment_status'] === 'unpaid' ? 'Pay Now' : 'Payment Status' ?></a><?php endif; ?>
      <?php if (in_array($a['status'], ['confirmed', 'completed'])): ?><a class="btn small alt" href="slip.php?id=<?= $a['id'] ?>">Slip</a><?php endif; ?>
      <?php if ($upcoming && ($a['payment_status'] !== 'verifying' || is_admin())): ?>
      <form method="post" action="cancel.php" class="inline" onsubmit="return confirm('Cancel this booking? Refund: <?= money(refund_amount($a)) ?>');">
        <input type="hidden" name="id" value="<?= $a['id'] ?>">
        <button class="danger small" type="submit">Cancel</button>
      </form>
      <?php endif; ?>
    </td>
  </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="7" class="muted">No appointments yet.</td></tr><?php endif; ?>
</table>
<?php include '../includes/footer.php'; ?>
