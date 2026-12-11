<?php

namespace App\Contracts;

/**
 * Message provider interface (SMS / WhatsApp). Any real provider (Twilio, a local provider, the WhatsApp API)
 * implements this interface and is registered in AppServiceProvider plus MESSAGE_PROVIDER in .env.
 */
interface MessageProvider
{
    /** Sends a text message to a mobile number. Returns true when the provider accepted it for sending. */
    public function send(string $to, string $message): bool;

    /** Name of the current driver (log, for example), shown plainly in the interface */
    public function driver(): string;
}
