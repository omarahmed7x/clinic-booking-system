<?php

namespace App\Notifications;

use App\Models\Appointment;
use Illuminate\Notifications\Notification;

/**
 * A notification for the doctor when a case is recorded for them personally.
 * Without the patient's name and without the booking code (privacy): only the day, date, time and the doctor's name.
 */
class NewCaseForDoctor extends Notification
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
            'kind' => 'new_case',
            'title' => 'حالة جديدة عندك',
            'body' => 'يوم '.$a->date_label.' الساعة '.$a->time_label.' — '.$a->doctor->displayName(),
        ];
    }
}
