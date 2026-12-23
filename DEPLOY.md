# SchoolERP — Production Deploy Guide

## 1. Requirements
- PHP 8.3+, Composer 2, Node 20+, MySQL 8

## 2. Backend (Laravel)
```bash
cd backend
composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate
php artisan migrate --force
php artisan db:seed --force
php artisan school:create-admin admin@your-school-domain.com
php artisan config:cache
php artisan route:cache
chmod -R 775 storage bootstrap/cache
```

## 3. Frontend (Vue SPA)
```bash
cd frontend
npm ci
npm run build
cp -R dist/. ../backend/public/
```

Production seeding does not create the demo accounts. The command above prompts for an administrator name and a private password. Do not use the local demo address.

## 4. Apache (XAMPP) — Point docroot to backend/public

## 5. Backup (daily)
```bat
mysqldump -u root schoolerp > backup_%DATE%.sql
```
Task Scheduler এ daily run করুন।

## 6. Security
- APP_ENV=production, APP_DEBUG=false
- Strong DB password
- HTTPS (Let's Encrypt)
- Storage permissions
