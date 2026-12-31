<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { LocateFixed, MapPin, Search, X } from '@lucide/vue';
import { computed, ref, useId, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import type { KinetixLatLng } from '@/composables/kinetixMaps';
import { kinetixZoomForRadius } from '@/composables/kinetixMapShapes';
import { useKinetixAnnounce } from '@/composables/useKinetixAnnounce';
import { kinetixRoutePrefix } from '@/composables/useKinetixHttp';
import {
    searchKinetixPlaces,
    useKinetixMap,
} from '@/composables/useKinetixMap';
import { useKinetixRegion } from '@/composables/useKinetixRegion';
import { inputClass } from '@/composables/useKinetixShadcnVariants';
import type {
    KinetixGeoPoint,
    KinetixMapFieldConfig,
    KinetixPlace,
} from '@/types/kinetix';
import KinetixAlert from './KinetixAlert.vue';
import KinetixButton from './KinetixButton.vue';
import KinetixLabel from './KinetixLabel.vue';

/**
 * A point on a map, with an optional radius around it: search an address,
 * use the device's location, click or drag the pin, or type the
 * coordinates. A device that only knows roughly where it is places the pin
 * too, seen from as far as it may be off and with a notice until it moves.
 * The coordinate inputs are always there, so the field works by
 * keyboard and screen reader, and without a map when the app registered no
 * library for its driver.
 *
 * `value` is `{ latitude, longitude, radius }`, or null for no point.
 */
defineOptions({ inheritAttrs: false });

const props = withDefaults(
    defineProps<{
        value?: KinetixGeoPoint | null;
        /** The field's map settings (null: Leaflet, no search, no radius). */
        config?: KinetixMapFieldConfig | null;
        /** The id the field's label points to. */
        id?: string;
        disabled?: boolean;
        /** The form's values, read by "Locate from the address". */
        values?: Record<string, unknown>;
    }>(),
    {
        value: null,
        config: null,
        id: undefined,
        disabled: false,
        values: () => ({}),
    },
);

const emit = defineEmits<{
    (e: 'update:value', value: KinetixGeoPoint | null): void;
}>();

/** A field rendered without its settings still takes coordinates. */
const FALLBACK_CONFIG: KinetixMapFieldConfig = {
    driver: 'leaflet',
    settings: {},
    center: [20, 0],
    zoom: 2,
    pointZoom: 16,
    height: 320,
    geocodeToken: null,
    searchable: false,
    geocodeFrom: [],
    myLocation: false,
    radius: null,
};

const mapConfig = computed(() => props.config ?? FALLBACK_CONFIG);

const { t } = useI18n();
const { announce } = useKinetixAnnounce();
const { formatNumber } = useKinetixRegion();
const page = usePage();
const uid = useId();

const searchId = computed(() =>
    mapConfig.value.searchable
        ? (props.id ?? `${uid}-search`)
        : `${uid}-search`,
);
const latitudeId = computed(() =>
    mapConfig.value.searchable ? `${uid}-lat` : (props.id ?? `${uid}-lat`),
);
const longitudeId = `${uid}-lng`;
const radiusId = `${uid}-radius`;
const resultsId = `${uid}-results`;

const mapElement = ref<HTMLElement | null>(null);

const point = computed<KinetixLatLng | null>(() =>
    props.value &&
    Number.isFinite(props.value.latitude) &&
    Number.isFinite(props.value.longitude)
        ? { latitude: props.value.latitude, longitude: props.value.longitude }
        : null,
);

const { status, view } = useKinetixMap(mapElement, () => mapConfig.value, {
    center: () =>
        point.value ?? {
            latitude: mapConfig.value.center[0],
            longitude: mapConfig.value.center[1],
        },
    zoom: () =>
        point.value ? mapConfig.value.pointZoom : mapConfig.value.zoom,
    label: t('kinetix.map_region'),
});

/** The radius a new point gets: the current one, else the field's default. */
const radiusFor = (): number | null =>
    mapConfig.value.radius
        ? (props.value?.radius ?? mapConfig.value.radius.default ?? null)
        : null;

function place(
    at: KinetixLatLng,
    options: { zoom?: boolean | number; announce?: boolean } = {},
): KinetixGeoPoint {
    const next: KinetixGeoPoint = {
        latitude: round(at.latitude),
        longitude: round(at.longitude),
        radius: radiusFor(),
    };

    emit('update:value', next);

    if (options.zoom !== undefined && options.zoom !== false) {
        view.value?.setView(
            next,
            options.zoom === true ? mapConfig.value.pointZoom : options.zoom,
        );
    }

    if (options.announce) {
        announce(
            t('kinetix.map_pin_set', {
                latitude: next.latitude,
                longitude: next.longitude,
            }),
        );
    }

    return next;
}

const round = (value: number): number => Math.round(value * 1e7) / 1e7;

// The map follows the value, whatever changed it.
watch(
    [view, point, () => props.value?.radius, () => props.disabled],
    ([map, at, radius, disabled]) => {
        if (!map) {
            return;
        }

        map.setPin(at, !disabled);
        map.setCircle(at, mapConfig.value.radius ? (radius ?? null) : null);
    },
    { immediate: true },
);

watch(
    view,
    (map) => {
        if (!map) {
            return;
        }

        map.onClick((at) => {
            if (!props.disabled) {
                place(at, { announce: true });
            }
        });
        map.onPinMoved((at) => place(at, { announce: true }));
    },
    { immediate: true },
);

// ── Typed coordinates ─────────────────────────────────────────────────────

const draftLatitude = ref('');
const draftLongitude = ref('');

watch(
    point,
    (at) => {
        draftLatitude.value = at ? String(at.latitude) : '';
        draftLongitude.value = at ? String(at.longitude) : '';
    },
    { immediate: true },
);

/**
 * Both coordinates typed and in range place the pin; both cleared remove
 * it. Anything in between waits for the other one.
 */
function commitCoordinates(): void {
    const latitude = draftLatitude.value.trim();
    const longitude = draftLongitude.value.trim();

    if (latitude === '' && longitude === '') {
        if (props.value !== null) {
            emit('update:value', null);
        }

        return;
    }

    const lat = Number(latitude);
    const lng = Number(longitude);

    if (
        latitude === '' ||
        longitude === '' ||
        !Number.isFinite(lat) ||
        !Number.isFinite(lng) ||
        Math.abs(lat) > 90 ||
        Math.abs(lng) > 180
    ) {
        return;
    }

    if (lat === point.value?.latitude && lng === point.value?.longitude) {
        return;
    }

    place({ latitude: lat, longitude: lng }, { zoom: true });
}

function commitRadius(event: Event): void {
    const radius = Number((event.target as HTMLInputElement).value);

    if (!props.value || !mapConfig.value.radius || !Number.isFinite(radius)) {
        return;
    }

    const { min, max } = mapConfig.value.radius;

    emit('update:value', {
        ...props.value,
        radius: Math.min(max, Math.max(min, radius)),
    });
}

function clear(): void {
    emit('update:value', null);
    results.value = [];
}

// ── Address search ────────────────────────────────────────────────────────

const query = ref('');
const searching = ref(false);
const results = ref<KinetixPlace[]>([]);
const searchMessage = ref<string | null>(null);

async function runSearch(text: string, placeBest: boolean): Promise<void> {
    const token = mapConfig.value.geocodeToken;

    if (!token || text.trim().length < 3) {
        return;
    }

    searching.value = true;
    searchMessage.value = null;

    try {
        results.value = await searchKinetixPlaces(
            kinetixRoutePrefix(page),
            token,
            text.trim(),
        );

        if (results.value.length === 0) {
            searchMessage.value = t('kinetix.map_no_results');
        } else if (placeBest) {
            choose(results.value[0]);
        }
    } catch {
        results.value = [];
        searchMessage.value = t('kinetix.map_search_failed');
    } finally {
        searching.value = false;
    }
}

function search(): void {
    void runSearch(query.value, false);
}

function choose(found: KinetixPlace): void {
    place(found, { zoom: true });
    announce(found.label);
}

/**
 * The address the form holds in the fields `geocodeFrom` names: text as it
 * is, an address picker's parts in order (its ids skipped).
 */
const addressText = computed<string>(() =>
    mapConfig.value.geocodeFrom
        .map((name) => props.values[name])
        .flatMap((value) => {
            if (typeof value === 'string' || typeof value === 'number') {
                return [String(value)];
            }

            if (value && typeof value === 'object') {
                return Object.entries(value as Record<string, unknown>)
                    .filter(
                        ([key, part]) =>
                            !key.endsWith('Id') &&
                            (typeof part === 'string' ||
                                typeof part === 'number'),
                    )
                    .map(([, part]) => String(part));
            }

            return [];
        })
        .map((part) => part.trim())
        .filter((part) => part !== '')
        .join(', '),
);

function locateFromAddress(): void {
    if (addressText.value === '') {
        searchMessage.value = t('kinetix.map_address_empty');

        return;
    }

    void runSearch(addressText.value, true);
}

// ── Device location ───────────────────────────────────────────────────────

const canLocate = computed(
    () =>
        mapConfig.value.myLocation &&
        typeof navigator !== 'undefined' &&
        'geolocation' in navigator,
);
const locating = ref(false);

/** The pin a device placed without knowing exactly where it is. */
const approximate = ref<{ at: KinetixLatLng; accuracy: number } | null>(null);

// Moved, typed over, searched, removed or replaced: no longer that pin.
watch(point, (at) => {
    if (
        approximate.value &&
        (at?.latitude !== approximate.value.at.latitude ||
            at.longitude !== approximate.value.at.longitude)
    ) {
        approximate.value = null;
    }
});

/** How far off it may be, as a person says it: "350 m", "5 km". */
const margin = computed(() => {
    const meters = Number((approximate.value?.accuracy ?? 0).toPrecision(2));
    const far = meters >= 1000;

    return formatNumber(far ? meters / 1000 : meters, {
        style: 'unit',
        unit: far ? 'kilometer' : 'meter',
        unitDisplay: 'short',
        maximumFractionDigits: 1,
    });
});
const approximateTitle = computed(() =>
    t('kinetix.map_location_approximate', { margin: margin.value }),
);
const approximateHint = computed(() => {
    if (status.value === 'unavailable') {
        return t('kinetix.map_check_coordinates');
    }

    return t(
        mapConfig.value.searchable
            ? 'kinetix.map_move_pin_or_search'
            : 'kinetix.map_move_pin',
    );
});

/** Far enough to see everywhere the device may be, never closer than a pin. */
function zoomForAccuracy(latitude: number, accuracy: number): number {
    const { driver, height, pointZoom } = mapConfig.value;

    return Math.min(
        pointZoom,
        kinetixZoomForRadius(
            latitude,
            accuracy,
            Math.min(mapElement.value?.clientWidth || height, height),
            driver === 'mapbox' || driver === 'maplibre' ? 512 : 256,
        ),
    );
}

function placeDevice({
    latitude,
    longitude,
    accuracy,
}: GeolocationCoordinates) {
    const limit = mapConfig.value.preciseWithin ?? null;
    const at = { latitude, longitude };

    if (limit === null || !Number.isFinite(accuracy) || accuracy <= limit) {
        approximate.value = null;
        place(at, { zoom: true, announce: true });

        return;
    }

    const placed = place(at, { zoom: zoomForAccuracy(latitude, accuracy) });

    approximate.value = { at: placed, accuracy };
    announce(`${approximateTitle.value} ${approximateHint.value}`);
}

function locate(): void {
    locating.value = true;
    searchMessage.value = null;

    navigator.geolocation.getCurrentPosition(
        (position) => {
            locating.value = false;
            placeDevice(position.coords);
        },
        () => {
            locating.value = false;
            searchMessage.value = t('kinetix.map_location_unavailable');
        },
        { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 },
    );
}
</script>

<template>
    <div class="space-y-3" data-kinetix-map-picker>
        <div v-if="mapConfig.searchable" class="space-y-2">
            <KinetixLabel :for="searchId" class="sr-only">
                {{ t('kinetix.map_search_label') }}
            </KinetixLabel>
            <div class="gap-2 flex">
                <input
                    :id="searchId"
                    v-model="query"
                    type="search"
                    autocomplete="off"
                    :class="inputClass"
                    :placeholder="t('kinetix.map_search_placeholder')"
                    :disabled="disabled"
                    :aria-controls="results.length ? resultsId : undefined"
                    v-bind="$attrs"
                    @keydown.enter.prevent="search"
                />
                <KinetixButton
                    variant="outline"
                    :loading="searching"
                    :disabled="disabled || query.trim().length < 3"
                    @click="search"
                >
                    <Search class="size-4" aria-hidden="true" />
                    {{ t('kinetix.map_search') }}
                </KinetixButton>
            </div>
        </div>

        <ul
            v-if="results.length"
            :id="resultsId"
            :aria-label="t('kinetix.map_results')"
            class="divide-y divide-border rounded-md border border-border"
        >
            <li v-for="(found, index) in results" :key="index">
                <button
                    type="button"
                    class="px-3 py-2 text-sm min-h-6 w-full text-left [overflow-wrap:anywhere] hover:bg-accent focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    :disabled="disabled"
                    @click="choose(found)"
                >
                    {{ found.label }}
                </button>
            </li>
        </ul>

        <p
            v-if="searchMessage"
            role="status"
            class="text-xs text-muted-foreground"
        >
            {{ searchMessage }}
        </p>

        <div
            v-if="canLocate || mapConfig.geocodeFrom.length || value"
            class="gap-2 flex flex-wrap"
        >
            <KinetixButton
                v-if="canLocate"
                variant="outline"
                size="sm"
                :loading="locating"
                :disabled="disabled"
                @click="locate"
            >
                <LocateFixed class="size-4" aria-hidden="true" />
                {{ t('kinetix.map_use_my_location') }}
            </KinetixButton>
            <KinetixButton
                v-if="mapConfig.geocodeFrom.length"
                variant="outline"
                size="sm"
                :loading="searching"
                :disabled="disabled"
                @click="locateFromAddress"
            >
                <MapPin class="size-4" aria-hidden="true" />
                {{ t('kinetix.map_locate_from_address') }}
            </KinetixButton>
            <KinetixButton
                v-if="value"
                variant="ghost"
                size="sm"
                :disabled="disabled"
                @click="clear"
            >
                <X class="size-4" aria-hidden="true" />
                {{ t('kinetix.map_clear') }}
            </KinetixButton>
        </div>

        <!-- Announced when it appears, so it carries no live role of its own. -->
        <KinetixAlert
            v-if="approximate"
            color="warning"
            role="none"
            :title="approximateTitle"
            :description="approximateHint"
        />

        <!-- `isolate`: map libraries stack their panes and controls up to
             z-index 1000 (Leaflet), above the Kinetix popover (120) and modal
             (100) layers. A stacking context keeps those numbers inside the
             map, so a select or dialog opened over it stays on top. -->
        <div
            class="relative isolate overflow-hidden rounded-md border border-border bg-muted"
            :style="{ height: `${mapConfig.height}px` }"
        >
            <div ref="mapElement" class="size-full" data-kinetix-map />
            <div
                v-if="status === 'loading'"
                class="inset-0 animate-pulse absolute bg-muted"
                role="status"
            >
                <span class="sr-only">{{ t('kinetix.map_loading') }}</span>
            </div>
            <p
                v-else-if="status === 'unavailable'"
                class="inset-0 p-4 text-sm absolute flex items-center justify-center text-center text-muted-foreground"
            >
                {{ t('kinetix.map_unavailable') }}
            </p>
        </div>

        <div
            class="gap-3 grid grid-cols-1"
            :class="mapConfig.radius ? 'sm:grid-cols-3' : 'sm:grid-cols-2'"
        >
            <div class="space-y-1">
                <KinetixLabel :for="latitudeId">
                    {{ t('kinetix.map_latitude') }}
                </KinetixLabel>
                <input
                    :id="latitudeId"
                    v-model="draftLatitude"
                    type="text"
                    inputmode="decimal"
                    autocomplete="off"
                    :class="inputClass"
                    :disabled="disabled"
                    v-bind="mapConfig.searchable ? {} : $attrs"
                    @change="commitCoordinates"
                />
            </div>
            <div class="space-y-1">
                <KinetixLabel :for="longitudeId">
                    {{ t('kinetix.map_longitude') }}
                </KinetixLabel>
                <input
                    :id="longitudeId"
                    v-model="draftLongitude"
                    type="text"
                    inputmode="decimal"
                    autocomplete="off"
                    :class="inputClass"
                    :disabled="disabled"
                    @change="commitCoordinates"
                />
            </div>
            <div v-if="mapConfig.radius" class="space-y-1">
                <KinetixLabel :for="radiusId">
                    {{ t('kinetix.map_radius') }}
                    <span class="sr-only">({{ t('kinetix.map_meters') }})</span>
                </KinetixLabel>
                <div class="relative">
                    <input
                        :id="radiusId"
                        type="number"
                        inputmode="numeric"
                        :class="[inputClass, 'pr-8']"
                        :min="mapConfig.radius.min"
                        :max="mapConfig.radius.max"
                        :step="mapConfig.radius.step"
                        :value="value?.radius ?? ''"
                        :disabled="disabled || !value"
                        @change="commitRadius"
                    />
                    <span
                        class="right-3 text-sm inset-y-0 pointer-events-none absolute flex items-center text-muted-foreground"
                        aria-hidden="true"
                    >
                        {{ t('kinetix.map_meters') }}
                    </span>
                </div>
            </div>
        </div>
    </div>
</template>
