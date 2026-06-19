<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import EventDateTime from '@/components/events/EventDateTime.vue';
import EventLocation from '@/components/events/EventLocation.vue';
import EventStatusBadge from '@/components/events/EventStatusBadge.vue';
import ImageCarousel from '@/components/events/ImageCarousel.vue';
import { Badge } from '@/components/ui/badge';
import type { TimeMode } from '@/composables/useEventDateTime';
import type { EventCardData } from '@/types/events';

const props = withDefaults(
    defineProps<{ event: EventCardData; timeMode?: TimeMode }>(),
    { timeMode: 'event' },
);

const price = computed(() => {
    const min = props.event.price.min;

    if (min === null || min === 0) {
        return 'Free';
    }

    return new Intl.NumberFormat(undefined, {
        style: 'currency',
        currency: props.event.price.currency,
    }).format(min);
});
</script>

<template>
    <article
        class="group flex flex-col overflow-hidden rounded-xl border bg-card shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-lg"
    >
        <div class="relative">
            <ImageCarousel :images="event.images" />
            <div class="absolute top-3 left-3">
                <EventStatusBadge :status="event.status" />
            </div>
            <div class="absolute top-3 right-3">
                <Badge variant="secondary" class="capitalize backdrop-blur">{{
                    event.category
                }}</Badge>
            </div>
        </div>

        <div class="flex flex-1 flex-col gap-2 p-4">
            <Link
                :href="event.url"
                class="line-clamp-1 text-lg font-semibold transition group-hover:text-primary"
            >
                {{ event.title }}
            </Link>

            <p
                v-if="event.description"
                class="line-clamp-2 text-sm text-muted-foreground"
            >
                {{ event.description }}
            </p>

            <div class="mt-1 flex flex-col gap-1.5">
                <EventDateTime :datetime="event.datetime" :mode="timeMode" />
                <EventLocation :location="event.location" />
            </div>

            <div class="mt-auto flex items-center justify-between pt-3">
                <span class="text-sm font-semibold">{{ price }}</span>
                <Link
                    :href="event.url"
                    class="text-sm font-medium text-primary hover:underline"
                    >View details →</Link
                >
            </div>
        </div>
    </article>
</template>
