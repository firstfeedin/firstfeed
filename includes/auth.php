<?php
/**
 * Admin session & authentication helpers.
 */

require_once __DIR__ . '/db.php';

const ADMIN_MAX_ATTEMPTS = 5;
const ADMIN_LOCKOUT_SECONDS = 900; // 15 minutes

function admin_session_start(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'httponly' => true,
            'samesite' => 'Lax',
            'secure'   => !empty($_SERVER['HTTPS']),
        ]);
        session_name('firstfeed_admin');
        session_start();
    }
}

function admin_is_logged_in(): bool
{
    admin_session_start();
    return !empty($_SESSION['admin_ok']);
}

function admin_login_locked(): bool
{
    admin_session_start();
    $failed = $_SESSION['failed_attempts'] ?? 0;
    $last   = $_SESSION['last_attempt'] ?? 0;

    if ($failed >= ADMIN_MAX_ATTEMPTS && (time() - $last) < ADMIN_LOCKOUT_SECONDS) {
        return true;
    }
    if ((time() - $last) >= ADMIN_LOCKOUT_SECONDS) {
        $_SESSION['failed_attempts'] = 0;
    }
    return false;
}

function admin_attempt_login(string $password): bool
{
    admin_session_start();
    $config = require __DIR__ . '/config.php';

    $_SESSION['last_attempt'] = time();

    if (password_verify($password, $config['admin_password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['admin_ok'] = true;
        $_SESSION['failed_attempts'] = 0;
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
        return true;
    }

    $_SESSION['failed_attempts'] = ($_SESSION['failed_attempts'] ?? 0) + 1;
    return false;
}

function admin_logout(): void
{
    admin_session_start();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

function csrf_token(): string
{
    admin_session_start();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_check(): bool
{
    admin_session_start();
    return hash_equals($_SESSION['csrf'] ?? '', (string) ($_POST['csrf'] ?? ''));
}

/** Redirect to login if not authenticated. */
function admin_require(): void
{
    if (!admin_is_logged_in()) {
        header('Location: index.php');
        exit;
    }
}
