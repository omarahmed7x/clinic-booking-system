<?php

namespace App\Contracts;

/**
 * واجهة مزوّد الرسائل (SMS / واتساب). أي مزوّد حقيقي (Twilio، مزوّد محلي، WhatsApp API)
 * بيعمل implement للواجهة دي ويتسجّل في AppServiceProvider + MESSAGE_PROVIDER في .env.
 */
interface MessageProvider
{
    /** إرسال رسالة نصية لرقم موبايل. بيرجع true لو المزوّد قبل الإرسال. */
    public function send(string $to, string $message): bool;

    /** اسم الدرايفر الحالي (log مثلًا) — بيظهر في الواجهة بصراحة */
    public function driver(): string;
}
