<script setup lang="ts">
import { useKinetixText } from '@/composables/useKinetixText';
import type {
    KinetixApiLog,
    KinetixChannelWebhookLog,
    KinetixWebhookLog,
} from '@/types/kinetix';
import KinetixModal from '../primitives/KinetixModal.vue';
import LogDetail from './LogDetail.vue';

defineProps<{
    open: boolean;
    webhook: KinetixWebhookLog | null;
    api: KinetixApiLog | null;
    channel?: KinetixChannelWebhookLog | null;
}>();

const emit = defineEmits<{
    (e: 'update:open', open: boolean): void;
    (e: 'redeliver', log: KinetixWebhookLog): void;
    (e: 'filter-token', log: KinetixApiLog): void;
    (e: 'attempt', log: KinetixWebhookLog): void;
}>();

const { t } = useKinetixText();
</script>

<template>
    <KinetixModal
        :open="open"
        :title="t('kinetix.logs_detail')"
        max-width="sm:max-w-2xl"
        scroll-body
        @update:open="emit('update:open', $event)"
    >
        <LogDetail
            :webhook="webhook"
            :api="api"
            :channel="channel"
            @redeliver="emit('redeliver', $event)"
            @filter-token="emit('filter-token', $event)"
            @attempt="emit('attempt', $event)"
        />
    </KinetixModal>
</template>
