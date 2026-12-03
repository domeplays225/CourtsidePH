<?php
require 'includes/init.php';
$errors = [];
$name = input('full_name');
$email = strtolower(input('email'));
$role = input('role', 'player');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = (string) ($_POST['password'] ?? '');
    if ($name === '' || mb_strlen($name) > 100) $errors[] = 'Enter your name (up to 100 characters).';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) $errors[] = 'Enter a valid email address.';
    if (strlen($password) < 8) $errors[] = 'Password must be at least 8 characters.';
    if ($password !== ($_POST['confirm'] ?? '')) $errors[] = 'Passwords do not match.';
    if (!in_array($role, ['player', 'manager'], true)) $errors[] = 'Choose an account type.';
    if (!$errors && query('SELECT 1 FROM users WHERE email = ?', [$email])->fetch()) {
        $errors[] = 'That email is already registered.';
    }
    if (!$errors) {
        query('INSERT INTO users (full_name, email, password_hash, role) VALUES (?, ?, ?, ?)',
            [$name, $email, password_hash($password, PASSWORD_DEFAULT), $role]);
        log_in((int) db()->lastInsertId());
        flash('Welcome to ' . APP_NAME . '!');
        redirect($role === 'manager' ? 'manager/venues.php' : 'profile.php');
    }
}
$title = 'Sign up';
require 'includes/header.php';
?>
<div class="row justify-content-center"><div class="col-md-6 col-lg-5"><div class="card"><div class="card-body p-4">
  <h1 class="h3">Create an account</h1>
  <?php show_errors($errors); ?>
  <form method="post">
    <?= csrf_field() ?>
    <label class="form-label" for="full_name">Full name</label>
    <input class="form-control mb-3" id="full_name" name="full_name" maxlength="100" value="<?= e($name) ?>" required>
    <label class="form-label" for="email">Email</label>
    <input class="form-control mb-3" type="email" id="email" name="email" value="<?= e($email) ?>" required>
    <label class="form-label" for="password">Password</label>
    <input class="form-control mb-3" type="password" id="password" name="password" minlength="8" required>
    <label class="form-label" for="confirm">Confirm password</label>
    <input class="form-control mb-3" type="password" id="confirm" name="confirm" minlength="8" required>
    <label class="form-label" for="role">I am a</label>
    <select class="form-select mb-3" id="role" name="role">
      <?= options(['player' => 'Player', 'manager' => 'Court Owner / Venue Manager'], $role) ?>
    </select>
    <button class="btn btn-primary w-100">Sign up</button>
  </form>
</div></div></div></div>
<?php require 'includes/footer.php'; ?>
