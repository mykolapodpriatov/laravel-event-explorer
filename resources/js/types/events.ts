export interface EventDateTime {
    epoch: number | null;
    utc_iso?: string;
    local_iso?: string;
    timezone: string;
    tz_abbr?: string;
    offset?: string;
}

export interface EventLocation {
    label: string | null;
    precise: boolean;
    city?: string | null;
    country?: string | null;
}

export interface EventImage {
    url: string;
    alt: string;
}

export interface EventCardData {
    id: string;
    title: string;
    description: string | null;
    category: string;
    status: string;
    latitude: number | null;
    longitude: number | null;
    location: EventLocation;
    datetime: EventDateTime;
    price: { min: number | null; currency: string };
    venue: string | null;
    images: EventImage[];
    url: string;
}

export interface EventDetailData extends EventCardData {
    type: string;
    organizer: string | null;
    capacity: number | null;
    tags: string[];
    ends_at: number | null;
    attendees_count: number;
}

export interface MapPoint {
    id: string;
    lat: number;
    lng: number;
    title: string;
    category: string;
    status: string;
    epoch: number | null;
}

export interface FilterOptions {
    statuses: string[];
    types: string[];
    cities: string[];
    countries: string[];
}

export interface EventFilters {
    status: string;
    type: string;
    from: string;
    to: string;
    city: string;
    country: string;
    search: string;
}

export const emptyFilters = (): EventFilters => ({
    status: '',
    type: '',
    from: '',
    to: '',
    city: '',
    country: '',
    search: '',
});
