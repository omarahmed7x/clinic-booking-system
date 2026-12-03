<?php

namespace App\Policies;

use App\Models\Appointment;
use App\Models\User;

/**
 * صلاحيات الحجز في مكان واحد. الكنترولر بيفصل بين 404 (الحجز مش ظاهر للدور ده)
 * و403 (ظاهر بس مش مسموح له الإجراء) — السياسة بتحكم على الإجراء بس.
 */
class AppointmentPolicy
{
    /** تغيير حالة: تأكيد/رفض/إلغاء/تم الكشف/لم يحضر */
    public function transition(User $user, Appointment $appointment, string $action): bool
    {
        // الدكتور مايرفضش
        if ($user->isDoctor() && $action === 'reject') {
            return false;
        }

        // «تم الكشف» للمالك أو الدكتور صاحب الحالة بس
        if ($action === 'complete') {
            return $user->isOwner()
                || ($user->isDoctor() && $appointment->doctor?->user_id === $user->id);
        }

        return true;
    }

    /** إغلاق الحالة بعد نشر الروشتة: الدكتور صاحب الحالة بس */
    public function closeCase(User $user, Appointment $appointment): bool
    {
        return $user->isDoctor() && $appointment->doctor?->user_id === $user->id;
    }

    /** حذف نهائي: صاحب العيادة بس */
    public function delete(User $user, Appointment $appointment): bool
    {
        return $user->isOwner();
    }

    /** تصدير الحجوزات: ممنوع للدكتور */
    public function export(User $user): bool
    {
        return ! $user->isDoctor();
    }
}
