<script setup lang="ts">
import { X, Bell } from '@lucide/vue';
import { storeToRefs } from 'pinia';
import { onMounted, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import { useNotificationsStore } from '@/stores/kinetixNotifications';
import KinetixNotificationItem from './KinetixNotificationItem.vue';
import KinetixSharedTooltip from './primitives/KinetixSharedTooltip.vue';

const store = useNotificationsStore();
const { notifications, isOpen, unreadCount } = storeToRefs(store);
const { t } = useI18n();

const isMounted = ref(false);
onMounted(() => {
    isMounted.value = true;
});

const tooltipArea = ref<HTMLElement | null>(null);
</script>

<template>
    <!-- Drawer Portal (Teleport to body) -->
    <Teleport v-if="isMounted" to="body">
        <!-- Backdrop -->
        <Transition
            enter-active-class="transition-opacity ease-out duration-300"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition-opacity ease-in duration-200"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="isOpen"
                class="inset-0 bg-black/50 fixed z-[var(--kinetix-z-overlay,100)]"
                @click="store.closeDrawer"
            ></div>
        </Transition>

        <!-- Panel -->
        <Transition
            enter-active-class="transform transition ease-out duration-300"
            enter-from-class="translate-x-full"
            enter-to-class="translate-x-0"
            leave-active-class="transform transition ease-in duration-200"
            leave-from-class="translate-x-0"
            leave-to-class="translate-x-full"
        >
            <div
                ref="tooltipArea"
                v-if="isOpen"
                class="inset-y-0 right-0 max-w-md shadow-lg fixed z-[var(--kinetix-z-modal,100)] flex w-full flex-col border-l bg-background"
            >
                <KinetixSharedTooltip :within="tooltipArea" />
                <!-- Header -->
                <div
                    class="gap-3 px-6 py-4 flex flex-col border-b border-border text-left"
                >
                    <div class="flex items-center justify-between">
                        <h2
                            class="gap-2 text-lg font-bold flex items-center text-foreground"
                        >
                            {{ t('kinetix.notifications') }}
                            <span
                                v-if="unreadCount > 0"
                                class="h-5 min-w-5 px-1.5 text-xs font-semibold flex items-center justify-center rounded-full bg-primary text-primary-foreground"
                            >
                                {{ unreadCount }}
                            </span>
                        </h2>

                        <!-- Close button -->
                        <!-- Named in the reader's language (it was a hard-coded
                             "Cerrar"), and a 32px target around the 20px icon. -->
                        <button
                            type="button"
                            class="size-8 inline-flex shrink-0 items-center justify-center rounded-md text-muted-foreground hover:text-foreground focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none"
                            :aria-label="t('kinetix.close')"
                            data-kinetix-tooltip
                            @click="store.closeDrawer"
                        >
                            <X class="h-5 w-5" />
                        </button>
                    </div>

                    <!-- Global actions -->
                    <div class="gap-4 flex items-center">
                        <button
                            @click="store.markAllAsRead"
                            :disabled="unreadCount === 0"
                            class="text-sm font-medium cursor-pointer text-primary transition-colors hover:text-primary/80 disabled:opacity-40"
                        >
                            {{ t('kinetix.mark_all_as_read') }}
                        </button>
                        <button
                            @click="store.clearAll"
                            :disabled="notifications.length === 0"
                            class="text-sm font-medium cursor-pointer text-destructive transition-colors hover:text-destructive/80 disabled:opacity-40"
                        >
                            {{ t('kinetix.clear_all') }}
                        </button>
                    </div>
                </div>

                <!-- List / Empty state -->
                <div
                    class="kinetix-notification-scroll flex-1 divide-y divide-border overflow-y-auto"
                >
                    <div
                        v-if="notifications.length === 0"
                        class="gap-2 px-6 py-20 flex h-full flex-col items-center justify-center text-center"
                    >
                        <div
                            class="h-12 w-12 flex items-center justify-center rounded-full bg-muted"
                        >
                            <Bell class="h-6 w-6 text-muted-foreground" />
                        </div>
                        <p class="text-sm font-medium text-foreground">
                            {{ t('kinetix.no_notifications') }}
                        </p>
                        <p class="text-xs text-muted-foreground">
                            {{ t('kinetix.notifications_appear_here') }}
                        </p>
                    </div>

                    <div v-else class="divide-y divide-border">
                        <KinetixNotificationItem
                            v-for="notif in notifications"
                            :key="notif.id"
                            :notif="notif"
                        />
                    </div>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>

<style scoped>
/* Thin scrollbar for the notification list only, scoped to this scroller (the
   style rides the teleported panel's scope hash) so it never paints the app's
   global scrollbar. The thumb follows the theme through --color-border, like
   the table's: a fixed light grey stayed light in dark mode, because Chrome
   and Firefox use the standard `scrollbar-color` and ignore the webkit rules
   (kept for Safari). An app can reuse its own themed scrollbar by setting
   --kx-scrollbar-thumb up the tree. */
.kinetix-notification-scroll {
    scrollbar-width: thin;
    scrollbar-color: var(--kx-scrollbar-thumb, var(--color-border, #e5e5e5))
        transparent;
}
.kinetix-notification-scroll::-webkit-scrollbar {
    width: 4px;
}
.kinetix-notification-scroll::-webkit-scrollbar-track {
    background: transparent;
}
.kinetix-notification-scroll::-webkit-scrollbar-thumb {
    border-radius: 2px;
    background: var(--kx-scrollbar-thumb, var(--color-border, #e5e5e5));
}
</style>
