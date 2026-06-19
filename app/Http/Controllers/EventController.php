<?php

namespace App\Http\Controllers;

use App\Http\Resources\EventResource;
use App\Models\Event;
use App\Models\LocationGeocode;
use App\Services\GeocodingService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;

class EventController extends Controller
{
    /** Statuses surfaced in the filter UI. */
    private const STATUSES = ['draft', 'published', 'cancelled', 'sold_out'];

    private const TYPES = ['concert', 'conference', 'meetup', 'workshop', 'festival', 'sports', 'networking', 'exhibition'];

    public function __construct(private readonly GeocodingService $geocoder) {}

    /** Legacy table listing shell (kept for parity with the original starter). */
    public function index(Request $request): Response
    {
        return Inertia::render('Events/Index', [
            'filters' => [
                'status' => $request->status,
                'from' => $request->input('from', '2023-01-01'),
            ],
            'statuses' => self::STATUSES,
        ]);
    }

    /** Visual 1 — animated card grid. */
    public function visualOne(): Response
    {
        return Inertia::render('Events/VisualOne', ['options' => $this->filterOptions()]);
    }

    /** Visual 2 — interactive map. */
    public function visualTwo(): Response
    {
        return Inertia::render('Events/VisualTwo', ['options' => $this->filterOptions()]);
    }

    /** Paginated JSON listing for the card grid / table (infinite scroll). */
    public function data(Request $request): JsonResponse
    {
        $start = microtime(true);

        $paginator = Event::query()
            ->filter($this->filterParams($request))
            ->orderByDesc('created_time')
            ->paginate(perPage: 24, page: (int) $request->input('page', 1))
            ->withQueryString();

        /** @var Collection<int,Event> $events */
        $events = $paginator->getCollection();
        $cache = $this->geocodeCacheFor($events);

        $items = $events->map(fn (Event $e) => EventResource::list(
            $e,
            $this->geocoder->resolve((float) $e->latitude, (float) $e->longitude, $cache),
        ))->all();

        return response()->json([
            'data' => $items,
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'total' => $paginator->total(),
            'stats' => [
                'ms' => (int) round((microtime(true) - $start) * 1000),
                'bytes' => strlen((string) json_encode($items)),
            ],
        ]);
    }

    /**
     * Lightweight points for the map, constrained to the current viewport
     * bounding box (+ filters) and hard-capped so we never ship the whole set.
     */
    public function mapData(Request $request): JsonResponse
    {
        $start = microtime(true);
        $limit = max(1, min((int) $request->input('limit', 1500), 3000));

        $filters = $this->filterParams($request);
        if ($bbox = $this->bbox($request)) {
            $filters['bbox'] = $bbox;
        }

        $events = Event::query()
            ->filter($filters)
            ->orderByDesc('created_time')
            ->limit($limit)
            ->get(['id', 'type', 'status', 'created_time', 'latitude', 'longitude', 'payload', 'timezone']);

        $points = $events->map(fn (Event $e) => [
            'id' => $e->id,
            'lat' => $e->latitude,
            'lng' => $e->longitude,
            'title' => $e->title(),
            'category' => $e->category(),
            'status' => $e->status,
            'epoch' => $e->created_time,
        ])->all();

        return response()->json([
            'data' => $points,
            'count' => count($points),
            'capped' => count($points) >= $limit,
            'stats' => [
                'ms' => (int) round((microtime(true) - $start) * 1000),
                'bytes' => strlen((string) json_encode($points)),
            ],
        ]);
    }

    /** Distinct filter options (cached — backed by the indexed city/country columns). */
    public function filters(Request $request): JsonResponse
    {
        return response()->json($this->filterOptions());
    }

    /** Event detail — Inertia page, or JSON when requested (used by the map side panel). */
    public function show(Request $request, Event $event): Response|JsonResponse
    {
        $event->load('images');
        $location = $this->geocoder->resolve((float) $event->latitude, (float) $event->longitude);
        $detail = EventResource::detail($event, $location);

        if ($request->wantsJson()) {
            return response()->json(['event' => $detail]);
        }

        return Inertia::render('Events/Show', ['event' => $detail]);
    }

    /**
     * Prefetch the geocode cache for a page of events in one query to avoid N+1.
     *
     * @param  Collection<int,Event>  $events
     * @return array<string,LocationGeocode>
     */
    private function geocodeCacheFor(Collection $events): array
    {
        $keys = $events
            ->map(fn (Event $e) => $this->geocoder->gridKey((float) $e->latitude, (float) $e->longitude))
            ->unique()
            ->all();

        return LocationGeocode::whereIn('grid_key', $keys)
            ->get()
            ->keyBy('grid_key')
            ->all();
    }

    /**
     * @return array{status:?string,type:?string,from:?string,to:?string,city:?string,country:?string,search:?string}
     */
    private function filterParams(Request $request): array
    {
        return [
            'status' => $request->input('status'),
            'type' => $request->input('type'),
            'from' => $request->input('from'),
            'to' => $request->input('to'),
            'city' => $request->input('city'),
            'country' => $request->input('country'),
            'search' => $request->input('search'),
        ];
    }

    /** @return array{0:float,1:float,2:float,3:float}|null [minLng,minLat,maxLng,maxLat] */
    private function bbox(Request $request): ?array
    {
        $raw = $request->input('bbox');
        if (! is_string($raw)) {
            return null;
        }

        $parts = array_map('floatval', explode(',', $raw));

        return count($parts) === 4 ? $parts : null;
    }

    /** @return array{statuses:list<string>,types:list<string>,cities:list<string>,countries:list<string>} */
    private function filterOptions(): array
    {
        return Cache::remember('event_filter_options', now()->addMinutes(10), fn () => [
            'statuses' => self::STATUSES,
            'types' => self::TYPES,
            'cities' => $this->distinctColumn('city'),
            'countries' => $this->distinctColumn('country'),
        ]);
    }

    /** @return list<string> */
    private function distinctColumn(string $column): array
    {
        return array_values(
            Event::query()->whereNotNull($column)->distinct()->orderBy($column)
                ->pluck($column)->map(fn ($v) => (string) $v)->all(),
        );
    }
}
