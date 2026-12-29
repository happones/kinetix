<script setup lang="ts">
import { ExternalLink, FlaskConical } from '@lucide/vue';
import { computed } from 'vue';
import { useKinetixText } from '@/composables/useKinetixText';

/**
 * Recommends the service of `kinetix.webhooks.catcher_url` to try webhooks: it
 * gives a temporary URL and shows what arrives.
 */
const props = defineProps<{ url: string }>();

const { t } = useKinetixText();

const name = computed(() => {
    try {
        return new URL(props.url).host.replace(/^www\./, '');
    } catch {
        return props.url;
    }
});
</script>

<template>
    <div
        class="gap-3 p-3 text-sm rounded-lg flex items-start border border-dashed border-border text-muted-foreground"
    >
        <FlaskConical class="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
        <div class="min-w-0 space-y-1">
            <p>
                <span class="font-medium text-foreground">{{
                    t('kinetix.webhook_catcher_title')
                }}</span>
                {{ ' ' }}
                <a
                    :href="url"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="gap-1 font-medium rounded-sm inline-flex items-center break-all text-foreground underline underline-offset-4 outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                >
                    {{ t('kinetix.webhook_catcher_link', { name }) }}
                    <ExternalLink
                        class="h-3.5 w-3.5 shrink-0"
                        aria-hidden="true"
                    />
                </a>
            </p>
            <p class="text-xs">{{ t('kinetix.webhook_catcher_text') }}</p>
        </div>
    </div>
</template>
