<?php
require 'includes/init.php';
$user = require_login();
$type = input('type') === 'openplay' ? 'openplay' : 'booking';
if ($type === 'booking') {
    $sql = 'SELECT b.reference_code, b.status, b.total_amount, b.created_at, b.user_id, b.booking_date AS day, b.start_hour, b.end_hour,
                   c.name AS item, c.hourly_rate, v.name AS venue_name, v.address, v.city, v.owner_id, u.full_name
            FROM bookings b JOIN courts c ON c.court_id = b.court_id JOIN venues v ON v.venue_id = c.venue_id
            JOIN users u ON u.user_id = b.user_id WHERE b.booking_id = ?';
} else {
    $sql = 'SELECT r.reference_code, r.status, r.total_amount, r.created_at, r.user_id, s.session_date AS day, s.start_hour, s.end_hour,
                   s.title AS item, r.slots_reserved, v.name AS venue_name, v.address, v.city, v.owner_id, u.full_name
            FROM open_play_registrations r JOIN open_play_sessions s ON s.session_id = r.session_id
            JOIN courts c ON c.court_id = s.court_id JOIN venues v ON v.venue_id = c.venue_id
            JOIN users u ON u.user_id = r.user_id WHERE r.registration_id = ?';
}
$r = query($sql, [(int) input('id')])->fetch();
// Only the player or the venue owner may see a receipt
if (!$r || ($r['user_id'] != $user['user_id'] && $r['owner_id'] != $user['user_id'])) {
    not_found('Receipt not found.');
}
$title = 'Receipt ' . $r['reference_code'];
require 'includes/header.php';
?>
<div class="card receipt"><div class="card-body p-4">
  <h1 class="h4"><?= APP_NAME ?> Receipt</h1>
  <p class="text-muted"><?= e($r['reference_code']) ?> &middot; issued <?= e(date('M j, Y g:i A', strtotime($r['created_at']))) ?></p>
  <table class="table">
    <tr><th>Customer</th><td><?= e($r['full_name']) ?></td></tr>
    <tr><th>Venue</th><td><?= e($r['venue_name']) ?><br><small><?= e($r['address']) ?>, <?= e($r['city']) ?></small></td></tr>
    <tr><th><?= $type === 'booking' ? 'Court' : 'Open play' ?></th><td><?= e($r['item']) ?></td></tr>
    <tr><th>Schedule</th><td><?= date_label($r['day']) ?><br><?= time_range($r['start_hour'], $r['end_hour']) ?></td></tr>
    <tr><th>Quantity</th><td><?= $type === 'booking' ? ($r['end_hour'] - $r['start_hour']) . ' hour(s)' : (int) $r['slots_reserved'] . ' slot(s)' ?></td></tr>
    <tr><th>Status</th><td><?= e(ucfirst($r['status'])) ?></td></tr>
    <tr><th>Amount</th><td><strong><?= money($r['total_amount']) ?></strong> (payable at the venue)</td></tr>
  </table>
  <button class="btn btn-primary no-print" onclick="window.print()">Print receipt</button>
</div></div>
<?php require 'includes/footer.php'; ?>
