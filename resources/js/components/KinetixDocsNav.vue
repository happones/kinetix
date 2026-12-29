<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import type { KinetixDocsNavGroup, KinetixDocsPage } from '@/types/kinetix';
import ApiMethod from './Docs/ApiMethod.vue';

/**
 * A docs section's pages, by group: the sidebar on wide screens and the
 * "Menu" disclosure on narrow ones. In an API reference the open page lists
 * its `endpoints` under it.
 */
defineProps<{
    groups: KinetixDocsNavGroup[];
    label: string;
    endpoints?: KinetixDocsPage['toc'];
    /** The endpoint being read. */
    activeId?: string;
}>();

const emit = defineEmits<{ navigate: [id: string] }>();
</script>

<template>
    <nav :aria-label="label" class="space-y-5">
        <div v-for="group in groups" :key="group.title">
            <p
                v-if="group.title"
                class="mb-1.5 px-2 text-xs font-semibold tracking-wide text-muted-foreground uppercase"
            >
                {{ group.title }}
            </p>
            <ul class="space-y-0.5">
                <li v-for="page in group.pages" :key="page.url">
                    <Link
                        :href="page.url"
                        :aria-current="page.active ? 'page' : undefined"
                        :class="[
                            'px-2 py-1.5 text-sm block rounded-md transition-colors',
                            page.active
                                ? 'font-medium bg-accent text-foreground'
                                : 'text-muted-foreground hover:bg-accent/60 hover:text-foreground',
                        ]"
                    >
                        {{ page.title }}
                    </Link>
                    <ul
                        v-if="page.active && endpoints?.length"
                        class="my-1 ml-3 pl-2 space-y-0.5 border-l border-border"
                    >
                        <li v-for="entry in endpoints" :key="entry.id">
                            <a
                                :href="`#${entry.id}`"
                                :aria-current="
                                    entry.id === activeId
                                        ? 'location'
                                        : undefined
                                "
                                :class="[
                                    'gap-2 px-2 py-1 text-xs flex items-baseline rounded-md transition-colors',
                                    entry.id === activeId
                                        ? 'font-medium bg-accent/60 text-foreground'
                                        : 'text-muted-foreground hover:bg-accent/60 hover:text-foreground',
                                ]"
                                @click.exact.prevent="
                                    emit('navigate', entry.id)
                                "
                            >
                                <ApiMethod
                                    v-if="entry.method"
                                    :method="entry.method"
                                />
                                <span class="min-w-0 leading-5">
                                    {{ entry.text }}
                                </span>
                            </a>
                        </li>
                    </ul>
                </li>
            </ul>
        </div>
    </nav>
</template>
