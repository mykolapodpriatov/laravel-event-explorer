<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { MapIcon } from '@lucide/vue';
import { ref } from 'vue';
import EventFilters from '@/components/events/EventFilters.vue';
import EventMap from '@/components/events/EventMap.vue';
import MapEventPanel from '@/components/events/MapEventPanel.vue';
import { emptyFilters } from '@/types/events';
import type { EventFilters as Filters, FilterOptions } from '@/types/events';

defineProps<{ options: FilterOptions }>();

const filters = ref<Filters>(emptyFilters());
const selectedId = ref<string | null>(null);
const meta = ref<{ count: number; capped: boolean }>({
    count: 0,
    capped: false,
});
</script>

<template>
    <Head title="Events Visual 2" />

    <div class="relative flex h-[calc(100dvh-1rem)] flex-col gap-3 p-3 md:p-4">
        <header class="flex flex-wrap items-center justify-between gap-3">
            <h1
                class="flex items-center gap-2 text-xl font-bold tracking-tight"
            >
                <MapIcon class="size-5 text-primary" /> Events map
            </h1>
            <p class="text-xs text-muted-foreground">
                Showing {{ meta.count.toLocaleString() }} events in view{{
                    meta.capped ? ' (zoom in for more)' : ''
                }}
            </p>
        </header>

        <div
            class="z-[1000] rounded-xl border bg-card/95 p-3 shadow-sm backdrop-blur"
        >
            <EventFilters
                v-model="filters"
                :options="options"
                @reset="filters = emptyFilters()"
            />
        </div>

        <div
            class="relative flex-1 overflow-hidden rounded-xl border shadow-sm"
        >
            <EventMap
                :filters="filters"
                @select="selectedId = $event"
                @loaded="meta = $event"
            />
            <MapEventPanel :event-id="selectedId" @close="selectedId = null" />
        </div>
    </div>
</template>
