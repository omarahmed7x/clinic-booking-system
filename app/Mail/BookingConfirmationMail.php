<?php

namespace App\Mail;

use App\Models\Appointment;
use App\Support\Ics;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Attachment;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** The booking confirmation to the patient by email plus a calendar file, without the patient's name or mobile. */
class BookingConfirmationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Appointment $appointment) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'تأكيد حجزك رقم '.$this->appointment->code);
    }

    public function content(): Content
    {
        $a = $this->appointment->loadMissing('doctor');

        return new Content(view: 'emails.booking-confirmation', with: [
            'doctor' => $a->doctor->name, 'date' => $a->date_label, 'time' => $a->time_label, 'code' => $a->code,
        ]);
    }

    public function attachments(): array
    {
        $a = $this->appointment->loadMissing('doctor');

        return [Attachment::fromData(fn () => Ics::forAppointment($a), 'appointment.ics')->withMime('text/calendar')];
    }
}
