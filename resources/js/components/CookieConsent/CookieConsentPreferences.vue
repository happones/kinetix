<script setup lang="ts">
import { ref, useId, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { useKinetixCookieConsent } from '@/composables/useKinetixCookieConsent';
import KinetixButton from '../KinetixButton.vue';
import KinetixBadge from '../primitives/KinetixBadge.vue';
import KinetixModal from '../primitives/KinetixModal.vue';
import KinetixSwitch from '../primitives/KinetixSwitch.vue';

/**
 * The cookie Preferences dialog: one switch per configured category, the
 * required ones locked on. Nothing is switched on in advance: it starts from
 * the visitor's saved choice, or from the required categories alone.
 */
const { t } = useI18n();
const { categories, preferencesOpen, allows, choice, accept, decline, save } =
    useKinetixCookieConsent();
const uid = useId();

const selected = ref<Record<string, boolean>>({});

function reset(): void {
    selected.value = Object.fromEntries(
        categories.value.map((category) => [
            category.key,
            category.required ||
                (choice.value !== null && allows(category.key)),
        ]),
    );
}

watch(preferencesOpen, (open) => open && reset(), { immediate: true });

function saveSelected(): void {
    save(
        Object.entries(selected.value)
            .filter(([, on]) => on)
            .map(([key]) => key),
    );
}
</script>

<template>
    <KinetixModal
        v-model:open="preferencesOpen"
        :title="t('kinetix.cookie_consent_preferences_title')"
        :description="t('kinetix.cookie_consent_preferences_description')"
        max-width="sm:max-w-xl"
        scroll-body
    >
        <ul class="divide-y divide-border">
            <li
                v-for="category in categories"
                :key="category.key"
                class="gap-4 py-4 first:pt-0 last:pb-0 flex items-start justify-between"
            >
                <div class="space-y-1 min-w-0 flex-1">
                    <div class="gap-2 flex flex-wrap items-center">
                        <label
                            :for="`${uid}-${category.key}`"
                            class="text-sm font-medium text-foreground"
                        >
                            {{ category.label }}
                        </label>
                        <KinetixBadge
                            v-if="category.required"
                            variant="secondary"
                            size="sm"
                        >
                            {{ t('kinetix.cookie_consent_always_on') }}
                        </KinetixBadge>
                    </div>
                    <div
                        :id="`${uid}-${category.key}-details`"
                        class="space-y-1 text-sm text-muted-foreground"
                    >
                        <p v-if="category.description">
                            {{ category.description }}
                        </p>
                        <p v-if="category.services.length">
                            <span class="font-medium text-foreground">
                                {{ t('kinetix.cookie_consent_services') }}:
                            </span>
                            {{ category.services.join(', ') }}
                        </p>
                        <p v-if="category.cookies.length">
                            <span class="font-medium text-foreground">
                                {{ t('kinetix.cookie_consent_cookies') }}:
                            </span>
                            <code class="text-xs break-all">{{
                                category.cookies.join(', ')
                            }}</code>
                        </p>
                    </div>
                </div>

                <KinetixSwitch
                    :id="`${uid}-${category.key}`"
                    class="mt-0.5"
                    :model-value="selected[category.key] ?? false"
                    :disabled="category.required"
                    :aria-describedby="`${uid}-${category.key}-details`"
                    @update:model-value="selected[category.key] = $event"
                />
            </li>
        </ul>

        <template #footer>
            <KinetixButton variant="outline" @click="decline">
                {{ t('kinetix.cookie_consent_reject_all') }}
            </KinetixButton>
            <KinetixButton variant="outline" @click="saveSelected">
                {{ t('kinetix.cookie_consent_save') }}
            </KinetixButton>
            <KinetixButton @click="accept">
                {{ t('kinetix.cookie_consent_accept_all') }}
            </KinetixButton>
        </template>
    </KinetixModal>
</template>
