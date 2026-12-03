<?php
require '../includes/init.php';
$user = require_role('manager');
$uid = (int) $user['user_id'];
$venues = query('SELECT venue_id, name FROM venues WHERE owner_id = ? ORDER BY name', [$uid])->fetchAll(PDO::FETCH_KEY_PAIR);
$courts = manager_courts($uid, false);
$editId = (int) input('edit');
if ($editId && !isset($courts[$editId])) not_found('Court not found.');
$court = $editId ? $courts[$editId] : ['venue_id' => '', 'name' => '', 'court_type' => 'Indoor', 'hourly_rate' => '', 'is_active' => 1];
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // The venue of an existing court cannot be changed
    if (!$editId) $court['venue_id'] = (int) input('venue_id');
    $court['name'] = input('name');
    $court['court_type'] = input('court_type');
    $court['hourly_rate'] = input('hourly_rate');
    $court['is_active'] = isset($_POST['is_active']) ? 1 : 0;
    if (!isset($venues[$court['venue_id']])) $errors[] = 'Choose one of your venues.';
    if ($court['name'] === '' || mb_strlen($court['name']) > 60) $errors[] = 'Enter a court name (up to 60 characters).';
    if (!in_array($court['court_type'], COURT_TYPES, true)) $errors[] = 'Choose a court type.';
    if (!is_numeric($court['hourly_rate']) || $court['hourly_rate'] < 0 || $court['hourly_rate'] > 100000) $errors[] = 'Enter a valid hourly rate.';
    if (!$errors) {
        $values = [$court['name'], $court['court_type'], $court['hourly_rate'], $court['is_active']];
        $error = transaction(function () use ($editId, $court, $values) {
            if ($editId) {
                query('UPDATE courts SET name=?, court_type=?, hourly_rate=?, is_active=? WHERE court_id=?', [...$values, $editId]);
            } else {
                query('INSERT INTO courts (name, court_type, hourly_rate, is_active, venue_id) VALUES (?,?,?,?,?)', [...$values, $court['venue_id']]);
            }
        });
        if ($error === null) {
            flash('Court saved.');
            redirect('manager/courts.php');
        }
        $errors[] = 'Could not save. Court names must be unique within a venue.';
    }
}
$title = 'Court Rentals';
require '../includes/header.php';
?>
<h1 class="h3">Court rentals</h1>
<?php require '../includes/manager_nav.php'; ?>
<?php if (!$venues): ?><p><a href="venues.php">Register a venue</a> first.</p><?php else: ?>
<div class="row g-4">
<div class="col-lg-4"><div class="card"><div class="card-body">
  <h2 class="h5"><?= $editId ? 'Edit court' : 'Add a court' ?></h2>
  <?php show_errors($errors); ?>
  <form method="post"><?= csrf_field() ?>
    <select class="form-select mb-2" name="venue_id" aria-label="Venue" <?= $editId ? 'disabled' : '' ?>>
    <?php foreach ($venues as $vid => $vname): ?><option value="<?= (int) $vid ?>" <?= $vid == $court['venue_id'] ? 'selected' : '' ?>><?= e($vname) ?></option><?php endforeach; ?>
    </select>
    <input class="form-control mb-2" name="name" placeholder="Court name" maxlength="60" value="<?= e($court['name']) ?>" required>
    <select class="form-select mb-2" name="court_type" aria-label="Court type"><?= options(COURT_TYPES, $court['court_type']) ?></select>
    <input class="form-control mb-2" type="number" step="0.01" min="0" name="hourly_rate" placeholder="Hourly rate (PHP)" value="<?= e($court['hourly_rate']) ?>" required>
    <label class="form-check mb-3"><input class="form-check-input" type="checkbox" name="is_active" <?= $court['is_active'] ? 'checked' : '' ?>> Open for rental</label>
    <button class="btn btn-primary">Save court</button>
    <?php if ($editId): ?><a class="btn btn-link" href="courts.php">Cancel</a><?php endif; ?>
  </form>
</div></div></div>
<div class="col-lg-8"><div class="card"><div class="table-responsive"><table class="table mb-0 align-middle">
  <thead><tr><th>Court</th><th>Type</th><th>Rate</th><th>Status</th><th></th></tr></thead>
  <?php foreach ($courts as $c): ?>
  <tr><td><?= e($c['name']) ?><br><small><?= e($c['venue_name']) ?></small></td><td><?= e($c['court_type']) ?></td>
    <td><?= money($c['hourly_rate']) ?></td><td><?= $c['is_active'] ? 'Open' : 'Closed' ?></td>
    <td class="text-end"><a class="btn btn-sm btn-outline-secondary" href="courts.php?edit=<?= (int) $c['court_id'] ?>">Edit</a></td></tr>
  <?php endforeach; ?>
</table></div></div></div></div>
<?php endif; ?>
<?php require '../includes/footer.php'; ?>
