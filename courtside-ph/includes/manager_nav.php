<ul class="nav nav-pills manager-tabs">
<?php
// file name => [label, Bootstrap icon]
$tabs = [
    'index.php'    => ['Bookings', 'journal-check'],
    'venues.php'   => ['Venues', 'building'],
    'courts.php'   => ['Court Rentals', 'grid-1x2'],
    'sessions.php' => ['Open Play', 'people'],
    'blocks.php'   => ['Blocked Hours', 'slash-circle'],
];
foreach ($tabs as $file => [$label, $icon]): ?>
  <li class="nav-item">
    <a class="nav-link <?= basename($_SERVER['SCRIPT_NAME']) === $file ? 'active' : '' ?>" href="<?= url('manager/' . $file) ?>"><i class="bi bi-<?= $icon ?>" aria-hidden="true"></i> <?= $label ?></a>
  </li>
<?php endforeach; ?>
</ul>
