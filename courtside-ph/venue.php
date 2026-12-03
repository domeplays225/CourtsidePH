<?php
require 'includes/init.php';
$venue = query('SELECT * FROM venues WHERE venue_id = ?', [(int) input('id')])->fetch() ?: not_found('Venue not found.');
$date = input('date', date('Y-m-d'));
if (!valid_date($date) || $date < date('Y-m-d')) $date = date('Y-m-d');
$courts = query('SELECT * FROM courts WHERE venue_id = ? AND is_active = 1 ORDER BY name', [$venue['venue_id']])->fetchAll();
$taken = [];
$rows = query(
    'SELECT s.court_id, s.slot_hour, s.booking_id, s.session_id FROM court_slots s
     JOIN courts c ON c.court_id = s.court_id WHERE c.venue_id = ? AND s.slot_date = ?',
    [$venue['venue_id'], $date]
);
foreach ($rows as $r) {
    $taken[$r['court_id']][$r['slot_hour']] = $r['session_id'] ? 'Open play' : ($r['booking_id'] ? 'Booked' : 'Closed');
}
$user = current_user();
$title = $venue['name'];
require 'includes/header.php';
?>
<h1 class="h3 mb-1"><?= e($venue['name']) ?></h1>
<p class="text-muted"><?= e($venue['address']) ?>, <?= e($venue['city']) ?> &middot; <?= time_range($venue['open_hour'], $venue['close_hour']) ?></p>
<form class="row g-2 align-items-center mb-4">
  <input type="hidden" name="id" value="<?= (int) $venue['venue_id'] ?>">
  <label class="col-auto col-form-label" for="date">Date</label>
  <div class="col-auto"><input class="form-control" type="date" id="date" name="date" value="<?= e($date) ?>"
       min="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d', strtotime('+90 days')) ?>" data-autosubmit></div>
  <div class="col-auto"><button class="btn btn-outline-secondary">Show</button></div>
</form>
<?php foreach ($courts as $c): ?>
<div class="card mb-3"><div class="card-body">
  <h2 class="h5"><?= e($c['name']) ?> <span class="badge bg-secondary"><?= e($c['court_type']) ?></span>
    <small class="text-muted"><?= money($c['hourly_rate']) ?>/hr</small></h2>
  <form class="booking-form" action="book.php" data-rate="<?= e($c['hourly_rate']) ?>">
    <input type="hidden" name="court_id" value="<?= (int) $c['court_id'] ?>">
    <input type="hidden" name="date" value="<?= e($date) ?>">
    <div class="slot-grid mb-3">
    <?php for ($h = (int) $venue['open_hour']; $h < $venue['close_hour']; $h++): ?>
      <?php $status = $taken[$c['court_id']][$h] ?? (has_started($date, $h) ? 'Past' : null); ?>
      <?php if ($status): ?>
        <span class="slot-taken"><?= hour_label($h) ?><br><small><?= $status ?></small></span>
      <?php else: ?>
        <input type="checkbox" class="btn-check" name="hours[]" value="<?= $h ?>" id="s<?= $c['court_id'] ?>-<?= $h ?>" autocomplete="off">
        <label class="btn btn-outline-success btn-sm py-2" for="s<?= $c['court_id'] ?>-<?= $h ?>"><?= hour_label($h) ?><br><small>Available</small></label>
      <?php endif; ?>
    <?php endfor; ?>
    </div>
    <?php if ($user && $user['role'] === 'manager'): ?>
      <p class="text-muted mb-0">Log in with a player account to book.</p>
    <?php else: ?>
      <button type="submit" class="btn btn-primary">Continue</button> <span class="summary ms-2"></span>
    <?php endif; ?>
  </form>
</div></div>
<?php endforeach; ?>
<?php if (!$courts): ?><p>This venue has no courts available yet.</p><?php endif; ?>
<?php require 'includes/footer.php'; ?>
