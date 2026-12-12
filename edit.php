<?php
require '../includes/db.php'; require_login();
$pet = get_pet($_GET['id'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST' && trim($_POST['name']) !== '') {
    $pdo->prepare('UPDATE pets SET name = ?, species = ?, breed = ?, dob = ? WHERE id = ?')
        ->execute([trim($_POST['name']), $_POST['species'], trim($_POST['breed']), $_POST['dob'] ?: null, $pet['id']]);
    go('pets/view.php?id=' . $pet['id']);
}
include '../includes/header.php';
?>
<h2>Edit Pet</h2>
<?php include '../includes/pet_form.php'; ?>
<?php include '../includes/footer.php'; ?>
