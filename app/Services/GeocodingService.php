<?php

namespace App\Services;

use App\Jobs\ReverseGeocodeJob;
use App\Models\LocationGeocode;
use App\Support\GeocodeResult;
use Illuminate\Support\Facades\Cache;

/**
 * Turns coordinates into a usable, human-readable location label.
 *
 *   - cache hit  -> the precise reverse-geocoded label.
 *   - cache miss -> the offline nearest-anchor "City, Region, Country" label
 *                   (an accepted temporary fallback, never a fake street
 *                   address) AND a queued ReverseGeocodeJob to fetch + cache the
 *                   precise label for next time.
 *
 * The coarse grid key means the ~80 jittered clusters share a handful of cache
 * entries, so we stay comfortably within the Nominatim 1 req/s policy and never
 * bulk-geocode the dataset.
 */
class GeocodingService
{
    public function __construct(private readonly CityAnchorService $anchors) {}

    public function gridKey(float $lat, float $lng): string
    {
        $p = (float) config('geocoding.grid_precision', 0.1);
        $gLat = round($lat / $p) * $p;
        $gLng = round($lng / $p) * $p;

        return number_format($gLat, 3, '.', '').','.number_format($gLng, 3, '.', '');
    }

    /**
     * Look up (and cache) the best label for a set of coordinates, queueing the
     * precise lookup on a miss.
     *
     * @param  array<string,LocationGeocode>|null  $cache  optional prefetched
     *                                                     grid_key => LocationGeocode map (used for listing batches to avoid
     *                                                     N queries). When provided, no queries are run here.
     */
    public function resolve(float $lat, float $lng, ?array $cache = null): GeocodeResult
    {
        $key = $this->gridKey($lat, $lng);

        $hit = $cache !== null
            ? ($cache[$key] ?? null)
            : LocationGeocode::where('grid_key', $key)->first();

        if ($hit) {
            return new GeocodeResult($hit->label, $hit->city, $hit->region, $hit->country, true);
        }

        $this->queueLookup($lat, $lng, $key);

        $anchor = $this->anchors->nearest($lat, $lng);

        return new GeocodeResult(
            $anchor?->label() ?? sprintf('%.3f, %.3f', $lat, $lng),
            $anchor?->city,
            $anchor?->region,
            $anchor?->country,
            false,
        );
    }

    /** Dispatch the precise lookup once per grid cell (deduped, only when live). */
    private function queueLookup(float $lat, float $lng, string $key): void
    {
        if (! config('geocoding.live', true)) {
            return;
        }

        // Only one job per grid cell within the dedupe window.
        if (! Cache::add("geocode_deduped:{$key}", 1, now()->addMinutes(10))) {
            return;
        }

        ReverseGeocodeJob::dispatch($lat, $lng, $key)
            ->onQueue(config('geocoding.queue', 'geocode'));
    }
}
