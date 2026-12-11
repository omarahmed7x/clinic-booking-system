# Installation

This guide takes a fresh copy of the project to a running clinic, on shared hosting with cPanel, on a VPS, or on a local machine for testing. For what the system does, see [README.md](README.md). An Arabic version of this guide is kept in [INSTALL-AR.md](INSTALL-AR.md).

## What the repository does not contain

- `vendor/`: created by `composer install`.
- `node_modules/`: never needed on the server.
- `public/build/`: the compiled CSS and JS. Build it with `npm ci && npm run build` on Node 20.19 or newer, or build it on your machine and upload the folder. Without it the site loads with no styling.
- `.env`: copy it from `.env.example` and fill it in.

## Requirements

| Item | What is needed |
|---|---|
| PHP | 8.3 or 8.4 |
| PHP extensions | `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `curl`, `zip`, `gd` (with jpeg and freetype), `bcmath`, `tokenizer`, `xml` |
| Database | MySQL 8 or MariaDB 10.6+. SQLite for local work only |
| Composer | Version 2, on the server or run locally with `vendor/` uploaded afterwards |
| Write access | `storage/` and `bootstrap/cache/` |
| Domain | A domain or subdomain whose document root is the `public` folder |
| Node | 20.19 or newer, only to build the assets |

`composer.json` does not declare the PHP extensions, so a missing `gd` or `zip` does not fail at install time. It shows up later as uploads or backups that do not work. Check with `php -m` before you start.

## 1. Local machine (Laragon on Windows, or any PHP install)

1. Unpack the project into a new folder, for example `C:\laragon\www\clinic-booking`.
2. Create an empty database named `clinic`.
3. Copy `.env.example` to `.env` and set `APP_ENV=local`, `APP_DEBUG=true`, `APP_URL=http://localhost:8000`, `DB_DATABASE=clinic`, `DB_USERNAME=root` and an empty `DB_PASSWORD` for a default Laragon MySQL.

Then, from the project folder, one command at a time:

```bash
composer install
php artisan key:generate
php artisan migrate --force
php artisan clinic:owner owner
npm ci && npm run build
php artisan serve
```

Open `http://localhost:8000` for the site and `http://localhost:8000/admin` for the panel.

`php artisan clinic:owner <username>` asks for a password of at least 12 characters with letters and numbers. There is no public sign-up for the owner, and this is the only account that opens `/admin`. Staff accounts are created inside the panel afterwards.

`php artisan storage:link` is not required. Avatars, the clinic logo and prescription images are streamed by controllers from `storage/app/private`, so the app works on Windows without symlinks.

## 2. Shared hosting (cPanel)

### 2.1 Upload the files

- Create a folder outside `public_html`, for example `/home/USER/clinic`.
- Upload the project into it. A zip uploaded through File Manager and extracted there is fine.
- Do not open the site in a browser before step 2.2.

### 2.2 Point the domain at `public/`

- In cPanel, open Domains and set the document root of the domain to `/home/USER/clinic/public`.
- This is the most important security step. With the document root left at the project folder, anyone can download `.env` from the browser.

If the host does not allow changing the document root, the alternative is to put the contents of `public/` inside `public_html` and the rest of the project beside it, then edit `public_html/index.php` and `public_html/.htaccess` to point at that folder. It works, but it needs manual edits on every update, so a host that allows changing the document root is the better choice.

### 2.3 Database and `.env`

- In MySQL Databases, create a database and a user, and give the user all privileges on that database.
- Copy `.env.example` to `.env` and set:

```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.com
DB_DATABASE=
DB_USERNAME=
DB_PASSWORD=
SESSION_SECURE_COOKIE=true
```

- `MAIL_MAILER=log` sends no email; messages are written to the log. To send real mail, set `smtp` and fill in `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD` and `MAIL_FROM_ADDRESS`.
- Keep `DEMO_MODE=false` on a real clinic.
- Leave `APP_TIMEZONE=Africa/Cairo` unless the clinic is in another timezone. Slots, reminders and reports are built from it.

### 2.4 Composer and the assets

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
```

If the host has no Terminal, run the same commands on your machine and upload the `vendor` and `public/build` folders. Uploading `public/build` is enough; `node_modules` is never uploaded.

### 2.5 Application key and schema

```bash
php artisan key:generate
php artisan migrate --force
```

`--force` is required because `APP_ENV=production`. Running the migrations again is safe: what already ran is skipped.

### 2.6 Owner account

```bash
php artisan clinic:owner owner
```

The command asks for the password. Reception, doctors and managers are added from the panel under Staff.

### 2.7 Permissions

`storage` and `bootstrap/cache` need to be writable by the web server user: `775`, or `755` when the host refuses `775`.

### 2.8 Cron

One entry, every minute:

```
cd /home/USER/clinic && php artisan schedule:run >> /dev/null 2>&1
```

Without it these stop: appointment reminders, queued notifications and email, the daily backup, retention cleanup, and the expiry of prescription links. Check the entries with `php artisan schedule:list`.

### 2.9 Optional caches

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

After this, every change to `.env` needs `php artisan config:clear` and the caches built again.

## 3. VPS (Ubuntu with nginx)

```bash
sudo apt update
sudo apt install -y nginx mysql-server php8.3-fpm php8.3-mysql php8.3-mbstring php8.3-xml php8.3-curl php8.3-zip php8.3-gd php8.3-bcmath unzip
```

- Put the project in `/var/www/clinic`.
- `composer install --no-dev --optimize-autoloader`
- `cp .env.example .env`, then set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` and the database details.
- `php artisan key:generate`, then `php artisan migrate --force`, then `php artisan clinic:owner owner`.
- `npm ci && npm run build`
- `sudo chown -R www-data:www-data storage bootstrap/cache`

`/etc/nginx/sites-available/clinic`:

```nginx
server {
    listen 80;
    server_name your-domain.com;
    root /var/www/clinic/public;

    index index.php;
    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    }

    location ~ /\.(?!well-known).* { deny all; }
}
```

- `sudo ln -s /etc/nginx/sites-available/clinic /etc/nginx/sites-enabled/`, then `sudo nginx -t`, then `sudo systemctl reload nginx`
- Cron for the web user: `sudo crontab -e -u www-data` and add

```
* * * * * cd /var/www/clinic && php artisan schedule:run >> /dev/null 2>&1
```

- Certificate: `sudo apt install certbot python3-certbot-nginx && sudo certbot --nginx -d your-domain.com`

## 4. Optional settings that are not in `.env.example`

`config/clinic.php` also reads these keys. Add the line to `.env` when you need it.

| Key | Effect |
|---|---|
| `CLINIC_BUILD` | Build stamp shown in the footer. Leave it empty to use the default |
| `PRESCRIPTIONS_ENABLED` | Master switch for the prescription module. `false` turns it off completely, and the owner cannot switch it back on from the panel |
| `BACKUP_REMOTE_DISK` | Name of a configured S3-compatible disk for a second copy of the backups |

A real SMS or WhatsApp provider is not included. The message channel is an interface in `app/Contracts/MessageProvider.php` with a log driver bound in `AppServiceProvider`. Implement the interface and bind it to send codes and reminders by SMS.

## 5. After the install

- [ ] `APP_ENV=production` and `APP_DEBUG=false`. With debug on, any error shows internal details to visitors.
- [ ] `DEMO_MODE=false`. With it on, sample data is loaded, the yellow trial banner appears, and the database is rebuilt every day at 02:00.
- [ ] `APP_URL` is the real domain, with `https` when the site has a certificate. Signed links and the sitemap are built from it.
- [ ] Cron runs. `php artisan schedule:list` lists the entries, and reminders appear in `storage/logs/laravel.log` within 15 minutes.
- [ ] Signed in as the owner and the password changed.
- [ ] Clinic details set in the panel: name, phone, WhatsApp, address, working hours, clinic share.
- [ ] Doctors, specialties and services with their prices added.
- [ ] A working schedule for each doctor, hours and breaks. Without it no slots are offered for booking.
- [ ] Two-factor enabled for the owner account.
- [ ] First backup taken: `php artisan clinic:backup`. The file lands in `storage/app/private/backups`.

## 6. Troubleshooting

| Symptom | Likely cause and fix |
|---|---|
| 500 error right after upload | Permissions on `storage` or `bootstrap/cache`, a missing `.env`, or an empty `APP_KEY`. Run `php artisan key:generate` |
| Page opens with no styling | The document root is not `public`, or `public/build` was never built or uploaded |
| Class not found, missing libraries | `composer install` did not run on the server, or `vendor` was not uploaded |
| Times are off by hours | `APP_TIMEZONE` should be `Africa/Cairo` |
| No email arrives | `MAIL_MAILER=log` writes to the log and sends nothing. Configure SMTP |
| Reminders are not sent | Cron is not running, or no channel is configured (SMTP or Telegram) |
| `migrate` refuses to run | With `APP_ENV=production` it needs `--force` |
| Uploaded images do not show | Permissions on `storage/app/private`, or the `gd` extension is missing |
| Login shows an error after a password reset | The mail driver is `log`, so the reset link is in `storage/logs/laravel.log` |

## 7. Updating to a newer build

1. Take a backup: `php artisan clinic:backup`, and copy `.env` somewhere safe.
2. Replace the project files, except `.env`, `vendor` and `storage`.
3. `composer install --no-dev --optimize-autoloader`
4. `npm ci && npm run build`
5. `php artisan migrate --force`
6. `php artisan config:clear` and `php artisan view:clear`, then rebuild the caches if you use them.
