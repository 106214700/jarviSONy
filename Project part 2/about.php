<?php
/*
 * about.php | Bui Minh Quan | Dynamic team page loading member contributions, proverbs and fun facts from the about table
 */

$page_title       = 'About';
$body_class       = 'page-about';
$active_page      = 'about';
$meta_description = 'Meet team jarviSONy: members, Part 1 and Part 2 contributions, quotes, group photo and fun facts.';
$extra_head       = '    <style>
        /* Italicize the group photo caption on About page (carried over from Part 1). */
        .page-about .about-figure figcaption {
            font-style: italic;
        }
    </style>';

require_once __DIR__ . '/functions.php';

$members  = [];
$db_error = false;

$conn = db_connect();
if (!$conn) {
    $db_error = true;
} else {
    $result = mysqli_query($conn, 'SELECT * FROM about ORDER BY member_id ASC');
    if ($result === false) {
        error_log('About query failed: ' . mysqli_error($conn));
        $db_error = true;
    } else {
        while ($row = mysqli_fetch_assoc($result)) {
            $members[] = $row;
        }
        mysqli_free_result($result);
    }
    mysqli_close($conn);
}

include __DIR__ . '/header.inc';
?>
        <div class="container stack">
            <h1>About our team</h1>

            <!-- SECTION 1: NESTED LIST for group details -->
            <section aria-labelledby="about-group">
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

            <!-- SECTION 2: DEFINITION LIST of member contributions and quotes from the database -->
            <section aria-labelledby="about-members">
                <h2 id="about-members">Contributions</h2>
<?php if ($db_error): ?>
                <div class="msg msg--error" role="alert">
                    <p>Sorry, we could not load team member contributions right now. Please try again later.</p>
                </div>
<?php elseif (count($members) === 0): ?>
                <div class="msg" role="status">
                    <p>No team member records are currently stored in the database.</p>
                </div>
<?php else: ?>
                <dl class="about-members">
<?php foreach ($members as $member): ?>
                    <dt><?php echo e($member['full_name']); ?> <span class="about-id"><?php echo e($member['student_id']); ?></span> <span class="about-role"><?php echo e($member['role_title']); ?></span></dt>
                    <dd><strong>Part 1 contribution:</strong> <?php echo e($member['part1_contribution']); ?></dd>
                    <dd><strong>Part 2 contribution:</strong> <?php echo e($member['part2_contribution']); ?></dd>
                    <dd>
                        <blockquote lang="vi">
                            <p><?php echo e($member['quote_vi']); ?></p>
                        </blockquote>
                        <p class="about-quote-en" lang="en">English: <q><?php echo e($member['quote_en']); ?></q> <cite>Vietnamese proverb</cite></p>
                    </dd>
<?php endforeach; ?>
                </dl>
<?php endif; ?>
            </section>

            <!-- SECTION 3: GROUP PHOTO -->
            <section aria-labelledby="about-photo">
                <h2 id="about-photo">Our photo</h2>
                <figure class="about-figure">
                    <img src="images/group_photo.jpg" alt="The four members of team jarviSONy and their lecturer gathered around a computer screen in a classroom" width="650" height="480">
                    <figcaption>Figure 1: Team jarviSONy: Vinh, Nguyen, Dung and Quan.</figcaption>
                </figure>
            </section>

            <!-- SECTION 4: FUN FACTS TABLE loaded from the about table -->
            <section aria-labelledby="about-facts">
                <h2 id="about-facts">Fun facts</h2>
<?php if ($db_error): ?>
                <div class="msg msg--error" role="alert">
                    <p>Sorry, we could not load the fun facts table right now.</p>
                </div>
<?php elseif (count($members) === 0): ?>
                <div class="msg" role="status">
                    <p>No fun facts found.</p>
                </div>
<?php else: ?>
                <div class="table-scroll" role="region" aria-label="Fun facts table (scrollable)" tabindex="0">
                    <table class="about-table">
                        <caption>Fun facts about each team member</caption>
                        <thead>
                            <tr>
                                <th scope="col">Member</th>
                                <th scope="col">Dream job</th>
                                <th scope="col">Coding snack</th>
                                <th scope="col">Hometown</th>
                            </tr>
                        </thead>
                        <tbody>
<?php foreach ($members as $member): ?>
                            <tr>
                                <th scope="row"><?php echo e($member['full_name']); ?></th>
                                <td><?php echo e($member['dream_job']); ?></td>
                                <td><?php echo e($member['coding_snack']); ?></td>
                                <td><?php echo e($member['hometown']); ?></td>
                            </tr>
<?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
<?php endif; ?>
            </section>
        </div>
<?php include __DIR__ . '/footer.inc'; ?>
