<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/helpers.php';

function session_user_payload(array $user): array
{
    return [
        'id' => (int) $user['id'],
        'full_name' => (string) $user['full_name'],
        'email' => (string) $user['email'],
        'role' => (string) $user['role'],
        'status' => (string) $user['status'],
    ];
}

function find_user_by_email(string $email): ?array
{
    $connection = db();
    $statement = $connection->prepare(
        'SELECT id, full_name, email, phone, password, role, status, created_at, updated_at
         FROM users
         WHERE email = ?
         LIMIT 1'
    );
    $statement->bind_param('s', $email);
    $statement->execute();
    $result = $statement->get_result();
    $user = $result->fetch_assoc();

    return is_array($user) ? $user : null;
}

function find_user_by_id(int $id): ?array
{
    $connection = db();
    $statement = $connection->prepare(
        'SELECT id, full_name, email, phone, password, role, status, created_at, updated_at
         FROM users
         WHERE id = ?
         LIMIT 1'
    );
    $statement->bind_param('i', $id);
    $statement->execute();
    $result = $statement->get_result();
    $user = $result->fetch_assoc();

    return is_array($user) ? $user : null;
}

function email_exists(string $email): bool
{
    return find_user_by_email($email) !== null;
}

function is_logged_in(): bool
{
    return isset($_SESSION['user']) && is_array($_SESSION['user']) && isset($_SESSION['user']['id']);
}

function current_user(bool $refresh = false): ?array
{
    if (!is_logged_in()) {
        return null;
    }

    if ($refresh) {
        $freshUser = find_user_by_id((int) $_SESSION['user']['id']);

        if ($freshUser === null) {
            unset($_SESSION['user']);
            return null;
        }

        $_SESSION['user'] = session_user_payload($freshUser);
    }

    return $_SESSION['user'];
}

function get_logged_in_user_id(): ?int
{
    $user = current_user();

    return $user === null ? null : (int) $user['id'];
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = session_user_payload($user);
}

function logout_user(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            (bool) $params['secure'],
            (bool) $params['httponly']
        );
    }

    session_destroy();
}

function dashboard_path_for_role(string $role): string
{
    return match ($role) {
        'customer' => 'customer/dashboard.php',
        'merchant' => 'merchant/dashboard.php',
        'rider' => 'rider/dashboard.php',
        'admin' => 'admin/dashboard.php',
        default => 'login.php',
    };
}

function redirect_by_role(array $user): never
{
    $role = (string) ($user['role'] ?? '');
    $status = (string) ($user['status'] ?? '');

    if ($status === 'pending' && in_array($role, ['merchant', 'rider'], true)) {
        redirect_to('pending.php?role=' . urlencode($role));
    }

    if ($status === 'rejected' && in_array($role, ['merchant', 'rider'], true)) {
        redirect_to('rejected.php?role=' . urlencode($role));
    }

    if ($status === 'suspended') {
        unset($_SESSION['user']);
        set_flash('error', 'Your account is suspended. Please contact support.');
        redirect_to('login.php');
    }

    if ($status !== 'approved') {
        unset($_SESSION['user']);
        set_flash('error', 'Your account is not approved for dashboard access.');
        redirect_to('login.php');
    }

    redirect_to(dashboard_path_for_role($role));
}

function require_login(): array
{
    $user = current_user(true);

    if ($user === null) {
        set_flash('warning', 'Please log in to continue.');
        redirect_to('login.php');
    }

    return $user;
}

function require_approved_user(): array
{
    $user = require_login();

    if ((string) $user['status'] !== 'approved') {
        redirect_by_role($user);
    }

    return $user;
}

function require_role(string $role): array
{
    $user = require_approved_user();

    if ((string) $user['role'] !== $role) {
        redirect_by_role($user);
    }

    return $user;
}

function require_any_role(array $roles): array
{
    $user = require_approved_user();

    if (!in_array((string) $user['role'], $roles, true)) {
        redirect_by_role($user);
    }

    return $user;
}
