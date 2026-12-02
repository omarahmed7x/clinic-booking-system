<?php

namespace App\Services\Messaging;

use App\Contracts\MessageProvider;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * تنبيهات للموظفين على Telegram (Bot API مجاني). $to = chat id بتاع الشات/الجروب.
 * مهم: ده للموظفين بس، ومبنبعتش بيانات مريض (اسم أو موبايل) هنا، بس دكتور/ميعاد/كود.
 * الإعداد في .env: TELEGRAM_BOT_TOKEN و TELEGRAM_CHAT_ID (راجع README).
 */
class TelegramMessageProvider implements MessageProvider
{
    public function __construct(private ?string $token = null) {}

    public static function configured(): bool
    {
        return filled(config('services.telegram.token')) && filled(config('services.telegram.chat_id'));
    }

    public function send(string $to, string $message): bool
    {
        $token = $this->token ?? (string) config('services.telegram.token');
        if ($token === '' || $to === '') {
            return false;
        }
        try {
            $res = Http::timeout(8)->asForm()->post("https://api.telegram.org/bot{$token}/sendMessage", [
                'chat_id' => $to,
                'text' => $message,
                'disable_web_page_preview' => true,
            ]);

            return $res->successful();
        } catch (\Throwable $e) {
            // من غير التوكن أو الرابط في اللوج
            Log::warning('telegram send failed: '.class_basename($e));

            return false;
        }
    }

    public function driver(): string
    {
        return 'telegram';
    }
}
