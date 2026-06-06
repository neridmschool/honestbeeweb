<?php
declare(strict_types=1);

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isSecure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isSecure,
        'httponly' => true,
        'samesite' => 'Strict',
    ]);

    session_start();
}

start_secure_session();

function app_base_path(): string
{
    $basePath = getenv('HONESTBEE_BASE_PATH');

    if ($basePath === false || trim($basePath) === '') {
        return '/honestbeeweb/';
    }

    return '/' . trim($basePath, '/') . '/';
}

function app_url(string $path = ''): string
{
    if ($path === '') {
        return app_base_path();
    }

    if (preg_match('/^https?:\/\//i', $path) === 1) {
        return $path;
    }

    return app_base_path() . ltrim($path, '/');
}

function redirect_to(string $path): never
{
    header('Location: ' . app_url($path));
    exit;
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function is_post_request(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function post_string(string $key): string
{
    return trim((string) ($_POST[$key] ?? ''));
}

function optional_string(string $key): ?string
{
    $value = post_string($key);

    return $value === '' ? null : $value;
}

function set_flash(string $type, string $message): void
{
    $_SESSION['_flash'][] = [
        'type' => $type,
        'message' => $message,
    ];
}

function get_flash_messages(): array
{
    $messages = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);

    return is_array($messages) ? $messages : [];
}

function create_notification(mysqli $connection, int $userId, string $title, string $message, ?string $type = null): void
{
    $statement = $connection->prepare(
        'INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)'
    );
    $statement->bind_param('isss', $userId, $title, $message, $type);
    $statement->execute();
}

function notify_admin_users(mysqli $connection, string $title, string $message, string $type): void
{
    $admins = $connection->prepare(
        'SELECT id FROM users WHERE role = ? AND status = ?'
    );
    $role = 'admin';
    $status = 'approved';
    $admins->bind_param('ss', $role, $status);
    $admins->execute();
    $result = $admins->get_result();

    while ($admin = $result->fetch_assoc()) {
        create_notification($connection, (int) $admin['id'], $title, $message, $type);
    }
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf_token']) || !is_string($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['_csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf_token(?string $token): bool
{
    return is_string($token)
        && isset($_SESSION['_csrf_token'])
        && is_string($_SESSION['_csrf_token'])
        && hash_equals($_SESSION['_csrf_token'], $token);
}

function flash_class(string $type): string
{
    return match ($type) {
        'success' => 'notice notice-success',
        'warning' => 'notice notice-warning',
        default => 'notice notice-error',
    };
}

function selected_role(string $currentRole, string $role): string
{
    return $currentRole === $role ? 'checked' : '';
}

function active_role_class(string $currentRole, string $role): string
{
    return $currentRole === $role ? 'role-section is-active' : 'role-section';
}
