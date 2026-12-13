<script setup lang="ts">
import { onMounted } from 'vue';
import { useKinetixCookieConsent } from '@/composables/useKinetixCookieConsent';
import { useKinetixLazyWhenEnabled } from '@/composables/useKinetixLazyHost';
import type { KinetixCookieConsentProps } from '@/types/kinetix';
import { KINETIX_COOKIE_CONSENT_BODY } from './kinetixLayoutBodyLoaders';

/**
 * A shadcn-styled cookie consent bar. Mount once in your layout — it shows
 * until the visitor accepts or declines, then remembers the choice via a
 * plain browser cookie (no server round-trip) and stays hidden. Configured
 * via `config('kinetix.cookie_consent')`: accept/decline, plus a Preferences
 * dialog with one switch per category when `cookie_consent.categories` lists
 * some (analytics, marketing…).
 *
 * Props (`message`, `policyUrl`, `policyLabel`, `acceptLabel`, `declineLabel`,
 * `preferencesLabel`) override the config's text for this mount; the
 * `message` and `actions` slots replace those parts of the bar.
 *
 * The bar's code downloads only for a visitor who still has to choose (or
 * when `useKinetixCookieConsent().visible` is set to show it again).
 */
defineOptions({ inheritAttrs: false });

const props = defineProps<KinetixCookieConsentProps>();

const { visible, checkConsent } = useKinetixCookieConsent();

// The cookie is read on mount, as the bar always did: the server never
// renders it.
onMounted(checkConsent);

const { active, component: Body } = useKinetixLazyWhenEnabled(
    KINETIX_COOKIE_CONSENT_BODY,
    () => visible.value,
);
</script>

<template>
    <component :is="Body" v-if="active" v-bind="{ ...$attrs, ...props }">
        <template v-for="(_, name) in $slots" #[name]="scope">
            <slot :name="name" v-bind="scope ?? {}" />
        </template>
    </component>
</template>
