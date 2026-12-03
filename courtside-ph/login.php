<?php
require 'includes/init.php';
$errors = [];
$email = strtolower(input('email'));
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = query('SELECT * FROM users WHERE email = ?', [$email])->fetch();
    if ($user && password_verify((string) ($_POST['password'] ?? ''), $user['password_hash'])) {
        log_in((int) $user['user_id']);
        redirect($user['role'] === 'manager' ? 'manager/index.php' : 'dashboard.php');
    }
    $errors[] = 'Incorrect email or password.';
}
$title = 'Log in';
require 'includes/header.php';
?>
<div class="row justify-content-center"><div class="col-md-6 col-lg-4"><div class="card"><div class="card-body p-4">
  <h1 class="h3">Log in</h1>
  <?php show_errors($errors); ?>
  <form method="post">
    <?= csrf_field() ?>
    <label class="form-label" for="email">Email</label>
    <input class="form-control mb-3" type="email" id="email" name="email" value="<?= e($email) ?>" required>
    <label class="form-label" for="password">Password</label>
    <input class="form-control mb-3" type="password" id="password" name="password" required>
    <button class="btn btn-primary w-100">Log in</button>
  </form>
  <p class="mt-3 mb-0">No account yet? <a href="register.php">Sign up</a></p>
</div></div></div></div>
<?php require 'includes/footer.php'; ?>
