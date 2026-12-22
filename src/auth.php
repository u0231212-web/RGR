<?php
declare(strict_types=1);

function start_auth_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? '') === '443');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => $isHttps,
    ]);
    session_start();
}

function current_user(): ?array
{
    start_auth_session();
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function require_login(string $redirectTo = '/login.php'): void
{
    if (!is_logged_in()) {
        header('Location: ' . $redirectTo);
        exit;
    }
}

function require_role(array $roles, string $redirectTo = '/login.php'): void
{
    $user = current_user();
    if (!$user || !in_array((string)($user['role'] ?? ''), $roles, true)) {
        http_response_code(403);
        header('Location: ' . $redirectTo);
        exit;
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        start_auth_session();
        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('csrf_input')) {
    function csrf_input(): string
    {
        $token = htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8');
        return '<input type="hidden" name="csrf_token" value="' . $token . '">';
    }
}

if (!function_exists('csrf_check')) {
    function csrf_check(): void
    {
        start_auth_session();
        $sessionToken = $_SESSION['csrf_token'] ?? '';
        $requestToken = $_POST['csrf_token'] ?? '';

        if (
            !is_string($sessionToken) || !is_string($requestToken)
            || $sessionToken === '' || !hash_equals($sessionToken, $requestToken)
        ) {
            http_response_code(419);
            exit('Invalid CSRF token');
        }
    }
}

function verify_csrf(): void
{
    csrf_check();
}

function login_user(array $user): void
{
    start_auth_session();
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id'       => (int)$user['id'],
        'username' => (string)$user['username'],
        'role'     => (string)$user['role'],
    ];
}

function logout_user(): void
{
    start_auth_session();
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'] ?? '/',
            $params['domain'] ?? '',
            (bool)($params['secure'] ?? false),
            (bool)($params['httponly'] ?? true)
        );
    }

    session_destroy();
}