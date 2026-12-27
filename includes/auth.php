<?php
declare(strict_types=1);

/**
 * Authentication, Session Security, Role Authorization, and CSRF Protection
 */

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    if (PHP_SAPI === 'cli') {
        return;
    }

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443);

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_name('UMKM_STORE_SESS');
    session_start();
}

function csrf_token(): string
{
    start_secure_session();
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    $token = htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8');
    return '<input type="hidden" name="csrf_token" value="' . $token . '">';
}

function verify_csrf_token(?string $token): bool
{
    start_secure_session();
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    if (!is_string($sessionToken) || $sessionToken === '' || !is_string($token) || $token === '') {
        return false;
    }
    return hash_equals($sessionToken, $token);
}

function verify_csrf(): bool
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return false;
    }
    return verify_csrf_token(isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) ? $_POST['csrf_token'] : null);
}

function verify_csrf_or_die(): void
{
    if (!verify_csrf()) {
        http_response_code(403);
        exit('Permintaan ditolak: token keamanan CSRF tidak valid atau sesi telah kedaluwarsa. Silakan muat ulang halaman dan coba lagi.');
    }
}

function current_user(): ?array
{
    start_secure_session();
    $user = $_SESSION['user'] ?? null;
    return is_array($user) ? $user : null;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function is_admin(): bool
{
    $user = current_user();
    return $user !== null && ($user['role'] ?? '') === 'admin';
}

function is_customer(): bool
{
    $user = current_user();
    return $user !== null && ($user['role'] ?? '') === 'customer';
}

function login_user(array $user): void
{
    start_secure_session();
    $cart = $_SESSION['cart'] ?? [];
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id' => (int) $user['id'],
        'nama' => (string) $user['nama'],
        'email' => (string) $user['email'],
        'role' => (string) $user['role'],
    ];
    $_SESSION['cart'] = is_array($cart) ? $cart : [];
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function logout_user(): void
{
    start_secure_session();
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

function require_auth(): void
{
    if (!is_logged_in()) {
        set_flash('warning', 'Silakan masuk terlebih dahulu untuk melanjutkan.');
        redirect('auth/login.php');
    }
}

function require_customer(): void
{
    require_auth();
    if (!is_customer()) {
        set_flash('error', 'Halaman ini khusus untuk akun pelanggan.');
        redirect(is_admin() ? 'admin/index.php' : 'index.php');
    }
}

function require_admin(): void
{
    require_auth();
    if (!is_admin()) {
        http_response_code(403);
        set_flash('error', 'Akses ditolak. Anda tidak memiliki izin administrator.');
        redirect('index.php');
    }
}
