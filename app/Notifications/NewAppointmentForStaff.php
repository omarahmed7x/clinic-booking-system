<?php

namespace App\Notifications;

use App\Models\Appointment;
use Illuminate\Notifications\Notification;

/** An internal notification for staff when a new appointment is made from the site. Database only (no external sending). */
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
