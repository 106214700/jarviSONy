<?php
/*
 * functions.php | Bui The Vinh | Shared database, escaping, CSRF, redirect and navigation helpers
 */

// Block direct browser access to this helper file.
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    header('Location: index.php');
    exit;
}

// Return false from failed mysqli calls instead of throwing uncaught exceptions in PHP 8.1+.
mysqli_report(MYSQLI_REPORT_OFF);

// Shared list of valid EOI statuses used by process_eoi.php and manage.php.
const STATUSES = ['New', 'Current', 'Final'];

/**
 * Open a UTF-8 (utf8mb4) MySQL connection using settings.php.
 * Logs technical details to the server log and returns false on failure.
 */
function db_connect()
{
    require __DIR__ . '/settings.php';

    $conn = @mysqli_connect($host, $user, $pwd, $sql_db);
    if (!$conn) {
        error_log('Database connection failed: ' . mysqli_connect_error());
        return false;
    }

    if (!mysqli_set_charset($conn, 'utf8mb4')) {
        error_log('Failed to set utf8mb4 charset: ' . mysqli_error($conn));
    }

    return $conn;
}

/**
 * Safely escape any value for HTML output without double-encoding existing entities.
 */
function e($v): string
{
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8', false);
}

/**
 * Sanitise user text before storage (trim, remove slashes, convert HTML special chars).
 * Always validate raw trimmed input BEFORE calling clean_input().
 */
function clean_input($v): string
{
    $text = trim((string)($v ?? ''));
    $text = stripslashes($text);
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

/**
 * Redirect to a relative page within the site and stop script execution immediately.
 * Refuses absolute/external URLs and header-injection characters.
 */
function redirect(string $url): void
{
    $trimmed = trim($url);
    $is_unsafe = (
        $trimmed === '' ||
        strpos($trimmed, "\r") !== false ||
        strpos($trimmed, "\n") !== false ||
        strpos($trimmed, '//') === 0 ||
        strpos($trimmed, '\\') !== false ||
        preg_match('/^[a-zA-Z][a-zA-Z0-9+.-]*:/', $trimmed) === 1
    );

    $target = $is_unsafe ? 'index.php' : $trimmed;
    header('Location: ' . $target);
    exit;
}

/**
 * Return the current session's anti-CSRF token, generating one if needed.
 * Call before HTML output on pages that render POST state-changing forms.
 */
function csrf_token(): string
{
    start_secure_session();
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Return the hidden HTML input containing the session's CSRF token.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Verify that a POST request carries the active session's CSRF token.
 * Responds with HTTP 403 Forbidden and halts execution on mismatch.
 */
function csrf_check(): void
{
    start_secure_session();
    $posted = isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    $stored = isset($_SESSION['csrf_token']) && is_string($_SESSION['csrf_token']) ? $_SESSION['csrf_token'] : '';

    if ($stored === '' || $posted === '' || !hash_equals($stored, $posted)) {
        http_response_code(403);
        $page_title  = 'Forbidden';
        $body_class  = 'page-login';
        $active_page = '';
        include __DIR__ . '/header.inc';
        echo '        <div class="container">' . "\n";
        echo '            <h1>Request blocked (403)</h1>' . "\n";
        echo '            <div class="msg msg--error" role="alert">' . "\n";
        echo '                <p>Your security token was missing or expired. Please go back, refresh the page and try again.</p>' . "\n";
        echo '            </div>' . "\n";
        echo '            <p><a class="btn" href="index.php">Return to Home</a></p>' . "\n";
        echo '        </div>' . "\n";
        include __DIR__ . '/footer.inc';
        exit;
    }
}

/**
 * Return aria-current="page" when $key matches the current page's $active_page.
 */
function nav_current(string $key): string
{
    $active = $GLOBALS['active_page'] ?? '';
    return ($active === $key) ? ' aria-current="page"' : '';
}

require_once __DIR__ . '/auth.php';
