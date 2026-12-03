# Pedapigogy Learn — COS10026 Applied Web Project Part 2

**Group:** jarviSONy  
**Team Members:**
- Bùi Thế Vinh (`106214700`) — Team Leader
- Nguyễn Khoa Nguyên (`106392415`)
- Phạm Trần Quốc Dũng (`106396488`)
- Bùi Minh Quân (`106216214`)

Dynamic PHP 8 + MySQL recruitment website for the fictional EdTech company **Pedapigogy Learn** (*"Learning that leaves no one behind."*). Built with semantic HTML5, CSS3, procedural `mysqli` with prepared statements, and zero JavaScript or external frameworks.

---

## How to Run on XAMPP

1. Place the `project2/` folder directly inside XAMPP's `htdocs/` directory so the path is `htdocs/project2/`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel (`localhost`, user `root`, empty password `""`).
3. Open **phpMyAdmin** (`http://localhost/phpmyadmin`), choose **Import**, and import `project2/pedapigogy.sql`.
   - This creates the `pedapigogy_db` (`utf8mb4`) database, drops/recreates all four tables (`jobs`, `eoi`, `users`, `about`), and inserts fictional seed data.
4. Open `http://localhost/project2/index.php` in your browser (no files need to be moved or edited).

### Marker Login Credentials (`manage.php`)
- **Login page:** `http://localhost/project2/login.php` (also linked as *Manager login* in the footer)
- **Username:** `admin`
- **Password:** `admin`
- *Note:* Three consecutive wrong passwords lock the account for 5 minutes.

---

## File List & Ownership

| File / Path | Owner | Purpose |
|---|---|---|
| `index.php` | Bùi Thế Vinh | Home page using shared PHP includes and live job search |
| `header.inc`, `nav.inc`, `footer.inc` | Bùi Thế Vinh | Shared HTML document head, navigation bar and site footer fragments |
| `settings.php` | Bùi Thế Vinh | Database connection settings (`localhost`, `root`, empty password, `pedapigogy_db`) |
| `functions.php` | Bùi Thế Vinh | `db_connect()`, `e()`, `clean_input()`, `redirect()`, CSRF helpers, `nav_current()`, `STATUSES` |
| `auth.php`, `login.php`, `logout.php` | Bùi Thế Vinh | Secure session handling, 30-min idle timeout, bcrypt login with 3-try/5-min lockout, logout |
| `jobs.php`, `search.php`, `job_functions.php` | Nguyễn Khoa Nguyên | Dynamic job listings from `jobs` table and prepared-statement keyword search |
| `apply.php`, `process_eoi.php` | Phạm Trần Quốc Dũng | Server-validated application form, HTML sanitising, auto-`CREATE TABLE IF NOT EXISTS eoi`, EOI confirmation |
| `manage.php` | Bùi Minh Quân | Login-protected HR portal: list all, filter by job/name, whitelist sort, status update, 2-step delete |
| `about.php` | Bùi Minh Quân | Dynamic team page loading Part 1 & Part 2 contributions, Vietnamese proverbs and fun facts from `about` |
| `pedapigogy.sql` | All (merged by Vinh) | Master SQL script (`jobs` — Nguyên; `eoi` — Dũng; `users` — Vinh; `about` — Quân) |
| `styles/style.css` | All | Sections 0–7, 12–14: Vinh; Sections 8, 11: Nguyên; Section 9: Dũng; Sections 10, 15: Quân |
| `SECURITY-TESTS.md` | All (coord. Nguyên) | Documented SQL injection, XSS, CSRF, session, lockout and direct-access test log |
| `AI-LOG.md` | All | Generative AI usage disclosure log per unit academic integrity rules |
| `images/`, `styles/images/.gitkeep`, `.gitignore` | Bùi Thế Vinh | SVG/JPEG site illustrations, group photo, CSS image folder placeholder and Git ignore rules |

---

## External Project Links

- **Jira Board:** https://cos10026appliedwebproject.atlassian.net/jira/software/projects/SCRUM/boards/1
- **GitHub Repository:** https://github.com/106214700/jarviSONy

&copy; 2026 Pedapigogy Learn — Fictional student project for COS10026, Swinburne University of Technology.
