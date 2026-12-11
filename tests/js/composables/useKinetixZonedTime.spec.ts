import { beforeEach, describe, expect, it, vi } from 'vitest';
import { reactive, ref } from 'vue';

const pageProps = reactive<Record<string, unknown>>({});
vi.mock('@inertiajs/vue3', () => ({ usePage: () => ({ props: pageProps }) }));

import {
    parseKinetixDateTime,
    wallTimeToInstant,
} from '@/composables/kinetixZonedTime';
import { useKinetixZonedTime } from '@/composables/useKinetixZonedTime';

function share(config: Record<string, unknown>, locale = 'en-US'): void {
    pageProps.kinetix_config = config;
    pageProps.kinetix_locale = { enabled: true, current: locale, locales: [] };
}

describe('kinetixZonedTime', () => {
    it('reads instants, wall times, dates and times apart', () => {
        expect(parseKinetixDateTime('2026-12-11T19:00:00.000000Z')).toEqual({
            kind: 'instant',
            instant: new Date(Date.UTC(2026, 11, 11, 19)),
        });
        expect(parseKinetixDateTime('2026-12-11T13:00:00-06:00')).toEqual({
            kind: 'instant',
            instant: new Date(Date.UTC(2026, 11, 11, 19)),
        });
        expect(parseKinetixDateTime('2026-12-11 19:00')?.kind).toBe('wall');
        expect(parseKinetixDateTime('2026-12-11')).toEqual({
            kind: 'date',
            value: '2026-12-11',
        });
        expect(parseKinetixDateTime('09:30')).toEqual({
            kind: 'time',
            value: '09:30',
        });
        expect(parseKinetixDateTime('2026-02-30 10:00')).toBeNull();
        expect(parseKinetixDateTime('tomorrow')).toBeNull();
        expect(parseKinetixDateTime('')).toBeNull();
        expect(parseKinetixDateTime(null)).toBeNull();
        expect(parseKinetixDateTime(new Date('nope'))).toBeNull();
    });

    it('moves a time the clock skips forward, and takes the first of a repeated one', () => {
        const zone = 'America/New_York';
        const wall = (day: number, month: number, hour: number) => ({
            year: 2026,
            month,
            day,
            hour,
            minute: 30,
            second: 0,
        });

        // 2026-03-08 02:30 does not exist in New York: 03:30 EDT.
        expect(wallTimeToInstant(wall(8, 3, 2), zone).toISOString()).toBe(
            '2026-03-08T07:30:00.000Z',
        );
        // 2026-11-01 01:30 happens twice: the EDT one comes first.
        expect(wallTimeToInstant(wall(1, 11, 1), zone).toISOString()).toBe(
            '2026-11-01T05:30:00.000Z',
        );
        // An ordinary time.
        expect(wallTimeToInstant(wall(11, 12, 13), zone).toISOString()).toBe(
            '2026-12-11T18:30:00.000Z',
        );
    });
});

describe('useKinetixZonedTime', () => {
    beforeEach(() => {
        share({ timezone: 'UTC', display_timezone: 'America/Mexico_City' });
    });

    it('shows a UTC value in the display zone and stores the capture back in UTC', () => {
        const zoned = useKinetixZonedTime();

        expect(zoned.timezone.value).toBe('America/Mexico_City');
        expect(zoned.storageTimezone.value).toBe('UTC');

        // 19:00 UTC is 13:00 in Mexico City (UTC-6).
        expect(zoned.toLocal('2026-12-11 19:00:00')).toBe('2026-12-11T13:00');
        expect(zoned.toLocal('2026-12-11T19:00:00.000000Z')).toBe(
            '2026-12-11T13:00',
        );
        expect(zoned.toStorage('2026-12-11T13:00')).toBe('2026-12-11 19:00:00');
        expect(zoned.toUtc('2026-12-11 19:00:00')).toBe(
            '2026-12-11T19:00:00.000Z',
        );

        // The round trip gives back what was stored.
        expect(zoned.toStorage(zoned.toLocal('2026-12-12 03:15:00'))).toBe(
            '2026-12-12 03:15:00',
        );
    });

    it('crosses midnight both ways', () => {
        const zoned = useKinetixZonedTime({ timezone: 'Pacific/Kiritimati' });

        // UTC+14: 20:00 UTC is 10:00 the next day.
        expect(zoned.toLocal('2026-08-05 20:00:00')).toBe('2026-08-06T10:00');
        expect(zoned.toStorage('2026-08-06T10:00')).toBe('2026-08-05 20:00:00');
    });

    it('stores in the app timezone when it is not UTC', () => {
        share({ timezone: 'Europe/Madrid', display_timezone: null });
        const zoned = useKinetixZonedTime({ timezone: 'America/Mexico_City' });

        // 13:00 in Mexico City is 20:00 in Madrid in December.
        expect(zoned.toStorage('2026-12-11T13:00')).toBe('2026-12-11 20:00:00');
        expect(zoned.toLocal('2026-12-11 20:00:00')).toBe('2026-12-11T13:00');
        expect(zoned.toUtc('2026-12-11 20:00:00')).toBe(
            '2026-12-11T19:00:00.000Z',
        );
    });

    it('leaves calendar dates and bare times alone, and empties stay empty', () => {
        const zoned = useKinetixZonedTime({ timezone: 'Pacific/Kiritimati' });

        expect(zoned.toLocal('2026-12-11')).toBe('2026-12-11');
        expect(zoned.toStorage('2026-12-11')).toBe('2026-12-11');
        expect(zoned.toLocal('09:30')).toBe('09:30');
        expect(zoned.toLocal(null)).toBeNull();
        expect(zoned.toStorage('')).toBeNull();
        expect(zoned.toUtc('2026-12-11')).toBeNull();
        expect(zoned.format(undefined)).toBe('');
        expect(zoned.format('2026-12-11')).toBe('Dec 11, 2026');
        expect(
            zoned.format('2026-12-11', { month: 'long', day: 'numeric' }),
        ).toBe('December 11');
    });

    it('follows the zone option, then the display zone, then the browser', () => {
        const user = ref<string | null>('Asia/Tokyo');
        const zoned = useKinetixZonedTime({ timezone: () => user.value });

        expect(zoned.timezone.value).toBe('Asia/Tokyo');

        user.value = 'Not/AZone';
        expect(zoned.timezone.value).toBe('America/Mexico_City');

        share({ timezone: 'UTC', display_timezone: null });
        expect(zoned.timezone.value).toBe(
            new Intl.DateTimeFormat().resolvedOptions().timeZone,
        );
    });

    it('follows a team switch through the shared display zone', () => {
        const zoned = useKinetixZonedTime();
        expect(zoned.toLocal('2026-12-11 19:00:00')).toBe('2026-12-11T13:00');

        share({ timezone: 'UTC', display_timezone: 'Europe/Madrid' });
        expect(zoned.toLocal('2026-12-11 19:00:00')).toBe('2026-12-11T20:00');
    });

    it('formats in the user zone and locale', () => {
        const zoned = useKinetixZonedTime();

        expect(zoned.format('2026-12-11 19:00:00')).toBe(
            'Dec 11, 2026, 1:00 PM',
        );
        expect(
            zoned.format('2026-12-11 19:00:00', {
                hour: '2-digit',
                minute: '2-digit',
                hourCycle: 'h23',
            }),
        ).toBe('13:00');

        share(
            { timezone: 'UTC', display_timezone: 'America/Mexico_City' },
            'es',
        );
        expect(zoned.format('2026-12-11 19:00:00', { dateStyle: 'long' })).toBe(
            '11 de diciembre de 2026',
        );
    });
});
