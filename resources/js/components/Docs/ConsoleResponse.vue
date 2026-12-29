<script setup lang="ts">
import { useI18n } from 'vue-i18n';
import { statusClass } from '@/composables/kinetixLogFormat';
import type { KinetixApiConsoleResponse } from '@/composables/useKinetixApiConsole';
import LogBody from '../IntegrationLogs/LogBody.vue';

/** What the API answered. The body is shown as text, never as a page. */
defineProps<{
    response: KinetixApiConsoleResponse;
    developersUrl?: string | null;
}>();

const { t } = useI18n();

const size = (bytes: number): string =>
    bytes < 1024 ? `${bytes} B` : `${(bytes / 1024).toFixed(1)} KB`;
</script>

<template>
    <div class="space-y-3">
        <p class="gap-x-3 gap-y-1 text-sm flex flex-wrap items-center">
            <span
                class="px-2 py-0.5 font-mono text-xs font-semibold rounded-md"
                :class="statusClass(response.status < 400)"
                >{{ response.status }} {{ response.statusText }}</span
            >
            <span class="text-muted-foreground"
                >{{ response.duration }} ms · {{ size(response.size) }}</span
            >
            <a
                v-if="developersUrl"
                :href="developersUrl"
                target="_blank"
                rel="noopener"
                class="ml-auto text-foreground underline underline-offset-4"
                >{{ t('kinetix.docs_console_developers') }}</a
            >
        </p>

        <LogBody
            v-if="response.body"
            :label="t('kinetix.docs_console_body')"
            :value="response.body"
        />
        <p v-else class="text-sm text-muted-foreground">
            {{
                response.body === null
                    ? t('kinetix.docs_console_file', {
                          type: response.contentType || '?',
                      })
                    : t('kinetix.docs_console_empty')
            }}
        </p>
        <p v-if="response.cut" class="text-xs text-muted-foreground">
            {{ t('kinetix.docs_console_cut') }}
        </p>

        <details v-if="response.headers.length" class="text-sm">
            <summary
                class="py-1 cursor-pointer text-muted-foreground hover:text-foreground"
            >
                {{ t('kinetix.docs_console_headers') }}
            </summary>
            <dl class="mt-1 gap-y-1 font-mono text-xs grid">
                <div
                    v-for="[name, value] in response.headers"
                    :key="name"
                    class="[overflow-wrap:anywhere]"
                >
                    <dt class="inline text-muted-foreground">{{ name }}:</dt>
                    {{ ' ' }}
                    <dd class="inline text-foreground">{{ value }}</dd>
                </div>
            </dl>
        </details>
    </div>
</template>
