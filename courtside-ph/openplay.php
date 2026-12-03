<?php
require 'includes/init.php';
$venueId = (int) input('venue');
$date = input('date');
$group = input('group') === 'venue' ? 'venue' : 'date';
$sql = "SELECT s.*, v.name AS venue_name, v.city, c.name AS court_name,
          (SELECT COALESCE(SUM(r.slots_reserved), 0) FROM open_play_registrations r
           WHERE r.session_id = s.session_id AND r.status = 'joined') AS taken
        FROM open_play_sessions s
        JOIN courts c ON c.court_id = s.court_id JOIN venues v ON v.venue_id = c.venue_id
        WHERE s.status = 'scheduled' AND s.session_date >= ?";
$params = [date('Y-m-d')];
if ($venueId) { $sql .= ' AND v.venue_id = ?'; $params[] = $venueId; }
if (valid_date($date)) { $sql .= ' AND s.session_date = ?'; $params[] = $date; }
$sql .= $group === 'venue' ? ' ORDER BY v.name, s.session_date, s.start_hour' : ' ORDER BY s.session_date, s.start_hour';
$groups = [];
foreach (query($sql, $params) as $s) {
    if (has_started($s['session_date'], (int) $s['start_hour'])) continue;
    $groups[$group === 'venue' ? $s['venue_name'] : date_label($s['session_date'])][] = $s;
}
$venues = query('SELECT venue_id, name FROM venues ORDER BY name')->fetchAll(PDO::FETCH_KEY_PAIR);
$venueOptions = '<option value="0">All venues</option>';
foreach ($venues as $vid => $vname) {
    $venueOptions .= '<option value="' . (int) $vid . '"' . ($vid === $venueId ? ' selected' : '') . '>' . e($vname) . '</option>';
}
$title = 'Open Play';
require 'includes/header.php';
?>
<h1 class="h3">Open play sessions</h1>
<form class="row g-2 mb-4">
  <div class="col-md-4"><select class="form-select" name="venue" aria-label="Venue"><?= $venueOptions ?></select></div>
  <div class="col-md-3"><input class="form-control" type="date" name="date" value="<?= e($date) ?>" aria-label="Date"></div>
  <div class="col-md-3"><select class="form-select" name="group" aria-label="Group by">
    <option value="date">Group by date</option><option value="venue" <?= $group === 'venue' ? 'selected' : '' ?>>Group by venue</option></select></div>
  <div class="col-md-2"><button class="btn btn-primary w-100">Filter</button></div>
</form>
<?php foreach ($groups as $heading => $list): ?>
  <h2 class="h5 mt-4"><?= e($heading) ?></h2>
  <div class="row g-3">
  <?php foreach ($list as $s): $left = $s['max_slots'] - $s['taken']; ?>
    <div class="col-md-6 col-lg-4"><div class="card h-100"><div class="card-body">
      <h3 class="h5"><?= e($s['title']) ?></h3>
      <p class="mb-2"><?= e($s['venue_name']) ?> &middot; <?= e($s['court_name']) ?><br>
        <?= date_label($s['session_date']) ?><br><?= time_range($s['start_hour'], $s['end_hour']) ?><br>
        <?= e($s['skill_level']) ?> &middot; <?= money($s['fee_per_slot']) ?>/slot</p>
      <p><span class="badge <?= $left > 0 ? 'bg-success' : 'bg-danger' ?>"><?= $left > 0 ? "$left of {$s['max_slots']} slots open" : 'Full' ?></span></p>
      <a class="btn btn-primary btn-sm" href="session.php?id=<?= (int) $s['session_id'] ?>">View and join</a>
    </div></div></div>
  <?php endforeach; ?>
  </div>
<?php endforeach; ?>
<?php if (!$groups): ?><p>No upcoming sessions match your filters.</p><?php endif; ?>
<?php require 'includes/footer.php'; ?>
