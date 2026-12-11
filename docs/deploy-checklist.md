# Deploy checklist (live hosting)

A quick reference to run through before the system opens to real patients. Commands run on the server, inside the project folder.

## 1. The basics
- [ ] PHP 8.3+ with pdo_mysql, mbstring, gd, zip, bcmath. A MariaDB 10.6+ or MySQL 8 database.
- [ ] `composer install --no-dev --optimize-autoloader`
- [ ] `cp .env.example .env` then `php artisan key:generate`
- [ ] In `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://your-domain`, the database details, `DEMO_MODE=false`
- [ ] `php artisan migrate --force` then `php artisan clinic:owner your_username --name="Your name"` (the real owner account, not the demo seeders)
- [ ] `php artisan config:cache && php artisan route:cache && php artisan view:cache`
- [ ] The document root is the `public/` folder, not the project root

## 2. Permissions
- [ ] `storage/` and `bootstrap/cache/` writable by the web user only.
- [ ] `.env` at mode 600 and outside the document root.
- [ ] No `storage:link` for prescriptions: private images are served by a controller that checks permissions.

## 3. Cron (reminders, backups and the queue depend on it)
```
* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
```
- [ ] The "system status" page (owner only) shows the scheduler heartbeat: it has to be recent.

## 4. HTTPS
- [ ] A certificate (Let's Encrypt is free) and a redirect from http to https. HSTS turns on by itself on a secure connection.
- [ ] Make sure `APP_URL` uses https (signed links and the sitemap are built from it).

## 5. Messages and notifications (all free)
- [ ] Free SMTP (a Gmail account with an app password, for example) in `.env`. Telegram is optional: bot token plus chat id (alerts carry no patient data).
- [ ] WhatsApp: manual wa.me links only. There is no automated sending.

## 6. Backups
- [ ] Run `php artisan clinic:backup` once by hand, confirm the file exists, and test the restore on a throwaway copy.
- [ ] Copy the backup files somewhere off the server, or set `BACKUP_REMOTE_DISK`.

## 7. Before the first patient
- [ ] Change the account passwords and turn on two-factor authentication for the owner.
- [ ] Have a lawyer review the privacy policy and the consent form (the templates in docs/templates are drafts only).
- [ ] Prescriptions: start with `frozen` or `off` until reception is trained (docs/rx-reception-guide.md).
