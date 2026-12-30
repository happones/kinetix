<script setup lang="ts">
import {
    computed,
    defineAsyncComponent,
    nextTick,
    onMounted,
    ref,
    useId,
    watch,
} from 'vue';
import { useI18n } from 'vue-i18n';
import { toast } from 'vue-sonner';
import { useKinetixReportSchedules } from '@/composables/useKinetixReportSchedules';
import {
    reportParameterErrors,
    useKinetixReportTypes,
} from '@/composables/useKinetixReportTypes';
import { buttonVariants } from '@/composables/useKinetixShadcnVariants';
import KinetixSelect from './KinetixSelect.vue';
import KinetixTable from './KinetixTable.vue';

// The forms engine loads only when the chosen report asks for parameters.
const KinetixSchemaFields = defineAsyncComponent(
    () => import('./Form/KinetixSchemaFields.vue'),
);

/**
 * Live table of scheduled/recurring report definitions, plus a compact form
 * to create new ones; a report with a parameter schema shows its form under
 * the row (a period is kept as a preset, so every firing exports the period
 * it means then). Each firing produces a `ReportRun` row visible in
 * `<KinetixReportRunsTable>`. Enable/disable and delete/run-now ride on the
 * generic `<KinetixTable>` toggle-column/action plumbing.
 */
const { t } = useI18n();
const id = useId();
const { table, loading, start, create } = useKinetixReportSchedules();
const { types, load: loadTypes } = useKinetixReportTypes();

onMounted(() => {
    start();
    loadTypes();
});

const reportOptions = computed<Record<string, string>>(() =>
    Object.fromEntries(types.value.map((type) => [type.token, type.label])),
);

// The schedule's cadences (`ReportFrequency`), in the reader's language.
const frequencyOptions = computed<Record<string, string>>(() =>
    Object.fromEntries(
        (['once', 'daily', 'weekly', 'monthly'] as const).map((frequency) => [
            frequency,
            t(`kinetix.report_frequency_${frequency}`),
        ]),
    ),
);

const selectedReport = ref<string | null>(null);
const selectedFrequency = ref<string>('daily');
const creating = ref(false);

const selectedType = computed(
    () =>
        types.value.find((type) => type.token === selectedReport.value) ?? null,
);
const parameters = ref<Record<string, unknown>>({});
const parameterErrors = ref<Record<string, string>>({});
const fields = ref<{ focus: (name: string | null) => void } | null>(null);

// A newly chosen report starts from its fields' defaults.
watch(selectedType, (type) => {
    parameters.value = { ...(type?.parameters?.data ?? {}) };
    parameterErrors.value = {};
});

async function submit(): Promise<void> {
    if (!selectedReport.value) {
        return;
    }

    creating.value = true;

    try {
        await create({
            report: selectedReport.value,
            frequency: selectedFrequency.value,
            ...(selectedType.value?.parameters
                ? { parameters: parameters.value }
                : {}),
        });
        toast.success(t('kinetix.report_schedule_created'));
        selectedReport.value = null;
    } catch (error) {
        const fieldErrors = reportParameterErrors(error);

        if (fieldErrors) {
            parameterErrors.value = fieldErrors;
            await nextTick();
            fields.value?.focus(Object.keys(fieldErrors)[0] ?? null);

            return;
        }

        toast.error(t('kinetix.report_schedule_create_failed'));
    } finally {
        creating.value = false;
    }
}
</script>

<template>
    <div class="space-y-4">
        <div
            class="gap-3 p-4 rounded-lg flex flex-wrap items-end border border-border bg-muted/30"
        >
            <div class="min-w-[12rem] flex-1">
                <label
                    :for="`${id}-report`"
                    class="mb-1 text-xs font-medium block text-muted-foreground"
                >
                    {{ t('kinetix.report_runs_report_column') }}
                </label>
                <KinetixSelect
                    :id="`${id}-report`"
                    :value="selectedReport"
                    :options="reportOptions"
                    :placeholder="t('kinetix.report_schedule_choose_report')"
                    @update:value="selectedReport = $event"
                />
            </div>
            <div class="min-w-[10rem]">
                <label
                    :for="`${id}-frequency`"
                    class="mb-1 text-xs font-medium block text-muted-foreground"
                >
                    {{ t('kinetix.report_schedule_frequency') }}
                </label>
                <KinetixSelect
                    :id="`${id}-frequency`"
                    :value="selectedFrequency"
                    :options="frequencyOptions"
                    @update:value="selectedFrequency = $event"
                />
            </div>
            <button
                type="button"
                :class="buttonVariants({ size: 'sm' })"
                :disabled="!selectedReport || creating"
                @click="submit"
            >
                {{ t('kinetix.report_schedule_create') }}
            </button>
            <div
                v-if="selectedType?.parameters"
                class="basis-full"
                data-test="report-schedule-parameters"
            >
                <KinetixSchemaFields
                    ref="fields"
                    v-model="parameters"
                    :form="selectedType.parameters"
                    :errors="parameterErrors"
                    id-base="kinetix-report-schedule-parameters"
                />
            </div>
        </div>

        <KinetixTable v-if="table" :table="table" />
        <p v-else-if="loading" class="text-sm text-muted-foreground">
            {{ t('kinetix.report_runs_loading') }}
        </p>
    </div>
</template>
