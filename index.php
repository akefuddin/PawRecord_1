<?php
require '../includes/db.php'; require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['id'] != $_SESSION['uid']) {
    $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$_POST['id']]);
}
$users = $pdo->query('SELECT u.*, (SELECT COUNT(*) FROM pets p WHERE p.owner_id = u.id) AS pet_count FROM users u ORDER BY u.id')->fetchAll();
include '../includes/header.php';
?>
<h2>Users</h2>
<table>
  <tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Pets</th><th></th></tr>
  <?php foreach ($users as $u): ?>
  <tr>
    <td><?= $u['id'] ?></td><td><b><?= h($u['name']) ?></b></td><td><?= h($u['email']) ?></td>
    <td><span class="badge <?= $u['role'] === 'admin' ? 'b-verifying' : 'b-confirmed' ?>"><?= h($u['role']) ?></span></td><td><?= $u['pet_count'] ?></td>
    <td><?php if ($u['id'] != $_SESSION['uid']): ?>
      <form method="post" class="inline" onsubmit="return confirm('Delete this user and all their pets?');">
        <input type="hidden" name="id" value="<?= $u['id'] ?>">
        <button class="danger small" type="submit">Delete</button>
      </form><?php endif; ?></td>
  </tr>
  <?php endforeach; ?>
</table>
<?php include '../includes/footer.php'; ?>
