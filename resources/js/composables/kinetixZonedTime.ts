/**
 * Timezone conversion without a date library: the arithmetic behind
 * `useKinetixZonedTime`, usable on its own outside a component.
 *
 * Three kinds of value move between the server and the screen:
 *
 * - an INSTANT: a `Date`, epoch milliseconds, or an ISO string with `Z` or an
 *   offset (`2026-12-11T19:00:00.000000Z`, how Laravel serializes dates);
 * - a WALL TIME: a naive `Y-m-d H:i[:s]` / `Y-m-dTH:i[:s]` string, which only
 *   means something together with a timezone;
 * - a CALENDAR DATE (`Y-m-d`) or a bare TIME (`H:i`), which are never
 *   converted: shifting a date by an offset moves it to the day before.
 */

export interface KinetixWallTimeParts {
    year: number;
    month: number; // 1-12
    day: number;
    hour: number; // 0-23
    minute: number;
    second: number;
}

/** What {@link parseKinetixDateTime} recognised in a value. */
export type KinetixParsedDateTime =
    | { kind: 'instant'; instant: Date }
    | { kind: 'wall'; parts: KinetixWallTimeParts }
    | { kind: 'date' | 'time'; value: string };

const DATE_ONLY = /^(\d{4})-(\d{2})-(\d{2})$/;
const TIME_ONLY = /^\d{2}:\d{2}(?::\d{2})?$/;
const DATE_TIME =
    /^(\d{4})-(\d{2})-(\d{2})[T ](\d{2}):(\d{2})(?::(\d{2})(?:\.\d+)?)?\s*(Z|[+-]\d{2}:?\d{2})?$/i;

const pad = (n: number): string => String(n).padStart(2, '0');

const partFormatters = new Map<string, Intl.DateTimeFormat>();
const validZones = new Map<string, boolean>();

/** Whether the runtime knows this IANA zone (`America/Mexico_City`, `UTC`). */
export function isValidTimezone(zone: unknown): zone is string {
    if (typeof zone !== 'string' || zone === '') {
        return false;
    }

    let valid = validZones.get(zone);

    if (valid === undefined) {
        try {
            new Intl.DateTimeFormat('en-US', { timeZone: zone });
            valid = true;
        } catch {
            valid = false;
        }

        validZones.set(zone, valid);
    }

    return valid;
}

/** The browser's own timezone, or null when the runtime does not say. */
export function browserTimezone(): string | null {
    try {
        const zone = new Intl.DateTimeFormat().resolvedOptions().timeZone;

        return isValidTimezone(zone) ? zone : null;
    } catch {
        return null;
    }
}

function partsFormatter(zone: string): Intl.DateTimeFormat {
    let formatter = partFormatters.get(zone);

    if (!formatter) {
        formatter = new Intl.DateTimeFormat('en-US', {
            timeZone: zone,
            year: 'numeric',
            month: '2-digit',
            day: '2-digit',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hourCycle: 'h23',
        });
        partFormatters.set(zone, formatter);
    }

    return formatter;
}

/** The wall-clock reading of an instant in a zone. */
export function instantToWallParts(
    instant: Date,
    zone: string,
): KinetixWallTimeParts {
    const parts = partsFormatter(zone).formatToParts(instant);
    const get = (type: string): number =>
        Number(parts.find((p) => p.type === type)?.value ?? '0');

    return {
        year: get('year'),
        month: get('month'),
        day: get('day'),
        // Some engines render midnight as '24' even with h23.
        hour: get('hour') % 24,
        minute: get('minute'),
        second: get('second'),
    };
}

/** Milliseconds the zone is ahead of UTC at an instant. */
function offsetAt(epoch: number, zone: string): number {
    const whole = Math.floor(epoch / 1000) * 1000;
    const p = instantToWallParts(new Date(whole), zone);

    return (
        Date.UTC(p.year, p.month - 1, p.day, p.hour, p.minute, p.second) - whole
    );
}

/**
 * The instant a wall time means in a zone. Around a DST change it does what
 * PHP's Carbon does: a time skipped by the clock moves forward by the gap
 * (02:30 → 03:30), and a time that happens twice is its first occurrence.
 */
export function wallTimeToInstant(
    parts: KinetixWallTimeParts,
    zone: string,
): Date {
    const asUtc = Date.UTC(
        parts.year,
        parts.month - 1,
        parts.day,
        parts.hour,
        parts.minute,
        parts.second,
    );
    const day = 86_400_000;
    const before = offsetAt(asUtc - day, zone);
    const after = offsetAt(asUtc + day, zone);

    const candidates = [asUtc - before, asUtc - after].filter(
        (epoch) => offsetAt(epoch, zone) === asUtc - epoch,
    );

    if (candidates.length === 0) {
        // Skipped by the clock: read it with the offset in force before.
        return new Date(asUtc - before);
    }

    return new Date(Math.min(...candidates));
}

function wallParts(match: RegExpExecArray): KinetixWallTimeParts {
    return {
        year: Number(match[1]),
        month: Number(match[2]),
        day: Number(match[3]),
        hour: Number(match[4]),
        minute: Number(match[5]),
        second: Number(match[6] ?? 0),
    };
}

function validParts(p: KinetixWallTimeParts): boolean {
    const probe = new Date(
        Date.UTC(p.year, p.month - 1, p.day, p.hour, p.minute, p.second),
    );

    return (
        probe.getUTCFullYear() === p.year &&
        probe.getUTCMonth() === p.month - 1 &&
        probe.getUTCDate() === p.day &&
        p.hour < 24 &&
        p.minute < 60 &&
        p.second < 60
    );
}

/**
 * Classify a value: an instant, a naive wall time, a calendar date, a bare
 * time, or null when it is empty or not a date at all.
 */
export function parseKinetixDateTime(
    value: unknown,
): KinetixParsedDateTime | null {
    if (value instanceof Date) {
        return Number.isNaN(value.getTime())
            ? null
            : { kind: 'instant', instant: value };
    }

    if (typeof value === 'number') {
        return Number.isFinite(value)
            ? { kind: 'instant', instant: new Date(value) }
            : null;
    }

    if (typeof value !== 'string') {
        return null;
    }

    const text = value.trim();

    if (DATE_ONLY.test(text)) {
        const [, y, m, d] = DATE_ONLY.exec(text) ?? [];
        const ok = validParts({
            year: Number(y),
            month: Number(m),
            day: Number(d),
            hour: 0,
            minute: 0,
            second: 0,
        });

        return ok ? { kind: 'date', value: text } : null;
    }

    if (TIME_ONLY.test(text)) {
        return { kind: 'time', value: text };
    }

    const match = DATE_TIME.exec(text);

    if (!match) {
        return null;
    }

    const parts = wallParts(match);

    if (!validParts(parts)) {
        return null;
    }

    const offset = match[7];

    if (offset === undefined) {
        return { kind: 'wall', parts };
    }

    let minutes = 0;

    if (offset.toUpperCase() !== 'Z') {
        const digits = offset.replace(':', '');
        const sign = digits.startsWith('-') ? -1 : 1;
        minutes =
            sign *
            (Number(digits.slice(1, 3)) * 60 + Number(digits.slice(3, 5)));
    }

    const epoch =
        Date.UTC(
            parts.year,
            parts.month - 1,
            parts.day,
            parts.hour,
            parts.minute,
            parts.second,
        ) -
        minutes * 60_000;

    return { kind: 'instant', instant: new Date(epoch) };
}

/** `Y-m-dTH:i` (or `Y-m-dTH:i:s`), the date-time pickers' format. */
export function formatWallTime(
    parts: KinetixWallTimeParts,
    options: { seconds?: boolean; separator?: 'T' | ' ' } = {},
): string {
    const date = `${parts.year}-${pad(parts.month)}-${pad(parts.day)}`;
    const time = `${pad(parts.hour)}:${pad(parts.minute)}`;

    return `${date}${options.separator ?? 'T'}${time}${options.seconds ? `:${pad(parts.second)}` : ''}`;
}

const twelveHourLocales = new Map<string, boolean>();

/**
 * Whether a locale writes the time on a 12-hour clock with AM/PM (`en-US`)
 * rather than a 24-hour one (`es`, `de`). No locale = the browser's.
 */
export function localeUsesTwelveHourClock(locale?: string | null): boolean {
    const key = locale ?? '';
    let twelve = twelveHourLocales.get(key);

    if (twelve === undefined) {
        try {
            twelve =
                new Intl.DateTimeFormat(locale || undefined, {
                    hour: 'numeric',
                }).resolvedOptions().hour12 === true;
        } catch {
            // An unknown locale tag: the runtime's own clock.
            twelve =
                new Intl.DateTimeFormat(undefined, {
                    hour: 'numeric',
                }).resolvedOptions().hour12 === true;
        }

        twelveHourLocales.set(key, twelve);
    }

    return twelve;
}
