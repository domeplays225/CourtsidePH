<?php
require 'includes/init.php';
$id = (int) input('id');
$sql = 'SELECT s.*, c.name AS court_name, v.name AS venue_name, v.city, v.owner_id
        FROM open_play_sessions s JOIN courts c ON c.court_id = s.court_id
        JOIN venues v ON v.venue_id = c.venue_id WHERE s.session_id = ?';
$session = query($sql, [$id])->fetch() ?: not_found('Session not found.');
$user = current_user();
$closed = $session['status'] !== 'scheduled' || has_started($session['session_date'], (int) $session['start_hour']);

function my_registration(int $sessionId, int $userId): ?array
{
    return query("SELECT * FROM open_play_registrations WHERE session_id = ? AND user_id = ? AND status = 'joined'",
        [$sessionId, $userId])->fetch() ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = require_role('player');
    $uid = (int) $user['user_id'];
    $action = input('action');
    $regId = 0;
    $error = transaction(function () use ($id, $uid, $action, &$regId) {
        // Lock the session row so two players cannot take the last slot at once
        $s = query('SELECT * FROM open_play_sessions WHERE session_id = ? FOR UPDATE', [$id])->fetch();
        if ($s['status'] !== 'scheduled' || has_started($s['session_date'], (int) $s['start_hour'])) {
            throw new RuntimeException('This session is closed.');
        }
        $mine = my_registration($id, $uid);
        if ($action === 'leave') {
            if (!$mine) throw new RuntimeException('You have not joined this session.');
            query("UPDATE open_play_registrations SET status = 'left' WHERE registration_id = ?", [$mine['registration_id']]);
            return;
        }
        if ($mine) throw new RuntimeException('You already joined. Leave first to change your slots.');
        $slots = (int) input('slots');
        $guests = array_values(array_filter(array_map(
            fn($g) => is_string($g) ? mb_substr(trim($g), 0, 100) : '', (array) ($_POST['guests'] ?? [])
        ), 'strlen'));
        if ($slots < 1 || $slots > 4) throw new RuntimeException('You can reserve 1 to 4 slots.');
        if (count($guests) !== $slots - 1) throw new RuntimeException('Enter a name for each extra player.');
        if ($slots > $s['max_slots'] - slots_taken($id)) throw new RuntimeException('Not enough slots left.');
        query('INSERT INTO open_play_registrations (reference_code, session_id, user_id, slots_reserved, total_amount)
               VALUES (?, ?, ?, ?, ?)', [reference_code('OP'), $id, $uid, $slots, $slots * $s['fee_per_slot']]);
        $regId = (int) db()->lastInsertId();
        foreach ($guests as $guest) {
            query('INSERT INTO registration_guests (registration_id, guest_name) VALUES (?, ?)', [$regId, $guest]);
        }
    });
    if ($error) {
        flash($error, 'danger');
    } else {
        flash($action === 'leave' ? 'You left the session.' : 'You are in! See you on the court.');
        if ($regId) redirect('receipt.php?type=openplay&id=' . $regId);
    }
    redirect('session.php?id=' . $id);
}

$roster = [];
$regs = query(
    "SELECT r.registration_id, u.full_name, u.skill_level FROM open_play_registrations r
     JOIN users u ON u.user_id = r.user_id WHERE r.session_id = ? AND r.status = 'joined'
     ORDER BY r.registration_id", [$id])->fetchAll();
foreach ($regs as $r) {
    $roster[] = [$r['full_name'], $r['skill_level']];
    foreach (query('SELECT guest_name FROM registration_guests WHERE registration_id = ? ORDER BY guest_id', [$r['registration_id']]) as $g) {
        $roster[] = [$g['guest_name'], 'Guest of ' . $r['full_name']];
    }
}
$left = $session['max_slots'] - count($roster);
$mine = $user ? my_registration($id, (int) $user['user_id']) : null;
$title = $session['title'];
require 'includes/header.php';
?>
<div class="row g-4">
  <div class="col-lg-6"><div class="card"><div class="card-body">
    <h1 class="h3"><?= e($session['title']) ?></h1>
    <p><?= e($session['venue_name']) ?>, <?= e($session['city']) ?> &middot; <?= e($session['court_name']) ?><br>
      <?= date_label($session['session_date']) ?>, <?= time_range($session['start_hour'], $session['end_hour']) ?><br>
      <?= e($session['skill_level']) ?> &middot; <?= money($session['fee_per_slot']) ?> per slot</p>
    <p><?= e($session['description']) ?></p>
    <p><span class="badge bg-success"><?= max(0, $left) ?> of <?= (int) $session['max_slots'] ?> slots available</span></p>
    <?php if ($closed): ?>
      <div class="alert alert-secondary"><?= $session['status'] === 'cancelled' ? 'This session was cancelled.' : 'Registration is closed.' ?></div>
    <?php elseif (!$user): ?>
      <a class="btn btn-primary" href="login.php">Log in to join</a>
    <?php elseif ($user['role'] !== 'player'): ?>
      <p class="text-muted">Only player accounts can join.</p>
    <?php elseif ($mine): ?>
      <p>You reserved <strong><?= (int) $mine['slots_reserved'] ?></strong> slot(s).
        <a href="receipt.php?type=openplay&id=<?= (int) $mine['registration_id'] ?>">View receipt</a></p>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="leave">
        <button class="btn btn-outline-danger" data-confirm="Leave this session?">Leave session</button></form>
    <?php elseif ($left > 0): ?>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="join">
        <label class="form-label" for="slots">Number of slots</label>
        <select class="form-select mb-2" id="slots" name="slots">
          <?php for ($i = 1; $i <= min(4, $left); $i++): ?><option><?= $i ?></option><?php endfor; ?>
        </select>
        <div id="guests"></div>
        <button class="btn btn-primary">Join session</button>
      </form>
    <?php else: ?>
      <div class="alert alert-warning">This session is full.</div>
    <?php endif; ?>
  </div></div></div>
  <div class="col-lg-6"><div class="card"><div class="card-body">
    <h2 class="h5">Registered players (<?= count($roster) ?>)</h2>
    <ol class="list-group list-group-numbered">
    <?php foreach ($roster as [$name, $info]): ?>
      <li class="list-group-item"><?= e($name) ?> <small class="text-muted">&middot; <?= e($info) ?></small></li>
    <?php endforeach; ?>
    </ol>
    <?php if (!$roster): ?><p class="text-muted mb-0">Be the first to join.</p><?php endif; ?>
  </div></div></div>
</div>
<?php require 'includes/footer.php'; ?>
