<?php
require '../includes/db.php'; require_admin(); expire_pending();
function act($id, $action, $label, $cls = '', $confirm = '') {
    return '<form method="post" class="inline"' . ($confirm ? ' onsubmit="return confirm(\'' . $confirm . '\');"' : '') . '>'
        . '<input type="hidden" name="id" value="' . (int)$id . '"><input type="hidden" name="action" value="' . $action . '">'
        . '<button class="small ' . $cls . '" type="submit">' . $label . '</button></form> ';
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = get_appt($_POST['id'] ?? 0); $id = $a['id']; $act = $_POST['action'] ?? '';
    if ($act === 'verify') {            // admin has seen the UTR in the bank app
        $pdo->prepare("UPDATE appointments SET status = 'confirmed', payment_status = 'paid' WHERE id = ? AND payment_status = 'verifying'")->execute([$id]);
        $pdo->prepare("UPDATE payments SET status = 'done' WHERE appointment_id = ? AND type = 'payment'")->execute([$id]);
    } elseif ($act === 'reject') {      // payment not found: patient gets 15 more minutes to retry
        $pdo->prepare("DELETE FROM payments WHERE appointment_id = ? AND type = 'payment' AND status = 'pending'")->execute([$id]);
        $pdo->prepare("UPDATE appointments SET payment_status = 'unpaid', created_at = NOW() WHERE id = ? AND payment_status = 'verifying'")->execute([$id]);
    } elseif ($act === 'cash' && $a['status'] === 'confirmed' && $a['payment_status'] === 'unpaid') {
        $pdo->prepare("INSERT INTO payments (appointment_id, type, method, amount, reference, status) VALUES (?, 'payment', 'cash', ?, ?, 'done')")
            ->execute([$id, $a['fee'], 'CASH' . $id . '-' . time()]);
        $pdo->prepare("UPDATE appointments SET payment_status = 'paid' WHERE id = ?")->execute([$id]);
    } elseif ($act === 'complete') {
        $pdo->prepare("UPDATE appointments SET status = 'completed' WHERE id = ? AND status = 'confirmed'")->execute([$id]);
    } elseif ($act === 'cancel' && in_array($a['status'], ['pending', 'confirmed']) && $a['payment_status'] !== 'verifying') {
        cancel_appt($a, $a['payment_status'] === 'paid' ? $a['fee'] : 0);   // clinic cancels = full refund
    } elseif ($act === 'refund_done') {
        $pdo->prepare("UPDATE payments SET status = 'done' WHERE appointment_id = ? AND type = 'refund'")->execute([$id]);
    } elseif ($act === 'delete') {
        $pdo->prepare('DELETE FROM appointments WHERE id = ?')->execute([$id]);
    }
    go('admin/bookings.php' . ($_SERVER['QUERY_STRING'] ? '?' . $_SERVER['QUERY_STRING'] : ''));
}
$w = []; $p = [];
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['date'] ?? '')) { $w[] = 'a.appt_date = ?'; $p[] = $_GET['date']; }
if (in_array($_GET['status'] ?? '', ['pending', 'confirmed', 'completed', 'cancelled'])) { $w[] = 'a.status = ?'; $p[] = $_GET['status']; }
if (($_GET['pay'] ?? '') === 'verifying') $w[] = "a.payment_status = 'verifying'";
if (isset($_GET['refund'])) $w[] = "(SELECT COUNT(*) FROM payments WHERE appointment_id = a.id AND type = 'refund' AND status = 'pending') > 0";
$q = $pdo->prepare("SELECT a.*, s.name AS service, p.name AS pet, u.name AS owner,
    (SELECT COALESCE(SUM(amount), 0) FROM payments WHERE appointment_id = a.id AND type = 'refund' AND status = 'pending') AS refund_due,
    (SELECT reference FROM payments WHERE appointment_id = a.id AND type = 'payment' ORDER BY id DESC LIMIT 1) AS pay_ref
    FROM appointments a JOIN services s ON s.id = a.service_id JOIN pets p ON p.id = a.pet_id JOIN users u ON u.id = p.owner_id"
    . ($w ? ' WHERE ' . implode(' AND ', $w) : '') . ' ORDER BY a.appt_date DESC, a.start_time DESC');
$q->execute($p);
$rows = $q->fetchAll();
include '../includes/header.php';
?>
<h2>Manage Bookings</h2>
<form method="get" class="inline">
  <input type="date" name="date" value="<?= h($_GET['date'] ?? '') ?>">
  <select name="status"><option value="">All statuses</option>
    <?php foreach (['pending', 'confirmed', 'completed', 'cancelled'] as $s): ?>
    <option value="<?= $s ?>" <?= ($_GET['status'] ?? '') === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?>
  </select>
  <button type="submit">Filter</button>
  <a class="btn alt" href="bookings.php?pay=verifying">To verify</a>
  <a class="btn alt" href="bookings.php?refund=1">Refunds due</a>
  <a class="btn alt" href="bookings.php">Clear</a>
</form>
<table>
  <tr><th>Booking</th><th>Pet (Owner)</th><th>Service</th><th>Payment</th><th>Status</th><th>Actions</th></tr>
  <?php foreach ($rows as $a): ?>
  <tr>
    <td><b><?= ref_no($a['id']) ?></b><br><?= date('d M Y', strtotime($a['appt_date'])) ?><br><small><?= date('g:i A', strtotime($a['start_time'])) ?> – <?= date('g:i A', strtotime($a['end_time'])) ?></small></td>
    <td><?= h($a['pet']) ?> <span class="muted">(<?= h($a['owner']) ?>)</span><?= $a['notes'] ? '<br><small>' . h($a['notes']) . '</small>' : '' ?></td>
    <td><?= h($a['service']) ?></td>
    <td><?= money($a['fee']) ?><br><?= badge($a['payment_status']) ?><?= $a['pay_ref'] ? '<br><small>' . h($a['pay_ref']) . '</small>' : '' ?>
        <?= $a['refund_due'] > 0 ? '<br><small class="overdue">Send refund ' . money($a['refund_due']) . '</small>' : '' ?></td>
    <td><?= badge($a['status']) ?></td>
    <td class="actions">
      <?php
      $i = $a['id'];
      if ($a['payment_status'] === 'verifying') echo act($i, 'verify', 'Verify Payment') . act($i, 'reject', 'Reject', 'danger', 'Reject this payment?');
      if ($a['status'] === 'confirmed' && $a['payment_status'] === 'unpaid') echo act($i, 'cash', 'Cash Received');
      if ($a['status'] === 'confirmed') echo act($i, 'complete', 'Complete');
      if (in_array($a['status'], ['pending', 'confirmed']) && $a['payment_status'] !== 'verifying') echo act($i, 'cancel', 'Cancel', 'danger', 'Cancel this booking? Any paid amount becomes a refund due.');
      if ($a['refund_due'] > 0) echo act($i, 'refund_done', 'Refund Sent');
      ?>
      <a class="btn small alt" href="booking_edit.php?id=<?= $i ?>">Edit</a>
      <?= act($i, 'delete', 'Delete', 'danger', 'Delete this booking permanently?') ?>
    </td>
  </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="6" class="muted">No bookings found.</td></tr><?php endif; ?>
</table>
<?php include '../includes/footer.php'; ?>
