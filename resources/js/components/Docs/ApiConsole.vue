<script setup lang="ts">
import { computed, nextTick, onBeforeUnmount, ref, useId, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import {
    changesData,
    invalidParameters,
    requestUrl,
    sendApiRequest,
    useKinetixApiCredentials,
} from '@/composables/useKinetixApiConsole';
import type {
    KinetixApiConsoleInput,
    KinetixApiConsoleResponse,
} from '@/composables/useKinetixApiConsole';
import { isKinetixAbort, kinetixFetch } from '@/composables/useKinetixHttp';
import { inputClass } from '@/composables/useKinetixShadcnVariants';
import type {
    KinetixDocsConsole,
    KinetixDocsRequestForm,
} from '@/types/kinetix';
import KinetixButton from '../KinetixButton.vue';
import KinetixConfirmModal from '../KinetixConfirmModal.vue';
import KinetixJsonInput from '../KinetixJsonInput.vue';
import KinetixLabel from '../KinetixLabel.vue';
import KinetixSelect from '../KinetixSelect.vue';
import KinetixSheet from '../KinetixSheet.vue';
import ConsoleCredential from './ConsoleCredential.vue';
import ConsoleResponse from './ConsoleResponse.vue';

/**
 * Try an endpoint from its page: fill in the request, send it, read the
 * answer. It is a real request, sent by the browser with the reader's token;
 * one that can change data is confirmed first.
 */
const props = defineProps<{
    open: boolean;
    /** The endpoint's id on the page. */
    endpoint: string;
    settings: KinetixDocsConsole;
}>();

const emit = defineEmits<{ (e: 'update:open', value: boolean): void }>();

const { t } = useI18n();
const id = useId();
const { credentials } = useKinetixApiCredentials();

const forms = ref<Record<string, KinetixDocsRequestForm>>({});
const loadedFrom = ref('');
const failed = ref('');
const form = computed<KinetixDocsRequestForm | null>(
    () => forms.value[props.endpoint] ?? null,
);

const input = ref<KinetixApiConsoleInput>(blank());
const invalid = ref<string[]>([]);
const sending = ref(false);
const confirming = ref(false);
const response = ref<KinetixApiConsoleResponse | null>(null);
const answer = ref<HTMLElement | null>(null);
let request: AbortController | null = null;

function blank(): KinetixApiConsoleInput {
    return { parameters: {}, json: '', fields: {}, files: {}, credential: '' };
}

/**
 * One API's token isn't sent to another, nor left to the next person to sign
 * in, nor used in the next team.
 */
const credentialKey = computed(() =>
    form.value?.auth
        ? [
              props.settings.reader,
              form.value.baseUrl,
              form.value.auth.name,
          ].join(' ')
        : '',
);

const credential = computed({
    get: () => credentials.value[credentialKey.value] ?? '',
    set: (value: string) => {
        credentials.value = {
            ...credentials.value,
            [credentialKey.value]: value,
        };
    },
});

const groups = computed(() =>
    (['path', 'query', 'header'] as const)
        .map((kind) => ({
            kind,
            parameters: (form.value?.parameters ?? []).filter(
                (parameter) => parameter.in === kind,
            ),
        }))
        .filter((group) => group.parameters.length > 0),
);

const url = computed(() =>
    form.value ? requestUrl(form.value, input.value) : '',
);

function reset(): void {
    request?.abort();
    response.value = null;
    failed.value = '';
    invalid.value = [];
    input.value = blank();

    for (const parameter of form.value?.parameters ?? []) {
        input.value.parameters[`${parameter.in}:${parameter.name}`] =
            parameter.value;
    }

    for (const field of form.value?.body?.fields ?? []) {
        input.value.fields[field.name] = field.value;
    }

    input.value.json = form.value?.body?.json ?? '';
}

watch(
    () => [props.open, props.endpoint, props.settings.url] as const,
    async ([open, , from]) => {
        if (!open) {
            request?.abort();

            return;
        }

        failed.value = '';

        if (loadedFrom.value !== from) {
            forms.value = {};

            try {
                forms.value =
                    (await kinetixFetch<Record<string, KinetixDocsRequestForm>>(
                        from,
                    )) ?? {};
                loadedFrom.value = from;
            } catch {
                failed.value = t('kinetix.docs_console_load_failed');

                return;
            }
        }

        reset();
    },
    { immediate: true },
);

onBeforeUnmount(() => request?.abort());

function submit(): void {
    if (!form.value || sending.value) {
        return;
    }

    invalid.value = invalidParameters(form.value, input.value);

    if (invalid.value.length > 0) {
        void nextTick(() =>
            document.getElementById(`${id}-${invalid.value[0]}`)?.focus(),
        );

        return;
    }

    if (changesData(form.value.method)) {
        confirming.value = true;
    } else {
        void send();
    }
}

async function send(): Promise<void> {
    if (!form.value) {
        return;
    }

    confirming.value = false;
    sending.value = true;
    failed.value = '';
    response.value = null;
    const current = (request = new AbortController());

    try {
        response.value = await sendApiRequest(
            form.value,
            { ...input.value, credential: credential.value },
            current.signal,
        );
    } catch (error) {
        if (!isKinetixAbort(error)) {
            failed.value = t('kinetix.docs_console_failed');
        }
    } finally {
        if (request === current) {
            sending.value = false;
        }
    }

    await nextTick();
    answer.value?.scrollIntoView({ block: 'nearest' });
}

/** Escape in the confirmation closes the confirmation only. */
let confirmedAt = 0;

function onConfirming(value: boolean): void {
    confirming.value = value;
    confirmedAt = Date.now();
}

function onOpen(value: boolean): void {
    if (!value && (confirming.value || Date.now() - confirmedAt < 100)) {
        return;
    }

    emit('update:open', value);
}
</script>

<template>
    <KinetixSheet
        :open="open"
        :title="form?.title ?? t('kinetix.docs_api_try')"
        size="w-full sm:max-w-xl"
        @update:open="onOpen"
    >
        <form
            v-if="form"
            :id="id"
            class="space-y-6 pb-1 px-0.5"
            novalidate
            @submit.prevent="submit"
        >
            <p
                class="rounded-lg px-3 py-2 font-mono text-xs border border-border bg-muted/50 [overflow-wrap:anywhere] text-foreground"
            >
                <strong>{{ form.method }}</strong> {{ url }}
            </p>

            <ConsoleCredential
                v-if="form.auth"
                v-model="credential"
                :auth="form.auth"
                :settings="settings"
            />

            <section
                v-for="group in groups"
                :key="group.kind"
                class="space-y-3"
                :aria-label="t(`kinetix.docs_api_${group.kind}_parameters`)"
            >
                <h3 class="text-sm font-semibold text-foreground">
                    {{ t(`kinetix.docs_api_${group.kind}_parameters`) }}
                </h3>
                <div
                    v-for="parameter in group.parameters"
                    :key="parameter.name"
                    class="space-y-1.5"
                >
                    <KinetixLabel
                        :for="`${id}-${parameter.in}:${parameter.name}`"
                    >
                        <span class="font-mono">{{ parameter.name }}</span>
                        <span class="font-normal text-muted-foreground">{{
                            parameter.required
                                ? t('kinetix.docs_api_required')
                                : parameter.type
                        }}</span>
                    </KinetixLabel>
                    <KinetixSelect
                        v-if="parameter.options.length"
                        :id="`${id}-${parameter.in}:${parameter.name}`"
                        :value="
                            input.parameters[
                                `${parameter.in}:${parameter.name}`
                            ]
                        "
                        :options="
                            [
                                ...(parameter.required ? [] : ['']),
                                ...parameter.options,
                            ].map((value) => ({ value, label: value || '—' }))
                        "
                        @update:value="
                            input.parameters[
                                `${parameter.in}:${parameter.name}`
                            ] = $event
                        "
                    />
                    <input
                        v-else
                        :id="`${id}-${parameter.in}:${parameter.name}`"
                        v-model="
                            input.parameters[
                                `${parameter.in}:${parameter.name}`
                            ]
                        "
                        type="text"
                        autocomplete="off"
                        spellcheck="false"
                        :class="inputClass"
                        :placeholder="parameter.hint"
                        :aria-invalid="
                            invalid.includes(
                                `${parameter.in}:${parameter.name}`,
                            ) || undefined
                        "
                        :aria-describedby="`${id}-${parameter.in}:${parameter.name}-help`"
                    />
                    <p
                        :id="`${id}-${parameter.in}:${parameter.name}-help`"
                        class="text-xs"
                    >
                        <span
                            v-if="
                                invalid.includes(
                                    `${parameter.in}:${parameter.name}`,
                                )
                            "
                            class="text-destructive"
                            >{{ t('kinetix.docs_console_missing') }}</span
                        >
                        <span v-else class="text-muted-foreground">{{
                            parameter.description
                        }}</span>
                    </p>
                </div>
            </section>

            <section
                v-if="form.body"
                class="space-y-3"
                :aria-label="t('kinetix.docs_api_request_body')"
            >
                <h3 class="text-sm font-semibold text-foreground">
                    {{ t('kinetix.docs_api_request_body') }}
                </h3>
                <KinetixJsonInput
                    v-if="form.body.type === 'json'"
                    :value="input.json"
                    :aria-label="t('kinetix.docs_api_request_body')"
                    @update:value="input.json = $event"
                />
                <template v-else>
                    <div
                        v-for="field in form.body.fields"
                        :key="field.name"
                        class="space-y-1.5"
                    >
                        <KinetixLabel :for="`${id}-field:${field.name}`"
                            ><span class="font-mono">{{
                                field.name
                            }}</span></KinetixLabel
                        >
                        <input
                            :id="`${id}-field:${field.name}`"
                            v-model="input.fields[field.name]"
                            type="text"
                            autocomplete="off"
                            :class="inputClass"
                        />
                    </div>
                    <div
                        v-for="name in form.body.files"
                        :key="name"
                        class="space-y-1.5"
                    >
                        <KinetixLabel :for="`${id}-file:${name}`"
                            ><span class="font-mono">{{
                                name
                            }}</span></KinetixLabel
                        >
                        <input
                            :id="`${id}-file:${name}`"
                            type="file"
                            :class="inputClass"
                            @change="
                                input.files[name] =
                                    ($event.target as HTMLInputElement)
                                        .files?.[0] ?? null
                            "
                        />
                    </div>
                </template>
            </section>
        </form>

        <div ref="answer" aria-live="polite" class="mt-6">
            <p v-if="failed" class="text-sm text-destructive">{{ failed }}</p>
            <section
                v-else-if="response"
                :aria-label="t('kinetix.docs_console_response')"
                class="pt-6 space-y-3 border-t border-border"
            >
                <h3 class="text-sm font-semibold text-foreground">
                    {{ t('kinetix.docs_console_response') }}
                </h3>
                <ConsoleResponse
                    :response="response"
                    :developers-url="settings.developersUrl"
                />
            </section>
        </div>

        <template #footer>
            <div class="flex justify-end">
                <KinetixButton
                    type="submit"
                    :form="id"
                    :disabled="!form"
                    :loading="sending"
                >
                    {{ t('kinetix.docs_console_send') }}
                </KinetixButton>
            </div>
        </template>
    </KinetixSheet>

    <KinetixConfirmModal
        v-if="form"
        :open="confirming"
        :color="form.method === 'DELETE' ? 'danger' : 'warning'"
        :heading="t('kinetix.docs_console_confirm', { method: form.method })"
        :description="t('kinetix.docs_console_confirm_help', { url })"
        :submit-label="t('kinetix.docs_console_send')"
        @update:open="onConfirming"
        @confirm="send"
    />
</template>
