<?php
/*
 * job_functions.php | Nguyen Khoa Nguyen | Shared helpers to render job lists and job cards from database rows
 */

// Block direct browser access to this helper file.
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    header('Location: index.php');
    exit;
}

/**
 * Split a newline-separated text column into an HTML unordered list (<ul>).
 * Handles both LF (\n) and Windows CRLF (\r\n), trims whitespace and skips blank lines.
 */
function lines_to_list(string $text): void
{
    if (strpos($text, "\n") === false && strpos($text, '\\n') !== false) {
        $text = str_replace('\\n', "\n", $text);
    }

    $lines = preg_split('/\r\n|\r|\n/', $text);
    if (!$lines) {
        return;
    }

    $items = [];
    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed !== '') {
            $items[] = $trimmed;
        }
    }

    if (count($items) === 0) {
        return;
    }

    echo '                        <ul>' . "\n";
    foreach ($items as $item) {
        echo '                            <li>' . e($item) . '</li>' . "\n";
    }
    echo '                        </ul>' . "\n";
}

/**
 * Render one job row using the exact Part 1 semantic <article class="jobs-job"> structure.
 * Shared by both jobs.php and search.php.
 *
 * @param array<string, mixed> $row Associative row from the jobs table
 */
function render_job_card(array $row): void
{
    $ref        = (string)($row['job_ref'] ?? '');
    $ref_esc    = e($ref);
    $apply_href = 'apply.php?job=' . urlencode($ref);

    echo '                <article class="jobs-job" id="job-' . $ref_esc . '" aria-labelledby="title-' . $ref_esc . '">' . "\n";
    echo '                    <h3 id="title-' . $ref_esc . '">' . e($row['title'] ?? '') . '</h3>' . "\n";
    echo '                    <p>' . e($row['summary'] ?? '') . '</p>' . "\n";
    echo '                    <dl class="jobs-meta">' . "\n";
    echo '                        <dt>Reference number</dt>' . "\n";
    echo '                        <dd>' . $ref_esc . '</dd>' . "\n";
    echo '                        <dt>Salary</dt>' . "\n";
    echo '                        <dd>' . e($row['salary'] ?? '') . '</dd>' . "\n";
    echo '                        <dt>Reports to</dt>' . "\n";
    echo '                        <dd>' . e($row['reports_to'] ?? '') . '</dd>' . "\n";
    echo '                    </dl>' . "\n";
    echo '                    <section class="jobs-block" aria-labelledby="resp-' . $ref_esc . '">' . "\n";
    echo '                        <h4 id="resp-' . $ref_esc . '">Key responsibilities</h4>' . "\n";
    lines_to_list((string)($row['responsibilities'] ?? ''));
    echo '                    </section>' . "\n";
    echo '                    <section class="jobs-block" aria-labelledby="ess-' . $ref_esc . '">' . "\n";
    echo '                        <h4 id="ess-' . $ref_esc . '">Essential requirements</h4>' . "\n";
    lines_to_list((string)($row['essential_reqs'] ?? ''));
    echo '                    </section>' . "\n";
    echo '                    <section class="jobs-block" aria-labelledby="pref-' . $ref_esc . '">' . "\n";
    echo '                        <h4 id="pref-' . $ref_esc . '">Preferable requirements</h4>' . "\n";
    lines_to_list((string)($row['preferable_reqs'] ?? ''));
    echo '                    </section>' . "\n";
    echo '                    <p><a class="btn" href="' . e($apply_href) . '">Apply for ' . $ref_esc . '</a></p>' . "\n";
    echo '                </article>' . "\n";
}
