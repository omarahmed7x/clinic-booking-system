<?php

namespace App\Notifications;

use App\Models\Appointment;
use Illuminate\Notifications\Notification;

/**
 * إشعار الدكتور لما حالة تتسجل له شخصيًا.
 * من غير اسم المريض ومن غير كود الحجز (خصوصية): اليوم والتاريخ والوقت واسم الدكتور بس.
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
