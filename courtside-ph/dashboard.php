<?php
require 'includes/init.php';
$user = require_role('player');
$uid = (int) $user['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $b = query("SELECT * FROM bookings WHERE booking_id = ? AND user_id = ? AND status = 'confirmed'",
        [(int) input('booking_id'), $uid])->fetch();
    if ($b && !has_started($b['booking_date'], (int) $b['start_hour'])) {
        cancel_booking((int) $b['booking_id']);
        flash('Booking cancelled.');
    } else {
        flash('That booking can no longer be cancelled.', 'warning');
    }
    redirect('dashboard.php');
}

$bookings = query(
    'SELECT b.booking_id AS id, b.reference_code, b.booking_date AS day, b.start_hour, b.end_hour, b.total_amount, b.status,
            v.name AS venue_name, c.name AS label
     FROM bookings b JOIN courts c ON c.court_id = b.court_id JOIN venues v ON v.venue_id = c.venue_id
     WHERE b.user_id = ? ORDER BY b.booking_date, b.start_hour', [$uid])->fetchAll();
$games = query(
    'SELECT r.registration_id AS id, r.reference_code, s.session_date AS day, s.start_hour, s.end_hour, r.total_amount, r.status,
            v.name AS venue_name, s.title AS label, s.session_id, r.slots_reserved
     FROM open_play_registrations r JOIN open_play_sessions s ON s.session_id = r.session_id
     JOIN courts c ON c.court_id = s.court_id JOIN venues v ON v.venue_id = c.venue_id
     WHERE r.user_id = ? ORDER BY s.session_date, s.start_hour', [$uid])->fetchAll();

$upcoming = ['booking' => [], 'openplay' => []];
$past = [];
foreach (['booking' => $bookings, 'openplay' => $games] as $type => $rows) {
    foreach ($rows as $row) {
        $row['type'] = $type;
        $active = in_array($row['status'], ['confirmed', 'joined'], true);
        // A game stays "upcoming" until it ends
        if ($active && !has_started($row['day'], (int) $row['end_hour'])) {
            $upcoming[$type][] = $row;
        } else {
            if ($active) $row['status'] = 'completed';
            $past[] = $row;
        }
    }
}
usort($past, fn($a, $b) => [$b['day'], $b['start_hour']] <=> [$a['day'], $a['start_hour']]);
$title = 'My Dashboard';
require 'includes/header.php';
?>
<h1 class="h3">Hello, <?= e($user['full_name']) ?></h1>
<?php foreach (['booking' => 'Upcoming court reservations', 'openplay' => 'Upcoming open play games'] as $type => $heading): ?>
<h2 class="h5 mt-4"><?= $heading ?></h2>
<div class="card"><div class="table-responsive"><table class="table mb-0 align-middle">
  <?php foreach ($upcoming[$type] as $r): ?>
  <tr>
    <td><strong><?= e($r['label']) ?></strong><br><small><?= e($r['venue_name']) ?></small></td>
    <td><?= date_label($r['day']) ?><br><small><?= time_range($r['start_hour'], $r['end_hour']) ?></small></td>
    <td><?= money($r['total_amount']) ?></td>
    <td class="text-end">
      <a class="btn btn-sm btn-outline-secondary" href="receipt.php?type=<?= $type ?>&id=<?= (int) $r['id'] ?>">Receipt</a>
      <?php if ($type === 'openplay'): ?>
        <a class="btn btn-sm btn-primary" href="session.php?id=<?= (int) $r['session_id'] ?>">Manage</a>
      <?php elseif (!has_started($r['day'], (int) $r['start_hour'])): ?>
        <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= (int) $r['id'] ?>">
          <button class="btn btn-sm btn-outline-danger" data-confirm="Cancel this booking?">Cancel</button></form>
      <?php endif; ?>
    </td>
  </tr>
  <?php endforeach; ?>
  <?php if (!$upcoming[$type]): ?><tr><td class="text-muted">Nothing upcoming.</td></tr><?php endif; ?>
</table></div></div>
<?php endforeach; ?>
<h2 class="h5 mt-4">Past activity</h2>
<div class="card"><div class="table-responsive"><table class="table mb-0 align-middle">
  <?php foreach ($past as $r): ?>
  <tr>
    <td><?= e($r['reference_code']) ?></td>
    <td><?= e($r['label']) ?><br><small><?= e($r['venue_name']) ?></small></td>
    <td><?= date_label($r['day']) ?></td>
    <td><span class="badge bg-secondary"><?= e(ucfirst($r['status'])) ?></span></td>
    <td class="text-end"><a href="receipt.php?type=<?= $r['type'] ?>&id=<?= (int) $r['id'] ?>">Receipt</a></td>
  </tr>
  <?php endforeach; ?>
  <?php if (!$past): ?><tr><td class="text-muted">No past activity yet.</td></tr><?php endif; ?>
</table></div></div>
<?php require 'includes/footer.php'; ?>
