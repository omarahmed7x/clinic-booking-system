<?php

namespace App\Policies;

use App\Models\Appointment;
use App\Models\Setting;
use App\Models\User;
use App\Support\Prescriptions;

/** الروشتة: قراءة وكتابة — في مكان واحد بدل شروط متفرقة. */
class PrescriptionPolicy
{
    public function view(User $user, Appointment $appointment): bool
    {
        if (! Prescriptions::canRead()) {
            return false;
        }

        if ($user->isDoctor()) {
            return $appointment->doctor?->user_id === $user->id
                && $appointment->status === Appointment::COMPLETED;
        }

        // المالك عرض فقط وبإعداد متفعل — السكرتير والمدير ممنوعين نهائيًا
        return $user->isOwner() && Setting::get('owner_can_view_prescriptions', '0') === '1';
    }

    public function write(User $user, Appointment $appointment): bool
    {
        return $user->isDoctor()
            && $appointment->doctor?->user_id === $user->id
            && $appointment->status === Appointment::COMPLETED
            && Prescriptions::canWrite($user);
    }
}
