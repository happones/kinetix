import type { KinetixMapAdapter, KinetixLatLng } from './kinetixMaps';
import { kinetixPinElement } from './kinetixMapShapes';

/**
 * Draws a Kinetix map with Leaflet: raster tiles from `settings.tiles`
 * (OpenStreetMap by default), the pin as Kinetix's own element (Leaflet's
 * default icon images don't survive a bundler) and the radius as an
 * `L.circle`. The scroll wheel zooms only once the map has focus, so the page
 * still scrolls past it.
 */
const createLeafletMap: KinetixMapAdapter = async (
    element,
    library,
    options,
) => {
    const L = ((library as any)?.default ?? library) as any;
    const settings = options.settings;

    const map = L.map(element, {
        center: [options.center.latitude, options.center.longitude],
        zoom: options.zoom,
        scrollWheelZoom: false,
    });

    map.getContainer().setAttribute('aria-label', options.label);
    map.on('focus', () => map.scrollWheelZoom.enable());
    map.on('blur', () => map.scrollWheelZoom.disable());

    L.tileLayer(String(settings.tiles ?? ''), {
        attribution: String(settings.attribution ?? ''),
        maxZoom: Number(settings.max_zoom ?? 19),
    }).addTo(map);

    const icon = L.divIcon({
        html: kinetixPinElement(options.color),
        className: '',
        iconSize: [28, 40],
        iconAnchor: [14, 40],
    });

    let pin: any = null;
    let circle: any = null;
    const moved: ((point: KinetixLatLng) => void)[] = [];

    const at = (latlng: { lat: number; lng: number }): KinetixLatLng => ({
        latitude: latlng.lat,
        longitude: latlng.lng,
    });

    return {
        setView(center, zoom) {
            map.setView(
                [center.latitude, center.longitude],
                zoom ?? map.getZoom(),
            );
        },
        setPin(point, draggable) {
            if (point === null) {
                pin?.remove();
                pin = null;

                return;
            }

            if (pin === null) {
                // keyboard: false — the pin is reached through the
                // coordinate inputs, not as one more tab stop in the map.
                pin = L.marker([point.latitude, point.longitude], {
                    icon,
                    draggable,
                    keyboard: false,
                }).addTo(map);
                pin.on('dragend', () =>
                    moved.forEach((listener) => listener(at(pin.getLatLng()))),
                );
            } else {
                pin.setLatLng([point.latitude, point.longitude]);

                if (draggable) {
                    pin.dragging?.enable();
                } else {
                    pin.dragging?.disable();
                }
            }
        },
        setCircle(center, radius) {
            if (center === null || !radius) {
                circle?.remove();
                circle = null;

                return;
            }

            if (circle === null) {
                circle = L.circle([center.latitude, center.longitude], {
                    radius,
                    color: options.color,
                    weight: 2,
                    fillOpacity: 0.15,
                    interactive: false,
                }).addTo(map);
            } else {
                circle.setLatLng([center.latitude, center.longitude]);
                circle.setRadius(radius);
            }
        },
        onClick(listener) {
            map.on('click', (event: { latlng: { lat: number; lng: number } }) =>
                listener(at(event.latlng)),
            );
        },
        onPinMoved(listener) {
            moved.push(listener);
        },
        resize() {
            map.invalidateSize();
        },
        destroy() {
            map.remove();
        },
    };
};

export default createLeafletMap;
