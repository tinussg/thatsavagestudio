# That Savage Studio

Static portfolio + booking site for tattoo artist Marcel Backer (Pretoria, Gauteng), with a PHP admin portal for managing images, placements, and site content.

- Public site: `index.php`, `work.php` — plain HTML/CSS/vanilla JS rendered server-side from the DB. No framework, no build step, no composer/npm deps.
- Admin portal: `/admin/` — images (upload/tag/placement), arrange (slot ordering), content (all site copy), users.
- Target host: Afrihost Linux Silver (cPanel, Apache/LiteSpeed, PHP 8.x + 1 MySQL DB). Deploys by uploading the folder to `public_html`.

## Layout

```
index.php / work.php     public pages
assets/css|js|img        shared front-end (styles.css, main.js, generated images)
admin/                   admin portal (index.php, api.php, install.php, admin.css, admin.js)
app/                     private: config, lib, schema, seed, SQLite data   [web access DENIED]
uploads/work/            image derivatives (800/1600 webp + 1600 jpg)      [scripts DENIED]
router.php               dev-only router for `php -S` (mimics .htaccess rules)
scripts/build-images.sh  LEGACY one-shot pipeline that produced the original static
                         assets/img/work/* + manifest.js. Kept for reference; the admin
                         upload path (GD) supersedes it — do not re-run after install.
```

## Local dev

```bash
brew install php
php -m                       # want: gd pdo_sqlite pdo_mysql fileinfo exif
cp app/config.sample.php app/config.php   # defaults to sqlite at app/data/site.sqlite
php -S localhost:8080 router.php
# first run only:
open http://localhost:8080/admin/install.php   # token: install_token in app/config.php; creates schema, seeds site, first admin
```

The site works after install; `install.php` returns 404 once a user exists.

## Deploy (Afrihost / cPanel)

1. **MySQL**: cPanel → MySQL Databases → create DB + user, grant ALL PRIVILEGES.
2. **PHP**: cPanel → Select PHP Version → set ≥ 8.1; enable extensions `gd`, `fileinfo`, `exif`, `pdo_mysql`, `mbstring`.
3. **HTTPS**: enable SSL for the domain first (cPanel → SSL/TLS Status → run AutoSSL, or Let's Encrypt) and confirm `https://your-domain` loads. The root `.htaccess` forces HTTPS (301), so do this before the first admin login.
4. **Upload**: FTP the project folder into `public_html`, but do NOT upload: `.git/`, `.claude/`, `.gitignore`, `scripts/`, `README.md`, `router.php`, `app/data/`, or your local `app/config.php`. (The root `.htaccess` also blocks these paths as a backstop — don't rely on it alone.)
5. **Config**: copy `app/config.sample.php` → `app/config.php` on the server and set:
   ```php
   'db_dsn'  => 'mysql:host=localhost;dbname=CPANELUSER_dbname;charset=utf8mb4',
   'db_user' => 'CPANELUSER_dbuser',
   'db_pass' => '…',
   'site_url' => 'https://your-domain',
   ```
6. **Install**: set a long random `install_token` in `app/config.php`, then visit `https://your-domain/admin/install.php`, enter the token and create the first admin. Seeding copies the bundled `assets/img/work/NN-*` derivatives into `uploads/work/` — keep `assets/img/work/` in the upload for this first run.
7. **Upload limits**: the admin pre-resizes images client-side to ≤2400px JPEG, so default `upload_max_filesize` (often 2MB) can still reject large files — raise `upload_max_filesize`/`post_max_size` to ~16M in "Select PHP Version → Options" if uploads fail.
8. Keep `app/config.php` and `app/data/` out of version control (already in `.gitignore`).

`.htaccess` files ship with the repo: root (`Options -Indexes`, HTTP→HTTPS 301, security headers incl. HSTS/nosniff/frame-deny, blocks dotfiles except `.well-known/`, `scripts/`, `README.md`, `router.php`, `*.sql|md|sh|py`; 301s `*.html` → `*.php`), `app/` (deny all), `uploads/work/` (deny script execution).

Optional hardening: moving `app/` above `public_html` is **not** supported by the current code (paths are relative to the web root), so rely on `app/.htaccess` (deny all) to keep it private.

## Data model (summary)

`users`, `images` (w/h/color/alt/tags/in_portfolio/portfolio_order), `placements` (image_id × slot: hero|slider|teaser|artist), `settings` (key → scalar or JSON list), `login_attempts` (IP throttle). Schema: `app/schema.sqlite.sql` / `app/schema.mysql.sql`. Seed defaults: `app/seed.php`.
