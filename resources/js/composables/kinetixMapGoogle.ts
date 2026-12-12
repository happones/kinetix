import type { KinetixMapAdapter, KinetixLatLng } from './kinetixMaps';
import { kinetixPinElement } from './kinetixMapShapes';

/**
 * Draws a Kinetix map with Google Maps. With a Map ID (`settings.map_id`) the
 * pin is an advanced marker showing Kinetix's own pin; without one, Google's
 * classic marker. Gestures are "cooperative": on a phone one finger scrolls
 * the page and two move the map.
 */
const createGoogleMap: KinetixMapAdapter = async (
    element,
    library,
    options,
) => {
    const maps = library as any;
    const settings = options.settings;
    const mapId =
        typeof settings.map_id === 'string' && settings.map_id !== ''
            ? settings.map_id
            : undefined;

    const { Map, Circle } = maps.importLibrary
        ? await maps.importLibrary('maps')
        : maps;
    const markers = maps.importLibrary
        ? await maps.importLibrary('marker')
        : (maps.marker ?? maps);
    const Advanced = mapId ? markers?.AdvancedMarkerElement : undefined;
    const Classic = markers?.Marker ?? maps.Marker;

    const map = new Map(element, {
        center: { lat: options.center.latitude, lng: options.center.longitude },
        zoom: options.zoom,
        mapId,
        gestureHandling: 'cooperative',
        clickableIcons: false,
        streetViewControl: false,
        mapTypeControl: false,
        fullscreenControl: false,
    });

    element.setAttribute('aria-label', options.label);

    let pin: any = null;
    let circle: any = null;
    const moved: ((point: KinetixLatLng) => void)[] = [];
    const listeners: any[] = [];

    const point = (position: any): KinetixLatLng => ({
        latitude:
            typeof position.lat === 'function' ? position.lat() : position.lat,
        longitude:
            typeof position.lng === 'function' ? position.lng() : position.lng,
    });

    const unpin = (): void => {
        if (!pin) {
            return;
        }

        if (Advanced) {
            pin.map = null;
        } else {
            pin.setMap(null);
        }
    };

    const place = (
        target: any,
        position: { lat: number; lng: number },
    ): void => {
        if (Advanced) {
            target.position = position;
        } else {
            target.setPosition(position);
        }
    };

    return {
        setView(center, zoom) {
            map.setCenter({ lat: center.latitude, lng: center.longitude });

            if (zoom !== undefined) {
                map.setZoom(zoom);
            }
        },
        setPin(at, draggable) {
            if (at === null) {
                unpin();
                pin = null;

                return;
            }

            const position = { lat: at.latitude, lng: at.longitude };

            if (pin === null) {
                pin = Advanced
                    ? new Advanced({
                          map,
                          position,
                          gmpDraggable: draggable,
                          content: kinetixPinElement(options.color),
                      })
                    : new Classic({ map, position, draggable });
                listeners.push(
                    pin.addListener('dragend', (event: any) =>
                        moved.forEach((listener) =>
                            listener(point(event?.latLng ?? pin.position)),
                        ),
                    ),
                );
            } else {
                place(pin, position);

                if (Advanced) {
                    pin.gmpDraggable = draggable;
                } else {
                    pin.setDraggable(draggable);
                }
            }
        },
        setCircle(center, radius) {
            if (center === null || !radius) {
                circle?.setMap(null);
                circle = null;

                return;
            }

            const at = { lat: center.latitude, lng: center.longitude };

            if (circle === null) {
                circle = new Circle({
                    map,
                    center: at,
                    radius,
                    strokeColor: options.color,
                    strokeWeight: 2,
                    fillColor: options.color,
                    fillOpacity: 0.15,
                    clickable: false,
                });
            } else {
                circle.setCenter(at);
                circle.setRadius(radius);
            }
        },
        onClick(listener) {
            listeners.push(
                map.addListener('click', (event: any) => {
                    if (event?.latLng) {
                        listener(point(event.latLng));
                    }
                }),
            );
        },
        onPinMoved(listener) {
            moved.push(listener);
        },
        resize() {
            // Google Maps follows its container's size by itself.
        },
        destroy() {
            listeners.forEach((listener) => listener?.remove?.());
            circle?.setMap(null);

            unpin();
            element.replaceChildren();
        },
    };
};

export default createGoogleMap;
