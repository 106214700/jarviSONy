<?php
// manage.php | owner: Quan (login protection by Vinh) | HR manager page

// ============================================================================
// PART 1: LOGIN GUARD & SETUP (must run BEFORE any HTML so redirect works)
// ============================================================================
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';
require_login();   // Not logged in? Redirect to login.php and exit immediately.
csrf_token();      // Create session anti-CSRF token before printing any form.

$page_title  = 'Manage applications';
$body_class  = 'page-manage';
$active_page = 'manage';

// Whitelist for ORDER BY: key = real SQL column name, value = dropdown label.
// SQL ? placeholders only work for values, NEVER column names, so we only
// accept keys from this fixed list (stops SQL injection via ?sort=).
$sort_options = [
    'EOInumber'    => 'EOI number',
    'job_ref'      => 'Job reference',
    'first_name'   => 'First name',
    'last_name'    => 'Last name',
    'dob'          => 'Date of birth',
    'status'       => 'Status',
    'submitted_at' => 'Submitted date',
];

// Maps the 8 checkbox columns (0 or 1) in `eoi` to readable skill names.
$skill_labels = [
    'skill_html'          => 'HTML',
    'skill_css'           => 'CSS',
    'skill_accessibility' => 'Accessibility',
    'skill_responsive'    => 'Responsive design',
    'skill_git'           => 'Git',
    'skill_wireframing'   => 'Wireframing',
    'skill_research'      => 'User research',
    'skill_writing'       => 'Plain-language writing',
];

// Small helper for POST database errors: log the real error, never show it to users.
function db_fail(mysqli|false $conn, string $step): void
{
    error_log('manage.php ' . $step . ': ' . ($conn ? mysqli_error($conn) : 'no connection'));
    if ($conn) {
        mysqli_close($conn);
    }
    redirect('manage.php?msg=db_error');
}


// ============================================================================
// PART 2: HANDLE POST ACTIONS (Update status & 2-step Delete — zero JS)
// ============================================================================
// Data changes ONLY happen on POST + valid CSRF token, followed by redirect()
// (Post/Redirect/Get pattern so refreshing the browser never repeats a write).
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $action = $_POST['action'] ?? '';
    $conn   = db_connect();
    if (!$conn) {
        db_fail(false, 'connect');
    }

    // --- 2A. UPDATE STATUS of one application ---
    if ($action === 'update_status') {
        $eoi    = (int)($_POST['eoi'] ?? 0);
        $status = trim((string)($_POST['status'] ?? ''));

        // Reject tampered IDs or status values not in STATUSES ('New','Current','Final').
        if ($eoi <= 0 || !in_array($status, STATUSES, true)) {
            mysqli_close($conn);
            redirect('manage.php?msg=status_invalid');
        }

        $stmt = mysqli_prepare($conn, 'UPDATE eoi SET status = ? WHERE EOInumber = ?');
        if (!$stmt) {
            db_fail($conn, 'update prepare');
        }
        mysqli_stmt_bind_param($stmt, 'si', $status, $eoi);
        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        if (!$ok) {
            db_fail($conn, 'update execute');
        }
        mysqli_close($conn);
        redirect('manage.php?msg=status_updated');
    }

    // --- 2B. DELETE STEP 1: Count rows & show confirmation screen (no JS confirm()) ---
    if ($action === 'delete_request') {
        $job_ref = strtoupper(trim((string)($_POST['job_ref'] ?? '')));
        if (!preg_match('/^[A-Za-z0-9]{1,5}$/', $job_ref)) {
            mysqli_close($conn);
            redirect('manage.php?msg=job_ref_invalid');
        }

        $stmt = mysqli_prepare($conn, 'SELECT COUNT(*) AS total FROM eoi WHERE job_ref = ?');
        if (!$stmt) {
            db_fail($conn, 'count prepare');
        }
        mysqli_stmt_bind_param($stmt, 's', $job_ref);
        mysqli_stmt_execute($stmt);
        $res   = mysqli_stmt_get_result($stmt);
        $row   = $res ? mysqli_fetch_assoc($res) : null;
        $total = $row ? (int)$row['total'] : 0;
        mysqli_stmt_close($stmt);
        mysqli_close($conn);

        if ($total === 0) {
            redirect('manage.php?msg=delete_none');
        }

        // Show confirmation page right here and exit early (keeps main page below simple).
        $row_word = ($total === 1) ? '1 application' : $total . ' applications';
        include __DIR__ . '/header.inc';
        ?>
        <div class="container stack">
            <h1>Manage applications</h1>
            <section class="manage-delete" aria-labelledby="confirm-delete-heading">
                <h2 id="confirm-delete-heading">Confirm deletion</h2>
                <p>Delete <strong><?php echo e($row_word); ?></strong> for job reference
                   <strong><?php echo e($job_ref); ?></strong>? This cannot be undone.</p>
                <form class="manage-confirm-actions" action="manage.php" method="post">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="delete_confirm">
                    <input type="hidden" name="job_ref" value="<?php echo e($job_ref); ?>">
                    <button class="btn btn--danger" type="submit">Confirm delete</button>
                    <a class="btn btn--secondary" href="manage.php">Cancel</a>
                </form>
            </section>
        </div>
        <?php
        include __DIR__ . '/footer.inc';
        exit;
    }

    // --- 2C. DELETE STEP 2: Manager clicked Confirm -> run prepared DELETE ---
    if ($action === 'delete_confirm') {
        $job_ref = strtoupper(trim((string)($_POST['job_ref'] ?? '')));
        if (!preg_match('/^[A-Za-z0-9]{1,5}$/', $job_ref)) {
            mysqli_close($conn);
            redirect('manage.php?msg=job_ref_invalid');
        }

        $stmt = mysqli_prepare($conn, 'DELETE FROM eoi WHERE job_ref = ?');
        if (!$stmt) {
            db_fail($conn, 'delete prepare');
        }
        mysqli_stmt_bind_param($stmt, 's', $job_ref);
        $ok       = mysqli_stmt_execute($stmt);
        $affected = $ok ? mysqli_stmt_affected_rows($stmt) : 0; // How many rows were removed
        mysqli_stmt_close($stmt);
        if (!$ok) {
            db_fail($conn, 'delete execute');
        }
        mysqli_close($conn);

        if ($affected > 0) {
            redirect('manage.php?msg=delete_done&count=' . (int)$affected);
        }
        redirect('manage.php?msg=delete_none');
    }

    mysqli_close($conn);
    redirect('manage.php');
}


// ============================================================================
// PART 3: WHITELISTED FEEDBACK MESSAGE (read ?msg= safely after redirect)
// ============================================================================
$deleted_count = (int)($_GET['count'] ?? 0);
$msg_map = [
    'status_updated'  => ['success', 'Application status updated successfully.'],
    'status_invalid'  => ['error',   'Invalid application ID or status selected.'],
    'delete_done'     => ['success', ($deleted_count === 1) ? 'Deleted 1 application.' : 'Deleted ' . $deleted_count . ' applications.'],
    'delete_none'     => ['error',   'No matching applications were found to delete.'],
    'job_ref_invalid' => ['error',   'Please enter a valid job reference (1 to 5 letters or numbers, e.g. LL101).'],
    'db_error'        => ['error',   'Sorry, a database error occurred. Please try again later.'],
];
$feedback    = $msg_map[$_GET['msg'] ?? ''] ?? null;
$banner_html = '';
if ($feedback !== null) {
    $cls         = ($feedback[0] === 'success') ? 'msg msg--success' : 'msg msg--error';
    $role        = ($feedback[0] === 'success') ? 'status' : 'alert';
    $banner_html = '<div class="' . $cls . '" role="' . $role . '"><p>' . e($feedback[1]) . '</p></div>';
}


// ============================================================================
// PART 4: READ GET FILTERS & SORT, THEN QUERY THE `eoi` TABLE
// ============================================================================
$f_job = substr(trim((string)($_GET['job_ref'] ?? '')), 0, 5);
$f_fn  = substr(trim((string)($_GET['first_name'] ?? '')), 0, 20);
$f_ln  = substr(trim((string)($_GET['last_name'] ?? '')), 0, 20);

// Validate sort column & direction strictly against our whitelists.
$req_sort = trim((string)($_GET['sort'] ?? ''));
$sort_col = isset($sort_options[$req_sort]) ? $req_sort : 'EOInumber';
$dir_key  = (strtolower(trim((string)($_GET['dir'] ?? ''))) === 'desc') ? 'desc' : 'asc';
$sort_dir = ($dir_key === 'desc') ? 'DESC' : 'ASC';

// Build dynamic WHERE using 3 parallel variables so user input NEVER enters SQL.
$where  = [];
$types  = '';
$values = [];

if ($f_job !== '') {
    $where[]  = 'job_ref = ?';
    $types   .= 's';
    $values[] = $f_job;
}
if ($f_fn !== '') {
    $where[]  = 'first_name LIKE ?';
    $types   .= 's';
    $values[] = '%' . addcslashes($f_fn, '%_\\') . '%'; // Escape LIKE wildcards % and _
}
if ($f_ln !== '') {
    $where[]  = 'last_name LIKE ?';
    $types   .= 's';
    $values[] = '%' . addcslashes($f_ln, '%_\\') . '%';
}

$sql = "SELECT EOInumber, job_ref, first_name, last_name,
               DATE_FORMAT(dob, '%d/%m/%Y') AS dob_formatted,
               gender, street, suburb, state, postcode, email, phone,
               skill_html, skill_css, skill_accessibility, skill_responsive,
               skill_git, skill_wireframing, skill_research, skill_writing,
               other_skills, status, submitted_at
        FROM eoi";
if (count($where) > 0) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY ' . $sort_col . ' ' . $sort_dir; // Only fixed whitelist strings reach SQL

$applications = [];
$list_error   = '';
$conn         = db_connect();

if (!$conn) {
    $list_error = 'Applications are temporarily unavailable. Please try again later.';
} else {
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        error_log('manage.php list prepare: ' . mysqli_error($conn));
        $list_error = 'Could not load applications right now. Please try again later.';
    } else {
        if ($types !== '') {
            mysqli_stmt_bind_param($stmt, $types, ...$values);
        }
        if (mysqli_stmt_execute($stmt)) {
            $res = mysqli_stmt_get_result($stmt);
            while ($res && ($row = mysqli_fetch_assoc($res))) {
                $applications[] = $row;
            }
        } else {
            error_log('manage.php list execute: ' . mysqli_stmt_error($stmt));
            $list_error = 'Could not load applications right now. Please try again later.';
        }
        mysqli_stmt_close($stmt);
    }
    mysqli_close($conn);
}

// Pre-build the Sort <option> tags once so the HTML form below stays clean.
$sort_html = '';
foreach ($sort_options as $col => $label) {
    $sel        = ($sort_col === $col) ? ' selected' : '';
    $sort_html .= '<option value="' . e($col) . '"' . $sel . '>' . e($label) . '</option>';
}
$csrf_input = csrf_field();


// ============================================================================
// PART 5: RENDER THE PAGE (Plain HTML + ONE PHP block for the results table)
// ============================================================================
include __DIR__ . '/header.inc';
?>
        <div class="container stack">
            <div class="manage-topbar">
                <h1>Manage applications</h1>
                <p class="manage-user">
                    Logged in as <strong><?php echo e($_SESSION['username'] ?? ''); ?></strong>.
                    <a href="logout.php">Log out</a>
                </p>
            </div>

            <?php echo $banner_html; ?>

            <!-- FILTER & SORT FORM (GET: read-only, never changes database data) -->
            <section aria-labelledby="filter-heading">
                <h2 id="filter-heading">Filter and sort applications</h2>
                <form class="manage-filters" action="manage.php" method="get" role="search">
                    <div class="manage-field">
                        <label for="filter-job-ref">Job reference</label>
                        <input type="text" id="filter-job-ref" name="job_ref" value="<?php echo e($f_job); ?>" maxlength="5" placeholder="e.g. LL101">
                    </div>
                    <div class="manage-field">
                        <label for="filter-first-name">First name</label>
                        <input type="text" id="filter-first-name" name="first_name" value="<?php echo e($f_fn); ?>" maxlength="20" placeholder="e.g. Mai">
                    </div>
                    <div class="manage-field">
                        <label for="filter-last-name">Last name</label>
                        <input type="text" id="filter-last-name" name="last_name" value="<?php echo e($f_ln); ?>" maxlength="20" placeholder="e.g. Tran">
                    </div>
                    <div class="manage-field">
                        <label for="filter-sort">Sort by</label>
                        <select id="filter-sort" name="sort"><?php echo $sort_html; ?></select>
                    </div>
                    <div class="manage-field">
                        <label for="filter-dir">Direction</label>
                        <select id="filter-dir" name="dir">
                            <option value="asc"<?php echo ($dir_key === 'asc') ? ' selected' : ''; ?>>Ascending</option>
                            <option value="desc"<?php echo ($dir_key === 'desc') ? ' selected' : ''; ?>>Descending</option>
                        </select>
                    </div>
                    <div class="manage-filter-actions">
                        <button class="btn" type="submit">Show</button>
                        <a class="btn btn--secondary" href="manage.php">Clear</a>
                    </div>
                </form>
            </section>

            <!-- APPLICATIONS TABLE -->
            <section aria-labelledby="results-heading">
                <h2 id="results-heading">Applications (<?php echo count($applications); ?>)</h2>
                <?php
                if ($list_error !== '') {
                    echo '<div class="msg msg--error" role="alert"><p>' . e($list_error) . '</p></div>';
                } elseif (count($applications) === 0) {
                    echo '<div class="msg" role="status"><p>No applications found.</p></div>';
                } else {
                    ?>
                    <div class="table-scroll" role="region" aria-label="Applications (scrollable)" tabindex="0">
                        <table class="data-table manage-table">
                            <caption>Submitted Expressions of Interest</caption>
                            <thead>
                                <tr>
                                    <th scope="col">EOI #</th>
                                    <th scope="col">Job ref</th>
                                    <th scope="col">Applicant name</th>
                                    <th scope="col">Date of birth</th>
                                    <th scope="col">Gender</th>
                                    <th scope="col">Address</th>
                                    <th scope="col">Email</th>
                                    <th scope="col">Phone</th>
                                    <th scope="col">Skills</th>
                                    <th scope="col">Other skills</th>
                                    <th scope="col">Status</th>
                                    <th scope="col">Submitted</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php
                            foreach ($applications as $app) {
                                // Turn the 8 skill 0/1 columns into one comma-separated list.
                                $picked = [];
                                foreach ($skill_labels as $col => $label) {
                                    if (!empty($app[$col])) {
                                        $picked[] = $label;
                                    }
                                }
                                $id     = (int)$app['EOInumber'];
                                $addr   = $app['street'] . ', ' . $app['suburb'] . ' ' . $app['state'] . ' ' . $app['postcode'];
                                $skills = count($picked) > 0 ? implode(', ', $picked) : 'None listed';
                                $other  = trim((string)($app['other_skills'] ?? ''));
                                $other  = ($other !== '') ? $other : 'None';

                                // Build the 3 status <option> tags with the current status selected.
                                $status_html = '';
                                foreach (STATUSES as $st) {
                                    $sel          = ($app['status'] === $st) ? ' selected' : '';
                                    $status_html .= '<option value="' . e($st) . '"' . $sel . '>' . e($st) . '</option>';
                                }

                                echo '<tr>'
                                   . '<th scope="row">' . $id . '</th>'
                                   . '<td>' . e($app['job_ref']) . '</td>'
                                   . '<td>' . e($app['first_name'] . ' ' . $app['last_name']) . '</td>'
                                   . '<td>' . e($app['dob_formatted']) . '</td>'
                                   . '<td>' . e($app['gender']) . '</td>'
                                   . '<td>' . e($addr) . '</td>'
                                   . '<td>' . e($app['email']) . '</td>'
                                   . '<td>' . e($app['phone']) . '</td>'
                                   . '<td>' . e($skills) . '</td>'
                                   . '<td>' . e($other) . '</td>'
                                   . '<td><form class="status-form" action="manage.php" method="post">'
                                   . $csrf_input
                                   . '<input type="hidden" name="action" value="update_status">'
                                   . '<input type="hidden" name="eoi" value="' . $id . '">'
                                   . '<label class="visually-hidden" for="status-' . $id . '">Status for application ' . $id . '</label>'
                                   . '<select id="status-' . $id . '" name="status">' . $status_html . '</select>'
                                   . '<button class="btn" type="submit">Update</button>'
                                   . '</form></td>'
                                   . '<td>' . e($app['submitted_at']) . '</td>'
                                   . '</tr>';
                            }
                            ?>
                            </tbody>
                        </table>
                    </div>
                    <?php
                }
                ?>
            </section>

            <!-- BULK DELETE BY JOB REFERENCE (POST + CSRF + 2-STEP CONFIRMATION) -->
            <section class="manage-delete" aria-labelledby="delete-heading">
                <h2 id="delete-heading">Delete applications by job reference</h2>
                <p>Remove every application submitted for a specific job reference. You will be asked to confirm on the next screen.</p>
                <form class="manage-delete-form" action="manage.php" method="post">
                    <?php echo $csrf_input; ?>
                    <input type="hidden" name="action" value="delete_request">
                    <div class="manage-field">
                        <label for="delete-job-ref">Job reference</label>
                        <input type="text" id="delete-job-ref" name="job_ref" maxlength="5" placeholder="e.g. LL101">
                    </div>
                    <button class="btn btn--danger" type="submit">Delete applications</button>
                </form>
            </section>
        </div>
<?php include __DIR__ . '/footer.inc'; ?>
