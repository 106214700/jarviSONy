<?php
/*
 * process_eoi.php | Pham Tran Quoc Dung | Server-side validation, sanitising, automatic eoi table creation and EOI insertion
 */

require_once __DIR__ . '/functions.php';

// 1. GUARD: block direct URL access or non-POST requests without expected form fields.
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['job_ref'])) {
    redirect('apply.php');
}

// 2. READ: extract raw trimmed values (stripslashes applied, HTML NOT escaped yet so lengths/patterns are accurate).
$read_post_str = static function (string $key): string {
    if (!isset($_POST[$key]) || !is_string($_POST[$key])) {
        return '';
    }
    return trim(stripslashes($_POST[$key]));
};

$str_chars = static function (string $text): int {
    return function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : strlen($text);
};

$raw_job_ref      = $read_post_str('job_ref');
$raw_first_name   = $read_post_str('first_name');
$raw_last_name    = $read_post_str('last_name');
$raw_dob          = $read_post_str('dob');
$raw_gender       = $read_post_str('gender');
$raw_street       = $read_post_str('street');
$raw_suburb       = $read_post_str('suburb');
$raw_state        = $read_post_str('state');
$raw_postcode     = $read_post_str('postcode');
$raw_email        = $read_post_str('email');
$raw_phone        = $read_post_str('phone');
$raw_other_skills = $read_post_str('other_skills');
$raw_skills       = (isset($_POST['skills']) && is_array($_POST['skills'])) ? $_POST['skills'] : [];

$page_title       = 'Application result';
$body_class       = 'page-apply';
$active_page      = 'apply';
$meta_description = 'Expression of Interest submission outcome at Pedapigogy Learn.';

// Connect to MySQL so we can verify job_ref against the jobs table and insert valid applications.
$conn = db_connect();
if (!$conn) {
    include __DIR__ . '/header.inc';
    echo '        <div class="container">' . "\n";
    echo '            <h1>Application unavailable</h1>' . "\n";
    echo '            <div class="msg msg--error" role="alert">' . "\n";
    echo '                <p>Sorry, we could not process your application right now. Please try again shortly.</p>' . "\n";
    echo '            </div>' . "\n";
    echo '            <p><a class="btn" href="apply.php">Back to the form</a></p>' . "\n";
    echo '        </div>' . "\n";
    include __DIR__ . '/footer.inc';
    exit;
}

// 3. VALIDATE: check every rule A to N on raw values and collect ALL error messages.
$errors = [];

// Rule A: job_ref format (5 alphanumeric characters) and existence in jobs table.
$job_ref_format_ok = (preg_match('/^[A-Za-z0-9]{5}$/', $raw_job_ref) === 1);
if (!$job_ref_format_ok) {
    $errors[] = 'Job reference must be 5 letters or digits that match an open job (for example LL101).';
} else {
    $raw_job_ref = strtoupper($raw_job_ref);
    $job_stmt    = mysqli_prepare($conn, 'SELECT job_ref FROM jobs WHERE job_ref = ?');
    if (!$job_stmt) {
        error_log('Job check prepare failed: ' . mysqli_error($conn));
        mysqli_close($conn);
        include __DIR__ . '/header.inc';
        echo '        <div class="container">' . "\n";
        echo '            <h1>Application unavailable</h1>' . "\n";
        echo '            <div class="msg msg--error" role="alert">' . "\n";
        echo '                <p>Sorry, we could not verify open job positions right now. Please try again later.</p>' . "\n";
        echo '            </div>' . "\n";
        echo '            <p><a class="btn" href="apply.php">Back to the form</a></p>' . "\n";
        echo '        </div>' . "\n";
        include __DIR__ . '/footer.inc';
        exit;
    }

    mysqli_stmt_bind_param($job_stmt, 's', $raw_job_ref);
    mysqli_stmt_execute($job_stmt);
    $job_res   = mysqli_stmt_get_result($job_stmt);
    $job_match = $job_res ? mysqli_fetch_assoc($job_res) : null;
    mysqli_stmt_close($job_stmt);

    if (!$job_match) {
        $errors[] = 'Unknown job reference "' . $raw_job_ref . '". Please use an open job reference from the Jobs page (for example LL101).';
    }
}

// Rule B: first_name (1 to 20 English letters).
if (preg_match('/^[A-Za-z]{1,20}$/', $raw_first_name) !== 1) {
    $errors[] = 'First name must be 1 to 20 letters (no spaces, digits or symbols).';
}

// Rule C: last_name (1 to 20 English letters).
if (preg_match('/^[A-Za-z]{1,20}$/', $raw_last_name) !== 1) {
    $errors[] = 'Last name must be 1 to 20 letters (no spaces, digits or symbols).';
}

// Rule D: dob (dd/mm/yyyy, real calendar date, not in the future, age 15 to 80).
$iso_dob = '';
if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $raw_dob, $dob_parts) !== 1) {
    $errors[] = 'Date of birth must be a real date in dd/mm/yyyy format (for example 25/12/2000).';
} else {
    $day   = (int)$dob_parts[1];
    $month = (int)$dob_parts[2];
    $year  = (int)$dob_parts[3];

    if (!checkdate($month, $day, $year)) {
        $errors[] = 'Date of birth is not a valid calendar date.';
    } else {
        $iso_dob = sprintf('%04d-%02d-%02d', $year, $month, $day);
        $dob_dt  = DateTimeImmutable::createFromFormat('!Y-m-d', $iso_dob);
        $today   = new DateTimeImmutable('today');

        if (!$dob_dt || $dob_dt > $today) {
            $errors[] = 'Date of birth cannot be in the future.';
        } else {
            $age = $dob_dt->diff($today)->y;
            if ($age < 15 || $age > 80) {
                $errors[] = 'Applicant age must be between 15 and 80 years.';
            }
        }
    }
}

// Rule E: gender (strict whitelist matching Part 1 radio values).
$allowed_genders = ['female', 'male', 'non-binary', 'not-stated'];
if (!in_array($raw_gender, $allowed_genders, true)) {
    $errors[] = 'Please choose a gender option.';
}

// Rule F: street (1 to 40 characters on raw input).
$street_len = $str_chars($raw_street);
if ($street_len < 1 || $street_len > 40) {
    $errors[] = 'Street address must be 1 to 40 characters.';
}

// Rule G: suburb (1 to 40 characters on raw input).
$suburb_len = $str_chars($raw_suburb);
if ($suburb_len < 1 || $suburb_len > 40) {
    $errors[] = 'Suburb or town must be 1 to 40 characters.';
}

// Rule H & I: state whitelist and 4-digit postcode matching Australian state ranges.
$state_prefixes = [
    'VIC' => ['3', '8'],
    'NSW' => ['1', '2'],
    'QLD' => ['4', '9'],
    'NT'  => ['0'],
    'WA'  => ['6'],
    'SA'  => ['5'],
    'TAS' => ['7'],
    'ACT' => ['0', '2'],
];

$state_valid = array_key_exists($raw_state, $state_prefixes);
if (!$state_valid) {
    $errors[] = 'Please choose a state.';
}

if (preg_match('/^[0-9]{4}$/', $raw_postcode) !== 1) {
    $errors[] = 'Postcode must be exactly 4 digits.';
} elseif ($state_valid && !in_array($raw_postcode[0], $state_prefixes[$raw_state], true)) {
    $errors[] = 'Postcode ' . $raw_postcode . ' does not match the selected state (' . $raw_state . ').';
}

// Rule J: email format and length <= 254.
$email_len = $str_chars($raw_email);
if ($raw_email === '' || $email_len > 254 || filter_var($raw_email, FILTER_VALIDATE_EMAIL) === false) {
    $errors[] = 'Please enter a valid email address (up to 254 characters).';
}

// Rule K: phone (8 to 12 digits).
if (preg_match('/^[0-9]{8,12}$/', $raw_phone) !== 1) {
    $errors[] = 'Phone must be 8 to 12 digits with no spaces or symbols.';
}

// Rule L: skills[] (at least one ticked, and every value in the allowed list).
$skill_labels = [
    'html'          => 'HTML5 and semantic markup',
    'css'           => 'CSS3 layout (Flexbox and Grid)',
    'accessibility' => 'Accessibility (WCAG 2.2)',
    'responsive'    => 'Responsive design',
    'git'           => 'Git and GitHub',
    'wireframing'   => 'Wireframing and prototyping',
    'research'      => 'User research and usability testing',
    'writing'       => 'Clear written communication',
];
$allowed_skills = array_keys($skill_labels);

if (count($raw_skills) === 0) {
    $errors[] = 'Please tick at least one skill.';
} else {
    foreach ($raw_skills as $chosen_skill) {
        if (!is_string($chosen_skill) || !in_array($chosen_skill, $allowed_skills, true)) {
            $errors[] = 'One or more selected skills are not recognised.';
            break;
        }
    }
}

// Rule M: other_skills (optional, at most 1000 characters).
if ($str_chars($raw_other_skills) > 1000) {
    $errors[] = 'Other skills must be 1000 characters or fewer.';
}

// Rule N: status is never read from the form; the database default 'New' applies.

// 4. IF ERRORS: show all messages in one accessible summary box and stop before touching the database.
if (count($errors) > 0) {
    mysqli_close($conn);
    $back_href = $job_ref_format_ok ? ('apply.php?job=' . urlencode($raw_job_ref)) : 'apply.php';
    $page_title = 'Please check your application';

    include __DIR__ . '/header.inc';
?>
        <div class="container">
            <h1>Please check your application</h1>
            <div class="msg msg--error apply-errors" role="alert">
                <h2>We found <?php echo (int)count($errors); ?> <?php echo (count($errors) === 1) ? 'issue' : 'issues'; ?> with your submission:</h2>
                <ul>
<?php foreach ($errors as $err_msg): ?>
                    <li><?php echo e($err_msg); ?></li>
<?php endforeach; ?>
                </ul>
            </div>
            <p><a class="btn" href="<?php echo e($back_href); ?>">Back to the form</a></p>
        </div>
<?php
    include __DIR__ . '/footer.inc';
    exit;
}

// 5. SANITISE: escape every validated text value with clean_input() prior to storage (Contract D08).
$clean_job_ref      = clean_input($raw_job_ref);
$clean_first_name   = clean_input($raw_first_name);
$clean_last_name    = clean_input($raw_last_name);
$clean_gender       = clean_input($raw_gender);
$clean_street       = clean_input($raw_street);
$clean_suburb       = clean_input($raw_suburb);
$clean_state        = clean_input($raw_state);
$clean_postcode     = clean_input($raw_postcode);
$clean_email        = clean_input($raw_email);
$clean_phone        = clean_input($raw_phone);
$clean_other_skills = ($raw_other_skills === '') ? null : clean_input($raw_other_skills);

$skill_html          = in_array('html', $raw_skills, true) ? 1 : 0;
$skill_css           = in_array('css', $raw_skills, true) ? 1 : 0;
$skill_accessibility = in_array('accessibility', $raw_skills, true) ? 1 : 0;
$skill_responsive    = in_array('responsive', $raw_skills, true) ? 1 : 0;
$skill_git           = in_array('git', $raw_skills, true) ? 1 : 0;
$skill_wireframing   = in_array('wireframing', $raw_skills, true) ? 1 : 0;
$skill_research      = in_array('research', $raw_skills, true) ? 1 : 0;
$skill_writing       = in_array('writing', $raw_skills, true) ? 1 : 0;

// 6. CREATE TABLE IF NOT EXISTS: identical column definitions and types to pedapigogy.sql.
$create_eoi_sql = "CREATE TABLE IF NOT EXISTS eoi (
    EOInumber           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    job_ref             VARCHAR(5)   NOT NULL,
    first_name          VARCHAR(20)  NOT NULL,
    last_name           VARCHAR(20)  NOT NULL,
    dob                 DATE         NOT NULL,
    gender              ENUM('female','male','non-binary','not-stated') NOT NULL,
    street              VARCHAR(255) NOT NULL,
    suburb              VARCHAR(255) NOT NULL,
    state               ENUM('VIC','NSW','QLD','NT','WA','SA','TAS','ACT') NOT NULL,
    postcode            CHAR(4)      NOT NULL,
    email               VARCHAR(320) NOT NULL,
    phone               VARCHAR(12)  NOT NULL,
    skill_html          TINYINT(1)   NOT NULL DEFAULT 0,
    skill_css           TINYINT(1)   NOT NULL DEFAULT 0,
    skill_accessibility TINYINT(1)   NOT NULL DEFAULT 0,
    skill_responsive    TINYINT(1)   NOT NULL DEFAULT 0,
    skill_git           TINYINT(1)   NOT NULL DEFAULT 0,
    skill_wireframing   TINYINT(1)   NOT NULL DEFAULT 0,
    skill_research      TINYINT(1)   NOT NULL DEFAULT 0,
    skill_writing       TINYINT(1)   NOT NULL DEFAULT 0,
    other_skills        TEXT         NULL,
    status              ENUM('New','Current','Final') NOT NULL DEFAULT 'New',
    submitted_at        TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

if (!mysqli_query($conn, $create_eoi_sql)) {
    error_log('CREATE TABLE eoi failed: ' . mysqli_error($conn));
    mysqli_close($conn);
    include __DIR__ . '/header.inc';
    echo '        <div class="container">' . "\n";
    echo '            <h1>Application unavailable</h1>' . "\n";
    echo '            <div class="msg msg--error" role="alert">' . "\n";
    echo '                <p>Sorry, we could not save your application right now. Please try again later.</p>' . "\n";
    echo '            </div>' . "\n";
    echo '            <p><a class="btn" href="apply.php">Back to the form</a></p>' . "\n";
    echo '        </div>' . "\n";
    include __DIR__ . '/footer.inc';
    exit;
}

// 7. INSERT: 20 placeholders -> 11 strings, 8 skill integers, 1 nullable string ('sssssssssssiiiiiiiis').
$insert_sql = 'INSERT INTO eoi (
    job_ref, first_name, last_name, dob, gender, street, suburb, state, postcode, email, phone,
    skill_html, skill_css, skill_accessibility, skill_responsive,
    skill_git, skill_wireframing, skill_research, skill_writing,
    other_skills
) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';

$ins_stmt = mysqli_prepare($conn, $insert_sql);
if (!$ins_stmt) {
    error_log('EOI insert prepare failed: ' . mysqli_error($conn));
    mysqli_close($conn);
    include __DIR__ . '/header.inc';
    echo '        <div class="container">' . "\n";
    echo '            <h1>Application unavailable</h1>' . "\n";
    echo '            <div class="msg msg--error" role="alert">' . "\n";
    echo '                <p>Sorry, we could not record your application right now. Please try again later.</p>' . "\n";
    echo '            </div>' . "\n";
    echo '            <p><a class="btn" href="apply.php">Back to the form</a></p>' . "\n";
    echo '        </div>' . "\n";
    include __DIR__ . '/footer.inc';
    exit;
}

mysqli_stmt_bind_param(
    $ins_stmt,
    'sssssssssssiiiiiiiis',
    $clean_job_ref,
    $clean_first_name,
    $clean_last_name,
    $iso_dob,
    $clean_gender,
    $clean_street,
    $clean_suburb,
    $clean_state,
    $clean_postcode,
    $clean_email,
    $clean_phone,
    $skill_html,
    $skill_css,
    $skill_accessibility,
    $skill_responsive,
    $skill_git,
    $skill_wireframing,
    $skill_research,
    $skill_writing,
    $clean_other_skills
);

if (!mysqli_stmt_execute($ins_stmt)) {
    error_log('EOI insert execute failed: ' . mysqli_stmt_error($ins_stmt));
    mysqli_stmt_close($ins_stmt);
    mysqli_close($conn);
    include __DIR__ . '/header.inc';
    echo '        <div class="container">' . "\n";
    echo '            <h1>Application unavailable</h1>' . "\n";
    echo '            <div class="msg msg--error" role="alert">' . "\n";
    echo '                <p>Sorry, we could not save your application right now. Please try again later.</p>' . "\n";
    echo '            </div>' . "\n";
    echo '            <p><a class="btn" href="apply.php">Back to the form</a></p>' . "\n";
    echo '        </div>' . "\n";
    include __DIR__ . '/footer.inc';
    exit;
}

// 8. DONE: read generated EOInumber immediately on the same connection and display confirmation.
$eoi_number = mysqli_insert_id($conn);
mysqli_stmt_close($ins_stmt);
mysqli_close($conn);

$selected_skill_names = [];
foreach ($raw_skills as $sk_key) {
    if (isset($skill_labels[$sk_key])) {
        $selected_skill_names[] = $skill_labels[$sk_key];
    }
}

$page_title = 'Application received';
include __DIR__ . '/header.inc';
?>
        <div class="container">
            <h1>Application received</h1>
            <div class="msg msg--success apply-confirm" role="status">
                <p class="apply-confirm__lead">Thank you, <strong><?php echo e($clean_first_name); ?></strong>. Your Expression of Interest has been recorded.</p>
                <p class="apply-confirm__number">Your EOI number is: <strong><?php echo (int)$eoi_number; ?></strong></p>
                <p>Please keep this EOI number for your records. Your application status starts as <strong>New</strong>.</p>
            </div>

            <section class="apply-summary" aria-labelledby="summary-heading">
                <h2 id="summary-heading">Submitted summary</h2>
                <dl class="apply-summary__list">
                    <dt>EOI number</dt>
                    <dd><?php echo (int)$eoi_number; ?></dd>
                    <dt>Job reference</dt>
                    <dd><?php echo e($clean_job_ref); ?></dd>
                    <dt>Applicant</dt>
                    <dd><?php echo e($clean_first_name . ' ' . $clean_last_name); ?></dd>
                    <dt>Date of birth</dt>
                    <dd><?php echo e($raw_dob); ?></dd>
                    <dt>Address</dt>
                    <dd><?php echo e($clean_street . ', ' . $clean_suburb . ', ' . $clean_state . ' ' . $clean_postcode); ?></dd>
                    <dt>Email</dt>
                    <dd><?php echo e($clean_email); ?></dd>
                    <dt>Phone</dt>
                    <dd><?php echo e($clean_phone); ?></dd>
                    <dt>Skills</dt>
                    <dd><?php echo e(implode(', ', $selected_skill_names)); ?></dd>
<?php if ($clean_other_skills !== null): ?>
                    <dt>Other skills</dt>
                    <dd><?php echo e($clean_other_skills); ?></dd>
<?php endif; ?>
                </dl>
            </section>

            <p class="apply-actions">
                <a class="btn" href="jobs.php">Browse more jobs</a>
                <a class="btn" href="index.php">Return to Home</a>
            </p>
        </div>
<?php include __DIR__ . '/footer.inc'; ?>
