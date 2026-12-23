# SchoolERP — Laravel + Vue SPA (Play → Class 5)

A school management system: admin panel, guardian portal, teacher portal and a public website.
Not included: hostel, transport. Routines are per class (no separate class-subject-teacher mapping).

## Run (local)
Windows, one step: double-click `start.bat` in the project folder (or run it from any folder). It opens the backend
and the frontend in two windows and then the site at http://localhost:5173. Close the two windows to stop. Or manually:
```
cd backend && php artisan serve --host=127.0.0.1 --port=8002
cd frontend && npm run dev        # http://localhost:5173, proxies /api to port 8002
```
Demo logins (local development only, created by `php artisan db:seed`; password `password`):
`admin@school.test`, `teacher@school.test`, `accountant@school.test`.
Production seeding does not create them; see [DEPLOY.md](DEPLOY.md).

## Tests

Every push to `main` and every pull request runs the suite on GitHub Actions (`.github/workflows/tests.yml`):
backend on SQLite, backend on MySQL 8, a frontend build, and a check that `backend/public` was rebuilt whenever the
frontend sources changed. Check the *Actions* tab for the result.
```
cd backend && php artisan test --compact
```
By default tests run on in-memory SQLite. The same suite can run against a real MySQL/MariaDB server, which
exercises the database-specific SQL (date grouping, roll-number ordering) and the real migrations:
```
mysql -uroot -e "CREATE DATABASE schoolerp_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
cd backend && vendor/bin/phpunit -c phpunit.mysql.xml
```
`phpunit.mysql.xml` connects as `root` with no password to `schoolerp_test` on 127.0.0.1; edit it for your server.
The suite wipes that database on every run, so tests refuse to run on a MySQL database whose name does not end in
`_test`. It passes on MariaDB 10.11; it has not been run on MySQL 8.

## What is implemented

**Academic set-up**: academic years (only one can be current), classes, sections (can be switched off in
website settings), subjects mapped to classes, grading scale, exam subject full marks.
**Year rollover**: *Setup → Academic Year → Start a new year* copies classes, sections, class subjects and
fee structures (optionally) into a new year. Students are moved separately with **Promotion**.

**Students**: registration with photo and guardian details, search and filters, CSV import/export,
trash and restore, promotion to the next year (the guardian's portal login moves with the student).
**Teachers**: CRUD, CSV import/export, trash and restore, optional login created from the form.
**Class routine**: weekly timetable by class or teacher, with overlap checks (same teacher, class or room).
**Attendance**: students and teachers.
**Exams**: exams, schedules, marks entry (bulk, CSV), results with grades (a student with no marks shows
"No marks"), result cards and admit cards.
**Fees**: fee structures with monthly overrides, collection with receipts, dues report.
**Accounts**: income and expenses with managed categories.
**Notices**: audience (`all`, `students`, `teachers`), publish and expiry dates.
**Website CMS**: settings, sliders, gallery, admission enquiries; public home, about, gallery, notices, admission.
**Activity log** (Admin only), **dashboard**, **users and roles**.

## Accounts and access

| Role | Lands on | Can do |
|---|---|---|
| Admin | `/admin` | everything |
| Teacher | `/teacher` | own routine, attendance summary and notices; admin tools allowed by permissions (dashboard, attendance, exams; routine view-only) |
| Accountant | `/admin` | dashboard, fees, accounts |
| Guardian | `/portal` | child's attendance, fees, results, routine and notices |

Permissions: `manage-users`, `manage-roles`, `manage-academic`, `manage-students`, `manage-teachers`,
`manage-routine`, `view-routine`, `manage-attendance`, `manage-exams`, `manage-fees`, `manage-accounts`,
`manage-notices`, `manage-settings` (Settings & branding: logo, school info, theme colors, sidebar style), `view-dashboard`. Roles and their permissions are edited under *Users and roles*.
After pulling a version that adds permissions, run `php artisan db:seed --class=DatabaseSeeder`.

**Teacher logins**: enter a *Login password* (12+ characters, needs an email) when registering or editing a
teacher. This creates a Teacher-role user linked through `teachers.user_id`; entering a password again resets it.
A teacher is matched to a login by `user_id`, otherwise by the same email address.
Teachers with only `view-routine` see only their own periods.

**Guardian logins**: *Students → create portal login* (12+ characters). Creating one again for the same
student replaces the existing login instead of adding a second user. For siblings, create the login for the
first child, then use *Link an existing guardian login* (chain icon) on the other children with the same email;
the portal then shows a button per child. Promotion keeps the link and the new year's record replaces the old one.

**Security rules**
- Everyone can change their own password (`/account/password`, 12+ characters); other devices are signed out.
- *Forgot your password?* on the login page emails a one-hour link (`/reset-password`). The answer never reveals
  whether an email has an account, disabled accounts get no link, a link works once, and a reset signs the user out everywhere.
- A login is refused, and its tokens revoked, when its teacher is inactive or removed, or when all of its
  students are inactive or removed.
- An admin can switch any login off by hand (*Users and roles*, power icon). It signs the user out at once, is
  logged in the activity log, and cannot be used on your own account or the last active administrator.
- Login is throttled to 5 attempts per minute; tokens expire after 7 days (`SANCTUM_EXPIRATION_MINUTES`).
- The public website exposes only a teacher's name and designation, never salary, NID or contact details.
- The dashboard shows fee figures only with `manage-fees` and income/expense figures only with `manage-accounts`;
  teachers see counts, attendance and notices only.
- The school timezone is `Asia/Dhaka` (`APP_TIMEZONE`), so "today" changes at local midnight.

## API (all under `/api`, Sanctum bearer token)
- Public: `GET /health`, `POST /login`, `GET /website`, `GET /notices-public`, `POST /admission-enquiry`
- Account: `GET /me`, `POST /logout`, `POST /change-password`, `POST /forgot-password`, `POST /reset-password`
- Portals: `GET /portal/me` (guardian), `GET /teacher-portal/me` (teacher), `POST /portal/students/{id}/user`
- Resources (index, show, create, update, delete; permission in brackets):
  `academic-years`, `classes`, `sections`, `subjects` (`manage-academic`), `students`, `guardians` (`manage-students`),
  `teachers` (`manage-teachers`), `routines` (read: `view-routine` or `manage-routine`; write: `manage-routine`),
  `attendances`, `teacher-attendances` (`manage-attendance`), `exams`, `marks` (`manage-exams`),
  `fee-collections`, `fee-structures` (`manage-fees`), `transactions` (`manage-accounts`), `notices` (`manage-notices`)
- Other: `POST /academic-years/rollover`, `POST /promote`, `GET /routine-options`, `GET /dashboard`,
  `GET /results`, `GET /admit-cards/*`, `GET /fee-due`, `GET /activity-logs`, `/roles`, `/permissions`

## Known limitations
- "Forgot your password?" emails a reset link, but only works once mail is configured (see DEPLOY.md); until then an admin sets a new password from the form.
- Backups run daily (`php artisan school:backup`, needs the scheduler; see DEPLOY.md) but stay on the same server until you copy them elsewhere. No SMS or email notifications.
- The guardian portal shows each child's latest academic-year record only (earlier years are not browsable).
- There is no screen to unlink a guardian login from a student.
- Rollover does not copy routines, exams or students.
- Teacher portal is read-only; attendance and marks are entered in the admin pages.
- The frontend is one large bundle and has no automated browser tests.

## Frontend build
The built SPA is committed in `backend/public`. After changing `frontend/`, run:
```
cd frontend && npm run build
rm -rf ../backend/public/assets && cp -R dist/. ../backend/public/
```
