# Deploying to cPanel (no SSH)

The live server is shared cPanel hosting **without SSH, Git, Composer or Node**.
Everything is prepared on the developer's computer and uploaded as a ZIP.

## What the package contains

`php scripts/build-deploy.php` writes three files to `../_deploy/`:

| File | What it is |
|---|---|
| `1-cherryblossomretreat-laravel.zip` | `cbr-app/` (the Laravel app, **outside** the web root) and `public_html/` (the web root: `index.php`, CSS, JS, images, fonts, `.htaccess`). Production `.env` included with a fresh `APP_KEY`; dependencies installed with `--no-dev`. |
| `cbr-database.sql` | A **fresh** database: all current site content, 50 reviews, the photo library and one admin user. No test data, sessions or logs. |
| `cbr-admin-temp-password.txt` | The admin's first password. Keep it private; the owner must change it at the first sign-in. Delete the file afterwards. |

Server layout after upload:

```
/home/<cpanel-user>/
├── cbr-app/          ← Laravel (app, config, vendor, storage, .env) — not web-accessible
└── public_html/      ← web root (index.php loads ../cbr-app)
```

## First deployment

1. **Backup** the current site: cPanel → File Manager → select `public_html` →
   *Compress* → download the ZIP.
2. **Database:** cPanel → *MySQL Databases*
   - create a database (e.g. `user_cbr`) and a user with a strong password,
   - add the user to the database with **ALL PRIVILEGES**.
3. **Import:** cPanel → *phpMyAdmin* → select the new database → *Import* →
   choose `cbr-database.sql` → *Go*.
4. **Upload:** File Manager → your home folder (one level **above**
   `public_html`) → *Upload* `1-cherryblossomretreat-laravel.zip` → right-click
   → *Extract* → allow overwrite. This creates/updates `cbr-app/` and
   `public_html/`.
   - Remove the old static files that are no longer used from `public_html`
     (`index.html`, `js/config.js`). `index.html` would otherwise be served
     instead of the PHP site.
5. **Configure:** edit `cbr-app/.env` (File Manager → *Edit*): set `DB_DATABASE`,
   `DB_USERNAME`, `DB_PASSWORD`. If the site is not on
   `https://cherryblossomretreat.com`, also change `APP_URL` and `TRUSTED_HOSTS`.
6. **PHP version:** cPanel → *MultiPHP Manager* → PHP **8.2 or newer** for the
   domain. Required extensions: `pdo_mysql`, `mbstring`, `openssl`, `gd` (with
   WebP), `fileinfo`, `sodium` or `openssl`. In *MultiPHP INI Editor* set
   `expose_php = Off`, `display_errors = Off`, `upload_max_filesize = 10M`,
   `post_max_size = 12M`.
7. **Permissions:** `cbr-app/storage/` (and everything in it) and
   `public_html/uploads/` must be writable (755 folders / 644 files is normal on
   cPanel).
8. **SSL:** make sure the site opens with `https://` (cPanel → *SSL/TLS
   Status* → AutoSSL). The admin session cookie is `Secure`, so the admin panel
   only works over HTTPS.
9. **Test:**
   - `https://cherryblossomretreat.com` – the site looks exactly as before.
   - `https://cherryblossomretreat.com/dx4ze9` – sign in with `admin` and the
     temporary password, choose a new password, save the recovery codes.
   - Edit something small (e.g. the hero text), save, check the website,
     then restore it from *History*.

## Updating later

Run `php scripts/build-deploy.php` again, then upload only what changed, or the
whole ZIP **except**:

- `cbr-app/.env` – keep the server's copy (it has the real DB password and
  `APP_KEY`). Delete `.env` from the ZIP before uploading, or don't overwrite it.
- `public_html/uploads/` – photos uploaded from the admin (the ZIP has none).
- **Do not import `cbr-database.sql` again** – that would replace everything
  the owner changed in the admin. For a schema change, ship a small SQL patch.

After uploading changed PHP/Blade files, delete the files in
`cbr-app/bootstrap/cache/` except `.gitignore` if they exist, and the files in
`cbr-app/storage/framework/views/`.

## Reset the admin password

For when the owner forgot the password **and** has no recovery codes left. On
the developer's computer:

```bash
php artisan cms:admin-reset admin
```

It prints a new temporary password and an `UPDATE admins …` SQL line. Paste the
line in phpMyAdmin → the live database → *SQL* → *Go*, and give the password to
the owner privately. They must change it at the next sign-in. This also unlocks
a locked account.

## Unlock a locked account early

The lock ends by itself after 15 minutes. To end it now, in phpMyAdmin:

```sql
UPDATE admins SET failed_attempts = 0, locked_until = NULL WHERE username = 'admin';
```

## Local development

```bash
composer install
cp .env.example .env && php artisan key:generate
# create the MySQL database named in .env (default cbr_cms)
php artisan migrate --seed      # prints the admin's temporary password
php artisan serve --host=127.0.0.1 --port=8765
```

Open `http://127.0.0.1:8765` (any port or `localhost` also works locally; in
production all URLs follow `APP_URL`). The
admin is at `/dx4ze9`. For automated local tests only, `CAPTCHA_TEST_BYPASS=true`
in `.env` skips the security code; it has no effect unless `APP_ENV=local`.
