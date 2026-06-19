<?php

namespace App\Models;

use App\Services\CityAnchorService;
use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasFactory, HasUuids;

    protected $guarded = [];

    protected $casts = [
        'payload' => 'array',
        'latitude' => 'float',
        'longitude' => 'float',
    ];

    public function newUniqueId(): string
    {
        return (string) Str::uuid();
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<EventImage, $this> */
    public function images(): HasMany
    {
        return $this->hasMany(EventImage::class)->orderBy('sort_order');
    }

    /** @return HasMany<Attendee, $this> */
    public function attendees(): HasMany
    {
        return $this->hasMany(Attendee::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Payload accessors (values arrive as strings from the template seeder)
    |--------------------------------------------------------------------------
    */

    public function title(): string
    {
        return (string) ($this->payload['name'] ?? 'Untitled event');
    }

    public function description(): ?string
    {
        return $this->payload['description'] ?? null;
    }

    public function category(): string
    {
        return (string) ($this->payload['category'] ?? $this->type);
    }

    public function venueName(): ?string
    {
        return $this->payload['venue']['name'] ?? null;
    }

    public function minPrice(): ?float
    {
        $price = $this->payload['pricing']['min_price'] ?? null;

        return $price === null ? null : (float) $price;
    }

    public function currency(): string
    {
        return (string) ($this->payload['pricing']['currency'] ?? 'USD');
    }

    /** Event start time. `created_time` is, despite the name, the START timestamp. */
    public function startsAt(): ?Carbon
    {
        return $this->created_time === null ? null : Carbon::createFromTimestampUTC($this->created_time);
    }

    public function endsAt(): ?Carbon
    {
        $ends = $this->payload['schedule']['ends_at'] ?? null;

        return $ends === null ? null : Carbon::createFromTimestampUTC((int) $ends);
    }

    /*
    |--------------------------------------------------------------------------
    | Location & timezone (derived offline from the nearest city anchor)
    |--------------------------------------------------------------------------
    */

    /** IANA timezone derived from coordinates; falls back to the stored column then UTC. */
    public function timezoneName(): string
    {
        if ($this->timezone) {
            return $this->timezone;
        }

        if ($this->latitude !== null && $this->longitude !== null) {
            $anchor = app(CityAnchorService::class)->nearest($this->latitude, $this->longitude);
            if ($anchor) {
                return $anchor->timezone;
            }
        }

        return 'UTC';
    }

    /**
     * Best human-readable location label available right now:
     *   1. precise reverse-geocoded label (cache), else
     *   2. denormalised "City, Region, Country" from the nearest anchor, else
     *   3. provisional nearest-anchor label computed on the fly.
     */
    public function locationLabel(): ?string
    {
        if ($this->city && $this->country) {
            return $this->region
                ? "{$this->city}, {$this->region}, {$this->country}"
                : "{$this->city}, {$this->country}";
        }

        if ($this->latitude !== null && $this->longitude !== null) {
            $anchor = app(CityAnchorService::class)->nearest($this->latitude, $this->longitude);
            if ($anchor) {
                return $anchor->label();
            }
        }

        return null;
    }

    /*
    |--------------------------------------------------------------------------
    | Filtering
    |--------------------------------------------------------------------------
    */

    /**
     * Apply listing filters. All keys optional.
     *
     * @param  Builder<Event>  $query
     * @param  array{status?:?string,type?:?string,from?:?string,to?:?string,city?:?string,country?:?string,search?:?string,bbox?:?array{0:float,1:float,2:float,3:float}}  $filters
     * @return Builder<Event>
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['status'] ?? null, fn (Builder $q, $s) => $q->where('status', $s))
            ->when($filters['type'] ?? null, fn (Builder $q, $t) => $q->where('type', $t))
            ->when($filters['city'] ?? null, fn (Builder $q, $c) => $q->where('city', $c))
            ->when($filters['country'] ?? null, fn (Builder $q, $c) => $q->where('country', $c))
            ->when(
                ($filters['from'] ?? null) !== null && $filters['from'] !== '',
                fn (Builder $q) => $q->where('created_time', '>=', Carbon::parse($filters['from'])->startOfDay()->getTimestamp()),
            )
            ->when(
                ($filters['to'] ?? null) !== null && $filters['to'] !== '',
                fn (Builder $q) => $q->where('created_time', '<=', Carbon::parse($filters['to'])->endOfDay()->getTimestamp()),
            )
            // Best-effort free-text search. NOTE: a leading-wildcard LIKE on the
            // JSON payload can't use an index, so on the full 1.25M-row dataset
            // this is only fast when combined with the indexed filters above
            // (date/city/status). For heavy search use, denormalise a `title`
            // column or add an FTS index — out of scope for the required filters.
            ->when($filters['search'] ?? null, fn (Builder $q, $term) => $q->where('payload', 'like', '%'.$term.'%'))
            ->when($filters['bbox'] ?? null, function (Builder $q, array $bbox) {
                [$minLng, $minLat, $maxLng, $maxLat] = $bbox;

                return $q->whereBetween('latitude', [$minLat, $maxLat])
                    ->whereBetween('longitude', [$minLng, $maxLng]);
            });
    }

    /**
     * Deterministically resolve >= 2 local image URLs for this event. Uses
     * uploaded `event_images` rows when present, otherwise picks from the local
     * category placeholder pool by hashing the UUID — so every event in the
     * seeded dataset shows local images with zero extra rows.
     *
     * @return list<array{url:string,alt:string}>
     */
    public function displayImages(): array
    {
        if ($this->relationLoaded('images') && $this->images->isNotEmpty()) {
            return array_values($this->images->map(fn (EventImage $i) => [
                'url' => str_starts_with($i->path, 'http') || str_starts_with($i->path, '/')
                    ? $i->path
                    : asset('storage/'.$i->path),
                'alt' => $i->alt ?? $this->title(),
            ])->all());
        }

        return EventImage::placeholdersFor($this->id, $this->category(), $this->title());
    }
}
