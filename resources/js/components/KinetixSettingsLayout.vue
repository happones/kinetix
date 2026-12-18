<script setup lang="ts">
import type { KinetixSectionNavItem } from '@/types/kinetix';
import KinetixPageHeader from './KinetixPageHeader.vue';
import KinetixSectionNav from './KinetixSectionNav.vue';

/**
 * A settings-style page: a heading, the menu of its sections and the current
 * section's content. `sidebar` puts the menu beside the content from `lg` up
 * (one scrolling row of sections on a phone); `tabs` puts it above the
 * content at every width.
 */
withDefaults(
    defineProps<{
        title: string;
        description?: string | null;
        items: KinetixSectionNavItem[];
        /** The menu's accessible name. */
        label?: string;
        variant?: 'sidebar' | 'tabs';
        /** `prefix` also marks a section current on the pages below it. */
        match?: 'exact' | 'prefix';
    }>(),
    {
        description: null,
        label: undefined,
        variant: 'sidebar',
        match: 'exact',
    },
);
</script>

<template>
    <div class="min-w-0" data-kinetix-settings-layout :data-variant="variant">
        <KinetixPageHeader :heading="title" :description="description">
            <template v-if="$slots.actions" #default>
                <slot name="actions" />
            </template>
        </KinetixPageHeader>

        <div
            v-if="variant === 'sidebar'"
            class="gap-4 lg:flex-row lg:gap-12 flex flex-col"
        >
            <aside
                class="pb-3 lg:w-56 lg:shrink-0 lg:border-b-0 lg:pb-0 w-full border-b border-border"
            >
                <KinetixSectionNav
                    :items="items"
                    :label="label"
                    :match="match"
                    variant="sidebar"
                />
            </aside>

            <section class="min-w-0 space-y-12 flex-1">
                <slot />
            </section>
        </div>

        <template v-else>
            <KinetixSectionNav
                class="mb-6"
                :items="items"
                :label="label"
                :match="match"
                variant="tabs"
            />

            <section class="min-w-0 space-y-12">
                <slot />
            </section>
        </template>
    </div>
</template>
