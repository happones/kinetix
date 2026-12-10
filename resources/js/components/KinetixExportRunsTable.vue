<script setup lang="ts">
import { onMounted } from 'vue';
import { useI18n } from 'vue-i18n';
import { useKinetixExportRuns } from '@/composables/useKinetixExportRuns';
import KinetixAlert from './KinetixAlert.vue';
import KinetixTable from './KinetixTable.vue';

/**
 * The export history: the current member's exports in the current team, with
 * status, rows, download, cancel and retry. Needs
 * `kinetix.exports.history.enabled`. Polls while an export is queued or
 * running; an export button on the same page refreshes it at once.
 */
const props = withDefaults(
    defineProps<{
        /** Milliseconds between polls while an export is active; 0 turns polling off. */
        poll?: number;
    }>(),
    { poll: 5000 },
);

const { t } = useI18n();
const { table, loading, failed, start } = useKinetixExportRuns({
    poll: props.poll,
});

onMounted(start);
</script>

<template>
    <div>
        <KinetixTable v-if="table" :table="table" />
        <p
            v-else-if="loading"
            class="text-sm text-muted-foreground"
            role="status"
        >
            {{ t('kinetix.export_runs_loading') }}
        </p>
        <KinetixAlert v-else-if="failed" color="danger">
            {{ t('kinetix.export_runs_load_failed') }}
        </KinetixAlert>
    </div>
</template>
