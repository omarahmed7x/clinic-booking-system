<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** The booking confirmation code by email (when there is no SMS provider). The code is sent once and never stored in plain text. */
class OtpMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public string $code, public int $minutes = 10) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'كود تأكيد الحجز');
    }

    public function content(): Content
    {
        return new Content(view: 'emails.otp', with: ['code' => $this->code, 'minutes' => $this->minutes]);
    }
}
