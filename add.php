<?php
require '../includes/db.php'; require_login();
$pet = get_pet($_GET['pet_id'] ?? $_POST['pet_id'] ?? 0);
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $given = $_POST['date_given']; $due = $_POST['next_due'] ?: null;
    if (trim($_POST['vaccine_name']) === '' || $given === '') {
        $error = 'Vaccine name and date given are required.';
    } elseif ($due && $due < $given) {
        $error = 'Next due date cannot be before the date given.';
    } else {
        $pdo->prepare('INSERT INTO vaccinations (pet_id, vaccine_name, date_given, next_due) VALUES (?, ?, ?, ?)')
            ->execute([$pet['id'], trim($_POST['vaccine_name']), $given, $due]);
        go('pets/view.php?id=' . $pet['id']);
    }
}
include '../includes/header.php';
?>
<h2>Add Vaccination for <?= h($pet['name']) ?></h2>
<?php if ($error): ?><p class="msg error"><?= h($error) ?></p><?php endif; ?>
<form method="post">
  <input type="hidden" name="pet_id" value="<?= $pet['id'] ?>">
  <label>Vaccine name</label><input type="text" name="vaccine_name" placeholder="e.g. Rabies" required>
  <label>Date given</label><input type="date" name="date_given" required>
  <label>Next due date</label><input type="date" name="next_due">
  <button type="submit">Save</button>
  <a class="btn-link" href="<?= BASE ?>pets/view.php?id=<?= $pet['id'] ?>">Cancel</a>
</form>
<?php include '../includes/footer.php'; ?>
