<?php
/*
 * login.php | Bui The Vinh | Manager sign-in page with CSRF protection and brute-force lockout
 */

require_once __DIR__ . '/functions.php';

// Already-authenticated managers go straight to manage.php.
if (is_logged_in()) {
    redirect('manage.php');
}

$login_error     = '';
$posted_username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    // Username is trimmed for convenience; password is NEVER altered before password_verify().
    $posted_username = isset($_POST['username']) && is_string($_POST['username']) ? trim($_POST['username']) : '';
    $posted_password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';

    $conn = db_connect();
    if (!$conn) {
        $login_error = 'Sorry, we could not load the sign-in service right now. Please try again later.';
    } else {
        $outcome = attempt_login($conn, $posted_username, $posted_password);
        mysqli_close($conn);

        if ($outcome['ok']) {
            redirect('manage.php');
        }
        $login_error = $outcome['error'];
    }
}

// Ensure the session and CSRF token exist before sending HTML headers.
csrf_token();

$page_title       = 'Manager login';
$body_class       = 'page-login';
$active_page      = '';
$meta_description = 'HR manager sign-in portal for Pedapigogy Learn recruitment.';

include __DIR__ . '/header.inc';
?>
        <div class="container login-wrap">
            <h1>Manager login</h1>
            <p class="login-intro">Authorised recruitment staff only. Sign in to review and manage job applications.</p>

<?php if ($login_error !== ''): ?>
            <div class="msg msg--error" role="alert">
                <p><?php echo e($login_error); ?></p>
            </div>
<?php endif; ?>

            <form class="login-form" action="login.php" method="post" novalidate>
                <?php echo csrf_field() . "\n"; ?>
                <fieldset class="login-fieldset">
                    <legend>Account credentials</legend>
                    <div class="login-field">
                        <label class="login-label" for="username">Username <span aria-hidden="true">*</span></label>
                        <input type="text" id="username" name="username" value="<?php echo e($posted_username); ?>" autocomplete="username" aria-required="true">
                    </div>
                    <div class="login-field">
                        <label class="login-label" for="password">Password <span aria-hidden="true">*</span></label>
                        <input type="password" id="password" name="password" autocomplete="current-password" aria-required="true">
                    </div>
                </fieldset>
                <div class="login-actions">
                    <button class="btn" type="submit">Log in</button>
                </div>
            </form>
        </div>
<?php include __DIR__ . '/footer.inc'; ?>
