<?php

namespace App\Mail;

use App\Models\Attendee;
use App\Models\Event;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AttendanceConfirmed extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public Event $event,
        public Attendee $attendee,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "You're registered: ".$this->event->title());
    }

    public function content(): Content
    {
        $tz = $this->event->timezoneName();

        return new Content(
            markdown: 'mail.attendance-confirmed',
            with: [
                'name' => $this->attendee->name,
                'title' => $this->event->title(),
                'localTime' => $this->event->startsAt()?->setTimezone($tz)->format('D, M j, Y · g:i A'),
                'timezone' => $tz,
                'location' => $this->event->locationLabel(),
                'url' => url("/events/{$this->event->id}"),
            ],
        );
    }
}
