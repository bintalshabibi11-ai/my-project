# Deploying Study Planner (PHP + MySQL)

For a **local / class** setup on WAMP, read **`README.md`** first. This file is for putting the same code on a hosting account.

## 1. Upload files

Upload the whole project to your host’s **document root** or a subfolder (e.g. `public_html/` or `public_html/colla/`).

## 2. Database

1. Create a MySQL database and user with `SELECT`, `INSERT`, `UPDATE`, `DELETE`, `CREATE` (for first-run table setup).
2. Import `sql/schema.sql` (phpMyAdmin **Import**, or `mysql -u USER -p < sql/schema.sql`).
3. Copy `includes/config.example.php` to `includes/config.php`.
4. Edit `includes/config.php`: set `db.host`, `db.name`, `db.user`, `db.pass`.

## 3. Production settings

In `includes/config.php`, under `app`:

- Set **`debug` to `false`** on the live site (hides SQL/error details and disables deep diagnostics).
- If the site is behind HTTPS termination (Cloudflare, nginx), set **`trust_forwarded_https` to `true`** so session cookies are marked `Secure`.
- If the app is not at the domain root, set **`cookie_path`** to your folder, e.g. `/colla/`.

## 4. PHP

- Use **PHP 8.0+** with extensions: `pdo_mysql`, `json`, `session`.
- On production, turn **`display_errors` off** in `php.ini` (with `debug` false, the app also avoids printing errors).

## 5. Apache

- Allow `.htaccess` overrides if you use the bundled rules (`AllowOverride All` for the app directory).
- Ensure **`mod_headers`** is enabled so the bundled rules apply (X-Content-Type-Options, X-Frame-Options, Referrer-Policy, Permissions-Policy).
- **HTTPS:** If the whole site is served over TLS, consider adding **Strict-Transport-Security** at the reverse proxy or in `mod_headers` (not enabled in the repo `.htaccess` so local HTTP/WAMP keeps working).

## 6. After go-live

- Register a test account, add a subject on **Subject input**, confirm **Overview** and **Daily plan** load data.
- Remove or protect `api/seed-samples.php` if you do not want authenticated users to bulk-load demo data via API.

## 7. Git

If you use Git, add `includes/config.php` to `.gitignore` so passwords are not committed; keep `includes/config.example.php` in the repo.
