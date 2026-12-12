import { onBeforeUnmount, onMounted, ref, shallowRef } from 'vue';
import type { Ref } from 'vue';
import { kinetixFetch } from '@/composables/useKinetixHttp';
import type { KinetixPlace } from '@/types/kinetix';
import { createKinetixMap } from './kinetixMaps';
import type {
    KinetixLatLng,
    KinetixMapClientConfig,
    KinetixMapView,
} from './kinetixMaps';
import { kinetixMapColor } from './kinetixMapShapes';

export type KinetixMapStatus = 'loading' | 'ready' | 'unavailable';

/**
 * Mounts a Kinetix map in `element` once it is in the page, keeps it sized to
 * its container (a map drawn inside a closed tab or a modal opening measures
 * zero) and removes it on unmount. `status` is `unavailable` when the app
 * registered no library for the driver, or it failed to load.
 */
export function useKinetixMap(
    element: Ref<HTMLElement | null>,
    config: () => KinetixMapClientConfig,
    options: { center: () => KinetixLatLng; zoom: () => number; label: string },
): { status: Ref<KinetixMapStatus>; view: Ref<KinetixMapView | null> } {
    const status = ref<KinetixMapStatus>('loading');
    const view = shallowRef<KinetixMapView | null>(null);
    let unmounted = false;
    let observer: ResizeObserver | null = null;

    onMounted(async () => {
        const target = element.value;

        if (!target) {
            status.value = 'unavailable';

            return;
        }

        const map = await createKinetixMap(target, config(), {
            center: options.center(),
            zoom: options.zoom(),
            label: options.label,
            color: kinetixMapColor(target),
        });

        if (unmounted) {
            map?.destroy();

            return;
        }

        if (map === null) {
            status.value = 'unavailable';

            return;
        }

        view.value = map;
        status.value = 'ready';

        if (typeof ResizeObserver !== 'undefined') {
            observer = new ResizeObserver(() => map.resize());
            observer.observe(target);
        }
    });

    onBeforeUnmount(() => {
        unmounted = true;
        observer?.disconnect();
        view.value?.destroy();
        view.value = null;
    });

    return { status, view };
}

/**
 * Searches an address through the geocode endpoint (a map field's signed
 * token names the geocoder). Searches run only when asked, never per
 * keystroke: some services forbid it, and each may cost the app a request.
 */
export async function searchKinetixPlaces(
    prefix: string,
    token: string,
    query: string,
): Promise<KinetixPlace[]> {
    const params = new URLSearchParams({ token, q: query });
    const result = await kinetixFetch<{ results?: KinetixPlace[] }>(
        `/${prefix}/forms/geocode?${params.toString()}`,
    );

    return Array.isArray(result?.results) ? result.results : [];
}
