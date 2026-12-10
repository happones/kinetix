<script setup lang="ts">
import { defineAsyncComponent, nextTick, onMounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { toast } from 'vue-sonner';
import { kinetixFailureMessage } from '@/composables/kinetixThrottle';
import {
    reportParameterErrors,
    useKinetixReportTypes,
} from '@/composables/useKinetixReportTypes';
import { buttonVariants } from '@/composables/useKinetixShadcnVariants';
import type { ReportTypeData } from '@/types/kinetix';
import KinetixButton from './KinetixButton.vue';
import Card from './primitives/Card.vue';
import CardContent from './primitives/CardContent.vue';
import CardDescription from './primitives/CardDescription.vue';
import CardFooter from './primitives/CardFooter.vue';
import CardHeader from './primitives/CardHeader.vue';
import CardTitle from './primitives/CardTitle.vue';
import KinetixModal from './primitives/KinetixModal.vue';

// The forms engine loads only when a report asks for parameters.
const KinetixSchemaFields = defineAsyncComponent(
    () => import('./Form/KinetixSchemaFields.vue'),
);

/**
 * Lists every registered `Report` type (auto-discovered server-side from
 * `kinetix.reports_center.discover_path`) as a card with a "Run now" button.
 * A report with a parameter schema opens a dialog with its form first.
 * Launching creates a tracked `ReportRun` row — check
 * `<KinetixReportRunsTable>` for its progress.
 */
const { t } = useI18n();
const { types, loading, load, launch } = useKinetixReportTypes();

onMounted(load);

const launching = ref<string | null>(null);

/** The report whose parameters dialog is open. */
const asking = ref<ReportTypeData | null>(null);
const values = ref<Record<string, unknown>>({});
const errors = ref<Record<string, string>>({});
const fields = ref<{ focus: (name: string | null) => void } | null>(null);

function runNow(type: ReportTypeData): void {
    if (type.parameters) {
        values.value = { ...type.parameters.data };
        errors.value = {};
        asking.value = type;

        return;
    }

    void start(type);
}

async function start(
    type: ReportTypeData,
    parameters?: Record<string, unknown>,
): Promise<void> {
    launching.value = type.token;

    try {
        await (parameters
            ? launch(type.token, parameters)
            : launch(type.token));
        toast.success(t('kinetix.report_launched'));
        asking.value = null;
    } catch (error) {
        const fieldErrors = parameters ? reportParameterErrors(error) : null;

        if (fieldErrors) {
            errors.value = fieldErrors;
            await nextTick();
            fields.value?.focus(Object.keys(fieldErrors)[0] ?? null);

            return;
        }

        toast.error(
            kinetixFailureMessage(error, t('kinetix.report_launch_failed')),
        );
    } finally {
        launching.value = null;
    }
}

function submitParameters(): void {
    if (asking.value) {
        void start(asking.value, values.value);
    }
}
</script>

<template>
    <div class="gap-4 sm:grid-cols-2 lg:grid-cols-3 grid grid-cols-1">
        <Card v-for="type in types" :key="type.token">
            <CardHeader>
                <CardTitle>{{ type.label }}</CardTitle>
                <CardDescription v-if="type.description">
                    {{ type.description }}
                </CardDescription>
            </CardHeader>
            <CardContent>
                <span
                    class="text-xs font-medium text-muted-foreground uppercase"
                >
                    {{ type.format }}
                </span>
            </CardContent>
            <CardFooter>
                <button
                    type="button"
                    :class="buttonVariants({ size: 'sm' })"
                    :disabled="launching === type.token"
                    :aria-haspopup="type.parameters ? 'dialog' : undefined"
                    @click="runNow(type)"
                >
                    {{ t('kinetix.run_now') }}
                </button>
            </CardFooter>
        </Card>

        <p
            v-if="!loading && types.length === 0"
            class="text-sm text-muted-foreground"
        >
            {{ t('kinetix.report_launcher_empty') }}
        </p>

        <KinetixModal
            :open="asking !== null"
            :title="asking?.label"
            :description="t('kinetix.report_parameters_hint')"
            :processing="launching !== null"
            placement="top"
            max-width="sm:max-w-lg"
            @update:open="asking = $event ? asking : null"
        >
            <form
                v-if="asking?.parameters"
                id="kinetix-report-parameters"
                novalidate
                data-test="report-parameters"
                @submit.prevent="submitParameters"
            >
                <KinetixSchemaFields
                    ref="fields"
                    v-model="values"
                    :form="asking.parameters"
                    :errors="errors"
                    id-base="kinetix-report-parameters"
                />
            </form>
            <template #footer>
                <KinetixButton
                    variant="outline"
                    :disabled="launching !== null"
                    @click="asking = null"
                >
                    {{ t('kinetix.cancel') }}
                </KinetixButton>
                <KinetixButton
                    type="submit"
                    form="kinetix-report-parameters"
                    :loading="launching !== null"
                >
                    {{ t('kinetix.report_parameters_run') }}
                </KinetixButton>
            </template>
        </KinetixModal>
    </div>
</template>
