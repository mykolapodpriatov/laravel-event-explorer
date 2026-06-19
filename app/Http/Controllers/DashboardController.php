<?php

namespace App\Http\Controllers;

use App\Models\Attendee;
use App\Models\Event;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Event overview. The aggregates are cached for 10 minutes so the group-bys
     * stay off the hot path on the full 1.25M-row dataset (the seeded data is
     * static, so staleness is a non-issue here). For a write-heavy production
     * catalogue you'd invalidate this key on event writes or precompute it on a
     * schedule rather than on the cache-miss request.
     */
    public function index(): Response
    {
        $stats = Cache::remember('dashboard_stats', now()->addMinutes(10), function () {
            $now = Carbon::now()->getTimestamp();
            $weekEnd = Carbon::now()->addDays(7)->getTimestamp();

            return [
                'total' => Event::count(),
                'upcoming' => Event::where('created_time', '>=', $now)->count(),
                'this_week' => Event::whereBetween('created_time', [$now, $weekEnd])->count(),
                'attendees' => Attendee::count(),
                // Cast aggregate counts to int — some drivers (e.g. MySQL) return
                // COUNT() as a string, which would break number formatting client-side.
                'by_status' => Event::select('status', DB::raw('count(*) as count'))
                    ->groupBy('status')->pluck('count', 'status')->map(fn ($c) => (int) $c)->all(),
                'by_category' => Event::select('type', DB::raw('count(*) as count'))
                    ->groupBy('type')->orderByDesc('count')->pluck('count', 'type')->map(fn ($c) => (int) $c)->all(),
                'top_cities' => Event::whereNotNull('city')
                    ->select('city', 'country', DB::raw('count(*) as count'))
                    ->groupBy('city', 'country')->orderByDesc('count')->limit(8)
                    ->get()->map(fn (Event $r) => [
                        'city' => $r->city,
                        'country' => $r->country,
                        'count' => (int) $r->getAttribute('count'),
                    ])->all(),
            ];
        });

        return Inertia::render('Dashboard', ['stats' => $stats]);
    }
}
