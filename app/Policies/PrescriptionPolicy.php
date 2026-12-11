<?php

namespace App\Policies;

use App\Models\Appointment;
use App\Models\Setting;
use App\Models\User;
use App\Support\Prescriptions;

/** Prescriptions: read and write, in one place instead of scattered conditions. */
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

        // The owner read-only and only with the setting on. A secretary and a manager are always refused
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
