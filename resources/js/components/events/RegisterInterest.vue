<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Check } from '@lucide/vue';
import { ref } from 'vue';
import { toast } from 'vue-sonner';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

const props = defineProps<{ eventId: string; compact?: boolean }>();

const open = ref(false);
const done = ref(false);

const form = useForm({
    name: '',
    email: '',
    status: 'attending',
    website: '', // honeypot
});

function submit() {
    form.post(`/events/${props.eventId}/attendees`, {
        preserveScroll: true,
        onSuccess: () => {
            done.value = true;
            open.value = false;
            form.reset('name', 'email');
            toast.success(
                "You're on the list — check your inbox for a confirmation.",
            );
        },
        onError: () => toast.error('Please check the form and try again.'),
    });
}
</script>

<template>
    <div>
        <div
            v-if="done"
            class="flex items-center gap-2 text-sm font-medium text-emerald-600 dark:text-emerald-400"
        >
            <Check class="size-4" /> You're registered
        </div>

        <Button
            v-else-if="!open"
            type="button"
            :size="compact ? 'sm' : 'default'"
            @click.prevent.stop="open = true"
        >
            Register interest
        </Button>

        <form v-else class="flex flex-col gap-2" @submit.prevent="submit">
            <Input
                v-model="form.name"
                placeholder="Your name"
                autocomplete="name"
                :aria-invalid="!!form.errors.name"
            />
            <p v-if="form.errors.name" class="text-xs text-destructive">
                {{ form.errors.name }}
            </p>

            <Input
                v-model="form.email"
                type="email"
                placeholder="you@example.com"
                autocomplete="email"
                :aria-invalid="!!form.errors.email"
            />
            <p v-if="form.errors.email" class="text-xs text-destructive">
                {{ form.errors.email }}
            </p>

            <!-- Honeypot: hidden from real users -->
            <input
                v-model="form.website"
                type="text"
                tabindex="-1"
                autocomplete="off"
                class="hidden"
                aria-hidden="true"
            />

            <div class="flex gap-2">
                <Button type="submit" size="sm" :disabled="form.processing"
                    >Confirm</Button
                >
                <Button
                    type="button"
                    size="sm"
                    variant="ghost"
                    @click.prevent.stop="open = false"
                    >Cancel</Button
                >
            </div>
        </form>
    </div>
</template>
