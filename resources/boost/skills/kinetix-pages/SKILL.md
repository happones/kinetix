---
name: kinetix-pages
description: "Custom (non-resource) pages in Kinetix: the Happones\\Kinetix\\Pages\\Page class declaring a page's heading and its header/footer action bars, the <KinetixPageShell> component that renders them around arbitrary content, and the kinetix:make-page generator. Activates when building a screen that is not a CRUD resource — a dashboard, a POS terminal, a custom wizard, a bulk-action page — or when scaffolding a blank page with action bars. Also the <KinetixSettingsLayout> / <KinetixSectionNav> components for a settings-style page whose sections each have their own URL."
license: MIT
metadata:
  author: happones
---

# Kinetix Custom Pages

## When to Apply

Activate this skill when:
- Building a screen that is **not** a CRUD resource: a dashboard, a terminal, a custom wizard, a bulk-adjust form.
- Declaring a page's heading and header/footer actions **from PHP** while the body stays your own Vue.
- Running `kinetix:make-page`, or wondering where a blank page scaffold lives.
- Choosing between `Page` + `KinetixPageShell` and composing `KinetixPageHeader`/`KinetixPageFooter` by hand.
- Building a settings or configuration area: a heading, a menu of sections and the current section's content.

## Documentation

For full details, reference `docs/pages.md` (published at https://happones.github.io/kinetix/pages).

## Scaffold

```bash
php artisan kinetix:make-page InventoryAdjust
# --sticky-footer  --no-controller  --no-view  --force
```

Writes `app/Kinetix/Pages/InventoryAdjustPage.php`, a single-action controller, and `resources/js/pages/Kinetix/InventoryAdjust.vue`, then prints the route line to register. The suffix is normalized: `InventoryAdjust` and `InventoryAdjustPage` both yield `InventoryAdjustPage`.

## The page class

```php
use Happones\Kinetix\Actions\Action;
use Happones\Kinetix\Pages\Page;

class InventoryAdjustPage extends Page
{
    protected ?string $heading = 'Adjust stock';
    protected bool $stickyFooter = true;

    protected function buildHeaderActions(): array
    {
        return [
            Action::make('history')->label(__('inventory.history'))->icon('history')
                ->color('gray')->url(fn ($record) => route('inventory.history', $record)),
        ];
    }

    protected function buildFooterActions(): array
    {
        return [
            Action::make('cancel')->label(__('inventory.cancel'))->color('gray')
                ->url(route('inventory.index')),
            Action::make('post')->label(__('inventory.post'))->icon('check')
                ->requiresConfirmation(__('inventory.post_confirm'))
                ->inertiaVisit(route('inventory.post'), ['method' => 'post']),
        ];
    }
}
```

```php
return inertia('Kinetix/InventoryAdjust', [
    'page' => fn () => InventoryAdjustPage::make()->record($item)->toArray(),
]);
```

```vue
<KinetixPageShell :page="page">
    <MyOwnComponent />
</KinetixPageShell>
```

## Settings layout

`docs/settings-layout.md`. `<KinetixSettingsLayout :title :description? :items label? variant="sidebar|tabs" match="exact|prefix">` with a default slot (the section) and an `actions` slot (beside the `h1`). `<KinetixSectionNav>` is the menu alone, same `items`/`label`/`variant`/`match`.

```ts
// KinetixSectionNavItem
{ title: string; href: string | { url: string }; icon?: string | Component | null; active?: boolean }
```

- Put the layout in a Vue layout component that builds the sections; each section's page renders only its content.
- Build hrefs with `useKinetixTeams().teamUrl('/settings/users')` (team route key; unchanged with teams off). Titles are shown as given: translate them first.
- `sidebar` (default): column from `lg`, one sideways-scrolling row below it. `tabs`: a tab strip above the content at every width.
- The current section comes from the page path; `match="prefix"` also covers the pages below a section, and only the closest section counts. `active` on an item overrides it.
- Leaving a section out of `items` only hides it: guard its route on the server.

## Best Practices

- **The page declares CHROME only.** Heading, description, two action bars. It says nothing about the body on purpose — put a Kinetix table, a form, or your own components in the slot.
- **`->record($model)` whenever the page is about one.** Actions are serialized against it, so `->url(fn ($record) => …)` and `->authorize()` both receive it. Without it, a URL closure that requires a record is serialized as null.
- **Authorization happens at serialization.** An action the user may not run, or that hid itself, is dropped before it reaches the browser — never guard it in the Vue layer.
- **Order footer actions primary-LAST.** Below `sm` the footer row reverses so the last action lands on top under the thumb: Cancel first, Save last.
- **Wrap every label in `__()`.** These are the app's strings, not Kinetix's.
- **A page action carries no form.** To open one in a modal, use `->dispatch('event')` and host the modal on the page; pass `flat` to `<KinetixForm>` so Sections don't render a card inside the panel.
- **A footer Save for the form in the body**: `Action::make('save')->submits('form-id')`, and `<KinetixForm id="form-id" hide-submit @submit="...">` in the body — values, validation and errors stay the form's own.
- **`Page` is optional sugar.** Composing `<KinetixPageHeader>` + `<KinetixPageFooter>` with plain `KinetixAction[]` props is equally valid and better when the layout between them is unusual.
- **Don't confuse it with two neighbours**: `SettingsPage` is a database-backed key/value form (see `kinetix-settings`); `Table::footerActions()` renders inside a table's own footer card, not at page level.
- **Page props are closures** (`'page' => fn () => …`, as the scaffold writes them): Inertia calls only the ones a response sends, so a partial reload never builds the chrome. Authorization stays where it is.
- **Nothing is auto-discovered.** You register the route and return the Inertia response; there is no page router.
