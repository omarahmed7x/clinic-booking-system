<?php

namespace App\Services\Messaging;

use App\Contracts\MessageProvider;
use Illuminate\Support\Facades\Log;

/**
 * المزوّد الافتراضي: مفيش أي إرسال حقيقي — الرسالة بتتسجّل في ملف اللوج بس.
 * ده للتجربة والتطوير. قبل الاعتماد على OTP أو التذكيرات لازم مزوّد حقيقي.
 */
class LogMessageProvider implements MessageProvider
{
    public function send(string $to, string $message): bool
    {
        Log::info("[messages] to={$to} | {$message}");

        return true;
    }

    public function driver(): string
    {
        return 'log';
    }
}
