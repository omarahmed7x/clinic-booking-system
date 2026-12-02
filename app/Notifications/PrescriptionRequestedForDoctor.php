<?php

namespace App\Notifications;

use App\Models\Appointment;
use Illuminate\Notifications\Notification;

/**
 * إشعار داخلي للدكتور لما الاستقبال يطلب منه روشتة.
 * من غير أي بيانات مريض ومن غير كود الحجز: اليوم والوقت واسم الدكتور بس.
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
