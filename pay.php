<?php
require '../includes/db.php'; require_login(); expire_pending();
$a = get_appt($_GET['id'] ?? $_POST['id'] ?? 0);
if ($a['status'] !== 'pending') go('book/list.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $a['payment_status'] === 'unpaid') {
    if (($_POST['method'] ?? '') === 'clinic') {
        $pdo->prepare("UPDATE appointments SET status = 'confirmed' WHERE id = ?")->execute([$a['id']]);
        go('book/list.php?done=clinic');
    }
    $utr = trim($_POST['utr'] ?? '');
    if (!preg_match('/^\d{12}$/', $utr)) {
        $error = 'Enter the 12-digit UPI transaction ID (UTR) shown in your payment app.';
    } else {
        $q = $pdo->prepare('SELECT id FROM payments WHERE reference = ?'); $q->execute(['UTR' . $utr]);
        if ($q->fetch()) {
            $error = 'This transaction ID has already been used.';
        } else {   // saved as "pending": the admin verifies it against the bank statement
            $pdo->prepare("INSERT INTO payments (appointment_id, type, method, amount, reference, status) VALUES (?, 'payment', 'upi_qr', ?, ?, 'pending')")
                ->execute([$a['id'], $a['fee'], 'UTR' . $utr]);
            $pdo->prepare("UPDATE appointments SET payment_status = 'verifying' WHERE id = ?")->execute([$a['id']]);
            go('book/list.php?done=verify');
        }
    }
}
include '../includes/header.php';
?>
<h2>Complete your booking</h2>
<div class="card summary">
  <div><span class="muted">Booking</span><b><?= ref_no($a['id']) ?></b></div>
  <div><span class="muted">Service</span><b><?= h($a['service']) ?></b> for <?= h($a['pet']) ?></div>
  <div><span class="muted">When</span><b><?= date('D, d M Y', strtotime($a['appt_date'])) ?></b><?= date('g:i A', strtotime($a['start_time'])) ?> – <?= date('g:i A', strtotime($a['end_time'])) ?></div>
  <div><span class="muted">Amount</span><b class="big-amt"><?= money($a['fee']) ?></b></div>
</div>
<p class="muted">Refund policy: cancel 24+ hours before = full refund; less than 24 hours = 50% refund.</p>
<?php if ($a['payment_status'] === 'verifying'): ?>
  <p class="msg ok">Payment submitted. The clinic will verify your transaction ID and confirm your booking.</p>
  <a class="btn" href="list.php">My Appointments</a>
<?php else: ?>
  <p class="msg warn">⏱ Your slot is held until <b><?= date('g:i A', strtotime($a['created_at']) + HOLD_MINUTES * 60) ?></b>. Unpaid bookings are released automatically.</p>
  <?php if ($error): ?><p class="msg error"><?= h($error) ?></p><?php endif; ?>
  <div class="card qr-card">
    <h3>Pay <?= money($a['fee']) ?> by UPI</h3>
    <img src="<?= BASE ?>images/upi_qr.jpg" alt="UPI QR code">
    <p>Scan with any UPI app, or on your phone tap:</p>
    <a class="btn" href="upi://pay?pa=<?= h(UPI_ID) ?>&amp;pn=<?= rawurlencode(UPI_NAME) ?>&amp;am=<?= $a['fee'] ?>&amp;cu=INR&amp;tn=<?= ref_no($a['id']) ?>">Open UPI App</a>
  </div>
  <form method="post">
    <input type="hidden" name="id" value="<?= $a['id'] ?>">
    <label>After paying, enter the 12-digit UTR / transaction ID</label>
    <input type="text" name="utr" maxlength="12" inputmode="numeric" pattern="\d{12}" required>
    <button type="submit">I Have Paid – Submit</button>
  </form>
  <form method="post" class="plain">
    <input type="hidden" name="id" value="<?= $a['id'] ?>"><input type="hidden" name="method" value="clinic">
    <button class="alt" type="submit">Pay at clinic instead</button>
  </form>
<?php endif; ?>
<?php include '../includes/footer.php'; ?>
