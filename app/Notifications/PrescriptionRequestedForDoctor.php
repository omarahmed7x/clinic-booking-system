<?php

namespace App\Notifications;

use App\Models\Appointment;
use Illuminate\Notifications\Notification;

/**
 * An internal notification for the doctor when reception requests a prescription from them.
 * With no patient data and no booking code: only the day, the time and the doctor's name.
 */
class PrescriptionRequestedForDoctor extends Notification
{
    public function __construct(public Appointment $appointment, public string $reasonLabel) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toDatabase($notifiable): array
    {
        $a = $this->appointment;

        return [
            'appointment_id' => $a->id,
            'kind' => 'prescription_requested',
            'title' => 'حالة جديدة عندك',
            'body' => 'يوم '.$a->date_label.' الساعة '.$a->time_label.' — '.$a->doctor->displayName(),
        ];
    }
}
