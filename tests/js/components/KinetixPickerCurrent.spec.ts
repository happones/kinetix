import { mount } from '@vue/test-utils';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import KinetixCalendar from '@/components/KinetixCalendar.vue';
import KinetixDateTimePicker from '@/components/KinetixDateTimePicker.vue';
import KinetixMonthPicker from '@/components/KinetixMonthPicker.vue';
import KinetixRangeCalendar from '@/components/KinetixRangeCalendar.vue';
import KinetixTimePicker from '@/components/KinetixTimePicker.vue';
import KinetixWeekCalendar from '@/components/KinetixWeekCalendar.vue';
import KinetixYearPicker from '@/components/KinetixYearPicker.vue';
import { localeUsesTwelveHourClock } from '@/composables/kinetixZonedTime';
import { i18n } from './i18n';

// 12:30 UTC on Dec 14 is already 02:30 on Dec 15 in Kiritimati (UTC+14),
// while the browser (UTC in CI, UTC-6 on a dev machine in Mexico) is still on
// the 14th: the app and the browser disagree on the day.
const INSTANT = new Date(Date.UTC(2026, 11, 14, 12, 30));
const APP_ZONE = 'Pacific/Kiritimati';

const current = (selector = '[aria-current]'): HTMLElement[] =>
    Array.from(document.querySelectorAll<HTMLElement>(selector));
const texts = (els: HTMLElement[]): string[] =>
    els.map((el) => el.textContent?.trim() ?? '');

const mountInline = (component: any, props: Record<string, unknown>) =>
    mount(component, {
        props,
        attachTo: document.body,
        global: { plugins: [i18n] },
    });

const mountOpen = async (component: any, props: Record<string, unknown>) => {
    const wrapper = mountInline(component, props);

    await wrapper.get('button').trigger('click');
    await wrapper.vm.$nextTick();

    return wrapper;
};

beforeEach(() => {
    vi.useFakeTimers({ shouldAdvanceTime: true });
    vi.setSystemTime(INSTANT);
});

afterEach(() => {
    vi.useRealTimers();
    document.body.innerHTML = '';
});

describe('calendars mark today in the app timezone', () => {
    it.each([
        ['KinetixCalendar', KinetixCalendar, {}],
        ['KinetixRangeCalendar', KinetixRangeCalendar, {}],
        ['KinetixWeekCalendar', KinetixWeekCalendar, { weekStartsOn: 1 }],
    ])('%s marks the 15th, not the browser 14th', (_, component, extra) => {
        const w = mountInline(component, { timezone: APP_ZONE, ...extra });

        const marked = current('[aria-current="date"]');

        expect(texts(marked)).toEqual(['15']);
        // The calendar library's own mark reads the browser zone: the 14th.
        expect(texts(current('[data-today]'))).not.toContain('15');
        expect(marked[0].className).toContain('ring-1');

        w.unmount();
    });

    it('marks today once when two months are shown side by side', () => {
        // Dec 1 in the app zone: also a grey day at the end of November.
        vi.setSystemTime(new Date(Date.UTC(2026, 10, 30, 12, 0)));

        const w = mountInline(KinetixCalendar, {
            timezone: APP_ZONE,
            numberOfMonths: 2,
            value: '2026-11-20',
        });

        expect(texts(current('[aria-current="date"]'))).toEqual(['1']);

        w.unmount();
    });

    it('marks nothing with highlightCurrent off', () => {
        const w = mountInline(KinetixCalendar, {
            timezone: APP_ZONE,
            highlightCurrent: false,
        });

        expect(current()).toEqual([]);

        w.unmount();
    });
});

describe('month and year grids mark the current one', () => {
    it('MonthPicker marks this month in its year only', async () => {
        const w = await mountOpen(KinetixMonthPicker, {
            timezone: APP_ZONE,
            locale: 'en-US',
        });

        expect(texts(current('[aria-current="date"]'))).toEqual(['Dec']);

        w.unmount();

        const other = await mountOpen(KinetixMonthPicker, {
            timezone: APP_ZONE,
            locale: 'en-US',
            value: '2025-03',
        });

        expect(current('[aria-current]')).toEqual([]);

        other.unmount();
    });

    it('YearPicker marks this year, read in the app timezone', async () => {
        // Already 2027 in the app zone, still 2026 in the browser.
        vi.setSystemTime(new Date(Date.UTC(2026, 11, 31, 12, 0)));

        const w = await mountOpen(KinetixYearPicker, { timezone: APP_ZONE });

        expect(texts(current('[aria-current="date"]'))).toEqual(['2027']);

        w.unmount();
    });

    it('marks nothing with highlightCurrent off', async () => {
        const w = await mountOpen(KinetixMonthPicker, {
            timezone: APP_ZONE,
            highlightCurrent: false,
        });

        expect(current()).toEqual([]);

        w.unmount();
    });
});

describe('time columns mark the current time', () => {
    it('TimePicker marks the hour and the minute step it falls in', async () => {
        const w = await mountOpen(KinetixTimePicker, {
            timezone: APP_ZONE,
            hour12: false,
            minuteStep: 15,
        });

        // 02:30 in the app zone.
        expect(texts(current('[aria-current="time"]'))).toEqual(['02', '30']);

        w.unmount();
    });

    it('marks the 12-hour hour and its half of the day', async () => {
        const w = await mountOpen(KinetixTimePicker, {
            timezone: APP_ZONE,
            hour12: true,
            minuteStep: 5,
        });

        expect(texts(current('[aria-current="time"]'))).toEqual([
            '02',
            '30',
            'AM',
        ]);

        w.unmount();
    });

    it('marks nothing with highlightCurrent off', async () => {
        const w = await mountOpen(KinetixTimePicker, {
            timezone: APP_ZONE,
            highlightCurrent: false,
        });

        expect(current()).toEqual([]);

        w.unmount();
    });

    it('DateTimePicker marks today and the current time while today is chosen', async () => {
        const w = await mountOpen(KinetixDateTimePicker, {
            timezone: APP_ZONE,
            hour12: false,
        });

        expect(texts(current('[aria-current="date"]'))).toEqual(['15']);
        expect(texts(current('[aria-current="time"]'))).toEqual(['02', '30']);

        w.unmount();
    });

    it('DateTimePicker drops the time mark on another day', async () => {
        const w = await mountOpen(KinetixDateTimePicker, {
            timezone: APP_ZONE,
            hour12: false,
            value: '2026-12-10T09:00',
        });

        expect(current('[aria-current="time"]')).toEqual([]);
        expect(texts(current('[aria-current="date"]'))).toEqual(['15']);

        w.unmount();
    });
});

describe('the clock follows the locale unless hour12 says', () => {
    it('knows which locales write a 12-hour clock', () => {
        expect(localeUsesTwelveHourClock('en-US')).toBe(true);
        expect(localeUsesTwelveHourClock('es')).toBe(false);
        expect(localeUsesTwelveHourClock('de')).toBe(false);
        expect(localeUsesTwelveHourClock('not a locale')).toBe(
            localeUsesTwelveHourClock(null),
        );
    });

    it.each([
        ['es', null, '14:30'],
        ['en-US', null, '02:30 PM'],
        ['es', true, '02:30 PM'],
        ['en-US', false, '14:30'],
    ])('TimePicker in %s with hour12=%s shows %s', (locale, hour12, label) => {
        const w = mountInline(KinetixTimePicker, {
            value: '14:30',
            locale,
            hour12,
        });

        expect(w.get('button').text()).toBe(label);

        w.unmount();
    });

    it('shows no AM/PM column in a 24-hour locale', async () => {
        const w = await mountOpen(KinetixTimePicker, { locale: 'es' });

        expect(
            Array.from(document.querySelectorAll('button')).some(
                (b) => b.textContent?.trim() === 'PM',
            ),
        ).toBe(false);

        w.unmount();
    });

    it('DateTimePicker writes its value on the locale clock', () => {
        const es = mountInline(KinetixDateTimePicker, {
            value: '2026-12-14T14:30',
            locale: 'es',
        });
        const en = mountInline(KinetixDateTimePicker, {
            value: '2026-12-14T14:30',
            locale: 'en-US',
        });

        expect(es.get('button').text()).toContain('14:30');
        expect(en.get('button').text()).toContain('02:30 PM');

        es.unmount();
        en.unmount();
    });
});
