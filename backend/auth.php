<?php
declare(strict_types=1);

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    session_name(SESSION_NAME);
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => false,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

function admin_user(): ?array
{
    return $_SESSION['admin_user'] ?? null;
}

function is_admin_logged_in(): bool
{
    return is_array(admin_user());
}

function attempt_login(string $email, string $password): bool
{
    $user = db_fetch_one(
        'SELECT id, name, email, password_hash FROM admin_users WHERE email = :email LIMIT 1',
        [':email' => $email]
    );

    if (!$user || !password_verify($password, (string) $user['password_hash'])) {
        return false;
    }

    $_SESSION['admin_user'] = [
        'id' => (int) $user['id'],
        'name' => (string) $user['name'],
        'email' => (string) $user['email'],
    ];

    session_regenerate_id(true);
    return true;
}

function logout_admin(): void
{
    unset($_SESSION['admin_user']);
    session_regenerate_id(true);
}

function require_admin(): void
{
    if (!is_admin_logged_in()) {
        header('Location: ' . base_url('backend/admin/login.php'));
        exit;
    }
}
