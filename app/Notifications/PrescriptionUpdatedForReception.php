<?php

namespace App\Notifications;

use App\Models\Appointment;
use Illuminate\Notifications\Notification;

/**
 * An internal notification for reception when the doctor edits a published prescription, so they can tell the patient.
 * With no medical content and no patient number: the name, the booking code, that the prescription was updated, and the time.
 */
class PrescriptionUpdatedForReception extends Notification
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
            'kind' => 'prescription_updated',
            'title' => 'الروشتة اتحدّثت: '.$a->patient_name,
            'body' => "كود الحجز {$a->code}، الروشتة اتحدّثت الساعة ".now()->format('H:i').' يوم '.now()->format('Y/m/d').'. بلّغ المريض إن فيه نسخة جديدة.',
        ];
    }
}
