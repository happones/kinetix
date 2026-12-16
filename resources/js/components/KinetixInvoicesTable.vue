<script setup lang="ts">
import { Download } from '@lucide/vue';
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import type { KinetixInvoice } from '@/types/kinetix';
import Card from './primitives/Card.vue';
import CardContent from './primitives/CardContent.vue';
import CardHeader from './primitives/CardHeader.vue';
import CardTitle from './primitives/CardTitle.vue';
import KinetixBadge from './primitives/KinetixBadge.vue';
import KinetixSharedTooltip from './primitives/KinetixSharedTooltip.vue';

const { t, te } = useI18n();

/** Stripe's invoice statuses, said in the reader's language. */
const STATUS_COLORS: Record<string, string> = {
    paid: 'success',
    open: 'warning',
    uncollectible: 'danger',
};

function statusLabel(status: string): string {
    const key = `kinetix.billing_invoice_status_${status}`;

    if (te(key)) {
        return t(key);
    }

    const words = status.replace(/_/g, ' ');

    return words.charAt(0).toUpperCase() + words.slice(1);
}

const props = withDefaults(
    defineProps<{
        invoices?: KinetixInvoice[];
        /** Build a download href per invoice; when omitted a `download` event fires. */
        downloadUrl?: (invoice: KinetixInvoice) => string;
        /** When true, uses the Stripe-hosted invoice PDF URL directly. */
        useStripeUrl?: boolean;
    }>(),
    {
        invoices: () => [],
        downloadUrl: undefined,
        useStripeUrl: false,
    },
);

const emit = defineEmits<{
    (e: 'download', invoice: KinetixInvoice): void;
}>();

const tooltipArea = ref<HTMLElement | null>(null);
</script>

<template>
    <Card>
        <CardHeader>
            <CardTitle>{{ t('kinetix.billing_invoices') }}</CardTitle>
        </CardHeader>

        <CardContent>
            <p
                v-if="invoices.length === 0"
                class="text-sm text-muted-foreground italic"
            >
                {{ t('kinetix.billing_no_invoices') }}
            </p>

            <div v-else ref="tooltipArea" class="overflow-x-auto">
                <KinetixSharedTooltip :within="tooltipArea" />
                <table class="text-sm w-full">
                    <thead>
                        <tr
                            class="border-b border-border text-left text-muted-foreground"
                        >
                            <th class="py-2 pr-4 font-medium">
                                {{ t('kinetix.billing_date') }}
                            </th>
                            <th class="py-2 pr-4 font-medium">
                                {{ t('kinetix.billing_total') }}
                            </th>
                            <th class="py-2 pr-4 font-medium">
                                {{ t('kinetix.billing_status') }}
                            </th>
                            <th class="py-2"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="invoice in invoices"
                            :key="invoice.id"
                            class="border-b border-border/60 last:border-0"
                        >
                            <td class="py-3 pr-4 text-foreground">
                                {{ invoice.date }}
                            </td>
                            <td class="py-3 pr-4 text-foreground">
                                {{ invoice.total }}
                            </td>
                            <td class="py-3 pr-4">
                                <KinetixBadge
                                    :color="
                                        STATUS_COLORS[invoice.status] ?? 'gray'
                                    "
                                >
                                    {{ statusLabel(invoice.status) }}
                                </KinetixBadge>
                            </td>
                            <td class="py-3 text-right">
                                <a
                                    v-if="props.useStripeUrl && invoice.url"
                                    :aria-label="`${t('kinetix.download')} ${invoice.date}`"
                                    data-kinetix-tooltip
                                    :href="invoice.url"
                                    target="_blank"
                                    class="gap-1.5 px-2 py-1 text-sm font-medium inline-flex items-center rounded-md text-foreground hover:bg-accent hover:text-accent-foreground"
                                >
                                    <Download class="h-4 w-4" />
                                </a>
                                <a
                                    v-else-if="downloadUrl"
                                    :aria-label="`${t('kinetix.download')} ${invoice.date}`"
                                    data-kinetix-tooltip
                                    :href="downloadUrl(invoice)"
                                    class="gap-1.5 px-2 py-1 text-sm font-medium inline-flex items-center rounded-md text-foreground hover:bg-accent hover:text-accent-foreground"
                                >
                                    <Download class="h-4 w-4" />
                                </a>
                                <button
                                    v-else
                                    type="button"
                                    class="gap-1.5 px-2 py-1 text-sm font-medium inline-flex items-center rounded-md text-foreground hover:bg-accent hover:text-accent-foreground"
                                    :aria-label="`${t('kinetix.download')} ${invoice.date}`"
                                    data-kinetix-tooltip
                                    @click="emit('download', invoice)"
                                >
                                    <Download class="h-4 w-4" />
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </CardContent>
    </Card>
</template>
