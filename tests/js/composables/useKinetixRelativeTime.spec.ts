import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/vue3', () => ({
    usePage: () => ({
        props: {
            kinetix_config: {
                timezone: 'UTC',
                display_timezone: 'America/Mexico_City',
            },
            kinetix_locale: { current: 'en-US' },
        },
    }),
}));

vi.mock('vue-i18n', () => ({
    useI18n: () => ({
        t: (key: string, params?: Record<string, unknown>) =>
            params ? `${key}:${JSON.stringify(params)}` : key,
    }),
}));

import { useKinetixRelativeTime } from '@/composables/useKinetixRelativeTime';

describe('useKinetixRelativeTime', () => {
    beforeEach(() => {
        vi.useFakeTimers();
        // 01:40 UTC on Dec 12 is 19:40 on Dec 11 in Mexico City.
        vi.setSystemTime(new Date('2026-12-12T01:40:00Z'));
    });

    afterEach(() => vi.useRealTimers());

    it('says how long ago, then gives the date in the reader zone', () => {
        const time = useKinetixRelativeTime({
            justNowKey: 'kinetix.comment_just_now',
        });

        // A naive server value is read in app.timezone (UTC), not the browser's.
        expect(time.ago('2026-12-12 01:39:30')).toBe(
            'kinetix.comment_just_now',
        );
        expect(time.ago('2026-12-12T01:30:00Z')).toBe(
            'kinetix.minutes_ago:{"minutes":10}',
        );
        expect(time.ago('2026-12-11 22:40:00')).toBe(
            'kinetix.hours_ago:{"hours":3}',
        );
        // 01:00 UTC on Dec 10 is still Dec 9 in Mexico City.
        expect(time.ago('2026-12-10T01:00:00Z')).toBe('Dec 9, 2026');
        expect(time.ago(null)).toBe('');
        expect(time.ago('not a date')).toBe('');
    });

    it('counts calendar days in the reader zone', () => {
        const time = useKinetixRelativeTime();

        expect(time.day('2026-12-12T01:30:00Z')).toBe('2026-12-11');
        expect(time.daysAgo('2026-12-12T01:30:00Z')).toBe(0);
        // 05:00 UTC on Dec 11 is 23:00 on Dec 10 there: yesterday, although
        // it is the same UTC day as "now".
        expect(time.daysAgo('2026-12-11T05:00:00Z')).toBe(1);
        expect(time.daysAgo('2026-12-04T18:00:00Z')).toBe(7);
        expect(time.daysAgo(null)).toBeNull();
    });

    it('formats an older value with the given date options', () => {
        const time = useKinetixRelativeTime({
            dateOptions: { month: 'short', day: 'numeric' },
        });

        expect(time.ago('2026-12-01T12:00:00Z')).toBe('Dec 1');
    });
});
