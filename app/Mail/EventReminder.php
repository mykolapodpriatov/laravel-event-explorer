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

class EventReminder extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /** @param  string  $window  '3-day' | '24-hour' */
    public function __construct(
        public Event $event,
        public Attendee $attendee,
        public string $window,
    ) {}

    public function envelope(): Envelope
    {
        $lead = $this->window === '24-hour' ? 'Tomorrow' : 'In 3 days';

        return new Envelope(subject: "{$lead}: ".$this->event->title());
    }

    public function content(): Content
    {
        $tz = $this->event->timezoneName();

        return new Content(
            markdown: 'mail.event-reminder',
            with: [
                'name' => $this->attendee->name,
                'title' => $this->event->title(),
                'window' => $this->window === '24-hour' ? 'in 24 hours' : 'in 3 days',
                'localTime' => $this->event->startsAt()?->setTimezone($tz)->format('D, M j, Y · g:i A'),
                'timezone' => $tz,
                'location' => $this->event->locationLabel(),
                'url' => url("/events/{$this->event->id}"),
            ],
        );
    }
}
