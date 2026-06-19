<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { CalendarClock, LayoutGrid } from '@lucide/vue';
import { watchDebounced } from '@vueuse/core';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import EventCard from '@/components/events/EventCard.vue';
import EventFilters from '@/components/events/EventFilters.vue';
import { Button } from '@/components/ui/button';
import { Skeleton } from '@/components/ui/skeleton';
import type { TimeMode } from '@/composables/useEventDateTime';
import { emptyFilters } from '@/types/events';
import type {
    EventCardData,
    EventFilters as Filters,
    FilterOptions,
} from '@/types/events';

defineProps<{ options: FilterOptions }>();

// Hydrate filters from the URL query string so deep-links (e.g. from the
// dashboard's "Top locations": /events-visual-1?city=Berlin&country=Germany)
// land pre-filtered.
function filtersFromUrl(): Filters {
    const base = emptyFilters();
    const params = new URLSearchParams(window.location.search);
    (Object.keys(base) as (keyof Filters)[]).forEach((key) => {
        const value = params.get(key);

        if (value !== null) {
            base[key] = value;
        }
    });

    return base;
}

const filters = ref<Filters>(filtersFromUrl());
const timeMode = ref<TimeMode>('event');

const rows = ref<EventCardData[]>([]);
const page = ref(0);
const lastPage = ref<number | null>(null);
const total = ref<number | null>(null);
const loading = ref(false);
const loadedOnce = ref(false);
const loadedBytes = ref(0);
const loadedMs = ref(0);

const sentinel = ref<HTMLElement | null>(null);
let observer: IntersectionObserver | null = null;

const hasMore = computed(
    () => lastPage.value === null || page.value < lastPage.value,
);
const loadedSize = computed(() => {
    const kb = loadedBytes.value / 1024;

    return kb < 1024 ? `${kb.toFixed(1)} KB` : `${(kb / 1024).toFixed(2)} MB`;
});

function queryString(next: number): string {
    const params = new URLSearchParams({ page: String(next) });
    (Object.entries(filters.value) as [keyof Filters, string][]).forEach(
        ([k, v]) => {
            if (v) {
                params.set(k, v);
            }
        },
    );

    return params.toString();
}

async function loadMore() {
    if (loading.value || !hasMore.value) {
        return;
    }

    loading.value = true;

    try {
        const res = await fetch(`/events/data?${queryString(page.value + 1)}`, {
            headers: { Accept: 'application/json' },
        });
        const payload = await res.json();
        rows.value.push(...payload.data);
        page.value = payload.current_page;
        lastPage.value = payload.last_page;
        total.value = payload.total;
        loadedBytes.value += payload.stats.bytes;
        loadedMs.value += payload.stats.ms;
        loadedOnce.value = true;
    } finally {
        loading.value = false;
    }
}

function resetAndLoad() {
    rows.value = [];
    page.value = 0;
    lastPage.value = null;
    total.value = null;
    loadedBytes.value = 0;
    loadedMs.value = 0;
    loadedOnce.value = false;
    loadMore();
}

watchDebounced(filters, resetAndLoad, { debounce: 350, deep: true });

onMounted(() => {
    observer = new IntersectionObserver(
        (entries) => entries[0]?.isIntersecting && loadMore(),
        { rootMargin: '600px' },
    );

    if (sentinel.value) {
        observer.observe(sentinel.value);
    }

    loadMore();
});

onBeforeUnmount(() => observer?.disconnect());
</script>

<template>
    <Head title="Events Visual 1" />

    <div class="flex flex-col gap-6 p-4 md:p-6">
        <header class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1
                    class="flex items-center gap-2 text-2xl font-bold tracking-tight"
                >
                    <LayoutGrid class="size-6 text-primary" /> Discover events
                </h1>
                <p class="text-sm text-muted-foreground">
                    {{
                        total !== null
                            ? `${total.toLocaleString()} events`
                            : 'Browse upcoming events as a gallery'
                    }}
                </p>
            </div>

            <Button
                type="button"
                variant="outline"
                size="sm"
                @click="timeMode = timeMode === 'event' ? 'viewer' : 'event'"
            >
                <CalendarClock class="size-4" />
                {{
                    timeMode === 'event'
                        ? 'Showing event local time'
                        : 'Showing your time'
                }}
            </Button>
        </header>

        <div class="rounded-xl border bg-card p-4">
            <EventFilters
                v-model="filters"
                :options="options"
                @reset="filters = emptyFilters()"
            />
        </div>

        <!-- Card grid with staggered entrance animation -->
        <TransitionGroup
            tag="div"
            class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4"
            enter-active-class="transition duration-500 ease-out"
            enter-from-class="opacity-0 translate-y-4"
            enter-to-class="opacity-100 translate-y-0"
        >
            <EventCard
                v-for="(event, i) in rows"
                :key="event.id"
                :event="event"
                :time-mode="timeMode"
                :style="{ transitionDelay: `${Math.min(i % 24, 12) * 25}ms` }"
            />
        </TransitionGroup>

        <!-- Skeletons while loading -->
        <div
            v-if="loading"
            class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4"
        >
            <div
                v-for="n in 8"
                :key="n"
                class="flex flex-col gap-3 rounded-xl border p-4"
            >
                <Skeleton class="aspect-[16/10] w-full rounded-lg" />
                <Skeleton class="h-5 w-3/4" />
                <Skeleton class="h-4 w-full" />
                <Skeleton class="h-4 w-1/2" />
            </div>
        </div>

        <div
            v-if="loadedOnce && rows.length === 0 && !loading"
            class="rounded-xl border border-dashed py-16 text-center text-muted-foreground"
        >
            No events match your filters.
        </div>

        <div ref="sentinel" class="h-px" />

        <p
            v-if="loadedOnce && !loading"
            class="text-center text-xs text-muted-foreground"
        >
            Loaded {{ rows.length }} of {{ total?.toLocaleString() }} ·
            {{ loadedSize }} in {{ (loadedMs / 1000).toFixed(1) }}s
        </p>
    </div>
</template>
