# Clinic Booking & Appointment System

**English** | [العربية](README-AR.md)

![Laravel 13](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![PHP 8.3+](https://img.shields.io/badge/PHP-8.3%2B-777BB4?logo=php&logoColor=white)
![MySQL 8 / MariaDB 10.6](https://img.shields.io/badge/MySQL%208%20%7C%20MariaDB%2010.6-4479A1?logo=mysql&logoColor=white)
![Interface: Arabic RTL](https://img.shields.io/badge/interface-Arabic%20RTL-0e7490)
![Licence: proprietary](https://img.shields.io/badge/licence-proprietary-lightgrey)

An Arabic-first (RTL) appointment booking and clinic management system for a single clinic with several doctors and receptionists. Patients book online without an account, the clinic runs the day from one staff panel, and doctors write prescriptions without ever seeing patient contact details. Built with Laravel, Blade and Tailwind CSS, and sized to run on ordinary shared PHP hosting.

Payments are cash at the visit. There is no payment gateway, no online collection, and no tracking of paid or outstanding amounts.

![Home page](docs/screenshots/home.png)

## Features

### Public website

- Four-step booking: service, specialty, doctor, time slot. The page starts empty and shows doctors only after a specialty is chosen.
- Optional one-time code step to verify the patient's phone number before the booking is created.
- A booking code the patient uses to follow the appointment status, and a re-examination flow for patients who visited before.
- Public doctor pages with specialties, services and prices, a privacy policy page, `sitemap.xml` and `robots.txt`.

### Patient account

- Registration, sign-in and password reset by email.
- Upcoming and past appointments, cancellation and rescheduling within the clinic's own time rules.
- Published prescriptions, in-site notifications and profile management.

### Staff panel (`/admin`)

| Area | What it does |
|---|---|
| Bookings | Status counters, instant search, filters, CSV export, and the actions confirm, reject, cancel, complete, no-show, reschedule |
| Calendar | Month view, appointments coloured per doctor |
| Reception booking | Book on a patient's behalf with the same slot rules as the public site |
| Prescription desk | Hand a published prescription to the patient, or request one from the doctor, without seeing its content |
| Appointment slip | Printable booking slip for the patient |
| Registry | Deleted and closed cases, with restore |
| Reports | Revenue, clinic share and per-doctor revenue, with CSV export |
| Settings | Clinic details and logo, the reminder message template, booking rules, reception permissions, prescription mode |

### Doctor panel

Doctors see their own appointments and their own schedule only. They mark a visit as examined and write prescriptions. Patient phone numbers and email addresses are not shown to them.

### Prescription workflow

A doctor writes a prescription as a draft and publishes it. The patient reads the published version with the booking code. Prescriptions can carry an uploaded paper image, and the whole module has three modes the owner controls: on, frozen and off. Links to a prescription image are signed and expire in ten minutes.

### Owner account

The owner has everything above plus staff management, two-factor reset for staff, the prescription mode switch, the activity log, and backups. Permissions are enforced server-side: a role that may not see a record gets a 404, a role that may see it but not act gets a 403.

### Security and privacy

- Content Security Policy with a per-request nonce, so every inline script and style has to carry it. No third-party CDN, no analytics. Fonts and images are served from the repository.
- Two-factor authentication (TOTP with recovery codes) for staff, and login throttling.
- Rate limits on every form and lookup, signed URLs for booking confirmations and private files, and private uploads served through a controller that checks permission.
- Security-relevant actions are written to an activity log table with the actor, the action and the IP address, and no passwords, phone numbers or medical notes.
- The service worker caches static assets only. Patient and staff pages are never cached.

## Tech stack

| Layer | Choice |
|---|---|
| Framework | Laravel 13, PHP 8.3 or 8.4 |
| Database | MySQL 8 or MariaDB 10.6+, SQLite for local work |
| Views | Blade with Tailwind CSS 4, RTL, light and dark themes |
| Assets | Vite, built once at deploy time. No Node on the server |
| Queue | `sync` by default, so no worker is required. The scheduler drives the queue when it is set to `database` |
| Outbound messages | SMTP email (optional), Telegram staff alerts (optional), ready-made `wa.me` WhatsApp links (no automated sending) |
| External dependencies | None at runtime. No CDN, no hosted fonts, no analytics |

## Requirements

- PHP 8.3 or 8.4 with `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `curl`, `zip`, `gd` (with jpeg and freetype), `bcmath`, `tokenizer`, `xml`
- MySQL 8 or MariaDB 10.6+, or SQLite for a local run
- Composer 2
- Node 20.19 or newer, only to build the assets (Vite 8 requires it)

## Installation

```bash
composer install
cp .env.example .env
php artisan key:generate
# set the database credentials in .env
php artisan migrate --force
php artisan clinic:owner owner --name="Clinic Owner"
npm ci && npm run build
php artisan serve
```

- `php artisan clinic:owner <username>` creates or updates the owner account and asks for a password of at least 12 characters with letters and numbers. There is no public sign-up for the owner, and this is the account that opens `/admin`.
- `npm ci && npm run build` is required after the first download, because `public/build` is not committed.
- `composer run setup` runs the same steps except the owner account.

The full server guide is in [INSTALL.md](INSTALL.md): cPanel, a VPS and Laragon, with the cron entry, permissions and a post-install checklist. An Arabic version is in [INSTALL-AR.md](INSTALL-AR.md).

The steps above were run against a clean clone on PHP 8.3, Node 22 and SQLite with no code changes.

### Demo mode

Demo mode fills the database with sample doctors, specialties, services and appointments, shows a banner on every page, and resets the data every day.

```bash
# in .env
APP_ENV=local
APP_DEBUG=true
DEMO_MODE=true
DB_CONNECTION=sqlite
# remove the other DB_ lines

touch database/database.sqlite
php artisan migrate --seed --force
```

Sign in at `/admin` as `owner`, `secretary` or `doctor` with the password shown in the banner (`password123`). Without demo mode the seeder generates a random password and prints it once. Never enable demo mode on a clinic with real data.

### Scheduler

One cron entry drives reminders, backups, retention and the queue:

```
* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
```

| Task | When |
|---|---|
| `clinic:send-reminders` | every 15 minutes |
| `clinic:backup --prune` | daily at 03:00 |
| `clinic:retention` | daily at 03:30, disabled until the owner turns retention on |
| `clinic:rx-expire` | daily at 04:00 |
| `queue:work --stop-when-empty` | every minute |
| `clinic:demo-reset` | daily at 02:00, demo mode only |

Other commands: `clinic:prescriptions status|on|frozen|off`, `clinic:backup --uploads --verify`, `clinic:retention --dry-run`.

## Configuration

All of it lives in `.env`. Nothing below needs a code change.

| Key | Meaning |
|---|---|
| `APP_URL` | Must be the real domain, with `https` when the site has a certificate. Signed links and the sitemap are built from it |
| `APP_ENV`, `APP_DEBUG` | `production` and `false` on a live server |
| `APP_TIMEZONE` | `Africa/Cairo` by default, used for slots, reminders and reports |
| `DEMO_MODE` | Sample data, banner and a daily reset. Never on a real clinic |
| `CLINIC_NAME`, `CLINIC_TAGLINE`, `CLINIC_PHONE`, `CLINIC_WHATSAPP`, `CLINIC_ADDRESS`, `CLINIC_HOURS_TEXT` | Clinic details shown on the site |
| `CLINIC_BUILD` | Build stamp shown in the footer |
| `MAIL_MAILER` | `log` sends nothing. Set SMTP for confirmations and reminders by email |
| `TELEGRAM_BOT_TOKEN`, `TELEGRAM_CHAT_ID` | Optional staff alerts, without patient data |
| `PRESCRIPTIONS_ENABLED` | Master switch for the prescription module |
| `BACKUP_REMOTE_DISK` | Optional S3-compatible disk for a second copy of the backups |
| `QUEUE_CONNECTION` | `sync` needs no worker |
| `SESSION_SECURE_COOKIE` | `true` when the site runs on https |

## Project structure

```
app/Console/Commands/   clinic:* artisan commands
app/Http/Controllers/   public, account and admin controllers
app/Models/             appointments, doctors, services, prescriptions, settings
app/Policies/           appointment and prescription authorization
app/Services/           slot generation, reminders, messaging channels
app/Support/            booking rules, prescriptions, backups, OTP, TOTP, audit log
config/clinic.php       clinic details, demo flag, build stamp
database/migrations/    schema
resources/views/        Blade templates, RTL
routes/web.php          every HTTP route
public/                 front controller, local fonts, manifest, service worker
docs/                   deployment, reception and prescription notes
```

## Screenshots

Every screenshot comes from demo mode with sample data.

| Booking | Doctor page |
|---|---|
| ![Booking](docs/screenshots/book.png) | ![Doctor](docs/screenshots/doctor.png) |

| Bookings | Calendar |
|---|---|
| ![Bookings](docs/screenshots/admin-dashboard.png) | ![Calendar](docs/screenshots/calendar.png) |

| Reception booking | Reports |
|---|---|
| ![Reception booking](docs/screenshots/reception-booking.png) | ![Reports](docs/screenshots/reports.png) |

| Services and prices | Settings |
|---|---|
| ![Services](docs/screenshots/services.png) | ![Settings](docs/screenshots/settings.png) |

## Documentation

- `VERSIONS.md`: the full version history, one entry per package, in English.
- `CHANGELOG.md`: the latest changes in detail, in English.
- `INSTALL.md`: step-by-step installation on cPanel, a VPS and Laragon, in English.
- `INSTALL-AR.md`: the same installation guide in Arabic.
- `docs/deploy-checklist.md`: pre-launch checklist (Arabic).
- `docs/rx-reception-guide.md`: reception guide for the prescription desk (Arabic).
- `docs/DEPRECATED.md`: schema kept on purpose and how to remove it later (Arabic).
- `docs/templates/`: consent, privacy policy and secretary guide drafts (Arabic).
- `docs/clinic-showcase-AR.pdf`: 11-page project showcase (Arabic).

## Scope and limits

- No payment gateway, no invoicing and no online collection. The amount due is shown on the appointment and on the printed slip only.
- No insurance, claims, lab or radiology results.
- No native mobile app. The site is responsive and can be added to a phone home screen.
- No SMS gateway and no automated WhatsApp sending. WhatsApp is a prepared link the staff sends by hand.
- One clinic. No branches and no multi-tenant mode.
- No inventory, pharmacy, accounting or payroll.
- The interface is Arabic only.
- Tested on SQLite and MySQL 8.
- The consent and privacy texts are drafts and need a lawyer's review before real patients use the system.

## Licence

Proprietary. One clinic, one server. Resale, redistribution, sublicensing and offering the system as a service are not allowed without written permission. The full text is in [LICENSE](LICENSE).
