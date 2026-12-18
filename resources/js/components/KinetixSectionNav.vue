<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { computed, nextTick, onMounted, ref } from 'vue';
import type { Component } from 'vue';
import { useI18n } from 'vue-i18n';
import { resolveIcon } from '@/composables/useKinetixIcons';
import {
    buttonVariants,
    tabsListClass,
    tabsTriggerClass,
} from '@/composables/useKinetixShadcnVariants';
import type { KinetixSectionNavItem } from '@/types/kinetix';

/**
 * The section menu of a settings-style page. `sidebar` is a column beside the
 * content from `lg` up and one row that scrolls sideways below it, so a long
 * menu never pushes the page under the fold on a phone. `tabs` is one row of
 * tabs at every width. Each section is a link: the current one carries
 * `aria-current="page"`.
 */
const props = withDefaults(
    defineProps<{
        items: KinetixSectionNavItem[];
        /** The menu's accessible name. */
        label?: string;
        variant?: 'sidebar' | 'tabs';
        /** `prefix` also marks a section current on the pages below it. */
        match?: 'exact' | 'prefix';
    }>(),
    { label: undefined, variant: 'sidebar', match: 'exact' },
);

const { t } = useI18n();
const page = usePage();
const list = ref<HTMLElement | null>(null);

const urlOf = (href: KinetixSectionNavItem['href']): string =>
    typeof href === 'string' ? href : href.url;

/** The path of a URL, absolute or not, without its query, hash or end slash. */
const pathOf = (url: string): string => {
    let path = url;

    try {
        path = new URL(url, 'http://kinetix.invalid').pathname;
    } catch {
        path = url.split(/[?#]/)[0];
    }

    return path.length > 1 ? path.replace(/\/+$/, '') : path;
};

/**
 * Whether a section path covers the current path. With `prefix`, only the
 * most specific section covering it counts, so `/settings` does not light up
 * beside `/settings/users` on `/settings/users/42`.
 */
const covers = (path: string, current: string): boolean =>
    path === current ||
    (props.match === 'prefix' &&
        (path === '/' || current.startsWith(`${path}/`)));

const sections = computed(() => {
    const current = pathOf(String(page.url ?? ''));
    const entries = props.items.map((item) => {
        const url = urlOf(item.href);

        return { item, url, path: pathOf(url) };
    });
    const best = entries
        .filter((entry) => covers(entry.path, current))
        .reduce<
            string | null
        >((longest, entry) => (longest === null || entry.path.length > longest.length ? entry.path : longest), null);

    return entries.map(({ item, url, path }) => ({
        item,
        url,
        active: item.active ?? path === best,
        icon: (typeof item.icon === 'string'
            ? resolveIcon(item.icon)
            : (item.icon ?? null)) as Component | null,
    }));
});

onMounted(() =>
    nextTick(() => {
        const row = list.value;
        const current = row?.querySelector<HTMLElement>(
            '[aria-current="page"]',
        );

        if (!row || !current || row.scrollWidth <= row.clientWidth) {
            return;
        }

        // Centre it in the row without scrolling the page.
        row.scrollLeft =
            current.offsetLeft - (row.clientWidth - current.offsetWidth) / 2;
    }),
);
</script>

<template>
    <nav
        :aria-label="label ?? t('kinetix.sections')"
        class="min-w-0"
        data-kinetix-section-nav
        :data-variant="variant"
    >
        <ul
            ref="list"
            :class="
                variant === 'tabs'
                    ? [tabsListClass, 'flex w-fit']
                    : 'gap-1 lg:flex-col lg:overflow-visible flex [scrollbar-width:none] overflow-x-auto [&::-webkit-scrollbar]:hidden'
            "
        >
            <li
                v-for="section in sections"
                :key="section.url"
                :class="variant === 'tabs' ? 'flex' : 'lg:shrink shrink-0'"
            >
                <Link
                    :href="section.url"
                    :aria-current="section.active ? 'page' : undefined"
                    :data-state="
                        variant === 'tabs'
                            ? section.active
                                ? 'active'
                                : 'inactive'
                            : undefined
                    "
                    :class="
                        variant === 'tabs'
                            ? [tabsTriggerClass, 'h-7']
                            : [
                                  buttonVariants({ variant: 'ghost' }),
                                  'lg:w-full justify-start whitespace-nowrap',
                                  section.active
                                      ? 'bg-muted text-foreground'
                                      : 'text-muted-foreground hover:text-foreground',
                              ]
                    "
                >
                    <component
                        :is="section.icon"
                        v-if="section.icon"
                        class="size-4 shrink-0"
                        aria-hidden="true"
                    />
                    {{ section.item.title }}
                </Link>
            </li>
        </ul>
    </nav>
</template>
