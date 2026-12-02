<?php

namespace App\Console\Commands;

use App\Models\PrescriptionRequest;
use App\Support\Audit;
use Illuminate\Console\Command;

class ExpirePrescriptionRequests extends Command
{
    protected $signature = 'clinic:rx-expire';

    protected $description = 'قفل طلبات الروشتة اللي ما اتردّش عليها بعد 7 أيام';

    public function handle(): int
    {
        $n = 0;
        PrescriptionRequest::with('appointment')->where('status', 'pending')
            ->where('created_at', '<', now()->subDays(PrescriptionRequest::EXPIRE_DAYS))
            ->each(function (PrescriptionRequest $r) use (&$n) {
                $r->update(['status' => 'expired', 'resolved_at' => now()]);
                Audit::log('prescription.request_expired', $r->appointment, null, $r->appointment->code);
                $n++;
            });
        $this->info("expired: {$n}");

        return self::SUCCESS;
    }
}
