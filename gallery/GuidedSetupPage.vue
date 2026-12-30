<script setup lang="ts">
/**
 * A whole account setup, as an app would write it: the guided wizard in its
 * page, with choice cards, inputs, steps to skip, one that depends on an
 * answer, and the review at the end.
 */
import { computed, reactive, ref } from 'vue';
import KinetixButton from '@/components/KinetixButton.vue';
import KinetixChoiceCards from '@/components/KinetixChoiceCards.vue';
import KinetixSetupPage from '@/components/KinetixSetupPage.vue';
import KinetixWizard from '@/components/KinetixWizard.vue';
import KinetixWizardReview from '@/components/KinetixWizardReview.vue';
import KinetixLabel from '@/components/KinetixLabel.vue';
import { inputClass } from '@/composables/useKinetixShadcnVariants';

const props = withDefaults(
    defineProps<{
        layout?: 'panel' | 'full';
        surface?: 'card' | 'plain';
        width?: string;
        columns?: number;
        startAt?: number;
        filled?: boolean;
    }>(),
    {
        layout: 'panel',
        surface: 'card',
        width: 'md',
        columns: 2,
        startAt: 0,
        filled: false,
    },
);

const TYPES = {
    store: 'Store',
    restaurant: 'Restaurant',
    services: 'Services',
    solo: 'I work on my own',
};
const PLACES = {
    shop: 'In a shop',
    online: 'Online',
    delivery: 'Home delivery',
};

const form = reactive({
    type: props.filled ? 'store' : '',
    places: props.filled ? ['shop', 'online'] : ([] as string[]),
    name: props.filled ? 'Blue Pencil Stationery' : '',
    phone: '',
    invite: '',
});
const step = ref(props.startAt);
const saving = ref(false);
const saved = ref(false);
const missing = ref(false);

const steps = computed(() => [
    {
        key: 'type',
        label: 'What kind of business is it?',
        description: 'We set up your catalog and reports for it.',
    },
    {
        key: 'places',
        label: 'Where do you sell?',
        description: 'Choose all that apply.',
        skippable: true,
    },
    {
        key: 'details',
        label: 'Tell us about your business',
        description: 'It appears on your receipts and invoices.',
    },
    {
        key: 'team',
        label: 'Who else is coming in?',
        description: 'We email them an invitation. You can do it later.',
        skippable: true,
        hidden: form.type === 'solo',
    },
    {
        key: 'review',
        label: 'Check that everything is right',
        description: 'You can change any answer before you finish.',
    },
]);

const answers = computed(() => [
    {
        key: 'type',
        label: 'Kind of business',
        value: TYPES[form.type as keyof typeof TYPES],
    },
    {
        key: 'places',
        label: 'Where you sell',
        value: form.places
            .map((place) => PLACES[place as keyof typeof PLACES])
            .join(', '),
    },
    { key: 'details', label: 'Business', value: form.name },
    ...(form.type === 'solo'
        ? []
        : [{ key: 'team', label: 'Invitation', value: form.invite }]),
]);

function guard(index: number): boolean {
    const key = steps.value[index].key;

    missing.value =
        (key === 'type' && !form.type) || (key === 'details' && !form.name);

    return !missing.value;
}

function skip(index: number): void {
    if (steps.value[index].key === 'places') {
        form.places = [];
    } else {
        form.invite = '';
    }
}

function finish(): void {
    saving.value = true;
    setTimeout(() => {
        saving.value = false;
        saved.value = true;
    }, 600);
}
</script>

<template>
    <KinetixSetupPage
        title="Set up your company"
        :layout="layout"
        :surface="surface"
        :width="width"
    >
        <template #exit>
            <KinetixButton variant="ghost" size="sm">Leave</KinetixButton>
        </template>

        <KinetixWizard
            v-model:step="step"
            :steps="steps"
            variant="guided"
            :before-next="guard"
            :busy="saving"
            @skip="skip"
            @finish="finish"
        >
            <template #type>
                <KinetixChoiceCards
                    :value="form.type"
                    :options="TYPES"
                    :columns="columns"
                    :details="[
                        {
                            value: 'store',
                            icon: 'store',
                            description: 'You sell products from stock',
                        },
                        {
                            value: 'restaurant',
                            icon: 'utensils-crossed',
                            description: 'Tables, orders and kitchen',
                        },
                        {
                            value: 'services',
                            icon: 'wrench',
                            description: 'Appointments and work orders',
                        },
                        {
                            value: 'solo',
                            icon: 'user',
                            description: 'No team for now',
                        },
                    ]"
                    @update:value="form.type = String($event)"
                />
                <p
                    v-if="missing"
                    role="alert"
                    class="mt-2 text-sm text-destructive"
                >
                    Choose one to continue.
                </p>
            </template>

            <template #places>
                <KinetixChoiceCards
                    multiple
                    :value="form.places"
                    :options="PLACES"
                    :columns="columns"
                    :details="[
                        {
                            value: 'shop',
                            icon: 'home',
                            description: 'Point of sale and cash register',
                        },
                        {
                            value: 'online',
                            icon: 'globe',
                            description: 'Online shop and payments',
                        },
                        {
                            value: 'delivery',
                            icon: 'truck',
                            description: 'Routes and couriers',
                        },
                    ]"
                    @update:value="form.places = $event as string[]"
                />
            </template>

            <template #details>
                <div class="gap-4 grid">
                    <div class="gap-1.5 grid">
                        <KinetixLabel for="setup-name"
                            >Business name</KinetixLabel
                        >
                        <input
                            id="setup-name"
                            v-model="form.name"
                            type="text"
                            autocomplete="organization"
                            :aria-invalid="missing || undefined"
                            :class="inputClass"
                        />
                    </div>
                    <div class="gap-1.5 grid">
                        <KinetixLabel for="setup-phone"
                            >Phone (optional)</KinetixLabel
                        >
                        <input
                            id="setup-phone"
                            v-model="form.phone"
                            type="tel"
                            autocomplete="tel"
                            :class="inputClass"
                        />
                    </div>
                </div>
            </template>

            <template #team>
                <div class="gap-1.5 grid">
                    <KinetixLabel for="setup-invite"
                        >A colleague's email</KinetixLabel
                    >
                    <input
                        id="setup-invite"
                        v-model="form.invite"
                        type="email"
                        :class="inputClass"
                    />
                </div>
            </template>

            <template #review="{ edit }">
                <KinetixWizardReview :items="answers" @edit="edit" />
                <p v-if="saved" role="status" data-test="saved">Saved</p>
            </template>
        </KinetixWizard>
    </KinetixSetupPage>
</template>
