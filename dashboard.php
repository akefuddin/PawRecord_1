<?php
require 'includes/db.php'; require_login();
$search = '%' . trim($_GET['q'] ?? '') . '%';
$q = $pdo->prepare('SELECT p.*, u.name AS owner,
        (SELECT MAX(next_due) FROM vaccinations v WHERE v.pet_id = p.id) AS next_due
    FROM pets p JOIN users u ON u.id = p.owner_id
    WHERE (p.owner_id = ? OR ? = 1) AND (p.name LIKE ? OR u.name LIKE ?)
    ORDER BY p.name');
$q->execute([$_SESSION['uid'], is_admin() ? 1 : 0, $search, $search]);
$pets = $q->fetchAll();
$up = $pdo->prepare("SELECT COUNT(*) FROM appointments a JOIN pets p ON p.id = a.pet_id
    WHERE (p.owner_id = ? OR ? = 1) AND a.status IN ('pending', 'confirmed') AND a.appt_date >= CURDATE()");
$up->execute([$_SESSION['uid'], is_admin() ? 1 : 0]);
$upcoming = (int)$up->fetchColumn();
$overdue = 0;
foreach ($pets as $p) if ($p['next_due'] && $p['next_due'] < date('Y-m-d')) $overdue++;
include 'includes/header.php';
?>
<h2><?= is_admin() ? 'All Pets' : 'Hello, ' . h(explode(' ', $_SESSION['name'])[0]) . ' 👋' ?></h2>
<div class="stats">
  <div class="stat"><b><?= count($pets) ?></b>Pets</div>
  <a class="stat" href="book/list.php"><b><?= $upcoming ?></b>Upcoming appointments</a>
  <div class="stat"><b class="<?= $overdue ? 'overdue' : '' ?>"><?= $overdue ?></b>Vaccines overdue</div>
</div>
<form method="get" class="inline">
  <input type="text" name="q" data-filter placeholder="🔍 Search pets or owners" value="<?= h($_GET['q'] ?? '') ?>">
  <button type="submit">Search</button>
  <a class="btn alt" href="pets/add.php">+ Add Pet</a>
</form>
<div class="pets">
  <?php foreach ($pets as $p): ?>
  <div class="pet" data-text="<?= h(strtolower($p['name'] . ' ' . $p['owner'] . ' ' . $p['species'] . ' ' . $p['breed'])) ?>">
    <div class="avatar"><?= pet_emoji($p['species']) ?></div>
    <h3><?= h($p['name']) ?></h3>
    <div class="muted"><?= h($p['species']) ?><?= $p['breed'] ? ' · ' . h($p['breed']) : '' ?> · Owner: <?= h($p['owner']) ?></div>
    <div class="row">
      <?php if (!$p['next_due']): ?><span class="badge b-pending">No vaccines yet</span>
      <?php elseif ($p['next_due'] < date('Y-m-d')): ?><span class="badge b-cancelled">Overdue · <?= h($p['next_due']) ?></span>
      <?php else: ?><span class="badge b-paid">Next due · <?= h($p['next_due']) ?></span><?php endif; ?>
    </div>
    <a class="btn small" href="pets/view.php?id=<?= $p['id'] ?>">View</a>
    <a class="btn small alt" href="book/new.php?pet_id=<?= $p['id'] ?>">Book</a>
  </div>
  <?php endforeach; ?>
</div>
<?php if (!$pets): ?><div class="empty">🐾 No pets found yet.<br><br><a class="btn" href="pets/add.php">Add your first pet</a></div><?php endif; ?>
<?php include 'includes/footer.php'; ?>
