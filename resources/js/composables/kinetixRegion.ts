/**
 * The BCP-47 tag a language's numbers and dates are written in: the region
 * `kinetix.locale.regions` gives it (`es` → `es-MX`), else the language
 * itself. Undefined, the runtime's own locale, when neither is a valid tag:
 * `Intl` throws on those, and a typo in the config must not blank a page.
 */
export function kinetixRegionalLocale(
    locale: string | null | undefined,
    regions?: Record<string, string> | null,
): string | undefined {
    if (!locale) {
        return undefined;
    }

    return validTag(regions?.[locale]) ?? validTag(locale);
}

function validTag(tag: string | null | undefined): string | undefined {
    if (!tag) {
        return undefined;
    }

    try {
        // Laravel writes `es_MX`; Intl only takes `es-MX`.
        return Intl.getCanonicalLocales(tag.replace(/_/g, '-'))[0];
    } catch {
        return undefined;
    }
}
