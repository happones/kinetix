<script setup lang="ts">
import { computed, ref, useId } from 'vue';
import { useI18n } from 'vue-i18n';
import { useKinetixApiCredentials } from '@/composables/useKinetixApiConsole';
import { inputClass } from '@/composables/useKinetixShadcnVariants';
import { useKinetixTokens } from '@/composables/useKinetixTokens';
import type {
    KinetixDocsConsole,
    KinetixDocsRequestForm,
    KinetixToken,
} from '@/types/kinetix';
import KinetixButton from '../KinetixButton.vue';
import KinetixCheckbox from '../KinetixCheckbox.vue';
import KinetixLabel from '../KinetixLabel.vue';

/**
 * How the request identifies itself: a token the reader pastes, or one made
 * here for whoever is signed in, for the team they are in.
 */
const props = defineProps<{
    auth: NonNullable<KinetixDocsRequestForm['auth']>;
    settings: KinetixDocsConsole;
    modelValue: string;
}>();

const emit = defineEmits<{ (e: 'update:modelValue', value: string): void }>();

const { t } = useI18n();
const id = useId();
const { scopes, defaultScopes, load, create, remove } = useKinetixTokens();
const { created } = useKinetixApiCredentials();

const canCreate = computed(
    () => props.settings.tokens && props.auth.type === 'bearer',
);

/** The scopes to choose from, once asked for. */
const choosing = ref(false);
const chosen = ref<string[]>([]);
const busy = ref(false);
const error = ref('');
const isCreated = computed(
    () => created.value !== null && created.value.token === props.modelValue,
);

const user = computed(() => props.modelValue.split(':')[0]);
const password = computed(() => props.modelValue.split(':').slice(1).join(':'));

async function run(task: () => Promise<void>): Promise<void> {
    busy.value = true;
    error.value = '';

    try {
        await task();
    } catch (failure) {
        error.value =
            failure instanceof Error && failure.message
                ? failure.message
                : t('kinetix.save_failed');
    } finally {
        busy.value = false;
    }
}

/** Straight away, or after choosing what it may do when the app has scopes. */
const start = (): Promise<void> =>
    run(async () => {
        await load();

        if (Object.keys(scopes.value).length === 0) {
            await make();
        } else {
            chosen.value = [...defaultScopes.value];
            choosing.value = true;
        }
    });

async function make(): Promise<void> {
    const result = await create({
        name: t('kinetix.docs_console_token_name'),
        // None to choose from: the server's own default.
        abilities: choosing.value ? chosen.value : ['*'],
        expires_at: new Date(Date.now() + 86_400_000).toISOString(),
    });

    if (result) {
        created.value = { token: result.plainTextToken, model: result.token };
        emit('update:modelValue', result.plainTextToken);
        choosing.value = false;
    }
}

const revoke = (): Promise<void> =>
    run(async () => {
        await remove(created.value?.model as KinetixToken);
        created.value = null;
        emit('update:modelValue', '');
    });

function toggle(scope: string, on: boolean): void {
    chosen.value = on
        ? [...chosen.value, scope]
        : chosen.value.filter((each) => each !== scope);
}
</script>

<template>
    <div class="space-y-3">
        <div
            v-if="auth.type === 'basic'"
            class="gap-3 sm:grid-cols-2 grid grid-cols-1"
        >
            <div class="space-y-2">
                <KinetixLabel :for="`${id}-user`">{{
                    t('kinetix.docs_console_user')
                }}</KinetixLabel>
                <input
                    :id="`${id}-user`"
                    type="text"
                    autocomplete="off"
                    :class="inputClass"
                    :value="user"
                    @input="
                        emit(
                            'update:modelValue',
                            `${($event.target as HTMLInputElement).value}:${password}`,
                        )
                    "
                />
            </div>
            <div class="space-y-2">
                <KinetixLabel :for="`${id}-password`">{{
                    t('kinetix.docs_console_password')
                }}</KinetixLabel>
                <input
                    :id="`${id}-password`"
                    type="password"
                    autocomplete="off"
                    :class="inputClass"
                    :value="password"
                    @input="
                        emit(
                            'update:modelValue',
                            `${user}:${($event.target as HTMLInputElement).value}`,
                        )
                    "
                />
            </div>
        </div>

        <div v-else class="space-y-2">
            <KinetixLabel :for="id">{{
                auth.type === 'key'
                    ? auth.name
                    : t('kinetix.docs_console_token')
            }}</KinetixLabel>
            <div class="gap-2 sm:flex-row flex flex-col">
                <input
                    :id="id"
                    type="password"
                    autocomplete="off"
                    spellcheck="false"
                    :class="inputClass"
                    :placeholder="t('kinetix.docs_console_token_placeholder')"
                    :value="modelValue"
                    :aria-describedby="`${id}-help`"
                    @input="
                        emit(
                            'update:modelValue',
                            ($event.target as HTMLInputElement).value.trim(),
                        )
                    "
                />
                <KinetixButton
                    v-if="isCreated"
                    variant="outline"
                    class="shrink-0"
                    :loading="busy"
                    @click="revoke"
                >
                    {{ t('kinetix.token_revoke') }}
                </KinetixButton>
                <KinetixButton
                    v-else-if="canCreate && !choosing"
                    variant="outline"
                    class="shrink-0"
                    :loading="busy"
                    @click="start"
                >
                    {{ t('kinetix.docs_console_create_token') }}
                </KinetixButton>
            </div>
        </div>

        <fieldset
            v-if="choosing"
            class="space-y-3 rounded-lg p-3 border border-border"
        >
            <legend class="px-1 text-sm font-medium text-foreground">
                {{ t('kinetix.token_scopes') }}
            </legend>
            <label
                v-for="(label, scope) in scopes"
                :key="scope"
                class="gap-2 text-sm flex items-center text-foreground"
            >
                <KinetixCheckbox
                    :checked="chosen.includes(String(scope))"
                    @change="toggle(String(scope), $event)"
                />
                <span
                    >{{ label }}
                    <span class="text-muted-foreground"
                        >({{ scope }})</span
                    ></span
                >
            </label>
            <div class="gap-2 flex">
                <KinetixButton
                    size="sm"
                    :loading="busy"
                    :disabled="chosen.length === 0"
                    @click="run(make)"
                >
                    {{ t('kinetix.token_create') }}
                </KinetixButton>
                <KinetixButton
                    size="sm"
                    variant="outline"
                    :disabled="busy"
                    @click="choosing = false"
                >
                    {{ t('kinetix.cancel') }}
                </KinetixButton>
            </div>
        </fieldset>

        <p v-if="error" role="alert" class="text-sm text-destructive">
            {{ error }}
        </p>
        <p :id="`${id}-help`" class="text-xs text-muted-foreground">
            <span role="status">{{
                isCreated ? t('kinetix.docs_console_token_created') : ''
            }}</span>
            {{
                canCreate && settings.team
                    ? t('kinetix.docs_console_token_team', {
                          name: settings.team,
                      })
                    : ''
            }}
            {{ t('kinetix.docs_console_token_help') }}
        </p>
    </div>
</template>
