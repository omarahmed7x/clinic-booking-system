#!/bin/sh
set -e
cd /var/www/html
[ -f .env ] || cp .env.example .env
grep -q '^APP_KEY=.\+' .env || php artisan key:generate --force
# استنى قاعدة البيانات
for i in $(seq 1 30); do php artisan migrate --force && break || sleep 2; done
# بيانات تجريبية في أول تشغيل لو الجدول فاضي
php artisan tinker --execute='exit(\App\Models\User::count() ? 0 : 1);' || php artisan db:seed --force
php artisan storage:link >/dev/null 2>&1 || true
# cron للـ scheduler (تذكيرات، نسخ احتياطي، queue) من غير daemon
( while true; do php artisan schedule:run >/dev/null 2>&1; sleep 60; done ) &
exec "$@"
