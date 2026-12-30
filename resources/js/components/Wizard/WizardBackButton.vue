<script setup lang="ts">
import { ArrowLeft } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import KinetixButton from '../KinetixButton.vue';
import KinetixTooltip from '../primitives/KinetixTooltip.vue';

defineProps<{ disabled?: boolean }>();

const { t } = useI18n();
</script>

<template>
    <KinetixTooltip label :text="t('kinetix.wizard_back')">
        <KinetixButton
            variant="ghost"
            size="icon"
            :disabled="disabled"
            :aria-label="t('kinetix.wizard_back')"
            data-test="wizard-back"
        >
            <ArrowLeft aria-hidden="true" class="rtl:rotate-180" />
        </KinetixButton>
    </KinetixTooltip>
</template>
