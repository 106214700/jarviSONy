<?php
declare(strict_types=1);

// jobs.php | owner: Nguyen | Dynamic job listings from the `jobs` table + search bar (guide Part B5)
$page_title       = "Jobs";
$body_class       = "page-jobs";
$active_page      = "jobs";
$meta_description = 'Open roles at Pedapigogy Learn: explore current engineering, design and teaching positions.';
$extra_head = <<<'HTML'
<style>
    #job-LL101,
    #job-LL102,
    #job-LL103,
    #job-LL104 {
      scroll-margin-top: 1rem;
    }
  </style>
HTML;

require_once __DIR__ . "/functions.php";
require_once __DIR__ . "/job_functions.php";

$rows     = [];
$db_error = false;

$conn = db_connect();
if (!$conn) {
    $db_error = true;
} else {
    $result = mysqli_query($conn, "SELECT * FROM jobs ORDER BY job_ref");
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $rows[] = $row;
        }
        mysqli_free_result($result);
    } else {
        error_log('jobs.php query failed: ' . mysqli_error($conn));
        $db_error = true;
    }
    mysqli_close($conn);
}

$count = count($rows);

include __DIR__ . "/header.inc";
?>
    <div class="container jobs-wrap">
      <h1>Careers at Pedapigogy Learn</h1>
<?php if (!$db_error && $count > 0): ?>
      <p class="jobs-intro">We have <?php echo $count; ?> open <?php echo ($count === 1) ? 'role' : 'roles'; ?>. Each one helps us build online education that is accessible and inclusive. Read the details, then use the reference number on the Apply page.</p>
<?php else: ?>
      <p class="jobs-intro">Each role at Pedapigogy Learn helps us build online education that is accessible and inclusive. Read the details, then use the reference number on the Apply page.</p>
<?php endif; ?>

      <!-- Search bar: GET form sending keyword q to search.php -->
      <form class="jobs-search" role="search" action="search.php" method="get">
        <label for="q">Search jobs</label>
        <input type="search" id="q" name="q" maxlength="100" placeholder="e.g. accessibility">
        <button class="btn" type="submit">Search</button>
      </form>

      <!-- ASIDE (required): floated right, 25% wide, with margin, padding and border. -->
      <aside class="jobs-aside" aria-labelledby="aside-title">
        <h2 id="aside-title">Working here</h2>
        <p>Hybrid work, a yearly learning budget and a team that reviews each other's work with care.</p>
        <p style="font-size: var(--text-sm);">Pedapigogy Learn encourages applications from Aboriginal and Torres Strait Islander peoples.</p>
      </aside>

      <section aria-labelledby="open-roles">
        <h2 id="open-roles">Open positions</h2>
<?php if ($db_error): ?>
        <p class="msg msg--error" role="alert">Sorry, job listings are not available right now. Please try again later.</p>
<?php elseif ($count === 0): ?>
        <p class="msg" role="status">There are no open positions at the moment. Please check back soon.</p>
<?php else: ?>
<?php foreach ($rows as $row) { render_job_card($row); } ?>
<?php endif; ?>
      </section>

      <section aria-labelledby="how-to-apply">
        <h2 id="how-to-apply">How to apply</h2>
        <ol class="jobs-steps">
          <li>Choose a role and note its reference number (LL101, LL102, LL103 or LL104).</li>
          <li>Check that you meet the essential requirements.</li>
          <li>Open the <a href="apply.php">Apply page</a> and fill in the form, including the reference number.</li>
          <li>Submit the form. We will confirm that we received it.</li>
        </ol>
      </section>
    </div>
<?php include __DIR__ . "/footer.inc"; ?>
