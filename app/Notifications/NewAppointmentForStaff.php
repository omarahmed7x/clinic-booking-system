<?php

namespace App\Notifications;

use App\Models\Appointment;
use Illuminate\Notifications\Notification;

/** إشعار داخلي للموظفين لما حجز جديد يتعمل من الموقع. قاعدة بيانات بس (مفيش إرسال خارجي). */
class NewAppointmentForStaff extends Notification
{
    public function __construct(public Appointment $appointment) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toDatabase($notifiable): array
    {
        $a = $this->appointment;

        return [
            'appointment_id' => $a->id,
            'title' => 'حجز جديد: '.$a->patient_name,
            'body' => "مع {$a->doctor->name} يوم {$a->date_label} الساعة {$a->time_label} (كود {$a->code})",
        ];
    }
}
