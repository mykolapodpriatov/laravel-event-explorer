import { computed } from 'vue';
import type { Ref } from 'vue';
import type { EventDateTime } from '@/types/events';

export type TimeMode = 'event' | 'viewer';

/**
 * Formats an event's UTC epoch either in the event's own local timezone
 * (derived server-side from its coordinates) or in the viewer's browser
 * timezone, with a clear label of which is shown.
 */
export function formatEventTime(
    dt: EventDateTime,
    mode: TimeMode,
): { date: string; time: string; zone: string } {
    if (dt.epoch === null) {
        return { date: 'Date TBA', time: '', zone: '' };
    }

    const d = new Date(dt.epoch * 1000);
    const tz = mode === 'event' ? dt.timezone : undefined;

    const date = new Intl.DateTimeFormat(undefined, {
        weekday: 'short',
        month: 'short',
        day: 'numeric',
        year: 'numeric',
        timeZone: tz,
    }).format(d);

    const time = new Intl.DateTimeFormat(undefined, {
        hour: 'numeric',
        minute: '2-digit',
        timeZone: tz,
    }).format(d);

    let zone: string;

    if (mode === 'event') {
        zone =
            dt.tz_abbr && /[A-Za-z]/.test(dt.tz_abbr)
                ? dt.tz_abbr
                : (dt.timezone?.split('/').pop()?.replace(/_/g, ' ') ??
                  'local');
    } else {
        zone = 'your time';
    }

    return { date, time, zone };
}

export function useEventDateTime(dt: Ref<EventDateTime>, mode: Ref<TimeMode>) {
    return computed(() => formatEventTime(dt.value, mode.value));
}
