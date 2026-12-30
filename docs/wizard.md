# Wizard

Kinetix ships a multi-step **Wizard** in two forms:

- a **form layout component** (`Wizard` + `Step`) that breaks a form schema into
  steps, and
- a **standalone `<KinetixWizard>`** Vue component you can drop into any page —
  account setup, gated flows, anything — with shadcn variants and an optional
  **completion gate** middleware.

For an account setup, see the [guided variant](#guided-setup): one question per
screen on a page of its own, with no step numbers.

---

## 1. Wizard as a form layout

Inside a `Form` schema, wrap steps in a `Wizard`:

```php
use Happones\Kinetix\Forms\Components\Wizard;
use Happones\Kinetix\Forms\Components\Step;
use Happones\Kinetix\Forms\Components\TextInput;

Wizard::make()
    ->variant('stepper') // stepper (default) | default | simple | vertical | panels | gradient | guided
    ->fullWidth() // ->fullWidth(false) for a compact, centered indicator
    ->stepLayout('stacked') // inline (default) | stacked | tooltip — stepper variant, horizontal only
    ->steps([
        Step::make('Account')->schema([
            TextInput::make('email')->required(),
        ]),
        Step::make('Profile')->icon('user')->description('About you')->color('info')->schema([
            TextInput::make('name')->required(),
        ]),
    ])
```

Advancing is blocked until the **required** fields in the current step are
filled (server-side validation still runs on submit). Fields across all steps
are validated and saved like any other layout.

### The current step lives in the URL

Every step change writes it into the query string — `?step=profile` — so a
reload or a shared link reopens it (a client-side history replace: no request,
and Back leaves the page). A link can't skip work, though: the wizard opens the
named step only when the steps before it are complete (their required fields
filled). On an edit form that is usually the case; a reload of an empty create
form starts over at the first incomplete step, and the URL is corrected to it.

- Step keys are the label's slug; fix one with `Step::make(__('Plan'))->key('billing')`.
- `->persistStepInQueryString('wizard_step')` uses another param;
  `->persistStepInQueryString(false)` keeps it local.
- Off app-wide with `kinetix.forms.query_string.steps` = `false` (env
  `KINETIX_WIZARD_STEPS_IN_QUERY_STRING=false`).
- Wizards inside a modal never touch the URL.

See [§2 Step layout](#step-layout-stepper-variant-horizontal) and
[§2 Per-step colors](#per-step-colors-stepper-variant) below for what
`stepLayout()` and `Step::color()` do — they apply to both surfaces since the
form layout renders through the same `<KinetixWizard>` core.

---

## 2. Standalone `<KinetixWizard>`

Use it in a page to drive a flow whose step content is whatever you want.
Provide step metadata via `:steps` and step content via a slot named after each
step's `key` (or the scoped default slot):

```vue
<script setup lang="ts">
import KinetixWizard from "@/components/kinetix/KinetixWizard.vue";

const steps = [
  { key: "plan", label: "Choose a plan", icon: "credit-card" },
  { key: "team", label: "Invite your team", icon: "user" },
  { key: "done", label: "Finish" },
];

function onFinish() {
  router.visit("/dashboard");
}
</script>

<template>
  <KinetixWizard :steps="steps" variant="gradient" @finish="onFinish">
    <template #plan> …plan picker… </template>
    <template #team> …team form… </template>
    <template #done> …summary… </template>
  </KinetixWizard>
</template>
```

### Props

| Prop          | Type                                                              | Default      | Notes |
| ------------- | ------------------------------------------------------------------ | ------------ | ----- |
| `steps`       | `KinetixWizardStep[]`                                             | —            | `{ key?, label, description?, icon?, color? }`, plus `skippable?`, `continueLabel?` and `hidden?` for `guided` |
| `variant`     | `stepper \| default \| simple \| vertical \| panels \| gradient \| guided` | `stepper`    | Step-indicator style; `guided` has none, see [Guided setup](#guided-setup) |
| `progressLine` | `boolean`                                                         | `true`       | The `guided` variant's thin progress line |
| `orientation` | `horizontal \| vertical`                                          | `horizontal` | Stepper orientation (the `stepper` variant) |
| `stepLayout`  | `inline \| stacked \| tooltip`                                    | `inline`     | How each step's indicator + label are arranged (`stepper` variant, horizontal only) |
| `fullWidth`   | `boolean`                                                          | `true`       | Stretch the horizontal indicator to fill the container and distribute steps evenly. `false` = compact, centered, content-sized |
| `slug`        | `string \| null`                                                  | `null`       | When set, finishing marks completion server-side (gate) |
| `step`        | `number`                                                          | `0`          | Controlled current step (`v-model:step`) |
| `linear`      | `boolean`                                                          | `true`       | Restrict indicator jumps to reached steps |
| `beforeNext`  | `(fromIndex) => boolean \| Promise<boolean>`                      | —            | Return `false` / reject to block advancing (per-step validation) |
| `busy`        | `boolean`                                                          | `false`      | Your own pending state, such as `form.processing` of the save run on `finish`. While `true`, Back, Finish and the step indicator are locked and the primary button shows a spinner. See [Saving on finish](#saving-on-finish) |
| `errorSteps`  | `number[]`                                                        | `[]`         | Step indexes holding a validation error — their indicator is marked destructive, they stay navigable even under `linear`, and when new errors arrive the wizard **auto-jumps to the first errored step** (unless the current step already holds one) — the same contract as form Tabs. Set automatically for form wizards; see [Forms → Error Focus](/forms#_8-error-focus-in-tabs-wizards) |

### Events & slots

- Events: `update:step`, `step-change`, `finish`, and `skip` (the step's index,
  `guided` only).
- Slots: `#<step.key>` (or scoped `#default="{ step, index, stepKey }"`) for
  content; `#actions="{ next, prev, finish, isFirst, isLast, busy, current }"`
  to replace the Back/Next/Finish bar. The slot's `busy` already includes the
  `busy` prop, and its `next`, `prev` and `finish` do nothing while it is `true`.

### Saving on finish

`finish` is a plain event: the wizard can't wait for the request its handler
starts. Pass the request's state back through `busy`, so the Finish button stays
locked until the save ends and a second click can't send the form again:

```vue
<script setup lang="ts">
const form = useForm({ name: "", plan: "" });

function submit() {
  form.post("/setup");
}
</script>

<template>
  <KinetixWizard :steps="steps" :busy="form.processing" @finish="submit">
    …
  </KinetixWizard>
</template>
```

When the save fails (a validation error), `form.processing` turns back to
`false` and the user can fix the step and finish again. While a `beforeNext`
guard or the `slug` completion call runs, the wizard locks itself the same way.

### Variants

`stepper` *(default)* is the official shadcn/Reka **Stepper** — numbered
indicators with titles, descriptions and connecting separators, built on
`reka-ui`'s Stepper primitives.

<Screenshot name="wizard-stepper" alt="Wizard — stepper variant (default)" />

```vue
<KinetixWizard :steps="steps" />
```

Screen readers hear the current step as "Step 2 of 4" in the app's language
(`wizard_step_of`); the stepper primitive's own fixed-English announcement is
hidden.

Set `orientation="vertical"` for a left-rail stepper (indicator + label side
by side, one step per row):

<Screenshot name="wizard-stepper-vertical" alt="Wizard — stepper, vertical orientation" />

```vue
<KinetixWizard :steps="steps" orientation="vertical" />
```

By default the horizontal indicator stretches to fill its container, spreading
the steps evenly. Pass `:full-width="false"` (or `->fullWidth(false)` on the PHP
`Wizard`) for a compact indicator that sizes to its content and centers itself —
handy when the form is narrower than the page:

<Screenshot name="wizard-compact" alt="Wizard — stepper, compact (full-width off)" />

```vue
<KinetixWizard :steps="steps" :full-width="false" />
```

The other designs — each a self-contained, differently-styled indicator (none
support `stepLayout` or per-step `color`, see below):

<Screenshot name="wizard-default" alt="Wizard — default variant" />

```vue
<KinetixWizard :steps="steps" variant="default" />
```

<Screenshot name="wizard-gradient" alt="Wizard — gradient variant" />

```vue
<KinetixWizard :steps="steps" variant="gradient" />
```

<Screenshot name="wizard-panels" alt="Wizard — panels variant" />

```vue
<KinetixWizard :steps="steps" variant="panels" />
```

<Screenshot name="wizard-vertical-rail" alt="Wizard — vertical variant (left rail)" />

```vue
<KinetixWizard :steps="steps" variant="vertical" />
```

<Screenshot name="wizard-simple" alt="Wizard — simple variant (progress bar + counter)" />

```vue
<KinetixWizard :steps="steps" variant="simple" />
```

### Step layout (`stepper` variant, horizontal)

`stepLayout` controls how each step's indicator and label are arranged —
independent of `variant`/`orientation`/`fullWidth`/per-step `color`, so any
combination works:

- **`inline`** *(default)* — indicator + label side by side; the label is
  hidden below the `sm` breakpoint (see the default screenshot above).
- **`stacked`** — indicator on top, label/description centered below,
  **always** visible (not hidden on mobile), truncated to one line each. Good
  when the label matters more than a side-by-side saving of vertical space.
- **`tooltip`** — indicator only; label/description are shown in a hover/focus
  tooltip instead. The most compact option — ideal for many steps (5-6+) on
  narrow viewports, since no label text is ever laid out inline. The label is
  still available to assistive tech via `aria-label` on the trigger.

<Screenshot name="wizard-stacked" alt="Wizard — stacked step layout" />

```vue
<KinetixWizard :steps="steps" step-layout="stacked" />
```

<Screenshot name="wizard-tooltip" alt="Wizard — tooltip step layout" />

```vue
<KinetixWizard :steps="steps" step-layout="tooltip" />
```

On the PHP form layout, set it once for the whole `Wizard`:

```php
Wizard::make()->stepLayout('stacked')->steps([...]);
```

### Per-step colors (`stepper` variant)

Give an individual step its own accent color once it's active/complete —
independent of `stepLayout`. Upcoming steps always stay neutral regardless of
their configured color, so the accent only appears once the user reaches or
passes that step:

<Screenshot name="wizard-step-colors" alt="Wizard — per-step colors" />

```vue
<script setup>
const steps = [
  { key: 'account', label: 'Account', icon: 'user', color: 'success' },
  { key: 'plan', label: 'Plan', icon: 'credit-card', color: 'info' },
  { key: 'done', label: 'Finish', icon: 'check', color: 'warning' },
];
</script>

<template>
  <KinetixWizard :steps="steps" />
</template>
```

```php
Wizard::make()->steps([
    Step::make('Account')->icon('user')->color('success')->schema([...]),
    Step::make('Plan')->icon('credit-card')->color('info')->schema([...]),
    Step::make('Finish')->icon('check')->color('warning')->schema([...]),
]);
```

Accepted colors: `success` · `danger` · `warning` · `info` · `primary` · `gray`
(same tokens as everywhere else in Kinetix — Actions, badges, stat cards).

### Overflow / responsive behavior

With many steps (5-6+) and/or long labels, the horizontal `stepper` indicator
can need more width than the viewport has. Rather than breaking the page's
layout, it scrolls internally (the indicator strip sits in its own scroll
container), and step titles/descriptions truncate instead of forcing the row
wider. This holds across every `stepLayout` and combination of `fullWidth` —
tested at mobile (375px), tablet (768px) and desktop widths with 6 steps and
realistic label lengths.

---

## Guided setup

`variant="guided"` is a wizard for setting up an account: one question per
screen, on a page that reads like a dialog. It shows no step numbers. There is a
back arrow, a thin progress line, a main button and, where you allow it, "Skip
for now".

<Screenshot name="wizard-guided" alt="Guided wizard — a question with choice cards, inside its setup page" />

```vue
<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import { computed } from "vue";
import KinetixChoiceCards from "@/components/kinetix/KinetixChoiceCards.vue";
import KinetixSetupPage from "@/components/kinetix/KinetixSetupPage.vue";
import KinetixWizard from "@/components/kinetix/KinetixWizard.vue";
import KinetixWizardReview from "@/components/kinetix/KinetixWizardReview.vue";

const form = useForm({ type: "", name: "", invite: "" });

const TYPES = { store: "Store", services: "Services", solo: "On my own" };

const steps = computed(() => [
  { key: "type", label: "What kind of business is it?" },
  { key: "details", label: "Tell us about your business" },
  {
    key: "team",
    label: "Who else is coming in?",
    skippable: true,
    hidden: form.type === "solo", // not asked to someone on their own
  },
  { key: "review", label: "Check that everything is right" },
]);

const answers = computed(() => [
  { key: "type", label: "Kind of business", value: TYPES[form.type] },
  { key: "details", label: "Business", value: form.name },
]);

const guard = (index: number) =>
  ({ type: !!form.type, details: !!form.name })[steps.value[index].key] ?? true;
</script>

<template>
  <KinetixSetupPage title="Set up your company">
    <template #exit><a href="/logout">Leave</a></template>

    <KinetixWizard
      :steps="steps"
      variant="guided"
      :before-next="guard"
      :busy="form.processing"
      @skip="form.reset('invite')"
      @finish="form.post('/setup')"
    >
      <template #type>
        <KinetixChoiceCards
          :value="form.type"
          :options="TYPES"
          :details="[{ value: 'store', icon: 'store', description: 'You sell products' }]"
          @update:value="form.type = $event"
        />
      </template>
      <template #details>…</template>
      <template #team>…</template>
      <template #review="{ edit }">
        <KinetixWizardReview :items="answers" @edit="edit" />
      </template>
    </KinetixWizard>
  </KinetixSetupPage>
</template>
```

- **The question** is the step's `label`, and `description` the line under it.
  Don't repeat them in the content.
- **`beforeNext`** still decides whether a step can be left. Say why not beside
  the field: the wizard only stays where it is.
- **`skippable`** adds "Skip for now". It emits `skip` with the step's index and
  moves on without running `beforeNext`: clear what was typed there.
- **`hidden`** passes over a step, in both directions. Make it depend on an
  earlier answer. The progress line doesn't count it.
- **`continueLabel`** changes the main button's text on that step.
- **`edit(key)`**, a slot prop, opens an earlier step from a review. The main
  button then reads "Save change" and comes back. If the new answer brings in a
  step that was hidden, that one is asked first.
- **Enter** in a text input is the main button. In a textarea, or in a form of
  your own inside a step, it does what it always does.
- **Focus** goes to the question on every move, so screen readers read it.
- **Motion** is CSS only, with no extra dependency. With
  [reduced motion](/accessibility) the steps just change.

`skippable`, `hidden` and `continueLabel` do nothing in the other variants.

### The page around it

`<KinetixSetupPage>` is a screen of its own. Give it no app layout, or a blank
one. The wizard's back arrow and progress line go in its header, however deep
the wizard is.

| Prop | Values | Default | |
|---|---|---|---|
| `title` | `string` | — | A few words at the center of the header |
| `layout` | `panel` \| `full` | `panel` | `panel`: header and content together, centered like a dialog. `full`: the header spans the screen and stays on top while scrolling |
| `surface` | `card` \| `plain` | `card` | Border and shadow, or straight on the page |
| `width` | `sm` \| `md` \| `lg` \| `xl` \| a CSS length | `md` | How wide the content gets: 28, 40, 52 or 68rem |

Slots: the content, `exit` (end of the header) and `footer` (under the content).
On a phone the content always takes the full width, without border or shadow.

A full page with the content floating on a card:

<Screenshot name="wizard-guided-full" alt="Guided wizard — full page layout with the content on a wide card" />

```vue
<KinetixSetupPage title="Set up your company" layout="full" width="lg">
```

Without a setup page around it, the guided wizard draws the arrow and the line
itself, so it also fits in a card or a dialog.

<Screenshot name="wizard-guided-review" alt="Guided wizard — the review, with a Change button per answer" />

### Written in PHP

The same wizard as a form layout, with the fields and the validation in PHP:

```php
Wizard::make()->variant('guided')->steps([
    Step::make(__('What kind of business is it?'))->key('type')->schema([
        Radio::make('type')->label('')->required()
            ->options(BusinessType::class)
            ->optionDescriptions(['store' => __('You sell products')])
            ->cards(),
    ]),
    Step::make(__('Who else is coming in?'))->key('team')->skippable()->schema([
        TextInput::make('invite')->email()->hiddenWhen('type', 'solo'),
    ]),
]);
```

```vue
<KinetixSetupPage title="Set up your company">
  <KinetixForm :form="form" :processing="saving" @submit="save" />
</KinetixSetupPage>
```

- **The last button submits the form.** `<KinetixForm>` drops its own submit
  button and its slot. Pass `processing` while the save runs, so a second click
  can't send it again.
- **What is missing is said** under each field when someone tries to move on: a
  required field left blank, or a value its rules refuse.
- **`->skippable()`** puts the step's fields back to the values the form opened
  with, so skipping on an edit form never erases what is stored. The button
  isn't offered while it would leave a required field empty.
- **A step whose fields are all hidden** by `visibleWhen()` / `hiddenWhen()` is
  passed over. The server already ignores those fields.
- `->continueLabel('…')` per step and `->progressLine(false)` on the wizard.

The server validates everything on submit, skipped steps included. An error
opens the step that has it. The review is for your own pages: a form wizard
doesn't build one.

To keep people here until they finish, add the [gate](#_3-gating-routes-until-a-wizard-is-completed):
once per user, or once for the whole team.

---

## 3. Gating routes until a wizard is completed

Make part of your app inaccessible until the user finishes a wizard.

**1.** Enable the module and map the wizard slug to the route hosting it:

```php
// config/kinetix.php
'wizards' => [
    'enabled' => env('KINETIX_WIZARDS_ENABLED', true),
    'gates'   => [
        'account-setup' => 'account.setup', // route name to redirect to
    ],
],
```

```bash
php artisan vendor:publish --tag=kinetix-wizards-migrations
php artisan migrate
```

**2.** Apply the middleware to the routes you want gated:

```php
Route::middleware(['auth', 'kinetix.wizard:account-setup'])->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
});

// The wizard page itself — NOT gated (the middleware lets its own route through)
Route::get('/welcome', SetupController::class)->name('account.setup');
```

Until the user completes `account-setup`, every gated route redirects them to
`account.setup`.

**3.** Finish the wizard with its `slug` so completion is persisted and the gate
opens:

```vue
<KinetixWizard slug="account-setup" :steps="steps" @finish="router.visit('/dashboard')" />
```

Completion is stored per user (or per user and team when `kinetix.wizards.teams`
is on). The self-service endpoints are `GET {prefix}/wizards/{slug}` (status)
and `POST {prefix}/wizards/{slug}/complete`. To re-run a wizard, call
`WizardManager::reset($user, $slug)`. If more than one model signs in to your
app, see [What each account keeps](/credentials#what-each-account-keeps).

The page the user was going to is remembered, so the wizard's controller can
send them back to it when it's done:

```php
return redirect()->intended(route('dashboard'));
```

A JSON request under a gated route gets a `409` with `{ wizard, url }` instead
of a redirect, and a wizard route under the team segment (`{current_team}`)
gets the team being served.

### A setup that must hold: team scope and your data

An account setup that a whole team depends on needs two more things: one
member completes it for everyone, and finishing the wizard isn't enough —
the information it collects must exist. Give the gate as an array:

```php
// config/kinetix.php
'wizards' => [
    'gates' => [
        'account-setup' => [
            'route'     => 'account-setup',
            'scope'     => 'team',                               // once for the whole team
            'completed' => [App\Kinetix\AccountSetup::class, 'done'], // your data decides
        ],
    ],
],
```

```php
namespace App\Kinetix;

class AccountSetup
{
    public static function done(User $user, int|string|null $teamKey): bool
    {
        return BusinessProfile::query()->where('team_id', $teamKey)->whereNotNull('completed_at')->exists();
    }
}
```

| Key | What it does |
|---|---|
| `route` | Where gated routes send the user (the string form's value) |
| `scope` | `user` (default): each user completes it. `team`: one member completes it for the team |
| `completed` | A callable array (or invokable class) receiving the user and the team key. It decides completion from your data instead of a stored row, and the self-service `complete` endpoint then answers `403`: the gate opens when the data is saved, never by asking |

A callable array keeps `config:cache` working; a closure in config doesn't.

With such a gate, don't give `<KinetixWizard>` the `slug`: finishing it would
ask the `complete` endpoint, which refuses. Let its last step submit your form,
and the gate opens once the controller saves the data.

All strings are localized (`wizard_*`, en/es/fr/pt).
