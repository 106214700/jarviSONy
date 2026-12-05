# AI-LOG.md — Generative AI Usage Log

**Unit:** COS10026 Applied Web Project Part 2  
**Group:** jarviSONy (Bùi Thế Vinh, Nguyễn Khoa Nguyên, Phạm Trần Quốc Dũng, Bùi Minh Quân)

In accordance with unit academic integrity requirements, every team member records below any generative AI assistance used while drafting, reviewing or testing their Part 2 work, and completes the final column after personally reading, running and verifying every line on their own machine.

| Date | Member | Tool | Purpose | What I changed or checked myself |
|---|---|---|---|---|
| 2026-11-28 | Bùi Thế Vinh | Claude / other AI | Drafted shared PHP includes (`header.inc`, `nav.inc`, `footer.inc`), `functions.php` (DB, escaping, CSRF helpers), `auth.php` / `login.php` / `logout.php` (bcrypt login, session regeneration, 3-attempt DB-clock lockout), `index.php` conversion, CSS Sections 13–14, and master `pedapigogy.sql` integration. | *[Member to complete after personal review and local XAMPP testing]* |
| 2026-11-28 | Nguyễn Khoa Nguyên | Claude / other AI | Converted Part 1 `jobs.html` listings (`LL101`–`LL104`) into the `jobs` SQL block, drafted `job_functions.php`, `jobs.php` and `search.php` (prepared `LIKE` statements with wildcard escaping), CSS Section 8 search bar and Section 11 mobile-first responsive media queries, and structured `SECURITY-TESTS.md`. | *[Member to complete after personal review and local XAMPP testing]* |
| 2026-11-28 | Phạm Trần Quốc Dũng | Claude / other AI | Converted `apply.html` to `apply.php` (`novalidate`, `job_ref` pre-fill), drafted `process_eoi.php` (server-side validation rules A–N, `clean_input()` sanitising, `CREATE TABLE IF NOT EXISTS eoi`, prepared `INSERT` and confirmation summary), `eoi` SQL seed rows, and CSS Section 9 updates. | *[Member to complete after personal review and local XAMPP testing]* |
| 2026-12-04 | Bùi Minh Quân | Antigravity (Gemini) / Claude | Refactored `about.php` from Part 1 HTML to load dynamically from the `about` table and simplified `manage.php` (login guard, prepared dynamic filters, whitelisted sorting, CSRF-protected status updates, two-step non-JS deletion, and PRG redirects). | Reviewed every line, aligned CSS classes with Section 10 & 15, verified prepared statements, ORDER BY whitelist, LIKE escaping, CSRF, output escaping, zero JS, and passed `php -l` syntax checks. |
