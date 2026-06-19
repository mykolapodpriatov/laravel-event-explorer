<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    protected $model = Event::class;

    public function definition(): array
    {
        $type = fake()->randomElement(['concert', 'conference', 'meetup', 'workshop', 'festival', 'sports', 'networking', 'exhibition']);
        $lat = fake()->latitude();
        $lng = fake()->longitude();
        $startsAt = fake()->numberBetween(strtotime('-1 year'), strtotime('+1 year'));
        $name = ucwords(fake()->word().' '.fake()->word().' '.fake()->word());

        return [
            'user_id' => User::factory(),
            'type' => $type,
            'status' => fake()->randomElement(['draft', 'published', 'cancelled', 'sold_out']),
            'created_time' => $startsAt,
            'latitude' => $lat,
            'longitude' => $lng,
            // Mirrors EventSeeder::payloadTemplate so factory-built events carry
            // the same shape the seeded dataset does (description, organizer,
            // tags, notes), keeping resource/display tests realistic.
            'payload' => [
                'name' => $name,
                'category' => $type,
                'description' => "Join us for {$name} — a {$type} you won't want to miss.",
                'organizer' => ['name' => 'Organizer '.fake()->numberBetween(1, 9999), 'verified' => true],
                'venue' => ['name' => fake()->company(), 'capacity' => (string) fake()->numberBetween(20, 50000)],
                'location' => ['lat' => (string) $lat, 'lng' => (string) $lng],
                'schedule' => ['starts_at' => (string) $startsAt, 'ends_at' => (string) ($startsAt + 7200)],
                'pricing' => ['currency' => 'USD', 'min_price' => (string) fake()->randomFloat(2, 0, 250)],
                'tags' => ['live', 'in-person', 'featured', 'all-ages'],
                'notes' => '',
            ],
        ];
    }
}
