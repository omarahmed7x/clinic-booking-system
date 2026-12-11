<?php

namespace App\Notifications;

use App\Models\Appointment;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** A notification to the patient when the status of their appointment changes (confirmed or cancelled by the clinic). */
class AppointmentStatusChanged extends Notification
{
    public function __construct(public Appointment $appointment, public string $status) {}

    public function via($notifiable): array
    {
        // The in-site notification always. Email only when the server is set up to send for real
        // (with MAIL_MAILER=log or array no email is actually sent, so none is attempted).
        $realMail = ! in_array(config('mail.default'), ['log', 'array', null, ''], true) && filled($notifiable->email);

        return $realMail ? ['database', 'mail'] : ['database'];
    }

    private function title(): string
    {
        return match ($this->status) {
            Appointment::CONFIRMED => 'تم تأكيد حجزك',
            Appointment::REJECTED => 'تعذّر قبول حجزك',
            'rescheduled' => 'اتغيّر ميعاد حجزك',
            default => 'تم إلغاء حجزك',
        };
    }

    private function body(): string
    {
        $a = $this->appointment;
        $base = "حجزك رقم {$a->code} مع {$a->doctor->name} يوم {$a->date_label} الساعة {$a->time_label}";

        if ($this->status === 'rescheduled') {
            return "حجزك رقم {$a->code} مع {$a->doctor->name} بقى يوم {$a->date_label} الساعة {$a->time_label}.";
        }

        return $this->status === Appointment::CONFIRMED
            ? "{$base} اتأكد. ننتظرك في العيادة."
            : ($this->status === Appointment::REJECTED
                ? "{$base} مقدرناش نقبله. تقدر تحجز ميعاد تاني من الموقع."
                : "{$base} اتلغى من العيادة. تقدر تحجز ميعاد تاني من الموقع.");
    }

    public function toDatabase($notifiable): array
    {
        return [
            'appointment_id' => $this->appointment->id,
            'status' => $this->status,
            'title' => $this->title(),
            'body' => $this->body(),
        ];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->title().' - '.config('clinic.name'))
            ->greeting('أهلًا '.$notifiable->name)
            ->line($this->body())
            ->line('العنوان: '.config('clinic.address'))
            ->action('حجوزاتي', route('account.index'))
            ->salutation('فريق '.config('clinic.name'));
    }
}
