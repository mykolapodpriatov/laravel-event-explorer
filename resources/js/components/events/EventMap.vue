<script setup lang="ts">
import 'leaflet/dist/leaflet.css';
import 'leaflet.markercluster/dist/MarkerCluster.css';
import 'leaflet.markercluster/dist/MarkerCluster.Default.css';
import L from 'leaflet';
import 'leaflet.markercluster';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import type { EventFilters, MapPoint } from '@/types/events';

const props = defineProps<{ filters: EventFilters }>();
const emit = defineEmits<{
    select: [string];
    loaded: [{ count: number; capped: boolean }];
}>();

const el = ref<HTMLElement | null>(null);
let map: L.Map | null = null;
let cluster: L.MarkerClusterGroup | null = null;
let fetchTimer: ReturnType<typeof setTimeout> | null = null;

const CATEGORY_COLORS: Record<string, string> = {
    concert: '#db2777',
    conference: '#0891b2',
    meetup: '#65a30d',
    workshop: '#d97706',
    festival: '#f59e0b',
    sports: '#0ea5e9',
    networking: '#7c3aed',
    exhibition: '#c026d3',
};

function markerIcon(category: string): L.DivIcon {
    const color = CATEGORY_COLORS[category] ?? '#6b7280';

    return L.divIcon({
        className: 'event-pin',
        html: `<span style="background:${color}" class="block size-3.5 rounded-full border-2 border-white shadow-md ring-1 ring-black/10"></span>`,
        iconSize: [14, 14],
        iconAnchor: [7, 7],
    });
}

function queryString(): string {
    if (!map) {
        return '';
    }

    const b = map.getBounds();
    const params = new URLSearchParams({
        bbox: [b.getWest(), b.getSouth(), b.getEast(), b.getNorth()]
            .map((n) => n.toFixed(4))
            .join(','),
        limit: '1500',
    });
    (Object.entries(props.filters) as [keyof EventFilters, string][]).forEach(
        ([k, v]) => {
            if (v) {
                params.set(k, v);
            }
        },
    );

    return params.toString();
}

async function refresh() {
    if (!map || !cluster) {
        return;
    }

    const res = await fetch(`/events/map-data?${queryString()}`, {
        headers: { Accept: 'application/json' },
    });
    const payload = await res.json();

    cluster.clearLayers();
    const markers = (payload.data as MapPoint[]).map((p) => {
        const marker = L.marker([p.lat, p.lng], {
            icon: markerIcon(p.category),
        });
        marker.bindTooltip(`${p.title}`, { direction: 'top' });
        marker.on('click', () => emit('select', p.id));

        return marker;
    });
    cluster.addLayers(markers);
    emit('loaded', { count: payload.count, capped: payload.capped });
}

function scheduleRefresh() {
    if (fetchTimer) {
        clearTimeout(fetchTimer);
    }

    fetchTimer = setTimeout(refresh, 300);
}

onMounted(() => {
    if (!el.value) {
        return;
    }

    map = L.map(el.value, { worldCopyJump: true, zoomControl: true }).setView(
        [30, 0],
        2,
    );
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors',
        maxZoom: 19,
    }).addTo(map);

    cluster = L.markerClusterGroup({
        chunkedLoading: true,
        maxClusterRadius: 55,
    });
    map.addLayer(cluster);
    map.on('moveend', scheduleRefresh);
    refresh();
});

onBeforeUnmount(() => {
    if (fetchTimer) {
        clearTimeout(fetchTimer);
    }

    map?.remove();
    map = null;
});

watch(() => props.filters, scheduleRefresh, { deep: true });
</script>

<template>
    <div ref="el" class="size-full" />
</template>
