/**
 * Maps: which library draws them, and one small interface over all of them.
 *
 * Kinetix ships adapters for Leaflet, Google Maps, Mapbox GL and MapLibre GL,
 * but never imports those libraries itself: the published components can't
 * import a package the app may not have installed (the app's build would
 * fail, and a runtime-only import never resolves a bare name). So the app
 * registers the library of the driver it uses, in its entry file, as a dynamic
 * import its own build resolves and splits into a chunk:
 *
 *     // resources/js/app.ts
 *     import { registerKinetixMaps } from '@/composables/kinetixMaps';
 *
 *     registerKinetixMaps({
 *         leaflet: async () => {
 *             await import('leaflet/dist/leaflet.css');
 *             return import('leaflet');
 *         },
 *     });
 *
 * Google Maps needs no package: without a registered loader Kinetix loads the
 * Maps JavaScript API with the browser key in `kinetix.maps.drivers.google`.
 * A driver with no library shows the field without its map: the coordinates
 * can still be typed.
 */

export type KinetixMapDriverName = 'leaflet' | 'google' | 'mapbox' | 'maplibre';

export interface KinetixLatLng {
    latitude: number;
    longitude: number;
}

/** A loader for a driver's library (its module, or Google's `google.maps`). */
export type KinetixMapLibraryLoader = () => Promise<unknown>;

export type KinetixMapLibraries = Partial<
    Record<KinetixMapDriverName | 'supercluster', KinetixMapLibraryLoader>
>;

/** What the server sends for a map: the driver and its public settings. */
export interface KinetixMapClientConfig {
    driver: KinetixMapDriverName;
    settings: Record<string, unknown>;
    /** Where an empty map opens: [latitude, longitude]. */
    center: [number, number];
    zoom: number;
    /** The zoom a map shows a single point at. */
    pointZoom: number;
}

export interface KinetixMapOptions {
    center: KinetixLatLng;
    zoom: number;
    /** The driver's settings, plus `driver` (its name). */
    settings: Record<string, unknown>;
    /** The map's accessible name. */
    label: string;
    /** The color of the pin and the radius (a CSS color). */
    color: string;
}

/** One map, whatever draws it. */
export interface KinetixMapView {
    setView(center: KinetixLatLng, zoom?: number): void;
    /** Shows the pin at a point (null removes it). */
    setPin(point: KinetixLatLng | null, draggable: boolean): void;
    /** Shows a circle of `radius` meters around a point (null removes it). */
    setCircle(center: KinetixLatLng | null, radius: number | null): void;
    onClick(listener: (point: KinetixLatLng) => void): void;
    /** The pin was dragged and dropped at a point. */
    onPinMoved(listener: (point: KinetixLatLng) => void): void;
    /** The container's size changed (a tab or modal opened). */
    resize(): void;
    destroy(): void;
}

export type KinetixMapAdapter = (
    element: HTMLElement,
    library: unknown,
    options: KinetixMapOptions,
) => Promise<KinetixMapView>;

const libraries: KinetixMapLibraries = {};

/**
 * Registers the libraries the app's maps use. Called once from the app's
 * entry file; a later call adds to (or replaces) earlier entries.
 */
export function registerKinetixMaps(loaders: KinetixMapLibraries): void {
    Object.assign(libraries, loaders);
}

/** For tests: forget every registered library. */
export function clearKinetixMaps(): void {
    for (const key of Object.keys(libraries)) {
        delete libraries[key as keyof KinetixMapLibraries];
    }

    googleScript = null;
}

const ADAPTERS: Record<
    KinetixMapDriverName,
    () => Promise<{ default: KinetixMapAdapter }>
> = {
    leaflet: () => import('./kinetixMapLeaflet'),
    google: () => import('./kinetixMapGoogle'),
    mapbox: () => import('./kinetixMapGl'),
    maplibre: () => import('./kinetixMapGl'),
};

/**
 * Draws a map in `element`. Null when the driver's library isn't registered
 * or fails to load: the caller shows its no-map state.
 */
export async function createKinetixMap(
    element: HTMLElement,
    config: KinetixMapClientConfig,
    options: Omit<KinetixMapOptions, 'settings'>,
): Promise<KinetixMapView | null> {
    try {
        const library = await loadLibrary(config.driver, config.settings);

        if (library === null) {
            return null;
        }

        const adapter = (await ADAPTERS[config.driver]()).default;

        return await adapter(element, library, {
            ...options,
            settings: { ...config.settings, driver: config.driver },
        });
    } catch {
        return null;
    }
}

/** Whether the app registered a library for `driver` (Google needs none). */
export function kinetixMapDriverAvailable(
    driver: KinetixMapDriverName,
    settings: Record<string, unknown> = {},
): boolean {
    if (libraries[driver]) {
        return true;
    }

    return driver === 'google' && typeof settings.key === 'string';
}

async function loadLibrary(
    driver: KinetixMapDriverName,
    settings: Record<string, unknown>,
): Promise<unknown> {
    const loader = libraries[driver];

    if (loader) {
        return loader();
    }

    if (driver === 'google' && typeof settings.key === 'string') {
        return loadGoogleMaps(settings.key);
    }

    return null;
}

let googleScript: Promise<unknown> | null = null;

/**
 * Google's Maps JavaScript API, loaded once per page with the browser key
 * (restrict it to your domains in Google Cloud: it is public by design).
 */
function loadGoogleMaps(key: string): Promise<unknown> {
    const win = window as unknown as {
        google?: { maps?: unknown };
        __kinetixGoogleMaps?: () => void;
    };

    if (win.google?.maps) {
        return Promise.resolve(win.google.maps);
    }

    googleScript ??= new Promise((resolve, reject) => {
        const params = new URLSearchParams({
            key,
            v: 'weekly',
            loading: 'async',
            libraries: 'marker',
            callback: '__kinetixGoogleMaps',
        });
        const script = document.createElement('script');

        win.__kinetixGoogleMaps = () => resolve(win.google?.maps ?? null);
        script.src = `https://maps.googleapis.com/maps/api/js?${params.toString()}`;
        script.async = true;
        script.onerror = () => {
            googleScript = null;
            script.remove();
            reject(new Error('Google Maps failed to load.'));
        };

        document.head.appendChild(script);
    });

    return googleScript;
}
