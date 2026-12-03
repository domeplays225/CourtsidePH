<?php
require 'includes/init.php';
$user = require_login();
$id = (int) $user['user_id'];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = input('full_name');
    $skill = input('skill_level');
    $avatar = $user['avatar'];
    if ($name === '' || mb_strlen($name) > 100) $errors[] = 'Enter your name (up to 100 characters).';
    if (!in_array($skill, SKILL_LEVELS, true)) $errors[] = 'Choose a skill level.';

    $file = $_FILES['avatar'] ?? null;
    if (!$errors && $file && $file['error'] !== UPLOAD_ERR_NO_FILE) {
        $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
        $info = $file['error'] === UPLOAD_ERR_OK ? @getimagesize($file['tmp_name']) : false;
        if (!$info || !isset($types[$info[2]]) || $file['size'] > 2 * 1024 * 1024) {
            $errors[] = 'Avatar must be a JPG, PNG or WEBP image up to 2 MB.';
        } else {
            $new = bin2hex(random_bytes(12)) . '.' . $types[$info[2]];
            if (move_uploaded_file($file['tmp_name'], __DIR__ . '/uploads/avatars/' . $new)) {
                $avatar = $new;
            } else {
                $errors[] = 'The image could not be saved.';
            }
        }
    }
    if (!$errors) {
        $error = transaction(function () use ($id, $name, $skill, $avatar) {
            query('UPDATE users SET full_name = ?, skill_level = ?, avatar = ? WHERE user_id = ?', [$name, $skill, $avatar, $id]);
            query('DELETE FROM user_sports WHERE user_id = ?', [$id]);
            foreach ((array) ($_POST['sports'] ?? []) as $sport) {
                query('INSERT INTO user_sports (user_id, sport_id) VALUES (?, ?)', [$id, (int) $sport]);
            }
        });
        if ($error === null) {
            flash('Profile saved.');
            redirect('profile.php');
        }
        $errors[] = $error;
    }
}
$sports = query('SELECT * FROM sports ORDER BY name')->fetchAll();
$mine = query('SELECT sport_id FROM user_sports WHERE user_id = ?', [$id])->fetchAll(PDO::FETCH_COLUMN);
$title = 'Profile';
require 'includes/header.php';
?>
<div class="row justify-content-center"><div class="col-md-7"><div class="card"><div class="card-body p-4">
  <div class="text-center mb-3">
    <?php if ($user['avatar']): ?>
      <img class="avatar" src="<?= url('uploads/avatars/' . e($user['avatar'])) ?>" alt="Your avatar">
    <?php else: ?>
      <span class="avatar"><?= e(mb_strtoupper(mb_substr($user['full_name'], 0, 1))) ?></span>
    <?php endif; ?>
    <h1 class="h3 mt-2 mb-0"><?= e($user['full_name']) ?></h1>
    <p class="text-muted"><?= e($user['email']) ?> &middot; <?= $user['role'] === 'manager' ? 'Venue Manager' : 'Player' ?></p>
  </div>
  <?php show_errors($errors); ?>
  <form method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <label class="form-label" for="full_name">Full name</label>
    <input class="form-control mb-3" id="full_name" name="full_name" maxlength="100" value="<?= e($user['full_name']) ?>" required>
    <label class="form-label" for="skill_level">Skill level</label>
    <select class="form-select mb-3" id="skill_level" name="skill_level"><?= options(SKILL_LEVELS, $user['skill_level']) ?></select>
    <p class="form-label">Preferred sports</p>
    <div class="mb-3">
    <?php foreach ($sports as $s): ?>
      <label class="form-check form-check-inline">
        <input class="form-check-input" type="checkbox" name="sports[]" value="<?= (int) $s['sport_id'] ?>" <?= in_array($s['sport_id'], $mine) ? 'checked' : '' ?>>
        <?= e($s['name']) ?>
      </label>
    <?php endforeach; ?>
    </div>
    <label class="form-label" for="avatar">Avatar</label>
    <input class="form-control mb-3" type="file" id="avatar" name="avatar" accept="image/jpeg,image/png,image/webp">
    <button class="btn btn-primary">Save profile</button>
  </form>
</div></div></div></div>
<?php require 'includes/footer.php'; ?>
