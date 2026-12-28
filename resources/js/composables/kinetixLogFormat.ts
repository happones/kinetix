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

export interface KinetixJsonToken {
    text: string;
    kind: 'key' | 'string' | 'number' | 'literal' | 'plain';
}

/** Past this many characters a body is shown without colors. */
const MAX_HIGHLIGHT = 50_000;

const JSON_TOKEN =
    /("(?:\\.|[^"\\])*")(\s*:)?|(-?\d+(?:\.\d+)?(?:[eE][+-]?\d+)?)|\b(true|false|null)\b/g;

/**
 * Split pretty-printed JSON into colored runs, for rendering as text nodes.
 * Anything that isn't JSON (an HTML error page, a truncated body) or is very
 * long comes back as one plain run.
 */
export function jsonTokens(text: string): KinetixJsonToken[] {
    const plain: KinetixJsonToken[] = [{ text, kind: 'plain' }];

    if (text.length > MAX_HIGHLIGHT || !/^[[{]/.test(text)) {
        return plain;
    }

    try {
        JSON.parse(text);
    } catch {
        return plain;
    }

    const tokens: KinetixJsonToken[] = [];
    let end = 0;

    for (const match of text.matchAll(JSON_TOKEN)) {
        if (match.index > end) {
            tokens.push({ text: text.slice(end, match.index), kind: 'plain' });
        }

        const [whole, string, colon, number] = match;

        if (string !== undefined) {
            tokens.push({ text: string, kind: colon ? 'key' : 'string' });

            if (colon) {
                tokens.push({ text: colon, kind: 'plain' });
            }
        } else {
            tokens.push({
                text: whole,
                kind: number !== undefined ? 'number' : 'literal',
            });
        }

        end = match.index + whole.length;
    }

    if (end < text.length) {
        tokens.push({ text: text.slice(end), kind: 'plain' });
    }

    return tokens;
}
