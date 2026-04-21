# Technical Report: Smart Study Planner Web Application

**Module:** Integrated Project 1 (EEC10212)  
**Product title:** Smart Study Planner With AI-Based Simulation for University Students  
**Report type:** System description, architecture, and implementation summary  
**Environment:** Local web server (e.g. WAMP / Apache + PHP + MySQL), intended for student demonstration and coursework use  

---

## 1. Introduction

This document describes a **web-based study planner** developed as a coursework artefact. The system allows registered students to record their modules and examination dates, set how many hours per day they can study, and receive a **prioritised weekly study plan** with optional manual adjustments. A **study session timer** can record time against subjects into a personal log.

The solution follows a **classic three-tier pattern**: HTML/CSS/JavaScript in the browser, **PHP** server pages and JSON **API** endpoints, and **MySQL** for persistent storage. The design targets clarity, maintainability, and suitability for deployment on a single machine or small institutional host.

---

## 2. Aims and Scope

### 2.1 Primary aims

- Provide **secure multi-user access** (registration, login, logout) with data isolated per account.  
- Allow **CRUD management of subjects** (module code, title, exam date, difficulty, notes).  
- Compute **study priorities** from exam proximity and difficulty using a transparent, rule-based formula.  
- Generate a **seven-day suggested allocation** of daily hours across the highest-priority subjects.  
- Support **manual hour overrides** per day and subject, stored server-side.  
- Offer a **study timer** with logging of elapsed time into the database.  
- Present **summary statistics** (counts, upcoming exams, weekly and all-time logged hours, difficulty mix, recent log).  
- Supply a **public homepage** for discovery and authentication entry points.

### 2.2 Out of scope (documented boundaries)

- The product does **not** replace official faculty timetables or examination timetables; dates are user-entered.  
- **No native mobile application**; the interface is responsive web.  
- **No email** password reset or third-party OAuth; authentication is email + password only.  
- **No plagiarism or submission workflow** for coursework documents; those remain in the VLE (e.g. Blackboard).

---

## 3. System Architecture

### 3.1 High-level structure

| Layer | Responsibility |
|--------|------------------|
| **Presentation** | PHP templates (`*.php`) produce HTML; Bootstrap 5 for layout; custom CSS in `assets/css/style.css`; client logic in `assets/js/app.js` (jQuery). |
| **Application** | PHP includes for bootstrap, configuration, database connection, authentication, and optional table creation helpers. |
| **Data** | MySQL 8 (recommended) with InnoDB, utf8mb4; schema defined in `sql/schema.sql`. |

### 3.2 Request flow

1. **Public routes** (`home.php`, `login.php`, `register.php`) load `includes/init.php`, which starts the session, connects to the database, and resolves `$currentUser`.  
2. **Protected routes** call `require_login_page()` or equivalent; unauthenticated users are redirected to `login.php` with an optional `next` return URL.  
3. **Dashboard and planner** embed `includes/boot-script.php`, which outputs `window.STUDY_PLANNER_BOOT` (login state, default hours, **API URL prefix** when the app lives in a subdirectory).  
4. **JSON APIs** under `/api/` call `require_login_api()` and return UTF-8 JSON; HTTP 401 when not logged in.

### 3.3 Configuration and modes

- `includes/config.php` (created from `includes/config.example.php`) holds database credentials and `app` flags: **`debug`**, **`trust_forwarded_https`**, **`cookie_path`**, **`cookie_domain`**.  
- With **`debug`** enabled, additional diagnostics may appear on failures; for any public deployment it should be disabled.  
- Session cookies use **HttpOnly**, **SameSite=Lax**, and **Secure** when the request is detected as HTTPS (or forwarded HTTPS).

---

## 4. Technology Stack

| Component | Choice | Notes |
|-----------|--------|--------|
| Server language | PHP 8+ (`declare(strict_types=1)`) | Typed, modern syntax. |
| Database | MySQL / MariaDB | PDO with prepared statements, exception error mode. |
| Web server | Apache | `.htaccess` for directory listing off, optional security headers, blocking direct access to `*.sql`. |
| Markup / layout | HTML5, Bootstrap 5.3 | CDN for Bootstrap and jQuery 3.7. |
| Scripting | JavaScript (ES5-style IIFE + jQuery) | Broad compatibility with local Apache/PHP stacks. |
| Fonts | Google Fonts: Inter, Fraunces | Inter for UI; Fraunces for display headings on marketing and statistics views. |

---

## 5. Database Design

The logical model is **user-centric**: all academic rows reference `users.id`.

### 5.1 Entity summary

| Table | Purpose |
|-------|---------|
| **users** | Identity: name, unique email, password hash, optional student number and group name, creation timestamp. |
| **user_settings** | One row per user: `hours_per_day` (decimal, default 4.00). |
| **subjects** | Per-user modules: code, title, `exam_date`, `difficulty` (ENUM easy/medium/hard), optional notes. |
| **study_time_logs** | Per-user study entries: date, optional `subject_id`, hours, optional notes (e.g. timer session). |
| **plan_slot_overrides** | Manual planner hours: unique `(user_id, slot_date, subject_id)` with decimal hours. |

### 5.2 Referential integrity

- `user_settings`, `subjects`, `study_time_logs`, and `plan_slot_overrides` use **foreign keys** to `users` with `ON DELETE CASCADE` where appropriate.  
- `study_time_logs.subject_id` uses **`ON DELETE SET NULL`** so logs remain if a subject is removed.  
- Indices support queries by **user + exam date** and **user + log date**.

### 5.3 First-run behaviour

If tables are missing (e.g. partial import), **`includes/ensure_subjects_table.php`** and **`includes/ensure_planner_extras.php`** can create compatible tables from PHP. The canonical definition remains **`sql/schema.sql`**.

---

## 6. Functional Specification

### 6.1 Authentication and accounts

- **Registration:** collects full name, email, password (minimum length enforced on the form), optional student number and group name; stores **`password_hash`** via PHP’s `password_hash()` (bcrypt family). Inserts default `user_settings` row (4 h/day).  
- **Login:** email + password; `password_verify()`; session ID regenerated on login.  
- **Logout:** clears session and cookie; redirects to the public homepage.

### 6.2 Subjects management (`subjects.php`)

- **Server-side forms** (POST): add, update, delete subjects; optional **sample data load** with replace flag.  
- Validation: title and valid **YYYY-MM-DD** exam date required; difficulty normalised to ENUM values.  
- Redirect-after-POST pattern prevents duplicate submissions and supports flash-style query messages (`saved`, `deleted`, `samples`).

### 6.3 Dashboard (`index.php`)

- After login, the default dashboard loads subject and settings data via **GET** `api/subjects.php` and `api/settings.php`.  
- Displays: welcome copy, **workflow strip** (Subjects → Planner → Study & log), next exam summary, hours per day with **modal** to update (POST `api/settings.php` JSON), reminders for exams within fourteen days, top subjects table with **relative priority bar**.  
- Output built in JavaScript uses **HTML escaping** for user-controlled strings to reduce XSS risk.

### 6.4 Planner (`planner.php`)

- **Hours per day** control (1–12, step 0.5); persisted via settings API.  
- **Recalculate** rebuilds the automatic week and can clear stored overrides for that week via `api/plan-overrides.php`.  
- **Save manual hours** posts the grid of per-day, per-subject hour inputs.  
- **Ranked subjects** table shows score and relative priority bar.  
- **Study timer:** start, pause, resume, reset; log session to `study_time_logs` with optional subject and date; minimum duration rules enforced client- and server-side; recent log table refreshed from API.

### 6.5 Statistics (`statistics.php`)

- Server-rendered aggregates: subject counts, upcoming exams, exams within fourteen days, seven-day logged hours, all-time logged hours, difficulty distribution, **bar chart** of daily hours over the last seven days, recent log excerpt.

### 6.6 Public homepage (`home.php`)

- Marketing narrative, feature steps, call-to-action to register or log in.  
- Logged-in users are redirected to the dashboard.

### 6.7 JSON API surface (summary)

| Endpoint | Methods | Role |
|----------|---------|------|
| `api/subjects.php` | GET, POST, DELETE | List; create/update (POST body or form); delete by `?id=`. |
| `api/settings.php` | GET, POST | Read / update `hours_per_day` (JSON). |
| `api/plan-overrides.php` | GET, POST | Read overrides for date range; save week or clear week (JSON actions). |
| `api/study-log.php` | GET, POST | List logs; optional `?aggregate=week`; POST new log (JSON). |
| `api/seed-samples.php` | POST | Optional demo seed (should be disabled or protected on production systems). |

Responses follow the shape `{ "ok": true, ... }` or `{ "ok": false, "error": "..." }` with appropriate HTTP status codes.

---

## 7. Planning Logic (Priority and Weekly Split)

### 7.1 Per-subject score

For each subject, the client computes a **raw priority score** from:

- **Days until exam** (calendar days from “today”; exam day counts as zero; a small positive floor avoids division by zero).  
- **Difficulty weight:** easy = 1, medium = 2, hard = 3.  
- **Components** combined into a single score (urgency scales with inverse days; difficulty adds fixed and pressure terms scaled by inverse days).

Subjects are **sorted descending** by this score. A **percentage bar** is derived by normalising each score to the maximum in the current set (clamped 0–100%).

### 7.2 Weekly plan generation

- The **top five** ranked subjects that still have at least one day until the exam contribute to each of the next **seven days**.  
- For each day index, only subjects with **days left ≥ day index** receive a share.  
- Daily **user hours** are divided among active subjects **in proportion to each subject’s priority score** (so harder modules and closer exams receive more time); values are rounded to one decimal and tiny rounding drift is corrected on the highest-priority slot so the day still totals the chosen hours.  
- **Overrides** from the database replace computed hours for matching `(date, subject_id)` pairs after fetch.

This approach is **deterministic and explainable** in written coursework (suitable for comparison with “AI-style” prioritisation wording in the project title).

---

## 8. Security and Quality Measures

| Topic | Implementation |
|--------|------------------|
| SQL injection | PDO **prepared statements** throughout APIs and server pages. |
| Password storage | **`password_hash` / `password_verify`**. |
| Session fixation | **`session_regenerate_id(true)`** on login. |
| Transport | Optional **Secure** cookies when HTTPS (or trusted `X-Forwarded-Proto`). |
| HTTP headers | `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy` via Apache `mod_headers` where enabled. |
| Direct file access | `.htaccess` denies web access to `*.sql` under the project tree. |
| Output encoding | PHP uses **`htmlspecialchars`** in templates; JavaScript uses a text-node escape helper when building dynamic HTML. |

**Note:** Cross-site request forgery (CSRF) tokens are not implemented; for localhost class demos this is often accepted, but a production hardening pass would add synchroniser tokens on state-changing forms and APIs.

---

## 9. User Interface and Accessibility

- **Responsive** layout using Bootstrap grid and utility classes.  
- **Navigation:** distinct sets for guests (Home, Log in, Register) and authenticated users (Dashboard, Statistics, Subjects, Planner, user pill, Log out).  
- **Landmarks:** `main`, `nav` with `aria-label`, table **captions** where used, **`aria-current`** on current nav and workflow steps where applicable.  
- **Focus styles** and reduced-motion handling in CSS for keyboard users and motion sensitivity.  
- **Disclaimer** in the footer: planner output is guidance only; exam dates must be confirmed with faculty.

---

## 10. Source Code Organisation

```
colla/
├── api/                 # JSON endpoints (subjects, settings, plan overrides, study log, seed)
├── assets/
│   ├── css/style.css    # Global + homepage + statistics styling
│   ├── js/app.js        # Dashboard, planner, timer, API client
│   └── favicon.svg
├── includes/            # init, config, db, auth, data copy, header/footer, boot script, helpers
├── includes/partials/   # home-hero, workflow strip
├── sql/schema.sql       # Canonical database definition
├── home.php             # Public homepage
├── index.php            # Dashboard (authenticated)
├── subjects.php         # Subject CRUD (forms)
├── planner.php          # Planner + timer
├── statistics.php       # Statistics dashboard
├── login.php, register.php, logout.php
├── .htaccess            # Apache hardening helpers
├── README.md            # Short local setup for students
├── DEPLOY.md            # Hosting notes
└── PROJECT_REPORT.md    # This document
```

Static branding and module metadata for reports and footers live in **`includes/data.php`** and can be edited without touching program logic.

---

## 11. Deployment Notes

- **Local:** PHP 8+, extensions `pdo_mysql`, `json`, `session`; MySQL with schema imported; `AllowOverride` if `.htaccess` should apply.  
- **Configuration:** never commit real passwords; keep `includes/config.php` out of version control (see `.gitignore`).  
- **Production:** set `app.debug` to `false`, disable `display_errors`, configure `cookie_path` if the app is not at web root, consider removing or restricting `api/seed-samples.php`, and add HTTPS with HSTS at the reverse proxy where applicable.

---

## 12. Limitations and Future Enhancements

| Limitation | Possible enhancement |
|------------|----------------------|
| No email workflows | Password reset via tokenised email. |
| No CSRF tokens | Add token issuance in session and validate on POST/API. |
| Single timezone “today” | Explicit user timezone setting. |
| Simple priority model | Tunable weights, per-user preferences, or export to iCal. |
| English-only UI | Resource files or gettext for localisation. |
| Manual testing only | PHPUnit for APIs; browser tests for critical flows. |

---

## 13. Conclusion

The **Smart Study Planner** delivers a coherent **full-stack web application**: authenticated users manage subjects and study hours, obtain a **rule-based prioritised plan** with optional overrides, and record **study sessions** with aggregated statistics. The stack (**PHP, MySQL, Apache, Bootstrap, jQuery**) is appropriate for the module’s integrated project context, and the architecture separates **pages**, **JSON APIs**, and **data** clearly enough for maintenance, demonstration, and written technical reporting.

---

*End of report.*
