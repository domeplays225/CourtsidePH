<?php
require 'includes/init.php';
$user = require_role('player');
$court = query(
    'SELECT c.*, v.name AS venue_name, v.open_hour, v.close_hour FROM courts c
     JOIN venues v ON v.venue_id = c.venue_id WHERE c.court_id = ? AND c.is_active = 1',
    [(int) input('court_id')]
)->fetch() ?: not_found('Court not found.');
$date = input('date');
$hours = array_values(array_unique(array_map('intval', (array) ($_REQUEST['hours'] ?? []))));
sort($hours);
$back = 'venue.php?id=' . (int) $court['venue_id'] . '&date=' . urlencode($date);

if (!$hours || end($hours) - $hours[0] + 1 !== count($hours)) {
    flash('Select one or more back-to-back hours.', 'warning');
    redirect($back);
}
$start = $hours[0];
$end = end($hours) + 1;
if ($error = check_period($court, $date, $start, $end)) {
    flash($error, 'warning');
    redirect($back);
}
$total = count($hours) * $court['hourly_rate'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = 0;
    $error = transaction(function () use ($user, $court, $date, $start, $end, $total, &$id) {
        query('INSERT INTO bookings (reference_code, user_id, court_id, booking_date, start_hour, end_hour, total_amount)
               VALUES (?, ?, ?, ?, ?, ?, ?)',
            [reference_code('CR'), $user['user_id'], $court['court_id'], $date, $start, $end, $total]);
        $id = (int) db()->lastInsertId();
        reserve_slots((int) $court['court_id'], $date, $start, $end, 'booking_id', $id);
    });
    if ($error) {
        flash($error, 'danger');
        redirect($back);
    }
    flash('Booking confirmed!');
    redirect('receipt.php?type=booking&id=' . $id);
}
$title = 'Confirm booking';
require 'includes/header.php';
?>
<div class="card receipt"><div class="card-body p-4">
  <h1 class="h3">Confirm your booking</h1>
  <table class="table">
    <tr><th>Venue</th><td><?= e($court['venue_name']) ?></td></tr>
    <tr><th>Court</th><td><?= e($court['name']) ?> (<?= e($court['court_type']) ?>)</td></tr>
    <tr><th>Date</th><td><?= date_label($date) ?></td></tr>
    <tr><th>Time</th><td><?= time_range($start, $end) ?></td></tr>
    <tr><th>Total</th><td><strong><?= money($total) ?></strong> (pay at the venue)</td></tr>
  </table>
  <form method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="court_id" value="<?= (int) $court['court_id'] ?>">
    <input type="hidden" name="date" value="<?= e($date) ?>">
    <?php foreach ($hours as $h): ?><input type="hidden" name="hours[]" value="<?= $h ?>"><?php endforeach; ?>
    <button class="btn btn-primary">Confirm booking</button>
    <a class="btn btn-link" href="<?= e($back) ?>">Back</a>
  </form>
</div></div>
<?php require 'includes/footer.php'; ?>
