<?php
/**
 * Loaded at the top of every page: starts a secure session and provides helpers
 * for escaping output, CSRF protection, flash messages and access control.
 */
declare(strict_types=1);

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => !empty($_SERVER['HTTPS']),
]);
session_start();

require_once __DIR__ . '/db.php';
date_default_timezone_set((require __DIR__ . '/config.php')['timezone']);

const FOOD_TYPES = [
    'vegetarian'     => 'Vegetarian',
    'vegan'          => 'Vegan',
    'eggetarian'     => 'Eggetarian',
    'non-vegetarian' => 'Non-vegetarian',
];

/** Escape text for safe HTML output. */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/** Build a link that works whether the app runs at / or in a sub-folder (e.g. XAMPP htdocs/sharebite). */
function url(string $path = ''): string
{
    static $prefix = null;
    if ($prefix === null) {
        $appRoot = realpath(__DIR__ . '/..');
        $scriptDir = realpath(dirname($_SERVER['SCRIPT_FILENAME']));
        $depth = ($scriptDir && $appRoot && str_starts_with($scriptDir, $appRoot))
            ? substr_count(trim(substr($scriptDir, strlen($appRoot)), DIRECTORY_SEPARATOR), DIRECTORY_SEPARATOR)
              + (trim(substr($scriptDir, strlen($appRoot)), DIRECTORY_SEPARATOR) === '' ? 0 : 1)
            : 0;
        $prefix = str_repeat('../', $depth);
    }
    return $prefix . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

/** Stop the request if a POST form did not come from our own page. */
function verify_csrf(): void
{
    if (!hash_equals(csrf_token(), (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('Your session expired. Please go back, refresh the page and try again.');
    }
}

function current_user(): ?array
{
    static $user = false;
    if ($user === false) {
        $user = null;
        if (!empty($_SESSION['user_id'])) {
            $stmt = db()->prepare('SELECT id, name, email, role, phone, city, organisation FROM users WHERE id = ?');
            $stmt->execute([$_SESSION['user_id']]);
            $user = $stmt->fetch() ?: null;
        }
    }
    return $user;
}

/** Only allow logged-in users with the given role. */
function require_role(string $role): array
{
    $user = current_user();
    if (!$user) {
        flash('info', 'Please log in to continue.');
        redirect('login.php?next=' . urlencode($_SERVER['REQUEST_URI'] ?? ''));
    }
    if ($user['role'] !== $role) {
        flash('error', 'That page is only for ' . $role . 's.');
        redirect(dashboard_path($user['role']));
    }
    return $user;
}

function dashboard_path(string $role): string
{
    return $role === 'donor' ? 'donor/dashboard.php' : 'receiver/dashboard.php';
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

/** Parse an <input type="datetime-local"> value into 'Y-m-d H:i:s', or null if invalid. */
function parse_datetime(string $value): ?string
{
    $dt = DateTime::createFromFormat('Y-m-d\TH:i', $value);
    return $dt ? $dt->format('Y-m-d H:i:s') : null;
}

function nice_date(string $value): string
{
    return date('D j M, g:i a', strtotime($value));
}

function status_badge(string $status): string
{
    return '<span class="badge badge-' . e($status) . '">' . e(ucfirst($status)) . '</span>';
}

function old(string $field, string $default = ''): string
{
    return e($_POST[$field] ?? $default);
}
