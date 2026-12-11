import { describe, expect, it, vi } from 'vitest';
import {
    formatTime,
    pretty,
    statusClass,
    useKinetixLogTime,
} from '@/composables/kinetixLogFormat';

const pageProps: Record<string, unknown> = {};

vi.mock('@inertiajs/vue3', () => ({ usePage: () => ({ props: pageProps }) }));

describe('kinetixLogFormat', () => {
    it('pretty-prints JSON strings and objects, dashing empties', () => {
        expect(pretty('{"a":1}')).toBe('{\n  "a": 1\n}');
        expect(pretty({ b: 2 })).toBe('{\n  "b": 2\n}');
        expect(pretty('plain text')).toBe('plain text');
        expect(pretty('')).toBe('—');
        expect(pretty(null)).toBe('—');
        expect(pretty(undefined)).toBe('—');
    });

    it('picks success vs failure badge classes', () => {
        expect(statusClass(true)).toContain('text-success');
        expect(statusClass(false)).toContain('text-destructive');
    });

    it('formats a timestamp or dashes a null', () => {
        expect(formatTime(null)).toBe('—');
        expect(formatTime('2026-01-01T00:00:00Z')).not.toBe('—');
    });

    it('shows log times in the display timezone and Kinetix locale, with seconds', () => {
        pageProps.kinetix_config = {
            timezone: 'UTC',
            display_timezone: 'America/Mexico_City',
        };
        pageProps.kinetix_locale = { current: 'en-US' };

        const time = useKinetixLogTime();

        // 01:30:15 UTC on the 12th is 19:30:15 on the 11th in Mexico City.
        expect(time('2026-12-12T01:30:15.000000Z')).toBe(
            'Dec 11, 2026, 7:30:15 PM',
        );
        expect(time(null)).toBe('—');
        expect(time('not a date')).toBe('—');
    });
});
