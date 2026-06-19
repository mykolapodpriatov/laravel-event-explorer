<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { X } from '@lucide/vue';
import { ref, watch } from 'vue';
import EventDateTime from '@/components/events/EventDateTime.vue';
import EventLocation from '@/components/events/EventLocation.vue';
import EventStatusBadge from '@/components/events/EventStatusBadge.vue';
import ImageCarousel from '@/components/events/ImageCarousel.vue';
import RegisterInterest from '@/components/events/RegisterInterest.vue';
import { Skeleton } from '@/components/ui/skeleton';
import type { EventDetailData } from '@/types/events';

const props = defineProps<{ eventId: string | null }>();
const emit = defineEmits<{ close: [] }>();

const event = ref<EventDetailData | null>(null);
const loading = ref(false);

watch(
    () => props.eventId,
    async (id) => {
        if (!id) {
            event.value = null;

            return;
        }

        loading.value = true;
        event.value = null;

        try {
            const res = await fetch(`/events/${id}`, {
                headers: { Accept: 'application/json' },
            });
            event.value = (await res.json()).event;
        } finally {
            loading.value = false;
        }
    },
    { immediate: true },
);
</script>

<template>
    <Transition
        enter-active-class="transition duration-300 ease-out"
        enter-from-class="translate-x-full opacity-0"
        enter-to-class="translate-x-0 opacity-100"
        leave-active-class="transition duration-200 ease-in"
        leave-from-class="translate-x-0 opacity-100"
        leave-to-class="translate-x-full opacity-0"
    >
        <aside
            v-if="eventId"
            class="absolute top-0 right-0 z-[1000] flex h-full w-full max-w-sm flex-col overflow-y-auto border-l bg-card shadow-2xl"
        >
            <button
                type="button"
                aria-label="Close"
                class="absolute top-3 right-3 z-10 rounded-full bg-background/80 p-1.5 shadow backdrop-blur transition hover:bg-background"
                @click="emit('close')"
            >
                <X class="size-4" />
            </button>

            <template v-if="loading || !event">
                <Skeleton class="aspect-[16/10] w-full" />
                <div class="flex flex-col gap-3 p-4">
                    <Skeleton class="h-6 w-3/4" />
                    <Skeleton class="h-4 w-full" />
                    <Skeleton class="h-4 w-1/2" />
                </div>
            </template>

            <template v-else>
                <ImageCarousel :images="event.images" aspect="aspect-[16/10]" />
                <div class="flex flex-col gap-3 p-4">
                    <div class="flex items-center gap-2">
                        <EventStatusBadge :status="event.status" />
                        <span
                            class="text-xs text-muted-foreground capitalize"
                            >{{ event.category }}</span
                        >
                    </div>
                    <h2 class="text-xl font-bold">{{ event.title }}</h2>
                    <EventDateTime :datetime="event.datetime" />
                    <EventLocation :location="event.location" />
                    <p
                        v-if="event.description"
                        class="text-sm text-muted-foreground"
                    >
                        {{ event.description }}
                    </p>

                    <div class="mt-2 border-t pt-3">
                        <RegisterInterest :event-id="event.id" compact />
                    </div>

                    <Link
                        :href="event.url"
                        class="mt-2 text-sm font-medium text-primary hover:underline"
                    >
                        Full details →
                    </Link>
                </div>
            </template>
        </aside>
    </Transition>
</template>
