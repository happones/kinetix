<script setup lang="ts">
/**
 * Drives scripts/e2e-toaster-flash.mjs: the page arrives WITH a flashed toast,
 * as after a full page load (the return from an OAuth provider, a redirect
 * after a plain form post), and <KinetixToaster> mounts on it. The toast must
 * reach the screen even though vue-sonner's <Toaster> subscribes after its
 * parent's setup.
 */
import { usePage } from '@inertiajs/vue3';
import KinetixToaster from '@/components/KinetixToaster.vue';

const page = usePage() as unknown as { flash?: Record<string, unknown> };

page.flash = {
    kinetix: {
        toasts: [
            {
                id: 'gallery-initial-flash',
                type: 'error',
                message: 'Could not connect that account. Please try again.',
                description: null,
                duration: 60000,
            },
        ],
    },
};
</script>

<template>
    <div class="p-6 text-sm text-muted-foreground">
        A page that arrived with a flashed toast.
        <KinetixToaster position="top-right" />
    </div>
</template>
