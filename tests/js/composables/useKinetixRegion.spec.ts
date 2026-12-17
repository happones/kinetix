import { mount } from '@vue/test-utils';
import { readdirSync, readFileSync } from 'node:fs';
import { join, relative } from 'node:path';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { defineComponent, h, reactive } from 'vue';
import type { Component } from 'vue';
import { createI18n } from 'vue-i18n';

const pageProps = reactive<Record<string, any>>({});
vi.mock('@inertiajs/vue3', async (original) => ({
    ...(await original<object>()),
    usePage: () => ({ props: pageProps }),
}));

import KinetixBusinessHours from '@/components/KinetixBusinessHours.vue';
import KinetixDatePicker from '@/components/KinetixDatePicker.vue';
import KinetixDateTimePicker from '@/components/KinetixDateTimePicker.vue';
import KinetixEventCalendar from '@/components/KinetixEventCalendar.vue';
import KinetixPlanCard from '@/components/KinetixPlanCard.vue';
import KinetixRatingWidget from '@/components/KinetixRatingWidget.vue';
import KinetixTimePicker from '@/components/KinetixTimePicker.vue';
import { kinetixRegionalLocale } from '@/composables/kinetixRegion';
import { useKinetixRegion } from '@/composables/useKinetixRegion';
import type { UseKinetixRegion } from '@/composables/useKinetixRegion';
import { useKinetixZonedTime } from '@/composables/useKinetixZonedTime';

const newI18n = (locale = 'es') =>
    createI18n({
        legacy: false,
        locale,
        missingWarn: false,
        fallbackWarn: false,
        messages: {
            es: { kinetix: { rating_reviews: '{total} reseñas' } },
            en: { kinetix: { rating_reviews: '{total} reviews' } },
        },
    });

const share = (regions?: Record<string, string>, current = 'es') => {
    pageProps.kinetix_locale = { enabled: true, current, locales: [], regions };
};

/** Intl puts narrow and no-break spaces around "p.m.". */
const plain = (text: string) => text.replace(/[  ]/g, ' ');

const render = (
    component: Component,
    props: Record<string, unknown>,
    i18n = newI18n(),
) =>
    mount(component, {
        props,
        global: { plugins: [i18n], stubs: { KinetixConfirmModal: true } },
    });

function withRegion(
    options?: Parameters<typeof useKinetixRegion>[0],
    i18n = newI18n(),
): UseKinetixRegion {
    let region!: UseKinetixRegion;

    render(
        defineComponent({
            setup() {
                region = useKinetixRegion(options);

                return () => h('div');
            },
        }),
        {},
        i18n,
    );

    return region;
}

beforeEach(() => share({ es: 'es-MX' }));
afterEach(() => {
    vi.useRealTimers();
    document.body.innerHTML = '';
});

describe('kinetixRegionalLocale', () => {
    it('gives a language its region, and a language without one itself', () => {
        expect(kinetixRegionalLocale('es', { es: 'es-MX' })).toBe('es-MX');
        expect(kinetixRegionalLocale('fr', { es: 'es-MX' })).toBe('fr');
        expect(kinetixRegionalLocale('es')).toBe('es');
        expect(kinetixRegionalLocale('', { es: 'es-MX' })).toBeUndefined();
        expect(kinetixRegionalLocale(null)).toBeUndefined();
    });

    it('takes the underscore Laravel writes', () => {
        expect(kinetixRegionalLocale('es_MX')).toBe('es-MX');
        expect(kinetixRegionalLocale('pt', { pt: 'pt_BR' })).toBe('pt-BR');
    });

    it('never hands Intl a tag it throws on', () => {
        expect(kinetixRegionalLocale('es', { es: 'Mexico!' })).toBe('es');
        expect(kinetixRegionalLocale('not a tag')).toBeUndefined();
    });
});

describe('useKinetixRegion', () => {
    it('writes numbers in the region of the page language', () => {
        const { formatLocale, formatNumber } = withRegion();

        expect(formatLocale.value).toBe('es-MX');
        expect(formatNumber(12999)).toBe('12,999');
        expect(formatNumber(1199)).toBe('1,199');
        expect(formatNumber(1199.5, { minimumFractionDigits: 2 })).toBe(
            '1,199.50',
        );
    });

    it('follows a language switch, each language in its own region', () => {
        share({ es: 'es-MX', en: 'en-GB' });
        const i18n = newI18n();
        const { formatLocale } = withRegion(undefined, i18n);

        i18n.global.locale.value = 'en';

        expect(formatLocale.value).toBe('en-GB');
    });

    it('lets an explicit locale win', () => {
        expect(withRegion({ locale: () => 'de' }).formatLocale.value).toBe(
            'de',
        );
        expect(withRegion({ locale: null }).formatLocale.value).toBe('es-MX');
    });

    it('works with a payload that has no regions', () => {
        share(undefined);
        expect(withRegion().formatLocale.value).toBe('es');
        delete pageProps.kinetix_locale;
        expect(withRegion().formatLocale.value).toBe('es');
    });
});

describe('the region across the components', () => {
    const plan = {
        id: 1,
        name: 'Profesional',
        slug: 'pro',
        description: null,
        monthlyPrice: 12999,
        yearlyPrice: 1199,
        features: {},
        highlightedFeatures: [],
        isFeatured: false,
        isFree: false,
        sortOrder: 1,
        trialDays: null,
    };

    it('writes the price of a plan', () => {
        expect(render(KinetixPlanCard, { plan }).text()).toContain('$12,999');
        expect(
            render(KinetixPlanCard, { plan, cycle: 'yearly' }).text(),
        ).toContain('$1,199');

        share({});
        expect(render(KinetixPlanCard, { plan }).text()).toContain('$12.999');
    });

    it('writes the counts of a rating widget', () => {
        const widget = {
            data: {
                average: 4.5,
                total: 12999,
                max: 5,
                breakdown: [{ level: 5, count: 1199, pct: 100 }],
            },
        };
        const text = render(KinetixRatingWidget, { widget }).text();

        expect(text).toContain('12,999 reseñas');
        expect(text).toContain('1,199');
    });

    it('writes stored times, unless the caller names a locale', () => {
        pageProps.kinetix_config = { timezone: 'UTC', display_timezone: 'UTC' };
        const at = '2026-12-16 15:05:00';

        expect(plain(useKinetixZonedTime().format(at))).toBe(
            '16 dic 2026, 3:05 p.m.',
        );
        expect(useKinetixZonedTime({ locale: 'es' }).format(at)).toBe(
            '16 dic 2026, 15:05',
        );

        share({});
        expect(useKinetixZonedTime().format(at)).toBe('16 dic 2026, 15:05');
    });

    it('writes the pickers, unless they are given a locale', () => {
        const value = '2026-12-16T15:05';

        expect(plain(render(KinetixDateTimePicker, { value }).text())).toMatch(
            /03:05 p\.m\./,
        );
        expect(
            render(KinetixDateTimePicker, { value, locale: 'es' }).text(),
        ).toContain('15:05');
        expect(
            render(KinetixDatePicker, { value: '2026-12-16' }).text(),
        ).toContain('16 dic 2026');
        // 12-hour clock: the region's, not the bare language's.
        expect(
            render(KinetixTimePicker, { value: '15:05' }).text(),
        ).not.toContain('15:05');
    });

    it('names the days of the business hours', () => {
        expect(render(KinetixBusinessHours, { value: null }).text()).toContain(
            'lunes',
        );
    });

    it('writes the calendar in the app language and region, not the browser one', () => {
        vi.useFakeTimers();
        vi.setSystemTime(new Date('2026-06-15T12:00:00Z'));
        const calendar = {
            heading: null,
            timezone: 'UTC',
            events: [
                {
                    id: 1,
                    title: 'Ronda',
                    start: '2026-06-15T15:05:00+00:00',
                    end: null,
                    allDay: false,
                    color: null,
                    url: null,
                    description: null,
                },
            ],
        };
        const text = (props: Record<string, unknown> = {}) =>
            plain(
                render(KinetixEventCalendar, {
                    calendar,
                    view: 'day',
                    ...props,
                }).text(),
            );

        expect(text()).toContain('junio');
        expect(text()).toContain('3 p.m.');
        expect(text({ locale: 'en-US' })).toContain('June');
    });
});

/**
 * A component that formats with the bare language, or with the browser's own,
 * disagrees with everything the server formatted on the same page.
 */
describe('published code formats through the region', () => {
    const root = join(__dirname, '../../../resources/js');
    const files = (dir: string): string[] =>
        readdirSync(dir, { withFileTypes: true }).flatMap((entry) => {
            const path = join(dir, entry.name);

            if (entry.isDirectory()) {
                return files(path);
            }

            return /\.(vue|ts)$/.test(entry.name) ? [path] : [];
        });

    // The fallback of a pure helper that has no page to read.
    const allowed = ['composables/kinetixLogFormat.ts'];

    it('never calls toLocaleString() without a locale, nor Intl with the i18n one', () => {
        const offenders = files(root)
            .filter((file) => !allowed.includes(relative(root, file)))
            .filter((file) => {
                const code = readFileSync(file, 'utf8');
                const i18nLocale = /\blocale\b[^}\n]*\} = useI18n\(/.test(code);

                return (
                    /\.toLocale(Date|Time)?String\(\s*(\)|undefined|props\.locale)/.test(
                        code,
                    ) ||
                    (i18nLocale &&
                        /Intl\.(NumberFormat|DateTimeFormat)\(\s*locale\.value/.test(
                            code,
                        ))
                );
            })
            .map((file) => relative(root, file));

        expect(offenders).toEqual([]);
    });
});
