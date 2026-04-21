# Study Planner — Student guide to how the site works and how the code is organised

This document is for someone who knows basic HTML and a little PHP, and wants to **understand the whole project** without reading every line first. After you read it, you should know: what the app does for users, how a page is built, where the database is used, and what the main JavaScript file is responsible for.

---

## 1. What the website does (in one paragraph)

Students **register and log in**. They add **subjects** (modules) with **exam dates** and **difficulty**. They set **hours per day** they can study. The **dashboard** shows the next exam, reminders, and a priority table. The **planner** builds a suggested **week** of study time split across subjects (harder + sooner exams get more hours), lets them **edit hours** per day, and **save** those edits. A **study timer** logs time into a **study log**. **Statistics** shows simple totals from the database. Marketing text on **home** comes from a PHP data file, not from MySQL.

---

## 2. The three layers (how it is “architected”)

| Layer | Technology | Role |
|--------|--------------|------|
| **Browser** | HTML, CSS, Bootstrap, jQuery (`assets/js/app.js`) | Buttons, tables, planner UI, timer; talks to the server using JSON over HTTP. |
| **Server** | PHP pages + small JSON **API** scripts under `api/` | Checks who is logged in, runs SQL, returns HTML pages or JSON. |
| **Database** | MySQL (see `sql/schema.sql`) | Stores users, settings, subjects, study logs, planner overrides. |

Nothing in the browser “remembers” subjects by itself for logged-in users: the **source of truth** is MySQL. JavaScript **loads** and **updates** data through the APIs.

---

## 3. Folder map (what lives where)

```
colla/
├── index.php          → Dashboard (must be logged in)
├── home.php           → Public home / marketing
├── login.php, register.php, logout.php
├── planner.php        → Weekly plan + timer
├── subjects.php       → Add/edit/delete subjects (HTML forms, no AJAX)
├── statistics.php     → Server-side stats page
├── api/               → JSON endpoints (subjects, settings, study log, plan overrides, seed)
├── assets/
│   ├── css/style.css  → Look and feel
│   └── js/app.js      → Dashboard + planner + timer behaviour
├── includes/          → Shared PHP: init, auth, DB, header, footer, config
├── sql/schema.sql     → Tables to create in MySQL
└── README.md          → Short setup notes
```

---

## 4. Every page starts the same way: `includes/init.php`

Almost every `.php` file in the root begins with:

```php
require_once __DIR__ . '/includes/init.php';
```

**What `init.php` does (in order):**

1. Loads **`bootstrap.php`** → reads **`includes/config.php`** (database name, user, password, `app.debug`, cookie settings).
2. Turns off noisy PHP errors in the browser when **debug** is `false` (good for demos).
3. Starts a **PHP session** (so “logged in” is remembered between clicks). Cookie options support HTTPS and subfolders.
4. Loads **`db.php`** → opens **one PDO connection** to MySQL (`db()`).
5. Loads **`auth.php`** → functions like `get_logged_in_user()`, `require_login_page()`.
6. Loads **`data.php`** into **`$data`** → fixed text (module title, group name, welcome lines). **Not** per-user subjects.
7. Sets **`$currentUser`** to the logged-in user’s row from the database, or **`null`** if not logged in.

After `init.php`, every page can use **`$pdo`**, **`$currentUser`**, and **`$data`**.

---

## 5. How a normal “logged-in page” is built (example: `index.php`)

Typical pattern:

1. `require_once init.php`
2. If guest, `header('Location: home.php')` or similar.
3. `require_login_page()` if the page must not be visible to guests.
4. Set **`$pageTitle`** (and sometimes **`$bodyExtraClass`**).
5. `require header.php` → prints `<!DOCTYPE html>`, `<head>`, navigation, opens `<main>`.
6. Print the **HTML** for that page (dashboard cards, tables with `id="..."` that JavaScript will fill).
7. **`boot-script.php`** (on pages that use `app.js` while logged in) → injects a small `<script>` that sets **`window.STUDY_PLANNER_BOOT`** (logged-in flag, hours per day, API path prefix).
8. `require footer.php` → closes layout, loads jQuery, Bootstrap JS, **`assets/js/app.js`**.

**`header.php`** also loads CSS (with a version query string so changes show up) and uses **`$data['project']`** for titles and branding.

---

## 6. Authentication: who is “logged in”?

| File | Purpose |
|------|---------|
| `includes/auth.php` | `get_logged_in_user()`, `login_user()`, `logout_user()`, `register_user()`, `attempt_login()`, `require_login_page()`, `require_login_api()`. |
| `login.php` / `register.php` | Forms that POST to themselves; on success, `login_user($id)` and redirect. |
| `logout.php` | Clears session and redirects. |

The session stores **`$_SESSION['user_id']`**. `get_logged_in_user()` reads that id and loads the row from **`users`**.

**API scripts** use **`require_login_api()`** instead of redirecting: they return JSON **`401`** if there is no session.

---

## 7. The database tables (what each is for)

Defined in **`sql/schema.sql`**:

| Table | Plain meaning |
|-------|----------------|
| **`users`** | One row per account (name, email, password hash, student/group fields). |
| **`user_settings`** | One row per user: **`hours_per_day`** for the planner. |
| **`subjects`** | Each subject row belongs to a **`user_id`**: code, title, **exam_date**, **difficulty**, notes. |
| **`study_time_logs`** | Each row: user, date, optional subject, hours, notes (timer or manual log). |
| **`plan_slot_overrides`** | When the user edits the suggested hours for a **specific date + subject**, those numbers are stored here so the planner can reload them. |

Foreign keys tie rows to **`users`** (and subjects to **`subjects`**) so data stays consistent when users are removed.

---

## 8. The `api/` folder — JSON instead of HTML

These files are **not** full pages. They send **`Content-Type: application/json`** and **`echo json_encode([...])`**.

| File | GET | POST (typical) |
|------|-----|----------------|
| **`api/subjects.php`** | List subjects for logged-in user. | Create/update subject (also supports PUT/DELETE). |
| **`api/settings.php`** | Read **`hours_per_day`**. | Save new hours (JSON body). |
| **`api/study-log.php`** | List recent logs or week total. | Add a log row (timer uses this). |
| **`api/plan-overrides.php`** | Load overrides between two dates. | Save or clear a week of manual slot hours. |
| **`api/seed-samples.php`** | — | Optional demo subjects for the account. |

They all **`require_once ../includes/init.php`** then **`require_login_api()`** so only logged-in users hit the database.

---

## 9. `subjects.php` — why some things are *not* in `app.js`

Subjects are added and edited with **normal HTML `<form method="post">`** on **`subjects.php`**. The browser sends a normal POST; PHP validates and runs **INSERT/UPDATE/DELETE** with PDO. **No JavaScript is required** to save a subject — good for reliability and for reports (“server-side CRUD”).

The **dashboard and planner** still use **`api/subjects.php`** to **read** the same data into the browser for ranking and charts.

---

## 10. `assets/js/app.js` — what each *part* does

The file is one big **jQuery** module: `(function ($) { ... })(jQuery);`  
It reads **`window.STUDY_PLANNER_BOOT`** from **`includes/boot-script.php`** (`loggedIn`, `settings.hours_per_day`, **`apiPrefix`** if the site lives in a subfolder).

Rough **sections** (read top-to-bottom in the file):

| Section | Role |
|---------|------|
| **`boot()` / `apiUrl()`** | Read config from the page; build correct URLs to `api/...`. |
| **`refreshSubjectsAndSettings()`** | Two `$.getJSON` calls in parallel; fills **`subjectsCache`** and **`hoursCache`**. |
| **Scoring helpers** | **`difficultyWeight`**, **`daysUntilExam`**, **`rawPriorityScore`**, **`rankedSubjects`** — numbers used to sort subjects and split hours. |
| **`buildWeeklyPlan()`** | Builds **7 days** from today; for each day, shares **`hoursPerDay`** across up to 5 subjects in proportion to score; fixes rounding “drift” on one slot. |
| **`renderDashboard()`** | Fills `#dash-next-exam`, `#dash-alerts`, `#dash-top-subjects`, etc. |
| **`bindPlannerPage()`** | Planner hours field, **Regenerate**, **Save manual hours**, loads **plan-overrides**, renders week cards with editable inputs. |
| **`bindStudyTimer()`** | Start/pause/resume/reset; **Log session** POSTs to **`api/study-log.php`**. |
| **`bindSettingsSnippet()`** | Dashboard “Change hours” button + modal (or `prompt` fallback). |
| **`$(function () { ... })`** | On document ready: if logged in and dashboard/planner present, refresh data then render. |

**`escapeHtml()`** is used whenever strings are concatenated into HTML from API data (helps avoid XSS).

---

## 11. `includes/bootstrap.php` and `includes/config.php`

| File | Role |
|------|------|
| **`config.php`** (you create from **`config.example.php`**) | Database host/name/user/password; **`app.debug`**, cookie path, optional HTTPS proxy flag. |
| **`bootstrap.php`** | **`planner_config()`** (cached array), **`planner_debug()`**, **`planner_https_request()`** for secure cookies, **`planner_technical_append()`** for optional extra error text when debug is on. |

---

## 12. “Ensure” helpers — tables created on first use (optional)

| File | Role |
|------|------|
| **`includes/ensure_subjects_table.php`** | If **`subjects`** is missing, **`CREATE TABLE IF NOT EXISTS`** (helps half-imported databases). |
| **`includes/ensure_planner_extras.php`** | Same idea for **`study_time_logs`** and **`plan_slot_overrides`**. |

Some API files **`require_once`** these before running queries so a first-time developer sees fewer raw SQL errors.

---

## 13. CSS (`assets/css/style.css`)

Bootstrap provides layout and components. **`style.css`** adds:

- Colours and fonts (**`:root`** variables),
- Navbar, cards, workflow strip, planner cards, difficulty badges, timer face, public home layout, statistics layout.

Search for comments like **`/* ----- Planner ----- */`** to jump between sections.

---

## 14. How to follow a single user action in the code

**“User clicks Save on planner manual hours”**

1. **`planner.php`** rendered the button **`#btn-save-plan-slots`** and inputs **`.planner-slot-hours`**.  
2. **`app.js`** collects each input’s `data-iso`, `data-sid`, and value → POST JSON to **`api/plan-overrides.php`** with **`action: save_week`**.  
3. **`plan-overrides.php`** deletes old rows for that week, inserts new rows (only valid subject ids for that user), commits.  
4. **`app.js`** calls **`redraw()`** which reloads overrides and re-renders the week.

**“User registers”**

1. **`register.php`** POST → **`register_user()`** in **`auth.php`** inserts **`users`** + default **`user_settings`**.  
2. **`login_user($id)`** → redirect to dashboard.

---

## 15. Glossary (quick terms)

| Term | Meaning here |
|------|----------------|
| **PDO** | PHP’s safe way to run SQL with **placeholders** (`?`) to avoid injection. |
| **JSON API** | A `.php` URL that returns **`{"ok": true, ...}`** instead of HTML. |
| **Session** | Server-side storage keyed by a cookie; holds **`user_id`** after login. |
| **CSRF** | Not heavily used on JSON here; forms on `subjects.php` use normal POST. |
| **Bootstrap** | CSS/JS framework for responsive layout and modals. |
| **jQuery** | **`$`** — DOM helpers and **`$.ajax` / `$.getJSON`**. |

---

## 16. What to read in what order (suggested)

1. **`sql/schema.sql`** — know the tables.  
2. **`includes/init.php`** → **`auth.php`** → **`db.php`** — how every page gets `$pdo` and `$currentUser`.  
3. **`index.php`** + **`planner.php`** — HTML “hooks” (`id` attributes) the JS fills.  
4. **`assets/js/app.js`** — start at **`$(function`** at the bottom, then jump to **`buildWeeklyPlan`** and **`bindPlannerPage`**.  
5. **`api/subjects.php`** and **`api/plan-overrides.php`** — see how JSON maps to SQL.

---

## 17. Related files in this repo

- **`README.md`** — how to install quickly.  
- **`PROJECT_REPORT.md`** — formal module-style report (architecture, security, algorithm).  
- **`DEPLOY.md`** — if you move the project off localhost.

This guide is meant to be **readable first**; the code is the detailed truth. When in doubt, search the project for a string you see on the page or an `id="..."` from the HTML and follow it into PHP or JavaScript.
