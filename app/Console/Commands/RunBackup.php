<?php

namespace App\Console\Commands;

use App\Models\Setting;
use App\Support\Audit;
use App\Support\DatabaseBackup;
use Illuminate\Console\Command;

class RunBackup extends Command
{
    protected $signature = 'clinic:backup {--uploads : تضمين الملفات المرفوعة في zip} {--prune : مسح النسخ الأقدم من مدة الاحتفاظ}';

    protected $description = 'نسخة احتياطية لقاعدة البيانات (+ الملفات المرفوعة اختياريًا) مع تنضيف النسخ القديمة';

    public function handle(): int
    {
        $withUploads = $this->option('uploads') || Setting::get('backup_include_uploads', '0') === '1';
        $filename = DatabaseBackup::create($withUploads);
        Audit::log('backup.created', null, null, $filename.' (scheduled)');
        $this->info("اتعملت نسخة: {$filename}");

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
