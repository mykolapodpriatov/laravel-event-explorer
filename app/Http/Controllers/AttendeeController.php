<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAttendeeRequest;
use App\Mail\AttendanceConfirmed;
use App\Models\Attendee;
use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Mail;

class AttendeeController extends Controller
{
    /**
     * Register interest / attendance for an event and email a confirmation.
     * Idempotent per (event, email): a repeat signup updates the existing row
     * and does not send a second confirmation.
     */
    public function store(StoreAttendeeRequest $request, Event $event): RedirectResponse
    {
        $data = $request->validated();

        /** @var Attendee $attendee */
        $attendee = $event->attendees()->firstOrNew(['email' => $data['email']]);
        $wasNew = ! $attendee->exists;

        $attendee->fill([
            'name' => $data['name'],
            'status' => $data['status'] ?? 'attending',
        ])->save();

        if ($wasNew) {
            Mail::to($attendee->email)->queue(new AttendanceConfirmed($event, $attendee));
        }

        return back()->with('success', $wasNew
            ? "You're on the list — a confirmation email is on its way."
            : "You're already registered for this event.");
    }
}
