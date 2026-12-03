<?php
const SKILL_LEVELS = ['Beginner', 'Novice', 'Intermediate', 'Advanced', 'Pro'];
const COURT_TYPES = ['Indoor', 'Outdoor', 'Covered'];
const BLOCK_REASONS = ['Maintenance', 'Holiday', 'Private Event', 'Other'];

// Escape output to prevent XSS
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Read a text field from POST or GET safely
function input(string $key, string $default = ''): string
{
    $value = $_POST[$key] ?? $_GET[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
}

function url(string $path): string
{
    return BASE_URL . $path;
}

// Adds the file's last-change time so the browser never uses an outdated copy
function asset(string $path): string
{
    return url($path) . '?v=' . filemtime(__DIR__ . '/../' . $path);
}

function redirect(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'][] = [$type, $message];
}

function not_found(string $message = 'Page not found.'): void
{
    http_response_code(404);
    exit(e($message));
}

function csrf_field(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}

function verify_csrf(): void
{
    if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], input('csrf'))) {
        http_response_code(403);
        exit('Your form expired. Go back, refresh the page and try again.');
    }
}

function money($amount): string
{
    return '₱' . number_format((float) $amount, 2);
}

function hour_label(int $hour): string
{
    $suffix = ($hour % 24) < 12 ? 'AM' : 'PM';
    return (($hour % 12) ?: 12) . ':00 ' . $suffix;
}

function time_range($start, $end): string
{
    return hour_label((int) $start) . ' - ' . hour_label((int) $end);
}

function date_label(string $date): string
{
    return date('D, M j, Y', strtotime($date));
}

function valid_date(string $date): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}

// True when the given date and starting hour is already in the past
function has_started(string $date, int $hour): bool
{
    return strtotime($date) + $hour * 3600 <= time();
}

function reference_code(string $prefix): string
{
    return $prefix . '-' . strtoupper(bin2hex(random_bytes(4)));
}

function options(array $choices, $selected): string
{
    // A plain list uses each label as its value; otherwise the key is the value
    $isList = array_is_list($choices);
    $html = '';
    foreach ($choices as $key => $label) {
        $value = $isList ? $label : $key;
        $mark = (string) $value === (string) $selected ? ' selected' : '';
        $html .= '<option value="' . e($value) . '"' . $mark . '>' . e($label) . '</option>';
    }
    return $html;
}

function hour_options(int $from, int $to, $selected): string
{
    $html = '';
    for ($h = $from; $h <= $to; $h++) {
        $mark = $h === (int) $selected ? ' selected' : '';
        $html .= "<option value=\"$h\"$mark>" . hour_label($h) . '</option>';
    }
    return $html;
}

function show_errors(array $errors): void
{
    foreach ($errors as $error) {
        echo '<div class="alert alert-danger">' . e($error) . '</div>';
    }
}
