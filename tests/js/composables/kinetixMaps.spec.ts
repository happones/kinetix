import { afterEach, describe, expect, it, vi } from 'vitest';
import {
    clearKinetixMaps,
    createKinetixMap,
    kinetixMapDriverAvailable,
    registerKinetixMaps,
} from '@/composables/kinetixMaps';
import type { KinetixMapClientConfig } from '@/composables/kinetixMaps';
import {
    kinetixCircleRing,
    kinetixZoomForRadius,
} from '@/composables/kinetixMapShapes';

const options = {
    center: { latitude: 19.43, longitude: -99.13 },
    zoom: 12,
    label: 'Map',
    color: '#123456',
};

const config = (
    driver: KinetixMapClientConfig['driver'],
    settings: Record<string, unknown> = {},
): KinetixMapClientConfig => ({
    driver,
    settings,
    center: [20, 0],
    zoom: 2,
    pointZoom: 16,
});

type Listener = (...args: any[]) => void;

/** A Leaflet stand-in: records what the adapter asks of it. */
function fakeLeaflet() {
    const events: Record<string, Listener> = {};
    const container = document.createElement('div');
    const map = {
        on: (event: string, listener: Listener) => (events[event] = listener),
        getContainer: () => container,
        setView: vi.fn(),
        getZoom: () => 12,
        invalidateSize: vi.fn(),
        remove: vi.fn(),
        scrollWheelZoom: { enable: vi.fn(), disable: vi.fn() },
    };
    const markerEvents: Record<string, Listener> = {};
    const marker = {
        addTo: () => marker,
        on: (event: string, listener: Listener) =>
            (markerEvents[event] = listener),
        setLatLng: vi.fn(),
        getLatLng: () => ({ lat: 5, lng: 6 }),
        remove: vi.fn(),
        dragging: { enable: vi.fn(), disable: vi.fn() },
    };
    const circle = {
        addTo: () => circle,
        setLatLng: vi.fn(),
        setRadius: vi.fn(),
        remove: vi.fn(),
    };
    const L = {
        map: vi.fn(() => map),
        tileLayer: vi.fn(() => ({ addTo: vi.fn() })),
        divIcon: vi.fn((icon) => icon),
        marker: vi.fn(() => marker),
        circle: vi.fn(() => circle),
    };

    return { L, map, marker, circle, events, markerEvents, container };
}

afterEach(() => {
    clearKinetixMaps();
    document.head.innerHTML = '';
    delete (window as any).google;
});

describe('kinetixMaps', () => {
    it('draws nothing for a driver whose library the app did not register', async () => {
        const element = document.createElement('div');

        expect(kinetixMapDriverAvailable('leaflet')).toBe(false);
        expect(
            await createKinetixMap(element, config('leaflet'), options),
        ).toBeNull();
        expect(
            await createKinetixMap(element, config('google'), options),
        ).toBeNull();
    });

    it('draws nothing when the library fails to load', async () => {
        registerKinetixMaps({
            leaflet: () => Promise.reject(new Error('offline')),
        });

        expect(
            await createKinetixMap(
                document.createElement('div'),
                config('leaflet'),
                options,
            ),
        ).toBeNull();
    });

    it('draws with Leaflet: tiles, the pin, the radius and the events', async () => {
        const fake = fakeLeaflet();
        registerKinetixMaps({ leaflet: async () => ({ default: fake.L }) });

        const view = await createKinetixMap(
            document.createElement('div'),
            config('leaflet', {
                tiles: 'https://tiles.test/{z}/{x}/{y}.png',
                attribution: 'OSM',
                max_zoom: 18,
            }),
            options,
        );

        expect(view).not.toBeNull();
        expect(fake.L.tileLayer).toHaveBeenCalledWith(
            'https://tiles.test/{z}/{x}/{y}.png',
            { attribution: 'OSM', maxZoom: 18 },
        );
        expect(fake.container.getAttribute('aria-label')).toBe('Map');

        view!.setPin({ latitude: 1, longitude: 2 }, true);
        expect(fake.L.marker).toHaveBeenCalledWith(
            [1, 2],
            expect.objectContaining({ draggable: true, keyboard: false }),
        );

        view!.setPin({ latitude: 3, longitude: 4 }, false);
        expect(fake.marker.setLatLng).toHaveBeenCalledWith([3, 4]);
        expect(fake.marker.dragging.disable).toHaveBeenCalled();

        view!.setCircle({ latitude: 3, longitude: 4 }, 250);
        expect(fake.L.circle).toHaveBeenCalledWith(
            [3, 4],
            expect.objectContaining({ radius: 250, color: '#123456' }),
        );

        const clicked = vi.fn();
        const moved = vi.fn();
        view!.onClick(clicked);
        view!.onPinMoved(moved);
        fake.events.click({ latlng: { lat: 7, lng: 8 } });
        fake.markerEvents.dragend();
        expect(clicked).toHaveBeenCalledWith({ latitude: 7, longitude: 8 });
        expect(moved).toHaveBeenCalledWith({ latitude: 5, longitude: 6 });

        // Scroll-zoom only once the map has focus.
        fake.events.focus();
        expect(fake.map.scrollWheelZoom.enable).toHaveBeenCalled();

        view!.setCircle(null, null);
        expect(fake.circle.remove).toHaveBeenCalled();

        view!.destroy();
        expect(fake.map.remove).toHaveBeenCalled();
    });

    it('draws with Mapbox GL: the token, and the radius once the style loads', async () => {
        const events: Record<string, Listener> = {};
        const sources: Record<string, any> = {};
        const markers: any[] = [];

        class Map {
            constructor(public options: Record<string, unknown>) {}
            on(event: string, listener: Listener) {
                events[event] = listener;
            }
            addControl = vi.fn();
            getCanvas = () => document.createElement('canvas');
            jumpTo = vi.fn();
            getZoom = () => 3;
            getSource = (id: string) => sources[id];
            addSource = (id: string, source: any) =>
                (sources[id] = {
                    data: source.data,
                    setData(data: any) {
                        this.data = data;
                    },
                });
            addLayer = vi.fn();
            resize = vi.fn();
            remove = vi.fn();
        }
        class Marker {
            constructor(public options: Record<string, unknown>) {
                markers.push(this);
            }
            setLngLat = vi.fn(() => this);
            addTo = () => this;
            on = vi.fn();
            setDraggable = vi.fn();
            remove = vi.fn();
        }
        const gl = {
            Map,
            Marker,
            NavigationControl: class {},
            accessToken: '',
        };
        registerKinetixMaps({ mapbox: async () => gl });

        const view = await createKinetixMap(
            document.createElement('div'),
            config('mapbox', { token: 'pk.public', style: 'mapbox://x' }),
            options,
        );

        expect(gl.accessToken).toBe('pk.public');

        view!.setPin({ latitude: 1, longitude: 2 }, true);
        expect(markers[0].options).toMatchObject({
            anchor: 'bottom',
            draggable: true,
        });
        expect(markers[0].setLngLat).toHaveBeenCalledWith([2, 1]);

        view!.setCircle({ latitude: 1, longitude: 2 }, 100);
        expect(sources['kinetix-radius']).toBeUndefined();

        events.load();
        const ring =
            sources['kinetix-radius'].data.features[0].geometry.coordinates[0];
        expect(ring).toHaveLength(65);

        view!.setCircle(null, null);
        expect(sources['kinetix-radius'].data.features).toEqual([]);
    });

    it('draws with Google: a classic marker, or an advanced one with a Map ID', async () => {
        const made: string[] = [];
        const listener = { remove: vi.fn() };

        class GoogleMap {
            addListener = vi.fn(() => listener);
            setCenter = vi.fn();
            setZoom = vi.fn();
            constructor(
                public element: HTMLElement,
                public options: Record<string, unknown>,
            ) {}
        }
        class Marker {
            constructor(public options: Record<string, unknown>) {
                made.push('classic');
            }
            addListener = vi.fn(() => listener);
            setMap = vi.fn();
        }
        class AdvancedMarkerElement {
            constructor(public options: Record<string, unknown>) {
                made.push('advanced');
            }
            addListener = vi.fn(() => listener);
        }
        class Circle {
            constructor(public options: Record<string, unknown>) {}
            setMap = vi.fn();
        }

        const maps = {
            importLibrary: async (name: string) =>
                name === 'maps'
                    ? { Map: GoogleMap, Circle }
                    : { Marker, AdvancedMarkerElement },
        };
        registerKinetixMaps({ google: async () => maps });

        const classic = await createKinetixMap(
            document.createElement('div'),
            config('google', { key: 'k' }),
            options,
        );
        classic!.setPin({ latitude: 1, longitude: 2 }, true);

        const advanced = await createKinetixMap(
            document.createElement('div'),
            config('google', { key: 'k', map_id: 'abc' }),
            options,
        );
        advanced!.setPin({ latitude: 1, longitude: 2 }, true);

        expect(made).toEqual(['classic', 'advanced']);

        classic!.destroy();
        expect(listener.remove).toHaveBeenCalled();
    });

    it("loads Google's script with the browser key when the app registered no loader", async () => {
        let script: HTMLScriptElement | null = null;
        const append = vi
            .spyOn(document.head, 'appendChild')
            .mockImplementation((node) => {
                script = node as HTMLScriptElement;

                return node;
            });

        const pending = createKinetixMap(
            document.createElement('div'),
            config('google', { key: 'browser key' }),
            options,
        );

        expect(script!.src).toContain(
            'maps.googleapis.com/maps/api/js?key=browser+key',
        );
        expect(script!.src).toContain('callback=__kinetixGoogleMaps');

        // Google answers with a namespace this test can't draw with.
        (window as any).google = { maps: {} };
        (window as any).__kinetixGoogleMaps();

        expect(await pending).toBeNull();
        expect(kinetixMapDriverAvailable('google', { key: 'k' })).toBe(true);

        append.mockRestore();
    });

    it('draws a radius as a closed ring at that distance', () => {
        const ring = kinetixCircleRing({ latitude: 0, longitude: 0 }, 1000, 8);

        expect(ring).toHaveLength(9);
        expect(ring[0][0]).toBeCloseTo(ring[8][0], 12);
        expect(ring[0][1]).toBeCloseTo(ring[8][1], 12);
        // 1 km north of the equator is ~0.009°.
        expect(ring[0][1]).toBeCloseTo(0.009, 3);
    });
});

describe('kinetixZoomForRadius', () => {
    // Web Mercator ground resolution, written out here on its own.
    const pixels = (
        radius: number,
        latitude: number,
        zoom: number,
        tile = 256,
    ) =>
        (2 * radius) /
        ((40_075_016.686 * Math.cos((latitude * Math.PI) / 180)) /
            (tile * 2 ** zoom));

    it.each([
        [150, 0],
        [5000, 19.43],
        [40_000, 60],
    ])(
        'fits a %d m circle at latitude %d, and no closer',
        (radius, latitude) => {
            const zoom = kinetixZoomForRadius(latitude, radius, 320);

            expect(pixels(radius, latitude, zoom)).toBeLessThanOrEqual(320);
            expect(pixels(radius, latitude, zoom + 1)).toBeGreaterThan(320);
        },
    );

    it('is one zoom further out on 512px tiles', () => {
        expect(kinetixZoomForRadius(19.43, 5000, 320, 512)).toBe(
            kinetixZoomForRadius(19.43, 5000, 320) - 1,
        );
    });

    it('never goes past the whole world', () => {
        expect(kinetixZoomForRadius(0, 50_000_000, 320)).toBe(0);
        expect(kinetixZoomForRadius(0, Infinity, 320)).toBe(0);
    });
});
