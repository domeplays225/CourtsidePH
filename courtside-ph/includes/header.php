<?php $user = current_user(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title ?? 'Home') ?> | <?= APP_NAME ?></title>
  <link rel="icon" type="image/png" href="<?= asset('assets/img/favicon.png') ?>">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="<?= asset('assets/css/style.css') ?>">
</head>
<body class="d-flex flex-column min-vh-100">
<nav class="navbar navbar-expand-lg navbar-dark site-nav">
  <div class="container">
    <a class="navbar-brand" href="<?= url('index.php') ?>"><img class="brand-logo" src="<?= asset('assets/img/logo.png') ?>" alt=""> <?= APP_NAME ?></a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu" aria-label="Menu">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="menu">
      <ul class="navbar-nav main-tabs ms-auto">
        <li class="nav-item"><a class="nav-link" href="<?= url('venues.php') ?>"><i class="bi bi-geo-alt" aria-hidden="true"></i> Venues</a></li>
        <li class="nav-item"><a class="nav-link" href="<?= url('openplay.php') ?>"><i class="bi bi-people" aria-hidden="true"></i> Open Play</a></li>
        <?php if ($user && $user['role'] === 'player'): ?>
          <li class="nav-item"><a class="nav-link" href="<?= url('dashboard.php') ?>"><i class="bi bi-calendar-check" aria-hidden="true"></i> My Dashboard</a></li>
        <?php elseif ($user): ?>
          <li class="nav-item"><a class="nav-link" href="<?= url('manager/index.php') ?>"><i class="bi bi-speedometer2" aria-hidden="true"></i> Manager Dashboard</a></li>
        <?php endif; ?>
        <?php if ($user): ?>
          <li class="nav-item"><a class="nav-link" href="<?= url('profile.php') ?>"><i class="bi bi-person-circle" aria-hidden="true"></i> Profile</a></li>
          <li class="nav-item">
            <form method="post" action="<?= url('logout.php') ?>">
              <?= csrf_field() ?><button class="btn btn-link nav-link"><i class="bi bi-box-arrow-right" aria-hidden="true"></i> Log out</button>
            </form>
          </li>
        <?php else: ?>
          <li class="nav-item"><a class="nav-link" href="<?= url('login.php') ?>"><i class="bi bi-box-arrow-in-right" aria-hidden="true"></i> Log in</a></li>
          <li class="nav-item"><a class="btn btn-lime" href="<?= url('register.php') ?>"><i class="bi bi-person-plus" aria-hidden="true"></i> Sign up</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>
<main class="container py-4 flex-grow-1">
<?php foreach ($_SESSION['flash'] ?? [] as [$flashType, $flashText]): ?>
  <div class="alert alert-<?= e($flashType) ?>"><?= e($flashText) ?></div>
<?php endforeach; unset($_SESSION['flash']); ?>
