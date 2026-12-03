<?php
require '../includes/init.php';
$user = require_role('manager');
$uid = (int) $user['user_id'];
$courts = manager_courts($uid);
$owned = 'SELECT s.* FROM open_play_sessions s JOIN courts c ON c.court_id = s.court_id
          JOIN venues v ON v.venue_id = c.venue_id WHERE v.owner_id = ? AND s.session_id = ?';
$editId = (int) input('edit');
$s = ['court_id' => '', 'title' => '', 'description' => '', 'skill_level' => 'All Levels',
      'session_date' => date('Y-m-d', strtotime('+1 day')), 'start_hour' => 18, 'end_hour' => 20, 'max_slots' => 8, 'fee_per_slot' => 150];
if ($editId) {
    $s = query($owned, [$uid, $editId])->fetch() ?: not_found('Session not found.');
    if ($s['status'] !== 'scheduled' || has_started($s['session_date'], (int) $s['start_hour'])) {
        flash('Past or cancelled sessions cannot be edited.', 'warning');
        redirect('manager/sessions.php');
    }
}
$levels = ['All Levels', ...SKILL_LEVELS];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && input('action') === 'delete') {
    $target = query($owned, [$uid, (int) input('session_id')])->fetch();
    if ($target && $target['status'] === 'scheduled' && !has_started($target['session_date'], (int) $target['start_hour'])) {
        $tid = (int) $target['session_id'];
        $error = transaction(function () use ($tid) {
            $players = query('SELECT COUNT(*) FROM open_play_registrations WHERE session_id = ?', [$tid])->fetchColumn();
            if ($players > 0) {
                //  History
                query("UPDATE open_play_sessions SET status = 'cancelled' WHERE session_id = ?", [$tid]);
                query("UPDATE open_play_registrations SET status = 'cancelled' WHERE session_id = ? AND status = 'joined'", [$tid]);
                query('DELETE FROM court_slots WHERE session_id = ?', [$tid]);
            } else {
                query('DELETE FROM open_play_sessions WHERE session_id = ?', [$tid]);
            }
        });
        flash($error ?? 'Session removed.', $error ? 'danger' : 'success');
    } else {
        flash('That session cannot be removed.', 'warning');
    }
    redirect('manager/sessions.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (['title', 'description', 'skill_level', 'session_date'] as $f) $s[$f] = input($f);
    foreach (['court_id', 'start_hour', 'end_hour', 'max_slots'] as $f) $s[$f] = (int) input($f);
    $s['fee_per_slot'] = input('fee_per_slot');
    if (!isset($courts[$s['court_id']])) $errors[] = 'Choose one of your open courts.';
    if ($s['title'] === '' || mb_strlen($s['title']) > 100) $errors[] = 'Enter a title (up to 100 characters).';
    if (!in_array($s['skill_level'], $levels, true)) $errors[] = 'Choose a skill level.';
    if ($s['max_slots'] < 1 || $s['max_slots'] > 100) $errors[] = 'Slots must be between 1 and 100.';
    if (!is_numeric($s['fee_per_slot']) || $s['fee_per_slot'] < 0 || $s['fee_per_slot'] > 100000) $errors[] = 'Enter a valid fee.';
    if (!$errors && ($problem = check_period($courts[$s['court_id']], $s['session_date'], $s['start_hour'], $s['end_hour']))) $errors[] = $problem;
    if (!$errors) {
        $values = [$s['court_id'], $s['title'], $s['description'], $s['skill_level'], $s['session_date'],
                   $s['start_hour'], $s['end_hour'], $s['max_slots'], $s['fee_per_slot']];
        $error = transaction(function () use ($editId, $s, $values) {
            if ($editId) {
                query('SELECT session_id FROM open_play_sessions WHERE session_id = ? FOR UPDATE', [$editId]);
                if ($s['max_slots'] < slots_taken($editId)) throw new RuntimeException('Slots cannot be fewer than the players already registered.');
                query('UPDATE open_play_sessions SET court_id=?, title=?, description=?, skill_level=?, session_date=?,
                       start_hour=?, end_hour=?, max_slots=?, fee_per_slot=? WHERE session_id=?', [...$values, $editId]);
                query('DELETE FROM court_slots WHERE session_id = ?', [$editId]);
                $id = $editId;
            } else {
                query('INSERT INTO open_play_sessions (court_id, title, description, skill_level, session_date,
                       start_hour, end_hour, max_slots, fee_per_slot) VALUES (?,?,?,?,?,?,?,?,?)', $values);
                $id = (int) db()->lastInsertId();
            }
            reserve_slots($s['court_id'], $s['session_date'], $s['start_hour'], $s['end_hour'], 'session_id', $id);
        });
        if ($error === null) {
            flash('Open play session saved.');
            redirect('manager/sessions.php');
        }
        $errors[] = $error;
    }
}
$list = query(
    "SELECT s.*, c.name AS court_name, v.name AS venue_name,
       (SELECT COALESCE(SUM(r.slots_reserved), 0) FROM open_play_registrations r WHERE r.session_id = s.session_id AND r.status = 'joined') AS taken
     FROM open_play_sessions s JOIN courts c ON c.court_id = s.court_id JOIN venues v ON v.venue_id = c.venue_id
     WHERE v.owner_id = ? ORDER BY s.session_date DESC, s.start_hour", [$uid])->fetchAll();
$title = 'Manage Open Play';
require '../includes/header.php';
?>
<h1 class="h3">Open play sessions</h1>
<?php require '../includes/manager_nav.php'; ?>
<?php if (!$courts): ?><p><a href="courts.php">Add a court</a> first.</p><?php else: ?>
<div class="card mb-4"><div class="card-body">
  <h2 class="h5"><?= $editId ? 'Edit session' : 'Create a session' ?></h2>
  <?php show_errors($errors); ?>
  <form method="post" class="row g-2"><?= csrf_field() ?>
    <label class="col-md-6">Title<input class="form-control" name="title" maxlength="100" value="<?= e($s['title']) ?>" required></label>
    <label class="col-md-6">Court<select class="form-select" name="court_id"><?= options(court_choices($courts), $s['court_id']) ?></select></label>
    <label class="col-md-4">Date<input class="form-control" type="date" name="session_date" min="<?= date('Y-m-d') ?>" value="<?= e($s['session_date']) ?>" required></label>
    <label class="col-6 col-md-4">Start<select class="form-select" name="start_hour"><?= hour_options(0, 23, $s['start_hour']) ?></select></label>
    <label class="col-6 col-md-4">End<select class="form-select" name="end_hour"><?= hour_options(1, 24, $s['end_hour']) ?></select></label>
    <label class="col-md-4">Skill level<select class="form-select" name="skill_level"><?= options($levels, $s['skill_level']) ?></select></label>
    <label class="col-6 col-md-4">Player slots<input class="form-control" type="number" min="1" max="100" name="max_slots" value="<?= (int) $s['max_slots'] ?>" required></label>
    <label class="col-6 col-md-4">Fee per slot (PHP)<input class="form-control" type="number" step="0.01" min="0" name="fee_per_slot" value="<?= e($s['fee_per_slot']) ?>" required></label>
    <label class="col-12">Description<textarea class="form-control" name="description"><?= e($s['description']) ?></textarea></label>
    <div class="col-12"><button class="btn btn-primary">Save session</button>
      <?php if ($editId): ?><a class="btn btn-link" href="sessions.php">Cancel</a><?php endif; ?></div>
  </form>
</div></div>
<?php endif; ?>
<div class="card"><div class="table-responsive"><table class="table mb-0 align-middle">
  <thead><tr><th>Session</th><th>Schedule</th><th>Players</th><th>Status</th><th></th></tr></thead>
  <?php foreach ($list as $row): $open = $row['status'] === 'scheduled' && !has_started($row['session_date'], (int) $row['start_hour']); ?>
  <tr>
    <td><a href="<?= url('session.php?id=' . (int) $row['session_id']) ?>"><?= e($row['title']) ?></a><br><small><?= e($row['venue_name']) ?> &middot; <?= e($row['court_name']) ?></small></td>
    <td><?= date_label($row['session_date']) ?><br><small><?= time_range($row['start_hour'], $row['end_hour']) ?></small></td>
    <td><?= (int) $row['taken'] ?> / <?= (int) $row['max_slots'] ?></td>
    <td><?= e(ucfirst($row['status'])) ?></td>
    <td class="text-end text-nowrap"><?php if ($open): ?>
      <a class="btn btn-sm btn-outline-secondary" href="sessions.php?edit=<?= (int) $row['session_id'] ?>">Edit</a>
      <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="session_id" value="<?= (int) $row['session_id'] ?>">
        <button class="btn btn-sm btn-outline-danger" data-confirm="Delete this session?">Delete</button></form>
    <?php endif; ?></td>
  </tr>
  <?php endforeach; ?>
</table></div></div>
<?php require '../includes/footer.php'; ?>
