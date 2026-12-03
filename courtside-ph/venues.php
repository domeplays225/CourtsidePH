<?php
require 'includes/init.php';
$name = input('name');
$location = input('location');

$venues = query(
    'SELECT v.*, COUNT(c.court_id) AS court_count, MIN(c.hourly_rate) AS min_rate
     FROM venues v LEFT JOIN courts c ON c.venue_id = v.venue_id AND c.is_active = 1
     WHERE (v.name LIKE ? OR EXISTS (SELECT 1 FROM courts x WHERE x.venue_id = v.venue_id AND x.is_active = 1 AND x.name LIKE ?))
       AND (v.city LIKE ? OR v.address LIKE ?)
     GROUP BY v.venue_id ORDER BY v.name',
    ["%$name%", "%$name%", "%$location%", "%$location%"]
)->fetchAll();
$title = 'Venues';
require 'includes/header.php';
?>
<h1 class="h3">Find a venue</h1>
<form class="row g-2 mb-4">
  <div class="col-md-5"><input class="form-control" name="name" placeholder="Venue or court name" value="<?= e($name) ?>"></div>
  <div class="col-md-5"><input class="form-control" name="location" placeholder="City or address" value="<?= e($location) ?>"></div>
  <div class="col-md-2"><button class="btn btn-primary w-100">Search</button></div>
</form>
<div class="row g-3">
<?php foreach ($venues as $v): ?>
  <div class="col-md-6 col-lg-4"><div class="card h-100"><div class="card-body d-flex flex-column">
    <h2 class="h5"><?= e($v['name']) ?></h2>
    <p class="text-muted mb-1"><?= e($v['address']) ?>, <?= e($v['city']) ?></p>
    <p><?= e($v['description']) ?></p>
    <p class="mt-auto"><?= (int) $v['court_count'] ?> court(s)<?= $v['min_rate'] !== null ? ' &middot; from ' . money($v['min_rate']) . '/hr' : '' ?></p>
    <a class="btn btn-primary" href="venue.php?id=<?= (int) $v['venue_id'] ?>">See availability</a>
  </div></div></div>
<?php endforeach; ?>
<?php if (!$venues): ?><p>No venues match your search.</p><?php endif; ?>
</div>
<?php require 'includes/footer.php'; ?>
