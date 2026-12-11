import { useI18n } from 'vue-i18n';
import { useKinetixZonedTime } from './useKinetixZonedTime';
import type {
    KinetixDateTimeInput,
    UseKinetixZonedTimeOptions,
} from './useKinetixZonedTime';

export interface UseKinetixRelativeTimeOptions extends UseKinetixZonedTimeOptions {
    /** Translation key for under a minute ago (default `kinetix.just_now`). */
    justNowKey?: string;
    /** How a value older than a day reads (default: the medium date). */
    dateOptions?: Intl.DateTimeFormatOptions;
}

const DAY = 86_400_000;

/**
 * "Just now", "5 minutes ago", "3 hours ago", then the date: how long ago a
 * stored value was, for activity feeds, comments, sessions and
 * notifications. Days and dates are the reader's, in the zone and locale
 * `useKinetixZonedTime()` shows dates in (the display timezone, else the
 * browser's), never the browser's own guess for a naive server string.
 *
 *     const time = useKinetixRelativeTime();
 *
 *     time.ago(comment.createdAt);    // "5 minutes ago" · "Dec 9, 2026"
 *     time.daysAgo(message.sentAt);   // 0 today, 1 yesterday…
 */
export function useKinetixRelativeTime(
    options: UseKinetixRelativeTimeOptions = {},
) {
    const { t } = useI18n();
    const zoned = useKinetixZonedTime(options);

    function epoch(value: KinetixDateTimeInput): number | null {
        const iso = zoned.toUtc(value);

        return iso === null ? null : Date.parse(iso);
    }

    /** The reader's calendar day of a value, `Y-m-d`; null when not a date. */
    function day(value: KinetixDateTimeInput): string | null {
        return zoned.toLocal(value)?.slice(0, 10) ?? null;
    }

    /** Whole calendar days from the value's day to today (0 = today). */
    function daysAgo(value: KinetixDateTimeInput): number | null {
        const then = day(value);
        const today = day(new Date());

        return then === null || today === null
            ? null
            : Math.round((Date.parse(today) - Date.parse(then)) / DAY);
    }

    /** How long ago, or the date once it is a day old; '' when empty. */
    function ago(value: KinetixDateTimeInput): string {
        const at = epoch(value);

        if (at === null) {
            return '';
        }

        const minutes = Math.floor((Date.now() - at) / 60_000);

        if (minutes < 1) {
            return t(options.justNowKey ?? 'kinetix.just_now');
        }

        if (minutes < 60) {
            return t('kinetix.minutes_ago', { minutes });
        }

        const hours = Math.floor(minutes / 60);

        if (hours < 24) {
            return t('kinetix.hours_ago', { hours });
        }

        return zoned.format(
            value,
            options.dateOptions ?? { dateStyle: 'medium' },
        );
    }

    return { ago, day, daysAgo, format: zoned.format };
}
