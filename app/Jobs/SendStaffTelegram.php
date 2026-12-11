<?php

namespace App\Jobs;

use App\Services\Messaging\TelegramMessageProvider;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;

/** A Telegram alert for staff in the queue (a failure does not affect the booking). */
class SendStaffTelegram implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 3;

    public function __construct(public string $message) {}

    public function backoff(): array
    {
        return [30, 120];
    }

    public function handle(): void
    {
        if (! (new TelegramMessageProvider)->send((string) config('services.telegram.chat_id'), $this->message)) {
            $this->fail(new \RuntimeException('telegram send failed'));
        }
    }
}
