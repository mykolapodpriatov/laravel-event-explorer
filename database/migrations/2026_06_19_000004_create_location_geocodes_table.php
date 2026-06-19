<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Cache of reverse-geocoded labels, keyed by a coarse coordinate grid cell
 * (~0.1 deg ≈ 11 km) so the ~80 jittered city clusters collapse into a small,
 * bounded set of cache entries. Populated lazily by ReverseGeocodeJob; read by
 * GeocodingService. Keeps us well within the Nominatim 1 req/s policy.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('location_geocodes', function (Blueprint $table) {
            $table->id();
            $table->string('grid_key')->unique();
            $table->string('label');
            $table->string('city')->nullable();
            $table->string('region')->nullable();
            $table->string('country')->nullable();
            $table->json('raw')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('location_geocodes');
    }
};
