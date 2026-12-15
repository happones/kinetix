import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import type { ComputedRef } from 'vue';
import type { KinetixSharedProps } from '@/types/kinetix';
import { instantToWallParts, isValidTimezone } from './kinetixZonedTime';

/**
 * Timezone-aware "current moment" helpers for the date/time pickers.
 *
 * The pickers deal in NAIVE wall-time strings ('Y-m-d', 'H:i', 'Y-m-dTH:i')
 * whose implicit timezone is Laravel's `app.timezone` — that is what
 * `Carbon::parse()` assumes on the server. Anything computing "now" or
 * "today" client-side must therefore ask the clock in that timezone, never
 * the browser's: a viewer in Madrid using a Mexico City app would otherwise
 * get Today/Now presets shifted by hours (or a whole day around midnight).
 */

export interface ZonedNowParts {
    year: number;
    month: number; // 1-12
    day: number;
    hour: number; // 0-23
    minute: number;
}

const pad = (n: number): string => String(n).padStart(2, '0');

/**
 * Wall-clock "now" in an IANA timezone. Null/undefined/invalid timezones
 * fall back to the browser clock (never throws).
 */
export function zonedNow(timeZone?: string | null): ZonedNowParts {
    const now = new Date();

    if (isValidTimezone(timeZone)) {
        const { year, month, day, hour, minute } = instantToWallParts(
            now,
            timeZone,
        );

        return { year, month, day, hour, minute };
    }

    return {
        year: now.getFullYear(),
        month: now.getMonth() + 1,
        day: now.getDate(),
        hour: now.getHours(),
        minute: now.getMinutes(),
    };
}

/** Today as an ISO 'Y-m-d' string in the given timezone. */
export function zonedTodayIso(timeZone?: string | null): string {
    const { year, month, day } = zonedNow(timeZone);

    return `${year}-${pad(month)}-${pad(day)}`;
}

/**
 * The timezone a picker should compute "now" in: its explicit `timezone`
 * prop → the app timezone Kinetix shares (`kinetix_config.timezone`, i.e.
 * Laravel's `config('app.timezone')`) → null (browser clock).
 */
export function useKinetixTimezone(
    explicit?: () => string | null | undefined,
): ComputedRef<string | null> {
    const page = usePage<KinetixSharedProps>();

    return computed(
        () => explicit?.() ?? page?.props?.kinetix_config?.timezone ?? null,
    );
}

/** A calendar day as the pickers' calendars hand it over (a reka DateValue). */
interface KinetixCalendarDay {
    month: number;
    toString(): string;
}

/**
 * Whether a calendar cell is today, read in the picker's timezone, never the
 * browser's (reka's own `data-today` reads the browser zone, which around
 * midnight is another day). A day shown outside its month (the grey days
 * around it) is not marked, so two months side by side mark it once.
 */
export function useKinetixToday(
    timezone: ComputedRef<string | null>,
    enabled: () => boolean = () => true,
): (day: KinetixCalendarDay, month: KinetixCalendarDay) => boolean {
    const today = computed(() =>
        enabled() ? zonedTodayIso(timezone.value) : null,
    );

    return (day, month) =>
        today.value !== null &&
        day.month === month.month &&
        day.toString() === today.value;
}
