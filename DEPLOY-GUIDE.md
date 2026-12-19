# Deploy guide

The site is now a Laravel app with an admin panel. Full steps: [docs/DEPLOY.md](docs/DEPLOY.md).

Short version: `php scripts/build-deploy.php` → `../_deploy/1-cherryblossomretreat-laravel.zip`
(+ `cbr-database.sql`, `cbr-admin-temp-password.txt`) → first time: create the
database in cPanel, import the SQL in phpMyAdmin, extract the ZIP one level above
`public_html`, fill the DB details in `cbr-app/.env`.
