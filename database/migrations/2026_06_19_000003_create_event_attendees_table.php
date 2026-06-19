<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Attendee / interest list for an event. The reminder timestamps make the
 * `events:send-reminders` command idempotent: a row is only ever sent each
 * window once, and retried/overlapping runs re-query `WHERE ..._sent_at IS NULL`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_attendees', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('event_id')->constrained('events')->cascadeOnDelete();
            $table->string('name');
            $table->string('email');
            $table->string('status')->default('attending'); // interested | attending
            $table->timestamp('reminder_3d_sent_at')->nullable();
            $table->timestamp('reminder_24h_sent_at')->nullable();
            $table->timestamps();

            $table->unique(['event_id', 'email']); // no duplicate signups
            $table->index('event_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_attendees');
    }
};
