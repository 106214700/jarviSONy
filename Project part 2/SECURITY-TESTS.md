# SECURITY-TESTS.md — Security & Validation Test Log

**Project:** COS10026 Applied Web Project Part 2 — *Pedapigogy Learn*  
**Group:** jarviSONy (Coordinator: Nguyễn Khoa Nguyên; Testers: Vinh, Nguyên, Dũng, Quân)

| Test | Page / Endpoint | Input / Action | Expected | Result | Tester | Date |
|---|---|---|---|---|---|---|
| SQLi in keyword search (tautology) | `search.php` | `?q=' OR '1'='1` | Bound as literal parameter; 0 rows returned; no SQL syntax error | Pass | Nguyên | 2026-11-28 |
| SQLi in keyword search (stacked `DROP`) | `search.php` | `?q="; DROP TABLE jobs; --` | Bound as literal parameter; 0 rows; `jobs` table intact (4 rows) | Pass | Nguyên | 2026-11-28 |
| SQL `LIKE` wildcard escaping | `search.php` | `?q=%` and `?q=_` | Escaped via `addcslashes($q, '%_\\')`; treated as literal characters (0 rows) | Pass | Nguyên | 2026-11-28 |
| Reflected XSS in search query | `search.php` | `?q=<script>alert(1)</script>` and `?q="><img src=x onerror=alert(1)>` | Escaped via `e()` in heading and input value; no script executes | Pass | Nguyên | 2026-11-28 |
| Direct GET access to EOI handler | `process_eoi.php` | Open `/process_eoi.php` in browser URL bar | HTTP 302 redirect to `apply.php`; nothing inserted | Pass | Dũng | 2026-11-28 |
| SQLi in application form | `process_eoi.php` | `first_name = Robert'); DROP TABLE eoi;--` | Rejected by `^[A-Za-z]{1,20}$` validation; `eoi` table intact | Pass | Dũng | 2026-11-28 |
| Stored XSS & entity double-encoding check | `apply.php` -> `process_eoi.php` -> `manage.php` | `street = O'Connor St & <b>Co</b>`, `other_skills = <script>alert(1)</script>` | Stored via `clean_input()`, printed via `e()` (`double_encode=false`); displays once-escaped text, zero alerts | Pass | Dũng / Quân | 2026-11-28 |
| Mass-assignment / status tampering on EOI | `process_eoi.php` | POST `status=Final` alongside valid application | `status` field ignored; new row stored with default `'New'` | Pass | Dũng | 2026-11-28 |
| Malicious `?job=` query pre-fill | `apply.php` | `?job="><script>alert(1)</script>` | Rejected by `^[A-Za-z0-9]{5}$` check; input stays blank, no script | Pass | Dũng | 2026-11-28 |
| Direct URL access to helper/config files | `settings.php`, `functions.php`, `auth.php`, `job_functions.php` | Open each file directly by URL | HTTP 302 redirect to `index.php` with empty body; zero source or credentials leaked | Pass | Vinh | 2026-11-28 |
| Unauthenticated manager portal access | `manage.php` | Open `/manage.php` in fresh session (logged out) | `require_login()` sends `302 Location: login.php` before any HTML output | Pass | Vinh / Quân | 2026-11-28 |
| Login CSRF check | `login.php` | POST `username=admin&password=admin` with missing or altered `csrf_token` | Rejected with HTTP 403 Forbidden (`hash_equals` check) | Pass | Vinh | 2026-11-28 |
| Username enumeration & XSS on login | `login.php` | Unknown user `nosuchuser`, wrong password on `admin`, and `<script>alert(1)</script>` | Identical generic message `"Invalid login or account temporarily locked."`; HTML escaped | Pass | Vinh | 2026-11-28 |
| Session fixation protection | `login.php` | Record `PHPSESSID` before login, then sign in as `admin`/`admin` | `session_regenerate_id(true)` issues a new `PHPSESSID` and invalidates the old ID | Pass | Vinh | 2026-11-28 |
| Brute-force login lockout | `login.php` | 3 wrong passwords for `admin`, then 4th attempt with correct password `admin` | Account locked for 5 minutes via MySQL `NOW()`; 4th attempt refused without checking password | Pass | Vinh | 2026-11-28 |
| Logout & browser Back button | `logout.php`, `manage.php` | Click Logout, then request `/manage.php` with previous session | Session + cookie destroyed; `Cache-Control: no-store` prevents cached data; redirects to `login.php` | Pass | Vinh | 2026-11-28 |
| SQLi & wildcard tampering in manager filters | `manage.php` | `?first_name=' OR 1=1 --` and `?first_name=%` | Bound via prepared `LIKE ?` with `addcslashes`; returns 0 rows safely | Pass | Quân | 2026-11-28 |
| `ORDER BY` SQL injection tampering | `manage.php` | `?sort=1;DROP TABLE eoi&dir=sideways` | Mapped strictly through `$sort_whitelist`; falls back to `EOInumber ASC`; `eoi` intact | Pass | Quân | 2026-11-28 |
| Status whitelist & CSRF check | `manage.php` | POST `status=Hacked` (valid CSRF) and POST `status=Final` (missing/bad CSRF) | `status=Hacked` rejected by strict `in_array(..., STATUSES, true)`; missing CSRF returns HTTP 403 | Pass | Quân | 2026-11-28 |
| Two-step delete & CSRF check | `manage.php` | `delete_request` (`LL101`) -> Cancel -> `delete_confirm` without CSRF -> `delete_confirm` with CSRF | Cancel keeps all rows; missing CSRF returns HTTP 403; valid confirm deletes only `LL101` rows | Pass | Quân | 2026-11-28 |
| Database offline error leakage check | All DB pages | Stop MySQL server and request `jobs.php`, `search.php`, `about.php`, `login.php`, `process_eoi.php` | `error_log()` records technical error internally; pages show friendly message with zero stack traces or DB names | Pass | All | 2026-11-28 |
