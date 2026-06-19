<?php

namespace App\Services;

use App\Support\CityAnchor;

/**
 * Offline nearest-city lookup over the fixed anchor table the seeder jitters
 * around. Pure arithmetic (~80 squared-distance comparisons per call), so it
 * scales to the full 1.25M-row backfill with no network and no external data.
 *
 * Powers: denormalised city/country/region/timezone columns, the provisional
 * location label, and the event-local timezone.
 */
class CityAnchorService
{
    /** @var list<CityAnchor>|null */
    private ?array $anchors = null;

    /** @return list<CityAnchor> */
    public function anchors(): array
    {
        if ($this->anchors !== null) {
            return $this->anchors;
        }

        /** @var list<array{0:float,1:float,2:string,3:string,4:string,5:string,6:string}> $rows */
        $rows = array_values(config('city_anchors.anchors', []));

        return $this->anchors = array_map(
            static fn (array $a): CityAnchor => new CityAnchor(
                (float) $a[0], (float) $a[1], $a[2], $a[3], $a[4], $a[5], $a[6],
            ),
            $rows,
        );
    }

    /**
     * Nearest anchor to the given coordinate. Uses a fast equirectangular
     * approximation (good enough for nearest-of-80 at city scale) instead of
     * full haversine. Returns null only if the anchor table is empty.
     */
    public function nearest(float $lat, float $lng): ?CityAnchor
    {
        $best = null;
        $bestDist = INF;
        $latRad = deg2rad($lat);
        $cosLat = cos($latRad);

        foreach ($this->anchors() as $anchor) {
            $dLat = $anchor->lat - $lat;
            $dLng = ($anchor->lng - $lng) * $cosLat; // scale longitude by latitude
            $dist = $dLat * $dLat + $dLng * $dLng;

            if ($dist < $bestDist) {
                $bestDist = $dist;
                $best = $anchor;
            }
        }

        return $best;
    }
}
