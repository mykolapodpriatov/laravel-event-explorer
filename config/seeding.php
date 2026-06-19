<?php

return [
    /*
    | Number of events the EventSeeder generates. Defaults to 1.25M (~2.5 GB).
    | Override for faster local iteration, e.g. SEED_ROWS=50000 php artisan db:seed
    | (read here rather than via env() in the seeder so it is safe under config:cache).
    */
    'rows' => (int) env('SEED_ROWS', 1_250_000),
];
