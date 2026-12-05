# AI use log (COS10026 Part 2, team jarviSONy)

Rule D15: every AI-assisted piece of code or text is logged here. You must be able to explain it at the interview.

| Date | Member | Tool | Purpose | What I changed or checked myself |
|------|--------|------|---------|----------------------------------|
| 2026-11-16 | Bùi Thế Vinh | Claude | Part 2 skeleton: includes, settings.php, functions.php, auth.php, login/logout, CSS Sections 13-14, SQL users block, README | Read every file, ran it on XAMPP, tested login, lockout, CSRF and direct-access redirects |
| 2026-12-05 | Nguyễn Khoa Nguyên | Claude / other AI | Created jobs SQL block (LL101-LL104), job_functions.php, dynamic jobs.php, search.php with prepared LIKE statements and wildcard escaping, CSS Sections 8 & 11, and SECURITY-TESTS.md | Checked job descriptions against Part 1, tested search queries, wildcards, SQLi/XSS inputs and responsive breakpoints |
| 2026-12-05 | Phạm Trần Quốc Dũng | Claude / other AI | Converted apply.php (novalidate, job_ref pre-fill), built process_eoi.php (rules A-N, clean_input, CREATE TABLE IF NOT EXISTS eoi, prepared INSERT, confirmation), eoi SQL seed rows, and CSS Section 9 | Verified every validation rule, tested empty/invalid/valid submissions and table auto-creation on XAMPP |
| 2026-12-04 | Bùi Minh Quân | Antigravity (Gemini) / Claude | Refactored `about.php` from Part 1 HTML to load dynamically from the `about` table and simplified `manage.php` (login guard, prepared dynamic filters, whitelisted sorting, CSRF-protected status updates, two-step non-JS deletion, and PRG redirects). | Reviewed every line, aligned CSS classes with Section 10 & 15, verified prepared statements, ORDER BY whitelist, LIKE escaping, CSRF, output escaping, zero JS, and passed `php -l` syntax checks. |
