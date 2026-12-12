<?php
require '../includes/db.php'; require_login();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $q = $pdo->prepare('SELECT pet_id FROM vaccinations WHERE id = ?');
    $q->execute([$_POST['id'] ?? 0]);
    if ($v = $q->fetch()) {
        $pet = get_pet($v['pet_id']);   // checks ownership
        $pdo->prepare('DELETE FROM vaccinations WHERE id = ?')->execute([$_POST['id']]);
        go('pets/view.php?id=' . $pet['id']);
    }
}
go('dashboard.php');
