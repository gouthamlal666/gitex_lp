# RAG Holdings at GITEX GLOBAL 2026

Landing page plus a lead admin, on the TALL stack: Tailwind CSS, Alpine.js, Laravel 13, Livewire 4.

| URL | What |
| --- | --- |
| `/` | Landing page (`resources/views/landing.blade.php`, plain HTML + Alpine) |
| `POST /leads` | Form endpoint. Saves a lead (JSON, rate limited, honeypot, optional reCAPTCHA v3) |
| `/admin/login` | Admin login |
| `/admin` | Leads dashboard: stats, 14-day chart, filters, search, status and notes, CSV export |

## Run locally

```bash
composer install
npm install
cp .env.example .env        # then set DB_* (MySQL gitex_db), ADMIN_EMAIL and ADMIN_PASSWORD
php artisan key:generate
php artisan migrate --seed  # creates the admin login from .env
npm run build               # Tailwind: src/input.css -> public/assets/css/app.css
php artisan serve --port=5173
```

## Local database

Locally the app uses the `gitex_db` database on XAMPP's MariaDB (phpMyAdmin), `127.0.0.1:3308`, user `root`, no password.

## Admin logins

- First login: `ADMIN_EMAIL` / `ADMIN_PASSWORD` in `.env`, then `php artisan db:seed`.
- Add another login or reset a password: `php artisan admin:user someone@ragroup.ae --name="Name"`.

## Deploy

Point the web server's document root at `public/`. On the server:

```bash
composer install --no-dev --optimize-autoloader
php artisan migrate --force --seed
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

Set `APP_ENV=production`, `APP_DEBUG=false` and `APP_URL` in `.env`. The app uses MySQL: create the database (utf8mb4) and set the `DB_*` values.
`storage/` and `bootstrap/cache/` must be writable by the web server.

## Tests

```bash
php artisan test
```
