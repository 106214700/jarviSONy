<?php
// about.php | owner: Quan | Part 1 About page converted to load from MySQL `about` table

// STEP 1: Page metadata used by header.inc and nav.inc (contract A6).
$page_title       = "About";
$body_class       = "page-about";
$active_page      = "about";
$meta_description = 'Meet team jarviSONy: members, contributions, quotes, group photo and fun facts.';
$extra_head = <<<'HTML'
  <!-- EMBEDDED CSS SLOT: italicize the group photo caption on About page. -->
  <style>
    /* apply for class page-about and about figure figcaption only, not body or other elements */
    .page-about .about-figure figcaption {
      font-style: italic;
    }
  </style>
HTML;

// STEP 2: Load shared helpers (db_connect, e, session helpers).
require_once __DIR__ . '/functions.php';

// STEP 3: Load all team members from the `about` table ordered by member_id.
$members  = [];
$db_error = '';

$conn = db_connect();
if (!$conn) {
    $db_error = 'Team information is temporarily unavailable. Please try again later.';
} else {
    $sql    = "SELECT member_id, student_id, full_name, role_title,
                      part1_contribution, part2_contribution,
                      quote_vi, quote_en, dream_job, coding_snack, hometown
               FROM about
               ORDER BY member_id ASC";
    $result = mysqli_query($conn, $sql);

    if (!$result) {
        error_log('about.php query failed: ' . mysqli_error($conn));
        $db_error = 'Team information could not be loaded right now. Please try again later.';
    } else {
        while ($row = mysqli_fetch_assoc($result)) {
            $members[] = $row;
        }
        mysqli_free_result($result);
    }

    mysqli_close($conn);
}

// STEP 4: Output shared header (replaces Part 1 <head>, <header>, <nav>, and opening <main>).
include __DIR__ . '/header.inc';
?>
    <div class="container stack">
      <h1>About our team</h1>

      <!-- SECTION 1: NESTED LIST for group details -->
      <section aria-labelledby="about-group">
        <!-- Inline CSS example as required by contract -->
        <h2 id="about-group" style="margin-top: 2rem;">Our group</h2>
        <div class="about-group">
          <ul>
            <li>Group name: jarviSONy
              <ul>
                <li>Class day and time: Saturday Morning</li>
              </ul>
            </li>
          </ul>
        </div>
      </section>

      <!-- SECTION 2: DEFINITION LIST for each member (loaded from `about` table) -->
      <section aria-labelledby="about-members">
        <h2 id="about-members">Contributions</h2>
        <?php
        if ($db_error !== '') {
            echo '<div class="msg msg--error" role="alert"><p>' . e($db_error) . '</p></div>' . "\n";
        } elseif (count($members) === 0) {
            echo '<div class="msg" role="status"><p>No team member records were found in the database.</p></div>' . "\n";
        } else {
            echo '<dl class="about-members">' . "\n";

            foreach ($members as $member) {
                $name    = e($member['full_name']);
                $id      = e($member['student_id']);
                $role    = e($member['role_title']);
                $part1   = e($member['part1_contribution']);
                $part2   = e($member['part2_contribution']);
                $quoteVi = e($member['quote_vi']);
                $quoteEn = e($member['quote_en']);

                echo '  <dt>' . $name . ' <span class="about-id">' . $id . '</span></dt>' . "\n";
                echo '  <dd class="about-role"><strong>Role:</strong> ' . $role . '</dd>' . "\n";
                echo '  <dd class="about-contrib"><strong>Part 1 contribution:</strong> ' . $part1 . '</dd>' . "\n";
                echo '  <dd class="about-contrib"><strong>Part 2 contribution:</strong> ' . $part2 . '</dd>' . "\n";
                echo '  <dd>' . "\n";
                echo '    <blockquote lang="vi"><p>' . $quoteVi . '</p></blockquote>' . "\n";
                echo '    <p class="about-quote-en" lang="en">English: <q>' . $quoteEn . '</q> <cite>Vietnamese proverb</cite></p>' . "\n";
                echo '  </dd>' . "\n";
            }

            echo '</dl>' . "\n";
        }
        ?>
      </section>

      <!-- SECTION 3: GROUP PHOTO -->
      <section aria-labelledby="about-photo">
        <h2 id="about-photo">Our photo</h2>
        <figure class="about-figure">
          <img src="images/group_photo.jpg"
            alt="The four members of team jarviSONy and their lecturer gathered around a computer screen in a classroom"
            width="650" height="480">
          <figcaption>Figure 1: Team jarviSONy: Vinh, Nguyen, Dung and Quan.</figcaption>
        </figure>
      </section>

      <!-- SECTION 4: FUN FACTS TABLE (loaded from `about` table) -->
      <section aria-labelledby="about-facts">
        <h2 id="about-facts">Fun facts</h2>
        <?php
        if ($db_error !== '') {
            echo '<div class="msg msg--error" role="alert"><p>' . e($db_error) . '</p></div>' . "\n";
        } elseif (count($members) === 0) {
            echo '<div class="msg" role="status"><p>No team fun facts are available right now.</p></div>' . "\n";
        } else {
            echo '<div class="table-scroll" role="region" aria-label="Fun facts table (scrollable)" tabindex="0">' . "\n";
            echo '  <table class="about-table">' . "\n";
            echo '    <caption>Fun facts about each team member</caption>' . "\n";
            echo '    <thead>' . "\n";
            echo '      <tr>' . "\n";
            echo '        <th scope="col">Member</th>' . "\n";
            echo '        <th scope="col">Dream job</th>' . "\n";
            echo '        <th scope="col">Coding snack</th>' . "\n";
            echo '        <th scope="col">Hometown</th>' . "\n";
            echo '      </tr>' . "\n";
            echo '    </thead>' . "\n";
            echo '    <tbody>' . "\n";

            foreach ($members as $member) {
                $name     = e($member['full_name']);
                $dreamJob = e($member['dream_job']);
                $snack    = e($member['coding_snack']);
                $hometown = e($member['hometown']);

                echo '      <tr>' . "\n";
                echo '        <th scope="row">' . $name . '</th>' . "\n";
                echo '        <td>' . $dreamJob . '</td>' . "\n";
                echo '        <td>' . $snack . '</td>' . "\n";
                echo '        <td>' . $hometown . '</td>' . "\n";
                echo '      </tr>' . "\n";
            }

            echo '    </tbody>' . "\n";
            echo '  </table>' . "\n";
            echo '</div>' . "\n";
        }
        ?>
      </section>
    </div>
<?php include __DIR__ . '/footer.inc'; ?>
