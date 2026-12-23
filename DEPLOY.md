# SchoolERP — Production Deploy Guide

## 1. Requirements
- PHP 8.3+, Composer 2, Node 20+, MySQL 8
- Apache or Nginx with the document root set to `backend/public`

## 2. Backend (Laravel)
```bash
cd backend
composer install --no-dev --optimize-autoloader
cp .env.example .env          # first install only; then edit it (section 4)
php artisan key:generate      # first install only
php artisan migrate --force
php artisan db:seed --force
php artisan school:create-admin admin@your-school-domain.com   # first install only
php artisan storage:link      # first install only: serves uploaded photos at /storage
php artisan config:cache
php artisan route:cache
chmod -R 775 storage bootstrap/cache
```
The built frontend is already committed in `backend/public`, so no Node step is needed on the server
unless you change `frontend/` (section 3).

Production seeding does not create the demo accounts. `school:create-admin` prompts for an administrator
name and a private password. Never use the local demo addresses (`*@school.test`); if they exist, the seeder
disables them by giving them a random password and revoking their tokens.

## 3. Frontend (Vue SPA) — only after changing `frontend/`
```bash
cd frontend
npm ci
npm run build
rm -rf ../backend/public/assets
cp -R dist/. ../backend/public/
```
Remove the old `assets` folder first, otherwise old bundles pile up. Commit the result.

## 4. Environment (`backend/.env`)
- `APP_ENV=production`, `APP_DEBUG=false` (the example file ships with `local` and `true`)
- `APP_URL=https://your-school-domain.com`
- `APP_TIMEZONE=Asia/Dhaka` (the default). It decides what "today" means for attendance, fee dates, notices and the
  backup schedule. Times saved before this setting existed were stored as UTC, so old *created/updated at* times
  (for example in the activity log) show about six hours early; dates such as attendance are not affected.
- `DB_CONNECTION=mysql` and the `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` values (strong password)
- `SANCTUM_EXPIRATION_MINUTES` — login lifetime in minutes (default 10080 = 7 days)
- **Mail** is used only for password-reset links. With the default `MAIL_MAILER=log` nothing is sent (the link is
  written to `storage/logs/laravel.log`). To enable it set `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`,
  `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_SCHEME` (`smtps` for port 465) and `MAIL_FROM_ADDRESS`/`MAIL_FROM_NAME`.
  `APP_URL` must be the public address, because the emailed link is built from it. Then try *Forgot your password?*
  with a real account and check the email arrives (and is not in spam).
- CORS only allows the Vite dev servers (`config/cors.php`). That is fine while the SPA and API are served from
  the same domain. If the frontend is hosted on a different domain, add it there.

## 5. Updating an existing installation
```bash
git pull
cd backend
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache && php artisan route:cache
```
Take a database backup first (section 6).

**When a release adds permissions**, run `php artisan db:seed --force`. Releases so far that need it:
the `view-routine` permission, which the Teacher role now uses instead of `manage-routine`.
Be aware that the seeder **resets the Admin, Teacher and Accountant roles to their default permissions**, so any
changes made under *Users and roles* to those three roles are overwritten. Note them down and reapply them
afterwards. Roles you created yourself are not touched. The seeder also recreates the default year `2026`, its
classes (Play, Nursery, 1–5) and subjects if they are missing.

Migrations worth knowing about:
- `2026_12_24_000000_keep_one_current_academic_year` — if several academic years are marked current, keeps only
  the newest one.

## 6. Backup
`php artisan school:backup` writes one zip to `backend/storage/app/backups/auto-backup-YYYYMMDD-HHMMSS.zip`
containing `database.sql` (a `mysqldump` of the database) and every uploaded file (`uploads/`). It runs
automatically every day at `BACKUP_TIME` (default 02:00, server time) and deletes automatic backups older than
`BACKUP_KEEP_DAYS` (default 14). Files that are not `auto-backup-*.zip` are never deleted.

The application only schedules the job; the server has to run the scheduler once a minute:
- Linux cron: `* * * * * cd /path/to/backend && php artisan schedule:run >> /dev/null 2>&1`
- Windows Task Scheduler: run `php artisan schedule:run` in `backend` every minute.

If `mysqldump` is not on the PATH (typical for XAMPP), set `BACKUP_MYSQLDUMP_PATH` in `.env` to its full path,
for example `C:\xampp\mysql\bin\mysqldump.exe`. Run `php artisan school:backup` once by hand after setting up and
check that the zip appears.

The backups live on the same server as the data, so they do not protect against losing the server: copy the
folder somewhere else regularly (another machine or cloud storage). They contain real student data: never commit
them (the repository `.gitignore` excludes them) and never put them in a web-served folder.

To restore, unzip, then `mysql -u root -p schoolerp < database.sql` and copy `uploads/` back into
`backend/storage/app/public`. Test a restore on a spare database occasionally.

## 7. Security checklist
- `APP_ENV=production`, `APP_DEBUG=false`
- Strong database password; the database user should not be `root`
- HTTPS (for example Let's Encrypt)
- `storage` and `bootstrap/cache` writable by the web server only
- Portal and teacher logins need passwords of at least 12 characters; users can change their own at `/account/password`
- Make sure the version you deploy includes the fix that stopped the public website and the guardian portal from
  returning teacher salary, NID and contact details. If an older version ran in public, treat those details as
  exposed.
- Inactive teachers, guardians whose students are all inactive, and accounts switched off under *Users and roles*
  cannot sign in; their tokens are revoked on the next request.

## 8. After deploying
- `GET /api/health` should return `{"ok":true,...}`.
- Sign in as the administrator and open the dashboard.
- Check *Setup → Academic Year*: exactly one year should be marked current.
- To start a new school year: *Setup → Academic Year → Start a new year*, then **Promotion**, then mark the
  new year current.
