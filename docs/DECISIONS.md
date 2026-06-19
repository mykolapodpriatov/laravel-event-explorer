# Event Visuals — Decisions & Notes

A short tour of the choices made building out **Event Visuals 1 & 2** and the attendee/email features.
Full plan (multi-AI reviewed) in [`docs/plans/event-visuals-dev-plan.md`](plans/event-visuals-dev-plan.md).

## The two layouts (intentionally different)

- **Visual 1 — `/events-visual-1`**: an animated **card / gallery grid**. Image carousel per card, filter bar
  (search, date range, city, type, status), infinite scroll, skeleton loaders, staggered entrance + hover animations.
- **Visual 2 — `/events-visual-2`**: an interactive **clustered map** (Leaflet + marker clustering). Markers are
  fetched only for the **current viewport bounding box** (never the whole dataset), category-coloured, and clicking one
  slides in a detail panel that lazily fetches the event. Same filter bar drives both pages.

These are deliberately different modes of browsing — a gallery vs. a spatial map — not the same page twice.

## Building for the real dataset (1.25M rows)

The seeder defaults to **1.25M events (~2.5 GB)** and the listing endpoint already reported `{ms, bytes}`, so
performance was treated as a first-class requirement.

- **Denormalised, indexed columns.** `created_time` (the event *start* time, despite the name) is indexed; added
  `city`, `country`, `region`, `timezone` columns + indexes (`(status, created_time)`, `(created_time)`,
  `(latitude, longitude)`). Date and location filters and the chronological sort never touch the JSON payload.
- **Slim API payloads.** `EventResource` ships only what a card/popup needs (title, truncated description, location,
  local time, images, price) — the ~1.5 KB `notes`/full payload is dropped from list responses. On the dev subset a
  listing page is a few KB and a handful of ms (shown live in the Visual 1 footer).
- **Map stays bounded.** `events/map-data` is constrained to the viewport bbox with a hard cap (≤1500) and clusters
  client-side, so the map is fast regardless of total size.
- **Seeded inline.** The denormalised columns are filled **at insert time** in the seeder (it already knows which city
  anchor it jittered around), so there's no slow row-by-row backfill on 1.25M rows. `events:backfill-listing` exists for
  re-deriving or for real uploads.

## Addresses (lat/lng → human-readable)

Two concerns are separated because of the **Nominatim usage policy** (max 1 req/s, identifying User-Agent required,
bulk reverse-geocoding gets you blocked):

1. **Filtering & grouping** use an offline **nearest-city-anchor** lookup (`CityAnchorService`) over the ~80 fixed
   anchors the seeder uses — instant, no network, scales to the whole dataset, and gives a genuinely usable
   `City, Region, Country` label immediately.
2. **Precise displayed address** uses **live Nominatim reverse-geocoding, lazily and cached** (`GeocodingService` +
   `ReverseGeocodeJob`). On a cache miss the UI shows the provisional anchor label right away and a queued job fetches
   the precise label (cached by a coarse ~0.1° grid key so a handful of cache rows cover everything). The precise label
   then replaces the provisional one on the next load. Throttling is Redis-free: a dedicated single-worker `geocode`
   queue + a cache lock + a ≥1s gate. Disabled in tests (`GEOCODING_LIVE=false`); set a real provider for production.

## Date & time (global events)

Timestamps are UTC. Each event is shown in **its own local timezone**, derived from coordinates via the nearest anchor
(every anchor carries its IANA zone — so no third-party timezone package was needed). The UI shows the local date/time
with a zone label and a **toggle to the viewer's own timezone**. Email reminders/confirmations render the event-local time.

## Images (end-to-end, 2+ per event, local)

`event_images` table + relationship provide real per-event image support. Because backfilling 2–3 placeholder rows for
1.25M events would be pure bloat, `Event::displayImages()` falls back to a **deterministic** pick from a local,
category-themed placeholder pool (`public/images/events/*.svg`) keyed by a hash of the UUID — so every event shows ≥2
**local** images (no external hotlinks) with zero extra rows, while uploaded rows take precedence when present.

> Note: map *tiles* come from OpenStreetMap (with attribution). The "served locally" rule is about **event images**;
> standard basemap tiles are a separate, expected concern.

## Attendees & emails

- Open registration (name + email) at `POST events/{event}/attendees`, **rate-limited** (`throttle:10,1`) with a
  honeypot field, unique per `(event, email)`. Adding someone queues an `AttendanceConfirmed` email.
- **Reminders** at **3 days** and **24 hours**: `events:send-reminders` runs hourly (`routes/console.php`), processes
  attendees in two non-overlapping bands (`24h–72h` and `0–24h`), and stamps `reminder_3d_sent_at` /
  `reminder_24h_sent_at` as it queues each mail — so it's **idempotent** under retries/overlap and never double-sends.
- Mail driver is `log` by default (emails land in `storage/logs`); use Mailpit/Mailtrap to view them.
- Run reminders + the geocode worker locally via `composer dev` (now includes `schedule:work` and
  `queue:listen --queue=geocode,default`).

## Cleanups made along the way

- Fixed the original `Events/Index.vue` `@click="aplyFilters"` typo and pointed its table at the new API shape.
- Brought the project to a **clean `composer types:check`** — the starter shipped with 13 PHPStan (level 7) violations
  in its seeder/factory/model; those are fixed alongside the new code (0 errors now).
- Home (`/`) now lands on the card grid (Visual 1).

## Verify it

```bash
composer setup            # or: composer install && cp .env.example .env && php artisan key:generate && php artisan migrate
SEED_ROWS=2000 php artisan db:seed     # small subset for a fast spin-up (omit SEED_ROWS for the full 1.25M)
composer dev              # serve + vite + queue(geocode,default) + scheduler + logs
php artisan test          # full suite
```
