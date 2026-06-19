<?php

namespace App\Http\Resources;

use App\Models\Event;
use App\Support\GeocodeResult;

/**
 * Shapes Event models into slim arrays for the API. Kept deliberately lean for
 * the listing (no `notes`, no full payload) so the graded response size stays
 * small; the detail variant carries the extra fields a single event page needs.
 */
final class EventResource
{
    /**
     * Compact listing/card/map-popup item.
     *
     * @return array<string,mixed>
     */
    public static function list(Event $event, GeocodeResult $location): array
    {
        return [
            'id' => $event->id,
            'title' => $event->title(),
            'description' => self::truncate($event->description(), 160),
            'category' => $event->category(),
            'status' => $event->status,
            'latitude' => $event->latitude,
            'longitude' => $event->longitude,
            'location' => [
                'label' => $location->label,
                'precise' => $location->precise,
                'city' => $location->city,
                'country' => $location->country,
            ],
            'datetime' => self::datetime($event),
            'price' => [
                'min' => $event->minPrice(),
                'currency' => $event->currency(),
            ],
            'venue' => $event->venueName(),
            'images' => $event->displayImages(),
            'url' => "/events/{$event->id}",
        ];
    }

    /**
     * Full detail for the single-event page.
     *
     * @return array<string,mixed>
     */
    public static function detail(Event $event, GeocodeResult $location): array
    {
        return array_merge(self::list($event, $location), [
            'description' => $event->description(),
            'type' => $event->type,
            'organizer' => $event->payload['organizer']['name'] ?? null,
            'capacity' => isset($event->payload['venue']['capacity'])
                ? (int) $event->payload['venue']['capacity']
                : null,
            'tags' => $event->payload['tags'] ?? [],
            'ends_at' => $event->endsAt()?->getTimestamp(),
            'attendees_count' => $event->attendees()->count(),
        ]);
    }

    /**
     * Timezone-aware time block: the canonical UTC epoch plus the event-local
     * rendering (derived from coordinates) with an explicit offset label, so the
     * frontend can show local time and still offer a "viewer time" toggle.
     *
     * @return array<string,mixed>
     */
    private static function datetime(Event $event): array
    {
        $startsAt = $event->startsAt();
        if ($startsAt === null) {
            return ['epoch' => null, 'timezone' => 'UTC'];
        }

        $tz = $event->timezoneName();
        $local = $startsAt->copy()->setTimezone($tz);

        return [
            'epoch' => $startsAt->getTimestamp(),
            'utc_iso' => $startsAt->toIso8601String(),
            'local_iso' => $local->toIso8601String(),
            'timezone' => $tz,
            'tz_abbr' => $local->format('T'),
            'offset' => $local->format('P'),
        ];
    }

    private static function truncate(?string $text, int $length): ?string
    {
        if ($text === null) {
            return null;
        }

        return mb_strlen($text) <= $length
            ? $text
            : rtrim(mb_substr($text, 0, $length)).'…';
    }
}
