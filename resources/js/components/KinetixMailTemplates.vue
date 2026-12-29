<script setup lang="ts">
import { Plus, Send, Trash2 } from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import { toast } from 'vue-sonner';
import { useKinetixMailTemplates } from '@/composables/useKinetixMailTemplates';
import {
    buttonVariants,
    inputClass,
    textareaClass,
} from '@/composables/useKinetixShadcnVariants';
import type { KinetixMailTemplate } from '@/types/kinetix';
import KinetixButton from './KinetixButton.vue';
import { cn } from './primitives/cn';
import KinetixSharedTooltip from './primitives/KinetixSharedTooltip.vue';

/**
 * Manager for editable mail templates: a list, an editor (subject + Markdown/HTML
 * body with `{{ variables }}`), a live preview and a "send test" action.
 */
const { t } = useI18n();
const { templates, testMeta, load, save, remove, preview, sendTest } =
    useKinetixMailTemplates();

const blank = (): KinetixMailTemplate => ({
    id: null,
    key: '',
    name: '',
    subject: '',
    body: '',
    format: 'markdown',
    variables: [],
    enabled: true,
});

const draft = ref<KinetixMailTemplate>(blank());
const previewHtml = ref('');
const previewSubject = ref('');
const previewHeight = ref(160);

/**
 * The rendered body is template output, so it never touches the host document:
 * it is parsed inside a sandboxed frame with no script permission, behind its own
 * restrictive policy. `allow-same-origin` only lets the host read the frame's
 * height; without `allow-scripts` nothing inside it can run.
 */
const previewPolicy = [
    "default-src 'none'",
    'img-src https: http: data:',
    "style-src 'unsafe-inline'",
    'font-src https: data:',
].join('; ');

const previewDocument = computed(
    () =>
        '<!doctype html><html><head><meta charset="utf-8">' +
        `<meta http-equiv="Content-Security-Policy" content="${previewPolicy}">` +
        '<meta name="viewport" content="width=device-width, initial-scale=1">' +
        '<style>' +
        'html{color-scheme:light}' +
        'body{margin:0;padding:4px;font:14px/1.6 system-ui,-apple-system,"Segoe UI",sans-serif;color:#18181b;background:#fff;overflow-wrap:anywhere}' +
        'h1,h2,h3{line-height:1.3;margin:1em 0 .5em}p,ul,ol,table{margin:0 0 1em}' +
        'a{color:#2563eb}img{max-width:100%;height:auto}' +
        'table{border-collapse:collapse;max-width:100%}' +
        '</style></head><body>' +
        previewHtml.value +
        '</body></html>',
);

function fitPreview(event: Event): void {
    const frame = event.target as HTMLIFrameElement;
    const height = frame.contentDocument?.documentElement?.scrollHeight;

    if (height) {
        previewHeight.value = Math.max(height, 80);
    }
}
const testEmail = ref('');
const sendingTest = ref(false);
/** Test emails can only go to the user's own address: the field is fixed. */
const testSelfOnly = computed(() => testMeta.value.recipients === 'self');
const saving = ref(false);

onMounted(async () => {
    await load();

    if (testMeta.value.email && !testEmail.value) {
        testEmail.value = testMeta.value.email;
    }

    // Open the first template on first load so the editor isn't empty.
    if (templates.value.length && draft.value.id == null) {
        edit(templates.value[0]);
    }
});

function edit(template: KinetixMailTemplate): void {
    draft.value = {
        ...template,
        variables: template.variables ? [...template.variables] : [],
    };
}

function create(): void {
    draft.value = blank();
}

const sampleData = computed<Record<string, string>>(() => {
    const data: Record<string, string> = {};

    for (const v of draft.value.variables) {
        if (v.key) {
            data[v.key] = v.sample ?? v.key;
        }
    }

    return data;
});

let timer: ReturnType<typeof setTimeout> | null = null;
watch(
    () => [
        draft.value.subject,
        draft.value.body,
        draft.value.format,
        sampleData.value,
    ],
    () => {
        if (timer) {
            clearTimeout(timer);
        }

        timer = setTimeout(refreshPreview, 400);
    },
    { deep: true, immediate: true },
);

// The preview is a read-only render, so a pending one is simply dropped.
onBeforeUnmount(() => {
    if (timer) {
        clearTimeout(timer);
        timer = null;
    }
});

async function refreshPreview(): Promise<void> {
    const res = await preview({
        subject: draft.value.subject,
        body: draft.value.body,
        format: draft.value.format,
        data: sampleData.value,
    });
    previewSubject.value = res?.subject ?? '';
    previewHtml.value = res?.html ?? '';
}

async function persist(): Promise<void> {
    saving.value = true;

    try {
        const saved = await save(draft.value);

        if (saved) {
            draft.value = { ...saved, variables: saved.variables ?? [] };
        }
    } finally {
        saving.value = false;
    }
}

async function destroy(template: KinetixMailTemplate): Promise<void> {
    if (template.id != null) {
        await remove(template.id);

        if (draft.value.id === template.id) {
            create();
        }
    }
}

function addVariable(): void {
    draft.value.variables.push({ key: '', label: '', sample: '' });
}

function removeVariable(index: number): void {
    draft.value.variables.splice(index, 1);
}

async function test(): Promise<void> {
    if (draft.value.id == null || !testEmail.value || sendingTest.value) {
        return;
    }

    sendingTest.value = true;

    try {
        await sendTest(draft.value.id, testEmail.value);
        toast.success(t('kinetix.mail_test_sent'));
    } catch (error) {
        // The server's own message: a wrong address, a throttle, …
        toast.error(
            error instanceof Error && error.message
                ? error.message
                : t('kinetix.save_failed'),
        );
    } finally {
        sendingTest.value = false;
    }
}

const tooltipArea = ref<HTMLElement | null>(null);
</script>

<template>
    <div
        ref="tooltipArea"
        class="gap-4 md:grid-cols-[16rem_1fr] grid grid-cols-1"
    >
        <KinetixSharedTooltip :within="tooltipArea" />
        <!-- Template list -->
        <div class="space-y-1">
            <button
                type="button"
                :class="buttonVariants({ variant: 'outline', size: 'sm' })"
                class="w-full justify-start"
                @click="create"
            >
                <Plus class="size-4" />
                {{ t('kinetix.mail_new') }}
            </button>
            <button
                v-for="tpl in templates"
                :key="tpl.id ?? tpl.key"
                type="button"
                class="px-3 py-2 text-sm flex w-full items-center justify-between rounded-md text-left transition-colors"
                :class="
                    draft.id === tpl.id
                        ? 'bg-accent text-accent-foreground'
                        : 'hover:bg-accent/50'
                "
                @click="edit(tpl)"
            >
                <span class="min-w-0">
                    <span class="font-medium block truncate">{{
                        tpl.name
                    }}</span>
                    <span
                        class="text-xs block truncate text-muted-foreground"
                        >{{ tpl.key }}</span
                    >
                </span>
                <span
                    v-if="!tpl.enabled"
                    class="text-xs shrink-0 text-muted-foreground"
                    >{{ t('kinetix.mail_disabled') }}</span
                >
            </button>
        </div>

        <!-- Editor + preview -->
        <div class="space-y-4 rounded-xl p-4 border border-border bg-card">
            <div class="gap-3 sm:grid-cols-2 grid grid-cols-1">
                <label class="text-sm block">
                    <span class="mb-1 font-medium block text-foreground">{{
                        t('kinetix.mail_name')
                    }}</span>
                    <input v-model="draft.name" :class="inputClass" />
                </label>
                <label class="text-sm block">
                    <span class="mb-1 font-medium block text-foreground">{{
                        t('kinetix.mail_key')
                    }}</span>
                    <input v-model="draft.key" :class="inputClass" />
                </label>
            </div>

            <label class="text-sm block">
                <span class="mb-1 font-medium block text-foreground">{{
                    t('kinetix.mail_subject')
                }}</span>
                <input v-model="draft.subject" :class="inputClass" />
            </label>

            <div class="gap-2 flex items-center">
                <span class="text-sm font-medium text-foreground">{{
                    t('kinetix.mail_format')
                }}</span>
                <div
                    class="rounded-lg p-1 inline-flex border border-border bg-muted/40"
                >
                    <button
                        v-for="fmt in ['markdown', 'html']"
                        :key="fmt"
                        type="button"
                        class="px-3 py-1 text-xs font-medium rounded-md transition-colors"
                        :class="
                            draft.format === fmt
                                ? 'shadow-sm bg-background text-foreground'
                                : 'text-muted-foreground'
                        "
                        @click="draft.format = fmt as 'markdown' | 'html'"
                    >
                        {{ fmt }}
                    </button>
                </div>
            </div>

            <label class="text-sm block">
                <span class="mb-1 font-medium block text-foreground">{{
                    t('kinetix.mail_body')
                }}</span>
                <textarea
                    v-model="draft.body"
                    rows="8"
                    :class="cn(textareaClass, 'min-h-36 font-mono text-xs')"
                    :placeholder="t('kinetix.mail_body_hint')"
                />
            </label>

            <!-- Variables -->
            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <span class="text-sm font-medium text-foreground">{{
                        t('kinetix.mail_variables')
                    }}</span>
                    <button
                        type="button"
                        :class="
                            buttonVariants({ variant: 'ghost', size: 'sm' })
                        "
                        :aria-label="t('kinetix.add_item')"
                        data-kinetix-tooltip
                        @click="addVariable"
                    >
                        <Plus class="size-3.5" />
                    </button>
                </div>
                <div
                    v-for="(variable, idx) in draft.variables"
                    :key="idx"
                    class="gap-2 flex items-center"
                >
                    <input
                        v-model="variable.key"
                        :class="[inputClass, 'text-xs']"
                        :placeholder="t('kinetix.mail_var_key')"
                    />
                    <input
                        v-model="variable.sample"
                        :class="[inputClass, 'text-xs']"
                        :placeholder="t('kinetix.mail_var_sample')"
                    />
                    <button
                        type="button"
                        class="shrink-0 text-muted-foreground hover:text-destructive"
                        :aria-label="`${t('kinetix.remove')} ${variable.key}`"
                        data-kinetix-tooltip
                        @click="removeVariable(idx)"
                    >
                        <Trash2 class="size-4" />
                    </button>
                </div>
            </div>

            <!-- Preview -->
            <div class="rounded-lg p-3 border border-border bg-background">
                <div class="mb-2 text-xs font-medium text-muted-foreground">
                    {{ t('kinetix.mail_preview') }} —
                    <span class="text-foreground">{{ previewSubject }}</span>
                </div>
                <iframe
                    sandbox="allow-same-origin"
                    referrerpolicy="no-referrer"
                    :title="t('kinetix.mail_preview')"
                    :srcdoc="previewDocument"
                    class="bg-white block w-full rounded-md border-0"
                    :style="{ height: `${previewHeight}px` }"
                    @load="fitPreview"
                />
            </div>

            <!-- Actions -->
            <div class="gap-2 flex flex-wrap items-center justify-between">
                <div class="gap-x-2 gap-y-1 flex flex-wrap items-center">
                    <input
                        v-model="testEmail"
                        type="email"
                        data-test="mail-test-email"
                        :class="[inputClass, 'w-48']"
                        :aria-label="t('kinetix.mail_test_email')"
                        :placeholder="t('kinetix.mail_test_email')"
                        :readonly="testSelfOnly"
                        :aria-describedby="
                            testSelfOnly ? 'kinetix-mail-test-hint' : undefined
                        "
                    />
                    <KinetixButton
                        variant="outline"
                        size="sm"
                        data-test="mail-send-test"
                        :loading="sendingTest"
                        :disabled="draft.id == null || !testEmail"
                        @click="test"
                    >
                        <template #icon><Send class="size-4" /></template>
                        {{ t('kinetix.mail_send_test') }}
                    </KinetixButton>
                    <p
                        v-if="testSelfOnly"
                        id="kinetix-mail-test-hint"
                        class="text-xs basis-full text-muted-foreground"
                    >
                        {{ t('kinetix.mail_test_self_hint') }}
                    </p>
                </div>
                <div class="gap-2 flex items-center">
                    <button
                        v-if="draft.id != null"
                        type="button"
                        :class="
                            buttonVariants({ variant: 'ghost', size: 'sm' })
                        "
                        @click="destroy(draft)"
                    >
                        <Trash2 class="size-4" />
                        {{ t('kinetix.delete') }}
                    </button>
                    <button
                        type="button"
                        :class="buttonVariants({ size: 'sm' })"
                        :disabled="saving"
                        @click="persist"
                    >
                        {{ t('kinetix.save') }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
