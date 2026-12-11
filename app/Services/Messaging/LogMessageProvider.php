<?php

namespace App\Services\Messaging;

use App\Contracts\MessageProvider;
use Illuminate\Support\Facades\Log;

/**
 * The default provider: nothing is really sent, the message is only written to the log file.
 * This is for testing and development. A real provider is needed before relying on OTP or reminders.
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
