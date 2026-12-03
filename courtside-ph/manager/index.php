<?php
require '../includes/init.php';
$user = require_role('manager');
$uid = (int) $user['user_id'];
$join = 'FROM bookings b JOIN courts c ON c.court_id = b.court_id JOIN venues v ON v.venue_id = c.venue_id
         JOIN users u ON u.user_id = b.user_id WHERE v.owner_id = ?';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $b = query("SELECT b.* $join AND b.booking_id = ? AND b.status = 'confirmed'", [$uid, (int) input('booking_id')])->fetch();
    if ($b && !has_started($b['booking_date'], (int) $b['start_hour'])) {
        cancel_booking((int) $b['booking_id']);
        flash('Booking cancelled.');
    }
    redirect('manager/index.php');
}

$date = input('date');
$sql = "SELECT b.*, c.name AS court_name, v.name AS venue_name, u.full_name $join";
$params = [$uid];
if (valid_date($date)) { $sql .= ' AND b.booking_date = ?'; $params[] = $date; }
$bookings = query("$sql ORDER BY b.booking_date DESC, b.start_hour", $params)->fetchAll();
$stats = query(
    "SELECT COUNT(*) AS total, COALESCE(SUM(b.total_amount), 0) AS revenue $join AND b.status = 'confirmed' AND b.booking_date >= ?",
    [$uid, date('Y-m-d')])->fetch();
$sessions = query(
    "SELECT COUNT(*) FROM open_play_sessions s JOIN courts c ON c.court_id = s.court_id JOIN venues v ON v.venue_id = c.venue_id
     WHERE v.owner_id = ? AND s.status = 'scheduled' AND s.session_date >= ?", [$uid, date('Y-m-d')])->fetchColumn();
$title = 'Manager Dashboard';
require '../includes/header.php';
?>
<h1 class="h3">Manager dashboard</h1>
<?php require '../includes/manager_nav.php'; ?>
<div class="row g-3 mb-4">
  <?php foreach (['Bookings from today' => $stats['total'], 'Expected rental income' => money($stats['revenue']), 'Upcoming open plays' => $sessions] as $label => $value): ?>
  <div class="col-md-4"><div class="card"><div class="card-body"><div class="stat"><?= e($value) ?></div><?= $label ?></div></div></div>
  <?php endforeach; ?>
</div>
<form class="row g-2 mb-3">
  <div class="col-auto"><input class="form-control" type="date" name="date" value="<?= e($date) ?>" aria-label="Booking date" data-autosubmit></div>
  <div class="col-auto"><a class="btn btn-link" href="index.php">Show all</a></div>
</form>
<div class="card"><div class="table-responsive"><table class="table mb-0 align-middle">
  <thead><tr><th>Player</th><th>Court</th><th>Schedule</th><th>Amount</th><th>Status</th><th></th></tr></thead>
  <?php foreach ($bookings as $b): ?>
  <tr>
    <td><?= e($b['full_name']) ?></td>
    <td><?= e($b['court_name']) ?><br><small><?= e($b['venue_name']) ?></small></td>
    <td><?= date_label($b['booking_date']) ?><br><small><?= time_range($b['start_hour'], $b['end_hour']) ?></small></td>
    <td><?= money($b['total_amount']) ?></td>
    <td><?= e(ucfirst($b['status'])) ?></td>
    <td class="text-end text-nowrap">
      <a class="btn btn-sm btn-outline-secondary" href="<?= url('receipt.php?type=booking&id=' . (int) $b['booking_id']) ?>">Receipt</a>
      <?php if ($b['status'] === 'confirmed' && !has_started($b['booking_date'], (int) $b['start_hour'])): ?>
      <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="booking_id" value="<?= (int) $b['booking_id'] ?>">
        <button class="btn btn-sm btn-outline-danger" data-confirm="Cancel this player's booking?">Cancel</button></form>
      <?php endif; ?>
    </td>
  </tr>
  <?php endforeach; ?>
  <?php if (!$bookings): ?><tr><td colspan="6" class="text-muted">No bookings found.</td></tr><?php endif; ?>
</table></div></div>
<?php require '../includes/footer.php'; ?>
