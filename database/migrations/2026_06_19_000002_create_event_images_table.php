<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Real, end-to-end per-event image support. When an event has rows here they
 * are used; otherwise `Event::displayImages()` falls back to a deterministic
 * selection from the local category placeholder pool, so every event always
 * shows >= 2 local images without bloating the DB for the seeded dataset.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_images', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('event_id')->constrained('events')->cascadeOnDelete();
            $table->string('path');           // local path/URL — never an external hotlink
            $table->string('alt')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['event_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_images');
    }
};
