<?php

namespace App\Console\Commands;

use App\Models\Setting;
use App\Support\Audit;
use App\Support\DatabaseBackup;
use Illuminate\Console\Command;

class RunBackup extends Command
{
    protected $signature = 'clinic:backup {--uploads : تضمين الملفات المرفوعة في zip} {--verify : فحص سلامة النسخة بعد إنشائها} {--prune : مسح النسخ الأقدم من مدة الاحتفاظ}';

    protected $description = 'نسخة احتياطية لقاعدة البيانات (+ الملفات المرفوعة اختياريًا) مع تنضيف النسخ القديمة';

    public function handle(): int
    {
        $withUploads = $this->option('uploads') || Setting::get('backup_include_uploads', '0') === '1';
        $filename = DatabaseBackup::create($withUploads);
        Audit::log('backup.created', null, null, $filename.' (scheduled)');
        $this->info("اتعملت نسخة: {$filename}");

        if ($this->option('verify') || config('clinic.backup_remote_disk')) {
            try {
                $v = DatabaseBackup::verify($filename);
                $this->info("فحص النسخة سليم: {$v['tables']} جدول، {$v['rows']} صف.");
            } catch (\Throwable $e) {
                Audit::log('backup.verify_failed', null, null, $filename);
                $this->error('النسخة فيها مشكلة: '.$e->getMessage());

                return self::FAILURE;
            }
        }
        if (config('clinic.backup_remote_disk')) {
            try {
                $disk = DatabaseBackup::copyRemote($filename);
                Audit::log('backup.remote_copied', null, null, $filename.' → '.$disk);
                $this->info("اتنسخت للقرص الخارجي [{$disk}].");
            } catch (\Throwable $e) {
                Audit::log('backup.remote_failed', null, null, $filename);
                $this->error('فشل النسخ الخارجي (النسخة المحلية سليمة): '.class_basename($e));
            }
        }

        if ($this->option('prune')) {
            $days = max(1, (int) Setting::get('backup_retention_days', '14'));
            $deleted = DatabaseBackup::prune($days);
            if ($deleted > 0) {
                Audit::log('backup.pruned', null, null, $deleted.' نسخة قديمة');
                $this->info("اتمسحت {$deleted} نسخة قديمة (الاحتفاظ {$days} يوم مع آخر 3 نسخ على الأقل).");
            }
        }

        return self::SUCCESS;
    }
}
