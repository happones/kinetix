<script setup lang="ts">
import { computed, onMounted, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import {
    buttonVariants,
    inputClass,
} from '@/composables/useKinetixShadcnVariants';
import { useKinetixText } from '@/composables/useKinetixText';
import type { KinetixLabels } from '@/composables/useKinetixText';
import { useKinetixTokens } from '@/composables/useKinetixTokens';
import { useKinetixZonedTime } from '@/composables/useKinetixZonedTime';
import type { KinetixToken } from '@/types/kinetix';
import KinetixButton from './KinetixButton.vue';
import KinetixCheckbox from './KinetixCheckbox.vue';
import KinetixDatePicker from './KinetixDatePicker.vue';
import KinetixLabel from './KinetixLabel.vue';

/**
 * Drop-in self-service personal access token dashboard: list tokens, create a
 * token with a chosen set of scopes, reveal the plaintext value exactly once,
 * and revoke. Requires the User model to use Laravel\Sanctum\HasApiTokens.
 */
const props = defineProps<{
    /** Texts of this use in place of Kinetix's, by key (`token_name_placeholder`). */
    labels?: KinetixLabels | null;
}>();

const { t } = useKinetixText(() => props.labels);
const { tokens, scopes, defaultScopes, load, create, remove } =
    useKinetixTokens();

const creating = ref(false);
const newName = ref('');
const selectedScopes = ref<string[]>([]);
const expiresAt = ref<string | null>(null);
const revealed = ref<string | null>(null);

/** True until the first list request settles, so the scope catalog is known. */
const listLoading = ref(true);
const listFailed = ref(false);
/** Set once the person ticks or unticks a scope; defaults then stop applying. */
const scopesTouched = ref(false);

/** Expirations start tomorrow (the backend requires a future date). */
const minExpiration = computed(() => {
    const tomorrow = new Date();
    tomorrow.setDate(tomorrow.getDate() + 1);

    return tomorrow.toISOString().slice(0, 10);
});

const isExpired = (token: KinetixToken): boolean =>
    token.expiresAt != null && new Date(token.expiresAt) < new Date();

const hasScopes = computed(() => Object.keys(scopes.value).length > 0);

/** With a scope catalog a token needs at least one scope (the server says so too). */
const canCreate = computed(
    () =>
        newName.value.trim() !== '' &&
        (!hasScopes.value || selectedScopes.value.length > 0),
);

// O(1) membership for the per-scope checkbox state in the create form.
const selectedScopeSet = computed<Set<string>>(
    () => new Set(selectedScopes.value.map((s) => String(s))),
);

async function reload(): Promise<void> {
    listLoading.value = true;
    listFailed.value = false;

    try {
        await load();
    } catch (error) {
        listFailed.value = true;
        toast.error(
            error instanceof Error ? error.message : t('kinetix.save_failed'),
        );
    } finally {
        listLoading.value = false;
    }
}

onMounted(reload);

// A form opened before the list arrived (a retry after a failed load) picks up
// the default scopes when they land, unless the person already chose.
watch(defaultScopes, (next) => {
    if (creating.value && !scopesTouched.value) {
        selectedScopes.value = [...next];
    }
});

function startCreate(): void {
    creating.value = true;
    scopesTouched.value = false;
    newName.value = '';
    // The app's default scopes (`kinetix.tokens.default_scopes`), typically
    // the read-only ones, start ticked.
    selectedScopes.value = [...defaultScopes.value];
    expiresAt.value = null;

    if (listFailed.value) {
        void reload();
    }
}

function cancelCreate(): void {
    creating.value = false;
    newName.value = '';
    selectedScopes.value = [];
    expiresAt.value = null;
}

function toggleScope(name: string, checked: boolean): void {
    scopesTouched.value = true;
    selectedScopes.value = checked
        ? [...selectedScopes.value, name]
        : selectedScopes.value.filter((s) => s !== name);
}

async function save(): Promise<void> {
    if (!newName.value.trim()) {
        return;
    }

    try {
        const result = await create({
            name: newName.value.trim(),
            abilities: selectedScopes.value,
            expires_at: expiresAt.value,
        });

        if (result?.plainTextToken) {
            revealed.value = result.plainTextToken;
        }

        cancelCreate();
        await load();
    } catch (error) {
        toast.error(
            error instanceof Error ? error.message : t('kinetix.save_failed'),
        );
    }
}

async function copyToken(): Promise<void> {
    if (!revealed.value) {
        return;
    }

    await navigator.clipboard?.writeText(revealed.value);
    toast.success(t('kinetix.token_copied'));
}

async function onDelete(token: KinetixToken): Promise<void> {
    try {
        await remove(token);
        await load();
        toast.success(t('kinetix.token_revoked'));
    } catch {
        toast.error(t('kinetix.delete_failed'));
    }
}

// Times in the reader's zone and locale.
const zoned = useKinetixZonedTime();

function formatDay(value: string | null): string {
    return zoned.format(value, { dateStyle: 'medium' });
}

function formatDate(value: string | null): string {
    return value ? zoned.format(value) : t('kinetix.token_never');
}
</script>

<template>
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-semibold text-foreground">
                {{ t('kinetix.tokens_title') }}
            </h2>
            <KinetixButton
                v-if="!creating"
                size="sm"
                :loading="listLoading"
                @click="startCreate"
            >
                {{ t('kinetix.token_add') }}
            </KinetixButton>
        </div>

        <!-- Reveal-once banner -->
        <div
            v-if="revealed"
            class="space-y-2 rounded-lg p-4 border border-border bg-muted/50"
        >
            <p class="text-sm font-medium text-foreground">
                {{ t('kinetix.token_reveal_notice') }}
            </p>
            <div class="gap-2 flex items-center">
                <code
                    class="min-w-0 px-3 py-2 font-mono text-sm flex-1 truncate rounded-md bg-background text-foreground"
                    >{{ revealed }}</code
                >
                <button
                    type="button"
                    :class="buttonVariants({ variant: 'outline', size: 'sm' })"
                    @click="copyToken"
                >
                    {{ t('kinetix.token_copy') }}
                </button>
                <button
                    type="button"
                    :class="buttonVariants({ variant: 'ghost', size: 'sm' })"
                    @click="revealed = null"
                >
                    {{ t('kinetix.token_dismiss') }}
                </button>
            </div>
        </div>

        <!-- Editor -->
        <div
            v-if="creating"
            class="space-y-3 rounded-lg p-4 border border-border bg-card"
        >
            <div class="space-y-2">
                <KinetixLabel for="token-name">{{
                    t('kinetix.token_name')
                }}</KinetixLabel>
                <input
                    id="token-name"
                    v-model="newName"
                    type="text"
                    :class="inputClass"
                    :placeholder="t('kinetix.token_name_placeholder')"
                />
            </div>

            <div v-if="hasScopes" class="space-y-2">
                <KinetixLabel>{{ t('kinetix.token_scopes') }}</KinetixLabel>
                <p class="text-xs text-muted-foreground">
                    {{ t('kinetix.token_scopes_required') }}
                </p>
                <label
                    v-for="(label, name) in scopes"
                    :key="name"
                    class="gap-2 text-sm flex items-center text-foreground"
                >
                    <KinetixCheckbox
                        :checked="selectedScopeSet.has(String(name))"
                        @change="toggleScope(String(name), $event)"
                    />
                    <span
                        >{{ label }}
                        <span class="text-muted-foreground"
                            >({{ name }})</span
                        ></span
                    >
                </label>
            </div>
            <p v-else class="text-xs text-muted-foreground">
                {{ t('kinetix.token_full_access') }}
            </p>

            <div class="space-y-2 sm:max-w-56">
                <KinetixLabel for="token-expires-at">{{
                    t('kinetix.token_expires_at')
                }}</KinetixLabel>
                <KinetixDatePicker
                    id="token-expires-at"
                    :value="expiresAt"
                    :min-value="minExpiration"
                    @update:value="expiresAt = $event"
                />
                <p class="text-xs text-muted-foreground">
                    {{ t('kinetix.token_expires_hint') }}
                </p>
            </div>

            <div class="gap-2 flex justify-end">
                <button
                    type="button"
                    :class="buttonVariants({ variant: 'outline', size: 'sm' })"
                    @click="cancelCreate"
                >
                    {{ t('kinetix.cancel') }}
                </button>
                <button
                    type="button"
                    :class="buttonVariants({ size: 'sm' })"
                    :disabled="!canCreate"
                    @click="save"
                >
                    {{ t('kinetix.token_create') }}
                </button>
            </div>
        </div>

        <!-- List -->
        <div
            v-if="!creating"
            class="rounded-lg divide-y divide-border border border-border bg-card"
        >
            <p
                v-if="tokens.length === 0"
                class="p-4 text-sm text-muted-foreground"
            >
                {{ t('kinetix.no_tokens') }}
            </p>

            <div v-for="token in tokens" :key="String(token.id)" class="p-3">
                <!-- Name + scopes on the left, revoke pinned top-right; the
                     meta line below wraps freely so narrow screens stack. -->
                <div class="gap-2 flex items-start justify-between">
                    <div class="min-w-0">
                        <div class="gap-2 flex flex-wrap items-center">
                            <span
                                class="text-sm font-medium truncate text-foreground"
                                >{{ token.name }}</span
                            >
                            <span
                                v-if="token.expiresAt"
                                class="px-1.5 py-0.5 font-medium rounded-md text-[11px] whitespace-nowrap"
                                :class="
                                    isExpired(token)
                                        ? 'bg-destructive/10 text-destructive'
                                        : 'bg-muted text-muted-foreground'
                                "
                            >
                                {{
                                    isExpired(token)
                                        ? t('kinetix.token_expired')
                                        : t('kinetix.token_expires', {
                                              date: formatDay(token.expiresAt),
                                          })
                                }}
                            </span>
                        </div>
                        <div class="mt-1 gap-1 flex flex-wrap">
                            <span
                                v-for="ability in token.abilities"
                                :key="ability"
                                class="px-2 py-0.5 font-mono text-xs rounded-full bg-muted text-muted-foreground"
                            >
                                {{ ability }}
                            </span>
                        </div>
                    </div>
                    <button
                        :class="
                            buttonVariants({ variant: 'ghost', size: 'sm' })
                        "
                        class="shrink-0"
                        @click="onDelete(token)"
                    >
                        {{ t('kinetix.token_revoke') }}
                    </button>
                </div>

                <div
                    class="mt-2 gap-x-4 gap-y-1 text-xs flex flex-wrap text-muted-foreground"
                >
                    <span>
                        {{ t('kinetix.token_created') }}:
                        {{ token.createdAt ? formatDay(token.createdAt) : '—' }}
                    </span>
                    <span>
                        {{ t('kinetix.token_last_used') }}:
                        {{ formatDate(token.lastUsedAt) }}
                    </span>
                </div>
            </div>
        </div>
    </div>
</template>
