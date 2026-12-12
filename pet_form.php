<form method="post">
  <label>Pet name</label>
  <input type="text" name="name" value="<?= h($pet['name'] ?? '') ?>" required>
  <label>Species</label>
  <select name="species" required>
    <?php foreach (['Dog', 'Cat', 'Rabbit', 'Bird', 'Other'] as $s): ?>
      <option <?= ($pet['species'] ?? '') === $s ? 'selected' : '' ?>><?= $s ?></option>
    <?php endforeach; ?>
  </select>
  <label>Breed</label>
  <input type="text" name="breed" value="<?= h($pet['breed'] ?? '') ?>">
  <label>Date of birth</label>
  <input type="date" name="dob" value="<?= h($pet['dob'] ?? '') ?>" max="<?= date('Y-m-d') ?>">
  <button type="submit">Save</button>
  <a class="btn-link" href="<?= BASE ?>dashboard.php">Cancel</a>
</form>
