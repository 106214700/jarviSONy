<?php
/*
 * search.php | Nguyen Khoa Nguyen | Keyword search across the jobs table using prepared LIKE statements
 */

$page_title       = 'Search results';
$body_class       = 'page-jobs';
$active_page      = 'jobs';
$meta_description = 'Search open job roles at Pedapigogy Learn by keyword, reference number or skill.';

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/job_functions.php';

$raw_q         = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
$was_truncated = false;
$q_len         = function_exists('mb_strlen') ? mb_strlen($raw_q, 'UTF-8') : strlen($raw_q);

if ($q_len > 100) {
    $q             = function_exists('mb_substr') ? mb_substr($raw_q, 0, 100, 'UTF-8') : substr($raw_q, 0, 100);
    $was_truncated = true;
} else {
    $q = $raw_q;
}

$matches  = [];
$db_error = false;

if ($q !== '') {
    $conn = db_connect();
    if (!$conn) {
        $db_error = true;
    } else {
        // Escape SQL LIKE wildcards (% and _) and backslash in the user's keyword before wrapping in %.
        $like = '%' . addcslashes($q, '%_\\') . '%';

        $sql = 'SELECT * FROM jobs
                WHERE title LIKE ?
                   OR summary LIKE ?
                   OR job_ref LIKE ?
                   OR responsibilities LIKE ?
                   OR essential_reqs LIKE ?
                   OR preferable_reqs LIKE ?
                ORDER BY job_ref ASC';

        $stmt = mysqli_prepare($conn, $sql);
        if (!$stmt) {
            error_log('Search prepare failed: ' . mysqli_error($conn));
            $db_error = true;
        } else {
            mysqli_stmt_bind_param($stmt, 'ssssss', $like, $like, $like, $like, $like, $like);
            if (!mysqli_stmt_execute($stmt)) {
                error_log('Search execute failed: ' . mysqli_stmt_error($stmt));
                $db_error = true;
            } else {
                $result = mysqli_stmt_get_result($stmt);
                if ($result !== false) {
                    while ($row = mysqli_fetch_assoc($result)) {
                        $matches[] = $row;
                    }
                }
            }
            mysqli_stmt_close($stmt);
        }
        mysqli_close($conn);
    }
}

$match_count = count($matches);

include __DIR__ . '/header.inc';
?>
        <div class="container jobs-wrap">
            <h1>Job search</h1>

            <form class="jobs-search" role="search" action="search.php" method="get">
                <label class="jobs-search__label" for="q">Search open roles</label>
                <div class="jobs-search__controls">
                    <input type="search" id="q" name="q" value="<?php echo e($q); ?>" placeholder="Keyword, skill or reference (e.g. accessibility, LL101)">
                    <button class="btn" type="submit">Search</button>
                </div>
            </form>

<?php if ($was_truncated): ?>
            <div class="msg" role="status">
                <p>Search keywords are limited to 100 characters. Showing results for the first 100 characters.</p>
            </div>
<?php endif; ?>

<?php if ($q === ''): ?>
            <div class="msg" role="status">
                <p>Please enter a keyword above to search open positions, or <a href="jobs.php">browse all jobs</a>.</p>
            </div>
<?php elseif ($db_error): ?>
            <div class="msg msg--error" role="alert">
                <p>Sorry, we could not run your search right now. Please try again later or return to <a href="jobs.php">all jobs</a>.</p>
            </div>
<?php else: ?>
            <section aria-labelledby="search-results-heading">
                <h2 id="search-results-heading" role="status"><?php echo (int)$match_count; ?> <?php echo ($match_count === 1) ? 'result' : 'results'; ?> for &ldquo;<?php echo e($q); ?>&rdquo;</h2>
<?php if ($match_count === 0): ?>
                <div class="msg" role="status">
                    <p>No jobs match &ldquo;<?php echo e($q); ?>&rdquo;. Try searching for <strong>accessibility</strong>, <strong>tutor</strong>, <strong>mathematics</strong> or <strong>developer</strong>, or <a href="jobs.php">view all open positions</a>.</p>
                </div>
<?php else: ?>
<?php foreach ($matches as $job_row): ?>
<?php render_job_card($job_row); ?>
<?php endforeach; ?>
                <p><a href="jobs.php">Back to all open positions</a></p>
<?php endif; ?>
            </section>
<?php endif; ?>
        </div>
<?php include __DIR__ . '/footer.inc'; ?>
