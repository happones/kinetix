# Cookie Consent

A shadcn-styled cookie consent bar. Mount it once in your layout — it shows
until the visitor accepts or declines, then remembers the choice via a plain
browser cookie (no server round-trip) and stays hidden.

Out of the box it is a **simple accept/decline bar**. When your app uses
third-party services or other kinds of cookies, you can optionally:

- write your own text: in the config, with a prop, or with a slot
  ([Your own text](#your-own-text));
- list **cookie categories** (analytics, marketing…) with the services and
  cookies each one covers. The visitor then gets a **Preferences** dialog with
  one switch per category ([Cookie categories](#cookie-categories));
- load each third-party script only once its category is allowed
  ([Loading scripts after consent](#loading-scripts-after-consent)).

<Screenshot name="cookie-consent" alt="Cookie consent bar" />

---

## Installation

No migration, route, or controller — it's entirely config + a client-side cookie.

```php
'cookie_consent' => [
    'enabled' => env('KINETIX_COOKIE_CONSENT_ENABLED', false),

    // Name of the browser cookie recording the visitor's choice.
    'cookie_name' => env('KINETIX_COOKIE_CONSENT_COOKIE_NAME', 'kinetix_cookie_consent'),

    // How long the choice is remembered before the bar reappears.
    'expiry_days' => env('KINETIX_COOKIE_CONSENT_EXPIRY_DAYS', 365),

    // Domain the choice is saved for; null = the current host only.
    'domain' => env('KINETIX_COOKIE_CONSENT_DOMAIN'),

    // 'bottom' | 'top'.
    'position' => env('KINETIX_COOKIE_CONSENT_POSITION', 'bottom'),

    // Optional link to your cookie/privacy policy page, shown in the bar.
    'policy_url' => env('KINETIX_COOKIE_CONSENT_POLICY_URL'),

    // The bar's text: a translation key or plain text; null = Kinetix's.
    'message' => null,

    // Optional cookie categories, each with its own switch (see below).
    'categories' => [],
],
```

---

## The component

Mount it once, anywhere in your root layout — it renders nothing until the
config is enabled:

```vue
<script setup lang="ts">
import KinetixCookieConsent from '@/components/kinetix/KinetixCookieConsent.vue';
</script>

<template>
    <KinetixCookieConsent />
</template>
```

Everything is driven by the `cookie_consent` config block, shared to the
frontend via the `kinetix_cookie_consent` Inertia prop. Props and slots
override its text for one mount (see [Your own text](#your-own-text)).

### How visibility is resolved

Whether the visitor has already responded is resolved **entirely
client-side**: on mount, the component checks for the configured cookie
(`cookie_name`) and shows the bar only if it's absent. Clicking **Accept** or
**Decline** writes that cookie (`accepted` or `declined`) for `expiry_days`
days and hides the bar — no request to the server, no page reload.

The component is a light shell: the bar's code downloads only while the banner
is enabled and the visitor hasn't chosen yet. Visitors who already chose, and
apps with the banner off, never load it. To show the bar again (a "Cookie
settings" link, for example), set it visible, or open its Preferences dialog
straight away when you configured categories:

```ts
import { useKinetixCookieConsent } from '@/composables/useKinetixCookieConsent';

const consent = useKinetixCookieConsent();

consent.visible.value = true;   // the bar
consent.openPreferences();      // the bar, with the Preferences dialog open
```

### One choice for every subdomain

By default the cookie belongs to the host the visitor chose on, so an app that
gives each team its own subdomain (`acme.example.com`, `globex.example.com`)
asks again on every one. Set `domain` to save the choice for the whole domain:

```dotenv
KINETIX_COOKIE_CONSENT_DOMAIN=example.com
```

Or reuse the session cookie's domain with a callback (a callable array, so the
config stays cacheable):

```php
'domain' => [App\Support\CookieDomain::class, 'consent'],
```

```php
class CookieDomain
{
    public static function consent(): ?string
    {
        return config('session.domain'); // '.example.com'
    }
}
```

- A leading dot is optional; an empty value keeps the host-only cookie. A
  value that is not a host name (letters, digits, dashes and dots) is ignored
  the same way: it becomes a cookie attribute.
- On a host outside the domain (`localhost`, a preview URL) the choice is saved
  for that host, as without `domain`: browsers drop a cookie whose domain the
  host is not under.
- A choice already saved on the host is replaced by the domain-wide one the
  next time the visitor picks. Until then they keep the host's choice there.
- Use a registrable domain (`example.com`), never a public suffix such as
  `com` or `github.io`: the browser rejects it and the bar keeps coming back.

In your own pages, `@/composables/kinetixCookies` reads and writes cookies the
same way the bar does: `readCookie(name)`, `writeCookie(name, value, { days,
domain })` and `forgetCookie(name, domain?)` (site-wide path, `SameSite=Lax`,
safe during server-side rendering).

---

## Your own text

The bar's text comes, in order, from a prop of `<KinetixCookieConsent>`, from
the config, or from Kinetix's own translation.

**In the config**, `message` is a translation key of your app (so each
language gets its own text) or plain text:

```php
'message' => 'cookies.banner', // lang/en/cookies.php → 'banner' => 'We and our partners use cookies…'
```

**With props**, for one mount (already-translated text):

```vue
<KinetixCookieConsent
    :message="t('cookies.banner')"
    policy-url="/privacy"
    :policy-label="t('cookies.read_policy')"
    :accept-label="t('cookies.ok')"
    :decline-label="t('cookies.no_thanks')"
    :preferences-label="t('cookies.settings')"
/>
```

| Prop | Replaces |
|---|---|
| `message` | the text (`cookie_consent.message`) |
| `policyUrl` | the policy link (`cookie_consent.policy_url`); `null` hides it |
| `policyLabel` | the link's text ("Learn more") |
| `acceptLabel` / `declineLabel` | the two buttons' text |
| `preferencesLabel` | the Preferences button's text |

**With slots**, to replace a whole part of the bar:

```vue
<KinetixCookieConsent>
    <template #message="{ policyUrl, policyLabel }">
        <p>
            We use cookies for sign-in and, with your permission, for
            <strong>analytics</strong> and <strong>chat support</strong>.
            <a v-if="policyUrl" :href="policyUrl" class="underline">{{ policyLabel }}</a>
        </p>
    </template>

    <template #actions="{ accept, decline, openPreferences, hasCategories }">
        <KinetixButton v-if="hasCategories" variant="ghost" size="sm" @click="openPreferences">Settings</KinetixButton>
        <KinetixButton variant="outline" size="sm" @click="decline">Only necessary</KinetixButton>
        <KinetixButton size="sm" @click="accept">Allow all</KinetixButton>
    </template>
</KinetixCookieConsent>
```

Give your actions both a way to accept and a way to decline: a bar that only
accepts doesn't ask for consent.

---

## Cookie categories

List the kinds of cookies your app sets. Each entry's key is how your code
refers to it, so use letters, digits, dashes and underscores (up to 40);
`kinetix:doctor` names any other key, which is left out of the bar.

```php
'categories' => [
    'necessary' => [
        'label'       => 'cookies.necessary',             // a translation key or text
        'description' => 'cookies.necessary_description',
        'required'    => true,                             // always on: no switch to turn off
        'cookies'     => ['XSRF-TOKEN', 'laravel_session'],
    ],
    'analytics' => [
        'label'       => 'cookies.analytics',
        'description' => 'cookies.analytics_description',
        'services'    => ['Google Analytics'],
        'cookies'     => ['_ga', '_gid'],
    ],
    'support' => [
        'label'    => 'Chat support',
        'services' => ['Intercom'],
    ],
],
```

| Key | |
|---|---|
| `label` | The category's name (default: its key as a headline, `Analytics`). |
| `description` | What it is for. Optional. |
| `required` | `true` for cookies the app can't work without: shown as **Always on**, always allowed. |
| `services` | The third-party services it covers, as shown to the visitor. |
| `cookies` | The cookie names it sets, as shown to the visitor. |

Labels, descriptions and service names go through `__()`, so a translation key
of your app is shown in the visitor's language.

With categories, the bar gets a **Preferences** button. Its dialog lists each
category with its description, services and cookies, and a switch. Nothing is
switched on in advance: the dialog starts from the visitor's saved choice, or
from the required categories alone. **Reject all**, **Save choices** and
**Accept all** close it. The dialog's code downloads the first time it opens.

### What is saved

The choice is saved in the same cookie:

| Value | Allows |
|---|---|
| `accepted` | every category |
| `declined` | only the required ones |
| `custom:analytics\|support` | those, plus the required ones |

A choice saved before you add a category doesn't cover it unless it was
`accepted`. To ask everyone again after changing your categories, change
`cookie_name`.

Without categories, only **Accept** allows anything. While the bar is off
(`enabled` false), nothing is allowed.

---

## Loading scripts after consent

In the browser, run a third-party script only once its category is allowed.
`whenAllowed()` runs the callback once: right away when the visitor already
allowed it, or as soon as they do.

```ts
import { useKinetixCookieConsent } from '@/composables/useKinetixCookieConsent';

const consent = useKinetixCookieConsent();

consent.whenAllowed('analytics', () => {
    const script = document.createElement('script');
    script.src = 'https://www.googletagmanager.com/gtag/js?id=G-XXXX';
    script.async = true;
    document.head.appendChild(script);
});

consent.allows('support'); // true / false, reactive
```

`useKinetixCookieConsent()` also gives `choice` (the saved choice, or null),
`categories`, `accept()`, `decline()`, `save(['analytics'])` and
`openPreferences()`.

For scripts outside Vue (a tag manager), every saved choice is announced on
`window`:

```js
window.addEventListener('kinetix:cookie-consent', (event) => {
    // event.detail = { status: 'custom', allowed: ['necessary', 'analytics'] }
});
```

On the server, for example to render a script tag only for visitors who
allowed it:

```php
use Happones\Kinetix\Support\CookieConsent;

if (CookieConsent::allows('analytics')) {
    // …
}
```

The browser writes this cookie unencrypted, so while the bar is enabled
Kinetix excludes it from Laravel's cookie encryption (`EncryptCookies`):
`CookieConsent::allows()` and `request()->cookie()` read it as written.

---

## Localization

The bar's message, the "Learn more" link, the buttons and the Preferences
dialog are translated (`cookie_consent_*`) in every Kinetix language (de, en,
es, fr, ja, pt, ru, zh). Your own message and categories use your app's
translation keys, as above.

## Teams

The configuration is the app's, the same for every team, and the choice
belongs to the visitor's browser (and to `domain`, when set). It holds no
team's data. Nothing changes with teams off.
