# Deployment Guide — HelpDesk AI

Production setup for a Laravel + MySQL server (Ubuntu/Nginx + PHP-FPM).

## 1. Requirements

- PHP 8.3+ with extensions: `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `json`, `mbstring`, `openssl`, `pcre`, `pdo_mysql`, `tokenizer`, `xml`, `intl`
- MySQL 8.0+ (or MariaDB 10.6+)
- Composer 2
- Node.js 20+ (build assets)
- Nginx + PHP-FPM
- Supervisor (queue worker + scheduler safety)
- `mysqldump` on PATH (for `db:backup`)

## 2. First deploy

```bash
git clone <repo> /var/www/helpdeskai
cd /var/www/helpdeskai

composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate

# Edit .env (DB, MAIL, APP_URL, license, first admin, AI providers...)
# Set HELPDESK_ADMIN_EMAIL and a unique HELPDESK_ADMIN_PASSWORD (16+ chars).

php artisan migrate --force
php artisan db:seed --force

npm ci
npm run build

php artisan storage:link
# Remove HELPDESK_ADMIN_PASSWORD from .env before caching configuration.
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Set permissions:

```bash
chown -R www-data:www-data storage bootstrap/cache
```

## Production first admin

The production seeder never creates the public demo accounts or sample tickets. For a fresh production database, set these values in `.env` before seeding:

```env
HELPDESK_ADMIN_EMAIL=admin@your-company.example
HELPDESK_ADMIN_PASSWORD=<unique-random-password-at-least-16-characters>
```

Run `php artisan db:seed --force`, verify that the admin can sign in, then remove `HELPDESK_ADMIN_PASSWORD` from `.env` and only then run `php artisan config:cache`. Re-running the seeder will not replace an existing admin password. Keep the local/testing demo password out of production.

## 3. Environment (.env) essentials

```
APP_NAME="HelpDesk AI"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.com

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=helpdeskai
DB_USERNAME=helpdeskai
DB_PASSWORD=secret

QUEUE_CONNECTION=database
CACHE_STORE=database

# First production admin; required only for the first production seed
HELPDESK_ADMIN_EMAIL=admin@your-company.example
HELPDESK_ADMIN_PASSWORD=<unique-random-password-at-least-16-characters>

# SEO: generate your own IndexNow key; never reuse an example key
INDEXNOW_KEY=<your-unique-indexnow-key>

# Optional: path to mysqldump if not on PATH
# MYSQLDUMP_PATH=/usr/bin/mysqldump
```

Generate VAPID keys for web push (once):

```bash
php artisan vapid:generate   # see App\Console\Commands\GenerateVapidKeys
```

## 4. Scheduler & queue

The scheduler runs SLA checks, ticket reminders, DB backups and IndexNow submission.

Add one cron entry:

```
* * * * * cd /var/www/helpdeskai && php artisan schedule:run >> /dev/null 2>&1
```

Scheduled jobs (see `routes/console.php`):

| Command             | Frequency      |
|---------------------|----------------|
| `sla:check`         | every 5 min    |
| `tickets:snooze`    | every 5 min    |
| `reports:digest`    | daily 07:00    |
| `tickets:reminders` | daily 08:00    |
| `db:backup`         | daily 02:00    |
| `seo:indexnow`      | daily 02:45    |

Queue worker + scheduler are managed by Supervisor — see `deploy/supervisor.conf`.

## 5. Nginx

See `deploy/nginx.conf`. Reload after installing:

```bash
ln -s /var/www/helpdeskai/deploy/nginx.conf /etc/nginx/sites-enabled/helpdeskai
nginx -t && systemctl reload nginx
```

## 6. SEO / search engines

- Submit `https://your-domain.com/sitemap.xml` to Google Search Console.
- IndexNow auto-submits new/updated blog posts on publish, plus a daily batch. The key file must stay reachable at `https://your-domain.com/<INDEXNOW_KEY>.txt`.
- Blog RSS feed: `https://your-domain.com/blog/feed.xml`.

## 7. Upgrades

```bash
cd /var/www/helpdeskai
php artisan down
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
npm ci && npm run build
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan queue:restart
php artisan up
```

## 8. Backups

Daily SQL dumps are written to `storage/app/backups` (retains 14 by default).
Copy that directory off-server (S3/rsync) via your own cron for durability.

```bash
php artisan db:backup --keep=30
```

See [Release Readiness](docs/15-RELEASE-READINESS.md) for staging load tests, live channel checks, and backup/restore drills that must be completed against actual deployment infrastructure.
