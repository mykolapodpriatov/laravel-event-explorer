<script setup lang="ts">
import { computed } from 'vue';
import { Badge } from '@/components/ui/badge';

const props = defineProps<{ status: string }>();

const variant = computed(() => {
    switch (props.status) {
        case 'published':
            return 'default';
        case 'cancelled':
            return 'destructive';
        case 'sold_out':
            return 'secondary';
        default:
            return 'outline';
    }
});

const label = computed(() => props.status.replace('_', ' '));
</script>

<template>
    <Badge :variant="variant" class="capitalize">{{ label }}</Badge>
</template>
