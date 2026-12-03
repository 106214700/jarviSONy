<?php
/*
 * manage.php | Bui Minh Quan | Login-protected HR manager portal to list, filter, sort, update status and delete EOIs
 */

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';
require_login();

// Helper to preserve active GET filter/sort parameters across POST redirects.
$build_return_url = static function (array $extra_params = []): string {
    $keep = [];
    foreach (['job_ref', 'first_name', 'last_name', 'sort', 'dir'] as $k) {
        if (isset($_GET[$k]) && is_string($_GET[$k]) && trim($_GET[$k]) !== '') {
            $keep[$k] = trim($_GET[$k]);
        }
    }
    foreach ($extra_params as $ek => $ev) {
        $keep[$ek] = (string)$ev;
    }
    return 'manage.php' . (count($keep) > 0 ? ('?' . http_build_query($keep)) : '');
};

$page_title       = 'Manage applications';
$body_class       = 'page-manage';
$active_page      = 'manage';
$meta_description = 'HR recruitment management dashboard for Pedapigogy Learn.';

// Handle POST actions BEFORE any HTML output (with anti-CSRF verification).
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $action = isset($_POST['action']) && is_string($_POST['action']) ? $_POST['action'] : '';

    if ($action === 'delete_cancel') {
        redirect($build_return_url(['msg' => 'delete_cancelled']));
    }

    $conn = db_connect();
    if (!$conn) {
        redirect($build_return_url(['msg' => 'db_error']));
    }

    // Action 1: Change an EOI status (whitelist against STATUSES + prepared UPDATE).
    if ($action === 'update_status') {
        $raw_id     = $_POST['EOInumber'] ?? ($_POST['eoi'] ?? 0);
        $eoi_id     = is_scalar($raw_id) ? (int)$raw_id : 0;
        $new_status = isset($_POST['status']) && is_string($_POST['status']) ? $_POST['status'] : '';

        if ($eoi_id <= 0 || !in_array($new_status, STATUSES, true)) {
            mysqli_close($conn);
            redirect($build_return_url(['msg' => 'status_invalid']));
        }

        $upd_stmt = mysqli_prepare($conn, 'UPDATE eoi SET status = ? WHERE EOInumber = ?');
        if (!$upd_stmt) {
            error_log('Status update prepare failed: ' . mysqli_error($conn));
            mysqli_close($conn);
            redirect($build_return_url(['msg' => 'db_error']));
        }

        mysqli_stmt_bind_param($upd_stmt, 'si', $new_status, $eoi_id);
        $ok = mysqli_stmt_execute($upd_stmt);
        if (!$ok) {
            error_log('Status update execute failed: ' . mysqli_stmt_error($upd_stmt));
        }
        mysqli_stmt_close($upd_stmt);
        mysqli_close($conn);

        redirect($build_return_url(['msg' => $ok ? 'status_ok' : 'db_error']));
    }

    // Action 2a: First step of two-step delete by job reference (count matching rows and render confirmation page).
    if ($action === 'delete_request') {
        $raw_del_ref = $_POST['delete_job_ref'] ?? ($_POST['job_ref'] ?? '');
        $del_ref     = is_string($raw_del_ref) ? strtoupper(trim($raw_del_ref)) : '';

        if (preg_match('/^[A-Za-z0-9]{5}$/', $del_ref) !== 1) {
            mysqli_close($conn);
            redirect($build_return_url(['msg' => 'delete_invalid']));
        }

        $cnt_stmt = mysqli_prepare($conn, 'SELECT COUNT(*) AS cnt FROM eoi WHERE job_ref = ?');
        if (!$cnt_stmt) {
            $errno = mysqli_errno($conn);
            if ($errno !== 1146) {
                error_log('Delete count prepare failed: ' . mysqli_error($conn));
            }
            mysqli_close($conn);
            redirect($build_return_url(['msg' => ($errno === 1146) ? 'delete_none' : 'db_error', 'ref' => $del_ref]));
        }

        mysqli_stmt_bind_param($cnt_stmt, 's', $del_ref);
        mysqli_stmt_execute($cnt_stmt);
        $cnt_res   = mysqli_stmt_get_result($cnt_stmt);
        $cnt_row   = $cnt_res ? mysqli_fetch_assoc($cnt_res) : null;
        $row_count = $cnt_row ? (int)$cnt_row['cnt'] : 0;
        mysqli_stmt_close($cnt_stmt);
        mysqli_close($conn);

        if ($row_count === 0) {
            redirect($build_return_url(['msg' => 'delete_none', 'ref' => $del_ref]));
        }

        csrf_token();
        $page_title = 'Confirm deletion';
        include __DIR__ . '/header.inc';
?>
        <div class="container manage-wrap">
            <h1>Confirm deletion</h1>
            <div class="msg msg--error" role="alert">
                <p><strong>Delete <?php echo (int)$row_count; ?> <?php echo ($row_count === 1) ? 'application' : 'applications'; ?> for job reference <?php echo e($del_ref); ?>?</strong></p>
                <p>This action permanently removes every Expression of Interest for <?php echo e($del_ref); ?> and cannot be undone.</p>
            </div>
            <form class="manage-confirm-form" action="manage.php" method="post">
                <?php echo csrf_field() . "\n"; ?>
                <input type="hidden" name="delete_job_ref" value="<?php echo e($del_ref); ?>">
                <div class="manage-confirm-actions">
                    <button class="btn btn--danger" type="submit" name="action" value="delete_confirm">Confirm delete (<?php echo (int)$row_count; ?>)</button>
                    <button class="btn btn--secondary" type="submit" name="action" value="delete_cancel">Cancel</button>
                </div>
            </form>
        </div>
<?php
        include __DIR__ . '/footer.inc';
        exit;
    }

    // Action 2b: Second step of two-step delete (execute prepared DELETE and report affected rows).
    if ($action === 'delete_confirm') {
        $raw_del_ref = $_POST['delete_job_ref'] ?? ($_POST['job_ref'] ?? '');
        $del_ref     = is_string($raw_del_ref) ? strtoupper(trim($raw_del_ref)) : '';

        if (preg_match('/^[A-Za-z0-9]{5}$/', $del_ref) !== 1) {
            mysqli_close($conn);
            redirect($build_return_url(['msg' => 'delete_invalid']));
        }

        $del_stmt = mysqli_prepare($conn, 'DELETE FROM eoi WHERE job_ref = ?');
        if (!$del_stmt) {
            $errno = mysqli_errno($conn);
            if ($errno !== 1146) {
                error_log('Delete execute prepare failed: ' . mysqli_error($conn));
            }
            mysqli_close($conn);
            redirect($build_return_url(['msg' => ($errno === 1146) ? 'delete_none' : 'db_error', 'ref' => $del_ref]));
        }

        mysqli_stmt_bind_param($del_stmt, 's', $del_ref);
        $ok       = mysqli_stmt_execute($del_stmt);
        $affected = $ok ? mysqli_stmt_affected_rows($del_stmt) : 0;
        if (!$ok) {
            error_log('Delete execute failed: ' . mysqli_stmt_error($del_stmt));
        }
        mysqli_stmt_close($del_stmt);
        mysqli_close($conn);

        if (!$ok) {
            redirect($build_return_url(['msg' => 'db_error']));
        }
        redirect($build_return_url([
            'msg'   => 'delete_ok',
            'count' => max(0, (int)$affected),
            'ref'   => $del_ref,
        ]));
    }

    mysqli_close($conn);
    redirect('manage.php');
}

// Ensure CSRF token exists in session before sending output headers.
csrf_token();

// Whitelisted status / error banners after redirect-after-POST.
$msg_code = isset($_GET['msg']) && is_string($_GET['msg']) ? $_GET['msg'] : '';
$msg_ref  = '';
if (isset($_GET['ref']) && is_string($_GET['ref']) && preg_match('/^[A-Za-z0-9]{5}$/', $_GET['ref']) === 1) {
    $msg_ref = strtoupper($_GET['ref']);
}
$msg_count = isset($_GET['count']) && is_scalar($_GET['count']) ? max(0, (int)$_GET['count']) : 0;

$banner_text = '';
$banner_type = '';
if ($msg_code === 'status_ok') {
    $banner_text = 'Application status updated successfully.';
    $banner_type = 'success';
} elseif ($msg_code === 'status_invalid') {
    $banner_text = 'Invalid status choice or EOI number. No changes were saved.';
    $banner_type = 'error';
} elseif ($msg_code === 'delete_ok') {
    $ref_label   = ($msg_ref !== '') ? (' for ' . $msg_ref) : '';
    $banner_text = 'Deleted ' . $msg_count . ' ' . (($msg_count === 1) ? 'application' : 'applications') . $ref_label . '.';
    $banner_type = 'success';
} elseif ($msg_code === 'delete_none') {
    $ref_label   = ($msg_ref !== '') ? (' for ' . $msg_ref) : '';
    $banner_text = 'No applications were found' . $ref_label . '. Nothing was deleted.';
    $banner_type = 'info';
} elseif ($msg_code === 'delete_invalid') {
    $banner_text = 'Please enter a valid 5-character job reference (for example LL101) to delete.';
    $banner_type = 'error';
} elseif ($msg_code === 'delete_cancelled') {
    $banner_text = 'Deletion cancelled. No applications were removed.';
    $banner_type = 'info';
} elseif ($msg_code === 'db_error') {
    $banner_text = 'Sorry, we could not complete that database action right now.';
    $banner_type = 'error';
}

// Read optional GET filters (trimmed and bounded in length).
$cut_str = static function (string $s, int $max): string {
    return function_exists('mb_substr') ? mb_substr($s, 0, $max, 'UTF-8') : substr($s, 0, $max);
};

$filter_job_ref    = isset($_GET['job_ref']) && is_string($_GET['job_ref']) ? strtoupper($cut_str(trim($_GET['job_ref']), 5)) : '';
$filter_first_name = isset($_GET['first_name']) && is_string($_GET['first_name']) ? $cut_str(trim($_GET['first_name']), 20) : '';
$filter_last_name  = isset($_GET['last_name']) && is_string($_GET['last_name']) ? $cut_str(trim($_GET['last_name']), 20) : '';

// Sort field and direction chosen strictly from fixed whitelists (invalid values fall back to EOInumber ASC).
$sort_whitelist = [
    'EOInumber'    => 'EOInumber',
    'job_ref'      => 'job_ref',
    'first_name'   => 'first_name',
    'last_name'    => 'last_name',
    'dob'          => 'dob',
    'status'       => 'status',
    'submitted_at' => 'submitted_at',
    'submitted'    => 'submitted_at',
];

$requested_sort = isset($_GET['sort']) && is_string($_GET['sort']) ? $_GET['sort'] : 'EOInumber';
$sort_col       = $sort_whitelist[$requested_sort] ?? 'EOInumber';
$sort_ui_key    = ($sort_col === 'submitted_at') ? 'submitted_at' : $sort_col;

$requested_dir = isset($_GET['dir']) && is_string($_GET['dir']) ? strtolower($_GET['dir']) : 'asc';
$sort_dir      = ($requested_dir === 'desc') ? 'DESC' : 'ASC';
$sort_dir_ui   = ($sort_dir === 'DESC') ? 'desc' : 'asc';

// Build dynamic prepared SELECT safely: only fixed strings enter SQL, user inputs are bound with ?.
$where_clauses = [];
$bind_types    = '';
$bind_values   = [];

if ($filter_job_ref !== '') {
    $where_clauses[] = 'job_ref = ?';
    $bind_types     .= 's';
    $bind_values[]   = $filter_job_ref;
}
if ($filter_first_name !== '') {
    $where_clauses[] = 'first_name LIKE ?';
    $bind_types     .= 's';
    $bind_values[]   = '%' . addcslashes($filter_first_name, '%_\\') . '%';
}
if ($filter_last_name !== '') {
    $where_clauses[] = 'last_name LIKE ?';
    $bind_types     .= 's';
    $bind_values[]   = '%' . addcslashes($filter_last_name, '%_\\') . '%';
}

$eoi_rows      = [];
$list_db_error = false;

$conn = db_connect();
if (!$conn) {
    $list_db_error = true;
} else {
    $sql = "SELECT EOInumber, job_ref, first_name, last_name,
                   DATE_FORMAT(dob, '%d/%m/%Y') AS dob_formatted,
                   gender, street, suburb, state, postcode, email, phone,
                   skill_html, skill_css, skill_accessibility, skill_responsive,
                   skill_git, skill_wireframing, skill_research, skill_writing,
                   other_skills, status,
                   DATE_FORMAT(submitted_at, '%d/%m/%Y %H:%i') AS submitted_formatted
            FROM eoi";

    if (count($where_clauses) > 0) {
        $sql .= ' WHERE ' . implode(' AND ', $where_clauses);
    }
    $sql .= ' ORDER BY ' . $sort_col . ' ' . $sort_dir;

    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        // MySQL error 1146 = table eoi does not exist yet -> treat as empty list per brief.
        if (mysqli_errno($conn) !== 1146) {
            error_log('Manage list prepare failed: ' . mysqli_error($conn));
            $list_db_error = true;
        }
    } else {
        if ($bind_types !== '') {
            mysqli_stmt_bind_param($stmt, $bind_types, ...$bind_values);
        }
        if (!mysqli_stmt_execute($stmt)) {
            error_log('Manage list execute failed: ' . mysqli_stmt_error($stmt));
            $list_db_error = true;
        } else {
            $res = mysqli_stmt_get_result($stmt);
            if ($res !== false) {
                while ($row = mysqli_fetch_assoc($res)) {
                    $eoi_rows[] = $row;
                }
            }
        }
        mysqli_stmt_close($stmt);
    }
    mysqli_close($conn);
}

// Single lookup array used in one loop to turn the 8 skill flags into a readable summary.
$skill_column_labels = [
    'skill_html'          => 'HTML5',
    'skill_css'           => 'CSS3',
    'skill_accessibility' => 'Accessibility',
    'skill_responsive'    => 'Responsive',
    'skill_git'           => 'Git',
    'skill_wireframing'   => 'Wireframing',
    'skill_research'      => 'Research',
    'skill_writing'       => 'Writing',
];

$sort_options = [
    'EOInumber'    => 'EOI number',
    'job_ref'      => 'Job reference',
    'first_name'   => 'First name',
    'last_name'    => 'Last name',
    'dob'          => 'Date of birth',
    'status'       => 'Status',
    'submitted_at' => 'Date submitted',
];

// Keep current GET query string on per-row status update forms so filters remain active after updating.
$status_form_action = $build_return_url();

include __DIR__ . '/header.inc';
?>
        <div class="container manage-wrap">
            <div class="manage-topbar">
                <h1>Manage applications</h1>
                <p class="manage-user">Logged in as <strong><?php echo e($_SESSION['username'] ?? 'admin'); ?></strong> &middot; <a href="logout.php">Logout</a></p>
            </div>

<?php if ($banner_text !== ''): ?>
            <div class="msg<?php echo ($banner_type === 'error') ? ' msg--error' : (($banner_type === 'success') ? ' msg--success' : ''); ?>" role="<?php echo ($banner_type === 'error') ? 'alert' : 'status'; ?>">
                <p><?php echo e($banner_text); ?></p>
            </div>
<?php endif; ?>

            <!-- Filter and sort form (GET, safe read-only query) -->
            <section aria-labelledby="filter-heading">
                <h2 id="filter-heading">Search, filter and sort</h2>
                <form class="manage-filters" role="search" action="manage.php" method="get">
                    <div class="manage-field">
                        <label for="filter-job-ref">Job reference</label>
                        <input type="text" id="filter-job-ref" name="job_ref" value="<?php echo e($filter_job_ref); ?>" placeholder="e.g. LL101">
                    </div>
                    <div class="manage-field">
                        <label for="filter-first-name">First name</label>
                        <input type="text" id="filter-first-name" name="first_name" value="<?php echo e($filter_first_name); ?>" placeholder="e.g. Mai">
                    </div>
                    <div class="manage-field">
                        <label for="filter-last-name">Last name</label>
                        <input type="text" id="filter-last-name" name="last_name" value="<?php echo e($filter_last_name); ?>" placeholder="e.g. Pham">
                    </div>
                    <div class="manage-field">
                        <label for="sort-by">Sort by</label>
                        <select id="sort-by" name="sort">
<?php foreach ($sort_options as $s_key => $s_label): ?>
                            <option value="<?php echo e($s_key); ?>"<?php echo ($sort_ui_key === $s_key) ? ' selected' : ''; ?>><?php echo e($s_label); ?></option>
<?php endforeach; ?>
                        </select>
                    </div>
                    <div class="manage-field">
                        <label for="sort-dir">Direction</label>
                        <select id="sort-dir" name="dir">
                            <option value="asc"<?php echo ($sort_dir_ui === 'asc') ? ' selected' : ''; ?>>Ascending</option>
                            <option value="desc"<?php echo ($sort_dir_ui === 'desc') ? ' selected' : ''; ?>>Descending</option>
                        </select>
                    </div>
                    <div class="manage-filter-actions">
                        <button class="btn" type="submit">Show</button>
                        <a class="btn btn--secondary" href="manage.php">Clear</a>
                    </div>
                </form>
            </section>

            <!-- Results table -->
            <section aria-labelledby="results-heading">
                <h2 id="results-heading">Applications (<?php echo (int)count($eoi_rows); ?>)</h2>
<?php if ($list_db_error): ?>
                <div class="msg msg--error" role="alert">
                    <p>Sorry, we could not load applications right now. Please check the database connection and try again.</p>
                </div>
<?php elseif (count($eoi_rows) === 0): ?>
                <div class="msg" role="status">
                    <p>No applications found.</p>
                </div>
<?php else: ?>
                <div class="table-scroll" role="region" aria-label="Applications (scrollable)" tabindex="0">
                    <table class="data-table manage-table">
                        <caption>Submitted Expressions of Interest</caption>
                        <thead>
                            <tr>
                                <th scope="col">EOInumber</th>
                                <th scope="col">Job ref</th>
                                <th scope="col">Name</th>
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
<?php foreach ($eoi_rows as $row): ?>
<?php
    $eoi_num = (int)$row['EOInumber'];
    $active_skills = [];
    foreach ($skill_column_labels as $col_name => $label_text) {
        if (!empty($row[$col_name])) {
            $active_skills[] = $label_text;
        }
    }
    $skills_display = count($active_skills) > 0 ? implode(', ', $active_skills) : 'None';
    $other_display  = ($row['other_skills'] !== null && trim((string)$row['other_skills']) !== '')
        ? (string)$row['other_skills']
        : '—';
    $full_address   = $row['street'] . ', ' . $row['suburb'] . ', ' . $row['state'] . ' ' . $row['postcode'];
?>
                            <tr>
                                <td><?php echo $eoi_num; ?></td>
                                <td><strong><?php echo e($row['job_ref']); ?></strong></td>
                                <td><?php echo e($row['first_name'] . ' ' . $row['last_name']); ?></td>
                                <td><?php echo e($row['dob_formatted']); ?></td>
                                <td><?php echo e($row['gender']); ?></td>
                                <td><?php echo e($full_address); ?></td>
                                <td><a href="mailto:<?php echo e($row['email']); ?>"><?php echo e($row['email']); ?></a></td>
                                <td><?php echo e($row['phone']); ?></td>
                                <td><?php echo e($skills_display); ?></td>
                                <td><?php echo e($other_display); ?></td>
                                <td>
                                    <form class="status-form" action="<?php echo e($status_form_action); ?>" method="post">
                                        <?php echo csrf_field() . "\n"; ?>
                                        <input type="hidden" name="action" value="update_status">
                                        <input type="hidden" name="EOInumber" value="<?php echo $eoi_num; ?>">
                                        <label class="visually-hidden" for="status-<?php echo $eoi_num; ?>">Status for EOI <?php echo $eoi_num; ?></label>
                                        <select id="status-<?php echo $eoi_num; ?>" name="status">
<?php foreach (STATUSES as $st): ?>
                                            <option value="<?php echo e($st); ?>"<?php echo ($row['status'] === $st) ? ' selected' : ''; ?>><?php echo e($st); ?></option>
<?php endforeach; ?>
                                        </select>
                                        <button class="btn" type="submit">Update</button>
                                    </form>
                                </td>
                                <td><?php echo e($row['submitted_formatted']); ?></td>
                            </tr>
<?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
<?php endif; ?>
            </section>

            <!-- Delete all EOIs by job reference (step 1 of two-step non-JS confirmation) -->
            <section class="manage-delete" aria-labelledby="delete-heading">
                <h2 id="delete-heading">Delete applications by job reference</h2>
                <p>Remove all Expressions of Interest for a closed or cancelled job reference. You will be asked to confirm on the next screen before anything is deleted.</p>
                <form class="manage-delete-form" action="manage.php" method="post">
                    <?php echo csrf_field() . "\n"; ?>
                    <input type="hidden" name="action" value="delete_request">
                    <div class="manage-field">
                        <label for="delete-job-ref">Job reference</label>
                        <input type="text" id="delete-job-ref" name="delete_job_ref" placeholder="LL101" autocomplete="off">
                    </div>
                    <button class="btn btn--danger" type="submit">Delete matching EOIs…</button>
                </form>
            </section>
        </div>
<?php include __DIR__ . '/footer.inc'; ?>
