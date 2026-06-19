<?php

return [
    /*
    | Reverse-geocoding provider. The public OSM Nominatim instance is fine for
    | this test's lazy, cached, low-volume usage but is NOT suitable for bulk or
    | sustained load — swap `base_url` for a self-hosted/commercial endpoint in
    | production. A descriptive User-Agent is REQUIRED by the Nominatim policy.
    */
    'base_url' => env('GEOCODING_BASE_URL', 'https://nominatim.openstreetmap.org'),

    'user_agent' => env('GEOCODING_USER_AGENT', 'EventVisuals/1.0 ('.env('MAIL_FROM_ADDRESS', 'admin@example.com').')'),

    // Grid cell size in degrees for the cache key. ~0.1 deg ≈ 11 km collapses the
    // jittered city clusters into a small, bounded set of cache entries.
    'grid_precision' => (float) env('GEOCODING_GRID_PRECISION', 0.1),

    // Dedicated queue the ReverseGeocodeJob runs on (single worker => <=1 req/s).
    'queue' => env('GEOCODING_QUEUE', 'geocode'),

    // HTTP timeout (seconds) for a reverse-geocode request.
    'timeout' => (int) env('GEOCODING_TIMEOUT', 8),

    // When false, the live provider is never called (tests / offline) and only
    // the offline nearest-anchor label is used.
    'live' => (bool) env('GEOCODING_LIVE', true),
];
