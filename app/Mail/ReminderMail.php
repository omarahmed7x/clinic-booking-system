<?php

namespace App\Mail;

use App\Models\Appointment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** An appointment reminder by email. */
class ReminderMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Appointment $appointment) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'تذكير بميعادك رقم '.$this->appointment->code);
    }

    public function content(): Content
    {
        $a = $this->appointment->loadMissing('doctor');

        return new Content(view: 'emails.reminder', with: [
            'doctor' => $a->doctor->name, 'date' => $a->date_label, 'time' => $a->time_label, 'code' => $a->code,
        ]);
    }
}
