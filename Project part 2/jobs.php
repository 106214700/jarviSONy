<?php
/*
 * jobs.php | Nguyen Khoa Nguyen | Dynamic careers listing loaded from the jobs table with keyword search
 */

$page_title       = 'Jobs';
$body_class       = 'page-jobs';
$active_page      = 'jobs';
$meta_description = 'Open roles at Pedapigogy Learn: explore current engineering, design and teaching positions.';
$extra_head       = '    <style>
        .jobs-job {
            scroll-margin-top: 1rem;
        }
    </style>';

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/job_functions.php';

$jobs     = [];
$db_error = false;

$conn = db_connect();
if (!$conn) {
    $db_error = true;
} else {
    $result = mysqli_query($conn, 'SELECT * FROM jobs ORDER BY job_ref ASC');
    if ($result === false) {
        error_log('Jobs query failed: ' . mysqli_error($conn));
        $db_error = true;
    } else {
        while ($row = mysqli_fetch_assoc($result)) {
            $jobs[] = $row;
        }
        mysqli_free_result($result);
    }
    mysqli_close($conn);
}

$job_count = count($jobs);

include __DIR__ . '/header.inc';
?>
        <div class="container jobs-wrap">
            <h1>Careers at Pedapigogy Learn</h1>
<?php if (!$db_error && $job_count > 0): ?>
            <p class="jobs-intro">We currently have <?php echo (int)$job_count; ?> open <?php echo ($job_count === 1) ? 'role' : 'roles'; ?>. Each one helps us build online education that is accessible and inclusive. Read the details, then use the reference number on the Apply page.</p>
<?php else: ?>
            <p class="jobs-intro">Every role at Pedapigogy Learn helps build online education that is accessible and inclusive. Read the details below or search by keyword.</p>
<?php endif; ?>

            <form class="jobs-search" role="search" action="search.php" method="get">
                <label class="jobs-search__label" for="q">Search open roles</label>
                <div class="jobs-search__controls">
                    <input type="search" id="q" name="q" placeholder="Keyword, skill or reference (e.g. accessibility, LL101)">
                    <button class="btn" type="submit">Search</button>
                </div>
            </form>

            <!-- Floated aside (25% wide on desktop, full width on narrow screens). -->
            <aside class="jobs-aside" aria-labelledby="aside-title">
                <h2 id="aside-title">Working here</h2>
                <p>Hybrid work, a yearly learning budget and a team that reviews each other's work with care.</p>
                <p style="font-size: var(--text-sm);">Pedapigogy Learn encourages applications from Aboriginal and Torres Strait Islander peoples.</p>
            </aside>

            <section aria-labelledby="open-roles">
                <h2 id="open-roles">Open positions</h2>
<?php if ($db_error): ?>
                <div class="msg msg--error" role="alert">
                    <p>Sorry, we could not load our job listings right now. Please try again shortly.</p>
                </div>
<?php elseif ($job_count === 0): ?>
                <div class="msg" role="status">
                    <p>There are no open positions at the moment. Please check back soon.</p>
                </div>
<?php else: ?>
<?php foreach ($jobs as $job_row): ?>
<?php render_job_card($job_row); ?>
<?php endforeach; ?>
<?php endif; ?>
            </section>

            <section aria-labelledby="how-to-apply">
                <h2 id="how-to-apply">How to apply</h2>
                <ol class="jobs-steps">
                    <li>Choose a role and note its reference number (for example LL101).</li>
                    <li>Check that you meet the essential requirements.</li>
                    <li>Open the <a href="apply.php">Apply page</a> and fill in the form, including the reference number.</li>
                    <li>Submit the form. You will receive a unique Expression of Interest (EOI) number on screen.</li>
                </ol>
            </section>
        </div>
<?php include __DIR__ . '/footer.inc'; ?>
