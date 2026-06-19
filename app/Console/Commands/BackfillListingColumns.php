<?php

namespace App\Console\Commands;

use App\Services\CityAnchorService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Populate the denormalised city/country/region/timezone columns on `events`
 * from the nearest city anchor. Pure offline arithmetic, chunked so it runs
 * safely against the full 1.25M-row dataset. Idempotent and re-runnable.
 */
class BackfillListingColumns extends Command
{
    protected $signature = 'events:backfill-listing
        {--chunk=2000 : Rows per update batch}
        {--fresh : Re-backfill rows that already have a city}';

    protected $description = 'Backfill denormalised city/country/region/timezone columns on events from the nearest city anchor';

    public function handle(CityAnchorService $anchors): int
    {
        $chunk = (int) $this->option('chunk');
        $query = DB::table('events')->select('id', 'latitude', 'longitude');

        if (! $this->option('fresh')) {
            $query->whereNull('city');
        }

        $total = (clone $query)->count();
        if ($total === 0) {
            $this->info('Nothing to backfill.');

            return self::SUCCESS;
        }

        $this->info("Backfilling {$total} events...");
        $bar = $this->output->createProgressBar($total);
        $done = 0;

        // chunkById (not chunk): we mutate `city`, which is in the WHERE filter,
        // so offset-based chunking would skip rows as the result set shrinks.
        $query->chunkById($chunk, function ($rows) use ($anchors, &$done, $bar) {
            DB::transaction(function () use ($rows, $anchors, &$done, $bar) {
                foreach ($rows as $row) {
                    if ($row->latitude === null || $row->longitude === null) {
                        $done++;
                        $bar->advance();

                        continue;
                    }

                    $anchor = $anchors->nearest((float) $row->latitude, (float) $row->longitude);
                    if ($anchor) {
                        DB::table('events')->where('id', $row->id)->update([
                            'city' => $anchor->city,
                            'region' => $anchor->region,
                            'country' => $anchor->country,
                            'timezone' => $anchor->timezone,
                        ]);
                    }

                    $done++;
                    $bar->advance();
                }
            });
        });

        $bar->finish();
        $this->newLine();
        $this->info("Done. Backfilled {$done} events.");

        return self::SUCCESS;
    }
}
