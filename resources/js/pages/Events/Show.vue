<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, Building2, CalendarClock, Tag, Users } from '@lucide/vue';
import { computed, ref } from 'vue';
import EventDateTime from '@/components/events/EventDateTime.vue';
import EventLocation from '@/components/events/EventLocation.vue';
import EventStatusBadge from '@/components/events/EventStatusBadge.vue';
import ImageCarousel from '@/components/events/ImageCarousel.vue';
import RegisterInterest from '@/components/events/RegisterInterest.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import type { TimeMode } from '@/composables/useEventDateTime';
import type { EventDetailData } from '@/types/events';

const props = defineProps<{ event: EventDetailData }>();

const timeMode = ref<TimeMode>('event');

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
    <Head :title="event.title" />

    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4 md:p-6">
        <Link
            href="/events-visual-1"
            class="flex w-fit items-center gap-1 text-sm text-muted-foreground hover:text-foreground"
        >
            <ArrowLeft class="size-4" /> Back to events
        </Link>

        <div class="grid gap-6 lg:grid-cols-[1.6fr_1fr]">
            <div class="flex flex-col gap-4">
                <div class="overflow-hidden rounded-2xl border shadow-sm">
                    <ImageCarousel
                        :images="event.images"
                        aspect="aspect-[16/9]"
                    />
                </div>

                <div class="flex items-center gap-2">
                    <EventStatusBadge :status="event.status" />
                    <Badge variant="secondary" class="capitalize">{{
                        event.category
                    }}</Badge>
                    <span class="ml-auto text-lg font-semibold">{{
                        price
                    }}</span>
                </div>

                <h1 class="text-3xl font-bold tracking-tight">
                    {{ event.title }}
                </h1>

                <p
                    v-if="event.description"
                    class="leading-relaxed text-muted-foreground"
                >
                    {{ event.description }}
                </p>

                <div
                    v-if="event.tags?.length"
                    class="flex flex-wrap items-center gap-2"
                >
                    <Tag class="size-4 text-muted-foreground" />
                    <Badge
                        v-for="tag in event.tags"
                        :key="tag"
                        variant="outline"
                        class="capitalize"
                        >{{ tag }}</Badge
                    >
                </div>
            </div>

            <aside
                class="flex h-fit flex-col gap-4 rounded-2xl border bg-card p-5 shadow-sm lg:sticky lg:top-6"
            >
                <div class="flex items-center justify-between">
                    <h2 class="font-semibold">Details</h2>
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        @click="
                            timeMode = timeMode === 'event' ? 'viewer' : 'event'
                        "
                    >
                        <CalendarClock class="size-4" />
                        {{ timeMode === 'event' ? 'Event time' : 'Your time' }}
                    </Button>
                </div>

                <EventDateTime :datetime="event.datetime" :mode="timeMode" />
                <EventLocation :location="event.location" />

                <div
                    v-if="event.venue"
                    class="flex items-center gap-1.5 text-sm text-muted-foreground"
                >
                    <Building2 class="size-4" /> {{ event.venue }}
                    <span v-if="event.capacity"
                        >· capacity {{ event.capacity.toLocaleString() }}</span
                    >
                </div>

                <div
                    class="flex items-center gap-1.5 text-sm text-muted-foreground"
                >
                    <Users class="size-4" />
                    {{ event.attendees_count.toLocaleString() }} attending
                </div>

                <div class="border-t pt-4">
                    <p class="mb-2 text-sm font-medium">Want to go?</p>
                    <RegisterInterest :event-id="event.id" />
                </div>

                <p v-if="event.organizer" class="text-xs text-muted-foreground">
                    Organised by {{ event.organizer }}
                </p>
            </aside>
        </div>
    </div>
</template>
