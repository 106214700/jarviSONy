-- pedapigogy.sql | Bui The Vinh (merged from Nguyen, Dung, Vinh, Quan) | Master database schema and seed data for COS10026 Part 2

SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS pedapigogy_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE pedapigogy_db;


-- ===== jobs (Nguyen) =====
DROP TABLE IF EXISTS jobs;
CREATE TABLE jobs (
    job_ref          VARCHAR(5)   NOT NULL PRIMARY KEY,
    title            VARCHAR(120) NOT NULL,
    summary          TEXT         NOT NULL,
    salary           VARCHAR(100) NOT NULL,
    reports_to       VARCHAR(60)  NOT NULL,
    responsibilities TEXT         NOT NULL,
    essential_reqs   TEXT         NOT NULL,
    preferable_reqs  TEXT         NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO jobs (job_ref, title, summary, salary, reports_to, responsibilities, essential_reqs, preferable_reqs) VALUES
(
    'LL101',
    'Front-End Developer, Accessible Learning Tools',
    'Build the pages that students and teachers use every day, from lesson viewers to quiz screens, with accessibility checked at every step.',
    'AUD $78,000 to $92,000 per year plus superannuation',
    'Head of Product Engineering',
    'Build and maintain accessible lesson, quiz and dashboard pages in HTML5 and CSS3.\nTurn design files into layouts that work on phones, tablets and desktops.\nTest every page with a keyboard and a screen reader before release.\nReview teammates'' code and fix issues found in accessibility audits.\nDocument reusable components so other teams can use them.',
    'HTML5 and semantic markup: write correct landmarks, headings, lists and forms.\nCSS3 layout (Flexbox and Grid): build page layouts without frameworks.\nAccessibility (WCAG 2.2): know how to meet WCAG 2.2 level AA.\nResponsive design: design layouts that adapt to any screen size.',
    'Git and GitHub: use branches and pull requests in a team.\nClear written communication: explain technical choices to non-technical colleagues.'
),
(
    'LL102',
    'UX and Accessibility Designer',
    'Design clear, welcoming online learning experiences and make sure every design works for people with different abilities and devices.',
    'AUD $74,000 to $88,000 per year plus superannuation',
    'Head of Design',
    'Design wireframes and prototypes for courses, assessments and progress screens.\nRun usability tests with learners, including people who use assistive technology.\nWrite plain-language interface text and instructions.\nCheck colour contrast, focus order and reading order in every design.\nWork with developers so the finished product matches the design.',
    'Accessibility (WCAG 2.2): apply WCAG 2.2 level AA to designs.\nWireframing and prototyping: turn ideas into wireframes and clickable prototypes.\nUser research and usability testing: plan sessions, observe learners and report findings.\nClear written communication: write short, clear instructions.',
    'HTML5 and semantic markup: understand how a design becomes a web page.\nCSS3 layout (Flexbox and Grid): know what is easy and hard to build.'
),
(
    'LL103',
    'Personal English Language Tutor',
    'Support learners in building confidence, fluency and academic English skills through personalised, encouraging one-to-one sessions.',
    'AUD $82,000 to $98,000 per year plus superannuation',
    'Head of Academic Support',
    'Plan and deliver personalised English lessons for students with different levels, goals and learning styles.\nTeach speaking, listening, reading and writing in a clear and encouraging way.\nTrack learner progress, set achievable goals and provide constructive feedback.\nCreate engaging lesson materials, activities and homework to reinforce learning.\nSupport students in preparing for interviews, assessments, everyday conversation and academic communication.',
    'IELTS overall score of 6.5 or equivalent English proficiency qualification.\nStrong spoken and written English communication skills.\nAbility to design tailored lesson plans for individual learners.\nPatience, empathy and the ability to motivate students of different ages and backgrounds.\nExperience supporting learners with grammar, vocabulary, pronunciation or conversation skills.',
    'TESOL, TEFL, ESL or equivalent teaching qualification.\nExperience teaching online or in a one-to-one tutoring environment.'
),
(
    'LL104',
    'Mathematics Teacher (Primary to Lower Secondary)',
    'Guide students from primary through lower secondary in building strong mathematical foundations, problem-solving confidence and consistent academic progress.',
    'AUD $86,000 to $102,000 per year plus superannuation',
    'Head of Curriculum and Learning',
    'Teach mathematics to students across primary and lower secondary levels using clear explanations and structured lesson plans.\nBuild confidence in arithmetic, algebra, geometry, problem-solving and mathematical reasoning.\nPrepare lessons, assessments and revision activities tailored to different learning levels.\nMonitor learner progress, identify gaps in understanding and provide actionable support.\nWork closely with families and academic staff to maintain consistent student development.',
    'Strong knowledge of mathematics curriculum from primary to lower secondary levels.\nAbility to explain concepts clearly and adapt teaching methods for different learning needs.\nExperience teaching or tutoring students in foundational and intermediate mathematics.\nExcellent classroom communication, organisation and student engagement skills.',
    'Teaching qualification or relevant education training.\nExperience teaching in online, hybrid or small-group learning environments.'
);


-- ===== eoi (Dung) =====
DROP TABLE IF EXISTS eoi;
CREATE TABLE eoi (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO eoi (
    job_ref, first_name, last_name, dob, gender, street, suburb, state, postcode,
    email, phone,
    skill_html, skill_css, skill_accessibility, skill_responsive,
    skill_git, skill_wireframing, skill_research, skill_writing,
    other_skills, status
) VALUES
(
    'LL101', 'Mai', 'Tran', '2001-04-15', 'female',
    '18 Glenferrie Road', 'Hawthorn', 'VIC', '3122',
    'mai.tran@example.com', '0412345601',
    1, 1, 1, 1, 1, 0, 0, 1,
    'Built accessible student dashboards and semantic HTML5 study guides for university clubs.',
    'New'
),
(
    'LL101', 'An', 'Le', '1999-09-22', 'male',
    '45 George Street', 'Parramatta', 'NSW', '2150',
    'an.le@example.com', '0423456702',
    1, 1, 0, 1, 1, 0, 0, 0,
    'Experienced with CSS Grid layouts, Git pull requests and keyboard navigation testing.',
    'Current'
),
(
    'LL102', 'Mai', 'Pham', '1998-11-08', 'non-binary',
    '90 Adelaide Street', 'Brisbane', 'QLD', '4000',
    'mai.pham@example.com', '0434567803',
    0, 0, 1, 0, 0, 1, 1, 1,
    'Led usability testing sessions with screen-reader and magnification users across online courses.',
    'Final'
),
(
    'LL103', 'Linh', 'Do', '1996-02-19', 'female',
    '12 King William Street', 'Adelaide', 'SA', '5000',
    'linh.do@example.com', '0445678904',
    0, 0, 1, 0, 0, 0, 0, 1,
    NULL,
    'New'
),
(
    'LL104', 'Bao', 'Nguyen', '1993-07-30', 'not-stated',
    '77 St Georges Terrace', 'Perth', 'WA', '6000',
    'bao.nguyen@example.com', '0456789005',
    1, 0, 1, 0, 0, 0, 1, 1,
    'Eight years tutoring upper-primary and lower-secondary mathematics in small online groups, creating scaffolded problem sets for neurodivergent learners and collaborating with families on term progress plans.',
    'Current'
);


-- ===== users (Vinh) =====
DROP TABLE IF EXISTS users;
CREATE TABLE users (
    user_id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username        VARCHAR(30)  NOT NULL UNIQUE,
    password_hash   VARCHAR(255) NOT NULL,
    failed_attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    locked_until    DATETIME     NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed account for markers: username "admin", password "admin" (stored as bcrypt hash).
INSERT INTO users (username, password_hash) VALUES
('admin', '$2y$10$hSzgmQ8B0Mf/vBg4dAIpReenfVDMk3d8PkbjxuXX1yKaHwQPP9IKi');


-- ===== about (Quan) =====
DROP TABLE IF EXISTS about;
CREATE TABLE about (
    member_id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id         CHAR(9)      NOT NULL,
    full_name          VARCHAR(60)  NOT NULL,
    role_title         VARCHAR(60)  NOT NULL,
    part1_contribution TEXT         NOT NULL,
    part2_contribution TEXT         NOT NULL,
    quote_vi           VARCHAR(200) NOT NULL,
    quote_en           VARCHAR(200) NOT NULL,
    dream_job          VARCHAR(60)  NOT NULL,
    coding_snack       VARCHAR(60)  NOT NULL,
    hometown           VARCHAR(60)  NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO about (
    student_id, full_name, role_title,
    part1_contribution, part2_contribution,
    quote_vi, quote_en,
    dream_job, coding_snack, hometown
) VALUES
(
    '106214700',
    'Bùi Thế Vinh',
    'Team leader',
    'Team leader. Built the home page (SCRUM-12), the common navigation menu and footer (SCRUM-13), the shared stylesheet and the final merge.',
    'Led Part 2 Jira planning, repository structure and integration; created header.inc, nav.inc, footer.inc, index.php, settings.php, functions.php, secure manager authentication with lockout and CSRF protection (auth.php, login.php, logout.php), CSS Sections 13 and 14, and the merged SQL script.',
    'Có công mài sắt, có ngày nên kim.',
    'With enough grinding, an iron bar becomes a needle.',
    'Data Scientist',
    'Instant noodles',
    'Ho Chi Minh City'
),
(
    '106392415',
    'Nguyễn Khoa Nguyên',
    'Jobs and search developer',
    'Built the Jobs page (SCRUM-14) with two realistic job descriptions.',
    'Created the jobs table and seed data for LL101 to LL104, built job_functions.php, dynamic jobs.php and prepared-statement keyword search in search.php, wrote CSS Section 8 search styles and Section 11 responsive media queries, and coordinated SECURITY-TESTS.md.',
    'Đi một ngày đàng, học một sàng khôn.',
    'A day of travel teaches a basketful of wisdom.',
    'UX Designer & Game Developer',
    'Ice Cream',
    'Ho Chi Minh City'
),
(
    '106396488',
    'Phạm Trần Quốc Dũng',
    'Application and EOI developer',
    'Built the Apply page (SCRUM-15) with the validated application form.',
    'Designed the eoi table and fictional seed rows, converted apply.php to server-side validation with job reference pre-filling, implemented process_eoi.php (validation rules, HTML sanitising, automatic table creation and EOI confirmation), and updated CSS Section 9.',
    'Thất bại là mẹ thành công.',
    'Failure is the mother of success.',
    'Machine Learning Engineer',
    'Dried mango',
    'Khanh Hoa'
),
(
    '106216214',
    'Bùi Minh Quân',
    'Manager portal and About developer',
    'Built the About page (SCRUM-16) with the team information.',
    'Built the login-protected HR portal manage.php (listing all EOIs, filtering by job reference and applicant name, whitelisted sorting, CSRF-protected status updates and two-step deletion by job reference), created the about table and dynamic about.php, and authored CSS Sections 10 and 15.',
    'Có chí thì nên.',
    'Where there is a will, there is a way.',
    'Cybersecurity & Game Developer',
    'Dark chocolate',
    'Ho Chi Minh City'
);
