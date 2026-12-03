<?php
require '../includes/init.php';
$user = require_role('manager');
$uid = (int) $user['user_id'];
$courts = manager_courts($uid);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && input('action') === 'delete') {
    query('DELETE FROM blocked_periods WHERE block_id = ? AND court_id IN
           (SELECT c.court_id FROM courts c JOIN venues v ON v.venue_id = c.venue_id WHERE v.owner_id = ?)',
        [(int) input('block_id'), $uid]);
    flash('Hours reopened.');
    redirect('manager/blocks.php');
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $courtId = (int) input('court_id');
    $date = input('block_date');
    $start = (int) input('start_hour');
    $end = (int) input('end_hour');
    $reason = input('reason');
    $note = mb_substr(input('note'), 0, 200);
    if (!isset($courts[$courtId])) $errors[] = 'Choose one of your courts.';
    elseif ($problem = check_period($courts[$courtId], $date, $start, $end)) $errors[] = $problem;
    if (!in_array($reason, BLOCK_REASONS, true)) $errors[] = 'Choose a reason.';
    if (!$errors) {
        $error = transaction(function () use ($courtId, $date, $start, $end, $reason, $note) {
            query('INSERT INTO blocked_periods (court_id, block_date, start_hour, end_hour, reason, note) VALUES (?,?,?,?,?,?)',
                [$courtId, $date, $start, $end, $reason, $note]);
            reserve_slots($courtId, $date, $start, $end, 'block_id', (int) db()->lastInsertId());
        });
        if ($error === null) {
            flash('Hours blocked.');
            redirect('manager/blocks.php');
        }
        $errors[] = $error . ' Cancel any bookings or sessions in that period first.';
    }
}
$list = query(
    'SELECT b.*, c.name AS court_name, v.name AS venue_name FROM blocked_periods b
     JOIN courts c ON c.court_id = b.court_id JOIN venues v ON v.venue_id = c.venue_id
     WHERE v.owner_id = ? AND b.block_date >= ? ORDER BY b.block_date, b.start_hour', [$uid, date('Y-m-d')])->fetchAll();
$title = 'Blocked Hours';
require '../includes/header.php';
?>
<h1 class="h3">Blocked hours</h1>
<?php require '../includes/manager_nav.php'; ?>
<?php if (!$courts): ?><p><a href="courts.php">Add a court</a> first.</p><?php else: ?>
<div class="card mb-4"><div class="card-body">
  <?php show_errors($errors); ?>
  <form method="post" class="row g-2"><?= csrf_field() ?>
    <label class="col-md-6">Court<select class="form-select" name="court_id"><?= options(court_choices($courts), input('court_id')) ?></select></label>
    <label class="col-md-6">Date<input class="form-control" type="date" name="block_date" min="<?= date('Y-m-d') ?>" value="<?= e(input('block_date', date('Y-m-d', strtotime('+1 day')))) ?>" required></label>
    <label class="col-6 col-md-3">From<select class="form-select" name="start_hour"><?= hour_options(0, 23, input('start_hour', '8')) ?></select></label>
    <label class="col-6 col-md-3">To<select class="form-select" name="end_hour"><?= hour_options(1, 24, input('end_hour', '12')) ?></select></label>
    <label class="col-md-3">Reason<select class="form-select" name="reason"><?= options(BLOCK_REASONS, input('reason')) ?></select></label>
    <label class="col-md-3">Note<input class="form-control" name="note" maxlength="200"></label>
    <div class="col-12"><button class="btn btn-primary">Block hours</button></div>
  </form>
</div></div>
<?php endif; ?>
<div class="card"><div class="table-responsive"><table class="table mb-0 align-middle">
  <?php foreach ($list as $b): ?>
  <tr>
    <td><?= e($b['court_name']) ?><br><small><?= e($b['venue_name']) ?></small></td>
    <td><?= date_label($b['block_date']) ?><br><small><?= time_range($b['start_hour'], $b['end_hour']) ?></small></td>
    <td><?= e($b['reason']) ?><br><small><?= e($b['note']) ?></small></td>
    <td class="text-end"><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="block_id" value="<?= (int) $b['block_id'] ?>">
      <button class="btn btn-sm btn-outline-danger" data-confirm="Reopen these hours?">Remove</button></form></td>
  </tr>
  <?php endforeach; ?>
  <?php if (!$list): ?><tr><td class="text-muted">No upcoming blocked hours.</td></tr><?php endif; ?>
</table></div></div>
<?php require '../includes/footer.php'; ?>
