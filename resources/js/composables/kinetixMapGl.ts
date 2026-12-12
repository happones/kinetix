import type { KinetixMapAdapter, KinetixLatLng } from './kinetixMaps';
import { kinetixCircleRing, kinetixPinElement } from './kinetixMapShapes';

const RADIUS = 'kinetix-radius';

/**
 * Draws a Kinetix map with Mapbox GL JS or MapLibre GL JS: both share this
 * API. The style comes from `settings.style`; Mapbox also takes the public
 * `pk.` token in `settings.token`. The radius is a GeoJSON polygon, added
 * once the style has loaded. Scroll zoom waits for the map's focus, so the
 * page still scrolls past it.
 */
const createGlMap: KinetixMapAdapter = async (element, library, options) => {
    const gl = ((library as any)?.default ?? library) as any;
    const settings = options.settings;

    if (settings.driver === 'mapbox' && typeof settings.token === 'string') {
        gl.accessToken = settings.token;
    }

    const map = new gl.Map({
        container: element,
        style: settings.style,
        center: [options.center.longitude, options.center.latitude],
        zoom: options.zoom,
        scrollZoom: false,
        attributionControl: true,
    });

    map.getCanvas?.()?.setAttribute('aria-label', options.label);
    map.addControl(new gl.NavigationControl({ showCompass: false }));
    map.getCanvas?.()?.addEventListener('focus', () => map.scrollZoom.enable());
    map.getCanvas?.()?.addEventListener('blur', () => map.scrollZoom.disable());

    let loaded = false;
    let pending: (() => void) | null = null;

    map.on('load', () => {
        loaded = true;
        pending?.();
        pending = null;
    });

    let pin: any = null;
    const moved: ((point: KinetixLatLng) => void)[] = [];

    const drawCircle = (
        center: KinetixLatLng | null,
        radius: number | null,
    ): void => {
        const data = {
            type: 'FeatureCollection',
            features:
                center && radius
                    ? [
                          {
                              type: 'Feature',
                              properties: {},
                              geometry: {
                                  type: 'Polygon',
                                  coordinates: [
                                      kinetixCircleRing(center, radius),
                                  ],
                              },
                          },
                      ]
                    : [],
        };

        const source = map.getSource(RADIUS);

        if (source) {
            source.setData(data);

            return;
        }

        map.addSource(RADIUS, { type: 'geojson', data });
        map.addLayer({
            id: `${RADIUS}-fill`,
            type: 'fill',
            source: RADIUS,
            paint: { 'fill-color': options.color, 'fill-opacity': 0.15 },
        });
        map.addLayer({
            id: `${RADIUS}-line`,
            type: 'line',
            source: RADIUS,
            paint: { 'line-color': options.color, 'line-width': 2 },
        });
    };

    return {
        setView(center, zoom) {
            map.jumpTo({
                center: [center.longitude, center.latitude],
                zoom: zoom ?? map.getZoom(),
            });
        },
        setPin(point, draggable) {
            if (point === null) {
                pin?.remove();
                pin = null;

                return;
            }

            if (pin === null) {
                pin = new gl.Marker({
                    element: kinetixPinElement(options.color),
                    anchor: 'bottom',
                    draggable,
                })
                    .setLngLat([point.longitude, point.latitude])
                    .addTo(map);
                pin.on('dragend', () => {
                    const position = pin.getLngLat();
                    moved.forEach((listener) =>
                        listener({
                            latitude: position.lat,
                            longitude: position.lng,
                        }),
                    );
                });
            } else {
                pin.setLngLat([point.longitude, point.latitude]);
                pin.setDraggable(draggable);
            }
        },
        setCircle(center, radius) {
            if (loaded) {
                drawCircle(center, radius);
            } else {
                pending = () => drawCircle(center, radius);
            }
        },
        onClick(listener) {
            map.on('click', (event: { lngLat: { lat: number; lng: number } }) =>
                listener({
                    latitude: event.lngLat.lat,
                    longitude: event.lngLat.lng,
                }),
            );
        },
        onPinMoved(listener) {
            moved.push(listener);
        },
        resize() {
            map.resize();
        },
        destroy() {
            map.remove();
        },
    };
};

export default createGlMap;
