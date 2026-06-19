<?php

use App\Mail\EventReminder;
use App\Models\Attendee;
use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

function attendeeForEventStartingIn(int $seconds): Attendee
{
    $event = Event::factory()->create([
        'status' => 'published',
        'created_time' => now()->addSeconds($seconds)->getTimestamp(),
    ]);

    return Attendee::create([
        'event_id' => $event->id,
        'name' => 'Alan Turing',
        'email' => 'alan@example.com',
        'status' => 'attending',
    ]);
}

it('sends a 3-day reminder for events 24h-72h out and stamps it', function () {
    Mail::fake();
    $attendee = attendeeForEventStartingIn((int) (2.5 * 24 * 3600)); // 60h out

    $this->artisan('events:send-reminders')->assertSuccessful();

    Mail::assertQueued(EventReminder::class, fn ($m) => $m->window === '3-day' && $m->hasTo('alan@example.com'));
    expect($attendee->fresh()->reminder_3d_sent_at)->not->toBeNull();
    expect($attendee->fresh()->reminder_24h_sent_at)->toBeNull();
});

it('sends a 24-hour reminder for events within 24h', function () {
    Mail::fake();
    $attendee = attendeeForEventStartingIn(12 * 3600); // 12h out

    $this->artisan('events:send-reminders')->assertSuccessful();

    Mail::assertQueued(EventReminder::class, fn ($m) => $m->window === '24-hour');
    expect($attendee->fresh()->reminder_24h_sent_at)->not->toBeNull();
});

it('does not send both bands for an event exactly on the 24h boundary', function () {
    Mail::fake();
    // Exactly 24h out: belongs only to the 3-day band (half-open [24h, 72h)).
    attendeeForEventStartingIn(24 * 3600);

    $this->artisan('events:send-reminders');

    Mail::assertQueued(EventReminder::class, 1);
    Mail::assertQueued(EventReminder::class, fn ($m) => $m->window === '3-day');
});

it('is idempotent — a second run sends nothing', function () {
    Mail::fake();
    attendeeForEventStartingIn(12 * 3600);

    $this->artisan('events:send-reminders');
    Mail::assertQueued(EventReminder::class, 1);

    $this->artisan('events:send-reminders'); // second run
    Mail::assertQueued(EventReminder::class, 1); // still only one, total
});

it('does not remind for past events or cancelled events', function () {
    Mail::fake();
    // Past event
    $past = Event::factory()->create(['status' => 'published', 'created_time' => now()->subDay()->getTimestamp()]);
    Attendee::create(['event_id' => $past->id, 'name' => 'A', 'email' => 'a@example.com']);
    // Cancelled upcoming event
    $cancelled = Event::factory()->create(['status' => 'cancelled', 'created_time' => now()->addHours(12)->getTimestamp()]);
    Attendee::create(['event_id' => $cancelled->id, 'name' => 'B', 'email' => 'b@example.com']);

    $this->artisan('events:send-reminders');

    Mail::assertNothingQueued();
});
