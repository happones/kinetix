<script setup lang="ts">
import { router, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import {
    buttonVariants,
    inputClass,
} from '@/composables/useKinetixShadcnVariants';
import KinetixLabel from './KinetixLabel.vue';

/**
 * The public set-password screen a provisioned member lands on from their
 * activation link. The identifier is fixed (it came from the provision); the
 * member only confirms their name and picks a password. `action` is the signed URL the server passed in —
 * the form posts back to it, so the signature is preserved.
 *
 * Mount it from the page named by `kinetix.membership.activation_view`
 * (default `Kinetix/MemberActivation`), passing the `identifier`, `team`,
 * `memberName` and `action` props the Membership controller provides.
 *
 * When the invited identifier already has an account, the screen asks them to
 * sign in (`loginUrl`) and then to accept: no second account, no password.
 * Those props are read from the page when the page doesn't pass them.
 */
const props = withDefaults(
    defineProps<{
        /**
         * Whichever field identifies this member — an email, a username or a
         * phone. Prefer it over `email`, which is null for staff who have none.
         */
        identifier?: string | null;
        email?: string | null;
        action: string;
        /** The business they are joining, so the page says who is asking. */
        team?: string | null;
        /** The name typed when they were invited: the field starts with it. */
        memberName?: string | null;
        /**
         * The same, for a screen of your own. Ignored when the page has a
         * `memberName`: there, `name` is usually the app's shared name.
         */
        name?: string | null;
        /** An account already uses this identifier: sign in to accept. */
        existingAccount?: boolean | null;
        /** Signed in as that account: one click accepts. */
        signedIn?: boolean | null;
        /** Who is signed in instead, when it is someone else. */
        signedInAs?: string | null;
        loginUrl?: string | null;
        logoutUrl?: string | null;
    }>(),
    {
        identifier: null,
        email: null,
        team: null,
        memberName: null,
        name: null,
        existingAccount: null,
        signedIn: null,
        signedInAs: null,
        loginUrl: null,
        logoutUrl: null,
    },
);

const page = usePage();

/** A prop, or the page prop of the same name when the page didn't pass it. */
function fromPage<T>(value: T | null, key: string): T | null {
    return value ?? ((page.props as Record<string, unknown>)[key] as T) ?? null;
}

const existingAccount = computed(
    () => fromPage(props.existingAccount, 'existingAccount') === true,
);
const signedIn = computed(() => fromPage(props.signedIn, 'signedIn') === true);
const signedInAs = computed(() => fromPage(props.signedInAs, 'signedInAs'));
const loginUrl = computed(() => fromPage(props.loginUrl, 'loginUrl'));
const logoutUrl = computed(() => fromPage(props.logoutUrl, 'logoutUrl'));

/** What to show the person so they know whose account they are activating. */
const shownIdentifier = computed(() => props.identifier ?? props.email ?? '');

const { t } = useI18n();

/** No name typed is an empty field, not the app's name. */
const startingName =
    props.memberName ??
    ('memberName' in page.props
        ? (page.props.memberName as string | null)
        : props.name);

const form = useForm({
    name: startingName ?? '',
    password: '',
    password_confirmation: '',
});

function submit(): void {
    form.post(props.action);
}

/** Accept with the account they are signed in as: nothing to fill in. */
const accepting = useForm({});

function accept(): void {
    accepting.post(props.action);
}

/** Leave the other account, then come back to this invitation. */
function signOut(): void {
    if (logoutUrl.value) {
        router.post(
            logoutUrl.value,
            {},
            { onSuccess: () => router.visit(props.action) },
        );
    }
}
</script>

<template>
    <div class="max-w-sm space-y-6 mx-auto w-full">
        <div class="space-y-1">
            <h1 class="text-xl font-semibold text-foreground">
                {{
                    existingAccount
                        ? t('kinetix.activation_existing_title')
                        : t('kinetix.activation_title')
                }}
            </h1>
            <p v-if="team" class="text-sm text-foreground">
                {{ t('kinetix.activation_team', { team }) }}
            </p>
            <p v-if="shownIdentifier" class="text-sm text-muted-foreground">
                {{ shownIdentifier }}
            </p>
        </div>

        <div
            v-if="existingAccount"
            class="space-y-4"
            data-test="activation-existing-account"
        >
            <template v-if="signedIn">
                <p class="text-sm text-foreground">
                    {{
                        t('kinetix.activation_existing_accept', {
                            identifier: shownIdentifier,
                        })
                    }}
                </p>
                <button
                    type="button"
                    :disabled="accepting.processing"
                    :class="[buttonVariants(), 'w-full']"
                    data-test="activation-accept"
                    @click="accept"
                >
                    {{ t('kinetix.activation_accept') }}
                </button>
            </template>

            <template v-else-if="signedInAs">
                <p class="text-sm text-foreground" role="status">
                    {{
                        t('kinetix.activation_existing_wrong_account', {
                            account: signedInAs,
                            identifier: shownIdentifier,
                        })
                    }}
                </p>
                <button
                    v-if="logoutUrl"
                    type="button"
                    :class="[buttonVariants({ variant: 'outline' }), 'w-full']"
                    data-test="activation-sign-out"
                    @click="signOut"
                >
                    {{ t('kinetix.activation_sign_out') }}
                </button>
            </template>

            <template v-else>
                <p class="text-sm text-foreground">
                    {{
                        t('kinetix.activation_existing_sign_in', {
                            identifier: shownIdentifier,
                        })
                    }}
                </p>
                <a
                    v-if="loginUrl"
                    :href="loginUrl"
                    :class="[buttonVariants(), 'w-full']"
                    data-test="activation-sign-in"
                >
                    {{ t('kinetix.activation_sign_in') }}
                </a>
            </template>
        </div>

        <form v-else class="space-y-4" @submit.prevent="submit">
            <div class="space-y-2">
                <KinetixLabel for="activation-name">
                    {{ t('kinetix.activation_name') }}
                </KinetixLabel>
                <input
                    id="activation-name"
                    v-model="form.name"
                    type="text"
                    required
                    :class="inputClass"
                />
                <p v-if="form.errors.name" class="text-xs text-destructive">
                    {{ form.errors.name }}
                </p>
            </div>

            <div class="space-y-2">
                <KinetixLabel for="activation-password">
                    {{ t('kinetix.activation_password') }}
                </KinetixLabel>
                <input
                    id="activation-password"
                    v-model="form.password"
                    type="password"
                    required
                    :class="inputClass"
                />
                <p v-if="form.errors.password" class="text-xs text-destructive">
                    {{ form.errors.password }}
                </p>
            </div>

            <div class="space-y-2">
                <KinetixLabel for="activation-password-confirm">
                    {{ t('kinetix.activation_password_confirm') }}
                </KinetixLabel>
                <input
                    id="activation-password-confirm"
                    v-model="form.password_confirmation"
                    type="password"
                    required
                    :class="inputClass"
                />
            </div>

            <button
                type="submit"
                :disabled="form.processing"
                :class="[buttonVariants(), 'w-full']"
            >
                {{ t('kinetix.activation_submit') }}
            </button>
        </form>
    </div>
</template>
