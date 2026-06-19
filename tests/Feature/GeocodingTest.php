<?php

use App\Jobs\ReverseGeocodeJob;
use App\Models\LocationGeocode;
use App\Services\CityAnchorService;
use App\Services\GeocodingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

uses(RefreshDatabase::class);

it('returns the precise cached label on a hit without any http call', function () {
    Http::fake();
    config(['geocoding.live' => true]);

    $service = app(GeocodingService::class);
    $key = $service->gridKey(48.85, 2.35);
    LocationGeocode::create(['grid_key' => $key, 'label' => '8th arrondissement, Paris, France', 'city' => 'Paris', 'country' => 'France']);

    $result = $service->resolve(48.85, 2.35);

    expect($result->precise)->toBeTrue();
    expect($result->label)->toBe('8th arrondissement, Paris, France');
    Http::assertNothingSent();
});

it('returns a provisional anchor label and queues a job on a miss', function () {
    Queue::fake();
    config(['geocoding.live' => true]);

    $result = app(GeocodingService::class)->resolve(48.85, 2.35); // near Paris

    expect($result->precise)->toBeFalse();
    expect($result->label)->toContain('Paris');
    Queue::assertPushed(ReverseGeocodeJob::class);
});

it('does not queue a job when live geocoding is disabled', function () {
    Queue::fake();
    config(['geocoding.live' => false]);

    app(GeocodingService::class)->resolve(48.85, 2.35);

    Queue::assertNotPushed(ReverseGeocodeJob::class);
});

it('caches a precise label from a faked Nominatim response', function () {
    Http::fake([
        '*/reverse*' => Http::response([
            'address' => ['city' => 'Paris', 'state' => 'Ile-de-France', 'country' => 'France'],
        ], 200),
    ]);

    $key = app(GeocodingService::class)->gridKey(48.85, 2.35);
    (new ReverseGeocodeJob(48.85, 2.35, $key))->handle(app(CityAnchorService::class));

    $this->assertDatabaseHas('location_geocodes', [
        'grid_key' => $key,
        'label' => 'Paris, Ile-de-France, France',
    ]);
});

it('derives an IANA timezone from coordinates via the nearest anchor', function () {
    $anchors = app(CityAnchorService::class);

    expect($anchors->nearest(40.71, -74.0)->timezone)->toBe('America/New_York'); // NYC
    expect($anchors->nearest(35.68, 139.65)->timezone)->toBe('Asia/Tokyo');      // Tokyo
    expect($anchors->nearest(51.50, -0.12)->timezone)->toBe('Europe/London');    // London
});
