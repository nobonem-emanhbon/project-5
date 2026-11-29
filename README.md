# G05 Retail — Applied Web Project (Part 2)

Group 5 dynamic recruitment web application built with modular PHP and MySQL (XAMPP / MariaDB).

## Group Members & Contributions
- **Cù Nguyễn Huy Minh** — Team leader; modular PHP templates (`header.php`, `footer.php`), `index.php`, and database-driven `jobs.php` with search.
- **Nguyễn Đình An** — Database-driven `aboutus.php`, `benefits.php`, and HR manager authentication & management portal (`login.php`, `logout.php`, `manage.php`).
- **Lê Đắc Phúc** — Database-backed `apply.php`, `eoi` table, server-side validation & sanitisation (`process_eoi.php`), and final GUI polish.

## Local Setup (XAMPP)
1. Start **Apache** and **MySQL** in XAMPP Control Panel.
2. Connection settings are configured in `settings.php` (`host: localhost`, `user: root`, `pwd: ""`, `sql_db: g05_retail`).
3. Visit `http://localhost/project-5/index.php` — the database and all four tables (`jobs`, `about`, `eoi`, `users`) are created and seeded automatically on first load.

## Key Pages & Architecture
- `style.css` — Single unified, responsive, accessible external stylesheet (automatically cache-busted in `header.php`).
- `header.php` & `footer.php` — Modular shared layout templates with skip-to-content accessibility link.
- `settings.php` & `functions.php` — Database connection (`pwd: ""`), auto-migration & seeding, CSRF protection, session timeout, and validation helpers.
- `index.php` — Home page with CSS background graphic, store hours table, and job search bar.
- `jobs.php` — Dynamic job openings loaded from MySQL (`jobs` table) with full-field escaped keyword search and floated 25% `How to apply` sidebar.
- `benefits.php` — Employee benefits and career growth pathway.
- `apply.php` & `process_eoi.php` — Job application form with CSRF protection, PRG confirmation flow, full server-side validation (including official Australia Post state-postcode ranges), prepared statements, and direct-access protection.
- `aboutus.php` — Group member profiles, Student IDs, class schedule, `<figure>` team photo (`group-photo.jpg`), Part 1 & Part 2 contributions, and Fun Facts loaded from MySQL (`about` table).
- `login.php`, `logout.php`, `manage.php` — HR Manager portal (default seeded login when `users` is empty: `admin` / `admin`) with brute-force lockout protection, CSRF-protected POST logout, and full EOI listing, filtering, sorting, status updating, and deletion by job reference.
