<?php

namespace App\Console\Commands;

use App\Mail\EventReminder;
use App\Models\Attendee;
use App\Models\Event;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Emails reminders to attendees as their event approaches, in two bands:
 *   - "3-day"  : event starts in 24h..72h  (reminder_3d_sent_at null)
 *   - "24-hour": event starts in 0..24h    (reminder_24h_sent_at null)
 *
 * Idempotent: each attendee is stamped the moment its reminder is queued, so a
 * retried or overlapping run re-queries `WHERE ..._sent_at IS NULL` and finds
 * nothing. The bands don't overlap, so a single attendee never gets both at
 * once. Designed to run hourly (see routes/console.php).
 */
class SendEventReminders extends Command
{
    protected $signature = 'events:send-reminders {--chunk=500}';

    protected $description = 'Send 3-day and 24-hour reminder emails to event attendees';

    /** Statuses that still warrant a reminder. */
    private const ACTIVE = ['published', 'sold_out'];

    public function handle(): int
    {
        $now = Carbon::now();
        $chunk = (int) $this->option('chunk');

        $threeDay = $this->dispatchWindow(
            window: '3-day',
            column: 'reminder_3d_sent_at',
            from: $now->copy()->addDay(),
            to: $now->copy()->addDays(3),
            chunk: $chunk,
        );

        $oneDay = $this->dispatchWindow(
            window: '24-hour',
            column: 'reminder_24h_sent_at',
            from: $now->copy(),
            to: $now->copy()->addDay(),
            chunk: $chunk,
        );

        $this->info("Reminders queued — 3-day: {$threeDay}, 24-hour: {$oneDay}.");

        return self::SUCCESS;
    }

    private function dispatchWindow(string $window, string $column, Carbon $from, Carbon $to, int $chunk): int
    {
        $sent = 0;

        Attendee::query()
            ->whereNull($column)
            ->whereHas('event', fn ($q) => $q
                ->whereIn('status', self::ACTIVE)
                // Half-open [from, to): the 24h and 3-day bands are adjacent at
                // +24h, so an event exactly on the boundary belongs to only one.
                ->where('created_time', '>=', $from->getTimestamp())
                ->where('created_time', '<', $to->getTimestamp())
            )
            ->with('event')
            ->chunkById($chunk, function ($attendees) use ($window, $column, &$sent) {
                foreach ($attendees as $attendee) {
                    /** @var Event|null $event */
                    $event = $attendee->event;
                    if ($event === null) {
                        continue;
                    }

                    // Stamp + enqueue atomically (database queue shares the DB):
                    // if the enqueue throws, the stamp rolls back and the row is
                    // retried next run — no lost reminders, no double-sends.
                    DB::transaction(function () use ($attendee, $column, $event, $window) {
                        $attendee->forceFill([$column => now()])->save();
                        Mail::to($attendee->email)->queue(new EventReminder($event, $attendee, $window));
                    });
                    $sent++;
                }
            });

        return $sent;
    }
}
