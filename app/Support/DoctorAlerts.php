<?php

namespace App\Support;

use App\Models\Appointment;
use App\Models\User;
use App\Notifications\NewCaseForDoctor;
use Illuminate\Support\Facades\Log;

/** تنبيه الدكتور بحالة جديدة اتسجلت له شخصيًا — من غير أي بيانات مريض. */
class DoctorAlerts
{
    public static function newCase(Appointment $appointment, ?int $skipUserId = null): void
    {
        try {
            $appointment->loadMissing('doctor');
            $doctorUserId = $appointment->doctor?->user_id;
            if (! $doctorUserId || $doctorUserId === $skipUserId) {
                return;
            }
            $user = User::find($doctorUserId);
            if (! $user || ! $user->is_active || ! $user->isDoctor()) {
                return;
            }
            $user->notify(new NewCaseForDoctor($appointment));
        } catch (\Throwable $e) {
            Log::warning('doctor new-case notification failed: '.$e->getMessage());
        }
    }
}
