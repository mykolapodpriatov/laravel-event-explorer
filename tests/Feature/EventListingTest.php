<?php

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('renders the legacy listing shell without authentication', function () {
    $this->get(route('events.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Events/Index')
            ->has('statuses', 4)
            ->where('filters.from', '2023-01-01')
        );
});

it('returns a slim json page of events with load stats', function () {
    $user = User::factory()->create(['name' => 'Ada Lovelace']);
    Event::factory()->for($user)->create([
        'type' => 'concert',
        'status' => 'published',
        'created_time' => 1_700_000_000,
        'latitude' => 40.7128,
        'longitude' => -74.0060,
        'payload' => ['name' => 'Jazz Night', 'category' => 'concert', 'description' => 'Live jazz'],
    ]);

    $this->getJson(route('events.data'))
        ->assertOk()
        ->assertJsonStructure([
            'data' => [['id', 'title', 'description', 'category', 'status', 'location' => ['label', 'precise'], 'datetime' => ['epoch', 'timezone'], 'price', 'images', 'url']],
            'current_page', 'last_page', 'total', 'stats' => ['ms', 'bytes'],
        ])
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.category', 'concert')
        ->assertJsonPath('data.0.datetime.epoch', 1_700_000_000)
        ->assertJsonPath('data.0.datetime.timezone', 'America/New_York'); // derived from NYC coords
});

it('ships at least two local images per event and never an external url', function () {
    Event::factory()->create();

    $images = $this->getJson(route('events.data'))->json('data.0.images');

    expect($images)->toHaveCount(3);
    foreach ($images as $image) {
        expect($image['url'])->toStartWith('/images/events/');
    }
});

it('filters the data endpoint by status', function () {
    Event::factory()->create(['status' => 'published']);
    Event::factory()->create(['status' => 'cancelled']);

    $this->getJson(route('events.data', ['status' => 'cancelled']))
        ->assertOk()
        ->assertJsonPath('total', 1)
        ->assertJsonPath('data.0.status', 'cancelled');
});

it('filters the data endpoint by a date range', function () {
    Event::factory()->create(['created_time' => strtotime('2025-06-15')]);
    Event::factory()->create(['created_time' => strtotime('2025-01-01')]);

    $this->getJson(route('events.data', ['from' => '2025-06-01', 'to' => '2025-06-30']))
        ->assertOk()
        ->assertJsonPath('total', 1);
});

it('filters the data endpoint by city (indexed column)', function () {
    Event::factory()->create(['city' => 'Berlin', 'country' => 'Germany']);
    Event::factory()->create(['city' => 'Paris', 'country' => 'France']);

    $this->getJson(route('events.data', ['city' => 'Berlin']))
        ->assertOk()
        ->assertJsonPath('total', 1);
});

it('restricts map-data to the requested bounding box', function () {
    // Inside the bbox (Europe) vs. outside (New York).
    Event::factory()->create(['latitude' => 48.85, 'longitude' => 2.35]);  // Paris — inside
    Event::factory()->create(['latitude' => 40.71, 'longitude' => -74.0]); // NYC — outside

    $response = $this->getJson(route('events.map-data', ['bbox' => '-10,35,30,60']))
        ->assertOk();

    expect($response->json('count'))->toBe(1);
    expect($response->json('data.0.lat'))->toBeGreaterThan(35.0);
    expect($response->json('data.0.lng'))->toBeLessThan(30.0);
});

it('exposes filter options backed by the indexed columns', function () {
    Event::factory()->create(['city' => 'Berlin', 'country' => 'Germany']);
    Event::factory()->create(['city' => 'Madrid', 'country' => 'Spain']);

    $this->getJson(route('events.filters'))
        ->assertOk()
        ->assertJsonPath('cities', ['Berlin', 'Madrid'])
        ->assertJsonCount(4, 'statuses')
        ->assertJsonCount(8, 'types');
});

it('shows an event detail page with a human-readable location and local time', function () {
    $event = Event::factory()->create([
        'latitude' => 35.6762,
        'longitude' => 139.6503, // Tokyo
        'payload' => ['name' => 'Global Tech Summit', 'category' => 'conference', 'description' => 'Big summit'],
    ]);

    $this->get(route('events.show', $event))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Events/Show')
            ->where('event.id', $event->id)
            ->where('event.title', 'Global Tech Summit')
            ->where('event.datetime.timezone', 'Asia/Tokyo')
        );
});

it('returns event detail as json for the map side panel', function () {
    $event = Event::factory()->create(['payload' => ['name' => 'Panel Event', 'category' => 'meetup']]);

    $this->getJson(route('events.show', $event))
        ->assertOk()
        ->assertJsonPath('event.id', $event->id)
        ->assertJsonPath('event.title', 'Panel Event')
        ->assertJsonStructure(['event' => ['attendees_count', 'images', 'location', 'datetime']]);
});

it('renders the two visualization pages and the dashboard without authentication', function () {
    $this->get(route('events.visual1'))->assertOk()
        ->assertInertia(fn ($page) => $page->component('Events/VisualOne')->has('options'));
    $this->get(route('events.visual2'))->assertOk()
        ->assertInertia(fn ($page) => $page->component('Events/VisualTwo')->has('options'));
    $this->get(route('dashboard'))->assertOk();
});

it('shows event stats on the dashboard', function () {
    Event::factory()->create(['type' => 'concert', 'status' => 'published', 'city' => 'Berlin', 'country' => 'Germany']);
    Event::factory()->create(['type' => 'concert', 'status' => 'cancelled', 'city' => 'Berlin', 'country' => 'Germany']);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Dashboard')
            ->where('stats.total', 2)
            ->where('stats.by_category.concert', 2)
            ->has('stats.top_cities')
        );
});
