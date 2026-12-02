<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\DatabaseBackup;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** صفحة حالة النظام لصاحب العيادة: كل حاجة بتتقرأ محليًا ومفيش بيانات مرضى ولا أسرار. */
class SystemStatusController extends Controller
{
    public function index()
    {
        return view('admin.system-status', ['checks' => self::checks()]);
    }

    /** @return array<int, array{label:string, value:string, level:string, hint?:string}> level: ok|warn|bad */
    public static function checks(): array
    {
        $checks = [];
        $add = function (string $label, string $value, string $level = 'ok', ?string $hint = null) use (&$checks) {
            $checks[] = compact('label', 'value', 'level', 'hint');
        };

        $add('PHP / Laravel', PHP_VERSION.' / '.app()->version());
        $add('قاعدة البيانات', DB::getDriverName());
        $add('البيئة', app()->environment(), app()->isProduction() ? 'ok' : 'warn', app()->isProduction() ? null : 'اتأكد إن APP_ENV=production وAPP_DEBUG=false على السيرفر الحقيقي.');

        $mail = (string) config('mail.default');
        $realMail = ! in_array($mail, ['log', 'array'], true);
        $add('الإيميل', $mail, $realMail ? 'ok' : 'warn', $realMail ? null : 'الإيميل مش بيتبعت فعليًا (log). ظبّط SMTP في .env.');
        $add('الـ queue', (string) config('queue.default'), 'ok');

        $beat = Cache::get('scheduler:heartbeat');
        if ($beat && now()->timestamp - (int) $beat < 180) {
            $add('الـ scheduler', 'شغال (آخر نبضة '.Carbon::createFromTimestamp((int) $beat)->diffForHumans().')');
        } else {
            $add('الـ scheduler', 'مش شغال', 'bad', 'التذكيرات والنسخ التلقائي محتاجين cron/Task Scheduler يشغّل php artisan schedule:run كل دقيقة. شوف README.');
        }

        $last = DatabaseBackup::list()[0] ?? null;
        if ($last) {
            $old = $last['modified']->lt(now()->subDays(2));
            $add('آخر نسخة احتياطية', $last['modified']->diffForHumans(), $old ? 'warn' : 'ok', $old ? 'آخر نسخة أقدم من يومين.' : null);
        } else {
            $add('آخر نسخة احتياطية', 'مفيش', 'warn', 'اعمل نسخة من صفحة النسخ الاحتياطي.');
        }
        $remote = config('clinic.backup_remote_disk');
        $add('نسخة خارجية', $remote ? 'متظبطة ('.$remote.')' : 'غير مفعّلة', $remote ? 'ok' : 'warn', $remote ? null : 'اختياري: BACKUP_REMOTE_DISK في .env (شوف README).');

        if (Schema::hasTable('jobs')) {
            $add('وظائف منتظرة', (string) DB::table('jobs')->count());
        }
        if (Schema::hasTable('failed_jobs')) {
            $failed = DB::table('failed_jobs')->count();
            $add('وظائف فاشلة', (string) $failed, $failed ? 'warn' : 'ok', $failed ? 'فيه رسائل فشل تتبعت. شوف storage/logs.' : null);
        }
        $writable = is_writable(storage_path('app')) && is_writable(storage_path('logs'));
        $add('التخزين', $writable ? 'قابل للكتابة' : 'مقفول', $writable ? 'ok' : 'bad');
        $add('Telegram للموظفين', config('services.telegram.token') && config('services.telegram.chat_id') ? 'متظبط' : 'غير مفعّل', 'ok');

        return $checks;
    }
}
