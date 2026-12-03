<?php
require 'includes/init.php';
$sessions = query(
    "SELECT s.*, v.name AS venue_name, v.city FROM open_play_sessions s
     JOIN courts c ON c.court_id = s.court_id JOIN venues v ON v.venue_id = c.venue_id
     WHERE s.status = 'scheduled' AND s.session_date >= ?
     ORDER BY s.session_date, s.start_hour LIMIT 3",
    [date('Y-m-d')]
)->fetchAll();
$title = 'Home';
require 'includes/header.php';
?>
<section class="hero text-center mb-4">
  <h1 class="display-5">Your next pickleball game starts here</h1>
  <p class="lead">Discover venues, rent a court and join open play sessions.</p>
  <form class="row g-2 justify-content-center" action="venues.php">
    <div class="col-sm-5"><input class="form-control" name="location" placeholder="City or address" aria-label="City or address"></div>
    <div class="col-sm-auto"><button class="btn btn-lime w-100">Find courts</button></div>
  </form>
</section>
<?php if (HOME_VIDEO_ID !== ''): ?>
<section class="video-box mb-4" data-video="<?= e(HOME_VIDEO_ID) ?>">
  <div class="video-frame">
    <div id="home-video"></div>
    <!-- Pause or play -->
    <button type="button" class="video-cover" aria-label="Play or pause video" disabled></button>
  </div>
  <button type="button" class="btn btn-primary mt-2 video-toggle" disabled>Play</button>
</section>
<?php endif; ?>
<h2 class="h4">Upcoming open play</h2>
<div class="row g-3">
<?php foreach ($sessions as $s): ?>
  <div class="col-md-4"><div class="card h-100"><div class="card-body">
    <h3 class="h5"><?= e($s['title']) ?></h3>
    <p class="mb-2"><?= e($s['venue_name']) ?>, <?= e($s['city']) ?><br>
      <?= date_label($s['session_date']) ?><br><?= time_range($s['start_hour'], $s['end_hour']) ?></p>
    <a class="btn btn-primary btn-sm" href="session.php?id=<?= (int) $s['session_id'] ?>">View roster</a>
  </div></div></div>
<?php endforeach; ?>
<?php if (!$sessions): ?><p>No sessions scheduled yet.</p><?php endif; ?>
</div>
<?php require 'includes/footer.php'; ?>
