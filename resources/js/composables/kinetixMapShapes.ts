import type { KinetixLatLng } from './kinetixMaps';

/**
 * What every map driver draws the same way: the pin's element, the radius as
 * a polygon (for drivers without a circle shape) and the theme's color.
 */

const EARTH_RADIUS = 6_371_008.8;

const SVG = 'http://www.w3.org/2000/svg';

/** The color used when the theme's can't be read (no canvas: tests, SSR). */
export const KINETIX_MAP_FALLBACK_COLOR = '#2563eb';

/**
 * A circle of `radius` meters around `center`, as a closed GeoJSON ring of
 * [longitude, latitude] pairs.
 */
export function kinetixCircleRing(
    center: KinetixLatLng,
    radius: number,
    steps = 64,
): [number, number][] {
    const lat = (center.latitude * Math.PI) / 180;
    const lng = (center.longitude * Math.PI) / 180;
    const distance = radius / EARTH_RADIUS;
    const ring: [number, number][] = [];

    for (let i = 0; i <= steps; i++) {
        const bearing = (2 * Math.PI * i) / steps;
        const pointLat = Math.asin(
            Math.sin(lat) * Math.cos(distance) +
                Math.cos(lat) * Math.sin(distance) * Math.cos(bearing),
        );
        const pointLng =
            lng +
            Math.atan2(
                Math.sin(bearing) * Math.sin(distance) * Math.cos(lat),
                Math.cos(distance) - Math.sin(lat) * Math.sin(pointLat),
            );

        ring.push([(pointLng * 180) / Math.PI, (pointLat * 180) / Math.PI]);
    }

    return ring;
}

/** Meters per pixel at the equator, at zoom 0 on 256px tiles. */
const EQUATOR_METERS_PER_PIXEL = 156_543.033_92;

/**
 * The closest whole zoom at which a circle of `radius` meters around a
 * latitude still fits in `pixels`. Mapbox and MapLibre count zooms on 512px
 * tiles, Leaflet and Google on 256px ones.
 */
export function kinetixZoomForRadius(
    latitude: number,
    radius: number,
    pixels: number,
    tileSize: 256 | 512 = 256,
): number {
    const metersPerPixel =
        (EQUATOR_METERS_PER_PIXEL *
            Math.cos((latitude * Math.PI) / 180) *
            256) /
        tileSize;
    const zoom = Math.log2((metersPerPixel * pixels) / (2 * radius));

    return Number.isFinite(zoom) ? Math.max(0, Math.floor(zoom)) : 0;
}

/** The pin every driver shows: a 28×40 marker in the theme's color. */
export function kinetixPinElement(color: string): HTMLElement {
    const wrapper = document.createElement('div');
    wrapper.className = 'kinetix-map-pin';
    wrapper.style.width = '28px';
    wrapper.style.height = '40px';
    wrapper.style.cursor = 'grab';

    const svg = document.createElementNS(SVG, 'svg');
    svg.setAttribute('viewBox', '0 0 28 40');
    svg.setAttribute('width', '28');
    svg.setAttribute('height', '40');
    svg.setAttribute('aria-hidden', 'true');

    const body = document.createElementNS(SVG, 'path');
    body.setAttribute(
        'd',
        'M14 1C6.8 1 1 6.7 1 13.8 1 23.4 14 39 14 39s13-15.6 13-25.2C27 6.7 21.2 1 14 1z',
    );
    body.setAttribute('fill', color);
    body.setAttribute('stroke', '#ffffff');
    body.setAttribute('stroke-width', '2');

    const dot = document.createElementNS(SVG, 'circle');
    dot.setAttribute('cx', '14');
    dot.setAttribute('cy', '14');
    dot.setAttribute('r', '5');
    dot.setAttribute('fill', '#ffffff');

    svg.append(body, dot);
    wrapper.append(svg);

    return wrapper;
}

/**
 * The theme's primary color as `#rrggbb`, which every map library accepts
 * (the theme may define it in a format some don't, such as oklch).
 */
export function kinetixMapColor(element: HTMLElement): string {
    try {
        const probe = document.createElement('span');
        probe.style.color = 'var(--primary)';
        element.append(probe);
        const color = getComputedStyle(probe).color;
        probe.remove();

        const canvas = document.createElement('canvas');
        canvas.width = canvas.height = 1;
        const context = canvas.getContext('2d');

        if (!color || !context) {
            return KINETIX_MAP_FALLBACK_COLOR;
        }

        context.fillStyle = color;
        context.fillRect(0, 0, 1, 1);
        const [r, g, b, a] = context.getImageData(0, 0, 1, 1).data;

        if (!a) {
            return KINETIX_MAP_FALLBACK_COLOR;
        }

        return `#${[r, g, b].map((part) => part.toString(16).padStart(2, '0')).join('')}`;
    } catch {
        return KINETIX_MAP_FALLBACK_COLOR;
    }
}
