<?php

use App\Mail\AttendanceConfirmed;
use App\Models\Attendee;
use App\Models\Event;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

it('registers an attendee and queues a confirmation email', function () {
    Mail::fake();
    $event = Event::factory()->create();

    $this->post(route('events.attendees.store', $event), [
        'name' => 'Grace Hopper',
        'email' => 'grace@example.com',
    ])->assertRedirect();

    $this->assertDatabaseHas('event_attendees', [
        'event_id' => $event->id,
        'email' => 'grace@example.com',
        'status' => 'attending',
    ]);

    Mail::assertQueued(AttendanceConfirmed::class, fn ($mail) => $mail->hasTo('grace@example.com'));
});

it('does not create duplicate signups or send a second email', function () {
    Mail::fake();
    $event = Event::factory()->create();

    $payload = ['name' => 'Grace Hopper', 'email' => 'grace@example.com'];
    $this->post(route('events.attendees.store', $event), $payload);
    $this->post(route('events.attendees.store', $event), $payload);

    expect(Attendee::where('event_id', $event->id)->count())->toBe(1);
    Mail::assertQueued(AttendanceConfirmed::class, 1);
});

it('rejects the honeypot and invalid input', function () {
    Mail::fake();
    $event = Event::factory()->create();

    $this->post(route('events.attendees.store', $event), [
        'name' => 'Bot',
        'email' => 'bot@example.com',
        'website' => 'http://spam.example', // honeypot filled
    ])->assertSessionHasErrors('website');

    $this->post(route('events.attendees.store', $event), ['name' => '', 'email' => 'not-an-email'])
        ->assertSessionHasErrors(['name', 'email']);

    expect(Attendee::count())->toBe(0);
    Mail::assertNothingQueued();
});
