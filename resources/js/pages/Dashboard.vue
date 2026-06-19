<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    CalendarClock,
    LayoutGrid,
    MapPin,
    Sparkles,
    Ticket,
    Users,
} from '@lucide/vue';
import { computed } from 'vue';
import EventStatusBadge from '@/components/events/EventStatusBadge.vue';
import { Badge } from '@/components/ui/badge';
import { dashboard } from '@/routes';

interface Stats {
    total: number;
    upcoming: number;
    this_week: number;
    attendees: number;
    by_status: Record<string, number>;
    by_category: Record<string, number>;
    top_cities: { city: string; country: string | null; count: number }[];
}

const props = defineProps<{ stats: Stats }>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Dashboard', href: dashboard() }],
    },
});

const cards = computed(() => [
    {
        label: 'Total events',
        value: props.stats.total,
        icon: Sparkles,
        accent: 'text-violet-500',
    },
    {
        label: 'Upcoming',
        value: props.stats.upcoming,
        icon: CalendarClock,
        accent: 'text-sky-500',
    },
    {
        label: 'Next 7 days',
        value: props.stats.this_week,
        icon: Ticket,
        accent: 'text-amber-500',
    },
    {
        label: 'Attendees',
        value: props.stats.attendees,
        icon: Users,
        accent: 'text-emerald-500',
    },
]);

const categoryMax = computed(() =>
    Math.max(1, ...Object.values(props.stats.by_category)),
);

const fmt = (n: number) => n.toLocaleString();
</script>

<template>
    <Head title="Dashboard" />

    <div class="flex flex-col gap-6 p-4 md:p-6">
        <header class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-bold tracking-tight">
                    Events overview
                </h1>
                <p class="text-sm text-muted-foreground">
                    A snapshot of everything in the catalogue.
                </p>
            </div>
            <div class="flex gap-2">
                <Link
                    href="/events-visual-1"
                    class="inline-flex items-center gap-2 rounded-lg border bg-card px-3 py-2 text-sm font-medium shadow-sm transition hover:bg-accent"
                >
                    <LayoutGrid class="size-4" /> Card grid
                </Link>
                <Link
                    href="/events-visual-2"
                    class="inline-flex items-center gap-2 rounded-lg border bg-card px-3 py-2 text-sm font-medium shadow-sm transition hover:bg-accent"
                >
                    <MapPin class="size-4" /> Map
                </Link>
            </div>
        </header>

        <!-- Stat cards -->
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div
                v-for="(card, i) in cards"
                :key="card.label"
                class="flex flex-col gap-1 rounded-xl border bg-card p-5 shadow-sm transition duration-500 hover:shadow-md"
                :style="{ animationDelay: `${i * 60}ms` }"
            >
                <component :is="card.icon" :class="['size-5', card.accent]" />
                <span class="mt-2 text-3xl font-bold tabular-nums">{{
                    fmt(card.value)
                }}</span>
                <span class="text-sm text-muted-foreground">{{
                    card.label
                }}</span>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-3">
            <!-- By category -->
            <section
                class="rounded-xl border bg-card p-5 shadow-sm lg:col-span-2"
            >
                <h2 class="mb-4 font-semibold">Events by category</h2>
                <ul class="flex flex-col gap-3">
                    <li
                        v-for="(count, type) in stats.by_category"
                        :key="type"
                        class="flex items-center gap-3"
                    >
                        <span class="w-24 shrink-0 text-sm capitalize">{{
                            type
                        }}</span>
                        <div
                            class="h-2.5 flex-1 overflow-hidden rounded-full bg-muted"
                        >
                            <div
                                class="h-full rounded-full bg-primary transition-all duration-700"
                                :style="{
                                    width: `${(count / categoryMax) * 100}%`,
                                }"
                            />
                        </div>
                        <span
                            class="w-14 shrink-0 text-right text-sm text-muted-foreground tabular-nums"
                            >{{ fmt(count) }}</span
                        >
                    </li>
                </ul>
            </section>

            <!-- By status -->
            <section class="rounded-xl border bg-card p-5 shadow-sm">
                <h2 class="mb-4 font-semibold">By status</h2>
                <ul class="flex flex-col gap-3">
                    <li
                        v-for="(count, status) in stats.by_status"
                        :key="status"
                        class="flex items-center justify-between"
                    >
                        <EventStatusBadge :status="status" />
                        <span class="text-sm font-medium tabular-nums">{{
                            fmt(count)
                        }}</span>
                    </li>
                </ul>
            </section>
        </div>

        <!-- Top cities -->
        <section class="rounded-xl border bg-card p-5 shadow-sm">
            <h2 class="mb-4 font-semibold">Top locations</h2>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <Link
                    v-for="city in stats.top_cities"
                    :key="`${city.city}-${city.country}`"
                    :href="`/events-visual-1?city=${encodeURIComponent(city.city)}${city.country ? `&country=${encodeURIComponent(city.country)}` : ''}`"
                    class="flex items-center gap-3 rounded-lg border p-3 transition hover:bg-accent"
                >
                    <MapPin class="size-4 shrink-0 text-muted-foreground" />
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium">
                            {{ city.city }}
                        </p>
                        <p class="truncate text-xs text-muted-foreground">
                            {{ city.country }}
                        </p>
                    </div>
                    <Badge variant="secondary" class="tabular-nums">{{
                        fmt(city.count)
                    }}</Badge>
                </Link>
            </div>
        </section>
    </div>
</template>
