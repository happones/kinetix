import { usePage } from '@inertiajs/vue3';
import { computed, toValue } from 'vue';
import type { ComputedRef, MaybeRefOrGetter } from 'vue';
import { useI18n } from 'vue-i18n';
import type { KinetixSharedProps } from '@/types/kinetix';
import { kinetixRegionalLocale } from './kinetixRegion';

export interface UseKinetixRegionOptions {
    /** A BCP-47 tag that wins over the page's language and its region. */
    locale?: MaybeRefOrGetter<string | null | undefined>;
}

export interface UseKinetixRegion {
    /**
     * The tag for `Intl` and `toLocaleString()`: the page's language in the
     * region `kinetix.locale.regions` gives it (`es` → `es-MX`).
     */
    formatLocale: ComputedRef<string | undefined>;
    /** A number written in that region. */
    formatNumber: (value: number, options?: Intl.NumberFormatOptions) => string;
}

/**
 * Write numbers and dates the way the app's region does. A bare language is
 * written as its default region: on plain `es`, `Intl` groups 12999 as Spain
 * does, "12.999".
 *
 *     const { formatLocale, formatNumber } = useKinetixRegion();
 *
 *     formatNumber(12999);                                // "12,999" in es-MX
 *     new Intl.ListFormat(formatLocale.value).format(x);  // any other Intl API
 *
 * For stored dates and times use `useKinetixZonedTime()`, which also converts
 * the timezone.
 */
export function useKinetixRegion(
    options: UseKinetixRegionOptions = {},
): UseKinetixRegion {
    const page = usePage<KinetixSharedProps>();
    const { locale } = useI18n();

    const formatLocale = computed(
        () =>
            toValue(options.locale) ||
            kinetixRegionalLocale(
                locale.value,
                page?.props?.kinetix_locale?.regions,
            ),
    );

    function formatNumber(
        value: number,
        formatOptions?: Intl.NumberFormatOptions,
    ): string {
        return new Intl.NumberFormat(formatLocale.value, formatOptions).format(
            value,
        );
    }

    return { formatLocale, formatNumber };
}
