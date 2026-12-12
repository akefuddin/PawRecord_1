<?php
require '../includes/db.php'; require_login();
$pet = get_pet($_GET['id'] ?? 0);
$q = $pdo->prepare('SELECT * FROM vaccinations WHERE pet_id = ? ORDER BY date_given DESC');
$q->execute([$pet['id']]);
$vaccines = $q->fetchAll();
include '../includes/header.php';
?>
<div class="pet-head">
  <div class="avatar big"><?= pet_emoji($pet['species']) ?></div>
  <div><h2><?= h($pet['name']) ?></h2><p class="muted"><?= h($pet['species']) ?><?= $pet['breed'] ? ' · ' . h($pet['breed']) : '' ?></p></div>
</div>
<div class="card">
  <p><b>Date of birth:</b> <?= h($pet['dob']) ?: '—' ?> &nbsp;·&nbsp; <b>Owner:</b> <?= h($pet['owner']) ?></p>
  <a class="btn" href="../book/new.php?pet_id=<?= $pet['id'] ?>">📅 Book Appointment</a>
  <a class="btn alt" href="edit.php?id=<?= $pet['id'] ?>">Edit Pet</a>
  <form method="post" action="delete.php" class="inline" onsubmit="return confirm('Delete this pet and all its records?');">
    <input type="hidden" name="id" value="<?= $pet['id'] ?>">
    <button class="danger" type="submit">Delete Pet</button>
  </form>
</div>
<h3>💉 Vaccination History</h3>
<a class="btn small" href="../vaccines/add.php?pet_id=<?= $pet['id'] ?>">+ Add Vaccination</a>
<table>
  <tr><th>Vaccine</th><th>Date Given</th><th>Next Due</th><th></th></tr>
  <?php foreach ($vaccines as $v): ?>
  <tr>
    <td><b><?= h($v['vaccine_name']) ?></b></td><td><?= h($v['date_given']) ?></td>
    <td><?php if ($v['next_due'] && $v['next_due'] < date('Y-m-d')): ?><span class="badge b-cancelled">Overdue · <?= h($v['next_due']) ?></span>
        <?php elseif ($v['next_due']): ?><span class="badge b-paid"><?= h($v['next_due']) ?></span>
        <?php else: ?>—<?php endif; ?></td>
    <td>
      <form method="post" action="../vaccines/delete.php" class="inline" onsubmit="return confirm('Delete this record?');">
        <input type="hidden" name="id" value="<?= $v['id'] ?>">
        <button class="danger small" type="submit">Delete</button>
      </form>
    </td>
  </tr>
  <?php endforeach; ?>
  <?php if (!$vaccines): ?><tr><td colspan="4" class="muted">No vaccinations recorded yet.</td></tr><?php endif; ?>
</table>
<?php include '../includes/footer.php'; ?>
