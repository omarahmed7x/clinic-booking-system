<?php

namespace App\Services\Messaging;

use App\Contracts\MessageProvider;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Staff alerts on Telegram (free Bot API). $to = the chat id of the chat or group.
 * Important: this is for staff only, and no patient data (name or mobile) is sent here, only the doctor, time and code.
 * Setup in .env: TELEGRAM_BOT_TOKEN and TELEGRAM_CHAT_ID (see README).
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
            // Without the token or the link in the log
            Log::warning('telegram send failed: '.class_basename($e));

            return false;
        }
    }

    public function driver(): string
    {
        return 'telegram';
    }
}
