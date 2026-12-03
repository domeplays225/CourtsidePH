<?php
require '../includes/init.php';
$user = require_role('manager');
$uid = (int) $user['user_id'];
$editId = (int) input('edit');
$venue = ['name' => '', 'city' => '', 'address' => '', 'description' => '', 'open_hour' => 6, 'close_hour' => 22];
if ($editId) {
    $venue = query('SELECT * FROM venues WHERE venue_id = ? AND owner_id = ?', [$editId, $uid])->fetch() ?: not_found('Venue not found.');
}
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (['name', 'city', 'address', 'description'] as $f) $venue[$f] = input($f);
    $venue['open_hour'] = (int) input('open_hour');
    $venue['close_hour'] = (int) input('close_hour');
    if ($venue['name'] === '' || $venue['city'] === '' || $venue['address'] === '') $errors[] = 'Name, city and address are required.';
    if (mb_strlen($venue['name']) > 100 || mb_strlen($venue['city']) > 80 || mb_strlen($venue['address']) > 200) $errors[] = 'Some fields are too long.';
    if ($venue['open_hour'] < 0 || $venue['close_hour'] > 24 || $venue['open_hour'] >= $venue['close_hour']) $errors[] = 'Closing time must be after opening time.';
    if (!$errors) {
        $values = [$venue['name'], $venue['city'], $venue['address'], $venue['description'], $venue['open_hour'], $venue['close_hour']];
        if ($editId) {
            query('UPDATE venues SET name=?, city=?, address=?, description=?, open_hour=?, close_hour=? WHERE venue_id=? AND owner_id=?',
                [...$values, $editId, $uid]);
        } else {
            query('INSERT INTO venues (name, city, address, description, open_hour, close_hour, owner_id) VALUES (?,?,?,?,?,?,?)',
                [...$values, $uid]);
        }
        flash('Venue saved.');
        redirect('manager/venues.php');
    }
}
$list = query('SELECT * FROM venues WHERE owner_id = ? ORDER BY name', [$uid])->fetchAll();
$title = 'My Venues';
require '../includes/header.php';
?>
<h1 class="h3">Venues</h1>
<?php require '../includes/manager_nav.php'; ?>
<div class="row g-4">
<div class="col-lg-5"><div class="card"><div class="card-body">
  <h2 class="h5"><?= $editId ? 'Edit venue' : 'Register a venue' ?></h2>
  <?php show_errors($errors); ?>
  <form method="post"><?= csrf_field() ?>
    <input class="form-control mb-2" name="name" placeholder="Venue name" maxlength="100" value="<?= e($venue['name']) ?>" required>
    <input class="form-control mb-2" name="city" placeholder="City" maxlength="80" value="<?= e($venue['city']) ?>" required>
    <input class="form-control mb-2" name="address" placeholder="Street address" maxlength="200" value="<?= e($venue['address']) ?>" required>
    <textarea class="form-control mb-2" name="description" placeholder="Description"><?= e($venue['description']) ?></textarea>
    <div class="row g-2 mb-3">
      <label class="col">Opens<select class="form-select" name="open_hour"><?= hour_options(0, 23, $venue['open_hour']) ?></select></label>
      <label class="col">Closes<select class="form-select" name="close_hour"><?= hour_options(1, 24, $venue['close_hour']) ?></select></label>
    </div>
    <button class="btn btn-primary">Save venue</button>
    <?php if ($editId): ?><a class="btn btn-link" href="venues.php">Cancel</a><?php endif; ?>
  </form>
</div></div></div>
<div class="col-lg-7">
  <?php foreach ($list as $v): ?>
  <div class="card mb-2"><div class="card-body d-flex justify-content-between gap-3">
    <div><strong><?= e($v['name']) ?></strong><br><small><?= e($v['address']) ?>, <?= e($v['city']) ?> &middot; <?= time_range($v['open_hour'], $v['close_hour']) ?></small></div>
    <a class="btn btn-sm btn-outline-secondary align-self-center" href="venues.php?edit=<?= (int) $v['venue_id'] ?>">Edit</a>
  </div></div>
  <?php endforeach; ?>
  <?php if (!$list): ?><p>Register your first venue, then add courts.</p><?php endif; ?>
</div></div>
<?php require '../includes/footer.php'; ?>
