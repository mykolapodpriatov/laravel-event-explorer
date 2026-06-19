<?php

namespace App\Support;

/**
 * Immutable value object describing one labelled city anchor.
 */
final readonly class CityAnchor
{
    public function __construct(
        public float $lat,
        public float $lng,
        public string $city,
        public string $region,
        public string $country,
        public string $countryCode,
        public string $timezone,
    ) {}

    /** "City, Region, Country" — a usable human-readable label. */
    public function label(): string
    {
        return "{$this->city}, {$this->region}, {$this->country}";
    }

    /** Short "City, Country" label for compact UI. */
    public function shortLabel(): string
    {
        return "{$this->city}, {$this->country}";
    }
}
