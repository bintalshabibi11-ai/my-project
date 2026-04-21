# Study Planner (EEC10212)

Student coursework project: a small **PHP + MySQL** web app for planning revision (subjects, weekly split, study timer). It is meant to run on **localhost** (for example **WAMP** on Windows), not as a hardened public internet service.

## Quick start (local)

1. Create a MySQL database and import `sql/schema.sql`.
2. Copy `includes/config.example.php` to `includes/config.php` and set your database credentials.
3. Open the site in the browser (e.g. `http://localhost/colla/home.php`).
4. Register a user, add subjects, then use **Dashboard**, **Planner**, and **Statistics**.

See `DEPLOY.md` if you ever host it elsewhere; for class demos, localhost is enough.

## Code layout

| Path | Role |
|------|------|
| `includes/init.php` | Loads config, session, DB, current user |
| `includes/auth.php` | Login, registration, session checks |
| `api/*.php` | JSON endpoints for the logged-in UI |
| `assets/js/app.js` | Dashboard + planner + timer client logic |
| `assets/css/style.css` | Shared styles |

Subjects are saved with **normal HTML forms** on `subjects.php`. The JavaScript only reads subjects from the API for the dashboard and planner.
