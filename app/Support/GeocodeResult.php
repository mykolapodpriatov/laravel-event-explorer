<?php

namespace App\Support;

/**
 * The location label shown for an event, plus whether it is the precise
 * reverse-geocoded value or a provisional offline (nearest-anchor) fallback.
 */
final readonly class GeocodeResult
{
    public function __construct(
        public string $label,
        public ?string $city,
        public ?string $region,
        public ?string $country,
        public bool $precise,
    ) {}

    /** @return array{label:string,city:?string,region:?string,country:?string,precise:bool} */
    public function toArray(): array
    {
        return [
            'label' => $this->label,
            'city' => $this->city,
            'region' => $this->region,
            'country' => $this->country,
            'precise' => $this->precise,
        ];
    }
}
