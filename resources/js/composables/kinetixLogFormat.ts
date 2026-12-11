import { useKinetixZonedTime } from './useKinetixZonedTime';

/**
 * Pretty-print a log value: JSON strings are re-indented, objects stringified,
 * and empty/nullish values render as an em dash. Shared by the log tables and
 * the detail modal.
 */
export function pretty(value: unknown): string {
    if (value === null || value === undefined || value === '') {
        return '—';
    }

    if (typeof value === 'string') {
        try {
            return JSON.stringify(JSON.parse(value), null, 2);
        } catch {
            return value;
        }
    }

    return JSON.stringify(value, null, 2);
}

/** Success/failure badge classes for a boolean-ok status. */
export function statusClass(ok: boolean): string {
    return ok
        ? 'bg-success/10 text-success border border-success/20'
        : 'bg-destructive/10 text-destructive border border-destructive/20';
}

/**
 * A timestamp for reading, or an em dash when absent. `format` turns it into
 * text (see {@link useKinetixLogTime}); without one, the browser's zone and
 * locale are used.
 */
export function formatTime(
    iso: string | null,
    format?: (value: string) => string,
): string {
    if (!iso) {
        return '—';
    }

    return format ? format(iso) || '—' : new Date(iso).toLocaleString();
}

/** Log timestamps keep their seconds. */
export const LOG_TIME_FORMAT: Intl.DateTimeFormatOptions = {
    dateStyle: 'medium',
    timeStyle: 'medium',
};

/**
 * `formatTime` in the reader's zone (`kinetix_config.display_timezone`, else
 * the browser's) and Kinetix's locale, like the rest of the page.
 */
export function useKinetixLogTime(): (iso: string | null) => string {
    const zoned = useKinetixZonedTime();

    return (iso) =>
        formatTime(iso, (value) => zoned.format(value, LOG_TIME_FORMAT));
}
