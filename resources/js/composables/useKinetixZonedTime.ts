import { usePage } from '@inertiajs/vue3';
import { computed, toValue } from 'vue';
import type { ComputedRef, MaybeRefOrGetter } from 'vue';
import type { KinetixSharedProps } from '@/types/kinetix';
import { kinetixRegionalLocale } from './kinetixRegion';
import {
    browserTimezone,
    formatWallTime,
    instantToWallParts,
    isValidTimezone,
    parseKinetixDateTime,
    wallTimeToInstant,
} from './kinetixZonedTime';

/** A value the conversions accept: what the server sends or a picker emits. */
export type KinetixDateTimeInput = string | number | Date | null | undefined;

export interface UseKinetixZonedTimeOptions {
    /**
     * The zone to show and capture in, e.g. the signed-in user's own
     * (`() => user.timezone`). Empty or unknown falls back to the display
     * timezone Kinetix shares, then the browser's.
     */
    timezone?: MaybeRefOrGetter<string | null | undefined>;
    /** Locale for `format()`; defaults to Kinetix's current locale in its region. */
    locale?: MaybeRefOrGetter<string | null | undefined>;
}

export interface UseKinetixZonedTime {
    /** The zone values are shown and captured in. */
    timezone: ComputedRef<string>;
    /** The zone naive values are stored in: Laravel's `app.timezone`. */
    storageTimezone: ComputedRef<string>;
    /**
     * A stored value as the user's wall time, `Y-m-dTH:i` (what the
     * date-time pickers bind). Null when empty or not a date.
     */
    toLocal: (
        value: KinetixDateTimeInput,
        options?: { seconds?: boolean },
    ) => string | null;
    /**
     * The user's wall time (or a `Date`) as the value to store:
     * `Y-m-d H:i:s` in the storage timezone. Null when empty or not a date.
     */
    toStorage: (value: KinetixDateTimeInput) => string | null;
    /** Any value as an ISO 8601 UTC string (`…Z`), for APIs. */
    toUtc: (value: KinetixDateTimeInput) => string | null;
    /** A stored value formatted for reading, in the user's zone. */
    format: (
        value: KinetixDateTimeInput,
        options?: Intl.DateTimeFormatOptions,
    ) => string;
}

const displayFormatters = new Map<string, Intl.DateTimeFormat>();

function displayFormatter(
    locale: string | undefined,
    options: Intl.DateTimeFormatOptions,
): Intl.DateTimeFormat {
    const key = `${locale ?? ''}|${JSON.stringify(options)}`;
    let formatter = displayFormatters.get(key);

    if (!formatter) {
        try {
            formatter = new Intl.DateTimeFormat(locale, options);
        } catch {
            // An unknown locale tag: the runtime's default instead.
            formatter = new Intl.DateTimeFormat(undefined, options);
        }

        displayFormatters.set(key, formatter);
    }

    return formatter;
}

function documentLocale(): string | undefined {
    return typeof document !== 'undefined' && document.documentElement.lang
        ? document.documentElement.lang
        : undefined;
}

/**
 * Store in UTC, show and capture in the user's timezone.
 *
 * Values are stored as Laravel stores them: naive date-times in `app.timezone`
 * (keep it `UTC`) or ISO instants. This converts them for the screen and back:
 *
 *     const zoned = useKinetixZonedTime();
 *
 *     form.starts_at = zoned.toLocal(event.starts_at);   // into the picker
 *     zoned.toStorage(form.starts_at);                  // before submitting
 *     zoned.format(event.starts_at);                     // "Dec 11, 2026, 1:00 PM"
 *
 * The user's zone is the `timezone` option, else `kinetix.formats.display_timezone`
 * (resolved for the current team on the server), else the browser's. Calendar
 * dates (`Y-m-d`) and bare times (`H:i`) are returned unchanged: they have no
 * instant to convert.
 */
export function useKinetixZonedTime(
    options: UseKinetixZonedTimeOptions = {},
): UseKinetixZonedTime {
    const page = usePage<KinetixSharedProps>();

    const storageTimezone = computed(() => {
        const zone = page?.props?.kinetix_config?.timezone;

        return isValidTimezone(zone) ? zone : 'UTC';
    });

    const timezone = computed(() => {
        const candidates = [
            toValue(options.timezone),
            page?.props?.kinetix_config?.display_timezone,
            browserTimezone(),
        ];

        return candidates.find(isValidTimezone) ?? storageTimezone.value;
    });

    const locale = computed(
        () =>
            toValue(options.locale) ||
            kinetixRegionalLocale(
                page?.props?.kinetix_locale?.current || documentLocale(),
                page?.props?.kinetix_locale?.regions,
            ),
    );

    /** The instant a value means: naive values are read in `zone`. */
    function instantOf(value: KinetixDateTimeInput, zone: string): Date | null {
        const parsed = parseKinetixDateTime(value);

        if (parsed?.kind === 'instant') {
            return parsed.instant;
        }

        return parsed?.kind === 'wall'
            ? wallTimeToInstant(parsed.parts, zone)
            : null;
    }

    function unconverted(value: KinetixDateTimeInput): string | null {
        const parsed = parseKinetixDateTime(value);

        return parsed?.kind === 'date' || parsed?.kind === 'time'
            ? parsed.value
            : null;
    }

    function toLocal(
        value: KinetixDateTimeInput,
        opts: { seconds?: boolean } = {},
    ): string | null {
        const instant = instantOf(value, storageTimezone.value);

        if (!instant) {
            return unconverted(value);
        }

        return formatWallTime(instantToWallParts(instant, timezone.value), {
            seconds: opts.seconds,
        });
    }

    function toStorage(value: KinetixDateTimeInput): string | null {
        const instant = instantOf(value, timezone.value);

        if (!instant) {
            return unconverted(value);
        }

        return formatWallTime(
            instantToWallParts(instant, storageTimezone.value),
            { seconds: true, separator: ' ' },
        );
    }

    function toUtc(value: KinetixDateTimeInput): string | null {
        return instantOf(value, storageTimezone.value)?.toISOString() ?? null;
    }

    function format(
        value: KinetixDateTimeInput,
        formatOptions: Intl.DateTimeFormatOptions = {},
    ): string {
        const parsed = parseKinetixDateTime(value);

        if (!parsed || parsed.kind === 'time') {
            return parsed?.value ?? '';
        }

        // Intl refuses a style next to explicit parts, so the default style
        // applies only when the caller asked for no parts of their own.
        const hasParts = Object.keys(formatOptions).some(
            (key) => key !== 'hour12' && key !== 'hourCycle',
        );

        if (parsed.kind === 'date') {
            // A calendar date reads the same everywhere: format it in UTC.
            const [y, m, d] = parsed.value.split('-').map(Number);

            return displayFormatter(locale.value, {
                ...(hasParts ? {} : { dateStyle: 'medium' }),
                ...formatOptions,
                timeZone: 'UTC',
            }).format(new Date(Date.UTC(y, m - 1, d)));
        }

        const instant = instantOf(value, storageTimezone.value);

        if (!instant) {
            return '';
        }

        return displayFormatter(locale.value, {
            ...(hasParts ? {} : { dateStyle: 'medium', timeStyle: 'short' }),
            ...formatOptions,
            timeZone: timezone.value,
        }).format(instant);
    }

    return { timezone, storageTimezone, toLocal, toStorage, toUtc, format };
}
