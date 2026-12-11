<?php

namespace App\Policies;

use App\Models\Appointment;
use App\Models\User;

/**
 * Appointment permissions in one place. The controller separates 404 (the appointment is not visible to this role)
 * from 403 (visible but the action is not allowed); the policy decides on the action only.
 */
class AppointmentPolicy
{
    /** A status change: confirm / reject / cancel / examination recorded / no-show */
    public function transition(User $user, Appointment $appointment, string $action): bool
    {
        // A doctor does not reject
        if ($user->isDoctor() && $action === 'reject') {
            return false;
        }

        // Examination recorded for the owner or the doctor who owns the case only
        if ($action === 'complete') {
            return $user->isOwner()
                || ($user->isDoctor() && $appointment->doctor?->user_id === $user->id);
        }

        return true;
    }

    /** Closing the case after the prescription is published: the doctor who owns the case only */
    public function closeCase(User $user, Appointment $appointment): bool
    {
        return $user->isDoctor() && $appointment->doctor?->user_id === $user->id;
    }

    /** Permanent deletion: the clinic owner only */
    public function delete(User $user, Appointment $appointment): bool
    {
        return $user->isOwner();
    }

    /** Exporting appointments: refused to a doctor */
    public function export(User $user): bool
    {
        return ! $user->isDoctor();
    }
}
