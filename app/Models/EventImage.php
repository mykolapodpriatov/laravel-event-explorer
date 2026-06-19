<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventImage extends Model
{
    protected $guarded = [];

    /** Placeholder variants available per category in public/images/events/. */
    private const POOL_SIZE = 4;

    /** How many images to show per event (spec requires >= 2). */
    private const SHOW = 3;

    private const CATEGORIES = [
        'concert', 'conference', 'meetup', 'workshop',
        'festival', 'sports', 'networking', 'exhibition',
    ];

    /** @return BelongsTo<Event, $this> */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * Deterministic, local placeholder image set for an event without DB rows.
     * Same event id always yields the same images, so the UI is stable.
     *
     * @return list<array{url:string,alt:string}>
     */
    public static function placeholdersFor(string $eventId, string $category, string $title): array
    {
        $category = in_array($category, self::CATEGORIES, true) ? $category : 'meetup';

        // Stable per-event seed → stable, distinct variant indices.
        $seed = crc32($eventId);
        $start = $seed % self::POOL_SIZE;

        $images = [];
        for ($i = 0; $i < self::SHOW; $i++) {
            $n = (($start + $i) % self::POOL_SIZE) + 1;
            $images[] = [
                'url' => "/images/events/{$category}-{$n}.svg",
                'alt' => "{$title} ({$category})",
            ];
        }

        return $images;
    }
}
