# Laravel Event Explorer

> Browse a **1.25-million-event** catalogue two ways — an animated **card grid** and an interactive
> **clustered map** — with real human-readable addresses, per-event timezones, image galleries, and
> email-backed event attendance.

Built on **Laravel 13 · Inertia · Vue 3 · Tailwind 4**, designed to stay fast against a realistic,
fully-seeded dataset.

<p>
  <img alt="PHP 8.3"        src="https://img.shields.io/badge/PHP-8.3-777BB4?logo=php&logoColor=white">
  <img alt="Laravel 13"     src="https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white">
  <img alt="Vue 3"          src="https://img.shields.io/badge/Vue-3-4FC08D?logo=vuedotjs&logoColor=white">
  <img alt="Inertia.js"     src="https://img.shields.io/badge/Inertia-js-9553E9">
  <img alt="Tailwind 4"     src="https://img.shields.io/badge/Tailwind-4-06B6D4?logo=tailwindcss&logoColor=white">
  <img alt="Tests"          src="https://img.shields.io/badge/tests-62%20passing-3FB950">
  <img alt="PHPStan"        src="https://img.shields.io/badge/PHPStan-level%207-2EBFA5">
</p>

---

## Screenshots

| Visual 1 — animated card grid | Visual 2 — interactive map |
|---|---|
| ![Card grid](docs/screenshots/01-card-grid.jpeg) | ![Map](docs/screenshots/02-map.jpeg) |

| Events dashboard | Event detail |
|---|---|
| ![Dashboard](docs/screenshots/03-dashboard.jpeg) | ![Detail](docs/screenshots/04-event-detail.jpeg) |

---

## Two distinct ways to browse

- **Visual 1 — Card grid** (`/events-visual-1`): a responsive gallery with image carousels, a filter
  bar (search, date range, city, type, status), infinite scroll, skeleton loaders, staggered entrance
  animation, and a toggle between the event's local time and the viewer's time. URL-driven filters, so
  every view is shareable.
- **Visual 2 — Interactive map** (`/events-visual-2`): a Leaflet map with marker clustering. It fetches
  only the events inside the current viewport (bounding-box, hard-capped), so it stays fast at any scale.
  Clicking a marker slides in a detail panel that lazy-loads the event.

Both share the same components and filter bar, and both are backed by lean JSON endpoints.

## Requirements → where they live

| Requirement | Implementation |
|---|---|
| Two modern, distinct layouts | Card grid (`Events/VisualOne.vue`) + clustered map (`Events/VisualTwo.vue`) |
| Title, description, location, date/time, image | `EventResource` + `EventCard` / `Show.vue` / map panel |
| **2+ images per event, served locally** | `event_images` table + relationship, with a deterministic local placeholder pool (`Event::displayImages()`) — no external/hotlinked URLs |
| **lat/lng → human-readable address** | `GeocodingService` (live reverse-geocode + cache) with an offline nearest-city fallback |
| **Timezones for global events** | Event-local timezone derived from coordinates (`TimezoneService`/anchors) + viewer-time toggle |
| **Filter by date and location** | Indexed `created_time` range + denormalised `city`/`country` columns (+ type, status, search) |
| Tailwind styling | Tailwind 4 throughout |
| Animations (tasteful) | Card entrance/hover, carousel, marker clustering, panel slide-in |
| Attendance + emails | Open registration → queued **confirmation** email → **3-day & 24-hour reminders** (scheduled, idempotent) |
| Note on decisions | [`docs/DECISIONS.md`](docs/DECISIONS.md) |

## Built for the dataset (≈1.25M events)

The seeder ships **1.25M events (~2.5 GB)** and the listing endpoint reports response time + size, so
performance is treated as a first-class feature:

- **Denormalised, indexed columns** (`created_time`, `city`, `country`, `lat`/`lng`) — date and location
  filters and the chronological sort never scan the JSON payload.
- **Slim API payloads** via `EventResource` — list responses carry only what a card needs (a listing page
  is a few KB; you can watch the live `Loaded … KB in …s` counter in Visual 1).
- **The map never ships the whole set** — viewport bbox + a hard row cap + clustering.
- **Geocoding respects the provider** — the precise address is fetched lazily, cached by a coarse
  coordinate grid, throttled, and never bulk-requested (a provisional city label shows instantly).

See [`docs/DECISIONS.md`](docs/DECISIONS.md) for the full reasoning, trade-offs, and the two-tier
geocoding design.

## Tech stack

**Backend** — Laravel 13, Inertia (server side), SQLite, database queue, Pest 4, Larastan (PHPStan lvl 7), Pint.
**Frontend** — Vue 3 + TypeScript, Inertia, Tailwind 4, Leaflet + marker-cluster, `reka-ui`, vue-sonner, ESLint/Prettier, `vue-tsc`.

## Getting started

```bash
# 1. Install
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate

# 2. Seed — use a small subset for a fast spin-up (omit SEED_ROWS for the full 1.25M)
SEED_ROWS=2000 php artisan db:seed

# 3. Run everything (server + Vite + queue worker + scheduler)
composer dev
```

Then open **http://localhost:8000** (redirects to the card grid).

- Registering for an event queues a confirmation email. With the default `MAIL_MAILER=log` it's written
  to `storage/logs/laravel.log` (point `MAIL_MAILER` at Mailpit/Mailtrap to view rendered emails).
- Reminder emails are sent by `php artisan events:send-reminders` (scheduled hourly; `composer dev` runs
  the scheduler for you).
- Live reverse-geocoding is on by default; set `GEOCODING_LIVE=false` to rely solely on the offline labels.

## Testing & quality

```bash
php artisan test        # 62 Pest tests
composer types:check    # PHPStan (Larastan) level 7
npm run lint:check      # ESLint
npm run format:check    # Prettier
npm run types:check     # vue-tsc
```

All green. Coverage includes filtering (date/city/status), the map bbox guarantee, geocoding cache
hit/miss + provider parsing, timezone derivation, attendee registration + confirmation mail, and the
3-day/24-hour reminder windows (including idempotency and the band boundary).

## Project structure (highlights)

```
app/
  Console/Commands/   BackfillListingColumns, SendEventReminders
  Http/Controllers/   EventController, AttendeeController, DashboardController
  Http/Resources/     EventResource          # slim list / rich detail shaping
  Jobs/               ReverseGeocodeJob       # queued, throttled, cached
  Mail/               AttendanceConfirmed, EventReminder
  Models/             Event (+ scopeFilter), EventImage, Attendee, LocationGeocode
  Services/           GeocodingService, CityAnchorService
config/               city_anchors.php, geocoding.php
resources/js/
  components/events/  EventCard, EventFilters, ImageCarousel, EventMap, MapEventPanel, …
  pages/Events/       VisualOne (grid), VisualTwo (map), Show (detail)
  pages/Dashboard.vue
docs/                 DECISIONS.md, screenshots/
```
