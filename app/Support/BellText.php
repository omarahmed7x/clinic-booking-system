<?php

namespace App\Support;

use App\Models\Appointment;
use App\Models\User;

/**
 * The notification text shown in the bell and on the notifications page.
 * For a doctor: always safe text (no patient name and no booking code), even when the notification is old and stored older data.
 */
class BellText
{
    /** @return array{title:string,body:string} */
    public static function for(object $notification, ?User $me): array
    {
        $data = (array) ($notification->data ?? []);

        if ($me && $me->isDoctor()) {
            return self::forDoctor($data);
        }

        return [
            'title' => (string) ($data['title'] ?? 'إشعار'),
            'body' => (string) ($data['body'] ?? ''),
        ];
    }

    /** @return array{title:string,body:string} */
    private static function forDoctor(array $data): array
    {
        $a = isset($data['appointment_id']) ? Appointment::find($data['appointment_id']) : null;

        if ($a) {
            return [
                'title' => 'حالة جديدة عندك',
                'body' => 'يوم '.$a->date_label.' الساعة '.$a->time_label,
            ];
        }

        return ['title' => 'تحديث على حالة', 'body' => 'افتح قايمة الحجوزات للتفاصيل.'];
    }
}
