<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Denormalised, indexed columns so the events listing can filter by date and
 * location and sort by start time without scanning the ~1.5 KB JSON payload on
 * every one of the (default) 1.25M rows.
 *
 * `created_time` is, despite its name, the event START time (see EventSeeder),
 * so it is what date filters and the chronological sort key off — we just need
 * it indexed. `city`/`country` are populated offline from the nearest city
 * anchor by the `events:backfill-listing` command.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->string('city')->nullable()->index();
            $table->string('country')->nullable()->index();
            $table->string('region')->nullable();
            $table->string('timezone')->nullable();

            // Date-range filter + "upcoming first" sort.
            $table->index('created_time');
            $table->index(['status', 'created_time']);
            // Map bounding-box queries.
            $table->index(['latitude', 'longitude']);
        });
    }

    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->dropIndex(['latitude', 'longitude']);
            $table->dropIndex(['status', 'created_time']);
            $table->dropIndex(['created_time']);
            $table->dropIndex(['country']);
            $table->dropIndex(['city']);
            $table->dropColumn(['city', 'country', 'region', 'timezone']);
        });
    }
};
