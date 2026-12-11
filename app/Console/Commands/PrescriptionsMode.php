<?php

namespace App\Console\Commands;

use App\Support\Prescriptions;
use Illuminate\Console\Command;

/** Emergency kill switch for prescriptions from the CLI (it works even when the web interface is down). */
class PrescriptionsMode extends Command
{
    protected $signature = 'clinic:prescriptions {action : status|on|frozen|off} {--reason= : سبب قصير بدون أي معلومة طبية}';

    protected $description = 'عرض أو تغيير وضع وحدة الروشتات (on / frozen / off)';

    public function handle(): int
    {
        $action = (string) $this->argument('action');
        if ($action !== 'status') {
            if (! in_array($action, Prescriptions::MODES, true)) {
                $this->error('الإجراء لازم يكون status أو on أو frozen أو off.');

                return self::FAILURE;
            }
            if ($action !== 'on' && ! filled($this->option('reason'))) {
                $this->error('اكتب السبب: --reason="وصف قصير".');

                return self::FAILURE;
            }
            Prescriptions::setMode($action, (string) $this->option('reason'), 'cli');
        }
        $this->line('الطبقة 1 (.env PRESCRIPTIONS_ENABLED): '.(Prescriptions::layer1() ? 'شغّالة' : 'مقفولة'));
        $this->line('وضع العيادة المحفوظ: '.Prescriptions::storedMode());
        $this->info('الوضع الفعلي: '.Prescriptions::mode().' ('.Prescriptions::label(Prescriptions::mode()).')');

        return self::SUCCESS;
    }
}
