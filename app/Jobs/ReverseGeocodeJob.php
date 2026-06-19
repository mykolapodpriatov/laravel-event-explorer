<?php

namespace App\Jobs;

use App\Models\LocationGeocode;
use App\Services\CityAnchorService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Fetches a precise reverse-geocoded label for one grid cell and caches it.
 *
 * Throttling (no Redis): the dedicated `geocode` queue runs a SINGLE worker, so
 * jobs are processed serially; a cache-based timestamp gate additionally
 * guarantees >= 1s between outbound Nominatim calls per the usage policy. A
 * global cache lock serialises any accidental concurrency.
 */
class ReverseGeocodeJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public int $timeout = 30;

    public function __construct(
        public float $lat,
        public float $lng,
        public string $gridKey,
    ) {}

    public function handle(CityAnchorService $anchors): void
    {
        // Already resolved by a sibling job — nothing to do.
        if (LocationGeocode::where('grid_key', $this->gridKey)->exists()) {
            return;
        }

        Cache::lock('geocode_global', 15)->block(12, function () use ($anchors) {
            if (LocationGeocode::where('grid_key', $this->gridKey)->exists()) {
                return;
            }

            $this->respectRateLimit();

            try {
                $response = Http::withHeaders(['User-Agent' => config('geocoding.user_agent')])
                    ->timeout((int) config('geocoding.timeout', 8))
                    ->get(rtrim(config('geocoding.base_url'), '/').'/reverse', [
                        'lat' => $this->lat,
                        'lon' => $this->lng,
                        'format' => 'jsonv2',
                        'zoom' => 12,
                        'addressdetails' => 1,
                    ]);
            } catch (\Throwable $e) {
                Log::warning('Reverse geocode failed', ['grid' => $this->gridKey, 'error' => $e->getMessage()]);

                return; // leave the cache empty; provisional label keeps showing
            }

            if (! $response->successful()) {
                Log::warning('Reverse geocode non-200', ['grid' => $this->gridKey, 'status' => $response->status()]);

                return;
            }

            $address = (array) $response->json('address', []);
            [$label, $city, $region, $country] = $this->buildLabel($address, $anchors);

            LocationGeocode::updateOrCreate(
                ['grid_key' => $this->gridKey],
                [
                    'label' => $label,
                    'city' => $city,
                    'region' => $region,
                    'country' => $country,
                    'raw' => $address ?: null,
                ],
            );
        });
    }

    /**
     * Build a concise "Locality, Region, Country" label from a Nominatim
     * address object, falling back to the nearest anchor when fields are absent.
     *
     * @param  array<string,mixed>  $address
     * @return array{0:string,1:?string,2:?string,3:?string}
     */
    private function buildLabel(array $address, CityAnchorService $anchors): array
    {
        $city = $address['city'] ?? $address['town'] ?? $address['village']
            ?? $address['municipality'] ?? $address['suburb'] ?? $address['county'] ?? null;
        $region = $address['state'] ?? $address['region'] ?? null;
        $country = $address['country'] ?? null;

        $parts = array_values(array_filter([$city, $region, $country]));

        if ($parts === []) {
            $anchor = $anchors->nearest($this->lat, $this->lng);

            return [$anchor?->label() ?? sprintf('%.3f, %.3f', $this->lat, $this->lng),
                $anchor?->city, $anchor?->region, $anchor?->country];
        }

        return [implode(', ', $parts), $city, $region, $country];
    }

    /** Ensure at least 1 second has elapsed since the previous outbound call. */
    private function respectRateLimit(): void
    {
        $last = (float) Cache::get('geocode_last_at', 0);
        $now = microtime(true);
        $elapsed = $now - $last;

        if ($last > 0 && $elapsed < 1.0) {
            usleep((int) ((1.0 - $elapsed) * 1_000_000));
        }

        Cache::put('geocode_last_at', microtime(true), now()->addMinutes(5));
    }
}
