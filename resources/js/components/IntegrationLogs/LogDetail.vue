<script setup lang="ts">
import { useId } from 'vue';
import { statusClass, useKinetixLogTime } from '@/composables/kinetixLogFormat';
import { buttonVariants } from '@/composables/useKinetixShadcnVariants';
import { useKinetixText } from '@/composables/useKinetixText';
import type {
    KinetixApiLog,
    KinetixChannelWebhookLog,
    KinetixWebhookLog,
} from '@/types/kinetix';
import KinetixCopyable from '../primitives/KinetixCopyable.vue';
import LogAttempts from './LogAttempts.vue';
import LogBody from './LogBody.vue';

/** One log in full, for the detail modal and the side panel. */
defineProps<{
    webhook: KinetixWebhookLog | null;
    api: KinetixApiLog | null;
    channel?: KinetixChannelWebhookLog | null;
}>();

const emit = defineEmits<{
    (e: 'redeliver', log: KinetixWebhookLog): void;
    (e: 'filter-token', log: KinetixApiLog): void;
    (e: 'attempt', log: KinetixWebhookLog): void;
}>();

const { t } = useKinetixText();
const formatTime = useKinetixLogTime();
const hintId = useId();
</script>

<template>
    <div>
        <!-- Webhook detail -->
        <div v-if="webhook" class="space-y-4 text-sm">
            <div
                class="gap-x-4 sm:gap-x-6 gap-y-1 sm:grid-cols-[auto_minmax(0,1fr)] grid grid-cols-[minmax(0,5.5rem)_minmax(0,1fr)] items-baseline [overflow-wrap:anywhere]"
            >
                <span class="text-muted-foreground">{{
                    t('kinetix.logs_event')
                }}</span>
                <span class="font-medium">{{ webhook.event }}</span>
                <span class="text-muted-foreground">{{
                    t('kinetix.logs_endpoint')
                }}</span>
                <span class="font-mono text-xs">
                    {{ webhook.endpointUrl ?? webhook.endpointName ?? '—' }}
                </span>
                <span class="text-muted-foreground">{{
                    t('kinetix.logs_status')
                }}</span>
                <span>
                    <span
                        class="px-1.5 py-0.5 font-semibold rounded-md text-[11px] tabular-nums"
                        :class="statusClass(webhook.success)"
                    >
                        {{ webhook.statusCode ?? '—' }}
                    </span>
                    <span class="ml-2 text-muted-foreground">
                        {{ t('kinetix.logs_attempt') }} #{{ webhook.attempt }}
                    </span>
                    <span
                        v-if="typeof webhook.durationMs === 'number'"
                        class="ml-2 text-muted-foreground tabular-nums"
                    >
                        {{ webhook.durationMs }} ms
                    </span>
                </span>
                <span class="text-muted-foreground">{{
                    t('kinetix.logs_time')
                }}</span>
                <span>{{ formatTime(webhook.createdAt) }}</span>
            </div>

            <LogAttempts :log="webhook" @select="emit('attempt', $event)" />

            <LogBody
                :label="t('kinetix.logs_payload')"
                :value="webhook.payload"
            />
            <LogBody
                :label="t('kinetix.logs_response')"
                :value="webhook.response"
            />

            <div class="gap-3 flex flex-wrap items-center justify-end">
                <p
                    v-if="webhook.payload === null"
                    :id="hintId"
                    class="text-xs text-muted-foreground"
                >
                    {{ t('kinetix.logs_payload_missing') }}
                </p>
                <button
                    type="button"
                    :disabled="webhook.payload === null"
                    :aria-describedby="
                        webhook.payload === null ? hintId : undefined
                    "
                    :class="
                        buttonVariants({
                            variant: 'outline',
                            size: 'sm',
                        })
                    "
                    @click="emit('redeliver', webhook)"
                >
                    {{ t('kinetix.logs_redeliver') }}
                </button>
            </div>
        </div>

        <!-- A provider's call to a messaging line -->
        <div v-else-if="channel" class="space-y-4 text-sm">
            <div
                class="gap-x-4 sm:gap-x-6 gap-y-1 sm:grid-cols-[auto_minmax(0,1fr)] grid grid-cols-[minmax(0,5.5rem)_minmax(0,1fr)] items-baseline [overflow-wrap:anywhere]"
            >
                <span class="text-muted-foreground">{{
                    t('kinetix.logs_event')
                }}</span>
                <span class="font-medium">{{
                    channel.event ?? t('kinetix.logs_event_unknown')
                }}</span>
                <span class="text-muted-foreground">{{
                    t('kinetix.logs_line')
                }}</span>
                <span>{{ channel.channelName ?? '—' }}</span>
                <span class="text-muted-foreground">{{
                    t('kinetix.logs_status')
                }}</span>
                <span>
                    <span
                        class="px-1.5 py-0.5 font-semibold rounded-md text-[11px] tabular-nums"
                        :class="statusClass(channel.statusCode < 400)"
                    >
                        {{ channel.statusCode }}
                    </span>
                    <span
                        v-if="channel.durationMs !== null"
                        class="ml-2 text-muted-foreground tabular-nums"
                    >
                        {{ channel.durationMs }} ms
                    </span>
                </span>
                <span class="text-muted-foreground">{{
                    t('kinetix.logs_outcome')
                }}</span>
                <span>{{ t(`kinetix.logs_outcome_${channel.outcome}`) }}</span>
                <template v-if="channel.error">
                    <span class="text-muted-foreground">{{
                        t('kinetix.logs_error')
                    }}</span>
                    <span class="font-mono text-xs">{{ channel.error }}</span>
                </template>
                <span class="text-muted-foreground">{{
                    t('kinetix.logs_messages')
                }}</span>
                <span class="tabular-nums">{{ channel.messages }}</span>
                <span class="text-muted-foreground">{{
                    t('kinetix.logs_time')
                }}</span>
                <span>{{ formatTime(channel.createdAt) }}</span>
            </div>

            <LogBody
                v-if="channel.payload"
                :label="t('kinetix.logs_payload')"
                :value="channel.payload"
            />
        </div>

        <!-- API request detail -->
        <div v-else-if="api" class="space-y-4 text-sm">
            <div
                class="gap-x-4 sm:gap-x-6 gap-y-1 sm:grid-cols-[auto_minmax(0,1fr)] grid grid-cols-[minmax(0,5.5rem)_minmax(0,1fr)] items-baseline [overflow-wrap:anywhere]"
            >
                <span class="text-muted-foreground">{{
                    t('kinetix.logs_request')
                }}</span>
                <span class="font-mono text-xs">
                    {{ api.method }} {{ api.path }}
                </span>
                <span class="text-muted-foreground">{{
                    t('kinetix.logs_status')
                }}</span>
                <span>
                    <span
                        class="px-1.5 py-0.5 font-semibold rounded-md text-[11px] tabular-nums"
                        :class="statusClass(api.status < 400)"
                    >
                        {{ api.status }}
                    </span>
                    <span
                        v-if="api.durationMs !== null"
                        class="ml-2 text-muted-foreground tabular-nums"
                    >
                        {{ api.durationMs }} ms
                    </span>
                </span>
                <span class="text-muted-foreground">{{
                    t('kinetix.logs_token')
                }}</span>
                <span class="gap-x-2 flex flex-wrap items-baseline">
                    {{ api.tokenName ?? '—' }}
                    <button
                        v-if="api.tokenId"
                        type="button"
                        class="min-h-6 rounded-sm text-xs font-medium text-left text-primary underline underline-offset-4 hover:no-underline focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                        @click="emit('filter-token', api)"
                    >
                        {{ t('kinetix.logs_token_only') }}
                    </button>
                </span>
                <template v-if="api.requestId">
                    <span class="text-muted-foreground">{{
                        t('kinetix.logs_request_id')
                    }}</span>
                    <KinetixCopyable
                        :value="api.requestId"
                        class="font-mono text-xs justify-self-start text-left"
                    >
                        {{ api.requestId }}
                    </KinetixCopyable>
                </template>
                <span class="text-muted-foreground">IP</span>
                <span class="font-mono text-xs">{{ api.ip ?? '—' }}</span>
                <span class="text-muted-foreground">{{
                    t('kinetix.logs_user_agent')
                }}</span>
                <span class="font-mono text-xs">
                    {{ api.userAgent ?? '—' }}
                </span>
                <span class="text-muted-foreground">{{
                    t('kinetix.logs_time')
                }}</span>
                <span>{{ formatTime(api.createdAt) }}</span>
            </div>

            <LogBody
                v-if="api.query"
                :label="t('kinetix.logs_query')"
                :value="api.query"
            />
            <LogBody
                v-if="api.requestHeaders"
                :label="t('kinetix.logs_headers')"
                :value="api.requestHeaders"
            />
            <LogBody
                :label="t('kinetix.logs_request_body')"
                :value="api.requestBody"
            />
            <LogBody
                :label="t('kinetix.logs_response_body')"
                :value="api.responseBody"
            />
        </div>
    </div>
</template>
