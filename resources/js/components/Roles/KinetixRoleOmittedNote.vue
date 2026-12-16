<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import KinetixAlert from '../KinetixAlert.vue';

/**
 * In a role editor opened by Duplicate: how many of the source's permissions
 * the viewer can't grant and the copy left out, so it isn't taken for the
 * original. Renders nothing when nothing was left out.
 */
defineProps<{ count: number }>();

const { t } = useI18n();
</script>

<template>
    <KinetixAlert
        v-if="count > 0"
        color="warning"
        :description="t('kinetix.role_duplicate_omitted', { count }, count)"
        data-test="role-duplicate-omitted"
    />
</template>
