<?php

namespace App\Notifications;

use App\Models\Appointment;
use Illuminate\Notifications\Notification;

/**
 * إشعار داخلي للدكتور لما الاستقبال يطلب منه روشتة.
 * من غير محتوى طبي ومن غير رقم المريض: الاسم + كود الحجز + سبب الطلب.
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
            'title' => 'الاستقبال طلب روشتة: '.$a->patient_name,
            'body' => "كود الحجز {$a->code}، السبب: {$this->reasonLabel}. افتح الحجز واكتب الروشتة.",
        ];
    }
}
