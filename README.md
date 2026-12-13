# AGILE Membership and Student Welfare Management System

Web application for the Academic Guild of IT Learners and Experts (AGILE), the BSIT student organization of the PUP Open University System. The full specification is in [docs/project-context.md](docs/project-context.md), and build progress is in [docs/development-log.md](docs/development-log.md).

## What it does

- **Public portal:** a home page whose wording is edited in Settings (including Why join AGILE: benefits, IT skills and recent past events), about AGILE with officer photos when they choose, committees, news, events (members register), publications, open positions, Ask for Help, tracking by code.
- **Membership:** apply without an account (email code); General Membership needs only the current COR, positions also ask AGILE's registration questions; documents with version history, decisions by the Committee Head (BR-20), member records, ID and certificate requests, member verification by the QR on the ID, candidacy for elected offices.
- **Recruitment:** HR requests, vacancies, interviews with AGILE's question bank, the MSW interviewer's assessment, the Applicant profile, appointments.
- **Student welfare:** confidential, encrypted cases with categories, priority, referrals, follow-ups and closure.
- **Eligibility screening** of officers each semester.
- **Communications:** email templates and drafts, in-app notifications with preferences, content publishing, event attendance, service requests.
- **Administration:** seven account roles plus guests, with a tested permission matrix and an emailed sign-in code for staff, who can see and remove their trusted browsers; dashboards, search, reports (PDF/CSV), audit log, settings, backups and document archiving.

## Requirements

- PHP 8.2 or newer with the `fileinfo`, `gd`, `mbstring`, `openssl`, `pdo_mysql` and `zip` extensions. `exif` is recommended, so sideways phone photos are straightened
- `upload_max_filesize` and `post_max_size` in `php.ini` of at least 6M, because uploads can be up to 5 MB
- Composer 2
- MySQL 8 or MariaDB 10.6+ (used from the database step onward)

## Install

```
composer install
cp .env.example .env
```

On Windows Command Prompt or PowerShell, use `copy .env.example .env`. Then edit `.env` for your machine, including your MySQL password in `DB_PASS`.

## Database

```
php database/setup.php
```

This creates the database if it is missing, applies `database/schema.sql`, seeds the data, and prints a report. Use `--fresh` to delete the database and rebuild it; this is refused when `APP_ENV=production`. To print the report again, run `php database/report.php`.

To upgrade an existing database, run the same command without `--fresh`: it keeps your data and applies `database/migrations/`.

The database starts empty of people: only roles, committees, positions, email templates and settings. Create the first accounts:

```
php jobs/create_user.php you@example.com First Last admin
php jobs/create_user.php head@iskolarngbayan.pup.edu.ph First Last msw_head 2021-00000-OU-0
```

The MSW Committee Head is also made a member holding that position. For another officer made this way, run `php jobs/add_member.php email "Position title" ["Committee name"]`.

Each gets an email to set a password (with `MAIL_DRIVER=log`, the email is a file in `storage/mail/`).

**Sample accounts for trying the system:** the tests have made-up people at every stage, with the password `Password123!`. To load them into a separate database, set `DB_NAME=agile_ams_test` in `.env`, then run `php database/setup.php --fresh` and `php tests/Fixtures/load.php`. Switch `DB_NAME` back afterwards. The loader refuses any database whose name does not end in `_test`.

See [docs/database.md](docs/database.md) for the table reference.

## Run

**PHP built-in server**

```
php -S localhost:8000 -t public
```

Open http://localhost:8000.

**XAMPP virtual host**

Point a virtual host at the `public` folder, which is the only folder that should be reachable from the web. `mod_rewrite` must be on and the folder must allow `.htaccess` overrides:

```apache
<VirtualHost *:80>
    ServerName agile.test
    DocumentRoot "C:/xampp/htdocs/agile/public"
    <Directory "C:/xampp/htdocs/agile/public">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

Add `127.0.0.1 agile.test` to your hosts file and set `APP_URL=http://agile.test` in `.env`.

## Tests

```
composer test
```

Static analysis (PHPStan, level 5, settings in `phpstan.neon`):

```
composer analyse
```

This drops and rebuilds its own databases, `agile_ams_test` and `agile_ams_test_http_test`, and uses a temporary folder for files, so your data and `storage/` are not touched. It sends no email. `docs/test-cases.md` lists every test case, with manual steps for the ones a person has to check.

End-to-end tests in a real browser (needs Node 22 or newer and Chrome; set `CHROME_PATH` if Chrome is somewhere unusual):

```
composer e2e
```

Headless Chrome clicks and types through the site against its own database, `agile_ams_e2e_test`: page structure for screen readers, the keyboard, a 360 px phone screen, logging in with the emailed code, registering for an event, and the CSRF, XSS, CSP and access-control checks. `node tests/e2e/run.mjs keyboard` runs only the tests whose name contains "keyboard". See [docs/end-to-end-tests.md](docs/end-to-end-tests.md).

## Email and background jobs

Modules queue email through `NotificationService`, and `jobs/send_email_queue.php` sends it. Schedule that job every 5 minutes with Cron or Windows Task Scheduler.

With `MAIL_DRIVER=log`, emails are written to `storage/mail/` as `.html` files instead of being sent. With `MAIL_DRIVER=smtp`, addresses ending in `.test` (the seeded accounts) still go to `storage/mail/`, so local sign-in codes stay readable.

Job activity is logged to `storage/logs/jobs.log`.

## Encryption key

Run `php jobs/generate_key.php` once and put the output in `ENCRYPTION_KEY` in `.env`. Keep a safe copy: encrypted welfare data cannot be read without this key.

## Going live

Follow [docs/deployment.md](docs/deployment.md): production `.env`, a database with no seeded data (`php database/remove_seed_data.php` cleans one that was used for testing), the first Administrator and MSW Committee Head accounts, scheduled jobs (on shared hosting, one cron line for `jobs/scheduler.php`) and backups.

## Style guide

With `APP_ENV=local`, open `/styleguide`, `/styleguide/dashboard` and `/styleguide/auth` to see every component and status badge. These routes do not exist in any other environment.
