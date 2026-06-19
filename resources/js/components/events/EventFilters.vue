<script setup lang="ts">
import { Search, X } from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { EventFilters, FilterOptions } from '@/types/events';

const props = defineProps<{
    modelValue: EventFilters;
    options: FilterOptions;
    compact?: boolean;
}>();
const emit = defineEmits<{ 'update:modelValue': [EventFilters]; reset: [] }>();

function update<K extends keyof EventFilters>(key: K, value: EventFilters[K]) {
    emit('update:modelValue', { ...props.modelValue, [key]: value });
}

const activeCount = computed(
    () => Object.values(props.modelValue).filter((v) => v !== '').length,
);

const fieldClass =
    'h-9 rounded-md border border-input bg-background px-3 text-sm focus:ring-2 focus:ring-ring focus:outline-none';
</script>

<template>
    <div class="flex flex-wrap items-end gap-3">
        <div class="relative min-w-44 flex-1">
            <Search
                class="absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground"
            />
            <Input
                :model-value="modelValue.search"
                placeholder="Search events…"
                class="pl-8"
                @update:model-value="update('search', String($event))"
            />
        </div>

        <label class="flex flex-col gap-1">
            <span class="text-xs text-muted-foreground">From</span>
            <input
                type="date"
                :class="fieldClass"
                :value="modelValue.from"
                @input="
                    update('from', ($event.target as HTMLInputElement).value)
                "
            />
        </label>

        <label class="flex flex-col gap-1">
            <span class="text-xs text-muted-foreground">To</span>
            <input
                type="date"
                :class="fieldClass"
                :value="modelValue.to"
                @input="update('to', ($event.target as HTMLInputElement).value)"
            />
        </label>

        <label class="flex flex-col gap-1">
            <span class="text-xs text-muted-foreground">Location</span>
            <select
                :class="fieldClass"
                :value="modelValue.city"
                @change="
                    update('city', ($event.target as HTMLSelectElement).value)
                "
            >
                <option value="">All cities</option>
                <option v-for="c in options.cities" :key="c" :value="c">
                    {{ c }}
                </option>
            </select>
        </label>

        <label class="flex flex-col gap-1">
            <span class="text-xs text-muted-foreground">Type</span>
            <select
                :class="fieldClass"
                :value="modelValue.type"
                @change="
                    update('type', ($event.target as HTMLSelectElement).value)
                "
            >
                <option value="">All types</option>
                <option
                    v-for="t in options.types"
                    :key="t"
                    :value="t"
                    class="capitalize"
                >
                    {{ t }}
                </option>
            </select>
        </label>

        <label class="flex flex-col gap-1">
            <span class="text-xs text-muted-foreground">Status</span>
            <select
                :class="fieldClass"
                :value="modelValue.status"
                @change="
                    update('status', ($event.target as HTMLSelectElement).value)
                "
            >
                <option value="">All statuses</option>
                <option
                    v-for="s in options.statuses"
                    :key="s"
                    :value="s"
                    class="capitalize"
                >
                    {{ s.replace('_', ' ') }}
                </option>
            </select>
        </label>

        <Button
            v-if="activeCount > 0"
            type="button"
            variant="ghost"
            size="sm"
            @click="emit('reset')"
        >
            <X class="size-4" /> Clear
        </Button>
    </div>
</template>
