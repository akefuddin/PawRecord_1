<?php
require '../includes/db.php'; require_admin();
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $act = $_POST['action'] ?? 'save'; $fee = (float)($_POST['fee'] ?? 0); $min = (int)($_POST['avg_minutes'] ?? 0);
    if ($act === 'delete') {
        try { $pdo->prepare('DELETE FROM services WHERE id = ?')->execute([$_POST['id']]); }
        catch (PDOException $e) { $msg = 'This service has bookings, so it cannot be deleted.'; }
    } elseif ($fee < 0 || $min < 5 || $min > 240) {
        $msg = 'Fee must be 0 or more and time between 5 and 240 minutes.';
    } elseif ($act === 'add' && trim($_POST['name']) !== '') {
        $pdo->prepare('INSERT INTO services (name, fee, avg_minutes) VALUES (?, ?, ?)')->execute([trim($_POST['name']), $fee, $min]);
    } elseif ($act === 'save') {
        $pdo->prepare('UPDATE services SET fee = ?, avg_minutes = ? WHERE id = ?')->execute([$fee, $min, $_POST['id']]);
    }
    if (!$msg) go('admin/services.php');
}
$services = $pdo->query('SELECT * FROM services ORDER BY id')->fetchAll();
include '../includes/header.php';
?>
<h2>Services, Fees &amp; Average Hospital Time</h2>
<p class="muted">The average time decides how long each booking blocks the doctor's schedule.</p>
<?php if ($msg): ?><p class="msg error"><?= h($msg) ?></p><?php endif; ?>
<table>
  <tr><th>Service</th><th>Fee (₹)</th><th>Average time (min)</th><th></th></tr>
  <?php foreach ($services as $s): ?>
  <tr>
    <form method="post" class="inline"><input type="hidden" name="id" value="<?= $s['id'] ?>">
    <td><b><?= h($s['name']) ?></b></td>
    <td><input type="number" name="fee" step="0.01" min="0" value="<?= h($s['fee']) ?>"></td>
    <td><input type="number" name="avg_minutes" min="5" max="240" value="<?= h($s['avg_minutes']) ?>"></td>
    <td><button class="small" type="submit">Save</button>
        <button class="danger small" name="action" value="delete" type="submit" onclick="return confirm('Delete this service?');">Delete</button></td>
    </form>
  </tr>
  <?php endforeach; ?>
</table>
<h3>Add a service</h3>
<form method="post">
  <input type="hidden" name="action" value="add">
  <label>Name</label><input type="text" name="name" required>
  <label>Fee</label><input type="number" name="fee" step="0.01" min="0" required>
  <label>Average time (minutes)</label><input type="number" name="avg_minutes" min="5" max="240" required>
  <button type="submit">Add Service</button>
</form>
<?php include '../includes/footer.php'; ?>
