<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { UsersRound } from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { buttonVariants } from '@/composables/useKinetixShadcnVariants';
import type { KinetixNoTeamInvitation } from '@/types/kinetix';

/**
 * The page for someone signed in who belongs to no team (their access was
 * revoked, or they never had one): their pending invitations, "Create my
 * team" when the app offers it, and sign out.
 *
 * Mount it from the page named by `kinetix.no_team.view` (default
 * `Kinetix/NoTeam`). Every prop falls back to the page prop of the same
 * name, so `<KinetixNoTeam />` alone works. The `actions` slot adds your own
 * buttons below Kinetix's.
 */
const props = withDefaults(
    defineProps<{
        /** The signed-in account, so the page says which one has no team. */
        account?: string | null;
        invitations?: KinetixNoTeamInvitation[] | null;
        /** "Create my team" target; null hides the button. */
        createUrl?: string | null;
        logoutUrl?: string | null;
    }>(),
    { account: null, invitations: null, createUrl: null, logoutUrl: null },
);

const page = usePage();

/** A prop, or the page prop of the same name when the page didn't pass it. */
function fromPage<T>(value: T | null, key: string): T | null {
    return value ?? ((page.props as Record<string, unknown>)[key] as T) ?? null;
}

const account = computed(() => fromPage(props.account, 'account'));
const invitations = computed(
    () => fromPage(props.invitations, 'invitations') ?? [],
);
const createUrl = computed(() => fromPage(props.createUrl, 'createUrl'));
const logoutUrl = computed(() => fromPage(props.logoutUrl, 'logoutUrl'));

const { t } = useI18n();

function signOut(): void {
    if (logoutUrl.value) {
        router.post(logoutUrl.value);
    }
}
</script>

<template>
    <div class="max-w-md space-y-6 mx-auto w-full" data-test="no-team">
        <div class="space-y-2 text-center">
            <div
                class="size-12 mx-auto flex items-center justify-center rounded-full bg-muted"
                aria-hidden="true"
            >
                <UsersRound class="size-6 text-muted-foreground" />
            </div>
            <h1 class="text-xl font-semibold text-foreground">
                {{ t('kinetix.no_team_title') }}
            </h1>
            <p v-if="account" class="text-sm text-muted-foreground">
                {{ t('kinetix.no_team_intro', { account }) }}
            </p>
            <p class="text-sm text-muted-foreground">
                {{ t('kinetix.no_team_ask') }}
            </p>
        </div>

        <section
            v-if="invitations.length > 0"
            class="space-y-2"
            aria-labelledby="no-team-invitations"
            data-test="no-team-invitations"
        >
            <h2
                id="no-team-invitations"
                class="text-sm font-medium text-foreground"
            >
                {{ t('kinetix.no_team_invitations') }}
            </h2>
            <ul class="rounded-lg divide-y divide-border border border-border">
                <li
                    v-for="invitation in invitations"
                    :key="invitation.id"
                    class="px-4 py-3 gap-3 flex flex-wrap items-center justify-between"
                >
                    <div class="min-w-0">
                        <p class="text-sm font-medium truncate text-foreground">
                            {{ invitation.team ?? '—' }}
                        </p>
                        <p class="text-xs text-muted-foreground">
                            {{
                                t('kinetix.no_team_invitation_role', {
                                    role: invitation.role,
                                })
                            }}
                        </p>
                    </div>
                    <a
                        :href="invitation.url"
                        :class="buttonVariants({ size: 'sm' })"
                        data-test="no-team-open-invitation"
                    >
                        {{ t('kinetix.no_team_open_invitation') }}
                    </a>
                </li>
            </ul>
        </section>

        <div class="gap-2 flex flex-col">
            <a
                v-if="createUrl"
                :href="createUrl"
                :class="[
                    buttonVariants({
                        variant: invitations.length > 0 ? 'outline' : 'default',
                    }),
                    'w-full',
                ]"
                data-test="no-team-create"
            >
                {{ t('kinetix.no_team_create') }}
            </a>
            <slot name="actions" />
            <button
                v-if="logoutUrl"
                type="button"
                :class="[buttonVariants({ variant: 'ghost' }), 'w-full']"
                data-test="no-team-sign-out"
                @click="signOut"
            >
                {{ t('kinetix.no_team_sign_out') }}
            </button>
        </div>
    </div>
</template>
