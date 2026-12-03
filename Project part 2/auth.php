<?php
/*
 * auth.php | Bui The Vinh | Secure session handling, idle timeout, login lockout and logout helpers
 */

// Block direct browser access to this helper file.
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    header('Location: index.php');
    exit;
}

/**
 * Start a PHP session with HttpOnly, SameSite=Lax and strict session ID mode.
 * Safe to call multiple times in the same request.
 */
function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');

        $is_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'domain'   => '',
            'secure'   => $is_https,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

/**
 * Check whether the visitor has an active, non-expired manager session (30-minute idle timeout).
 * Does not start a session for anonymous visitors who have no session cookie.
 */
function is_logged_in(): bool
{
    if (session_status() === PHP_SESSION_NONE) {
        $cookie_name = session_name();
        if (empty($_COOKIE[$cookie_name])) {
            return false;
        }
        start_secure_session();
    }

    if (empty($_SESSION['user_id'])) {
        return false;
    }

    // Enforce 30-minute (1800-second) idle timeout.
    $now = time();
    if (isset($_SESSION['last_activity']) && ($now - (int)$_SESSION['last_activity']) > 1800) {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                $now - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        session_destroy();
        return false;
    }

    $_SESSION['last_activity'] = $now;
    return true;
}

/**
 * Guard a manager-only page: prevent browser caching and redirect unauthenticated visitors to login.php.
 * Must run at the very top of manage.php before any HTML output.
 */
function require_login(): void
{
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');

    if (!is_logged_in()) {
        redirect('login.php');
    }
}

/**
 * Destroy the current session completely, expire its cookie and redirect to login.php.
 */
function do_logout(): void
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
            $params['secure'],
            $params['httponly']
        );
    }

    session_destroy();
    redirect('login.php');
}

/**
 * Verify manager credentials with prepared statements and a 3-attempt / 5-minute DB-clock lockout.
 * Always returns the same generic error message for unknown user, wrong password or active lockout.
 *
 * @param mysqli $conn     Open database connection
 * @param string $username Raw submitted username
 * @param string $password Raw submitted password (never modified or trimmed)
 * @return array{ok: bool, error: string}
 */
function attempt_login($conn, string $username, string $password): array
{
    $generic_error = 'Invalid login or account temporarily locked.';

    $clean_user = trim($username);
    if ($clean_user === '' || $password === '' || !preg_match('/^[A-Za-z0-9_.-]{1,30}$/', $clean_user)) {
        return ['ok' => false, 'error' => $generic_error];
    }

    // Compare locked_until against MySQL NOW() so PHP/MySQL timezone differences cannot skew the 5-minute window.
    $sql = 'SELECT user_id, username, password_hash, failed_attempts,
                   (locked_until IS NOT NULL AND locked_until > NOW()) AS is_locked,
                   (locked_until IS NOT NULL AND locked_until <= NOW()) AS lock_expired
            FROM users
            WHERE username = ?';

    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        error_log('Login prepare failed: ' . mysqli_error($conn));
        return ['ok' => false, 'error' => 'Sorry, we could not complete sign-in right now. Please try again later.'];
    }

    mysqli_stmt_bind_param($stmt, 's', $clean_user);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row    = $result ? mysqli_fetch_assoc($result) : null;
    mysqli_stmt_close($stmt);

    // Unknown user or currently locked account: refuse immediately with the same generic message.
    if (!$row || (int)$row['is_locked'] === 1) {
        return ['ok' => false, 'error' => $generic_error];
    }

    if (password_verify($password, $row['password_hash'])) {
        // Reset lockout state on successful login.
        $reset_stmt = mysqli_prepare($conn, 'UPDATE users SET failed_attempts = 0, locked_until = NULL WHERE user_id = ?');
        if ($reset_stmt) {
            $uid = (int)$row['user_id'];
            mysqli_stmt_bind_param($reset_stmt, 'i', $uid);
            mysqli_stmt_execute($reset_stmt);
            mysqli_stmt_close($reset_stmt);
        }

        start_secure_session();
        session_regenerate_id(true);
        $_SESSION['user_id']       = (int)$row['user_id'];
        $_SESSION['username']      = $row['username'];
        $_SESSION['login_time']    = time();
        $_SESSION['last_activity'] = time();

        return ['ok' => true, 'error' => ''];
    }

    // Wrong password: increment failed_attempts (starting fresh from 0 if a previous lock already expired).
    $prior_attempts = ((int)$row['lock_expired'] === 1) ? 0 : (int)$row['failed_attempts'];
    $new_attempts   = $prior_attempts + 1;
    $uid            = (int)$row['user_id'];

    if ($new_attempts >= 3) {
        $upd_sql = 'UPDATE users SET failed_attempts = ?, locked_until = DATE_ADD(NOW(), INTERVAL 5 MINUTE) WHERE user_id = ?';
    } else {
        $upd_sql = 'UPDATE users SET failed_attempts = ?, locked_until = NULL WHERE user_id = ?';
    }

    $upd_stmt = mysqli_prepare($conn, $upd_sql);
    if ($upd_stmt) {
        mysqli_stmt_bind_param($upd_stmt, 'ii', $new_attempts, $uid);
        mysqli_stmt_execute($upd_stmt);
        mysqli_stmt_close($upd_stmt);
    }

    return ['ok' => false, 'error' => $generic_error];
}
