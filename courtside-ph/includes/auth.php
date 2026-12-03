<?php
function current_user(): ?array
{
    static $user = false;
    if ($user === false) {
        $user = null;
        if (!empty($_SESSION['user_id'])) {
            $user = query('SELECT * FROM users WHERE user_id = ?', [$_SESSION['user_id']])->fetch() ?: null;
        }
    }
    return $user;
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        flash('Please log in to continue.', 'warning');
        redirect('login.php');
    }
    return $user;
}

// Role-based access control
function require_role(string $role): array
{
    $user = require_login();
    if ($user['role'] !== $role) {
        http_response_code(403);
        exit('You do not have permission to view this page.');
    }
    return $user;
}

function log_in(int $userId): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
}

// All courts belonging to one manager, keyed by court_id
function manager_courts(int $ownerId, bool $activeOnly = true): array
{
    $sql = 'SELECT c.*, v.name AS venue_name, v.open_hour, v.close_hour
            FROM courts c JOIN venues v ON v.venue_id = c.venue_id
            WHERE v.owner_id = ?' . ($activeOnly ? ' AND c.is_active = 1' : '') . '
            ORDER BY v.name, c.name';
    $courts = [];
    foreach (query($sql, [$ownerId]) as $row) {
        $courts[$row['court_id']] = $row;
    }
    return $courts;
}

function court_choices(array $courts): array
{
    return array_map(fn($c) => $c['venue_name'] . ' - ' . $c['name'], $courts);
}
