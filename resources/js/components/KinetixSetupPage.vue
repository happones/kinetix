<script setup lang="ts">
import { computed, ref } from 'vue';
import { provideKinetixSetupPage } from '@/composables/useKinetixSetupPage';
import WizardBackButton from './Wizard/WizardBackButton.vue';
import WizardProgressLine from './Wizard/WizardProgressLine.vue';

/**
 * The page an account setup lives in: a screen of its own that reads like a
 * dialog, with nothing of the app around it. Put a guided wizard in it, on
 * its own or inside a form; its back arrow and progress line move up to this
 * page's header.
 *
 * Three independent choices: `layout` (a centered panel, or a header across
 * the whole screen), `surface` (the content on a card with a shadow, or plain)
 * and `width`. On a phone the content always takes the full width, without
 * border or shadow.
 *
 * Slots: `default`; `exit`, at the end of the header (a "Leave" link or
 * button); `footer`, under the content (help, terms).
 */
const props = withDefaults(
    defineProps<{
        /** A few words at the center of the header. */
        title?: string | null;
        /**
         * `panel`: header and content together, centered like a dialog.
         * `full`: the header spans the screen, the content sits below it.
         */
        layout?: 'panel' | 'full';
        /** `card`: border and shadow. `plain`: on the page itself. */
        surface?: 'card' | 'plain';
        /**
         * How wide the content gets: `sm` (28rem), `md` (40rem), `lg` (52rem),
         * `xl` (68rem) or any CSS length.
         */
        width?: 'sm' | 'md' | 'lg' | 'xl' | (string & {});
    }>(),
    { title: null, layout: 'panel', surface: 'card', width: 'md' },
);

const root = ref<HTMLElement | null>(null);
const controls = provideKinetixSetupPage(root);

const WIDTHS: Record<string, string> = {
    sm: '28rem',
    md: '40rem',
    lg: '52rem',
    xl: '68rem',
};

const full = computed(() => props.layout === 'full');
const maxWidth = computed(() => ({
    maxWidth: WIDTHS[props.width] ?? props.width,
}));
const surfaceClass = computed(() =>
    props.surface === 'card'
        ? 'sm:rounded-2xl sm:border sm:border-border sm:bg-card sm:shadow-xl'
        : '',
);
</script>

<template>
    <div
        ref="root"
        data-kinetix-setup-page
        class="flex min-h-svh w-full flex-col items-center overflow-x-clip bg-background text-foreground"
        :class="[
            surface === 'card' ? 'sm:bg-muted dark:sm:bg-background' : '',
            full ? '' : 'sm:justify-center sm:p-6',
        ]"
    >
        <!-- The panel (`panel`), or the whole screen (`full`). -->
        <div
            class="flex w-full flex-col"
            :class="full ? 'flex-1' : ['sm:overflow-clip', surfaceClass]"
            :style="full ? undefined : maxWidth"
        >
            <header
                class="w-full bg-background"
                :class="full ? 'top-0 sticky z-10' : 'sm:bg-transparent'"
            >
                <div
                    class="gap-2 h-14 px-2 sm:px-3 grid grid-cols-[minmax(2.25rem,1fr)_auto_minmax(2.25rem,1fr)] items-center"
                >
                    <div>
                        <WizardBackButton
                            v-if="controls?.canGoBack"
                            :disabled="controls.busy"
                            @click="controls.back()"
                        />
                    </div>
                    <p
                        class="text-sm font-medium min-w-0 truncate text-muted-foreground"
                    >
                        {{ title }}
                    </p>
                    <div class="flex justify-end"><slot name="exit" /></div>
                </div>
                <WizardProgressLine
                    v-if="controls && controls.progress !== null"
                    :value="controls.progress"
                    :text="controls.progressText"
                />
                <div v-else class="h-0.5" />
            </header>

            <div
                class="flex w-full flex-col items-center"
                :class="full ? 'sm:justify-center sm:p-8 flex-1' : ''"
            >
                <main
                    class="px-5 py-7 sm:px-10 sm:py-10 min-w-0 w-full"
                    :class="full ? surfaceClass : ''"
                    :style="full ? maxWidth : undefined"
                >
                    <slot />
                </main>
                <footer
                    v-if="full && $slots.footer"
                    class="px-5 py-5 text-sm w-full text-center text-muted-foreground"
                    :style="maxWidth"
                >
                    <slot name="footer" />
                </footer>
            </div>
        </div>

        <footer
            v-if="!full && $slots.footer"
            class="px-5 py-5 text-sm w-full text-center text-muted-foreground"
            :style="maxWidth"
        >
            <slot name="footer" />
        </footer>
    </div>
</template>
