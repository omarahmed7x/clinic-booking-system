<?php

namespace App\Notifications;

use App\Models\Appointment;
use Illuminate\Notifications\Notification;

/**
 * إشعار داخلي للاستقبال لما الدكتور يعدّل روشتة منشورة، عشان تبلّغ المريض.
 * من غير أي محتوى طبي ومن غير رقم المريض: الاسم + كود الحجز + إن الروشتة اتحدّثت + الوقت.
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
