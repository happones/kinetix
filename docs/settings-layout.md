# Settings Layout

A settings-style page has a heading, a menu of its sections and the current section's content. Kinetix ships that shape as two components:

- `<KinetixSettingsLayout>` — the whole page: heading, menu and content.
- `<KinetixSectionNav>` — the menu alone, for a page that builds its own shell.

Both are presentational. You build the list of sections and render each section's page; the layout marks the current one and arranges the rest.

<Screenshot name="settings-layout" alt="A Configuration page with Business, Users, Roles, Branches, Invoicing, Billing, Mail templates and Activity in a column beside the Business details form" />

## Installation

Both components ship with the Kinetix components. Re-publish them after upgrading:

```bash
php artisan vendor:publish --tag=kinetix-components --force
```

## 1. A settings layout

Wrap each section's page in the layout. A Vue layout component that holds the menu keeps every page to its own content:

```vue
<!-- resources/js/layouts/ConfigurationLayout.vue -->
<script setup lang="ts">
import { computed } from 'vue';
import KinetixSettingsLayout from '@/components/kinetix/KinetixSettingsLayout.vue';
import { useKinetixCan } from '@/composables/useKinetixCan';
import { useKinetixTeams } from '@/composables/useKinetixTeams';
import type { KinetixSectionNavItem } from '@/types/kinetix';

defineProps<{ title: string; description?: string }>();

const { can } = useKinetixCan();
const { teamUrl } = useKinetixTeams();

const sections = computed<KinetixSectionNavItem[]>(() => [
    { title: 'Business', href: teamUrl('/settings'), icon: 'store' },
    { title: 'Users', href: teamUrl('/settings/users'), icon: 'users' },
    ...(can('settings.manage')
        ? [{ title: 'Application', href: teamUrl('/settings/application'), icon: 'settings' }]
        : []),
]);
</script>

<template>
    <KinetixSettingsLayout :title="title" :description="description" :items="sections">
        <template #actions>
            <!-- optional: buttons beside the heading -->
        </template>

        <slot />
    </KinetixSettingsLayout>
</template>
```

| Prop | Type | Default | Description |
|---|---|---|---|
| `title` | `string` | — | The page heading (an `h1`) |
| `description` | `string \| null` | `null` | A line under the heading |
| `items` | `KinetixSectionNavItem[]` | — | The sections, in order |
| `label` | `string` | `kinetix.sections` ("Sections") | The menu's accessible name |
| `variant` | `'sidebar' \| 'tabs'` | `'sidebar'` | Where the menu goes |
| `match` | `'exact' \| 'prefix'` | `'exact'` | How the current section is found |

**Slots:** `default` (the section's content) and `actions` (beside the heading).

## 2. Sections

```ts
interface KinetixSectionNavItem {
    title: string;
    href: string | { url: string };
    icon?: string | Component | null;
    active?: boolean;
}
```

- `title` is shown as is: translate it before passing it.
- `href` is a URL, absolute or relative, or a route object with a `url` (what typed route helpers return). Each section is an Inertia link.
- `icon` is a [registered icon](icons.md) name (`'users'`) or any Vue component.
- `active` decides the current section yourself. Leave it out and the layout compares paths with the current page's.

### Finding the current section

With `match: 'exact'` a section is current when its path is the page's path; the query string, the hash and a trailing slash don't count. With `match: 'prefix'` a section is also current on the pages below it (`/settings/users/42/edit` lights up **Users**). Only the closest section counts: `/settings` stays off while `/settings/users` is current. The current link carries `aria-current="page"`.

## 3. Variants

### `sidebar` (default)

The menu is a column beside the content from the `lg` breakpoint up. Below it, the menu is one row of sections that scrolls sideways, with the current one scrolled into view, so a long menu never pushes the content off a phone's screen.

<Screenshot name="settings-layout-phone" alt="The same page on a phone: one row of sections above the form, the current one first" />

### `tabs`

The menu is one row of tabs above the content at every width, for a short list of sections or a page that needs the full width. A row longer than the page scrolls sideways.

<Screenshot name="settings-layout-tabs" alt="The sections as a row of tabs above the Business details form" />

## 4. The menu alone

`<KinetixSectionNav>` takes the same `items`, `label`, `variant` and `match`:

```vue
<KinetixSectionNav :items="sections" label="Account" variant="sidebar" match="prefix" />
```

It renders a `<nav>` with a list of links and nothing around it.

## 5. Teams and permissions

The layout reads no data and calls no endpoint. Everything it shows comes from the `items` you pass, so:

- **Team scoping is in the URLs you build.** Build team routes with `teamUrl()` (or your route helper with the current team), never with a numeric id. With teams off, `teamUrl()` returns the path unchanged and the layout works the same.
- **Hiding a section is not authorization.** Leave a section out of `items` when the user can't open it, and keep its page guarded on the server (a policy, or Laravel's `can:` middleware). The menu only decides what is shown.

## 6. Accessibility

- The menu is a `<nav>` named by `label`; the current section has `aria-current="page"`.
- The heading is the page's `h1`.
- Icons are decorative (`aria-hidden`): every section has its text.
- Every section is a link at least 28px tall, above the 24px minimum target.

## See also

- [Settings](settings.md) — database-backed settings pages; mount `<KinetixSettingsForm>` inside a section.
- [Custom Pages](pages.md) — a page with header and footer action bars.
