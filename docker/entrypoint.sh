#!/bin/sh
set -e
cd /var/www/html
[ -f .env ] || cp .env.example .env
grep -q '^APP_KEY=.\+' .env || php artisan key:generate --force
# Wait for the database
for i in $(seq 1 30); do php artisan migrate --force && break || sleep 2; done
# Demo data: only when DEMO_MODE=true is explicit (never on a real deployment)
if [ "$DEMO_MODE" = "true" ]; then
  php artisan tinker --execute='exit(\App\Models\User::count() ? 0 : 1);' || php artisan db:seed --force
else
  echo "Skipping demo data (DEMO_MODE != true)."
  echo "Create the owner account: php artisan clinic:owner <username>"
fi
php artisan storage:link >/dev/null 2>&1 || true
# cron for the scheduler (reminders, backups, queue) with no daemon
( while true; do php artisan schedule:run >/dev/null 2>&1; sleep 60; done ) &
exec "$@"
