import { flushPromises, mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { createI18n } from 'vue-i18n';

vi.mock('@inertiajs/vue3', () => ({ usePage: () => ({ props: {} }) }));
const fetchMock = vi.fn();
vi.mock('@/composables/useKinetixHttp', () => ({
    kinetixFetch: (...args: unknown[]) => fetchMock(...args),
    kinetixRoutePrefix: () => '_kinetix',
}));

type Point = { latitude: number; longitude: number };

/** A map that records what it was told and lets a test click it. */
const fakeMap = () => {
    const clicks: ((point: Point) => void)[] = [];
    const drags: ((point: Point) => void)[] = [];

    return {
        setView: vi.fn(),
        setPin: vi.fn(),
        setCircle: vi.fn(),
        onClick: (listener: (point: Point) => void) => clicks.push(listener),
        onPinMoved: (listener: (point: Point) => void) => drags.push(listener),
        resize: vi.fn(),
        destroy: vi.fn(),
        click: (point: Point) => clicks.forEach((listener) => listener(point)),
        drag: (point: Point) => drags.forEach((listener) => listener(point)),
    };
};

let map: ReturnType<typeof fakeMap> | null = null;
vi.mock('@/composables/kinetixMaps', () => ({
    createKinetixMap: async () => map,
}));

import KinetixMapPicker from '@/components/KinetixMapPicker.vue';

const i18n = createI18n({
    legacy: false,
    locale: 'en',
    missingWarn: false,
    fallbackWarn: false,
    messages: {
        en: {
            kinetix: {
                map_search: 'Search',
                map_no_results: 'No places found.',
                map_search_failed: 'Search unavailable.',
                map_address_empty: 'Fill in the address first.',
                map_unavailable: "The map can't be shown.",
                map_pin_set: 'Pin at {latitude}, {longitude}',
                map_location_unavailable: 'No location.',
                map_location_approximate: 'Approximate (±{margin}).',
                map_move_pin: 'Drag the pin.',
                map_move_pin_or_search: 'Drag the pin or search.',
                map_check_coordinates: 'Check the coordinates.',
                map_latitude: 'Latitude',
                map_longitude: 'Longitude',
                map_radius: 'Radius',
            },
        },
    },
});

const config = (overrides: Record<string, unknown> = {}) => ({
    driver: 'leaflet',
    settings: {},
    center: [20, 0],
    zoom: 2,
    pointZoom: 16,
    height: 320,
    geocodeToken: 'tok',
    searchable: true,
    geocodeFrom: [],
    myLocation: false,
    radius: { min: 10, max: 5000, step: 1, default: 150 },
    ...overrides,
});

const mountPicker = async (props: Record<string, unknown> = {}) => {
    const wrapper = mount(KinetixMapPicker, {
        props: { config: config(), value: null, ...props },
        global: { plugins: [i18n] },
        attachTo: document.body,
    });
    await flushPromises();

    return wrapper;
};

const emitted = (wrapper: Awaited<ReturnType<typeof mountPicker>>) =>
    wrapper.emitted('update:value')?.map(([value]) => value) ?? [];

beforeEach(() => {
    map = fakeMap();
    fetchMock.mockReset();
});

afterEach(() => {
    document.body.innerHTML = '';
});

describe('KinetixMapPicker', () => {
    it('keeps the map library z-indexes inside its own stacking context', async () => {
        await mountPicker();

        // Leaflet's panes and controls use z-index 400-1000; without a
        // stacking context they rise above selects and dialogs opened over
        // the map (popover 120, modal 100).
        const frame = document.querySelector('[data-kinetix-map]')
            ?.parentElement as HTMLElement;

        expect(frame.classList).toContain('isolate');
    });

    it('places the pin where the map is clicked, with the default radius', async () => {
        const wrapper = await mountPicker();

        map!.click({ latitude: 19.43260771234, longitude: -99.1332 });

        expect(emitted(wrapper)).toEqual([
            { latitude: 19.4326077, longitude: -99.1332, radius: 150 },
        ]);
    });

    it('draws the value: the pin, draggable, and its radius', async () => {
        await mountPicker({
            value: { latitude: 1, longitude: 2, radius: 300 },
        });

        expect(map!.setPin).toHaveBeenLastCalledWith(
            { latitude: 1, longitude: 2 },
            true,
        );
        expect(map!.setCircle).toHaveBeenLastCalledWith(
            { latitude: 1, longitude: 2 },
            300,
        );
    });

    it('keeps the radius when the pin is dragged', async () => {
        const wrapper = await mountPicker({
            value: { latitude: 1, longitude: 2, radius: 300 },
        });

        map!.drag({ latitude: 3, longitude: 4 });

        expect(emitted(wrapper)).toEqual([
            { latitude: 3, longitude: 4, radius: 300 },
        ]);
    });

    it('ignores clicks while disabled and locks the pin', async () => {
        const wrapper = await mountPicker({
            disabled: true,
            value: { latitude: 1, longitude: 2, radius: null },
        });

        map!.click({ latitude: 5, longitude: 6 });

        expect(emitted(wrapper)).toEqual([]);
        expect(map!.setPin).toHaveBeenLastCalledWith(
            { latitude: 1, longitude: 2 },
            false,
        );
    });

    it('takes typed coordinates once both are valid, and clears on both empty', async () => {
        const wrapper = await mountPicker({
            value: { latitude: 1, longitude: 2, radius: 150 },
        });
        const [latitude, longitude] = wrapper.findAll(
            'input[inputmode="decimal"]',
        );

        await latitude.setValue('91');
        expect(emitted(wrapper)).toEqual([]);

        await latitude.setValue('19.5');
        expect(emitted(wrapper)).toEqual([
            { latitude: 19.5, longitude: 2, radius: 150 },
        ]);
        expect(map!.setView).toHaveBeenLastCalledWith(
            { latitude: 19.5, longitude: 2, radius: 150 },
            16,
        );

        await latitude.setValue('');
        await longitude.setValue('');
        expect(emitted(wrapper).at(-1)).toBeNull();
    });

    it('keeps the radius within its bounds', async () => {
        const wrapper = await mountPicker({
            value: { latitude: 1, longitude: 2, radius: 150 },
        });
        const radius = wrapper.get('input[type="number"]');

        await radius.setValue('9000');

        expect(emitted(wrapper)).toEqual([
            { latitude: 1, longitude: 2, radius: 5000 },
        ]);
    });

    it('searches on request, lists the places and places the chosen one', async () => {
        fetchMock.mockResolvedValue({
            results: [
                { label: 'Zócalo', latitude: 19.4326, longitude: -99.1332 },
                { label: 'Zócalo 2', latitude: 19.5, longitude: -99.2 },
            ],
        });
        const wrapper = await mountPicker();

        await wrapper.get('input[type="search"]').setValue('Zócalo');
        expect(fetchMock).not.toHaveBeenCalled();

        await wrapper.get('input[type="search"]').trigger('keydown', {
            key: 'Enter',
        });
        await flushPromises();

        expect(fetchMock).toHaveBeenCalledWith(
            '/_kinetix/forms/geocode?token=tok&q=Z%C3%B3calo',
        );

        const places = wrapper.findAll('ul button');
        expect(places.map((place) => place.text())).toEqual([
            'Zócalo',
            'Zócalo 2',
        ]);

        await places[1].trigger('click');
        expect(emitted(wrapper)).toEqual([
            { latitude: 19.5, longitude: -99.2, radius: 150 },
        ]);
    });

    it('says when nothing was found or the search failed', async () => {
        fetchMock.mockResolvedValueOnce({ results: [] });
        const wrapper = await mountPicker();
        const input = wrapper.get('input[type="search"]');

        await input.setValue('Nowhere');
        await input.trigger('keydown', { key: 'Enter' });
        await flushPromises();
        expect(wrapper.get('[role="status"]').text()).toBe('No places found.');

        fetchMock.mockRejectedValueOnce(new Error('502'));
        await input.trigger('keydown', { key: 'Enter' });
        await flushPromises();
        expect(wrapper.get('[role="status"]').text()).toBe(
            'Search unavailable.',
        );
    });

    it("locates the form's address and places the best match", async () => {
        fetchMock.mockResolvedValue({
            results: [
                { label: 'Av. 1, CDMX', latitude: 19.4, longitude: -99.1 },
            ],
        });
        const wrapper = await mountPicker({
            config: config({ geocodeFrom: ['address', 'reference'] }),
            values: {
                address: {
                    line1: 'Av. 1',
                    cityId: '9',
                    city: 'CDMX',
                    line2: '',
                },
                reference: 'Near the park',
            },
        });

        const locate = wrapper
            .findAll('button')
            .find((button) => button.text().includes('locate_from_address'));
        await locate!.trigger('click');
        await flushPromises();

        expect(fetchMock.mock.calls[0][0]).toContain(
            `q=${encodeURIComponent('Av. 1, CDMX, Near the park').replace(/%20/g, '+')}`,
        );
        expect(emitted(wrapper)).toEqual([
            { latitude: 19.4, longitude: -99.1, radius: 150 },
        ]);
    });

    it('asks for the address before locating it', async () => {
        const wrapper = await mountPicker({
            config: config({ geocodeFrom: ['address'] }),
            values: { address: null },
        });

        const locate = wrapper
            .findAll('button')
            .find((button) => button.text().includes('locate_from_address'));
        await locate!.trigger('click');

        expect(fetchMock).not.toHaveBeenCalled();
        expect(wrapper.get('[role="status"]').text()).toBe(
            'Fill in the address first.',
        );
    });

    it("uses the device's location", async () => {
        const getCurrentPosition = vi.fn((success: PositionCallback) =>
            success({
                coords: { latitude: 10, longitude: 20 },
            } as GeolocationPosition),
        );
        vi.stubGlobal('navigator', {
            ...navigator,
            geolocation: { getCurrentPosition },
        });

        const wrapper = await mountPicker({
            config: config({ myLocation: true, searchable: false }),
        });
        const button = wrapper
            .findAll('button')
            .find((candidate) => candidate.text().includes('use_my_location'));
        await button!.trigger('click');

        expect(emitted(wrapper)).toEqual([
            { latitude: 10, longitude: 20, radius: 150 },
        ]);

        vi.unstubAllGlobals();
    });

    describe('when the device only knows roughly where it is', () => {
        const locate = async (
            accuracy: number,
            overrides: Record<string, unknown> = {},
        ) => {
            vi.stubGlobal('navigator', {
                ...navigator,
                geolocation: {
                    getCurrentPosition: (success: PositionCallback) =>
                        success({
                            coords: {
                                latitude: 19.43,
                                longitude: -99.13,
                                accuracy,
                            },
                        } as GeolocationPosition),
                },
            });

            const wrapper = await mountPicker({
                config: config({
                    myLocation: true,
                    preciseWithin: 100,
                    ...overrides,
                }),
                'onUpdate:value': (value: unknown) =>
                    wrapper.setProps({ value }),
            });
            await wrapper
                .findAll('button')
                .find((button) => button.text().includes('use_my_location'))!
                .trigger('click');
            await flushPromises();

            return wrapper;
        };
        const notice = (wrapper: Awaited<ReturnType<typeof locate>>) =>
            wrapper.find('[data-slot="kinetix-alert"]');
        const zoom = () => map!.setView.mock.lastCall?.[1] as number;

        afterEach(() => vi.unstubAllGlobals());

        it('places the pin from further away and says how far off it may be', async () => {
            const wrapper = await locate(5000);

            expect(emitted(wrapper)).toEqual([
                { latitude: 19.43, longitude: -99.13, radius: 150 },
            ]);
            expect(notice(wrapper).text()).toContain('Approximate (±5 km).');
            expect(notice(wrapper).text()).toContain('Drag the pin or search.');
            expect(zoom()).toBeLessThan(13);
            expect(zoom()).toBeGreaterThan(9);
        });

        it('announces the notice once, through the shared region', async () => {
            const wrapper = await locate(5000);
            await new Promise((resolve) => requestAnimationFrame(resolve));

            expect(
                document.getElementById('kinetix-live-region')?.textContent,
            ).toBe('Approximate (±5 km). Drag the pin or search.');
            expect(notice(wrapper).find('[role="status"]').exists()).toBe(
                false,
            );
        });

        it.each([
            [347, '350 m'],
            [999, '1 km'],
            [1480, '1.5 km'],
            [26_300, '26 km'],
        ])('writes %d m as ±%s', async (accuracy, text) => {
            expect(notice(await locate(accuracy)).text()).toContain(
                `(±${text})`,
            );
        });

        it('keeps the notice until the pin moves', async () => {
            const wrapper = await locate(5000);

            await wrapper.get('input[type="number"]').setValue('300');
            expect(notice(wrapper).exists()).toBe(true);

            map!.drag({ latitude: 19.44, longitude: -99.14 });
            await flushPromises();
            expect(notice(wrapper).exists()).toBe(false);
        });

        it('drops the notice when the pin is removed', async () => {
            const wrapper = await locate(5000);

            await wrapper.setProps({ value: null });

            expect(notice(wrapper).exists()).toBe(false);
        });

        it('says nothing within the margin, or when the app turned it off', async () => {
            expect(notice(await locate(100)).exists()).toBe(false);
            expect(zoom()).toBe(16);

            expect(
                notice(await locate(5000, { preciseWithin: null })).exists(),
            ).toBe(false);
            expect(zoom()).toBe(16);
        });

        it('never shows the pin closer than an exact one', async () => {
            await locate(30, { preciseWithin: 5 });

            expect(zoom()).toBe(16);
        });

        it('says what can be done without a search, and without a map', async () => {
            expect(
                notice(await locate(5000, { searchable: false })).text(),
            ).toContain('Drag the pin.');

            map = null;
            expect(notice(await locate(5000)).text()).toContain(
                'Check the coordinates.',
            );
        });
    });

    it('still takes coordinates when the map cannot be drawn', async () => {
        map = null;
        const wrapper = await mountPicker();

        expect(wrapper.text()).toContain("The map can't be shown.");

        const [latitude, longitude] = wrapper.findAll(
            'input[inputmode="decimal"]',
        );
        await latitude.setValue('1');
        await longitude.setValue('2');

        expect(emitted(wrapper)).toEqual([
            { latitude: 1, longitude: 2, radius: 150 },
        ]);
    });

    it("points the field's label at the search, or at the latitude without one", async () => {
        const searchable = await mountPicker({ id: 'f-location' });
        expect(searchable.get('input[type="search"]').attributes('id')).toBe(
            'f-location',
        );

        const plain = await mountPicker({
            id: 'f-location',
            config: config({ searchable: false }),
        });
        expect(plain.get('input[inputmode="decimal"]').attributes('id')).toBe(
            'f-location',
        );
    });
});
