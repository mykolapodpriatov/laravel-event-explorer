<script setup lang="ts">
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import { ref } from 'vue';
import type { EventImage } from '@/types/events';

const props = defineProps<{ images: EventImage[]; aspect?: string }>();

const index = ref(0);

function go(delta: number) {
    const n = props.images.length;
    index.value = (index.value + delta + n) % n;
}
</script>

<template>
    <div
        :class="[
            'group relative overflow-hidden bg-muted',
            aspect ?? 'aspect-[16/10]',
        ]"
    >
        <Transition name="fade" mode="out-in">
            <img
                :key="index"
                :src="images[index]?.url"
                :alt="images[index]?.alt"
                loading="lazy"
                class="size-full object-cover"
            />
        </Transition>

        <template v-if="images.length > 1">
            <button
                type="button"
                aria-label="Previous image"
                class="absolute top-1/2 left-2 -translate-y-1/2 rounded-full bg-black/40 p-1 text-white opacity-0 transition group-hover:opacity-100 hover:bg-black/60"
                @click.prevent.stop="go(-1)"
            >
                <ChevronLeft class="size-4" />
            </button>
            <button
                type="button"
                aria-label="Next image"
                class="absolute top-1/2 right-2 -translate-y-1/2 rounded-full bg-black/40 p-1 text-white opacity-0 transition group-hover:opacity-100 hover:bg-black/60"
                @click.prevent.stop="go(1)"
            >
                <ChevronRight class="size-4" />
            </button>
            <div
                class="absolute bottom-2 left-1/2 flex -translate-x-1/2 gap-1.5"
            >
                <span
                    v-for="(img, i) in images"
                    :key="i"
                    :class="[
                        'size-1.5 rounded-full transition',
                        i === index ? 'bg-white' : 'bg-white/50',
                    ]"
                />
            </div>
        </template>
    </div>
</template>

<style scoped>
.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.25s ease;
}
.fade-enter-from,
.fade-leave-to {
    opacity: 0;
}
</style>
