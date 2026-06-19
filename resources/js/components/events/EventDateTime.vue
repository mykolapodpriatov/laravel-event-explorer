<script setup lang="ts">
import { CalendarDays } from '@lucide/vue';
import { computed } from 'vue';
import { formatEventTime } from '@/composables/useEventDateTime';
import type { TimeMode } from '@/composables/useEventDateTime';
import type { EventDateTime } from '@/types/events';

const props = withDefaults(
    defineProps<{ datetime: EventDateTime; mode?: TimeMode }>(),
    { mode: 'event' },
);

const formatted = computed(() => formatEventTime(props.datetime, props.mode));
</script>

<template>
    <div class="flex items-center gap-1.5 text-sm">
        <CalendarDays class="size-4 shrink-0 text-muted-foreground" />
        <span class="font-medium">{{ formatted.date }}</span>
        <span v-if="formatted.time" class="text-muted-foreground"
            >· {{ formatted.time }}</span
        >
        <span v-if="formatted.zone" class="text-xs text-muted-foreground/70">{{
            formatted.zone
        }}</span>
    </div>
</template>
