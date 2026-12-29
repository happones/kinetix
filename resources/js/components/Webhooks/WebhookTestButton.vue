<script setup lang="ts">
import { ChevronDown } from '@lucide/vue';
import {
    DropdownMenuContent,
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuPortal,
    DropdownMenuRoot,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from 'reka-ui';
import { buttonVariants } from '@/composables/useKinetixShadcnVariants';
import { useKinetixText } from '@/composables/useKinetixText';

/**
 * Sends a test to an endpoint. A plain button, or a menu to pick between the
 * connection test and the example of an event when there are examples.
 */
defineProps<{
    examples: Array<{ name: string; label: string }>;
}>();

const emit = defineEmits<{
    /** The event whose example to send; null for the connection test. */
    (e: 'test', event: string | null): void;
}>();

const { t } = useKinetixText();

const itemClass =
    'px-3 py-2 text-sm flex w-full cursor-default flex-col rounded-md text-left text-foreground transition-colors outline-none select-none hover:bg-accent focus:bg-accent focus:text-accent-foreground';
</script>

<template>
    <button
        v-if="examples.length === 0"
        type="button"
        :class="buttonVariants({ variant: 'ghost', size: 'sm' })"
        @click="emit('test', null)"
    >
        {{ t('kinetix.webhook_test') }}
    </button>

    <DropdownMenuRoot v-else>
        <DropdownMenuTrigger
            type="button"
            :class="buttonVariants({ variant: 'ghost', size: 'sm' })"
        >
            {{ t('kinetix.webhook_test') }}
            <ChevronDown class="h-4 w-4" aria-hidden="true" />
        </DropdownMenuTrigger>

        <DropdownMenuPortal>
            <DropdownMenuContent
                align="start"
                :side-offset="4"
                class="rounded-lg p-1 shadow-lg data-[state=open]:animate-in data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=open]:fade-in-0 data-[state=closed]:zoom-out-95 data-[state=open]:zoom-in-95 data-[side=bottom]:slide-in-from-top-2 data-[side=left]:slide-in-from-right-2 data-[side=right]:slide-in-from-left-2 data-[side=top]:slide-in-from-bottom-2 z-[var(--kinetix-z-popover,120)] max-h-[var(--reka-dropdown-menu-content-available-height)] max-w-[calc(100vw-2rem)] min-w-[12rem] overflow-y-auto border border-border bg-popover outline-none"
            >
                <DropdownMenuItem
                    :class="itemClass"
                    @select="emit('test', null)"
                >
                    {{ t('kinetix.webhook_test_connection') }}
                </DropdownMenuItem>
                <DropdownMenuSeparator class="my-1 h-px bg-border" />
                <DropdownMenuGroup>
                    <DropdownMenuLabel
                        class="px-3 py-1.5 text-xs font-medium text-muted-foreground"
                    >
                        {{ t('kinetix.webhook_test_example') }}
                    </DropdownMenuLabel>
                    <DropdownMenuItem
                        v-for="example in examples"
                        :key="example.name"
                        :class="itemClass"
                        @select="emit('test', example.name)"
                    >
                        {{ example.label }}
                        <span
                            v-if="example.label !== example.name"
                            class="font-mono text-xs break-all text-muted-foreground"
                            >{{ example.name }}</span
                        >
                    </DropdownMenuItem>
                </DropdownMenuGroup>
            </DropdownMenuContent>
        </DropdownMenuPortal>
    </DropdownMenuRoot>
</template>
