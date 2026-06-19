<script setup lang="ts">
import { MapPin } from '@lucide/vue';
import type { EventLocation } from '@/types/events';

defineProps<{ location: EventLocation }>();
</script>

<template>
    <div class="flex items-center gap-1.5 text-sm text-muted-foreground">
        <MapPin class="size-4 shrink-0" />
        <span class="truncate">{{
            location.label ?? 'Location unavailable'
        }}</span>
        <span
            v-if="location.label && !location.precise"
            class="shrink-0 text-xs text-muted-foreground/60"
            title="Approximate location — being refined"
            >≈</span
        >
    </div>
</template>
