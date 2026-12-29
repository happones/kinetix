<script setup lang="ts">
import { Braces, ChevronDown, Download, FolderDown } from '@lucide/vue';
import {
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuPortal,
    DropdownMenuRoot,
    DropdownMenuTrigger,
} from 'reka-ui';
import { useI18n } from 'vue-i18n';
import { buttonVariants } from '@/composables/useKinetixShadcnVariants';
import type { KinetixDocsDownload } from '@/types/kinetix';

/**
 * An API reference as a file, to open in the reader's own tool. Real links:
 * the address can be copied and given to a tool that imports from a URL.
 */
defineProps<{ downloads: KinetixDocsDownload[] }>();

const { t } = useI18n();

const ICONS = { postman: FolderDown, openapi: Braces };
</script>

<template>
    <DropdownMenuRoot>
        <DropdownMenuTrigger
            type="button"
            :class="buttonVariants({ variant: 'outline', size: 'sm' })"
        >
            <Download class="size-4" aria-hidden="true" />
            {{ t('kinetix.docs_download') }}
            <ChevronDown class="size-4" aria-hidden="true" />
        </DropdownMenuTrigger>

        <DropdownMenuPortal>
            <DropdownMenuContent
                align="end"
                :side-offset="4"
                class="rounded-lg p-1 shadow-lg data-[state=open]:animate-in data-[state=closed]:animate-out data-[state=closed]:fade-out-0 data-[state=open]:fade-in-0 data-[state=closed]:zoom-out-95 data-[state=open]:zoom-in-95 data-[side=bottom]:slide-in-from-top-2 data-[side=left]:slide-in-from-right-2 data-[side=right]:slide-in-from-left-2 data-[side=top]:slide-in-from-bottom-2 z-[var(--kinetix-z-popover,120)] max-w-[calc(100vw-2rem)] min-w-[12rem] border border-border bg-popover outline-none"
            >
                <DropdownMenuItem
                    v-for="download in downloads"
                    :key="download.format"
                    as-child
                >
                    <a
                        :href="download.url"
                        download
                        class="gap-2 px-3 py-2 text-sm flex w-full items-center rounded-md text-foreground transition-colors outline-none select-none hover:bg-accent focus:bg-accent focus:text-accent-foreground"
                    >
                        <component
                            :is="ICONS[download.format]"
                            class="size-4 shrink-0 text-muted-foreground"
                            aria-hidden="true"
                        />
                        {{ t(`kinetix.docs_download_${download.format}`) }}
                    </a>
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenuPortal>
    </DropdownMenuRoot>
</template>
