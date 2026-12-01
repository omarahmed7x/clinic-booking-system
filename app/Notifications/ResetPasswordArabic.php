<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordArabic extends Notification
{
    public function __construct(public string $token) {}

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $url = url(route('password.reset', ['token' => $this->token, 'email' => $notifiable->getEmailForPasswordReset()], false));

        return (new MailMessage)
            ->subject('إعادة تعيين كلمة السر - '.config('clinic.name'))
            ->greeting('أهلًا '.$notifiable->name)
            ->line('وصلنا طلب لإعادة تعيين كلمة السر لحسابك.')
            ->action('تعيين كلمة سر جديدة', $url)
            ->line('الرابط صالح لمدة 60 دقيقة.')
            ->line('لو مطلبتش ده، تجاهل الرسالة وحسابك بأمان.')
            ->salutation('فريق '.config('clinic.name'));
    }
}
