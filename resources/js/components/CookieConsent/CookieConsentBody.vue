<script setup lang="ts">
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { useKinetixCookieConsent } from '@/composables/useKinetixCookieConsent';
import { useKinetixLazyWhenEnabled } from '@/composables/useKinetixLazyHost';
import type { KinetixCookieConsentProps } from '@/types/kinetix';
import KinetixButton from '../KinetixButton.vue';
import { KINETIX_COOKIE_PREFERENCES } from '../kinetixLayoutBodyLoaders';

/**
 * The cookie consent bar itself, loaded by `<KinetixCookieConsent>` only for
 * a visitor who still has to choose. It remembers the choice via a plain
 * browser cookie (no server round-trip) and stays hidden.
 *
 * Text: a prop wins, then `cookie_consent.message` / `policy_url`, then the
 * Kinetix default. The `message` and `actions` slots replace those parts.
 */
// The bar and its dialog are two roots: attributes go on the bar.
defineOptions({ inheritAttrs: false });

const props = defineProps<KinetixCookieConsentProps>();

defineSlots<{
    message?: (scope: {
        policyUrl: string | null;
        policyLabel: string;
    }) => unknown;
    actions?: (scope: {
        accept: () => void;
        decline: () => void;
        openPreferences: () => void;
        hasCategories: boolean;
    }) => unknown;
}>();

const { t } = useI18n();
const {
    config,
    categories,
    visible,
    checked,
    preferencesOpen,
    checkConsent,
    accept,
    decline,
    openPreferences,
} = useKinetixCookieConsent();

const message = computed(
    () =>
        props.message ??
        config.value.message ??
        t('kinetix.cookie_consent_message'),
);
const policyUrl = computed(
    () =>
        (props.policyUrl === undefined
            ? config.value.policyUrl
            : props.policyUrl) ?? null,
);
const policyLabel = computed(
    () => props.policyLabel ?? t('kinetix.cookie_consent_policy_link'),
);
const hasCategories = computed(() => categories.value.length > 0);

// The dialog's code downloads the first time the visitor opens it.
const { active: preferencesActive, component: Preferences } =
    useKinetixLazyWhenEnabled(
        KINETIX_COOKIE_PREFERENCES,
        () => preferencesOpen.value,
    );

// The host shell has normally read the cookie already; reading it again here
// would undo a host showing the bar again (`visible = true`) after a choice.
onMounted(() => {
    if (!checked.value) {
        checkConsent();
    }
});

/*
 * While the bar shows it sits over the edge of the page, where a form's last
 * button usually is ("Delete team" was out of reach until the visitor chose).
 * Its height is reserved as padding on <body> so everything can still be
 * scrolled clear of it, and given back when it goes.
 */
const bar = ref<HTMLElement | null>(null);
let observer: ResizeObserver | null = null;
let reserved: 'paddingTop' | 'paddingBottom' | null = null;
let previous = '';

function reserve(height: number): void {
    if (typeof document === 'undefined') {
        return;
    }

    if (reserved !== null) {
        document.body.style[reserved] = previous;
        reserved = null;
    }

    if (height > 0) {
        reserved =
            config.value.position === 'top' ? 'paddingTop' : 'paddingBottom';
        previous = document.body.style[reserved];
        document.body.style[reserved] = `${height}px`;
    }
}

watch(bar, (element) => {
    observer?.disconnect();
    observer = null;

    if (element === null) {
        reserve(0);

        return;
    }

    reserve(element.offsetHeight);

    if (typeof ResizeObserver !== 'undefined') {
        observer = new ResizeObserver(() => reserve(element.offsetHeight));
        observer.observe(element);
    }
});

onBeforeUnmount(() => {
    observer?.disconnect();
    reserve(0);
});
</script>

<template>
    <Transition
        enter-active-class="transition-all duration-300"
        enter-from-class="opacity-0 translate-y-4"
        leave-active-class="transition-all duration-200"
        leave-to-class="opacity-0 translate-y-4"
    >
        <!-- The strip spans the viewport but lets clicks through to the page;
             only the card itself takes them. -->
        <div
            v-if="visible"
            v-bind="$attrs"
            ref="bar"
            class="inset-x-0 p-4 pointer-events-none fixed z-40 flex justify-center"
            :class="config.position === 'top' ? 'top-0' : 'bottom-0'"
            role="region"
            :aria-label="t('kinetix.cookie_consent_label')"
        >
            <div
                class="gap-4 p-4 rounded-xl shadow-2xl max-w-2xl sm:flex-row sm:items-center pointer-events-auto flex w-full flex-col border border-border bg-popover"
            >
                <div class="text-sm flex-1 text-popover-foreground">
                    <slot
                        name="message"
                        :policy-url="policyUrl"
                        :policy-label="policyLabel"
                    >
                        <p>
                            {{ message }}
                            <a
                                v-if="policyUrl"
                                :href="policyUrl"
                                class="ml-1 text-popover-foreground underline underline-offset-2 transition-colors hover:text-primary"
                            >
                                {{ policyLabel }}
                            </a>
                        </p>
                    </slot>
                </div>

                <div
                    class="gap-2 flex shrink-0 flex-wrap items-center justify-end"
                >
                    <slot
                        name="actions"
                        :accept="accept"
                        :decline="decline"
                        :open-preferences="openPreferences"
                        :has-categories="hasCategories"
                    >
                        <KinetixButton
                            v-if="hasCategories"
                            variant="ghost"
                            size="sm"
                            aria-haspopup="dialog"
                            @click="openPreferences"
                        >
                            {{
                                preferencesLabel ??
                                t('kinetix.cookie_consent_preferences')
                            }}
                        </KinetixButton>
                        <KinetixButton
                            variant="outline"
                            size="sm"
                            @click="decline"
                        >
                            {{
                                declineLabel ??
                                t('kinetix.cookie_consent_decline')
                            }}
                        </KinetixButton>
                        <KinetixButton size="sm" @click="accept">
                            {{
                                acceptLabel ??
                                t('kinetix.cookie_consent_accept')
                            }}
                        </KinetixButton>
                    </slot>
                </div>
            </div>
        </div>
    </Transition>

    <component :is="Preferences" v-if="hasCategories && preferencesActive" />
</template>
