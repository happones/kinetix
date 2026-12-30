---
name: kinetix-development
description: Development guide, structure rules, and best practices for Kinetix Notifications, Widgets, Tables, Forms, Infolists, Actions, Import/Export, and Relation Managers.
---

# Kinetix Development Skill

This skill contains the conventions, requirements, and implementation patterns for Kinetix **Notifications**, **Widgets**, **Tables**, **Forms**, **Infolists**, **Actions** (+ confirmation modals, authorization, bulk), **Import/Export**, and **Relation Managers**. Refer to this guide whenever creating new features or refactoring components.

---

## 1. General Implementation Conventions

### PHP Rules
- **Explicit Types**: Use explicit return type declarations and parameter hints for all methods: `function isFeatured(Model $record): bool`.
- **Property Promotion**: Use PHP 8 constructor property promotion for dependency injection.
- **TitleCase Enum Keys**: Always write Enum keys in TitleCase.
- **Serving a binary through an authenticated route: set the cache policy EXPLICITLY (REQUIRED)**: an authenticated response inherits the session's `no-cache, private`, and `response()->file()` answers `public` — so two paths serving the same asset disagree, one re-streaming the bytes on every view and the other inviting a shared proxy to hold authenticated content. Always `setPrivate()` + `setMaxAge()` + `setEtag()`/`setLastModified()` + `isNotModified($request)` (a 304 instead of the bytes), with a config TTL and `0` to opt out. `HelpController::cacheable()` is the reference. Rewritten `<img>` embeds also get `loading="lazy" decoding="async"` — each one is a round trip through PHP.
- **A directory the package creates under `storage/` ignores itself (REQUIRED)**: write `*\n!.gitignore\n` into it (never overwriting a host's existing file), exactly like Laravel's own `storage/framework/{cache,sessions,views,testing}`. Otherwise generated binaries are kept out of git only by whatever the host's root `.gitignore` happens to say. `HelpScreenshotsCommand::protectCaptureDirectory()` is the reference.
- **Generators write through `WritesGeneratedFiles` (REQUIRED)**: every `kinetix:make-*` command routes its writes through `putGenerated()` (`src/Commands/Concerns/WritesGeneratedFiles.php`), never a bare `File::put()`. A heredoc stub ends at its closing marker with NO trailing newline, so scaffolded files used to fail the HOST's first `pint` run on `single_blank_line_at_eof` — generated code arriving already broken by the host's own standards. The trait normalizes the tail so a stub author cannot forget. **A stub must also be Pint-clean in its own right**: imports in alpha order, no inline FQCN where an import exists (`use App\Models\Model;` + `Model::class`, not `\App\Models\Model::class`), no stray indentation on interpolated lines (a heredoc dedents its OWN lines only — interpolated content is inserted verbatim, so a multi-line `{$var}` needs the final indentation literally). `GeneratedScaffoldStyleTest` runs the real Pint over every generator's real output, which is the guard that catches the whole class instead of one rule at a time. `InstallCommand`'s append/edit paths are NOT generators — they manage their own newlines against the host's existing files; leave them alone.
- **Pint Formatter (REQUIRED — run the FULL repo, every time)**: Before finishing any change, run `vendor/bin/pint --format agent` over the **whole repo** (not `--dirty`) and confirm `vendor/bin/pint --test` is clean. `--dirty` only touches files changed since the last commit, so it **misses files made non-compliant by an earlier edit** — most commonly the `binary_operator_spaces` `=>` re-alignment in `resources/lang/*/kinetix.php` when a translation key of a different length is added. CI runs `pint --test`; a stale alignment there fails the build even when your diff looks fine.
- **Spatie Data DTOs**: Use classes extending `Spatie\LaravelData\Data` to represent any structured data sent to Inertia/frontend. Annotate these classes with `#[TypeScript]` to enable automatic TypeScript type generation.

### Vue & TypeScript Rules
- **TypeScript First**: Always develop Vue components with `<script setup lang="ts">`.
- **No Inline Types**: Place all TypeScript interfaces and types in `resources/js/types/index.ts`.
- **Flat Logic**: Avoid `else` or `else if` statements in script setups. Use early returns (`if (condition) { return; }`) to keep logic clean and readable.
- **Relative Sibling Imports**: Import sibling Vue components relatively (`./Sibling.vue`) to ensure paths do not break when published.
- **Reka / shadcn only — NEVER native, NEVER invented styles (REQUIRED, no exceptions)**: Every control and every style traces back to Reka UI + shadcn-vue **new-york-v4** (reference: https://github.com/unovue/shadcn-vue/tree/dev/apps/v4/registry/new-york-v4/ui). Do not hand-roll widgets or class strings, and do not invent spacing/colors/shadows/variants — port shadcn's exactly.
  - **Interactive widgets → the Kinetix Reka primitive, never a native element**: `<select>` → `<KinetixSelect>` (Reka `SelectRoot`); `<input type="checkbox">` → `<KinetixCheckbox>`; radios → `<KinetixRadioGroup>`; switch/toggle → Reka `SwitchRoot`; date/time → `KinetixDatePicker`/`KinetixDateTimePicker`/`KinetixRangeCalendar`; **form field labels → `<KinetixLabel>`** (Reka `Label`, shadcn new-york-v4) — not a raw `<label>` with hand-written classes (a `<label>` that *wraps* a control as a clickable option row may stay native). NEVER a raw `<select>`, `<input type="checkbox|radio">`, or a hand-built dropdown/menu/dialog — build accessible widgets on Reka, never on the consumer's copied `@/components/ui/*`.
  - **Align by matching control heights**: every shadcn new-york-v4 control is `h-9` (`inputClass`, `KinetixSelect` trigger, `buttonVariants()` default) — `size: 'sm'` buttons are `h-8`. In a label+field+button row, use the default (`h-9`) button and `items-end` so a label-less button bottom- *and* top-aligns with the inputs; don't mix `h-8` next to `h-9` and don't nudge with margins.
  - **Text input / textarea / badge → native element + the canonical helper, never bespoke classes**: `inputClass` / `textareaClass` / `badgeVariants()` from `@/composables/useKinetixShadcnVariants`. Status badges/text/buttons → `useStatusColor` helpers (`statusBadgeClass`, …). There is NO `KinetixInput` (settled decision) — fields and badges are the token class strings above. Do not write `class="rounded-md border px-3 py-2 …"` by hand for a field, button, badge, or card; reuse the helper / `components/primitives/*` (Card, ScrollArea).
  - **Buttons → `KinetixButton` (REQUIRED for anything that fires a request)**: `components/KinetixButton.vue` is the shared base — `buttonVariants()` styling plus a built-in pending state: `loading` disables the button, swaps the `icon` slot for a spinner and sets `aria-busy`. Props `variant` / `size` / `type` (default `button`) / `loading` / `disabled`; slots `icon` + default label. Every action surface in the package routes through it (table toolbar, page header, confirm + upgrade modals, the record-modal and relation-manager footers, member provisioning, plan-lock CTA) and so do the `kinetix:make-resource` create/edit scaffolds, so double-click protection and pending feedback can't diverge per call site — per-button spinners come from `processingAction` (the in-flight action's name). `buttonVariants()` stays for elements that are NOT a `<button>` (`<a>`, Inertia `<Link>`, a reka trigger with `as-child`) and for controls that never enter a pending state (a picker's day cell). Contract documented in docs/actions.md §6.
  - **Tokens only**: style with shadcn semantic tokens (`bg-background`/`text-foreground`, `bg-card`, `bg-primary`, `border-input`, `ring-ring`, `bg-destructive`, …); never raw palette classes (`neutral-*`/`emerald-*`/…) and never literal hex/rgb (except the intentional chart categorical palette). The v4 focus/shape token set is mandatory on every interactive control (`focus-visible:ring-ring/50 focus-visible:ring-[3px]`, `shadow-xs`, etc. — `ring-[3px]`, never `ring-3`).
  - **If a primitive is missing, add it under `components/` (Reka) or `components/primitives/` (parity), mirroring new-york-v4 — do not fall back to a native control or ad-hoc styles.** (See the `KinetixMember*` provisioning components for the canonical pattern: `KinetixSelect` + `inputClass` + `buttonVariants` + `statusBadgeClass`, zero hand-rolled markup.)
- **Pure-CSS Grid Variables**: To prevent Tailwind class purging, map responsive grid spans to inline CSS variables (e.g. `--col-span-md`) and resolve them inside `<style scoped>` media queries.
- **Shadcn Checkboxes**: Always use the custom `<KinetixCheckbox>` component instead of raw HTML `<input type="checkbox">` to maintain the Shadcn design aesthetic across filters, column toggles, and editable table columns.
- **shadcn design tokens (REQUIRED)**: Style with shadcn's semantic token classes — `bg-background`/`text-foreground`, `bg-card`, `bg-popover`/`text-popover-foreground`, `bg-primary`/`text-primary-foreground`, `bg-muted`/`text-muted-foreground`, `bg-accent`, `border-border`/`border-input`, `ring-ring`, `bg-destructive`, `rounded-md` (→`--radius`). Do NOT hardcode `neutral-*`/`emerald-*`/`rose-*`/`amber-*`/`sky-*` raw palette classes — they ignore the host app's theme/dark mode. (All components are token-based; a fallback token CSS ships under `--tag=kinetix-styles`.)
- **Status colors → tokens (REQUIRED)**: Map `success`/`danger`/`warning`/`info`/`primary` via the shared `@/composables/useStatusColor` helpers — `statusBadgeClass` (tinted badge), `statusTextClass` (text/icon), `statusInteractiveTextClass` (text + `focus:` variant), `statusSoftClass` (text on tinted bg), `statusButtonClass` (solid filled button). `danger`→`destructive`; `success`/`warning`/`info` are Kinetix tokens shipped in `kinetix.css` (light+dark, overridable). NEVER interpolate class names (`focus:${x}`) — Tailwind JIT only sees static literals, so keep all class strings literal inside the util. Chart series use an intentional categorical hex palette (not status), leave it.
- **Interactive primitives via Reka UI**: Build accessible widgets on Reka UI (the headless lib shadcn-vue wraps), never by importing the consumer's copied `@/components/ui/*` files (per-app, unguaranteed, break builds). In use: `KinetixCheckbox` (CheckboxRoot), Forms toggle + the table `toggle-input` cell (SwitchRoot / manual button), `KinetixSelect` (SelectRoot), `KinetixRadioGroup` (RadioGroupRoot), `KinetixRangeCalendar` (RangeCalendarRoot), `KinetixLabel` (Label), `KinetixCombobox` (Combobox, searchable select), `KinetixSpotlight` (Dialog+Combobox). `reka-ui` + `@internationalized/date` are optional peer deps.
- **new-york-v4 focus/shape tokens (REQUIRED on every interactive control)**: shadcn-vue new-york-v4 dropped the v3 focus ring (`focus-visible:ring-2 ring-ring ring-offset-2` / `focus:ring-1`) — use the v4 set: `outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px]` + `aria-invalid:border-destructive aria-invalid:ring-destructive/20 dark:aria-invalid:ring-destructive/40`, `shadow-xs` (not `shadow-sm`), `transition-[color,box-shadow]`/`transition-shadow`, and `dark:bg-input/30` on bordered inputs. **The token is `ring-[3px]`, NOT `ring-3`** (`ring-3` is not on Tailwind v4's ring scale → emits no ring). Switch v4: `h-[1.15rem] w-8` track + `size-4` thumb + `data-[state=checked]:translate-x-[calc(100%-2px)]` + `dark:data-[state=unchecked]:bg-input/80` / `dark:data-[state=*]:bg-foreground|primary-foreground` thumb. Checkbox `rounded-[4px] size-4` + icon `size-3.5`. Select item: check indicator on the RIGHT (`pr-8 pl-2`, `right-2`). Don't hardcode thumb colors (`bg-white`) — use `bg-background`/token.
- **Non-Reka elements via parity primitives (REQUIRED)**: For Card/Button/Badge/Input/ScrollArea (built "from scratch", not Reka), use Kinetix's own primitives that mirror shadcn-vue **new-york-v4** EXACTLY — Card family + `ScrollArea`/`ScrollBar` (Reka ScrollArea*) in `components/primitives/*` (Card v4 structure: `flex flex-col gap-6 py-6` card + `px-6` sections + `data-slot`; use `cn` from `./primitives/cn`), and `composables/useKinetixShadcnVariants` (`buttonVariants`/`badgeVariants`/`inputClass`/`textareaClass`). The DateTimePicker time columns use `ScrollArea`. Import these via RELATIVE paths (`./primitives/Card.vue`) — `@/components/ui/*` would resolve to the CONSUMER's files post-publish. Do NOT re-hand-roll `rounded-xl border ... p-6` card markup; reuse the primitives. shadcn Badge is a `rounded-full` pill; Kinetix soft status badges (`useStatusColor`) are a separate Filament-style element. No new deps (`cn` is a local 4-line join, not clsx/tailwind-merge). **Settled decision (do not revisit): Kinetix is self-contained — it does NOT import or re-publish the host's `@/components/ui` shadcn-vue files, and it does NOT ship a parallel public UI kit for fields, badges or cards (there is no `KinetixInput`; those are token class strings and `primitives/*`). The one shared element component is `KinetixButton` (the pending-state base above) — it WRAPS `buttonVariants()`, it does not fork the design line.** shadcn-vue is copy-paste (not an npm pkg): the starter kit ships only a SUBSET, with variant/version drift, so importing host ui = hard build failures for the consumer. We reuse shadcn's *foundation* — the same tokens (→ pixel-identical look + dark mode) and the same headless lib (Reka UI, a real declared peer dep) — not its copied files. The `primitives/` are an internal implementation detail, not "the UI".
- **Icons: guard on the RESOLVED component, never on the name (REQUIRED)**: `resolveIcon(name)` returns `null` for an unknown name, so `<component :is="resolveIcon(x)" v-if="x" />` renders an EMPTY element — and on an `->iconButton()` action that painted a button with no icon and no label (an icon button hides it): present, focusable, invisible. Always `v-if="resolveIcon(x)"`, and for an action button use **`isIconOnlyAction(action)`** (`composables/useKinetixIcons`) — not `action.isIconButton` — in all three places that must agree: the `buttonVariants` size, the `title`/`aria-label`, and whether the label renders. It is false when the icon does not resolve, so the button degrades to a normal labelled one. `KinetixPageHeader`/`KinetixActionDropdown`/`KinetixInfolistEntries` degrade differently, by design: a local wrapper falls back to `Circle`. `resolveIcon` warns once per unknown name in dev builds. **Host icons: `registerIcons({ 'my-name': MyIcon })`** from the host's `app.ts` (never published, so `kinetix:upgrade --force` can't drop it) — registrations WIN over the shipped map, which makes it the supported way to swap an icon too. There is deliberately no `kinetix.icons` config block: a name→string map resolved at runtime would pull all of Lucide into the bundle. New generic vocabulary goes INTO `ICONS`; app-specific names are the host's to register. Docs: docs/icons.md.
- **Disclosures → `KinetixCollapsible` (REQUIRED, never a hand-rolled `v-show`)**: `components/KinetixCollapsible.vue` is the shadcn-vue new-york-v4 Collapsible on Reka's `Collapsible*` — a real `<button>` with `aria-expanded`, and a HEIGHT animation (`height: auto` is not animatable, so the keyframes interpolate to `--reka-collapsible-content-height`, which Reka measures and publishes; the keyframes live in the component's own scoped style so the animation never depends on the host having declared shadcn's). Props `open`/`defaultOpen`/`title`/`summary`/`disabled`/`bare`, slots `default`/`trigger`. A collapsed section MUST keep a `summary` line: folded is not the same as unknown. Do NOT add per-component reduced-motion CSS — the `kinetixAccessibility` plugin already collapses every animation's duration with `!important` under BOTH `prefers-reduced-motion` and `kx-reduce-motion`. Reka suppresses `data-state` on the FIRST render (so content that starts open doesn't animate in) and its `aria-controls` lands from the first toggle onward (`contentId` is a non-reactive context value) — assert both accordingly. Verify with `npm run test:e2e:collapsible`; the DOM contract is pinned by `KinetixCollapsible.spec.ts`.
- **Grids inside a dialog use CONTAINER queries, not viewport breakpoints (REQUIRED)**: `sm:`/`lg:` measure the SCREEN, so a form in a fixed-width dialog gets a four-column layout on any wide monitor and wraps its labels. Give the wrapper `container-type: inline-size` in a scoped style and drive `grid-template-columns` from `@container` — the same mechanism as `kinetix-grid.css`/`useKinetixResponsiveGrid`. And never mix a bare checkbox into a label-over-field grid row: it has no label stack, so it never shares the row's baseline — give it its own row.
- **Phone widths: nothing sets the page's width but the page (REQUIRED)**: a component a few pixels too wide pushes the WHOLE page sideways on a phone. Every responsive grid declares its base column (`grid grid-cols-1 md:grid-cols-2`, or `grid-cols-[minmax(0,1fr)]`) — a bare `grid md:grid-cols-2` leaves phones an implicit `auto` column that grows to its content's min-content width. A flex row of buttons or chips wraps (`flex-wrap`); a header row gives its title a basis (`min-w-0 flex-1 basis-48`) so the actions wrap under it instead of out of the card. Content that must not wrap scrolls inside its own `overflow-x-auto` box that is also `relative`, or an absolutely positioned descendant (sr-only text!) escapes the clip. Tab strips use `tabsListClass` (scrolls sideways, starts at the start), a tag chip's ✕ uses `tagRemoveButtonClass` (24px target), and a counter replaces one-dot-per-item indicators below the room they need (`KinetixAnnouncementBanner` `indicators`). Fixed widths on mobile are `w-[min(18rem,85vw)]`-style clamps. `tests/js/mobileLayout.spec.ts` scans the grid and tab-strip rules; `npm run audit:mobile` renders every gallery specimen at 320/375/430/1280px and fails on anything that spills past the screen — run it after layout changes.
- **Drag-and-drop shared vocabulary (REQUIRED on every drag surface)**: never hand-roll drag feedback. Touch fallback = `useKinetixTouchDrag` (long-press floating clone). Drag visuals = `composables/kinetixDragStyles.ts` (`KINETIX_DRAG_SOURCE_CLASS` dims the origin item, `KINETIX_DROP_PREVIEW_CLASS` styles the in-flight item in a live-preview reorder). Drop placeholder = `KinetixDropGhost.vue` (dashed ghost labelled with the dragged item's title — kanban columns, calendar cells/slots; `compact` for chip-sized). List reorder = `useKinetixListReorder` (generic live-preview + commit-on-drop + revert-on-cancel; `useKinetixTableReorder` wraps it for tables, `KinetixMediaLibrary` uses it directly). New drag surfaces compose these; new feedback styles go INTO `kinetixDragStyles`, not inline.
- **Alerts + motion (REQUIRED)**: every in-page notice/callout/warning box is `<KinetixAlert>` (or, when the layout can't take it, `primitives/Alert*` + `statusAlertClass(color, variant)` from `useKinetixStatusColor`) — never a hand-rolled `rounded-lg border bg-…/10` box with raw palette colors (`text-blue-500` & co.). Status color lives on the surface + icon only (text stays on foreground tokens), except the `solid` variant, whose content inherits the fill's `-foreground` (`text-current`, button variant `ghost-current`). White on a red fill is ALWAYS the shadcn recipe `bg-destructive text-white dark:bg-destructive/60` — never `text-destructive-foreground` or bare `text-white` on `bg-destructive` (in dark mode the shipped red is bright and takes dark text). `tests/js/statusTokenContrast.spec.ts` checks every status-token pairing at 4.5:1 in both themes. Closable surfaces persist through `useKinetixDismissal` / `useKinetixDismissalStore` (`hide` · `session` · `device` · `permanent`), never ad-hoc `localStorage` keys. Anything that appears/disappears uses `useKinetixTransition(preset)` (`fade` · `slide-down` · `slide-up` · `scale` · `collapse` · `none`), never re-typed enter/leave class strings; JS-driven motion (timers, autoplay) checks `useKinetixReducedMotion()` (OS + `kx-reduce-motion` + `kinetix.motion`), never a one-off `matchMedia` read. A focused element that removes itself hands focus to `focusableNear()` and announces through `useKinetixAnnounce`. Module-level state in an SFC needs a plain `<script>` block — `<script setup>` top-level code runs per instance.
- **Dialog shells + scrolling (REQUIRED on every modal/sheet surface)**: never hand-roll a dialog panel and never bound one with a raw `overflow-y-auto`. Shells are `components/primitives/KinetixModal.vue` (centered dialog) and `components/KinetixSheet.vue` (edge panel) — they own the focus trap, Escape, `aria-labelledby` and the bounded panel. The modal shell scrolls ITSELF (the fixed wrapper is the scroll container, the centering row carries `min-h-full`), so a form taller than the viewport can never strand its title or its actions off screen; `scroll-body` is the opt-in for the PINNED header/footer layout (max-h panel + scrolling body), never what keeps content reachable. Every scroller Kinetix owns inside a dialog goes through the `ScrollArea` primitive with `type="auto"` and a `-mr-3 pr-3` gutter (the reka viewport hides the native bar, so nothing else reserves that space) — raw `overflow-y-auto` stays only where ScrollArea genuinely can't serve: two-axis + `sticky` scrollers (role matrix, log payload blocks) and virtualizer-owned scroll elements (media grid). Actions belong in the shell's `#footer`; when the submit button sits outside the `<form>`, wire it with the native `form` attribute (`recordFormId` in `KinetixTable`, `attachFormId` in `KinetixRelationManager`). **Placement (REQUIRED for form dialogs):** `KinetixModal` takes `placement: 'center' | 'top'` (default `center` = the shadcn dialog). Every dialog the user WORKS in — a create/edit/view record modal, the relation-manager attach picker, the role editor, the announcement form, any `KinetixForm` in a modal — passes `placement="top"` (row gets `sm:items-start sm:pt-[10vh]`, mobile stays centered), because a centered panel re-centers on every height change (skeleton → form, validation errors, conditional fields) and moves the title under the user's eyes; anchored it only grows downward. With `scroll-body` the shell also caps the panel at `sm:max-h-[calc(90dvh-1rem)]` so the pinned footer can't fall below the fold — keep those two numbers in step if the offset ever changes. Confirmations, deletes and the upgrade modal stay `center`. `fullscreen` ignores placement. Verify geometry with `npm run test:e2e:modals` (Playwright, gallery `modal-scroll` specimen); the DOM contract is pinned by `KinetixModalShell.spec.ts` + `KinetixTableRecordModal.spec.ts`.

### Accessibility Rules (REQUIRED — every component, no exceptions)

Kinetix components must be fully operable by keyboard, screen reader and
colorblind users out of the box. Reka UI supplies the base semantics for its
primitives; everything Kinetix builds ON TOP must uphold these ten rules.
WCAG 2.2 AA is the bar. A component PR that violates one of these is not done.

1. **Every control has an accessible name.** Icon-only buttons/links get a
   translated `aria-label` (`:aria-label="t('kinetix.…')"`) or an `sr-only`
   text span; purely decorative icons/SVGs (including sparklines and status
   dots) get `aria-hidden="true"`. Never ship a bare `<button><Icon /></button>`.
2. **Color is never the only channel (colorblind-safe).** A status must always
   pair its token color with an icon or text (`statusBadgeClass` chips carry
   text; trend colors carry a trend icon). Categorical chart palettes MUST pass
   the CVD validation used for `--chart-1..8` (adjacent-pair colorblind
   separation, ≥3:1 contrast vs surface, light AND dark validated separately)
   — and charts keep legend + tooltip + axis labels as secondary encoding.
3. **Contrast is checked in BOTH themes.** Text ≥4.5:1 (large text ≥3:1),
   interactive/graphical elements ≥3:1 — against the light surface AND the dark
   surface independently; tokens shift between modes, so one passing mode
   proves nothing about the other.
4. **Keyboard-complete.** Every interaction reachable and operable by keyboard,
   focus order matching visual order, the v4 `focus-visible` token set on every
   control (already mandated above). Drag-and-drop (kanban, reorderable rows,
   repeater) MUST offer a keyboard alternative (move up/down actions or menu) —
   pointer-only interactions are a defect.
5. **Modals/popovers manage focus.** Focus is trapped while open (Reka
   Dialog/Popover or `useKinetixFocusTrap`), `Escape` closes, and focus returns
   to the trigger on close. The scrim blocks interaction with the page behind.
6. **Form errors are linked, not just painted.** An errored field gets
   `aria-invalid="true"` AND `aria-describedby` pointing at the id of its error
   text; helper text is referenced the same way. Errors are announced
   (`role="alert"` or polite live region). Every field has a visible
   `<KinetixLabel>` — placeholder-only labeling is forbidden.
7. **Async outcomes are announced.** Table refreshes/filter results, action
   completions, imports/exports and background failures announce through
   `useKinetixAnnounce` (polite live region). Toasts never steal focus.
8. **Tables expose their semantics.** Sortable headers are buttons with
   `aria-sort` (`ascending`/`descending`/`none`) on the `<th>`; row-selection
   checkboxes have per-row labels; pagination is a labeled `<nav>`.
9. **Motion is always escapable.** Every animation/transition respects BOTH the
   OS `prefers-reduced-motion` media query and the user's `kx-reduce-motion`
   preference class (`motion-reduce:` utilities cover only the former — pair
   them). Micro-interactions 150–300ms, animate `transform`/`opacity` only.
10. **Layouts survive text scaling.** Components must not clip or overlap under
    `kx-text-large`/`kx-text-x-large` and 200% browser zoom — no fixed heights
    on text containers, truncation only with the full value available (tooltip
    or wrap). Interactive targets meet WCAG 2.2's 24×24px minimum with spacing.

When a new component's spec suite is written, assert the critical wiring from
these rules (e.g. `aria-sort` flips with the sort state, the error id matches
`aria-describedby`, the icon-only button has a name) — cheap tests that keep
the manifest enforced instead of aspirational.

### Bundle & Loading Rules (REQUIRED — v0.276.0)

A host mounts many Kinetix hosts and uses a few modules; the browser must only
pay for what a page shows. Docs: `docs/performance.md`.

1. **Heavy optional bodies go through `defineKinetixLazy` (`@/composables/kinetixLazy`),
   defined at module scope in a loader `.ts` that has no static `.vue` imports.**
   Loader files: form fields + wizard →
   `components/Form/kinetixFormFieldLoaders.ts`; filters (ALL filter inputs,
   preloaded on Filters-button intent) →
   `components/Table/kinetixTableFilterLoaders.ts`; editable input cells
   (select / toggle / text / number / checkbox, preloaded at table setup for the
   column types present, `KinetixDataTable` too) →
   `components/Table/kinetixTableCellLoaders.ts`; modal bodies (Form/Infolist
   in tables and relation managers) → `components/kinetixModalBodyLoaders.ts`;
   layout bodies → `components/kinetixLayoutBodyLoaders.ts`. Read `.component`
   once per instance (a setup constant, or a computed over a stable key such as
   the field type), never per render: swapping the wrapper for the real
   component remounts it and loses what the user typed. The wrapper retries
   failed downloads itself and recovers once a later download succeeds, so
   don't add your own retry around it (stale chunks after a deploy are the
   host's `vite:preloadError` handler's job). A template `ref` on a lazy
   component reaches what the real component exposes once it has loaded;
   before that, its members are `undefined`.
   - Layout hosts are shells built on `useKinetixLazyOnDemand` (trigger-loaded)
     / `useKinetixLazyWhenEnabled` (visible-now) from
     `composables/useKinetixLazyHost.ts`: the public filename stays the shell,
     the body lives in `components/<Domain>/<Name>Body.vue`, props live in a
     co-located `.ts` shared by both, the shell declares no emits and forwards
     `{ ...$props, ...$attrs }` and every slot. Trigger-loaded hosts handle the
     trigger synchronously in the shell (preventDefault, record the intent),
     `await preload()`, then mount the body.
   - Field, filter and cell maps hold `KinetixLazyComponent` entries rendered
     through `kinetixComponentOf()`, with `KinetixLazyFieldSkeleton` /
     `KinetixLazyBlockSkeleton` (aria-hidden / `aria-busy`) as loading states.
     Only the six core field types (`text-input`, `select`, `checkbox`,
     `toggle`, `textarea`, `hidden`) stay static; no filter input or editable
     cell is static. A modal's submit stays busy until its lazy form mounts; an
     `autofocus` field takes focus on arrival unless the user moved focus.
   - Specs `await` a preload in `beforeAll` (`preloadAllKinetixLazy()` from
     `tests/js/support/lazyComponents.ts`), then mount synchronously.
2. **Every poll goes through `useKinetixPolling()`** (`composables/useKinetixPolling.ts`):
   chained `setTimeout` from the end of one run, never overlapping, paused
   while `document.hidden`, refreshed on return, one `visibilitychange`
   listener removed on stop/scope dispose, errors never stop the schedule,
   `interval <= 0` never schedules. `immediate` (default true) runs once on
   `start()`; pass `false` when the page props already carry the data (the
   bell). `timeout` (ms, default `0` = wait) counts a run that hasn't settled
   by then as finished, so a hung request can't stall the schedule. Never a bare `setInterval` or Inertia `usePoll` for a refresh loop.
3. **No static value import of `@laravel/echo-vue` or `@tanstack/vue-virtual`**
   from any file reachable from a layout host, `KinetixTable` or `KinetixForm`.
   The icon registry (`useKinetixIcons`) is deliberately loaded in the entry;
   don't make individual callers lazy — splitting it costs every page more.
   Echo goes through `composables/kinetixEcho.ts` (`loadKinetixEcho`,
   `listenForKinetixNotifications` — releases with
   `stopListeningForNotification` only, never `leave()` —, `joinKinetixPresence`
   with a refcount); the virtualizer through `useKinetixVirtualRows` (dynamic
   import once over the threshold, `scope.run()` after the await; every row
   renders until it loads). `import type` is fine. Known exception: the
   Inbox/Channels composables still import echo-vue statically (module pages
   only, never reached from a layout host).
4. **Keep the bundle guards green**: `tests/js/bundleGuard.forms.spec.ts` and
   `tests/js/bundleGuard.layout.spec.ts` walk the static import graph
   (`tests/js/support/staticImportGraph.ts`). When you add a heavy body,
   dependency or host, add it to the forbidden list instead of loosening one.
5. **Server flags gate client downloads**: when a body only renders under a
   server condition, share that condition (e.g. `kinetix_config.spotlight.enabled`,
   `kinetix_config.realtime`) so the shell can skip the download, and add it to
   `KinetixConfig` in `types/kinetix.ts`.

### Server Performance Rules (REQUIRED — v0.277.0)

A host enables a few modules; a request must not pay for the others, and the
common path must stay lean. `tests/Feature/SharedPropsQueryCountTest.php` pins
the queries of a full Inertia visit (default 0, teams + database notifications
2, every module on 15, and 14 on a repeat visit) — a new query on that path is a decision you make in
that test, never an accident.

1. **Resolve the team with `KinetixTeams::keyFor($module)` /
   `KinetixTeams::currentTeam()`, never by hand.** Both share one per-request
   memo (keyed by the Request object, the user's identity, the segment and the
   teams relation), so every scoped query, settings read and shared prop of a
   request costs one membership lookup. `$user->currentTeam` ignores the URL's
   team; a hand-written teams JOIN repeats the query and skips the 404. Code
   that changes membership and re-checks in the same request calls
   `KinetixTeams::forgetCurrentTeam()` (the membership `attach_member` /
   `detach_member` paths already do). A `Gate::before` path reuses an answer
   with `KinetixTeams::resolvedCurrentTeam()` (no query, never a 404), and only
   for the request's own user.
2. **A new `kinetix_*` shared prop decides whether it can be kept between
   visits.** If its value only depends on the user, the team route key, the
   locale and its config section, wrap the body:
   `Inertia::share('kinetix_x', fn () => KinetixSharedProps::once('kinetix_x', ['x'], function () { … }))`
   and list it (opt-in, commented) in `kinetix.shared_props.once`. Per-user
   state that Kinetix writes adds its module to
   `KinetixSharedProps::SOURCE_MODULES`, so its successful writes bump the
   session version (`kinetix.shared-props` middleware, added by
   `moduleMiddleware()`). Props that change on their own, change outside the
   user's session (billing and entitlements: provider webhooks) or carry security state go into
   `KinetixSharedProps::NEVER_ONCE`. Shared-prop closures use
   `app()`, never `$this->app` (the base app under Octane).
3. **Route blocks in the provider go through `$this->routes(fn () => …)`.**
   With `route:cache` the guard skips them. Gates, `Gate::before`, permission
   features, `Event::listen`, `Broadcast::channel`, middleware aliases,
   validator extensions, publishes and commands stay OUTSIDE it — the route
   cache doesn't hold them. `RouteCacheBootTest` diffs a cached and an
   uncached boot.
4. **A request memo on a singleton (or a static) ships a reset.** Add a
   `flushMemo()` (memo only, never the persistent cache) and list the class in
   `Support\KinetixStateReset`, which runs at boot, on every `JobProcessing`
   and on Octane's `RequestReceived`. Spatie's team id is reset there too,
   except for a job on a `sync`-DRIVER connection (it runs inside the request;
   judged by `SyncJob` / the connection's driver, never its name). `scoped()` is not the
   answer for a manager injected into other singletons.
5. **A new listing query over an unbounded table ships its composite index.**
   A separate, idempotent migration (skip a missing table/column and any index
   that STARTS with the same columns in order; `down()` drops only its own
   name; name ≤ 64 chars), added to the module's existing publish tag (never a
   shared file across modules), plus an entry in `DoctorCommand::checkIndexes()`.
   `kinetix:upgrade` lists the new file for apps that adopted the tag.
6. **Nothing translates, scans or logs at boot on every request.** Validator
   messages translate at failure time (`Validator::replacer`, see
   `kinetix_weekly_schedule`); boot misconfiguration goes through
   `Support\BootWarnings::warn()` (console + local only) and gets a
   `kinetix:doctor` check; directory discovery goes through
   `DiscoversClasses::scanForSubclasses()` (served from the
   `kinetix:optimize` manifest) and the registry exposes `discoveryRoots()`.
7. **Generated controllers pass page props as closures** (`'table' => fn () => …`),
   so a partial reload builds only what it asks for. Authorization stays eager.

### Endpoint Security Rules (REQUIRED — v0.278.0)

1. **A throttle on an endpoint that confirms a password, queues work, sends
   mail or calls a provider goes through `Support\KinetixThrottle`.** Add a
   named limiter to `KinetixThrottle::LIMITERS` (config key, default,
   optional error field) and put `KinetixThrottle::middleware('kinetix-x')`
   on the route. Limiters are registered UNCONDITIONALLY in `boot()`,
   outside `$this->routes()`: a cached route that names a missing limiter
   answers every request 429. Config is read inside the limiter, so never
   build a `throttle:N,M` string from config at registration. Every password
   confirmation shares `kinetix-password`. `RouteCacheBootTest` checks every
   limiter on a cached boot. There are no inline `throttle:N,M` routes left
   (since 0.278.1): every Kinetix limit is a named limiter with the
   localized `{message, code: 'throttled', retry_after}` 429.
2. **An endpoint that does not carry the team segment but acts for a team
   binds the request to the token's team claim** (the export pattern in
   `ExportController::start`): set the route's `current_team` parameter to
   the claim, resolve with `KinetixTeams::currentTeam()` (membership check,
   404 → 403), and run authorization inside `PermissionTeam::run()`. Never
   fall back to the user's stored `currentTeam` when the token names a team.
3. **Secrets at rest use `Support\Casts\EncryptedWithPlaintextFallback`**
   (legacy plaintext still reads; encrypts only when the column fits a
   ciphertext) or an `encrypted*` cast on a TEXT column, plus `$hidden`.
4. **New descriptor rejections carry `code`** (`DescriptorRejection::code()`:
   `descriptor_expired` / `descriptor_forbidden`), statuses and messages
   unchanged, so the client can offer a reload.
5. **Attribute redaction goes through `Activity\ActivityRedactor` (model
   attributes) and `Support\SensitiveKeys` (arbitrary payload keys).** Never
   a local list of key names.

### Design Principles: DRY, SOLID, KISS (REQUIRED — 2026-12-11)

Kinetix is code other people extend, debug and upgrade without reading it.
These rules decide where code goes and when to refactor; they apply to PHP and
to the published Vue/TS alike. The 2026-12-11 audit of the timezone arc
(v0.307–v0.312) is the worked example behind each rule.

**DRY — one source of truth per concept.**

1. **Before writing a helper, find the existing one** (`trail grep`,
   `trail ask --source`). The shared homes, per concept:
   - App/storage timezone and zone validation: `Support\KinetixTimezone`
     (public), `Support\DisplayTimezone::valid()`, and `Support\WallTime`
     (`@internal`, conversions).
   - Config callbacks: `Support\ConfigCallback::resolve()`.
   - Per-request memo: `Support\Memo`. Team resolution: `KinetixTeams`.
   - JS wall times, zones and instants: `composables/kinetixZonedTime.ts`.
     Instant display in the reader's zone and locale: `useKinetixZonedTime()`.
   - Status colors, shadcn variants and dialog shells: see the Vue rules
     above.
2. **Duplicated knowledge, not duplicated text.** Two code paths that must
   change together are one concept and get one helper. Similar-looking code
   with different reasons to change stays separate. Copying is not the
   remedy.
3. **A bug fixed in one copy is fixed in every copy, in the same release.**
   Before closing a bug, grep for the sibling pattern (the same markup, regex
   or loop). v0.312.0 fixed the stat sparkline that cut its label in
   `KinetixStatsOverviewWidget` while `KinetixTableStats` kept the identical
   layout and the identical bug.
4. **Rule of three.** A second copy is a warning, written down in the review.
   A third copy is a refactor, done before adding it. Two components that
   render the same structure (a stat card, a date cell) share a component.
5. **One formatter per kind of value.** Instants shown to a person go through
   `useKinetixZonedTime()` (reader's zone, Kinetix locale), never
   `new Date(x).toLocaleString()`. Numbers and any other `Intl` call go
   through `useKinetixRegion()` (`kinetix.locale.regions`), never the bare
   vue-i18n locale nor the browser's (`useKinetixRegion.spec.ts` scans). Cookies go through one cookie helper,
   never a hand-built `document.cookie` string per component.

**SOLID, for a Laravel package.**

- **S — one reason to change per class or component.** `KinetixServiceProvider`
  registers bindings, routes, publishes and shares; it does not build them.
  A new shared prop or resolver goes into its own class under `Support\` (or
  its module), and the provider calls it. No new private helpers in the
  provider. A Vue component past ~400 lines splits into composables and
  subcomponents (KinetixTable is the reference).
- **O — extend through documented seams, not by editing switches.** Use:
  - config callbacks as callable arrays;
  - protected methods with specific names;
  - traits per capability;
  - `registerIcons()` and Data fields.

  When a third type joins an `instanceof` chain, move the behaviour onto the
  types (a method they implement) instead of a fourth branch.
- **L — an override keeps the parent's contract.** It takes the same types,
  adds no stricter preconditions and calls `parent::` when the base does real
  work (`Repeater::hydrate()`). A subclass hook never removes a guarantee the
  docs state for the base class.
- **I — small capabilities, not fat bases.** A behaviour several classes share
  is a trait in a `Concerns` namespace (`CanBeTyped`, `InterpretsInTimezone`),
  not a method on the base class every subclass inherits. Data payloads carry
  only the fields their component reads.
- **D — depend on what a host may swap through the container.** Storage,
  cache, HTTP clients, mailers, queues and the clock use Laravel contracts and
  facades. Static helpers are only for pure functions and request-memoized
  lookups (`Memo` keys by request, so Octane stays safe). Never hold
  per-request state in a static property.

**KISS — the simplest code that meets the contract.**

- No speculative options: a new option, mode or parameter needs a consumer
  who asked for it and a test that uses it. A multi-state setting (`bool |
  string | Closure | null`) documents and tests every state, or it is too
  many states.
- Flat methods: early returns, one level of branching per method, around 40
  lines at most. A pure conversion (`WallTime`, `kinetixZonedTime.ts`) stays
  pure, and the reactive or Eloquent wrapper around it stays thin.
- Laravel, Carbon, Intl, Vue and Reka already solve most problems: use them
  before writing your own.
- Readable beats clever. A regex, a bit trick or a one-liner that needs a
  comment to decode becomes a named function.

**When to refactor (the decision rule).** Refactor when:

- a fix had to be repeated, or was missed, in a copy;
- the same concept exists three or more times;
- a class or component you are touching anyway has two unrelated reasons to
  change;
- hosts patch around a missing extension point.

Do not refactor for taste. Do not break public API to refactor: a rename keeps
the old name as a deprecated alias for one minor release. A refactor ships as
its own release, with tests that pin the current behaviour written first, and
with its own review pass.

**Safety at every boundary (with the Endpoint Security Rules below).**

- Validate every value that crosses a boundary before it is used: request
  input, signed descriptors, config and env values, and props the browser
  receives.
- Never build SQL, a regex, HTML, a header or a cookie string from an
  unvalidated value. Allow-list column names and escape regex input.
  Normalize cookie attributes (a domain is hostname characters only).
- Fail closed: an unknown zone, a missing team or an expired token yields
  nothing, never everything, and never a 500.

**Package hygiene.**

- **Versions:** SemVer, with an upgrade note for every behaviour change and
  every method added to an extendable class. Every API used exists at the
  floors (PHP 8.3, Laravel 12.0, inertia-laravel 2.0).
- **Boot:** no work at boot that a disabled module pays for.
- **Visibility:** internals are `@internal`, `final` or `private`.
- **Published files:** vendor-managed, never named like a host file.

### Localization & Documentation Rules

- **Shipped locales (v0.89.0)**: en, es, fr, pt, zh, ja, ru — EVERY new key must be added to all seven (`TranslationParityTest` enforces). Publishing is selective: `kinetix.translations.locales` (null = all; string 'en,ja' from env or array) drives `KinetixServiceProvider::translationPublishMap()` → per-locale dirs on the `kinetix-translations` tag (and therefore `kinetix:upgrade`). Tests `TranslationPublishTest`/`TranslationPublishAllTest` (reflection-clear `ServiceProvider::$publishes` statics before boot — they leak across tests).
- **Translations (i18n)**: Never hardcode user-facing text strings inside Vue components. Always load them using the Vue-i18n `t()` helper under the `kinetix` namespace (e.g. `t('kinetix.key_name')`).
- **Consumer-declared display strings MUST use `__()` (REQUIRED in examples/scaffold/docs/skills)**: any human-facing label a developer sets on a Kinetix builder in PHP is *their* copy, not a Kinetix key — so it must go through Laravel's `__()` translation helper, never a raw literal. This applies to **every** display-string setter across the API: `Table::heading()/description()`, `Column::label()`, `Action::label()/modalHeading()/modalDescription()`, form `->label()/->placeholder()/->helperText()`, `SelectFilter`/`Select` **option values**, `Section::make()`/`Tab::make()` headings, infolist `Entry::label()`, `Resource::$navigationLabel`, etc. Write `->label(__('posts.fields.title'))` and `->heading(__('posts.table.heading'))`, not `->label('Title')`. When you author or generate example code (docs, boost skills, the `make-resource` scaffold), model this pattern so AI-generated resources are localizable by default. (Attribute-derived labels — e.g. `TextColumn::make('title')` with no `->label()` — are auto-humanized and need no wrapping; only wrap strings the developer types.)
- **Language PHP Files**: Define matching translation key/value pairs in all language folders under `resources/lang/` (`en`, `es`, `fr`, `pt`).
- **Sync Documentation**: Whenever new options, components, or configurations are created, always update the relevant markdown files in `docs/` and workspace development skills.
- **Mandatory Translation & Documentation Checklist**: Whenever creating new components, modules, or features, you **MUST** ensure all corresponding documentation (in `docs/`) and translations (in `resources/lang/` for English, Spanish, French, and Portuguese) are fully written, synchronized, and completed. Do not leave placeholder text or skip translation file updates.
- **Tables at scale (v0.290.0)**: `Table::cachedTotal()` / `simplePaginatedWhileSearching()` / `queryTimeout()` live in `Table::paginateQuery()` (shared by `toData()` and the public `paginate()`), with the total cache in `Tables\TableTotalCache` (key = connection + database + team segment + user class/id + impersonator + count SQL + prepared bindings; teams on + `currentTeamKey()` null = never read/written; self-heals an empty page). Budgets run PER PHASE (`withinBudget` → count / rows / aggregates), never one run around all three: on PostgreSQL a cancelled statement aborts its transaction. Count timeout → simple paging; rows timeout → `TableData.timedOut`, no rows, `pagination: null`; aggregates timeout → empty + `timed_out`. `Tables\Events\TableQueryTimedOut` never carries the search term. `kinetix_toast`/`kinetix_flash` are `Inertia::always` so a partial reload (`<KinetixTable :reload-only>`) still delivers them; `kinetix_alerts` stays a plain share (its showings counter must not tick on a table refresh). Frontend contract: `TablePaginationData.totalIsApproximate`, `TableData.timedOut`, aggregates `timed_out`.
- **Search modes (v0.291.0)**: `Query\SearchMode` + `KinetixQuery::search(..., $columns, $default)` where `$columns` is a list or a `column => SearchMode|Closure` map. Exact's type guard skips columns the term cannot match (all skipped = `1 = 0`; an EMPTY column list still returns the query unchanged, callers rely on it); `using` closures run inside the grouped OR; pgsql casts non-text columns to text for LIKE (KinetixQuery::like). `Column::searchable(cond, mode, using)`, `Table::searchMode()`, `Select`/`SelectFilter::searchMode()` seal `mode` in the descriptor (absent/unknown = Contains). `aggregateSignature` carries the mode or 'custom'. No new keys or data, SearchScope untouched.
- **Multi-team by default (REQUIRED — every module, no exceptions)**: Kinetix is multi-tenant and the tenant is a **team** — consuming apps and their users call it "empresa"/company; it is the same thing. Every module, endpoint, query, queued job, scheduled task, cache key, event, notification, webhook, token, setting and screen is designed for many teams from the first commit, never retrofitted: resolve the team with `KinetixTeams::keyFor()` / `currentTeam()` (membership-checked; never `$user->currentTeam`), scope rows with `ScopedToTeam` or an explicit team column and fail closed (an unresolvable team matches nothing, never everything), capture the team key at dispatch for anything that runs without a request (jobs, scheduler, webhooks, notifications), keep per-user state per (user, team), key every server and client cache by team (and user when the answer depends on the user), and build links with `teamUrl()`. The teams-off (single-tenant) mode must keep working. A plan, implementation or review that does not say how it isolates teams is incomplete. History: Reports Center `team_id` never written, webhooks fired from jobs reaching platform endpoints, tokens and API logs attributed to `currentTeam`, remote search without a scope — all came from treating teams as optional.
- **Host-model key columns (REQUIRED)**: columns referencing HOST models (`user_id`, `team_id`, morph ids, `*_by` ids) are built with `HostKeys::user()/team()/morph()` (`Happones\Kinetix\Support\HostKeys`) — NEVER a raw `unsignedBigInteger` — so they type themselves after the app's models (`kinetix.key_types` config). No DB-level foreign keys on them. When a new feature adds such a column: add the feature to the table in `docs/installation.md` § "UUID / ULID primary keys on your models" AND append the standard "UUID / ULID Host Models" note (with the feature's columns) to its Boost skill. Columns referencing Kinetix's own tables stay `unsignedBigInteger` and are never listed.
- **Boost Skill Per Feature (REQUIRED)**: Every new feature/module MUST also ship a consumer-facing Laravel Boost skill at `resources/boost/skills/kinetix-<feature>/SKILL.md` (Laravel Boost auto-discovers that directory — no manifest to edit). Mirror an existing one (e.g. `kinetix-permissions` / `kinetix-membership`): frontmatter `name` + a `description` listing concrete activation triggers, then config, backend usage, frontend usage, and a link to the `docs/<feature>.md` page. Add a matching numbered section to THIS development skill in the same change. A feature is not "done" until both skills exist alongside the `docs/` page and translations.

### Versioning & Releases
- **Semantic Versioning (REQUIRED)**: this package follows [SemVer](https://semver.org) (`MAJOR.MINOR.PATCH`). Bug fixes → PATCH, backward-compatible features → MINOR, breaking changes → MAJOR (pre-1.0, breaking changes may land in MINOR). Releases are git tags; `composer.json` carries no hardcoded version.
- **Changelog**: every change gets a `CHANGELOG.md` entry (Keep a Changelog). Mark **(published)** anything that changes files consumers receive via `vendor:publish` (components, stores, types, lang, config). Do not mutate an already-published version; cut a new one.

### Test Layout
- **Frontend specs live in `tests/js/`** (NOT under `resources/js/`), so `vendor:publish` never copies test files into a consumer's app. Vitest `include` points at `tests/js/**`; specs import source via the `@` alias (`@/components/...`, `@/composables/...`, `@/stores/...`). PHP tests live in `tests/` (Testbench). Keep all four suites green: `testbench package:test`, `phpstan`, `pint --test`, `vitest` + `vue-tsc`.

---

## 2. Kinetix Notifications

Kinetix Notifications provide backend-to-frontend notifications using Laravel Echo/Reverb and Inertia.

### Backend Dispatching
```php
use Happones\Kinetix\Notifications\Notification;
use Happones\Kinetix\Actions\Action;

Notification::make()
    ->title('Order Shipped')
    ->description('Your order #1084 has been successfully shipped.')
    ->success() // success, info, warning, danger
    ->actions([
        Action::make('track')
            ->label('Track Package')
            ->url('/orders/1084/track')
            ->button()
            ->color('primary')
            ->close(),
        
        Action::make('dismiss')
            ->label('Dismiss')
            ->link()
            ->color('gray')
            ->close(),
    ])
    ->broadcast($user);
```

### Key Frontend Components
- `KinetixNotificationTrigger.vue`: Renders the bell trigger and unread counter badge.
- `KinetixNotificationDrawer.vue`: The sliding sheet sidebar listing all database notifications.
- `KinetixNotificationItem.vue`: Individual notification item managing action dispatchers.

### Toasts
- New CRUD write paths (controllers, endpoints) call `{Resource}::sendCrudNotification(CrudEvent::…, $record)` (or `$manager->sendCrudNotification(…)`), never `KinetixFlash` directly: the resource owns the message, its delivery and its silencing.
- Toasts use `vue-sonner` (store `triggerToast` → `toast.success/warning/error/info`); mount **`<KinetixToaster />`** once, and REMOVE any other `<Toaster>` (vue-sonner has ONE global queue → every mounted Toaster renders every toast, so a leftover raw Toaster repaints it light). KinetixToaster fixes dark-mode contrast by **redefining the CSS vars vue-sonner reads** via `style` (`--normal-bg`/`--normal-text`/`--normal-border` → `--popover`/`--popover-foreground`/`--border`), NOT by class overrides — class overrides (`group-[.toaster]:bg-background`) lose the specificity war vs `[data-sonner-toast]` when `vue-sonner/style.css` loads after Tailwind (→ stubborn white toast under `.dark`). Mirrors shadcn-vue new-york-v4 Sonner exactly. Forwards all Toaster props.

### Broadcasting system notifications
- System notifications (export/import done) broadcast in real time when **`Notification::shouldBroadcast()`** is true = `kinetix.notifications.broadcast` (env `KINETIX_NOTIFICATIONS_BROADCAST`) **OR** the `kinetix.broadcasting.echo` block is set. When true the recipient is notified via channels `['database','broadcast']` (persisted AND pushed); otherwise database-only. Use the dedicated `notifications.broadcast` flag if you wired Echo/Reverb yourself (don't tie it to the kinetix echo frontend block). Real-time delivery also needs: server `BROADCAST_CONNECTION` set (reverb/pusher), the queue worker running (the Laravel notification is `ShouldQueue`), and `<KinetixNotifications />` mounted (it subscribes via `@laravel/echo-vue` to `private-App.Models.User.{id}`).
- **Client-side realtime switch (v0.276.0)**: `kinetix_config.realtime` (provider `realtimeEnabled()`) = `Notification::shouldBroadcast()` OR `broadcasting.default` is a string other than `''`/`null`/`log`. The bell's effective value is `props.realtime ?? kinetix_config.realtime ?? (kinetix_config.broadcasting != null)`; only then does it `import('@laravel/echo-vue')` after mount (via `kinetixEcho.ts`, guarded by `echoIsConfigured()`). Setup never throws and DB polling (`useKinetixPolling` around the store's `refresh()`, which reads `GET {prefix}/notifications` (`KinetixNotificationsFeed`) since v0.277.0 instead of a partial reload, paused while hidden) always starts. Tests: `RealtimeShareTest`, `KinetixNotifications.spec.ts` (real echo-vue, `pusher-js` mocked; never `vi.mock('@laravel/echo-vue')`).

### Notification routing (v0.283.0, extended v0.286.0)
- Types live in `NotificationTypeRegistry`; per-type metadata is set in code with `KinetixNotificationRouting::type($t)`: `requires()`, `mandatory()`, `routable(bool)` (`kinetix.*` default not routable), `availableWhen($cb)` (`fn (int|string|null $teamKey, string $type): bool`), `fallbackDescription($keyOrText)` (translated per request, never at boot), `fallbackUsing($cb)` (`fn ($teamKey, ?object $notification): iterable<Model>`). Callbacks resolve through `ConfigCallback::resolve` (callable arrays; unresolvable = `InvalidArgumentException` at registration).
- **Multi-team:** `availableWhen` and `fallbackUsing` get the team's primary key, and **null when teams are off**: handle both. The fallback runs inside `PermissionTeam::pin` and is intersected with the team's members (another team's user is dropped; nothing leaks across teams). Fallback order: sender `->fallback()` > `fallbackUsing` (only when no rule applies) > nobody + warning.
- A non-routable/unavailable type is hidden, 422 on store/preview, 404 on update, and its **saved rules are ignored at send time** (the fallback applies). The controller's `routable()` is memoized per request and team.
- Role audiences exclude only `SuperAdmin::role()` (other protected roles stay valid) and show `RoleLabels::label($name, $teamId)` (`permissions.role_label` callback > translated admin/editor/viewer presets > name). Same label feeds the membership roles picker. Payloads: `NotificationRoutingTypeData.fallback/hasFallback`, `NotificationRecipientsData.fellBack` (mirrored in `kinetix.ts`). Tests: `NotificationRoutingRequestsTest` (+ `NoTeams` subclass; run both modes).

---

## 3. Kinetix Widgets

Widgets are modular metric layout blocks mapped to Inertia views.

### Backend Layout
```php
use Happones\Kinetix\Widgets\WidgetsGrid;
use Happones\Kinetix\Widgets\StatsOverviewWidget;
use Happones\Kinetix\Widgets\Stats\Stat;
use Happones\Kinetix\Widgets\ChartWidget;

$grid = WidgetsGrid::make()
    ->columns(['default' => 12, 'lg' => 3])
    ->widgets([
        StatsOverviewWidget::make()
            ->stats([
                Stat::make('Active Users', 1240)
                    ->description('3% increase')
                    ->descriptionIcon('trending-up')
                    ->descriptionColor('success')
                    ->chart([10, 12, 14, 11, 16]),
            ]),

        ChartWidget::make()
            ->chartType('line') // line, bar, pie, doughnut
            ->labels(['Jan', 'Feb', 'Mar'])
            ->datasets([
                ['label' => 'Revenue', 'data' => [400, 500, 480]]
            ])
    ]);
```

### Visual Sparklines
- Stats sparklines are drawn dynamically as **lightweight SVG paths** with gradient fills mapped to the status color (`success` = green, `danger` = red).

### Conventions (v0.66.0 alignment)
- **Carbon typing**: public method params/returns that accept dates use **`Carbon\CarbonInterface`** (not `Illuminate\Support\Carbon`) so callers can pass `Carbon` or `CarbonImmutable` (e.g. `KinetixAnnouncements::publish`, `AnnouncementManager::create`/`seenAt`). Model `@property` docs stay `Carbon` (the cast result). `Support\Period` returns `CarbonImmutable`.
- **Header icon buttons**: use `buttonVariants({ variant: 'outline'|'ghost', size: 'icon-sm' })` with the icon at **currentColor** (`size-[1.2rem]`, no `text-muted-foreground`) — matches ModeToggle/LanguageSwitcher/NotificationTrigger. Don't hand-roll icon buttons or hard-code icon colors.
- **Chart area fills** use per-series SVG **linearGradient** defs (solid 0.4 → transparent), referenced via `fill: url(#kx-area-<widgetId>-<i>)` (sanitized id; same hidden-`<defs>` pattern as the stat sparklines), shadcn-style. Lines stay solid (`colorAccessor`).

### Charting System (Unovis)
- All charts are rendered using **`@unovis/vue`** and **`@unovis/ts`** (the framework behind Shadcn Vue charts).
- **CRITICAL**: For line and bar XY charts, always map string labels to numeric indices in the data coordinates (`0, 1, 2, ...`). Use the `:tickValues` array to force ticks onto index coordinates and format them back to strings using `:tickFormat`. This prevents continuous scale `NaN` rendering exceptions in Unovis.
- Chart types (v0.60.0): `line` | `area` (stacked `VisArea` array-y + per-series `VisLine`) | `bar` (`VisGroupedBar`, or `VisStackedBar` when `->stacked()`) | `horizontalBar` (**div-based**, not unovis — label + bar width% + value, from dataset[0]) | `pie`/`doughnut` (`VisDonut`). ChartWidget fluent: `->stacked()`, `->legend()` (swatch legend below — dataset labels for XY, category labels for donut/hbar), `->centerLabel($value,$caption)` (donut center overlay). Serialized keys `stacked`/`legend`/`centerValue`/`centerLabel`. Tests: `ChartWidgetVariantsTest`.

### Widget variants (v0.59.0)
- **Stat icons**: `Stat::make()->icon('dollar-sign')->iconColor('info'|'success'|'warning'|'danger'|'gray')` → serialized `icon`/`iconColor`. `KinetixStatsOverviewWidget` renders a soft-colored icon badge (size-11 rounded-xl, `statusSoftClass`, `resolveIcon`) **in place of** the sparkline when an icon is set. `KinetixStat` TS gains `icon`/`iconColor`.
- **`ListWidget`** (`src/Widgets/ListWidget.php`, type `list`) + **`ListItem`** (`src/Widgets/Lists/ListItem.php`): `ListWidget::make()->items([ListItem::make($title)->subtitle()->icon($name,$color)->value()->badge($text,$color)->progress(0-100 clamped)->url()])->icon()->action($label,$url)->emptyState()`. `KinetixListWidget.vue` (Card; rows = icon badge + title/subtitle + trailing value/badge + progress bar; row is `<a>` when `url`; footer link button). Registered in `KinetixWidgetsGrid` as `type === 'list'`; `KinetixWidget.type` includes `list`; TS `KinetixListItem`.
- **`resolveIcon` (`useKinetixIcons`)** extended with dashboard icons: dollar-sign, wallet, shopping-cart/bag, package/cube/box, users, clock, activity, alert-circle/triangle, trending-up. Used by both the stat badge and list widget.
- **Stat badge + link (v0.61.0)**: `Stat::badge($text,$color)` (small trend chip in the card header row, `statusBadgeClass`, reuses `descriptionIcon`) + `Stat::url($label,$href)` (footer link with `ArrowUpRight`). Serialized `badge`/`badgeColor`/`linkLabel`/`linkUrl`; TS `KinetixStat` extended.
- **Widget header actions (v0.61.0)**: base `Widget::headerAction($label,$url,$icon?)` (chainable, → `headerActions[]` in toArray). Shared **`WidgetHeaderActions.vue`** (`resources/js/components/widgets/`) renders link buttons; included in Chart/Table/List widget headers (header restructured to flex justify-between, shown also when only actions exist). TS `KinetixWidgetAction`; `KinetixWidget.headerActions`. Tests: `WidgetVariantsTest` (badge/link/headerActions), `WidgetHeaderActions.spec.ts`. Custom slots for arbitrary content = `CustomWidget` + per-id named slot in `KinetixWidgetsGrid` (already supported).
- **Hero widget + chart metrics (v0.64.0)**: `HeroWidget` (type `hero`) — `subtitle/value/delta($text,$color)/action($label,$url)/gradient()`; `KinetixHeroWidget.vue` (greeting + big value + delta `statusTextClass` + button; optional `bg-gradient-to-br from-primary/10`). Registered `type==='hero'` in grid; `KinetixWidget.type` +hero. `ChartWidget::metric($label,$value,$badge?,$badgeColor?)` (chainable) → `metrics[]`; rendered in the chart header right side (uppercase label + bold value + optional badge) before `WidgetHeaderActions`. TS `KinetixChartMetric`. Tests: `HeroWidgetTest` (hero + chart metrics), `KinetixHeroWidget.spec.ts`.
- **Progress widget (v0.67.0)**: `ProgressWidget` (type `progress`, `src/Widgets/ProgressWidget.php`) — `value()/target()/display()/caption()/color()/ring()`; `getData` computes `percent = round(min(100,max(0,value/target*100)))` (zero target → 0% with no division), `display` defaults to `"{percent}%"`. `KinetixProgressWidget.vue` (Card; **bar** variant = big `display` + caption + `bg-muted` track with solid fill via local `FILL` map success→`bg-success`/danger→`bg-destructive`/…; **ring** variant = SVG `viewBox 0 0 100 100 -rotate-90`, r=42, two circles, fg `stroke-current` via `statusTextClass` + `stroke-dasharray`/`stroke-dashoffset`, centered `display`; both `transition` width/dashoffset). Registered `type==='progress'` in grid; TS `KinetixProgressData`; `KinetixWidget.type` +progress. Tests: `ProgressWidgetTest` (percent compute, clamp>100, zero-target), `KinetixProgressWidget.spec.ts` (bar fill width + no svg, ring svg, clamp). Gallery `progress-widget` (bar) + `progress-widget-ring`. Docs widgets.md §7.
- **Rating widget (v0.63.0)**: `RatingWidget` (type `rating`) — `average()/total()/max()/breakdown([level=>count])`; `getData` emits breakdown high→low with `pct` (count/maxCount). `KinetixRatingWidget.vue` (big average + clipped-overlay half-stars; per-level bars colored green≥4/amber=3/orange=2/red=1; counts `toLocaleString`; supports header actions). Registered `type==='rating'` in grid; TS `KinetixRatingLevel`; `KinetixWidget.type` +rating. i18n `rating_out_of`/`rating_reviews`. Tests: `RatingWidgetTest`, `KinetixRatingWidget.spec.ts`.
- **Period filter (v0.62.0)**: `Support\Period` parser — `KEYS` const, `range($key,$from?,$to?)` → `[CarbonImmutable|null, CarbonImmutable|null]` (today/yesterday/7d/30d/90d/month/year/all + custom; `all`/unknown → `[null,null]`), `fromRequest($request,$default)` (reads `?period=` + `?from=&to=`), `scope(Builder,$column,$key)` applies `>=`/`<=` (no-op when unbounded). `useKinetixPeriod(initial?, {navigate, only})` composable → `{period (seeded from ?period), range ({start,end} ISO via `resolvePeriodRange`), setPeriod}` (navigate → `router.get` with merged query). `KinetixPeriodFilter.vue` (variant `segmented` buttons | `select` reka DropdownMenu; `periods` prop; v-model key; emits update:modelValue+change; no-op on active). i18n `period_*`. **Same key set across PHP+TS+component**. Tests: `PeriodTest` (range keys with `CarbonImmutable::setTestNow`, fromRequest, scope bindings count), `KinetixPeriodFilter.spec.ts` (+ `resolvePeriodRange`). Docs `period-filter.md`.
- Tests: `WidgetVariantsTest` (Stat icon, StatsOverview carries icon, ListItem all fields + progress clamp, ListWidget items+action), `KinetixListWidget.spec.ts` (title/items/action, progress width + url link, empty state). Gallery: `statsWidget` shows POS-style icon cards, `listWidget` specimen.
- **Authorization & visibility (v0.91.0)**: base `Widget` gains `->visible(bool|Closure)`, `->hidden(bool|Closure)`, `->authorize(string|Closure|bool $ability, mixed $arguments = null)` (`Gate::allows($ability, $arguments)`, no `$arguments` → `Gate::allows($ability)` — a widget has no per-record pass, so unlike Actions/Forms/Infolists a bare string ability is checked immediately, never deferred), and `shouldRender()`. `WidgetsGrid::toArray()` filters unauthorized/hidden widgets **before** `getData()` ever runs (and before sorting, via `getSort()`) — a denied widget's payload (and its possibly costly query) never reaches the client at all. Tests: `WidgetAuthorizationTest`.
- **Masonry, gap/dense + self-polling widgets (v0.95.0)**: `WidgetsGrid` gains `->gap(int|string|array)` (CSS length, responsive map, default `'1.5rem'`), `->dense(bool = true)` (`grid-auto-flow: dense` on the standard `columnSpan` grid), `->masonry(int|array $columns = 3)` (switches `layout` to `masonry` — `columnSpan` is then ignored, each widget gets exactly one column). `toArray()` adds `gap`/`layout`/`dense`/`masonryColumns`. Tests: `WidgetsGridTest`.
  - **`KinetixMasonryColumns.vue`** (`resources/js/components/widgets/`) does the column-balanced packing, extracted into pure/testable `resources/js/composables/useMasonryColumns.ts` (`resolveResponsiveValue`, `packIntoColumns` — rotating-cursor tie-break so all-zero initial heights round-robin instead of piling into column 0, `gapToPx`, `computeMasonryLayout`). **Critical layout technique**: every widget renders exactly ONCE in a single flat `v-for` keyed by `widget.id`; its column/position is applied via CSS (`grid-column: N / span 1` + `top: Npx`), never by moving the node between separate per-column `v-for` arrays — re-parenting a keyed node between two different `v-for` lists unmounts/remounts it in Vue (keys only dedupe within one `v-for`), which for async-rendering widgets (charts) restarts their render and starves their `ResizeObserver` of a true height, making the greedy packer keep piling items onto a column that only ever *looks* short. The CSS grid + absolute-position trick: an abs-positioned grid item's `grid-column`/`grid-row` becomes its containing block ONLY when both start and end lines are explicit (`N / span 1`, not a bare `N`) — omit the span and the browser silently falls back to the whole grid container as the containing block, so every item stretches full-width and overlaps (caught visually via Playwright, not by jsdom-based Vitest).
  - `KinetixStatsOverviewWidget.vue`'s internal stat-card grid switched from `@media` viewport breakpoints to a CSS `@container` query (`.kinetix-stats-wrapper { container-type: inline-size }`) — needed once this widget can live inside a narrow masonry column or `columnSpan` at any viewport width; a media query only sees the browser viewport, not the widget's own rendered width.
  - `columnSpan` gotcha (undocumented before v0.95.0, now called out in `docs/widgets.md`): a bare `->columnSpan(4)` applies at every breakpoint including mobile — always pass a responsive map (`['default' => 12, 'lg' => 4]`) for anything narrower than full width.
  - **`QueueStatsWidget`/`HealthStatusWidget`** (types `queue-stats`/`health-status`): thin `Widget` subclasses with an empty `getData()` — they exist only to position/gate (`columnSpan`/`sort`/`authorize()`) the EXISTING self-polling `<KinetixQueueStats>`/`<KinetixHealthStatus>` components inside a grid. Those two Vue components gained an optional, ignored `widget?: KinetixWidget` prop so `KinetixWidgetsGrid`'s uniform `WIDGET_COMPONENTS` dispatch map can mount them without fallthrough-attribute noise; they keep self-polling via `useKinetixQueue()`/`useKinetixHealth()` regardless of any `widget.data`. Tests: `QueueStatsWidgetTest`, `HealthStatusWidgetTest`.
  - Gallery: `widgets-grid-masonry` specimen (6 widgets, 3 responsive masonry columns) doubles as the masonry regression check — verify no overlaps/imbalance after touching `KinetixMasonryColumns.vue` by re-screenshotting it and inspecting bounding rects, not just running Vitest (jsdom can't reproduce the remount/ResizeObserver bug class).

---

## 4. Kinetix Tables

Tables provide Eloquent query filtering, pagination, and inline database updates.

### Schema Definition
```php
use Happones\Kinetix\Tables\Table;
use Happones\Kinetix\Tables\Columns\TextColumn;
use Happones\Kinetix\Tables\Columns\ToggleColumn;
use Happones\Kinetix\Tables\Filters\SelectFilter;
use App\Models\User;

$table = Table::make(User::query())
    ->heading('Users Directory')
    ->striped()
    ->columns([
        TextColumn::make('name')->searchable()->sortable(),
        TextColumn::make('email')->searchable(),
        ToggleColumn::make('is_active')->label('Status'),
    ])
    ->filters([
        SelectFilter::make('role')->options(['admin' => 'Admin', 'user' => 'User']),
    ]);
```

### Column Types
- Base `Column`: `->state(Closure|mixed)` (alias `getStateUsing()`, Filament-compat) overrides the raw cell value (`fn ($record) => …` or constant) before `formatStateUsing()` runs — `getState()` resolves stateUsing → data_get → format.
- `TextColumn`: String grids, badges, date formats, currency formats, and text truncation. **Localized dates (v0.79.0)**: `->date()`/`->dateTime()` with NO argument render via Carbon `isoFormat()` in the app locale using `config('kinetix.formats.date'|'datetime')` tokens (defaults `ll`/`lll`); a string argument stays plain PHP `format()` (compat); `->isoDate($tokens?)`/`->isoDateTime($tokens?)` force isoFormat (Filament-compat); `->locale('fr')` overrides per column. Shared via `Support\Concerns\FormatsDates` (also used by infolist `TextEntry`). **Localized money (v0.80.0)**: `->money($currency='USD', $divideBy=1, $locale=null)` formats via intl `NumberFormatter::CURRENCY` in the resolved locale (arg → column `->locale()` → app locale); `$divideBy` for cents; plain `CODE 1,234.50` fallback without ext-intl. Shared `Support\Concerns\FormatsMoney` (TextColumn + TextEntry; mirrors `Summarizer::money`).
- `IconColumn`: Boolean checks and conditional icon statuses.
- `ImageColumn`: Thumbnail previews with sizing and circular shape options. `->preview()` opens a zoomable lightbox. `->disk('s3')` (or the global `kinetix.filesystem.disk`, default `public`) resolves stored paths to URLs via `Storage::disk()->url()` in `Table::formatRecord()`; absolute URLs pass through. **Filesystem**: `config('kinetix.filesystem.disk')` (default `public`) is the global disk for EVERYTHING that stores/serves files — `FileUpload` (uploads), `ImageColumn`/`ImageEntry` (asset URLs), and `ExportProcessor`/`ImportController`/`ImportProcessor` (export artifacts + import temp files). Per-instance `->disk()` overrides on the components. Resolve the disk + bridge cloud disks to a local path via `Happones\Kinetix\Support\KinetixDisk` (`name()`, `localReadablePath()`, `discardTemp()`) — CSV/XLSX read/write need a real local path, so s3 etc. stream to a temp file. Exports write to a temp file then `putFileAs` on the disk; the download token carries the disk.
- `ColorColumn`: Color swatches supporting one-click clipboard copying.
- `ProgressColumn`: Displays numeric/quantity values with a supporting progress bar, dynamic calculations, and custom status colors.
- `ViewColumn`: Renders a column using a custom Vue component registered in the host application, with row-specific dynamic props.
- **Inline Editors**: `SelectColumn`, `ToggleColumn`, `TextInputColumn`, and `CheckboxColumn` provide live database modifications (each overrides `isEditable()` → true).

### Filters
- `Filter` (checkbox + custom `query()`), `SelectFilter` (`options()` accepts an Enum class; `->relationship($name,$titleColumn,?Closure)` Filament-compat — options from the related model + `whereHas` on apply; requires the model class, injected by `Table::toData()` via `Filter::forModel()`), `MultiSelectFilter` (checkbox list → `whereIn`; `relationship()` → `whereHas(whereKey($values))`), `TernaryFilter` (All/true/false for booleans; `trueLabel`/`falseLabel`/`queries()`), `DateFilter` (single date, `operator()` default `=`), `DateTimeFilter` (single datetime, default `>=`), `DateRangeFilter` (`{from,to}` → `whereDate`), `NumberRangeFilter` (`{min,max}`), `TrashedFilter` (SoftDeletes: blank=active, `with`→`withTrashed()`, `only`→`onlyTrashed()`).
- **Pickers/filters default their calendar locale to the app locale** (v0.79.0): every `'locale'` serialization is `$this->locale ?? KinetixLocale::bcp47()` (`Support\KinetixLocale::bcp47()` = `app()->getLocale()` with `_`→`-`) — Date/DateTime/Month/Week/DateRange pickers + filters and `NumberField`; explicit `->locale()` always wins.
- **Date filters default to the shadcn calendar** (Reka), NOT native inputs. `DateFilter`→`KinetixDatePicker`, `DateTimeFilter`→`KinetixDateTimePicker` (calendar + scrollable hour/minute button columns; `->twelveHour()` adds an AM/PM column; `->minuteStep()`), `DateRangeFilter`→`KinetixRangeCalendar` (`->months()/->weekdayFormat()/->fixedWeeks()/->minValue()/->maxValue()`). Call **`->native()`** on any of them to fall back to the plain native `<input>`. `->locale()` sets the BCP-47 calendar locale.
- Range/multi filters submit structured values (object/array); the active-filter loop passes them to `apply()` which guards empty selections. New filter types need a render branch in `KinetixTable.vue` + a `type` in `KinetixTableFilter`.

### Action sections (header / footer / bulk)
- **`Table::toolbarActions([...])`** (alias **`headerActions()`**) → top toolbar, next to search/filters. **This is where table-level Import/Export buttons go** (e.g. an `Action` that `->inertiaVisit(route('...export'))` or `->dispatch('open-importer')` to open a `<KinetixImporter>`). Renders solid primary buttons via `primaryActionClass`.
- **`Table::footerActions([...])`** → a bar below the table (next to pagination), e.g. "Export all". Serialized as `TableData.footerActions`; rendered like the toolbar.
- **Both contexts**: place the SAME `Action` in `toolbarActions`/`footerActions` AND `bulkActions` — toolbar/footer act on the whole (filtered) table, bulk merges the selected `ids` into the payload. So one Export action covers "export all" and "export selected".

### Clickable rows (row click → view / edit)
- **Server decides, frontend obeys.** `Table::resolveRecordClick()` sets per row `TableRowData.recordUrl` + `recordUrlInNewTab` or `recordAction` (an action NAME the row renders — groups are flattened by `flattenRowActions()`). Inference when a channel is not set explicitly: first of `view` → `edit` that renders for the record; `isPlainLink()` (url, no inertiaVisit/httpRequest/dispatch/modal/download/preview/confirmation) → URL, anything else → action. URL wins over action. Explicit API: `recordUrl(?Closure, bool $shouldOpenInNewTab)`, `openRecordUrlInNewTab()`, `recordAction(string|Closure|null)`, `clickableRows(bool)` (tri-state, defers to `config('kinetix.tables.clickable_rows')`, default true). An explicit `recordAction` the row does not render is dropped (unauthorized ⇒ not clickable).
- **Frontend contract (REQUIRED for every row surface):** `composables/useKinetixRowClick.ts` is the ONLY row-activation logic — `KinetixTable` and `KinetixDataTable` both call `useKinetixRowClick({ runAction })`, where `runAction` is the SAME handler the row's own buttons use (`handleActionClick`), so a modal `view` from a row click goes through `useKinetixRecordModals` exactly like the button. Nested controls are inert via `NESTED_CONTROL_SELECTOR` (button/a/input/select/textarea/label/contenteditable/role=button|link|menuitem|checkbox|switch) AND the record-actions `<td>` carries `@click.stop` (belt and braces — the "⋯" trigger is a Reka `<button>`, its items live in a body portal). Clickable rows get `tabindex="0"`, `Enter` on the ROW ITSELF activates (`event.target === event.currentTarget`), `Ctrl/Cmd`+click → `window.open(url, '_blank', 'noopener,noreferrer')`. A `<tr>` cannot paint a box-shadow ring under `border-collapse`, so the focus indicator is `focus-visible:outline-2 -outline-offset-2 outline-ring/50` + the hover tint — do not swap it for the ring tokens. Tests: `TableRecordClickTest` (PHP inference + switches), `KinetixTableRowClick.spec.ts` (DOM contract incl. the "⋯" cell staying inert).

### Bulk Actions & Query Prefix
- `Table::bulkActions([Action,...])` enables row selection (select-all + per-row checkbox) + a bulk bar; selected ids are sent (`inertiaVisit`→request `ids`; `dispatch`→`e.detail.ids`). Confirmation gated by a second confirm modal.
- `Table::queryPrefix('posts_')` namespaces query-string params (`posts_search`/`posts_page`/…) so multiple tables (e.g. relation managers) coexist; `KinetixTable.vue` preserves foreign params on reload.
- `Table::stickyActions()` (optional, default off) pins the record-actions column to the right edge (`sticky right-0` on header th `bg-muted` + body td `bg-card` + `border-l`) so actions stay visible during horizontal scroll. Serialized as `TableData.stickyActions`.

### Summaries (footer + export)
- `Column::summarize(Summarizer|Summarizer[])` adds aggregate(s) rendered in a `<tfoot>` row. Summarizers live in `Tables\Columns\Summarizers`: `Sum`, `Average`, `Count` (rows; `->query(fn($q)=>…)` scopes), `Range` (min–max; `->excludeNull(false)`, `->minimalTextualDifference()`, `->minimalDateTimeDifference()`, `->limit(n)`), plus the base `Summarizer::make()->using(fn($q)=>…)` for custom values. Shared methods: `label()`, `query()` (scope clone), `prefix()/suffix()`, `numeric(decimalPlaces, locale)`, `money(currency, divideBy, locale)` (intl `NumberFormatter`, fallback `number_format`; locale ← arg / `config('kinetix.tables.number_locale')` / app locale), `hidden()/visible()` (closure gets `$query`).
- `Table::toData()` computes summaries over the **full filtered dataset** (clone of the resolved query, pre-pagination) via `computeSummaries()` → `TableData.summaries` (`array<colName, SummaryData[]>`) + `hasSummaries`; `ColumnData.hasSummary`. Frontend `KinetixTable.vue` renders a `<tfoot>`; leading summary-less column shows `summary_total` ("Total") i18n label.
- **Export parity**: `ExportColumn::summarize(...)` mirrors it; `Exporter::summaryRow($query)` builds an aligned totals row (multiple summarizers joined ` / `; label prefix `Label: value`) appended by `ExportProcessor` after the data chunks. `Exporter::hasSummary()` reflects whether a row will be written; override `protected bool $withSummary = false` to suppress. Summary computed over `resolveExportQuery()` (so bulk/selected-rows exports total exactly those rows).

### Security & Cell Updates
- In-table edits trigger XHR requests to `{prefix}/tables/cell-update`.
- To prevent parameter tampering, the table's `model` token encrypts BOTH the model class AND the list of **editable column names** (`Crypt::encrypt(['model'=>…,'columns'=>[…]])`). The controller decrypts it, validates the model class, and **returns 403 unless the requested column is in the editable list** — so a user cannot write arbitrary columns (e.g. `is_admin`). Keep this guarantee when changing inline editing.

---

## 5. Kinetix Forms

Forms are fluent form schema builders that resolve validation, hydration, dehydration, and serialization.

### Backend Layout & Schema
```php
use Happones\Kinetix\Forms\Form;
use Happones\Kinetix\Forms\Components\Grid;
use Happones\Kinetix\Forms\Components\Section;
use Happones\Kinetix\Forms\Components\TextInput;

$form = Form::make($record)
    ->schema([
        Section::make('Basic Details')
            ->schema([
                Grid::make(12)->schema([
                    TextInput::make('first_name')->columnSpan(6)->required(),
                    TextInput::make('last_name')->columnSpan(6)->required(),
                ]),
            ]),
    ]);
```

### Components & Fields Architecture
- **Base Components**: All form elements extend `Component`, managing column spans (`columnSpan()`; `columnSpanFull()` = Filament-compat shorthand for `columnSpan('full')`) and operation visibility constraints (`hiddenOn`, `visibleOn`). **Authorization (v0.91.0)**: `Component` uses the same `Support\Concerns\HasAuthorization` trait as `Action` — `->visible(bool|Closure)`, `->hidden(bool|Closure)`, `->authorize(string $ability, mixed $subject = null)` (`Gate::allows($ability, $subject ?? $record)`; no subject + no record yet → defers to visible, exactly like `EditAction::make()->authorize('update')` on create). `isHidden($operation, $record)` combines `hiddenOn`/`visibleOn` with `! shouldRender($record)`; unauthorized fields are dropped from `toData()`/`toArray()`, `Form::getValidationRules()`, and `Form::getState()`. Tests: `FormFieldAuthorizationTest`.
- **Layout components**: `Grid` (N-col), `Section` (card + heading/description/columns), `Fieldset` (bordered `<legend>` group + columns), `Tabs`→`Tab` (Reka tab strip; `Tab::make()->icon()->schema()`; serializes `type:'tabs'` with `schema` = `type:'tab'` children carrying `heading`/`icon`/`schema`/`columns`; rendered by `KinetixFormTabs` with local active state), `Split` (responsive flex row — `flex-col md:flex-row [&>*]:flex-1`), `Placeholder` (read-only `label`+`content`, NOT a field — excluded from validation/dehydration), `Wizard`→`Step` (see §22). All non-field layouts with a `schema` property are auto-recursed by `Form::extractFields()` (reflection), so nested fields anywhere are validated/hydrated. `FormFieldData` carries `icon` (tabs/wizard-step), `content` (placeholder), `variant`/`slug` (wizard), `isRequired` (fields, for wizard step gating).
- **Base Fields**: All actual input controls extend `Field`, inheriting validation rules (`rules()`, `required()`, `maxLength()`), defaultValue configurations, and hydration/dehydration callbacks.
- **Available Fields**: `TextInput`, `Textarea`, `Select`, `Checkbox`, `Toggle`, `DatePicker`, `DateTimePicker`, `TimePicker`, `Hidden`, `Radio`, `CheckboxList`, `ColorPicker`, `TagsInput`, `KeyValue`, `Repeater`, `FileUpload`.
- **`TimePicker`** (type `time-picker`): time-only field storing `H:i`. Rendered by `KinetixTimePicker` as an **input-style trigger → popover** with scrollable hour/minute(/AM-PM) columns (`->native()` → `<input type=time>`), `minuteStep()`. **Defaults to 12-hour + AM/PM** (`hour12=true`); `->twentyFourHour()` (or `->twelveHour(false)`) opts to 24h. Scrolls the selected hour/minute into view on open (`centerInScrollParent`, scrolls only the ScrollArea, never the page). DateTimePicker does the same on popover open and keeps its 24h default.
- **`MonthPicker`/`YearPicker`/`WeekPicker`** (types `month-picker`/`year-picker`/`week-picker`): coarse date fields. Shadcn popover by default (`->native()` → native `<input type=month/number/week>`), `->minValue()/->maxValue()` bounds (generic on `Field` now → also exposed on DatePicker/DateTimePicker; serialized as `FormFieldData.minValue/maxValue`). Stores `Y-m` / `Y` / `o-\WW`. Vue: `KinetixMonthPicker` (month grid + year nav), `KinetixYearPicker` (paginated year grid), `KinetixWeekPicker` → **`KinetixWeekCalendar`** (clicking a day highlights its **whole week** row, range-style). `WeekPicker`/`WeekFilter` take **`->startWeek(0-6)`** (region-aware first day; serialized `weekStartsOn` on FormFieldData/FilterData → Reka `weekStartsOn`). The three render through a **single** `KinetixFormSchema` branch each passing `:native="!comp.useCalendar"`. Matching **filters** `MonthFilter`/`YearFilter`/`WeekFilter` (types `month`/`year`/`week`): `whereYear`(+`whereMonth`) / `whereYear` / `whereDate` range; same `useCalendar`/`minValue`/`maxValue`/`locale` extra-data; rendered by the same picker components in `KinetixTable`'s filter panel.
- **`Slider`/`Rating`/`PinInput`** (v0.34.0): (a) `Slider` (type `slider`): reka `SliderRoot/Track/Range/Thumb`, single value, reuses `FormFieldData.numberConfig` (`min/max/step`); `KinetixSlider` shows the value beside the track, emits a number. (b) `Rating` (type `rating`): `->max(int)/->allowHalf()` → `FormFieldData.ratingConfig` `{max,allowHalf}`; `KinetixRating` is **custom** (lucide `Star`/`StarHalf`, hover + half-on-left-click, click current value to clear) — not reka Rating (whose half-clipping is fiddly). (c) `PinInput` (type `pin-input`): `->length()/->mask()/->otp()/->numeric()` → `FormFieldData.pinConfig` `{length,mask,otp,type}`; `KinetixPinInput` uses reka `PinInputRoot/Input` (stores joined string; reka adds a 5th binding input w/o `inputmode` — segments carry `inputmode`). No new i18n.
- **`PhoneInput`** (type `phone-input`, v0.36.0): international phone field. `->defaultCountry($code)/->countries([$codes])`. `toData()` builds `FormFieldData.phoneConfig` `{defaultCountry, countries:[{code,name,dial}]}` from `Support\Countries::all()` + new `Support\DialCodes::all()` (ISO→ITU E.164 calling code map; `DialCodes::for($code)`), sorted by name. `KinetixPhoneInput` = searchable `KinetixCombobox` (flag emoji via regional-indicator code points + name + dial) + national `<tel>` input with the `+dial` prefix shown; emits the joined E.164 string `+<dial><digits>`; on init derives the country by longest dial-prefix match of the value, else `defaultCountry`. No new i18n (combobox needs the i18n plugin in tests).
- **`SlugInput`/`SignaturePad`** (v0.35.0): (a) `SlugInput` (type `slug-input`): `->from($field)/->separator()` → `FormFieldData.slugConfig` `{from,separator}`. `KinetixFormSchema` passes `:source="values[comp.slugConfig.from]"`; `KinetixSlugInput` slugifies the source live (NFKD accent-strip + lowercase + non-alnum→sep) until the user edits it (`manual` flag), then stops syncing. (b) `SignaturePad` (type `signature-pad`): `->penColor()/->backgroundColor()/->height()` (floor 80) → `FormFieldData.signatureConfig`. `KinetixSignaturePad` is a custom canvas (Pointer Events, devicePixelRatio scaling, re-draws on resize, seeds from an existing data URL); emits a **PNG data URL** on stroke end / `null` on Clear. i18n `signature_clear`.
- **`NumberField`** (type `number-field`, v0.33.0): numeric input with increment/decrement steppers (Reka `NumberFieldRoot/Input/Increment/Decrement`). `->min()/->max()/->step()/->decimals(min,max?)/->percent()/->currency($code)/->numberLocale()`. `toData()` sets `FormFieldData.numberConfig` `{min,max,step,format(decimal|percent|currency),currency,decimals:{min,max}|null,locale}`. Vue `KinetixNumberField` builds `Intl.NumberFormat` `formatOptions` from config; emits a number or null; `compact` prop for table cells. Editable table twin **`NumberInputColumn`** (type `number-input`, `isEditable()`, same builder methods) → `ColumnData.numberConfig`; rendered in `Table/KinetixTableCell` (`number-input` branch) via `KinetixNumberField compact`, saving through the cell-update endpoint. No new i18n.
- **`RichEditor`** (type `rich-editor`, v0.30.0): rich text / WYSIWYG with 3 swappable drivers. Default from `config('kinetix.forms.rich_editor')` (block `forms.rich_editor`, default `basic`); per-field `->editor('basic'|'tiptap'|'markdown')` + shortcuts `->basic()/->tiptap()/->markdown()`. `toData()` sets `FormFieldData.editor`. Vue `KinetixRichEditor` dispatches to: `KinetixRichEditorBasic` (zero-dep contenteditable + `execCommand` toolbar → HTML), `KinetixRichEditorMarkdown` (zero-dep textarea + write/preview tabs, tiny **HTML-escaping** md renderer → Markdown), `KinetixRichEditorTiptap` (imperative `new Editor()` from `@tiptap/core`+`@tiptap/starter-kit`, both **MIT**, **lazy** via `import(/* @vite-ignore */)` so it's an OPTIONAL dep — on failure shows `editor_tiptap_missing` notice). HTML is NOT sanitized server-side (documented). i18n `editor_write/editor_preview/editor_tiptap_missing`. Tiptap is a **devDependency** here (for gallery/type-check); consumers `npm i @tiptap/core @tiptap/starter-kit` only for that driver.
- **`DateRangePicker`** (type `date-range-picker`): range field storing `{from,to}`. Shadcn range calendar in a popover (`KinetixDateRangePicker` wraps `KinetixRangeCalendar`) by default, or two native date inputs via `->native()`. `->numberOfMonths()/->weekdayFormat()/->fixedWeeks()/->locale()` + `minValue/maxValue`. New `Field::rangeConfig()` (defaults `numberOfMonths`/`weekdayFormat`/`fixedWeeks`) → `FormFieldData`; DateRangePicker overrides it. The **filter** twin `DateRangeFilter` already existed (whereDate `>=from`/`<=to`).
- **`AddressPicker`** (type `address-picker`): structured field storing `{line1,line2,city,state,postalCode,country}`. `toData()` overrides set `FormFieldData.addressFields` (the sub-field list/order, intersected with `AddressPicker::FIELDS`) and `options` (country code=>label). `->fields([...])` limits/orders sub-fields; `->except(string|array)` hides one or more (denylist, the inverse of `fields()`, composes after it); `->countries([...])` overrides options (default `Support\Countries::all()` — built-in ISO 3166-1 alpha-2 list). Vue `KinetixAddressPicker` renders a text input per sub-field + a searchable `KinetixCombobox` for `country`; line1/line2 span the 2-col grid. Filter twin **`AddressFilter`** (type `address`): single text input → OR `LIKE` across `->columns([...])` (default = filter name); rendered as a plain text input in `KinetixTable`'s filter panel. i18n keys `address_line1/line2/city/state/postal/country` + `address_search`.
- **DatePicker / DateTimePicker default to the shadcn calendar** (`KinetixDatePicker` / `KinetixDateTimePicker`), NOT native inputs. `->native()` opts back to native `<input>`; `->locale()`, `DateTimePicker->minuteStep()`/`->twelveHour()` (AM/PM column). Inputs/textareas across forms reuse `inputClass`/`textareaClass` from `@/composables/useKinetixShadcnVariants`, buttons that fire a request go through `KinetixButton` — don't re-hand-roll field/button class strings.
- **Select-derived**: `Radio` and `CheckboxList` extend `Select` to reuse `options()` (incl. Enum reflection). `CheckboxList` stores an **array** (pair with an `array` cast). Both support `inline()`.
- **Array/Object fields**: `TagsInput` (string array) and `KeyValue` (object) keep ephemeral edit state in their own components (`KinetixTagsInput`/`KinetixKeyValue`) to avoid leaks. `Repeater` repeats a `schema()` over an array-of-objects (`minItems`/`maxItems`/`addActionLabel`; rendered by recursing `KinetixFormSchema` per item; extends `Field` so validation treats it as one array field).
- **FileUpload**: stores path(s); uploads via `{prefix}/uploads/store` (+ `uploads/delete`). Storage config (disk/dir/constraints) is signed into an encrypted `uploadToken` and re-validated server-side — the client can't target arbitrary disks. State in `KinetixFileUpload`.
- **Field-specific serialization**: override `toData()`, call `parent::toData()`, then mutate the returned `FormFieldData` (e.g. `$data->inputType`, `$data->isInline`) — mirror `TextInput`.
- **Select Fields**: `options()` accepts array, `Closure`, or a `UnitEnum` class (auto value→label). Rendered by `KinetixSelect` (Reka `SelectRoot`); `Radio` by `KinetixRadioGroup` (Reka), `Toggle` by Reka `SwitchRoot`, `Checkbox` by `KinetixCheckbox` (Reka).
- **Searchable Select → `KinetixCombobox`** (Reka `Combobox`): `Select::searchable()` sets `FormFieldData.isSearchable`; `KinetixFormSchema` then renders `<KinetixCombobox>` instead of `<KinetixSelect>`. Local mode filters `options` client-side (Reka's filter); remote mode = `Select::searchUsing($model,$label,$columns,$value)` which `Crypt::encrypt`s a descriptor into `searchToken` (the column/model can't be user-forged — same guard as table cell-update) and `getFieldOptions` ships only the selected option's label. The combobox debounces (250ms) + lazy-fetches `POST {prefix}/forms/search` (`SearchController`, token-guarded, LIKE over the declared columns, limit 20) and accumulates a `labelMap` so the trigger always shows the selected label. `ignore-filter` is on only in remote mode.

---

## 6. Kinetix Infolists

Read-only, schema-driven record display — the display twin of Forms. State is resolved/formatted server-side; the Vue layer (`KinetixInfolist` → recursive `KinetixInfolistEntries`) is stateless (no watchers/leaks).

```php
use Happones\Kinetix\Infolists\Infolist;
use Happones\Kinetix\Infolists\Components\{Section, TextEntry, IconEntry};

Infolist::make($user)->schema([
    Section::make('Account')->icon('user')->columns(12)->schema([
        TextEntry::make('email')->icon('mail')->copyable()->columnSpan(6),
        TextEntry::make('status')->badge()->color(fn ($s) => $s === 'active' ? 'success' : 'gray'),
        IconEntry::make('is_verified')->boolean(),
        TextEntry::make('created_at')->dateTime(),
    ]),
]);
```

- **Entries**: `TextEntry` (badge/date/dateTime/money/limit/copyable/url/inlineLabel), `IconEntry` (boolean / options/colors maps), `ImageEntry` (circular/square/size/defaultImageUrl), `ColorEntry` (copyable hex). Base `Entry` resolves via `getRawState()` (dot-notation + `state()` + `default()`) → `formatStateUsing()` → type formatting; honours `HasLabel`/`HasColor`/`HasIcon` enum contracts.
- **Layouts**: `Section` (titled card), `Grid`, `Fieldset` (labelled bordered group), `Tabs`/`Tab` (switchable panels; active tab tracked client-side per instance, hidden tabs stripped on serialize).
- **Resource hook**: `Resource::infolist(Infolist $infolist)` parallels `form()`/`table()`.
- **Authorization (v0.91.0)**: `Component` uses the same `HasAuthorization` trait as Forms/Actions — `->visible(bool|Closure)`, `->hidden(bool|Closure)`, `->authorize(string $ability, mixed $subject = null)` (`Gate::allows($ability, $subject ?? $record)`; no subject + no record → defers to visible). Unauthorized entries are dropped from `toData()`/`toArray()`. Tests: `InfolistEntryAuthorizationTest`.

---

## 7. Kinetix Actions, Authorization & Bulk

The fluent `Actions\Action` builder powers notification buttons, table record/toolbar/bulk actions, and page headers.

- **Prebuilt CRUD actions**: `ViewAction`/`EditAction`/`DeleteAction` (record actions; default policy abilities `view`/`update`/`delete`; Delete also `requiresConfirmation()`+danger), `CreateAction` (toolbar; pass `->authorize('create', Model::class)`), `RestoreAction`/`ForceDeleteAction` (SoftDeletes; abilities `restore`/`forceDelete`, visible only when `$record->trashed()`).
- **`->request()` vs `->inertiaVisit()`**: `->inertiaVisit($url,['method'=>'post'])` does a `router.visit()` and REQUIRES the endpoint to return an Inertia response (redirect/render) — a JSON response pops Inertia's error modal. For fire-and-forget JSON endpoints (queue + notify), use **`->request($url,['method'=>'post','toast'=>trans('…')])`** → plain `fetch()` (XSRF token added) + a success toast, no navigation. `executeAction` handles both; bulk `ids`/extraData go in the request body.
- **Page action bars — `KinetixPageHeader` + `KinetixPageFooter`, both content-agnostic (v0.176.0)**: a page's two action bars take ONLY `actions: KinetixAction[]` (plus the header's `heading`/`description`), so anything can sit between them — a table, a form, or a fully custom component. `KinetixPageFooter` props: `actions`, `sticky` (default false; `position: sticky` NOT `fixed`, so the bar stays in layout and never covers the last of the content), `shortcuts` (default **false** — a footer usually repeats actions the header already bound, and two handlers on one chord is a bug); slots `before-actions` (save state / hint) + default. Its row is `flex-col-reverse` below `sm` (last action = primary, on top, full width — a column flex container stretches its children, which is why there is NO `items-center` at that width) and a right-aligned row above, matching the dialog shells' footers. **Both bars render through `KinetixActionBar.vue`** (props `actions`/`shortcuts`/`stack`, slots `before`/`after`) — the ONE implementation of the action row: dropdown groups, `requiresConfirmation()` modal, `->shortcut()` registration, per-button pending via `processingAction`, `viewType: 'link'` vs button, icon position. Add a new action-rendering surface by composing `KinetixActionBar`, never by copying its template. NOTE: `Table::footerActions()` is a DIFFERENT thing — it renders inside the table's own footer card, not at page level. Tests: `KinetixPageBars.spec.ts`.
- **Export/Import actions (prebuilt, Filament-style)**: `ExportAction::make()->exporter(ProductExporter::class)` (uses `->request()` → "Export queued" toast, then a download notification when done) — POSTs the exporter token to the built-in `kinetix.exports.start` endpoint which dispatches the queued export; in `toolbarActions`/`headerActions` it exports the exporter's `query()`, in `bulkActions` it sends the selected `ids` (scope with `query()->when($this->parameter('ids'), …)`). `ImportAction::make()->importer(ProductImporter::class)` — dispatches `kinetix:open-importer` (importer token); mount the global `<KinetixImportModal />` once to show `KinetixImporter` in a dialog. Both are normal Actions (label/icon/color/authorize). Exporter/Importer expose `token()`/`fromToken()`.
- **File actions**: `DownloadAction` (forces a browser download of `->url(...)`; `Action::download()` is the underlying flag) and `PreviewAction` (`->url(...)` opens in the global file-preview lightbox — image/pdf, `->preview('image'|'pdf'|'auto')` / `Action::preview($type)`). Both customizable (`->color()`/`->icon()`/`->label()`). They route the resolved per-row URL via `executeAction` (download = synthetic `<a download>` click; preview = `kinetix:preview` event). Mount `<KinetixFilePreview />` once in the layout (like the notification components) for image-column previews and PreviewActions to work. PDFs render **inline** via `<object type="application/pdf">` + `<iframe>` fallback (never external).
- **Action icons & colors**: all prebuilt actions ship a default icon + color (edit/gray, view/gray, delete=trash/danger, create=plus/primary, restore=rotate-ccw/gray, forceDelete=trash-2/danger, download/gray, preview=eye/gray). Override with `->icon('name')`/`->color('...')`, or **disable the icon with `->icon(null)`**. Icons resolve through the SHARED `@/composables/useKinetixIcons` `resolveIcon()` map (single source for table/dropdown/page-header) — add new lucide names there, not per-component, to avoid "missing icon" drift.
- **Route binding**: `->url(fn ($record) => route('posts.edit', $record))` resolves via Laravel `getRouteKey()`, so custom `getRouteKeyName()` (slug, uuid) is respected — the full model is handed to the closure. The row `id` (`getKey()`/PK) is only used for bulk/cell-update `whereKey`.
- **Confirmation modals**: `requiresConfirmation(bool|string)` + `modalHeading()/modalDescription()/modalIcon()/modalSubmitActionLabel()/modalCancelActionLabel()` → serialized on `ActionData`; rendered by leak-safe `KinetixConfirmModal.vue` (Escape/overlay close, listener torn down on unmount).
- **Authorization (server-side, secure)**: `Action`/`ActionGroup` use the `HasAuthorization` trait — `->authorize(string $ability, $subject = null)` (`Gate::allows`, subject defaults to the record), `->authorize(Closure|bool)`, `->visible()`/`->hidden()`. `toData()` returns **null** when not visible/authorized; `Table` filters those out (definitions + per-row). **Unauthorized actions are NEVER serialized to the client** — don't rely on client-side hiding. Record-action templates with no row defer string-ability checks to the per-row pass. For manual contexts use `Action::toArrayMany([...], $record)`.
- **Action groups**: `ActionGroup::make([Action,...])` → `ActionData` `type:'group'` + nested `actions` (unauthorized children dropped); rendered by `KinetixActionDropdown.vue`.
- **Execution composable**: `@/composables/useKinetixActions` (`executeAction(action, extraData?)` + `useActionConfirmation()`) is shared by table, page header, and dropdown — route new action UIs through it.
- **Page action bars**: `KinetixPageHeader.vue` (title + description + actions row). **Bulk**: see §4.

---

## 8. Kinetix Import / Export

Queue-backed CSV/Excel import (a three-step wizard) + export (download notification). Excel via `phpoffice/phpspreadsheet`; CSV native.

- **Import**: extend `Importer` (`getColumns()` of `ImportColumn`, `$model`, `resolveRecord()` for upsert, `importRow()`, `chunkSize()`/`queue()`). `Importer::guessMapping($headers)` auto-maps headers→columns (normalized, **collision-free**). Endpoints `imports/upload|preview|start` (importer class + stored file are encrypted tokens). `ImportProcessor` (ShouldQueue) maps by header index, validates column `rules()`, chunked transactions, deletes temp file, sends a completion notification. **Template (v0.81.0)**: `Importer` `protected bool $downloadableTemplate = true` + `protected ?string $templateFileName` (default studly class basename `.csv`); accessors `hasDownloadableTemplate()`/`getTemplateFileName()`/`getTemplateHeaders()` (column labels — auto-map on upload). `GET imports/template?importer=token` (`ImportController::template`, streamDownload CSV, 404 when disabled/invalid). `ImportAction::importer()` adds `template` (filename|null) to the `open-importer` dispatch detail; `KinetixImportModal` forwards it as the `template` prop of `KinetixImporter`, which renders the download `<a>` under the dropzone. i18n `download_template`. Tests in `ImportStartTest` + `KinetixImporter.spec.ts`. **Tenancy (v0.69.0)**: `Importer::context(Request $request): array` is captured by `ImportController::start()` at dispatch, serialized as the job's `$context`, and restored via `$importer->withContext()` before any row — read `$this->context`/`getContext()` inside `importRow()`/`resolveRecord()`. NEVER infer the tenant in the worker (`Team::first()` = cross-tenant leak). UI: the wizard, below.
- **Bounded reads — the scalability contract (REQUIRED, v0.174.0)**: nothing in the import path may scale with the file (a 1M-row upload is a supported case). `FileReader` is the single place that reads a file and it is bounded three ways: `read($path, $options, $limit)` **stops at `$limit`** (preview = `previewRows` rows, so previewing is O(limit) not O(file)); `stream($path, $options)` is a **Generator** of data rows and is what `ImportProcessor` consumes, so the job holds one `chunkSize()` chunk and never the file; `countRows()` counts WITHOUT parsing (CSV = `substr_count` over 1 MB `fread` blocks; spreadsheet = `listWorksheetInfo()['totalRows']`, zero cells loaded) and is documented as a cheap label, not an exact contract. `headers($path, $options)` reads one record. Spreadsheets have no streaming reader, so they are read in **windows** of `kinetix.imports.spreadsheet_chunk_size` rows via `RowWindowFilter` (`IReadFilter`) + `setLoadSheetsOnly()`, re-opening the file per window — **first worksheet only** (deterministic; previously `getActiveSheet()`). `ImportProcessor` writes failed rows to the downloadable CSV **as they fail** (`openFailureLog`/`logFailedRow`/`publishFailureLog`) instead of collecting them. **NEVER call `FileReader::read()` without a limit on a user file, and never `array_chunk` rows you collected yourself** — that is the exact bug this replaced (`handle()` used to `read()` the whole file into an array).
- **Import dialog settings (v0.174.0)**: `config('kinetix.imports')` — `max_upload_size` (KB, enforced on the upload endpoint), `preview`, `preview_rows`, `preview_columns` (0 = no cap), `layout`, `fullscreen_threshold`, `spreadsheet_chunk_size` — each overridable per importer via `protected ?bool $preview` / `?int $previewRows` / `?int $previewColumns` / `?string $layout` / `?int $fullscreenThreshold` / `?int $maxUploadSize`, resolved by `hasPreview()`/`getPreviewRows()`/`getPreviewColumns()`/`getLayout()`(unknown → `auto`)/`getFullscreenThreshold()`/`getMaxUploadSize()` and serialized by `settings(): ImportSettingsData`. The settings ride BOTH the `open-importer` dispatch detail (so the shell sizes itself before a file exists) and every `ImportPreviewData`. `ImportController::upload()` resolves + authorizes the importer BEFORE validating the file, so the ceiling can come from the importer and an unauthorized caller never stores an upload.
- **`Importer::isExactMatch($headers, $mapping)` (v0.174.0)**: true when every target column found a header AND every non-blank header was claimed — always true for a file filled in from the downloadable template, and the wizard then **skips the mapping step**. It deliberately fails on an unclaimed source column (that data would be silently dropped); the mapping step names those columns instead.
- **The wizard (v0.174.0)**: `KinetixImporter.vue` is an orchestrator over `composables/useKinetixImporter.ts` (state machine: `file` → `mapping` → `review`) plus `components/Importer/*` — `ImporterSteps` (`<ol>` + `aria-current="step"`, completed steps are buttons), `ImporterDropzone` (drop target that IS a real file input), `ImporterOptions` (parse options **collapsed by default**, summary line while folded, emits an `update` patch — never mutates the prop), `ImporterMapping` (searchable/filterable list, `KinetixLabel` per select, progress counter, names unclaimed source columns), `ImporterPreview` (row cap from the server + column cap with a show-all toggle, `overflow-x-auto` on ITS OWN container, `<caption>` + `scope` on every header). **Why a wizard**: a single panel held the options, one select per column and a full-width preview at once, so a 20+ column file grew the dialog past the viewport and stranded its own actions.
- **`surface` decides who scrolls (REQUIRED when embedding)**: `inline` (the page — the default, for a page-level wizard), `modal` (the wizard's own ScrollArea, capped `max-h-[min(55vh,32rem)]`), `fullscreen` (its ScrollArea fills the panel), `sheet` (none — `KinetixSheet` already scrolls its body, so adding one nests scrollers).
- **Dialog escalation (v0.174.0)**: `KinetixImportModal` picks the shell. Under `layout: 'auto'` it promotes the **same** `KinetixModal` to the new `fullscreen` prop past `fullscreenThreshold` source columns (the wizard emits `update:columns`) — same component, so it is RESIZED, never remounted, and the user's mapping survives. `'sheet'` is an explicit per-importer opt-in only, because swapping shells mid-flow unmounts the wizard and loses the file. `KinetixModal`'s `fullscreen` = `h-[calc(100dvh-2rem)]` + the `scrollBody` grid rows + `min-h-0` on the body (so a child can fill it); it does not change any existing modal. Tests: `ImportScalabilityTest`, `ImportPreviewTest`, `KinetixImporter.spec.ts`, `KinetixImporterSurfaces.spec.ts`.
- **`KinetixModal` `contentScroll` (v0.261.0)**: header + footer pinned like `scrollBody`, but the body is a `min-h-0 flex flex-col` (no ScrollArea) so the content owns its scroller — use it when fixed controls sit above a scrolling table with sticky headers. A form in it submits from the `#footer` slot via `<KinetixButton type="submit" :form="formId">` (`useId()`). Reference: `Roles/KinetixRoleEditorModal.vue` (tri-state bulk checkboxes per row/column/group/all + module filter). Tests: `KinetixModalShell.spec.ts`, `KinetixRoleEditorModal.spec.ts`.
- **Export**: extend `Exporter` (`getColumns()` of `ExportColumn`, `$model`/`query()`, `format()` csv|xlsx|**pdf**, `chunkSize()`, `export(?Model $recipient)`). `ExportProcessor` (ShouldQueue) streams via `FileWriter` (format flows straight to the `.$format` file extension + download name), then sends an **"Export ready" notification with a signed Download action**; `kinetix.exports.download` (token-guarded, no team prefix).
- **PDF export** (v0.45.0): `format()` → `'pdf'`. `FileWriter` buffers rows then `writePdf()` builds a landscape-A4 HTML table (first row = header, `htmlspecialchars`'d, zebra striping) and renders via **`dompdf/dompdf`** — an **optional** dep (`suggest` + `require-dev` here): `class_exists(\Dompdf\Dompdf::class)` else throws a RuntimeException with an install hint. No bundled runtime dep for csv/xlsx. Test `PdfExportTest` asserts the output starts with `%PDF-`.
- **Generators**: `kinetix:make-importer`, `kinetix:make-exporter`. Docs: [docs/import-export.md].

---

## 8b. Kinetix Icons

Every icon is declared from PHP by NAME and resolved by one shared frontend map
(`composables/useKinetixIcons`). Docs: [docs/icons.md]; boost skill:
`kinetix-icons`.

- **`resolveIcon(name)`** → the registered map first, then the shipped `ICONS`, then `null`. Case-insensitive. Warns ONCE per unknown non-empty name in dev builds (`import.meta.env.DEV`), naming `registerIcons` as the fix.
- **`registerIcons({ 'name': Component })`** (v0.175.0) — the host's extension point, called once from ITS `app.ts` (a file Kinetix never publishes, so `--force` can't drop it). Registrations OVERRIDE shipped names, which makes this the supported way to swap an icon as well. Components, not strings, so the host's bundler still tree-shakes — the reason there is no `kinetix.icons` config block. `registeredIconNames()` lists everything resolvable, sorted, for a host parity test.
- **`isIconOnlyAction(action)`** — the predicate three call sites must agree on (button size variant, `title`/`aria-label`, label `v-if`). False when the icon does not resolve, so an `->iconButton()` degrades to a normal labelled button instead of painting nothing. Used by `KinetixTable`, `KinetixDataTable` and `useKinetixCalendarEventDetails`.
- **The shipped map covers generic product vocabulary** — CRUD/table chrome, status, people & org, commerce (`store`/`printer`/`receipt`/`truck`/`banknote`/`hand-coins`/`shopping-basket`), data & docs, trades. App-specific names are the host's to register; new GENERIC names belong in `ICONS`.
- **`kinetix:doctor`** names this hatch specifically when `useKinetixIcons.ts` shows local edits (`DoctorCommand::DRIFT_HATCHES`) — generic "use a wrapper, a slot, or config" advice was wrong for a file whose only pre-0.175 escape was a patch.
- Tests: `useKinetixIcons.spec.ts`, `KinetixActionIconFallback.spec.ts`, `DoctorCommandTest`.

---

## 8c. Kinetix Custom Pages

Chrome for a NON-resource screen, declared in PHP. Docs: [docs/pages.md]; boost
skill: `kinetix-pages`. Added v0.177.0.

- **`Happones\Kinetix\Pages\Page`** (note: NOT `KinetixPage` — package classes are unprefixed, like `Table`/`Form`/`Infolist`/`Action`). Declares heading, description, `headerActions`, `footerActions`, `record`, `stickyFooter` → `PageData` (`#[TypeScript]`), `Arrayable` + `JsonSerializable`. Subclass hooks `buildHeaderActions()`/`buildFooterActions()` run in the constructor, mirroring `Table::buildFooterActions()`. `::make($heading)` uses `??=` so a subclass's declared `$heading` WINS over the constructor argument, while the fluent `->heading()` always wins.
- **It declares CHROME ONLY** — nothing about the body. That is the whole design: the actions come from the server (authorization, routes, translations) and the content stays arbitrary Vue.
- **Authorization at serialization**: `serializeActions()` drops anything whose `Action::toData($record)` is null, so an unauthorized or hidden action never reaches the browser. `->record()` feeds that call, which is what makes `->url(fn ($record) => …)` and `->authorize()` work.
- **`KinetixPageShell.vue`** renders `KinetixPageHeader` + default slot + `KinetixPageFooter` from one `page` prop; each bar is omitted when it has nothing to show (`alwaysFooter` forces the footer for a slot-only footer). Slots `header-before-actions`/`header-actions`/`footer-before-actions`/`footer-actions` forward to the bars. It is SUGAR over composing the two bars by hand — keep both paths working.
- **`kinetix:make-page`** (`MakePageCommand`, registered in the provider) writes the page class + a single-action controller + the Vue page, prints the route line, and normalizes the `Page` suffix (`InventoryPage` → `InventoryPage`, not `InventoryPagePage`). Options `--sticky-footer`, `--no-controller`, `--no-view`, `--force`. It appends a trailing newline to every generated file so the scaffold passes the HOST's Pint/ESLint on first run — the older generators do not, and `MakePageCommandTest` pins it along with `php -l` on the generated PHP.
- Tests: `PageTest`, `MakePageCommandTest`, `KinetixPageShell.spec.ts`.

---

## 9. Kinetix Relation Managers

Manage a parent record's related records on its edit/show page; a thin composition over `Table`.

```php
use Happones\Kinetix\Resources\RelationManager;
use Happones\Kinetix\Tables\Table;
use Happones\Kinetix\Tables\Columns\TextColumn;

class PostsRelationManager extends RelationManager
{
    protected static string $relationship = 'posts';
    public function table(Table $table): Table
    {
        return $table->columns([TextColumn::make('title')->searchable()]);
    }
}
// Page: ['relations' => [PostsRelationManager::make($user)->toArray()]] → <KinetixRelationManager :manager="r" />
```

- Scoping: `getRelationshipQuery()` = `$parent->{relationship}()->getQuery()` (parent FK constraints auto-applied). The table is given `queryPrefix("{relationship}_")`. CRUD via ordinary `Action`s pointing at your routes. `Resource::relationManagers(): array` lists the managers. **Per-page visibility**: `RelationManager::$visibleOn = ['edit','view']` (default both) + overridable static `isVisibleOn($page)` (for per-record logic, the `canViewForRecord` analogue); `Resource::relationManagersFor($page)` returns only the managers visible on that page — build each edit/view page's list with it, not raw `relationManagers()`. Serializes to `RelationManagerData {title, relationship, table}`; rendered by `KinetixRelationManager.vue`.

---

## 10. Kinetix Billing (optional, Cashier + Stripe)

Optional module wrapping Laravel Cashier. **Off by default** (`kinetix.billing.enabled`); Cashier is a *suggested* dep — guard every Cashier call (`method_exists`), since the `Billable`/`HasPlan` traits live on the host's configurable billable.

```php
use Happones\Kinetix\Billing\Plan;
use Happones\Kinetix\Billing\BillingManager;

$user->canUseFeature('capabilities.api');                 // HasPlan on the billable; dot-path features
BillingManager::for($user)->subscribe('pro', $pm, 'monthly'); // free=downgrade, paid=swap/create
Route::post('/x', ...)->middleware('plan.feature:capabilities.api');
```

- `Plan` (dot-path JSON `features`: `canUseFeature`/`hasReachedLimit`(null=unlimited)/`priceFor`/`stripePriceId`/`isFree`). `BillingManager` = Cashier orchestration; `BillingController`+`BillingRoutes::register()` = zero-config endpoints. `PlanFeatureMiddleware` = `plan.feature:dotpath`.
- **Metered usage (v0.90.0)**: `BillingManager::usage(): array<UsageMetricData>` — hybrid-detected (`method_exists`, optional `Billing\Contracts\ProvidesUsageMetrics`) `$billable->meteredUsage(?Plan $plan): array<UsageMetric>`. `UsageMetric::make($key)->label()->used()->unit()->limit()->color(string|Closure)` fluent VO (mirrors `Stat`/`PdfField`). `UsageMetricData::fromMetric($metric, $plan)` resolves: limit = explicit `limit()` else `$plan->featureValue("usage.{$key}")` (null either side = unlimited); percent capped 0–100; `overLimit` = `used >= limit`; color = closure `(float $percent, bool $overLimit): string` → else explicit string → else thresholds (`<80` primary, `80–99` warning, `>=100` danger); `display` = locale-aware `NumberFormatter::DECIMAL` "used[ / limit][ unit]". `BillingManager::reportUsage(int $quantity=1, ?string $priceId=null)` = guarded Cashier `SubscriptionItem::reportUsage()`/`reportUsageFor()` write-side companion. Wired into `BillingController::index()` as the `usage` prop. Vue `KinetixUsageMeters` (`metrics` prop; renders NOTHING when empty — safe to always mount) — bar per metric via shared `statusFillClass()`/`statusTextClass()` (`useStatusColor.ts`; also used by `KinetixProgressWidget`, don't reintroduce a local FILL map). Tests `BillingUsageTest`, `KinetixUsageMeters.spec.ts`.
- Vue (token-only; UI labels via `t('kinetix.billing_*')`, data via props): `KinetixPricingTable`/`KinetixPlanCard` (capability rows from a `featureLabels` dot-path map — never hardcode app keys), `KinetixPaymentMethods`, `KinetixSubscriptionStatus`, `KinetixInvoicesTable`, `KinetixUsageMeters`. `useKinetixBilling(endpoints)` = Inertia visits; `useKinetixStripe` = Stripe Elements styled from shadcn tokens resolved to `rgb()`, re-themed on `<html>` toggle, leak-safe teardown (verify light+dark). ALL Kinetix Vue components use vue-i18n `t('kinetix.*')` for fixed UI text (no English-default label props) — keys live in `resources/lang/*/kinetix.php` (en/es/fr/pt/zh/ja/ru), tests inject the shared `__tests__/i18n.ts` plugin.
- **Plan-lock UI (v0.167.0) — REQUIRED shared vocabulary for "this needs a better plan"**: never hand-roll a padlock/upsell block. `<KinetixPlanLock>` owns every presentation via `variant`: `card` (dashed lock card replacing the content), `overlay` (content stays visible, `opacity-40` + optional `blur-[2px]`, `aria-hidden` + `inert`, lock panel centred over it), `banner` (row strip), `badge` (content dimmed + padlock appended, `@click.capture` swallows the click and opens the dialog). Copy props `featureName`/`title`/`description`/`ctaLabel`/`badgeLabel`, behaviour props `modal`/`blur`/`upgradeUrl`; app-wide defaults from `kinetix.billing.lock` (`variant`/`modal`/`blur`/`badge_label`) shared as `kinetix_billing.lock` — per-instance props win. NO gating prop = unconditional upsell; `#locked` slot gets `{ remaining, open }`. Gating logic lives ONCE in `useKinetixPlanAccess()` (`useKinetixPlan.ts`) — `<KinetixPlanFeature>`, `<KinetixPlanLock>` and (through the lock) `<KinetixPlanGate>` all route through it, so a new gate composes these instead of re-deriving `canUseFeature`/`hasReachedLimit`. Sub-parts `components/Billing/PlanLockPanel|PlanLockCta.vue` (the CTA renders NOTHING without an upgrade URL — no dead-end buttons); `<KinetixUpgradeModal>` (on `KinetixModal`) is the shared upsell dialog and is also usable standalone via `v-model:open`. Keys `plan_locked_*`/`plan_upgrade_*` ×7 locales. Tests `KinetixPlanLock.spec.ts`, `BillingSharedPlanTest`.
- **Blank is not an id (REQUIRED wherever a Stripe identifier is read, v0.168.1)**: use `filled()`/`blank()`, never `!== null`. `''` is what a form default / import / `fill()` leaves in a column and forwarding it produces an opaque Stripe error far from the cause. `BillingManager::hasStripeCustomer()` is stricter than Cashier's `hasStripeId()` (plain null check); `ensureStripeCustomer()` NULLS a blank `stripe_id` before creating, else Cashier throws `CustomerAlreadyCreated` and the billable is stuck forever. Blank `payment_method` = none given (`subscribe()` normalizes it, `addPaymentMethod('')` throws); blank plan price = no price for that cycle (`Plan::stripePriceId()` returns null); blank subscription price NEVER matches a plan in `HasPlan::currentPlan()` — plans seeded with `''` price columns would all match and grant the wrong features (a gating bug, not just ergonomics). Tests: `BillingManagerTest` blank-string section, `HasPlanTest::test_a_blank_subscription_price_never_matches_a_plan`.
- **No-card trial on the page**: `kinetixBillingTrial.ts` owns which plans start a trial and whether a card is needed; the card, `KinetixTrialNotice` and the scaffold read it from there, never from `trialDays` alone. It must agree with `BillingManager::startsGenericTrial()`. `showPlanTrials` is false once a generic trial is used.
- Scaffold: `php artisan kinetix:make-billing --seeder` (now also wires `usage` prop + `<KinetixUsageMeters>` in the scaffolded page). Full guide: `docs/billing.md`.

---

## Team scoping (v0.82.0)

`Support\KinetixTeams::enabledFor('module')` resolves each module's `kinetix.{module}.teams` with tri-state inheritance: `null` (default) → inherit global `kinetix.teams`; explicit `true`/`false` wins. ALWAYS use the helper (never `config('kinetix.x.teams', false)`) for data scoping in modules; the global flag alone still drives route prefixing (`{current_team}/`). Modules covered: permissions, membership, settings, webhooks, onboarding, wizards, features, activity, billing. Tests `KinetixTeamsTest`.

**`{current_team}` resolution (v0.83.0)**: the segment is the team's ROUTE key (host may use slugs/uuids) — NEVER store it as team_id. Use `KinetixTeams::currentTeamKey($request?)`: bound Model → getKey(); scalar → resolved through the user's teams relation (`kinetix.team_switcher.teams_relation`) by `getRouteKeyName()` with `abort(404)` when not a member (membership enforcement built in); no relation on the user → raw segment passthrough (legacy id-routed hosts, membership on the host). Falls back to `auth()->user()` outside HTTP and to `currentTeam->getKey()` without a segment. Consumers: SavedViewController/TagController/MembershipController `teamId()`, `PresenceManager::channelName()`. URL building (route prefix share, Actions, Resources) keeps the RAW segment / `getRouteKey()` — URLs want route keys, scoping wants primary keys. Tests `TeamRouteKeyTest`.

## 11. Kinetix Permissions (optional, Spatie Laravel Permission)

Feature-scoped roles and permissions integrated with `spatie/laravel-permission`. Enforcement flows through Laravel's Gate; this system adds sync commands, super-admin bypasses, and multi-tenant bridging.

- **Registry**: Central registry `PermissionRegistry` maps features and resource classes. Register resources via `KinetixPermissions::resource(...)` or features via `KinetixPermissions::feature('name')`.
- **Resource Integration**: Define `permissionFeature()` on the resource to auto-register standard CRUD abilities (`viewAny`/`view`/`create`/`update`/`delete`), and override `registerPermissions(PermissionRegistry $registry)` for custom abilities.
- **Sync Command**: `php artisan kinetix:permissions:sync` (with `--prune`) synchronizes the registry to Spatie database tables.
- **Middleware**: `SetPermissionsTeam` maps the active `currentTeam` of the user to Spatie's active team id configuration under `kinetix.permissions.teams`. Kinetix applies it to its OWN routes only — the host must append `kinetix.permissions.team` to its `web` group for team context in app routes. **Four steps for teams** (v0.69.0): kinetix flag + spatie `permission.teams=true` (mismatch → boot `Log::warning`) + hybrid migration (`--tag=kinetix-permission-team-migrations`: nullable `team_id` OUTSIDE the pivot PK, unique index instead — enables global/teamless assignments, unlike spatie's stock stub) + host middleware.
- **Super-Admin Bypass**: `Gate::before` → `KinetixServiceProvider::isSuperAdmin()`: checks `hasRole()` in the current team AND (when `permission.teams` on) re-checks with the registrar team id swapped to NULL (`unsetRelation('roles')` around both swaps) so a **teamless** assignment is platform-wide; a team-scoped super-admin bypasses only inside its team. Tests: `PermissionTeamsTest`, `PermissionTeamsWarningTest`.
- **`KinetixRoleMatrix` (v0.84.0)**: role cards (ShieldCheck + `usersCount` badge from `withCount('users')` on the roles endpoint / `RoleData.usersCount`) + reka Dialog editor with a features×abilities table — columns = union of ability keys canonically ordered (`viewAny…forceDelete`, customs appended), em-dash when a feature lacks the ability, module-name click toggles the row. Reuses `useKinetixRoles` (same endpoints/gating/team prefix). i18n `role_members`/`role_permissions_count`/`role_matrix_hint`/`role_matrix_module`. Alternative to `KinetixRoleManager` (grouped checkboxes). Tests: `KinetixRoleMatrix.spec.ts` (reka portal → `attachTo: document.body` + query `document.body`), `test_roles_index_includes_the_member_count`.
- **Sync in deploy/tests**: `kinetix:permissions:sync` after migrations on deploy and in test `beforeEach`/`setUp` — empty `permissions` table = roles that "work" with no permissions.
- **`HasTeams` × `HasRoles` trait collision**: spatie v8 (Laravel 13) ships a `teams()` on `HasRoles`; so does the starter-kit `HasTeams` — using both on the host `User` fatals at boot (`...HasTeams::teams ... collision with ...HasRoles::teams`). The starter-kit `teams()` (real membership; `HasTeams` + the app call it) must win; spatie's is a convenience relation it never calls internally (scoping uses `getPermissionsTeamId()`). Fix with trait conflict resolution — `insteadof` alone is enough: `use HasRoles, HasTeams { HasTeams::teams insteadof HasRoles; }` (optionally `HasRoles::teams as roleTeams;`). Safe because Kinetix bridges team scope via `currentTeam` + `PermissionRegistrar` (`SetPermissionsTeam`), never `$user->teams()`. Documented in `docs/permissions.md` §4.

---

## 12. Kinetix Membership (optional, admin-provisioned onboarding)

Admin-provisioned membership — an **alternative** to the starter-kit's self-serve team invitations. An admin adds an email + role; the person activates by setting a password via a single-use signed link. No personal team is created and the role is a dynamic Kinetix role drawn from a curated allow-list. **Off by default** (`kinetix.membership.enabled`).

- **Provisions table**: `kinetix_member_provisions` (Kinetix's own directory: `team_id` nullable, `email`, `name`, `role`, `invited_by`, `user_id`, `status` pending|active|revoked, `expires_at`/`activated_at`). NO foreign-key constraints — the host's `teams`/`users` schema is unknown. The host `User` is created only on activation (no orphaned, password-less accounts). Migration publishes under `--tag=kinetix-membership-migrations`.
- **Abilities**: registers a `members` feature (`viewAny`/`provision`/`update`/`revoke`) with `PermissionRegistry` when enabled, so it shows in the matrix + sync. Management endpoints (`MembershipController`) are team-aware and gated via `Gate::authorize('members.*')` exactly like `roles.manage`; ids resolved by route-param NAME (the `{current_team}` prefix would shift positional args).
- **Allow-list = the security boundary**: `membership.assignable_roles` (default `null` = the Roles screen's roles, since v0.262.0) is the ONLY set a provisioner may assign — `assertAssignable()` rejects anything else with 422, enforced at provision AND re-checked at activation (config could change between the two). This is what guarantees "added members never become admin". The role dropdown is driven by the same list (returned from the `index` endpoint).
- **Activation**: `URL::temporarySignedRoute('kinetix.membership.activate.show', …)` — no bespoke token column; validity = the signature plus the provision still being `pending`/unexpired (else 410). GET + POST share the same path so one signed URL covers both (the form posts back to itself). On success: create `user_model`, run optional `attach_member` callback, `assignRole` inside `withTeam()` (pins spatie's team id to the provision's team, then restores), mark `active`, `Auth::login`.
- **Host decoupling**: Kinetix NEVER touches the host's team pivot. `attach_member`/`detach_member` config callables (`fn ($user, MemberProvision $provision) => void`) let the host (de)attach its own membership row; the `index`/`revoke`/role-change all operate on the provisions table + spatie roles only.
- **Notification**: `MemberActivationNotification` (ShouldQueue, mail) sends the signed link; subject/body via `__('kinetix.member_activation_*')`.
- **Vue (published, token-only, vue-i18n)**: `KinetixMemberList` (drop-in directory: embeds the form + lists members with status badge, role `<select>`, resend/revoke), `KinetixMemberProvisioner` (presentational form — props `assignableRoles`, emits `submit`), `KinetixMemberActivation` (public set-password page — props `email`/`action`, Inertia `useForm` posts to the signed `action`). Composable `useKinetixMembers` (`load`/`provision`/`resend`/`updateRole`/`revoke` + reactive `provisions`/`assignableRoles`). Type `KinetixMemberProvision`; keys `member_*`/`activation_*` in all four langs. Render the activation page via `config('kinetix.membership.activation_view')` (default `Kinetix/MemberActivation`).
- **Role source + owner rule (v0.262.0)**: `assignable_roles` default is now `null` = follow the Roles screen (`AssignableRoles::names($teamId)` when `permissions.enabled`, else `['editor','viewer']`). `MembershipController::assignableRoles()` ALWAYS strips `SuperAdmin::protectedRoles()` (super-admin = the team owner's, never a member's) whatever the source. Entries may be `['name','label','description']` (`roleCatalog()`), so roles can come from the app's own logic; `membership.assign_role` (`[Class,'method']`, `($user, ?$to, ?$from, $provision)`) replaces spatie for every role write through `KinetixMembership::syncRole()` — never call `assignRole`/`removeRole` for members directly. Index also returns `roles` (label/description/permissions/global — counts only for spatie rows and only when `assign_role` is null), `identifier_field`, `reserved_roles`, `can` (members.* via `Gate::allows`); provisions carry `invitedAt`. UI: `KinetixMemberList` hides actions per `can`, keeps a non-assignable current role listed+locked (`disabledKeys`), shows the one-time `credential` in a dialog, lays rows out with container queries (`@container`/`@3xl:`); `KinetixMemberProvisioner` posts under `identifierField` (was hard-coded `email`). Doctor `checkAssignableRoles()`. Tests: `MembershipRoleCatalogTest`, `DoctorCommandTest`, `KinetixMemberList.spec.ts`, `KinetixMemberProvisioner.spec.ts`.
- Full guide: `docs/membership.md`.

---

## 13. Kinetix Settings (optional, database-backed config)

A class-based settings panel built on the Forms engine. **Off by default** (`kinetix.settings.enabled`). The first roadmap module (v0.5.0) — foundational and zero-dependency.

- **Store**: `kinetix_settings` table (`team_id` nullable = global, `key`, `value` TEXT JSON, `encrypted` bool, `unique(team_id, key)`). Migration publishes under `--tag=kinetix-settings-migrations`. Read/write only through `SettingsManager` / the `KinetixSettings` facade — not the `Setting` model directly.
- **Manager** (`SettingsManager`, singleton): `get/set/forget/all`, scoped by `currentTeam` when `settings.teams` on (null = global), values JSON-encoded (type preserved), `encrypted: true` → `Crypt::encryptString`. A whole scope is loaded once and cached (`Cache::rememberForever`, key `kinetix.settings:{scope}`) + an in-request memo; **cache + memo are flushed on every write** — keep that invariant.
- **`SettingsPage`** (abstract): subclass + `schema()` returns Form components; each field persists under `{group}.{field}` (group = kebab class basename minus `SettingsPage`). `save($input)` runs the field set through the **Form** (`validate()` then `getState()`) and persists; `encrypted()` lists field names to encrypt. `toArray()` = `{key,title,icon,form}` (form filled with current values). Pages registered via `KinetixSettings::pages([...])` or `config('kinetix.settings.pages')`, resolved by `SettingsRegistry::find(key)`.
- **Controller/routes** (`SettingsController`, gated `settings.manage`): `index`/`show` render `config('kinetix.settings.view')` (default `Kinetix/Settings`); `update` validates+saves and returns JSON. Team-aware prefix; ids resolved by route-param NAME. The `settings` permission feature auto-registers when the module is enabled.
- **Vue (published)**: `KinetixSettingsForm` (reuses `<KinetixForm>` + own v4 submit button, posts via the composable), `useKinetixSettings` (`save(pageKey, values)` + `saving`), type `KinetixSettingsPageData`, i18n `settings_saved`. Generator: `kinetix:make-settings-page`.
- Full guide: `docs/settings.md`. Strategy/sequence for the SaaS modules: `ROADMAP.md`.

---

## 14. Kinetix Activity (optional, audit trail + event spine)

Native, team-scoped audit log and the event spine later modules consume. **Off by default** (`kinetix.activity.enabled`). Roadmap v0.6.0.

- **Store**: `kinetix_activity` table (`team_id` nullable = global, `log_name`, `event`, `description`, polymorphic `subject_*` + `causer_*`, `properties` JSON `{old, attributes}` diff). Indexed on `(subject_type, subject_id)`, `(causer_type, causer_id)`, `team_id`, `created_at`. Migration tag `--tag=kinetix-activity-migrations`.
- **Recorder** (`ActivityLogger`, singleton; facade `KinetixActivity`): `log($event, ?$subject, $properties, ?$causer, ?$description, $logName)` (causer defaults to `auth()->user()`), `query($filters)` (paginated, team-scoped, eager-loads `causer` → no N+1), `prune($days)`. `KinetixActivity::for($subject)` = paginated entries for one record. Every `log()` dispatches **`ActivityLogged`** (the spine — Impersonation/Webhooks hook here).
- **Model trait** `LogsKinetixActivity`: boots created/updated/deleted observers; updates capture `getChanges()` (new) vs `getOriginal()` (old) minus `kinetixActivityIgnored()` (defaults: timestamps/password/remember_token). No-ops when disabled. (It's a host-applied trait → `trait.unused` is ignored in `phpstan.neon`, like `HasPlan`.)
- **Controller/route**: `GET {prefix}/activity` (team-aware, gated `activity.view`, auto-registers the `activity` permission feature). Returns `{data: ActivityData[], pagination}`. Command `kinetix:activity:prune {--days=}` (schedule it; retention via `kinetix.activity.retention_days`).
- **Vue (published)**: `KinetixActivityLog` (self-loading timeline; props `subject-type`/`subject-id`/`event`; "load more" pagination; **localized descriptions** composed from i18n `activity_event_*` + `activity_by`/`activity_system` so "Created by X" / "Actualizado por X" translate; skeleton on first load), `useKinetixActivity` (`load(params)`), types `KinetixActivityEntry` / `KinetixActivityResponse`. Per-feature use = drop it on a Resource's View/Show page scoped to the record; global use = no subject.
- **Causer name**: resolved in `ActivityData::fromModel` (accepts a generic `Model`, normalizes `properties` whether it's an array or a Collection) via `causer->getAttribute('name')` — tolerates a model with no `name` and deleted causers. This is what makes the DTO driver-agnostic.
- **Driver** (`ActivityLogger::usesSpatie()`): `config('kinetix.activity.driver')` — `auto` (default) uses `spatie/laravel-activitylog` when `ActivitylogServiceProvider` exists, else native; `spatie`/`native` force it. `logViaSpatie` uses the `activity()` builder and carries the team in `properties.team_id` (no spatie schema change); `queryViaSpatie` reads spatie's `activity_model` filtering on `properties->team_id`; `prune` delegates to `activitylog:clean` under spatie. The `LogsKinetixActivity` trait computes the `{old, attributes}` diff before the driver, so the diff is identical either way. `ActivityLogged` carries a base `Model` (native or spatie). spatie is a dev dep + `suggest`; tests pin the driver (`ActivityTest` → native, `ActivitySpatieDriverTest` → spatie). **Spatie is preferred when present — don't reimplement audit logic; the native store is the zero-dependency fallback.**
- Full guide: `docs/activity.md`.

---

## 15. Kinetix Impersonation (optional, "log in as user")

Admin impersonation, audited via the Activity spine. **Off by default** (`kinetix.impersonation.enabled`). Roadmap v0.7.0. No migration — state lives in the session.

- **Manager** (`ImpersonationManager`, singleton; facade `KinetixImpersonation`): `start($target)` stores `auth()->id()` in `session('kinetix_impersonator_id')` then `auth()->login($target)`; `stop()` retrieves the original via `auth()->getProvider()->retrieveById()` and logs back in; `isImpersonating()`/`impersonatorId()`. Target resolved by id through the auth provider → no User model reference.
- **Escalation guard** `canImpersonate($impersonator, $target)`: false for self; honors a `can_impersonate` closure; otherwise the built-in rule blocks impersonating a `super_admin_role` holder unless the impersonator is one too. The `users.impersonate` ability (auto-registered when enabled) governs WHO may impersonate — the controller authorizes it; the guard only prevents the catastrophic case. Document that finer rules go in the closure.
- **Controller/routes**: `POST {prefix}/impersonate/{user}` (start, gated `users.impersonate`), `DELETE {prefix}/impersonate` (leave — open, the impersonated user must be able to exit; `leave` route registered BEFORE `{user}` so it isn't captured). Team-aware prefix.
- **Sensitive-route protection**: `DenyWhileImpersonating` middleware, aliased `kinetix.impersonation.protect` (aliased always, even when the feature is off). 403s while impersonating — host applies it to password/email/2FA/billing/account-deletion routes.
- **Audit**: `start`/`stop` call `KinetixActivity::log('impersonate.start|stop', ...)` (causer = the admin), guarded by `config('kinetix.activity.enabled')` so it's safe when Activity is off.
- **Inertia prop** `kinetix_impersonation` (`{active, user:{id,name}}`) shared in `shareInertiaData()` only when enabled + impersonating.
- **Vue (published)**: `KinetixImpersonationBanner` (renders only when active; "Return to your account" → `router.delete` the leave route), `useKinetixImpersonation` (`active`/`impersonatedName`/`leave`), type `KinetixImpersonationState`, i18n `impersonate`/`impersonating`/`impersonation_leave`. `ImpersonateAction` (prebuilt Action, icon `user`, `authorize('users.impersonate')`, `inertiaVisit(post)`).
- Full guide: `docs/impersonation.md`.

---

## 16. Kinetix Feature Flags (optional, pennant bridge / native)

Gradual rollout + plan-gating. **Off by default** (`kinetix.features.enabled`). Roadmap v0.8.0. No Kinetix migration.

- **Manager** (`FeatureManager`, singleton; facade `KinetixFeatures`): `define($name, Closure|bool)`, `active($name, $scope=null)`, `inactive()`, `all($scope=null): array<string,bool>`. `usesPennant()`: `config('kinetix.features.driver')` — `auto` (default) = `class_exists(Laravel\Pennant\Feature)`, else native; `pennant`/`native` force it. Pennant path forwards to `Feature::define` / `Feature::for($scope)->active()/all()`; native evaluates the stored closures/bools each request. `defaultScope()` = the team (when `features.teams`) else the auth user. `all()` casts pennant's (possibly rich) values to bool.
- **Definitions are code, not config** — host calls `KinetixFeatures::define()` in a provider's boot. A resolver is `fn ($scope) => bool` and can defer to anything, incl. Billing `$user->canUseFeature(...)` (plan-gating is just a flag whose resolver asks Billing — no separate mechanism).
- **Middleware** `EnsureFeature` aliased `kinetix.feature` (always aliased): `kinetix.feature:flag` **404s** when inactive (route "doesn't exist" for users without it).
- **Inertia prop** `kinetix_features` (resolved `name=>bool` map) shared when enabled — resolves on EVERY response, incl. guests. **Guest safety**: `active()`/`all()` are null-scope-safe — a resolver that throws for a `null` scope (e.g. `fn($user)=>$user->isAdmin()` for a logged-out visitor) resolves **inactive** instead of 500ing; `all()` resolves per-flag so one bad resolver can't break the set. Authenticated-scope errors still surface (`resolve()` is the un-guarded inner; `active()` wraps it only when scope is null).
- **Vue (published)**: `useKinetixFeature` (`active`/`inactive`/`flags`, reactive), `KinetixFeature` gate component (`flag` prop + `#denied` slot, mirrors `<KinetixCan>`). No new i18n. `kinetix_features?: Record<string,boolean>` on `KinetixSharedProps`.
- `laravel/pennant` is a dev dep + `suggest`. Tests pin the driver (`FeatureFlagsTest` → native, `FeatureFlagsPennantTest` → pennant with `pennant.default=array`, no migration).
- Full guide: `docs/feature-flags.md`.

---

## 17. Kinetix Spotlight (optional, Cmd+K command palette)

Global search over models, navigation and actions, authorization-aware. **Off by default** (`kinetix.spotlight.enabled`). Roadmap v0.9.0. No migration.

- **Sources** (`SpotlightSource` interface: `authorizedFor(?$user)`, `search($q): SpotlightItemData[]`): `SpotlightResource` (model search — `titleAttribute`/`subtitle`/`searchColumns`/`url`/`query`/`icon`/`group`/`authorize`/`limit`) and `SpotlightLink` (static nav `url` or client `event`, `keywords`, `authorize`). Registered via `KinetixSpotlight::register([...])` into the `SpotlightRegistry` singleton.
- **Driver**: `SpotlightResource::usesScout()` = `config('kinetix.spotlight.driver')` (`auto`/`database`) + `trait_exists(Laravel\Scout\Searchable)` + `in_array(Searchable, class_uses_recursive($model))`. **Use `trait_exists`, NOT `class_exists`** (Searchable is a trait → class_exists returns false). Scout path: `$model::search($q)->take()->get()` (phpstan ignore for `Model::search()` by path, like cashier). LIKE path: `orWhere(col,'like',"%q%")` over `searchColumns`.
- **Authorization (two layers, server-side)**: source-level `->authorize($ability)` (Gate::allows) hides the whole source; per-record `Gate::allows('view', $record)` when `Gate::getPolicyFor($model)` exists. Empty query → resources return `[]` (no DB dump); only links show.
- **Controller/route**: `GET {prefix}/spotlight?q=` (team-aware) → `{groups:[{label, items: SpotlightItemData}]}`. `SpotlightItemData` = `{type, group, title, subtitle, url, event, icon, id}`.
- **Lazy shell (v0.276.0)**: `KinetixSpotlight.vue` is the shell (handles Cmd/Ctrl+K preventDefault and the `kinetix:spotlight` listener synchronously, then `await preload()` and mounts `Spotlight/SpotlightBody.vue` with `v-model:open`); it never loads the body while `kinetix_config.spotlight.enabled` (= `kinetix.spotlight.enabled`) is false.
- **Vue (published)**: `KinetixSpotlight` (owns Cmd/Ctrl+K AND a `window` `kinetix:spotlight` event listener so an external trigger can open it; Reka `DialogRoot` + `ComboboxRoot`(`:ignore-filter` since server-filtered) + `ComboboxInput`/`Content`/`Group`/`Item`/`Empty`; debounced 200ms with cleanup; select → `router.visit(url)` or `window.dispatchEvent(new CustomEvent(event))`; `VisuallyHidden` DialogTitle for a11y), `useKinetixSpotlight().search(q)`, types `KinetixSpotlightItem`/`KinetixSpotlightGroup`, i18n `spotlight_placeholder`/`spotlight_empty`.
- **`KinetixSpotlightTrigger`** (published): header launcher (search-box style with `⌘K`/`Ctrl K` hint via `isMac()`, collapses to icon button below `sm`). Dispatches the `window` `kinetix:spotlight` event → opens `<KinetixSpotlight>` (decoupled; the keyboard shortcut still works independently). Pair next to `KinetixNotificationTrigger` in the header.
- **Hardening (v0.172.0)** — from a multi-tenant HR platform running 18 sources:
  - **`query()` scopes BOTH drivers (was Critical).** It used to be honored on the LIKE branch and dropped on the Scout one, so a model adopting `Searchable` for an unrelated reason silently made every tenant's records searchable by every other tenant — green build, correct-looking UI. Scout now only *proposes*: `fetchViaScout()` takes `->keys()` and hydrates them through `($this->queryResolver)()->whereKey($keys)`, re-imposing the engine's order in PHP (`whereKey` returns rows in whatever order the DB likes, discarding the relevance ranking). **Never "fix" this by hydrating with `$model::search()->get()`** — that is the leak. Regression test: `SpotlightScoutTest::test_the_source_query_scopes_the_scout_path_too`.
  - **`->scoutWhere([col => val])`** → `Scout\Builder::where()`, so the engine's buffer is spent on rows that survive `query()`. Constraining only the hydration is safe but under-fills. Both, not either.
  - **`spotlight.throttle`** (default `'60,1'`, null removes) on the route — one request fans out to every authorized source. **Testbench needs `cache.default = array`** or the limiter dies on the missing `cache` table.
  - **`spotlight.min_chars`** (default 2) enforced in `SpotlightResource::search()` — NOT in the controller: `''`/short queries must still reach the in-memory `SpotlightLink`s ("empty query → links only" is documented behavior). Shared to the client via `kinetix_config.spotlight.min_chars` so the palette's gate agrees; `SpotlightController::minChars()` is public for host sources.
  - **`->trustQuery()`** skips the per-record `view` pass; otherwise `search()` walks up to `MAX_AUTHORIZATION_PAGES` (5) pages of `limit` instead of one fixed `limit * 3` buffer, so a rejecting policy under-fills only when the set is genuinely exhausted. The DB path now `orderBy`s the qualified key — paging without an order repeats and skips rows.
  - **`spotlight.limit` is read** (`resolveLimit()`, `$limit` is `?int` now); it was published config nothing consumed.
  - **`->priority(int)`** via the OPTIONAL `HasSpotlightPriority` interface (adding it to `SpotlightSource` would fatal every host implementation on upgrade). Controller sorts groups by it desc, stable. DB driver also floats prefix matches within a group (`rank()`); Scout results are left in engine order.
  - **`SpotlightRegistry` memoizes the class-name scan** (`discovered`, invalidated by `discover()`), NOT the instances — a source reads request state when built (locale for its heading, tenant for its query).
  - **Frontend**: `kinetixFetch` gained `signal?: AbortSignal` + `isKinetixAbort()`; `useKinetixSpotlight().search()` aborts the previous request, guards with a sequence id, and resolves **`null` when superseded** (callers must skip the assignment, not paint it) — responses used to land out of order and the stale one won. Exposes `loading` + `minChars`; the palette renders searching / keep-typing / empty as three distinct states.
- `laravel/scout` is a dev dep + `suggest`. Tests: `SpotlightTest` (database driver, per-record policy, source ability, endpoint, min_chars + config, throttle middleware, config limit, paged buffer, trustQuery, priority, prefix rank), `SpotlightScoutTest` (scout `collection` driver + the tenancy regression + scoutWhere), `SpotlightDiscoveryTest` (scan memoized once via a `File::partialMock` spy, instances still rebuilt), `useKinetixSpotlight.spec.ts`, `useKinetixHttp.spec.ts`.
- Full guide: `docs/spotlight.md` (incl. a "Scaling profile of the LIKE driver" section: `%term%` indexes nothing, but a source query filtering an indexed tenant column first confines the scan to that tenant's slice — cost tracks the LARGEST TENANT, not total rows; dotted relation columns add a `whereHas` subquery each).

---

## Auto-upgrade hook (v0.87.0)

`kinetix:upgrade` (UpgradeCommand) force-republishes ONLY adopted volatile tags — components when `resource_path('js/components/kinetix')` exists, translations when `lang_path('en/kinetix.php')` exists (+ runs `vue-i18n:generate` when registered in `Artisan::all()`); prints a rebuild reminder, no-op message otherwise. `kinetix:install` wires `@php artisan kinetix:upgrade` into the HOST's composer.json `post-autoload-dump` via `Support\ComposerHook::ensure($path,$event,$script)` (idempotent; composer only runs ROOT scripts — a package cannot self-register hooks; Filament pattern). Published copies become vendor-managed → docs tell hosts to customize via wrappers/config, or remove the hook if they edit published files. Tests `UpgradeCommandTest`.

**Tailwind source exclusions (v0.276.0)**: `Support\TailwindSourceExclusions` writes `@source not '<path relative to resources/css>';` lines (single-quoted, under the `MARKER` comment written once, placed by `Support\StylesheetLines` — a small scanner that skips comments and strings, tracks `{}` depth and only anchors on the first clean top-level line after the last complete `@import`/`@source` statement; CRLF kept. No safe anchor, or a directive already nested in a block (`misplaced()`), → `placementProblem()`: nothing is written, install prints the lines, doctor warns. `ensureSonnerStylesheet` uses the same helper) into the host's `resources/css/app.css` for each existing skills dir holding a `kinetix-*` skill among `kinetix.skills_path`, `.claude/skills`, `.agents/skills`. `skipReason()` (flag `kinetix.tailwind.exclude_agent_skills` off → no Kinetix skills → no app.css → no `node_modules/tailwindcss/package.json` → version < `MIN_TAILWIND` 4.1.0) gates `ensure()`; an existing exclusion of the path or a parent counts. `kinetix:install` runs it after the stylesheet edits and prints the lines as a hint when it skips for a Tailwind/app.css reason; `kinetix:upgrade` runs it silently (adds `Tailwind source exclusions` to its summary when it wrote something); `kinetix:doctor` `checkTailwindSources()` → ok / warn (missing lines as items) / nothing when skipped. Never touch the host's `docs/` (theirs to exclude). Tests `TailwindSourceExclusionsTest`, `InstallCommandTest`.

## Kinetix PDF Templates (v0.88.0)

- **`Pdf\PdfTemplate`** (abstract, "the Mailable of PDFs"): `static $key` (or kebab of class basename), `label()`, `fields(): PdfField[]` (default = standard doc knobs: accent/text/font/doc_title/show_logo/show_status/show_sku/striped/footer_text/signature), `sampleData()`, `paper(): [size, orientation]`, `logo(): ?string`, `view(): ?string` (Blade escape hatch; receives settings/data/template), `defaults()`, `settings()` (defaults ⊕ stored), `render(?$data, $settings=[])`, `pdf(...)` (binary via PdfDriver), `toData(): PdfTemplateData`. Default HTML via **`DocumentBuilder::build`** (inline-CSS, table-layout, dompdf-safe generic doc: header band + accent rule, from/to parties, items table w/ optional SKU + striping, right summary (last row emphasized), notes, signature, footer).
- **`PdfField`**: `color` (palette + hex input) / `text` (maxLength/help→placeholder) / `select(options)` / `toggle` / `number`; `cast()` normalizes request values (toggle→FILTER_VALIDATE_BOOLEAN, number→+0).
- **Settings**: `PdfTemplateSetting` (`kinetix_pdf_templates`: key + team_id nullable + settings json, unique(key,team_id)); scope via `KinetixTeams::enabledFor('pdf')` + `currentTeamKey()`. `for($key)` / `put($key,$settings)`.
- **Drivers** `PdfDriver::output($html,$paper,$orientation)`: config `kinetix.pdf.driver` auto|spatie|barryvdh|dompdf — spatie/laravel-pdf (base64 decode), Barryvdh facade, or raw Dompdf (string-class refs so nothing hard-depends); clear RuntimeException otherwise.
- **Registry + facade**: `PdfTemplateRegistry` singleton; `KinetixPdf::register(Class)/template($key)/render($key,$data?)/pdf($key,$data?)`. **Data contract (v0.88.2)**: `render/pdf` accept `array|object|null` — objects resolve via `Pdf\Contracts\ProvidesPdfData::toPdfData()` with hybrid detection (`method_exists`, interface optional); objects without the method throw InvalidArgumentException (`PdfTemplate::resolveData`).
- **Endpoints** (`registerPdfTemplates`, enabled flag `kinetix.pdf.enabled`, gate `viewKinetixPdf` local-default, team prefix aware): GET `pdf-templates` (index), GET/PATCH `{template}` (descriptor / persist — `settingsFrom()` only reads DECLARED fields, cast), GET `{template}/preview` (HTML w/ query overrides = unsaved state), GET `{template}/download` (PDF attachment, same overrides). Migration tag `kinetix-pdf-migrations`.
- **Vue `KinetixPdfTemplate`** (`template` key prop, `previewHeight`): fetches descriptor, one control per field type, debounced (450ms) iframe preview + download link carrying settings as query, Save (PATCH)/Reset defaults/PDF buttons, dirty tracking. Gallery: vite.gallery.config.ts has a `kinetix-pdf-preview-stub` middleware serving a static sample doc for the iframe. i18n `pdf_reset`/`pdf_preview_hint`. Tests: `PdfTemplatesTest` (defaults/settings/preview overrides/download %PDF/gate/404/facade), `KinetixPdfTemplate.spec.ts`. Docs `docs/pdf-templates.md`.

## Kinetix Integration Logs (v0.85.0)

- **API request logs** (`src/Api/`): `ApiLog` model (`kinetix_api_logs`, append-only — `UPDATED_AT = null`, only `created_at` indexed), `LogApiRequest` middleware (alias `kinetix.api-log`, ALWAYS registered; no-ops unless `kinetix.api_logs.enabled`) — start time stored on `$request->attributes` because Laravel resolves a FRESH instance for `terminate()`; writes after response (no latency), captures sanctum `currentAccessToken()` id/name via `method_exists`, bodies opt-in (`log_request_body`/`log_response_body`) with `redact` keys → `[redacted]` and `body_limit` cap (oversized request bodies → `['_truncated' => true]`, responses substr+…). Never throws (try/catch Throwable).
- **Feed**: `GET {prefix}/api-logs` (`ApiLogController::index`, gate `viewKinetixApiLogs` — local-only default via `Gate::has` pattern; registered only when enabled; team prefix aware). Filters `?result=success|failed` (status <400 / >=400), `?search=` (path/token_name). `ApiLogData` DTO / `KinetixApiLog` TS. A column added after the create migration is written and read only behind `Support\OptionalColumns::has()` (the host may upgrade before migrating); `identify()` gives the request its id in `handle()`.
- **Webhook logs enriched**: `WebhookLogData` +`payload`/`response`/`endpointName`/`endpointUrl` (endpoint loaded via new `WebhookLog::endpoint()` BelongsTo, serialized only when eager-loaded); new cross-endpoint feed `GET {prefix}/webhooks/logs` (`WebhookController::allLogs`, `webhooks.manage`, scoped to `scopedEndpoints()`, same result/search filters). Route declared BEFORE `{endpoint}/logs`. `delivery_id` joins the attempts of a delivery (`latestAttempts()` scope, `logs/{log}/attempts`).
- **Prune**: `kinetix:api-logs:prune {--days=}` (default `api_logs.retention_days` 30), mirrors WebhooksPruneCommand.
- **Viewer** `KinetixIntegrationLogs.vue`: tabs (or `only="webhooks"|"api"`), result segmented filter + debounced search + pagination (15), detail reka Dialog with pretty-printed JSON (`pretty()` parses strings) + redeliver button (existing endpoint). i18n `logs_*` + `refresh`. Migration tag `kinetix-api-logs-migrations`. Tests: `ApiLogsTest`, `WebhooksTest::test_all_logs_feed...`, `KinetixIntegrationLogs.spec.ts`. Docs `docs/integration-logs.md` (+ sidebar).
- **Inbound webhook log** (`ChannelWebhookLog`): `ChannelWebhookController` records the outcome of each provider call; team = the line's; the payload is opt-in and the exception's message is never stored. A new feed = one entry in `INTEGRATION_LOG_FEEDS`, a table and a detail block.
- **Developers screen** `KinetixDevelopers.vue`: tabs over tokens/webhooks/logs from `GET developers` (`DevelopersController`: booleans only, route on while any of the three modules is). Shared feed filters live in `Support\LogFilters`, the period numbers in `Support\LogMetrics` (bars are plain markup: `@unovis` is an optional dependency); the open log is `api-9`/`webhooks-1` in `?log=`. Docs `docs/developers.md`.

## 18. Kinetix Webhooks (optional, outbound event delivery)

Customers subscribe endpoints to platform events; signed/queued/retried/logged delivery with SSRF protection. **Off by default** (`kinetix.webhooks.enabled`). Roadmap v0.10.0. Two migrations (`kinetix-webhooks-migrations`): `kinetix_webhook_endpoints` (team_id, name, url, secret, events json, active) + `kinetix_webhook_logs` (endpoint_id, event, payload, status_code, success, attempt, response).

- **Events**: `WebhookEventRegistry` (singleton) — `KinetixWebhooks::events(['order.created'=>'…'])` declares the subscribable catalog; **only registered events fire**. `WebhookDispatcher::fire($event, $payload)` (facade `KinetixWebhooks::fire`) fans out to active endpoints (team-scoped) subscribed to the event, queueing one `DispatchWebhookJob` each. This is the explicit fire API (host calls it from domain code) — the event spine companion. With teams on, `fire()` resolving no team (job/CLI/scheduler) delivers nothing and logs `Log::warning(['event'])` (no payload); `webhooks.unresolved_team` = `'skip'` (default) | `'platform'` (pre-0.288). `fireFor(null)` stays the explicit platform path; a Model passed to `fireFor` is the team. Channels: `channels.phone_countries` (null | ISO list, app-wide) narrows `ChannelController::phoneField()` and `link()` (422 `channel_phone_country_not_allowed`; number must be `+` + an allowed dial code; +1 shared).
- **Delivery** (`DispatchWebhookJob`, ShouldQueue): re-checks SSRF, signs body `hash_hmac('sha256', $body, secret)` → `X-Kinetix-Signature` (+ `X-Kinetix-Event`), POSTs via `Http::timeout()`, logs the attempt; non-2xx/transport error throws → queue retries (`tries`/`backoff`). Body = `{event, data}`.
- **SSRF guard** (`WebhookUrlGuard::isAllowed`): scheme http(s) only; resolves host (IP literal or `gethostbynamel`) and rejects any private/reserved IP via `filter_var(FILTER_FLAG_NO_PRIV_RANGE|NO_RES_RANGE)`. `allow_private` config bypasses (dev only). **Validate at save AND before each delivery.**
- **Controller** (`webhooks.manage`, team-scoped): index (endpoints + event catalog), store (returns secret ONCE — `whsec_`+random; never serialized by `WebhookEndpointData`), update, destroy, rotate, test (queues `webhook.test`), logs (paginated), redeliver. URL validated via `WebhookUrlGuard` in `validatePayload`; events validated against the registry.
- **Vue (published)**: `KinetixWebhookManager` (CRUD + events via `KinetixCheckbox`, inputs via `inputClass`, rotate/test/logs, secret via toast once), `useKinetixWebhooks`, types `KinetixWebhookEndpoint`/`KinetixWebhookLog`, DTOs `WebhookEndpointData`/`WebhookLogData`, i18n `webhook_*`. Command `kinetix:webhooks:prune`.
- **Driver** (`WebhookDispatcher::usesWebhookServer()`, config `webhooks.driver` auto|spatie|native; `auto` = `class_exists(Spatie\WebhookServer\WebhookCall)`): native dispatches `DispatchWebhookJob`; spatie creates a `WebhookCall` with `meta(['kinetix_endpoint_id','kinetix_event'])` (SSRF re-checked in the dispatcher since spatie delivers directly). `LogSpatieWebhookCall` listens to spatie's `WebhookCallSucceeded/FailedEvent` and writes a `WebhookLog` (correlated by meta) so the dashboard is driver-agnostic. Driver differences: spatie signs with its `Signature` header (config `webhook-server.signature_header_name`) and uses spatie's `tries`/timeout. Listener registered in `registerWebhooks()` only when `usesWebhookServer()`. spatie/laravel-webhook-server is a dev dep + `suggest`; tests pin the driver (`WebhooksTest` → native, `WebhooksSpatieDriverTest` → spatie).
- Full guide: `docs/webhooks.md`.

---

## 19. Kinetix Keyboard Shortcuts (optional, frontend-only)

App-wide hotkeys. **Frontend-only** — no backend, no config, no migration. Roadmap v0.12.0.

- **Conflict-safe scheme (REQUIRED)**: single keys (`c`/`e`/`d`/`/`) + Gmail-style sequences (`g i`) fire only when NOT typing (input/textarea/select/contenteditable); `mod+…` combos (⌘ on mac, Ctrl else) still fire while typing; `?` opens help. **Never** map browser/OS-reserved `Ctrl+`-combos (copy/new/save/print). `preventDefault` only on a match.
- **Core** (`useKinetixHotkeys.ts`, module-level singleton + ONE global `keydown` listener via `ensureHotkeysListening`): pure, exported, unit-tested helpers `eventMatchesStep` (modifiers: `mod`=meta||ctrl, `alt`; `shift` required only when declared, not forbidden — for symbol keys like `?`), `sequenceMatches` (tail of a time-windowed plain-key buffer, 1s), `normalizeKey`, `isTypingTarget`, `isMac`. Grammar: space-separated steps = sequence; `+`-join modifiers+key within a step; sequences are plain keys only. `addHotkey`/`removeHotkey`/`setHotkeyOverrides`/`listHotkeys` are module fns; `useKinetixHotkeys().register()` wraps `addHotkey` + `onScopeDispose`.
- **Directive** (`plugins/kinetixHotkeys.ts`, `app.use(KinetixHotkeys)` → `v-kinetix-hotkey`): string value → `el.click()` on match; object `{keys,handler}` → handler; `:arg` = help label. Manages add/remove in mounted/unmounted (not the composable's scope-dispose). This is the "bind a key, fire an event in any component" surface.
- **Action integration**: `Action::shortcut('c')` (PHP) serializes to `ActionData.shortcut`; `KinetixPageHeader` registers a hotkey per header action with a shortcut (→ `requestAction`, so confirmation still applies). Group actions are skipped. Per-row table actions intentionally have no shortcut (ambiguous).
- **Help overlay** (`KinetixShortcuts.vue`, Reka `Dialog`): registers `?`, lists labelled shortcuts as `<kbd>` chips. Mount once.
- **Customization**: `setHotkeyOverrides({id: keys})` (effective keys = override ?? default), persisted via the Settings module (`shortcuts.bindings`).
- **Native matcher, no hard dep** (mirrors Spotlight's Cmd+K); `@vueuse/core` `useMagicKeys` documented as a drop-in alternative. i18n `shortcuts_title`. Tested in `tests/js/composables/useKinetixHotkeys.spec.ts`.
- Full guide: `docs/keyboard-shortcuts.md`.

---

## 20. Kinetix Developer Tokens (optional, requires laravel/sanctum)

- **Expiration (v0.86.0)**: `TokenController::store` validates `expires_at` (`nullable|date|after:now`), parses with `Date::parse()->endOfDay()` and passes it as `createToken()`'s 3rd arg (Sanctum-native; guard auto-rejects expired). `TokenData.expiresAt` (ATOM) / `KinetixToken.expiresAt` TS. Manager: `KinetixDatePicker` (min tomorrow) in the create form + list badge (`token_expired` red / `token_expires {date}` muted). i18n `token_expires_at/_hint/_expires/_expired`. Tests: `TokensTest` expiration cases, `KinetixTokenManager.spec.ts`.

Self-service personal access tokens. Roadmap v0.14.0. **Requires `laravel/sanctum`** + the authenticatable model uses `Laravel\Sanctum\HasApiTokens` (else endpoints abort 500). Config block `tokens` (`enabled`, `scopes` = key→label).

- **Scope registry** (`TokenScopeRegistry`, singleton seeded from `config('kinetix.tokens.scopes')`; facade `KinetixTokens::scopes([...])` merges more at boot): the catalog of grantable Sanctum **abilities**. `register()` accepts key→label or a plain key list; `all()`/`keys()`.
- **Self-service** (`TokenController`, **no admin ability** — tokens are personal): `index` (caller's tokens + scope catalog, never plaintext), `store` (creates via `$user->createToken($name, $abilities)`, returns `plainTextToken` **once**), `destroy` (revokes one of the caller's own tokens). `tokenableUser()` aborts 401 if unauthenticated, 500 if the model lacks `HasApiTokens`. When the catalog is non-empty, `store` requires ≥1 declared scope and `Rule::in` rejects others (422); empty catalog → defaults to `['*']`.
- **Routes** (team-aware prefix, `web`+`auth`): `GET/POST {prefix}/tokens`, `DELETE {prefix}/tokens/{token}`. Registered in `registerTokens()` (only when `tokens.enabled`). No migration (uses Sanctum's `personal_access_tokens`). No permission feature.
- **DTO**: `TokenData` (`fromModel(Model)` — typed loosely so the package never hard-depends on sanctum; plaintext never serialized): id, name, abilities, lastUsedAt, createdAt.
- **Vue (published)**: `KinetixTokenManager` (list + create form with `KinetixCheckbox` scope picker via `inputClass`/`buttonVariants`/`KinetixLabel`; reveal-once copy banner; revoke), `useKinetixTokens`, type `KinetixToken`, i18n `token_*`/`tokens_title`.
- **Per team (v0.289.0)**: `tokens.team_column` (stamp + SQL filter; doctor `checkTokenTeamColumn`), `tokens.team_ability` prefix (seal `team:{key}`, PHP list/revoke filter via `TokenController::visibleToCurrentTeam`), `tokens.stamp_abilities`, `KinetixTokens::teamOf()` (column then seal; reads the stored list, never `tokenCan`), `isInternalAbility()` (hidden by `TokenData`, stripped from the form's abilities in `mintedAbilities()`). `tokens.create_middleware` is applied to the POST route only. Alias `kinetix.token-team` (`EnsureTokenTeam`, after auth): `PermissionTeam::pin()` for the request + `KinetixTeams::userBelongsTo` (403) + `tokens.require_team`; teams off or non-Model (transient) tokens pass through. `LogApiRequest::teamAttributes()` re-reads the token in `terminate()` because the pin is gone by then. The alias is put before `SubstituteBindings` in the kernel priority (provider), segment mismatch → 403, streamed callbacks re-pinned (`pinStreamed`), `BillingManager::resolveTeam` + memo key read `PermissionTeam::pinnedKey()`, colliding scopes → 422/doctor. No frontend change (TokenData shape unchanged). Tests: `TokensPerTeamTest`, `TokensCreateMiddlewareTest`.
- **Enforcement is standard Sanctum** (Kinetix only issues tokens): `auth:sanctum` + `ability:posts.write` middleware, or `$user->tokenCan(...)`.
- laravel/sanctum is a dev dep + `suggest`. Tests: `TokensTest` (creates `users` + `personal_access_tokens` tables, `TokenUser` with `HasApiTokens`), `useKinetixTokens.spec.ts`.
- Full guide: `docs/tokens.md`.

---

## 21. Kinetix Onboarding (optional, first-run UX)

First-run experience. Roadmap v0.15.0. Three pieces: a backend-driven **checklist**, a frontend-only **empty state**, and a frontend-only **product tour**. Config block `onboarding` (`enabled`, `teams`). Migration `kinetix_onboarding` (tag `kinetix-onboarding-migrations`).

- **Checklist steps** (`OnboardingStep` fluent VO; registry `OnboardingStepRegistry` singleton; facade `KinetixOnboarding::step($key,$title)->description()->cta($label, $href)->icon()->completedUsing(fn($user)=>bool)`; `cta()` `$href` accepts `Closure|string` — Closures get the authed user and resolve per request (`getCtaHref($user)`, wired through `OnboardingStepData::fromStep(..., $user)`) for team-scoped URLs (v0.69.0)): a step with `completedUsing` is **auto** (completion computed live, never persisted); without it it's **manual** (persisted when ticked). Re-registering a key replaces it.
- **Manager** (`OnboardingManager`, singleton): `for($user)` → `OnboardingData` (steps as `OnboardingStepData{key,title,description,ctaLabel,ctaHref,icon,completed,manual}`, completedCount, total, complete, dismissed) by merging persisted manual completions (`OnboardingProgress` model, one `kinetix_onboarding` row per user; `team_id` when `onboarding.teams`) with live `isAutoCompleted($user)`. `complete($user,$key)` (no-op if key unknown), `uncomplete`, `dismiss`.
- **Self-service** (`OnboardingController`, **no admin ability**): `GET {prefix}/onboarding`, `POST .../complete` (`{step}`), `POST .../dismiss`. Team-aware prefix. `registerOnboarding()` only when `onboarding.enabled`. Aborts 401 unauthenticated.
- **Vue (published)**: `KinetixOnboardingChecklist` (progress bar, per-step icon/CTA/mark-done, dismiss; hides when dismissed and — default `hideWhenComplete` — when complete), `useKinetixOnboarding` (`state/load/complete/dismiss`). `KinetixEmptyState` (pure: `icon`/`title`/`description` + default slot for CTAs). `KinetixTour` + `useKinetixTour(id,steps)` (dependency-free; spotlights `target` selectors via `getBoundingClientRect`, Teleport overlay, next/back/skip; **auto-starts once per id** via localStorage `kinetix.tour.<id>`; `:auto=false` + exposed `start()`/`reset()`). i18n `onboarding_*`/`tour_*`.
- **Checklist variants (v0.170.0)**: `KinetixOnboardingChecklist` is now a thin shell — it loads the state, computes `percent`/`progressText`/`visible`, and dispatches through a component map (no `v-if` chain) to `components/Onboarding/OnboardingChecklistCard.vue` (`variant="card"`, default) or `OnboardingChecklistSidebar.vue` (`variant="sidebar"`). Both are presentational and emit `complete(key)` / `dismiss`.
  - The **sidebar** variant is sized for a shadcn `<SidebarFooter>`: terse `onboarding_progress_short` counter + `h-1` bar, no step descriptions, icon-only `×` dismiss. Each row keeps BOTH affordances without nesting interactives — the leading circle is a `<button>` (`onboarding_mark_done_step` aria-label, `size-6` = WCAG 2.2's 24×24 target) and the title is a **stretched link** (`after:absolute after:inset-0` on the `<a>`, `relative` on the `<li>`, `relative z-10` on the button) so the rest of the row follows the CTA. Completed rows are inert and struck through.
  - `group-data-[collapsible=icon]:hidden` on the root is shadcn's own sidebar contract — the block folds away when the rail collapses to icons, and the class never matches outside a sidebar. Dark surface is `dark:bg-muted/40`, NOT `bg-card`: shadcn's `--sidebar` and `--card` are the same value in dark, so a plain card reads as a bare outline on the rail.
  - **Shared payload (v0.171.0)**: `Inertia::share('kinetix_onboarding', …)` ships `OnboardingManager::for($user)` on every response when `onboarding.enabled` && `onboarding.share` (default true) && authenticated — same pattern as `kinetix_announcements`. `useKinetixOnboarding` overlays a local `ref` on the shared prop (`state = computed(() => local ?? shared)`), so `load()` short-circuits when the payload is there (`load(true)` forces) and `complete`/`dismiss` results win until the next response. **`progressFor()` is now `firstOrNew`, not `firstOrCreate`** — `for()` runs on EVERY request, so a read must not write a row. Cost to call out to hosts: every `completedUsing` callback runs per response.
  - a11y additions applied to BOTH variants: the progress bar gained an `aria-label` + `aria-valuetext`, every decorative icon is `aria-hidden`, and each row carries an `sr-only` `onboarding_status_completed|pending` so completion isn't signalled by the strike-through alone. New keys: `onboarding_progress_short`, `onboarding_mark_done_step`, `onboarding_status_completed`, `onboarding_status_pending` (x7 locales).
- Tests: `OnboardingTest` (auto vs manual completion, persistence, per-user isolation, dismiss, 401, shared payload present/absent, read writes no row), `useKinetixOnboarding.spec.ts` (payload hydration, forced refetch, local-wins), `KinetixOnboardingChecklist.spec.ts` (both variants: counter, collapse class, stretched link, tick button, sr-only status, progressbar naming), `useKinetixTour.spec.ts`. Gallery: `onboarding-checklist`, `onboarding-checklist-sidebar` (framed in a mock nav rail) and `onboarding-checklist-sidebar-collapsed` (the same rail expanded next to one carrying `group` + `data-collapsible="icon"` — the collapse contract is proven by rendering, not asserted).
- Full guide: `docs/onboarding.md`.

---

## 22. Kinetix Wizard (multi-step forms + standalone + gating)

Roadmap v0.17.0. Two surfaces sharing one Vue core (`KinetixWizard`):

- **Form layout** (`Wizard::make()->variant()->orientation()->fullWidth()->slug()->steps([Step::make($label)->icon()->description()->columns()->schema([...])])`): serializes `type:'wizard'` (`variant`, `orientation`, `fullWidth`, `slug`, `schema` = `type:'wizard-step'` children). Rendered by `KinetixFormWizard` which wraps `KinetixWizard`, feeding each step's children through `KinetixFormSchema`. Advancing is **gated on required fields** of the current step (uses `FormFieldData.isRequired`, set from the field's `required` rule; client gate only — server validation still runs on submit).
- **Standalone `<KinetixWizard>`** (published, page-usable): props `steps:KinetixWizardStep[]` (`{key?,label,description?,icon?,color?}`), `variant` (**`stepper`** (default, v0.32.0) `|default|simple|vertical|panels|gradient`), `orientation` (`horizontal|vertical`, for the `stepper` variant), `fullWidth` (default true, v0.47.0 — horizontal indicator stretches to fill + distributes evenly; `false` = compact, content-sized, centered; applies to `stepper`/`default`/`gradient`/`panels`; no-op vertical; on the form layout via `Wizard::make()->fullWidth(false)`), `slug?`, `step?` (v-model:step), `linear` (default true), `beforeNext(fromIndex)=>bool|Promise` guard. Step content via slot named per `step.key` or scoped `#default="{step,index,stepKey}"`; `#actions="{next,prev,finish,isFirst,isLast,busy,current}"` overrides the nav bar. Events `update:step`/`step-change`/`finish`. **`stepper`** = the official shadcn/Reka Stepper (`reka-ui` `StepperRoot/Item/Trigger/Indicator/Title/Description/Separator`, controlled via `:model-value="current+1"`, `orientation` horizontal/vertical) — default for both the standalone component and the form-layout Wizard (`Wizard.php` default `'stepper'`). Other variants: numbered circles+connectors / progress bar+counter / left rail / filled pills / gradient. Indicator jumps limited to reached steps when `linear`.
- **`stepLayout` (v0.92.0, `stepper` variant, horizontal orientation only)**: `inline` (default — indicator+label side by side, label `sm:block hidden`), `stacked` (indicator on top, label/description centered below, ALWAYS visible + `truncate`d — modeled on the `default` variant's column layout; `StepperItem` uses `items-start` + the separator gets `mt-[18px]` so the connector aligns with the circle's center regardless of label length), `tooltip` (indicator only; label/description shown via reka `TooltipProvider/Root/Trigger/Portal/Content/Arrow` on hover/focus, `aria-label` on the trigger for a11y — the most compact option, ideal for 5-6+ steps on narrow viewports). PHP: `Wizard::make()->stepLayout('stacked'|'tooltip')` → `FormFieldData.stepLayout`; `KinetixFormWizard` passes `comp.stepLayout || 'inline'` through.
- **Per-step `color` (v0.92.0, `stepper` variant, both orientations)**: `KinetixWizardStep.color` (`success|danger|warning|info|primary|gray`) accents that step's indicator once active/complete via `statusButtonClass(color)` (from `useStatusColor.ts` — no local FILL map); upcoming steps stay neutral (`border border-border bg-card text-muted-foreground`) regardless of their configured color. Computed in script (`indicatorClass(step, index)`) rather than `group-data-[state=]:` CSS selectors, since a per-step color can't be a static Tailwind class. PHP: `Step::make($label)->color('success')` → `FormFieldData.color`.
- **Overflow safety (v0.91.1)**: the horizontal `stepper` indicator lives in its own `overflow-x-auto` wrapper and step titles/descriptions `truncate` — with 5-6+ steps and/or long labels it scrolls internally instead of breaking page layout, across every `stepLayout`/`fullWidth` combination (verified mobile/tablet/desktop).
- **Gating** (config `wizards`: `enabled`, `teams`, `gates` = slug→route name; migration `kinetix_wizard_completions`, tag `kinetix-wizards-migrations`): middleware alias **`kinetix.wizard:<slug>`** (`EnsureWizardCompleted`, always aliased) redirects to `gates[slug]` route until `WizardManager::hasCompleted($user,$slug)`; no-ops when unauthenticated / slug unconfigured / already on the target route (loop-safe). `WizardManager` (singleton): `complete`/`hasCompleted`/`reset`, per-user or per-team. Self-service endpoints `GET {prefix}/wizards/{slug}` (status) + `POST .../complete` (only when `wizards.enabled`). `<KinetixWizard slug=...>` calls `useKinetixWizard().complete(slug)` on finish → opens the gate.
- **`guided` variant**: `Wizard/WizardGuidedStep.vue` (one question per screen; CSS/Transition only, motion-v was ruled out: ~55 KB gzip and a required peer for every host) inside the published `KinetixSetupPage` (`layout`/`surface`/`width`). The wizard hands its arrow + progress to the page by inject (`useKinetixSetupPage`), attached on mount so SSR matches. `KinetixWizardStep.skippable/hidden/continueLabel` act only in `guided`; `edit(key)` slot prop + `KinetixWizardReview`. `KinetixFormWizard`: `problems()` says what is missing, skip restores the opening values, a step whose fields are all hidden is passed over, finish = `requestSubmit()`; `KinetixForm` hides its submit and takes `processing`. Option cards: `Concerns\HasOptionCards` on Radio/CheckboxList → wire type `choice-cards` → `KinetixChoiceCards`.
- i18n `wizard_*`. Tests: `WizardLayoutTest`, `WizardGateTest`, `KinetixWizard.spec.ts`. Full guide: `docs/wizard.md`.

---

## 23. Kinetix GDPR (self-service data export + account deletion)

Roadmap v0.19.0. Config block `gdpr` (`enabled`, `deletion` = anonymize|delete, `require_password`, `anonymize` map column→value|closure, `redirect`). No migration (reuses the exports download route + notifications). **Self-service, no admin ability.**

- **Registry/facade** (`GdprRegistry` singleton; `KinetixGdpr::export($name, fn($user)=>mixed)` registers data sections; `KinetixGdpr::deleteUsing(fn($user)=>void)` overrides deletion).
- **`GdprManager`** (singleton): `collect($user)` runs sections (Arrayable→toArray) → `array`; `purge($user)` = custom handler ?? (`deletion==='delete'` → `$user->delete()`) ?? anonymize (apply map, save, soft-delete if SoftDeletes).
- **`GdprController`** (self-service): `export` dispatches `GdprExportJob`; `destroy` validates password via `Hash::check` against `getAuthPassword()` (when `require_password`), `purge`s, `Auth::logout()` + session invalidate, returns `{redirect}`. Aborts 401 unauthenticated, 422 on wrong password.
- **`GdprExportJob`** (queued): `collect` → pretty JSON → store under `kinetix-exports/<uuid>.json` on the Kinetix disk → notify with a download `Action` (reuses `kinetix.exports.download` route + Crypt token, same as `ExportProcessor`).
- **Routes** (team-aware prefix, only when `gdpr.enabled`): `POST {prefix}/gdpr/export`, `POST {prefix}/gdpr/delete`.
- **Vue (published)**: `KinetixGdprPanel` (Reka `Dialog` confirm, password field when `:require-password`; on delete → `router.visit(redirect)`), `useKinetixGdpr` (`exportData`/`deleteAccount(password?)`). i18n `gdpr_*`.
- Tests: `GdprTest` (export dispatch, collect, password gate, anonymize/delete/custom, job writes JSON, 401), `useKinetixGdpr.spec.ts`. Full guide: `docs/gdpr.md`.

---

## Component screenshots (docs)

Doc screenshots are generated, not hand-captured. `gallery/` is a standalone Vite app (`vite.gallery.config.ts`, `npm run gallery:dev`) that renders ONE component per request (`?s=<name>&theme=light|dark`) from `gallery/specimens.ts` (`{name,title,component,props,slots?,width?}`); `@inertiajs/vue3` + `@/composables/useKinetixHttp` are aliased to stubs in `gallery/stubs/` (so self-fetching components get fixtures), real `en` messages come from `scripts/gen-gallery-messages.php` (Laravel `:x`→vue-i18n `{x}`), and shadcn tokens load via `gallery/app.css` (`@import tailwindcss` + `@source "../resources/js"` + `kinetix.css`). `scripts/screenshots.mjs` (`npm run screenshots`) boots the gallery via Vite SSR, Playwright-captures each specimen in light+dark at 2× into `docs/public/screenshots/<name>[-dark].png`. Embed in the **relevant feature doc** (NOT a central gallery page) with the global `<Screenshot name="<name>" alt="…" />` component (`docs/.vitepress/theme/Screenshot.vue` + `theme/index.ts` registers it; CSS in `custom.css` shows `<name>.png` in light and `<name>-dark.png` in dark via `html.dark`). Teleported overlays (modals, Spotlight, drawers, file-preview) are NOT captured — they render outside the cropped `#specimen` frame. To add: append a specimen to `gallery/specimens.ts`, rerun, drop a `<Screenshot>` where the component is documented. Dev-only (devDeps `playwright`/`tailwindcss`/`@tailwindcss/vite`); never published. Browsers: `npx playwright install chromium`.

## 24. Kinetix Accessibility (per-user a11y preferences + SR primitives)

Roadmap v0.24.0. Config block `accessibility` (`enabled`, `defaults`). Migration `kinetix_accessibility` (one row per user, JSON prefs; tag `kinetix-accessibility-migrations`). **Self-service, no admin ability.**

- **Prefs** (the most-used a11y toggles): `reducedMotion`, `highContrast`, `textSize` (normal|large|x-large), `underlineLinks`, `enhancedFocus`. `AccessibilityManager::for($user)` (merge over config defaults) / `update($user,$prefs)`; `AccessibilityData` DTO normalizes (textSize enum). `AccessibilityController` `index`/`update` → `GET/POST {prefix}/accessibility` (validated, 401 if unauthenticated, 422 bad textSize).
- **Shared + flash-free apply**: `Inertia::share('kinetix_accessibility', ...)` (user prefs or config defaults). The **`KinetixAccessibility` Vue plugin** (`plugins/kinetixAccessibility.ts`, `app.use(...)`) injects the a11y CSS (`<style id=kinetix-a11y>`) + applies classes on `<html>` BEFORE mount, reading the initial `[data-page]` prop and a localStorage mirror (`kinetix.accessibility`). Classes: `kx-reduce-motion`, `kx-high-contrast`, `kx-text-large`/`kx-text-x-large`, `kx-underline-links`, `kx-enhanced-focus` (theme-agnostic CSS using `currentColor` outlines; text-size scales the rem root).
- **Vue (published)**: `KinetixAccessibilityPanel` (text-size segmented buttons + 4 KinetixCheckbox toggles), `useKinetixAccessibility` (`{prefs, set}` — optimistic apply + persist + localStorage; exports `applyKinetixAccessibility`; `set()` server-persist is **best-effort** in try/catch so guest pages — login/wizard — keep prefs client-side). `KinetixSkipLink` (sr-only-until-focus skip-to-content). `useKinetixAnnounce` (`announce(msg, assertive?)` → shared ARIA live region appended to body, inline visually-hidden styles).
- **Quick-menu + theme toggle** (v0.37.0): `KinetixAccessibilityMenu` (reka `PopoverRoot/Trigger/Content`, Accessibility icon → popover with the same controls; usable on login/wizard — guest-safe). `KinetixModeToggle` (reka `DropdownMenuRoot`, Sun/Moon icon w/ rotate-scale transition → Light/Dark/System) backed by `useKinetixAppearance` (`{appearance, resolved, setAppearance}`) which **mirrors the starter kit's contract** — same `appearance` localStorage key + cookie, toggles `html.dark`, `system` via matchMedia — so it stays in sync with the starter kit Appearance settings without importing the host's `useAppearance`. i18n `toggle_theme`/`appearance_light|dark|system`.
- i18n `a11y_*`/`skip_to_content`. Tests: `AccessibilityTest` (defaults, persist+normalize, invalid textSize 422, per-user isolation, 401), `useKinetixAccessibility.spec.ts` (class apply), `KinetixThemeA11y.spec.ts` (mode toggle storage/html.dark + guest-safe a11y set). Full guide: `docs/accessibility.md`.

---

## 25. Kinetix Connected Accounts (optional, requires laravel/socialite)

Roadmap v0.27.0. Complete **social-auth** feature (the Vue starter kit ships NO OAuth → this is a full feature, not a complement). Config block `connected_accounts` (`enabled`, `login_enabled`, `prevent_lockout`, `redirect`/`login_redirect`/`login_failure_redirect`, `providers`). Migration `kinetix_connected_accounts` (one row per user+provider; unique `[provider,provider_id]` + `[user_id,provider]`; `token`/`refresh_token` **encrypted** casts; tag `kinetix-connected-accounts-migrations`). **Self-service, no admin ability.** The User model needs **no trait** (queried by `user_id`).

- **Providers**: `ConnectedAccountProviderRegistry` (seeded from config; `KinetixConnectedAccounts::providers([key => ['label','icon','color']])`; string value = label, icon defaults to key). `KinetixConnectedAccounts::providers/resolveUserUsing/createUserUsing/flush`.
- **`ConnectedAccountManager`**: `for($user)` (DTO list), `link($user,$provider,$socialUser)` (upsert; throws `AccountAlreadyLinkedException` if the identity belongs to another user), `unlink($user,$id)` (aborts 422 via `wouldLockOut` — no password + last account), `hasPassword($user)` (`getAuthPassword()`), `setPassword`, `resolveLoginUser`/`createLoginUser` (login flow; default creator makes a **passwordless** user → requires nullable `password` column).
- **`ConnectedAccountController`** routes (team-aware for the authed group; login group is `web`-only, no team prefix, only when `login_enabled`): `GET /connected-accounts` index (accounts + providers[{key,label,icon,color,linked}] + `hasPassword`), `GET redirect/{provider}` + `GET callback/{provider}` (link to current user; uses `->redirectUrl()` override, team-aware callback URL), `POST password` (set/change — `current_password` required only when `hasPassword`), `DELETE {account}`, plus `GET login/redirect|callback/{provider}` (guest find-or-create + `Auth::login(remember:true)` + link). `redirectUrl()` isn't on the Socialite `Provider` contract → `@phpstan-ignore method.notFound`.
- **Vue (published)**: `KinetixConnectedAccounts` (provider rows with built-in `github`/`google` brand SVGs, fallback = initial; Connect = `<a :href>` full-page OAuth, Disconnect = inline confirm; set/change-password form for social-only users), `useKinetixConnectedAccounts` (`{accounts, providers, hasPassword, loading, load, connectUrl, disconnect, setPassword}`). DTO `ConnectedAccountData` (never serializes tokens). Types `KinetixConnectedAccount`/`KinetixConnectedProvider`.
- **Social buttons + brand icons** (v0.29.0): local SVG brand components in `resources/js/icons/brands/` (`Brand{Github,Google,Microsoft,Gitlab,Bitbucket,Facebook,X,Apple,Discord,Twitch,Generic}.vue`) — sourced from simple-icons (devDep; CC0, single-path currentColor) EXCEPT Microsoft (hand-authored 4-color mark) + Generic (lucide-style link fallback). Registry `@/icons/brands` (`brands` map + `brandFor(key)` → `{label, icon, color}`, falls back to Generic + title-cased label). `KinetixSocialButton` (props `provider`, `mode` login|link, `label`, `branded`, `block`, `variant`, `href`) renders icon+label as a full-page `<a>` to `connected-accounts/login/redirect/{p}` or `/redirect/{p}`. `KinetixConnectedAccounts` now renders icons via `brandFor`. i18n `continue_with` (`:provider`). To add brands: re-run the simple-icons generator or hand-author an SFC + add to the registry.
- i18n `connected_account_*` + `password_*` (en/es/fr/pt/zh/ja/ru). Tests: `ConnectedAccountsTest` (link, reject foreign identity, index, unlink, lockout-guard, set-password, unknown provider 404, guest login find-or-create+passwordless — registers `SocialiteServiceProvider` + mocks `Socialite::driver`), `ConnectedAccountProviderRegistryTest`, `KinetixConnectedAccounts.spec.ts`. Full guide: `docs/connected-accounts.md`. Pairs with `docs/starter-kit.md`.

---

## 26. Kinetix Browser Sessions (optional, device management)

Roadmap v0.28.0. Modern shadcn take on Jetstream's browser-sessions (no `jenssegers/agent` dep — ships a tiny `Sessions\UserAgentParser`). Config block `sessions` (`enabled`, `require_password`). **No migration** — reads Laravel's `sessions` table → requires `SESSION_DRIVER=database`. **Self-service, no admin ability.**

- **`BrowserSessionManager`**: `usesDatabaseDriver()`, `for($user,$request)` (queries `session.table`/`session.connection` via `DB::connection`, parses UA, current device first; uses `$request->hasSession() ? ->getId() : null` so it's safe in stateless contexts), `logoutOthers($user,$request)` (deletes user's rows where `id != currentId`, keeps current). `BrowserSessionData` DTO (`id,ipAddress,browser,platform,device,isCurrentDevice,lastActive` ISO).
- **`SessionController`**: `GET {prefix}/sessions` index (sessions + `databaseDriver` + `requiresPassword`), `DELETE {prefix}/sessions/others` (validates `current_password` only when `require_password` && user `hasPassword`). Team-aware prefix.
- **Vue (published)**: `KinetixSessions` (device icons Monitor/Smartphone/Tablet + ShieldCheck "this device" badge from `@lucide/vue`; relative last-active; "Log out other sessions" with inline password prompt; non-database-driver notice), `useKinetixSessions` (`{sessions, databaseDriver, requiresPassword, loading, load, logoutOthers}`).
- i18n `session*` keys (en/es/fr/pt/zh/ja/ru). Tests: `BrowserSessionsTest` (manager direct for current-device detection — builds a `Request` with `setLaravelSession` + a valid 40-char id; logout-others keeps current; HTTP password-gate 422/200; non-db driver), `UserAgentParserTest`, `KinetixSessions.spec.ts`. Full guide: `docs/sessions.md`.

---

## 27. Kinetix Comments (optional, polymorphic threaded comments)

Roadmap v0.38.0. Config block `comments` (`enabled`). Migration `kinetix_comments` (`user_id`, `commentable_type/id` morphs, nullable `parent_id` for replies, `body`; tag `kinetix-comments-migrations`). **Self-service**: anyone who may view a commentable can read/post; each user edits/deletes only their own.

- **Allowlist**: `KinetixComments::for([Post::class, ...])` → `CommentRegistry` (singleton; `resolve($type)` maps a client morph type/alias → registered class via `Relation::getMorphedModel`, else null). The controller 404s unregistered types — keeps endpoints off arbitrary records.
- **`Comment` model**: `morphTo commentable`, `hasMany replies` (self `parent_id`), `belongsTo author` (resolves the configured `auth.providers.*.model`). `CommentManager`: `for($commentable,$user)` (groups by stringified `parent_id`, builds a 1-level tree of `CommentData`), `create/update/delete` (delete also removes replies). `CommentData` (`#[TypeScript]`): id, body, author{Id,Name,Avatar}, parentId, createdAt, `edited` (updated≠created), `editable` (author === current user), `replies[]`.
- **`CommentController`** (team-aware `{prefix}/comments`): `index`/`store` take `commentable_type`+`commentable_id` (resolved+authorized via registry + optional `Gate::denies('view')` when a policy exists); `store` validates body (max 5000) + parent must be a top-level comment of the same commentable; returns the refreshed tree. `update`/`destroy {comment}` gated to the author (403 otherwise). NOTE: a private test helper must not be named `post()` (collides with Testbench) — use `makePost()`.
- **Vue (published)**: `KinetixComments` (props `commentableType`,`commentableId`): composer + threaded list (avatar img or initials, relative time, `edited` badge), inline reply/edit/delete on own. `useKinetixComments(type,id)` → `{comments, loading, load, post, edit, remove}` (server returns the full tree after mutations). i18n `comment_*`. Tests: `CommentsTest` (post+list, threaded reply, author-only edit/delete 403, delete cascades replies, unregistered type 404), `KinetixComments.spec.ts`. Full guide: `docs/comments.md`.

---

## 28. Kinetix Tags (optional, polymorphic tagging)

Roadmap v0.40.0. Config block `tags` (`enabled`). Migration: `kinetix_tags` (`team_id` nullable, `name`, `slug`, unique `[team_id, slug]`) + `kinetix_taggables` morph pivot (unique `[tag_id, taggable_type, taggable_id]`); tag `kinetix-tags-migrations`. Real tags (vs the `TagsInput` field which is just a string array on the record). Team-scoped automatically by `team_id` when `kinetix.teams`.

- **Trait** `HasKinetixTags` (public API): `tags()` = `morphToMany(Tag, 'taggable', 'kinetix_taggables', 'taggable_id', 'tag_id')`. Add to taggable models. (Excluded from phpstan `trait.unused` in `phpstan.neon`, like the other host-consumed traits; `$taggable->tags()` calls in `TagManager` are covered by a `Model::tags()` `ignoreErrors` path entry — follow that convention, NOT inline ignores.)
- **`TagManager`**: `for($taggable)` (names), `suggest($q,$teamId,$limit)` (autocomplete), `sync($taggable,$names,$teamId)` (find-or-create by `Str::slug`, dedup, pivot sync), `findOrCreate`, `all($teamId)`. **`TagRegistry`** allowlist (`resolve($type)` also requires the model `class_uses_recursive` includes `HasKinetixTags`). `KinetixTags::for([...])`.
- **`TagController`** (team-aware `{prefix}/tags`): `GET /` index (a taggable's tags), `GET suggest?q=`, `POST sync`. Resolves taggable via registry; honors host `view` (read) / `update` (write) policy via `Gate::getPolicyFor`. `teamId()` from `request()->route('current_team')` when teams on.
- **`TagFilter`** (table, extends `MultiSelectFilter`): `getOptions()` = all tag names; `apply()` → `whereHas('tags', whereIn slug)` (table model needs the trait).
- **Vue (published)**: `KinetixTags` (props `taggableType`,`taggableId`): chips + autocomplete dropdown (debounced `suggest`) + create-on-Enter + backspace-removes-last; syncs every change. `useKinetixTags(type,id)` → `{tags, loading, load, suggest, sync}`. i18n `tag_placeholder`/`tag_remove`. Tests: `TagsTest` (sync find-or-create + dedup, slug reuse, suggest, index, unregistered 404, TagFilter whereHas), `KinetixTags.spec.ts`. Full guide: `docs/tags.md`.

---

## 29. Kinetix Notification Preferences (optional, opt-in matrix)

Roadmap v0.41.0. Config block `notification_preferences` (`enabled`, `channels` key=>label default mail/database/broadcast, `types` key=>label). Migration `kinetix_notification_preferences` (one row/user, JSON `preferences` = `{type:{channel:bool}}`, only opt-outs stored; tag `kinetix-notification-preferences-migrations`). **Defaults to enabled** so new types/channels are on until opted out. **Self-service.**

- **`NotificationTypeRegistry`** (singleton, seeded from config + `KinetixNotificationPreferences::types([...])`). **`NotificationPreferenceManager`**: `channels()` (from config), `for($user)` (matrix `{channels:[{key,label}], types:[{key,label,channels:{ch:bool}}]}`), `update($user,$type,$channel,$enabled)` (firstOrNew, merge JSON), `allows($user,$type,$channel)` (default true), `channelsFor($user,$type,$channels)` (filter). NOTE: in `stored()`, `first()` then explicit `if null return []` (larastan flags `?->` as `nullsafe.neverNull`).
- **`KinetixNotificationPreferences`** static: `types()`, `allows()`, `channelsFor()` — the gating API for a Notification's `via()`: `return KinetixNotificationPreferences::channelsFor($notifiable, 'orders', ['mail','database']);`.
- **`NotificationPreferenceController`** (team-aware `{prefix}/notification-preferences`): `GET /` index, `POST /` update (validates type ∈ registry, channel ∈ config channels, enabled boolean).
- **Vue (published)**: `KinetixNotificationPreferences` (table: rows=types, cols=channels, `KinetixCheckbox` cells persisting on change). `useKinetixNotificationPreferences` → `{matrix, loading, load, set}`. i18n `notification_prefs_*`. Tests: `NotificationPreferencesTest` (matrix defaults, opt-out persist, unknown type/channel 422, channelsFor filter), `KinetixNotificationPreferences.spec.ts` (uses `findAllComponents(KinetixCheckbox)` + `$emit('change')` — reka checkbox is a `button[role=checkbox]`, not `<input>`). Full guide: `docs/notification-preferences.md`.

---

## 30. Kinetix Saved Views (optional, per-user table presets)

Roadmap v0.42.0. Config block `saved_views` (`enabled`). Migration `kinetix_saved_views` (`user_id`, `team_id` nullable, `view_key`, `name`, JSON `state`, `is_default`; tag `kinetix-saved-views-migrations`). **Self-service** — each user manages only their own. Team-scoped automatically when `kinetix.teams`.

- **Table integration**: `Table::saveViews(?string $key = null)` (key defaults to model class) → `$savedViewsKey` → `TableData.savedViewsKey`. When set, `KinetixTable` renders `<KinetixSavedViews>` in the toolbar. The state captured/restored = `{search, sort, direction, perPage, filters, columns:[visible names]}` (`currentViewState` computed; `applyView()` sets `searchQuery`/`activeFilters`/`visibleColumnNames` then `triggerReload`). Column visibility is client-only; the rest round-trips via the query string.
- **`SavedViewManager`**: `for($user,$key,$teamId)` (default first), `create`/`update`/`delete`, `makeDefault` (clears others), `ownedBy`. `SavedView` model (JSON `state`, bool `is_default`), `SavedViewData` DTO.
- **`SavedViewController`** (team-aware `{prefix}/saved-views`): `GET ?key=` index, `POST` store, `PUT/DELETE {view}`, `POST {view}/default`. Each route 404s views not owned by the user; mutations return the refreshed list.
- **Vue (published)**: `KinetixSavedViews` (reka DropdownMenu: apply on click, star=default, trash=delete, "Save current view" prompts a name + captures the parent's `currentState`; emits `apply(state)`; applies the default on mount). `useKinetixSavedViews(viewKey)` → `{views, loading, load, create, update, remove, setDefault}`. i18n `saved_view*`. Tests: `SavedViewsTest` (store+list, key/user scoping, set-default clears others, foreign-user 404, delete), `KinetixSavedViews.spec.ts` (default-apply on mount + composable create — dropdown content is teleported, assert trigger only). Full guide: `docs/saved-views.md`.

---

## 31. Kinetix Kanban (optional, drag-and-drop board)

Roadmap v0.43.0. Server-driven board over an Eloquent query, like Tables — no migration, no config flag. The move route is **always registered** inside `registerTableRoutes()` (`POST {prefix}/tables/kanban-move`, name `kinetix.tables.kanban-move`), guarded by a signed descriptor.

- **`Kanban` builder** (`Kanban::make($queryOrModel)`): `->statusColumn('status')`, `->statuses(['key' => 'Label' | ['label'=>,'color'=>]])`, `->cardTitle(attr|Closure)`, `->cardDescription(attr|Closure|null)`, `->query(Closure)`, `->heading()`. `toData()` → `KanbanData{heading, columns:[KanbanColumnData{key,label,color,cards:[KanbanCardData{id,title,description}]}], model}` where `model` = `Crypt::encrypt(['model','statusColumn','statuses'(stringified keys),'moveAbility','moveScope'])`. **Enums (v0.69.0)**: grouping goes through `statusKey()` (`BackedEnum`→`->value`, `UnitEnum`→`->name`, else `(string)`) so enum-cast status columns work; the move assigns the plain string (Eloquent re-casts). **Move authorization (v0.69.0)**: the endpoint scopes the lookup with `moveScope` (column=>value wheres from `->moveScope([...])`, 404 outside) and authorizes via `Gate` — `->authorizeMove('ability')` or automatically `update` when the model has a registered policy (403 on deny); no policy + no ability = allowed (compat).
- **Move endpoint**: decrypts the descriptor, validates `status ∈ statuses` (403 otherwise), 400 on bad signature, 404 missing record, then writes `statusColumn`. Mirrors the cell-update guard — only the baked status column + declared statuses are writable.
- **Vue (published)**: `KinetixKanban` (props `kanban`): columns + draggable cards via **native HTML5 DnD** (`draggable`, `@dragstart`/`@dragover.prevent`/`@drop`); optimistic move with revert on failure (`kanban_move_failed` toast) + `router.reload()` on success. Keeps a local reactive copy of columns. i18n `kanban_empty`/`kanban_move_failed`. Tests: `KanbanTest` (grouping into columns, move updates status, status-outside-board 403, invalid-signature 400), `KinetixKanban.spec.ts` (renders columns/cards; drag→drop posts the move). Full guide: `docs/kanban.md`.

---

## 32. Kinetix Calendar (optional, month/week/day event scheduler)

Roadmap v0.44.0, timezone + week/day views + event popup added v0.93.0. Server-driven builder like Kanban — no migration, no routes, no config (read-only display; navigation is client-side). **NOTE: the Vue component is `KinetixEventCalendar`** — `KinetixCalendar` already exists (the date-picker's single-date selector built on reka `CalendarRoot`); do not confuse/overwrite them.

- **`Calendar` builder** (`Calendar::make($queryOrModel)`): `->dateColumn('starts_at')` (default `date`), `->endColumn('ends_at')` (optional, inclusive multi-day/timed), `->title(attr|Closure)`, `->color(attr|Closure|null)`, `->description(attr|Closure|null)`, `->url(Closure)`, `->query(Closure)`, `->heading()`, `->timezone(string|Closure|null)` (default `Support\KinetixTimezone::default()` = `config('app.timezone')`). `toData()` → `CalendarData{heading, timezone, events:[CalendarEventData{id,title,start,end?,allDay,color?,url?,description?}]}` — `start`/`end` are **absolute-instant ISO-8601 datetimes** (`Carbon::setTimezone($tz)->toIso8601String()`, never date-only — v0.93.0 breaking change from the old `toDateString()` shape). `allDay` is auto-detected: true when start (and end, if set) fall exactly at midnight.
- **Timezone model**: since `start`/`end` are absolute instants, ANY timezone re-renders them correctly — the resolved `timezone` is just the *server's suggested default*, sent down as `calendar.timezone`; the Vue `timezone` prop can override it per-instance (e.g. the viewer's own browser zone) with zero correctness risk. Never truncate to date-only server-side again — that's what broke timezone support originally (irrecoverably destroys the instant needed to place an event on the correct local day for a *different* viewer's timezone).
- **Vue `KinetixEventCalendar`** props: `calendar`, `weekStartsOn` (0–6 default 1), `locale`, `timezone?` (overrides `calendar.timezone`), `views?: ('month'|'week'|'day')[]` (default `['month']` — a switcher shows once length>1), `view?`/`v-model:view`, `anchorDate?` (ISO `Y-MM-DD`, initial month/week/day — defaults to today, e.g. for deep-linking), `startHour`/`endHour` (0/24 default, week/day visible hour range), `eventDisplay?: 'modal'|'sheet'` (default `modal`), `sheetSide?` (default `right`), `showEventDetails?` (default `true` — set `false` to rely purely on `@event-click`). Emits `event-click`/`day-click`(month)/`slot-click`(week/day, ISO datetime)/`update:view`.
- **Date math via `@internationalized/date`** (already a dep, no new install): `parseAbsolute(iso, tz)` → `ZonedDateTime` with correct year/month/day/hour/minute in `tz`; `CalendarDate`/`today(tz)`/`toZoned(cdt, tz).toDate()` for the inverse (wall-clock → real instant, used by `slot-click`). **Gotcha**: `CalendarDate`/`ZonedDateTime` use real JS private class fields (`#foo`) — wrapping one in a plain `ref()` triggers Vue's `UnwrapRef` to structurally re-derive the type, losing the `#private` brand and breaking TS (`Property '#private' is missing`). Use **`shallowRef`** instead (also semantically correct — these are immutable, always replaced wholesale via `.add()`/`.subtract()`, never mutated in place).
- **Timezone-label gotcha (real bug, fixed)**: any `Intl.DateTimeFormat` call formatting a "pure calendar concept" (an hour-of-day 0-23, a Y-M-D with no time) MUST pass an explicit `timeZone` (`'UTC'` for hour labels built via `Date.UTC(...)`, or `tz.value` for anything tied to a real instant) — omitting it silently uses the **viewing browser's own local TZ**, which can differ from the calendar's effective timezone and desyncs labels from where events are actually positioned. Caught via a real-Chromium Playwright check (a non-UTC default timezone) — jsdom/happy-dom's default TZ happens to be UTC, so this class of bug is invisible to vitest.
- **Flexbox containing-block gotcha (real bug, fixed)**: absolutely-positioned event blocks in the week/day hourly grid use `top`/`height` percentages — these resolve against the **containing block's own height**, and a flex row's default `align-items: stretch` collapses each day-column's layout-box height to match the *visible* (already-clipped-by-`overflow-y-auto`) height, not its full 24-hour content height. Fix: an explicit inline `height` (`hours.length * 4rem`, matching the `h-16` hour rows) on each day-column div, overriding the stretch.
- **Event details popup**: click → modal (centered, hand-rolled Teleport, same leak-safe pattern as `KinetixConfirmModal`) or **`<KinetixSheet>`** (new standalone, reusable, shadcn-style slide-in primitive — props `open`/`side`(top|right|bottom|left)|`title`|`description`, `#header`/`#footer` slots; same leak-safe Teleport pattern, `immediate:true` on its escape-key watch so Escape works even mounted already-open). Shows color swatch + title + formatted range (`dateStyle:'long'`/`timeStyle:'short'`, both with explicit `timeZone`) + description + "View details" link when `url` set. `@event-click` always fires regardless of the popup.
- **Scroll-to-now (v0.96.0)**: switching into `week`/`day` (via the switcher, mounting directly in that view, or clicking "Today" while already there) calls `scrollToNow()` — computed purely from `nowIndicator.topPct` (so it's a no-op when "now" falls outside `startHour`/`endHour`), scrolling the hourly grid's `overflow-y-auto` container (`hourlyGridRef`) so current time sits roughly a third down from the top rather than defaulting to the scrolled-to-midnight top edge.
- **Event actions (v0.96.0)**: optional per-event actions (edit/delete/custom) — `Calendar::eventActions(array $actions)` (takes `Action[]`, resolved per-record exactly like `Table::recordActions()` via `$action->toData($record)` inside the event-mapping closure) → `CalendarEventData.actions: ActionData[]` (defaults `[]`, omit for a purely read-only calendar). Frontend reuses the **same** action-execution engine as Tables/PageHeader/Infolists: `useActionConfirmation()` (gates `requiresConfirmation` actions behind `KinetixConfirmModal`, everything else runs immediately via `executeAction()` — inertiaVisit/httpRequest/dispatch/url/download/preview), rendered as small icon+label buttons in **both** the modal and the sheet event-detail panels (no separate popover/hover-card — kept simple and identical across both display modes). A defensive `selectedEventActions` computed (`selectedEvent?.actions ?? []`) guards hand-built fixtures (tests, gallery specimens) that predate this field.
- Tests: `CalendarTest` (ISO datetime + timezone shift/closure + allDay detection + description + eventActions resolve-per-record/authorization), `KinetixEventCalendar.spec.ts` (backward-compat month grid, timezone correctness across an ahead-timezone day boundary, view switcher, week/day hourly positioning + all-day banner, modal/sheet/suppressed popup, anchorDate, scroll-to-now on mount/switch/today + out-of-range no-op, event actions render/confirm/dispatch in both modal and sheet), `KinetixSheet.spec.ts`. Full guide: `docs/calendar.md`.

---

## 33. Kinetix Announcements (optional, "what's new" feed)

Roadmap v0.46.0. Config block `announcements` (`enabled`). Migration: `kinetix_announcements` (title, body, level info|feature|fix, nullable `published_at`) + `kinetix_announcement_views` (one row/user, `seen_at`); tag `kinetix-announcements-migrations`. **Per-user unread via a single last-seen timestamp** (an entry is new when `published_at > seen_at`; all new until first open). **Self-service** read; publishing is app-side.

- **`AnnouncementManager`**: `feed($user,$limit=20)` (published-only, newest first, `isNew` flag), `unreadCount($user)`, `markSeen($user)` (updateOrCreate view), `create(title,body,level,publishedAt?)` (defaults `published_at`=now). **`KinetixAnnouncements::publish(...)`** static for seeders/deploys. `Announcement` (casts `published_at`) + `AnnouncementView` models, `AnnouncementData` DTO.
- **`AnnouncementController`** (team-aware `{prefix}/announcements`): `GET /` index (`announcements`+`unread`), `POST seen`.
- **Vue (published)**: `KinetixAnnouncements` (reka Popover, Megaphone trigger + unread badge; opening marks seen → badge clears; items show a "new" dot + level chip + body `whitespace-pre-line` + date). `useKinetixAnnouncements` → `{announcements, unread, loading, load, markSeen}`. i18n `announcements_title/empty/new`. Tests: `AnnouncementsTest` (published-only feed + all-new for fresh user, markSeen clears, re-new after later publish via `$this->travel()`), `KinetixAnnouncements.spec.ts` (badge + mark-seen on open). Full guide: `docs/announcements.md`.

---

## 34. Kinetix Locale / Language switcher (optional)

Roadmap v0.48.0. Config block `locale` (`enabled`, `locales` = `code=>native label`, `store_on_user`, `session_key`). The host app owns the vue-i18n instance (`locale: page.props.locale`); this feature only resolves/applies/persists the active locale + provides the switcher UI. **Auth-optional** (works on the login screen).

- **`LocaleManager`** (singleton): `locales()`/`options()` (`[{code,label}]`), `isSupported()`, `current()` (`App::getLocale()`), `resolve($user?)` (user `locale` column → session → null), `apply($user?)` (`App::setLocale`), `set($code,$user?)` (persist session + user column when `Schema::hasColumn` + `store_on_user`, then `App::setLocale`; returns false for unsupported). `KinetixLocale` static facade (`set/current/options`).
- **`SetKinetixLocale`** middleware (always aliased **`kinetix.locale`**; app adds it to the web group): applies the persisted locale per request; no-ops when disabled / nothing stored. **`LocaleController@update`** `POST {prefix}/locale` (`web` only, no `auth`; team-aware prefix): validates code, `manager->set()`, abort 422 unsupported.
- **Inertia share `kinetix_locale`**: `{enabled, current, locales:[{code,label}]}`. Optional migration `add_locale_to_users_table` (nullable `locale` after `email`, guarded by `hasColumn`), tag `kinetix-locale-migrations`.
- **Vue (published)**: `KinetixLanguageSwitcher` (reka DropdownMenu, `Languages` trigger; prop `showLabel` shows the active code e.g. "EN"; items = locales with `Check` on current). `useKinetixLocale` → `{locales, current, saving, setLocale}` — `setLocale` flips vue-i18n `locale` optimistically + POSTs + `router.reload()`, rolling back on failure; no-ops same locale. i18n `language`. Tests: `LocaleTest` (session+user persistence, 422 unsupported, resolve precedence, apply, options), `KinetixLanguageSwitcher.spec.ts` (trigger a11y + showLabel + composable persist/no-op/rollback — dropdown content is teleported so not asserted). Full guide: `docs/locale.md`.

---

## 35. Kinetix Team Switcher (optional, multi-team dropdown)

Roadmap v0.49.0. Config block `team_switcher` (`enabled`, `teams_relation`='teams', `current_relation`='currentTeam', `name_attribute`='name', `switch_route`='teams.switch', `create_route`=null). **Kinetix does NOT own the Team model** — the official starter kit has no teams; this is convention-based and host-agnostic.

- **`TeamSwitcherManager`** (singleton): `payload()` reads `auth()->user()->{teams_relation}` + `{current_relation}` (via `getAttribute`, so test with `setRelation`), maps each team to `{id, name, url, current}` where `url = route(switch_route, $team->getRouteKey())` guarded by `Route::has` (→ `null` if missing), plus `current` `{id,name}` and `createUrl`. Empty `{enabled:false,…}` for guests / when off. **No backend switch route** — Kinetix delegates to the host's `switch_route`; switching is the host's job (`$user->switchTeam()`).
- **Inertia share `kinetix_teams`** (always shared; payload gated internally). Optional `create_route` → "New team" entry.
- **Vue (published)**: `KinetixTeamSwitcher` (reka DropdownMenu, `Users`+name+`ChevronsUpDown` trigger; items with `Check` on current; `Plus` "New team" when `createUrl`). `useKinetixTeams` → `{teams, current, createUrl, switchTeam}` — `switchTeam` `router.visit(team.url)`, no-ops the current team / null url. i18n `teams_switch/select/new`. Tests: `TeamSwitcherTest` (payload+switch urls+current flag via `setRelation`, disabled/guest empty, null url when route missing), `KinetixTeamSwitcher.spec.ts` (trigger shows current + composable visit/no-op). Full guide: `docs/team-switcher.md`.

---

## 36. Resource Breadcrumbs (auto-derived; complements the starter kit)

Roadmap v0.50.0. The starter kit owns the `<Breadcrumbs>` component — Kinetix does **not** ship one; it auto-derives the *trail* from a Resource and the generator shares it as a page prop. No config block.

- **`Resource::breadcrumbs($operation, ?Model $record): array<{title,href}>`** (in `src/Resources/Resource.php`) for `index`/`create`/`edit`/`show`. Built from: `getNavigationLabel()` (root, links to `{base}.index`), `getRecordTitle($record)` (defaults `name`→`title`→`label`→`#id`; override `$recordTitleAttribute`), `getRouteBaseName()` (defaults plural-kebab of model basename = generator's route names; override `$routeBaseName`). `resolveHref()` uses `RouteFacade::getRoutes()->getByName()` + `parameterNames()` to fill the record key + `current_team` (from `request()->route('current_team')`); try/catch → falls back to `request()->fullUrl()` so it never throws. Last crumb's href = current URL. Create/Edit labels via `__('kinetix.breadcrumb_create'|'breadcrumb_edit')`.
- **Generator (`MakeResourceCommand`)**: every `inertia(...)` action now passes `'breadcrumbs' => {Resource}::breadcrumbs('index'|'create'|'edit', $record?)`; generated Vue pages declare `breadcrumbs?: KinetixBreadcrumb[]` (typed, fed to the host layout's `<Breadcrumbs>` — wiring documented, not auto-imposed). TS type `KinetixBreadcrumb {title,href}`.
- i18n `breadcrumb_create/edit`. Tests: `ResourceBreadcrumbsTest` (route base/label defaults, index/create/edit/show trails, record-title fallback), `MakeResourceCommandTest` (controller emits `breadcrumbs(...)`). Full guide: `docs/breadcrumbs.md`. **No published Vue component** (reuses the starter kit's).

---

## 37. Kinetix Presence / Online indicators (optional, realtime)

Roadmap v0.51.0. Config block `presence` (`enabled`, `channel`='kinetix-presence', `name_attribute`='name', `avatar_attribute`='avatar_url'). Rides on broadcasting (`@laravel/echo-vue` + `configureEcho`); requires `kinetix:install --broadcasting`.

- **`PresenceManager`** (singleton): `channelName()` (team-suffixed `{channel}.{teamId}` when `kinetix.teams` on, resolved from `request()->route('current_team')` ?? `user->currentTeam->getKey()`), `channelPattern()` (auth pattern with `{team}` placeholder), `memberData($user)` → `{id (getKey), name, avatar}`, `state()` → `{enabled, channel}`.
- **Provider**: `registerPresence()` in boot registers `Broadcast::channel($manager->channelPattern(), fn (Model $user) => $manager->memberData($user))` when enabled + Broadcast class exists (no `routes/channels.php` edit needed). Shares `kinetix_presence` = `state()`.
- **Vue (published)**: `KinetixOnlineUsers` (facepile: up to `max`=5 avatars img/initials, `+N` overflow, green dot + `presence_online` count; props `max`/`showCount`/`channel`; renders nothing without a channel). `useKinetixPresence(channel?)` → `{users, count, isOnline, channel}` — joins asynchronously through `joinKinetixPresence()` (`kinetixEcho.ts`: dynamic echo-vue import, module-level refcount, `leave()` at zero; release registered synchronously), wires `here/joining/leaving`, Map keyed by `String(id)`, releases on unmount (v0.276.0; was a static `useEchoPresence`). TS types `KinetixPresenceUser`/`KinetixPresenceState`. i18n `presence_online {count}`.
- **Gallery**: needs `@laravel/echo-vue` aliased to `gallery/stubs/echo.ts` (pre-populates `here()`); `kinetix_presence` added to the inertia stub. Tests: `PresenceTest` (channel name ±teams, pattern, memberData ±avatar, state), `KinetixOnlineUsers.spec.ts` (mock echo-vue fake channel → here/joining/leaving membership + facepile overflow/count). Full guide: `docs/presence.md`.

---

## 38. Kinetix Queue Health widget (optional, Horizon-aware)

Roadmap v0.52.0. Config block `queue` (`enabled`, `queues`=[{connection,queue}] monitored when no Horizon, `poll` ms). **Complements, not replaces, the Horizon dashboard** — a glanceable embeddable widget.

- **`QueueMetrics`** (singleton): `snapshot()` → `{horizon, status, throughput, recentJobs, failedJobs, queues:[{name,connection,size,wait}]}`. `horizonAvailable()` = `class_exists('Laravel\Horizon\Horizon')` + bound MasterSupervisorRepository. Horizon path reads repos **via string class names** (`app('Laravel\Horizon\Contracts\...')`, each wrapped in try/catch → null) so phpstan doesn't need Horizon installed: `MetricsRepository::jobsProcessedPerMinute`, `JobRepository::countRecent/countFailed`, `MasterSupervisorRepository::all` (status running|paused|inactive), `WorkloadRepository::get` (name/length/wait). Fallback: `Queue::connection()->size()` per configured queue + `app('queue.failer')->all()` count. Always returns ints (0 on failure).
- **`QueueController@index`** `GET {prefix}/queue` (team-aware), gated by **`Gate::authorize('viewKinetixQueue')`**. Provider `registerQueue()` defines a default gate `fn => app()->environment('local')` only `if (! Gate::has(...))` (host overrides for prod). Shares `kinetix_queue` = `{enabled, poll}`.
- **Vue (published)**: `KinetixQueueStats` (status badge when horizon; tiles throughput/recent/pending(sum sizes)/failed — throughput+recent hidden without horizon; per-queue rows with wait+size; polls via composable, stops on unmount). `useKinetixQueue` → `{snapshot, loading, failed, load, start, stop}` (interval from `kinetix_queue.poll`; poll=0 → one load). TS types `KinetixQueueSnapshot/Row/Config`. i18n `queue_*`.
- **Gallery**: `/queue` fixture in `http.ts` stub + `kinetix_queue` (poll 0) in inertia stub. Tests: `QueueMetricsTest` (fallback snapshot shape, endpoint 200 authorized + 403 unauthorized — needs `actingAs` since Gate denies guests), `KinetixQueueStats.spec.ts` (composable load/fail + component tiles/status/rows). Full guide: `docs/queue.md`.
- **Failed-job retry/delete (v0.58.0)**: snapshot gains `failed` array. `QueueMetrics::failed($limit=10)` reads `app('queue.failer')->all()` (works ±Horizon; `jobName()` parses `displayName`/`data.commandName` from payload, class_basename). `retry($id)` → `Artisan::call('queue:retry', ['id'=>[$id]])`; `forget($id)` → `app('queue.failer')->forget($id)`. Endpoints `POST {prefix}/queue/retry` + `DELETE {prefix}/queue/failed` (gated `viewKinetixQueue`). `useKinetixQueue` gains `retry`/`forget` (call + reload). `KinetixQueueStats` failed-jobs list (RotateCcw retry / Trash2 delete). i18n `queue_retry` (reuse `remove`/`queue_failed`). Tests: `QueueMetricsTest` configures a `database-uuids` failer + `failed_jobs` table to assert `failed()` parsing + forget endpoint; retry endpoint tested with a no-op id.

---

## 39. Kinetix System Health widget (optional, spatie/laravel-health)

Roadmap v0.53.0. Config block `health` (`enabled`, `poll` ms, default 30000). Same shape as the Queue widget; **complements, not replaces** a health page. spatie/laravel-health is an optional dep (guarded by string-class resolution).

- **`HealthMetrics`** (singleton): `snapshot()` → `{available, status, checkedAt, checks:[{name,label,status,message}]}`. `available()` = `class_exists('Spatie\Health\Health')` + bound `ResultStore`. Reads `app('Spatie\Health\ResultStores\ResultStore')->latestResults()` (try/catch → unavailable); maps `storedCheckResults` (`->name/->label/->status/->shortSummary|->notificationMessage`), `checkedAt` from `->finishedAt->toIso8601String()`. `overallStatus()` worst-of: failed/crashed → 'failed', warning → 'warning', else 'ok'. Status strings from spatie: ok|warning|failed|crashed|skipped.
- **`HealthController@index`** `GET {prefix}/health` (team-aware), gated `Gate::authorize('viewKinetixHealth')`. Provider `registerHealth()` defines default gate `fn => environment('local')` if not already defined. Shares `kinetix_health` = `{enabled, poll}` (reuses TS `KinetixQueueConfig` shape).
- **Vue (published)**: `KinetixHealthStatus` (overall badge ok|warning|failed via `health_status_*`; per-check rows with status icon `CheckCircle2`/`CircleAlert`/`CircleX` + tone + summary; unavailable message when `available===false` && no checks; polls via composable, stops on unmount). `useKinetixHealth` → `{snapshot, loading, failed, load, start, stop}` (interval from `kinetix_health.poll`; poll=0 → one load). TS types `KinetixHealthSnapshot/Check`. i18n `health_*`.
- **Gallery**: `/health` fixture in `http.ts` + `kinetix_health` (poll 0) in inertia stub. Tests: `HealthMetricsTest` (unavailable snapshot without spatie, endpoint 200 available:false authorized + 403 unauthorized via `actingAs`), `KinetixHealthStatus.spec.ts` (composable load + component badge/rows/unavailable). Full guide: `docs/health.md`.

---

## 40. Kinetix Table Repeater (form field — editable table of rows)

Roadmap v0.54.0. `TableRepeater extends Repeater` (`src/Forms/Components/TableRepeater.php`), type `table-repeater`. A repeater rendered as a spreadsheet table (row per item, column per sub-field) with footer summaries + CSV export. **Deferred by default** (rows in form state, saved with the form); **autosave opt-in** via `->relationship()->autosave()`.

- **PHP API**: `columns([...])` (alias of `schema()`), `summarize(['col'=>'sum'|'avg'|'count'|'min'|'max'])`, `exportable()`, `relationship('items')`, `autosave()`, inherits `minItems/maxItems/addActionLabel`. `toData()` adds `summarize`/`exportable`/`autosave` to `FormFieldData`, and when **autosave + relationship + record exists** mints `autosaveToken = Crypt::encrypt(['parent'=>record::class,'key'=>,'relation'=>,'columns'=>allowlist])` (allowlist = schema field names). New `FormFieldData` fields: `autosave`/`autosaveToken`/`summarize`/`exportable`.
- **`TableRepeaterController`** (`src/Forms/`): `store`/`update`/`destroy` decode the token via `resolve()` (validates parent Model + `HasOneOrMany` relation), operate on `$parent->{relation}()`, and `values()` filters payload to the column allowlist (`array_intersect_key`). Routes in `registerTableRoutes()` under `{prefix}/tables/table-repeater` (POST/PUT/DELETE), `kinetix.table-repeater.*`.
- **Vue (published)**: `KinetixTableRepeater` (props `comp`/`modelValue`/`errors`, emits `update:modelValue`). Renders each cell via nested `<KinetixFormSchema>` with **label/description stripped** (`cellColumns`) — reuses all field types; header from `comp.schema[].label`; footer summaries computed client-side; CSV export client-side; add/remove rows. **Autosave**: when `comp.autosave` + `comp.autosaveToken`, add→`create` (sets returned id on row), cell edit→debounced (500ms) `update` per row id, remove→`remove`. `useKinetixTableRepeater` → `{create, update, remove}` (POST/PUT/DELETE to `/tables/table-repeater`). Wired in `KinetixFormSchema` as `comp.type === 'table-repeater'` (circular import OK — same as Wizard). Reuses i18n `add_item`/`remove`/`export`; new `table_repeater_empty`.
- Tests: `TableRepeaterTest` (serialize+summaries, token payload/allowlist, no token without record, autosave create writes only allowlisted cols, update+delete, tampered-token 400 — needs `actingAs`), `KinetixTableRepeater.spec.ts` (headers/rows/empty/add/remove/summary + autosave create; stubs `KinetixFormSchema` + mocks the composable). Full guide: `docs/table-repeater.md`.

---

## 41. Copyable / Revealable inputs + copyable table columns (v0.55.0)

- **TextInput**: `->copyable()` (click-to-copy button) and `->revealable()` (masked/password-style with a reveal toggle — for API keys/secrets); combine for a copyable secret. `FormFieldData.isCopyable`/`isRevealable`. Rendered by **`KinetixCopyableInput.vue`** (relative wrapper: input + `Eye`/`EyeOff` reveal toggle flipping `type` text/password + `Copy`/`Check` button using `navigator.clipboard`, 1.5s copied state). Wired in `KinetixFormSchema` as a more-specific branch **before** the plain text-input (`comp.type==='text-input' && (isCopyable||isRevealable)`).
- **Table columns**: `copyable()` is now on the **base `Column`** (`$isCopyable` + method; `toData` falls back to `$this->isCopyable`), so any column (incl. `TextColumn`) supports it — not just `ColorColumn`. The cells copy on their own through **`primitives/KinetixCopyable.vue`** (REQUIRED for any new copy affordance — never a hand-rolled clipboard button). With slot content the WHOLE value is the trigger (a `<button>`, so `useKinetixRowClick` skips it — copy wins over a clickable row; ghost hover surface, `Copy`→`Check` glyph, reka v4 tooltip `kinetix.copy` → `kinetix.copied`/`kinetix.copy_failed`, `useKinetixAnnounce` politely, assertive on failure); with no slot it is an icon-only labelled button (used beside `url()`/`html()` values, which keep their own clicks). Tooltip uses `disable-closing-trigger` (a click must not close it) + `ignore-non-keyboard-focus` (a tap's focus must not pin it open); a tooltip opened only to confirm closes when the 2s confirmation expires. Clipboard + timer state: `composables/useKinetixClipboard.ts` (`status` idle/copied/failed, `writeToClipboard` with an `execCommand` fallback for insecure http contexts) — `KinetixCopyableInput` uses it too. Infolist entries use it too (`KinetixInfolistEntries`: plain text, badge and color entries are the trigger; a `url()` entry gets the icon-only button beside its link — badge and linked entries previously ignored `copyable()`). The old `copy-to-clipboard` emit chain (cells → `KinetixTableCell` → `KinetixTable.copyToClipboard`) is gone; `KinetixDataTable` never listened to it, so its copyable cells silently did nothing before.
- i18n: reuse `copy`; new `reveal`/`hide`. Tests: `CopyableTest` (TextInput + TextColumn serialization), `KinetixCopyableInput.spec.ts` (copy via clipboard mock with `Object.defineProperty(navigator,'clipboard',…)`, mask→reveal type flip, update:value, no buttons when neither). Docs: `docs/forms.md` + `docs/tables.md`.

---

## 42. Kinetix Media Library (form field — multi-file manager, optional spatie)

Roadmap v0.56.0. `MediaLibrary extends FileUpload` (`src/Forms/Components/`), type `media-library`. Multi-file grid: drag-drop/click upload (reuses the existing `{prefix}/uploads/store` UploadController + signed uploadToken), thumbnail grid, **drag-reorder** (native HTML5 DnD), delete, preview. Multiple + reorderable by default.

- **PHP API**: `collection(name)`, `conversions([...])`, `reorderable(bool)`, inherits disk/directory/image/maxSize/maxFiles/acceptedFileTypes + uploadToken. `toData` adds `mediaCollection`/`mediaConversions`/`isReorderable` to `FormFieldData`. Value = ordered array of `{id?, path?, url, name, size?, mime?, thumb?}` (new uploads carry `path`, existing spatie media carry `id`).
- **Optional spatie/laravel-medialibrary** (`MediaManager`, singleton, guarded by `interface_exists('Spatie\MediaLibrary\HasMedia')` + `is_a`): `usesSpatie($record)`, `items($record, $collection, $conversion?)` (maps `$record->getMedia()` → item array; `[]` without spatie), `sync($record, $collection, $items, $disk?)` (builds ordered id list: keep items with `id`, `addMediaFromDisk($path,$disk)->toMediaCollection()` for new, delete media not in list, `$mediaClass::setNewOrder($ids)`; **no-op without spatie**). `KinetixMedia::items()/sync()` static facade. Host wires hydrate (`fill(['gallery'=>KinetixMedia::items(...)])`) + persist (`KinetixMedia::sync(...)` in update). phpstan.neon ignores `Model::(getMedia|addMediaFromDisk|media)` for `src/Media/MediaManager.php`.
- **Vue (published)**: `KinetixMediaLibrary` (props value/uploadToken/acceptedFileTypes/isImage/maxFiles/reorderable/disabled, emits update:value). Grid: image thumb (`thumb||url`) or `FileText` icon; upload zone (Loader2 while uploading); reorder via dragstart/dragover/drop (guards file-drop vs reorder via `dragIndex`); remove X; preview via `kinetix:preview` CustomEvent (image) or `window.open` (file). Wired in `KinetixFormSchema` as `comp.type === 'media-library'`. i18n `media_add`/`media_uploading`/`media_upload_failed`; reuse `remove`.
- Tests: `MediaLibraryTest` (serialize incl. inherited token, reorderable toggle, manager no-op + facade without spatie), `KinetixMediaLibrary.spec.ts` (grid img/icon, upload appends via fetch mock + `Object.defineProperty(input,'files')`, remove, DnD reorder). Gallery specimen uses data-URI SVG thumbs (offline). **Deferred**: folders, native (non-spatie) variants. Full guide: `docs/media-library.md`.

---

## 43. Kinetix Scheduled Reports (backend — email an Exporter on a schedule)

Roadmap v0.57.0. Config `reports` (`enabled`). **Backend-only** (no Vue). Reuses the Export system.

- **`ScheduledReport`** value object (`src/Reports/`): `make($key)->exporter(class)->frequency('daily'|'weekly'|'monthly'|…)->to(array|string)->subject()->parameters([])->enabled(bool)`. Getters; `getSubject()` defaults to `str($key)->headline()` (Title Case).
- **`ReportRegistry`** (singleton): `register/get/all/due($frequency?)` (due = enabled + frequency match). **`KinetixReports::register()/all()`** facade — register in a provider boot().
- **`ReportRunner`**: `run($report)` → false if no recipients; else instantiate exporter with params, `generate()` writes temp file via `FileWriter` (headings + `resolveExportQuery()->chunk(mapRecord)` + `summaryRow`), `Mail::to(recipients)->send(ScheduledReportMail)`, unlink in finally. **`ScheduledReportMail`** (Queueable Mailable): Envelope subject + htmlString body (i18n `report_mail_intro`/`report_mail_outro`) + `Attachment::fromPath`.
- **`SendReportsCommand`** `kinetix:reports:send {report?} {--frequency=}`: single report by key (FAILURE if unknown) or `registry->due($frequency)`. Registered in `commands()`. Host schedules per cadence (`Schedule::command('kinetix:reports:send --frequency=daily')->dailyAt(...)`).
- Tests: `ScheduledReportTest` (registry frequency/enabled filter, definition defaults, runner emails with attachment via `Mail::fake`, skip no-recipients, command sends due + fails unknown). Full guide: `docs/reports.md`.

---

## 44. Kinetix Mail Templates (editable email templates, DB-backed)

Roadmap v0.65.0. Config `mail_templates` (`enabled`). Migration `kinetix_mail_templates` (key unique, name, subject, body, format markdown|html, variables json, enabled), tag `kinetix-mail-templates-migrations`.

- **`MailTemplate`** model (`src/Mail/`): casts variables→array, enabled→bool. `render($data)` → `{subject, html}`: `interpolate()` replaces `{{ key }}` (regex `\{\{\s*([\w.]+)\s*\}\}`), HTML-escapes values **only for markdown** bodies (`e()`), compiles markdown via `Str::markdown()`; subject is `strip_tags`. `sampleData()` from declared variables.
- **`KinetixMail`** facade: `template($key)` (enabled only), `render($key,$data)`, `send($to, $key, $data)` (Mail::to->send `TemplatedMail`; false if missing/disabled), `test($key,$to,$data)` (sample data + `[TEST]` prefix). **`TemplatedMail`** Queueable Mailable — props `$subjectLine`/`$bodyHtml` (NOT `$html`/`$subject` — those collide with Mailable's native props → phpstan property.extraNativeType).
- **`MailTemplateController`**: index/store/update/destroy (explicit `findOrFail($id)` — implicit route-model binding doesn't resolve for package routes here, gave empty model), `preview` (renders unsaved {subject,body,format,data}), `test`. Gated `Gate::authorize('viewKinetixMail')`; provider `registerMailTemplates()` defines default gate (allow local) + routes `{prefix}/mail-templates` (preview route before `{template}`).
- **Vue (published)**: `KinetixMailTemplates` (list + editor: name/key/subject/format toggle/body textarea/variables rows/preview/send-test; debounced preview via endpoint; auto-opens first template on mount). `useKinetixMailTemplates` → `{templates, load, save, remove, preview, sendTest}`. TS `KinetixMailTemplate`/`KinetixMailVariable`. i18n `mail_*`.
- **vue-i18n GOTCHA (fixed here)**: translation strings must NOT contain literal `{{ }}` (nested-placeholder error) or `@` (linked-message "Invalid linked format") — they crash vue-i18n when the message renders. Reworded `mail_body_hint`, `mail_test_email`, and the pre-existing `editor_tiptap_missing` (had `@tiptap/...`). Gallery surfaced it (compiles messages used by specimens).
- Gallery: `/mail-templates` + `/mail-templates/preview` fixtures in `http.ts` stub. Tests: `MailTemplateTest` (render/escape/html/send/disabled/preview/test/gate — 8), `KinetixMailTemplates.spec.ts`. Full guide: `docs/mail-templates.md`.

---

## 45. Kinetix Timezone Picker (searchable combobox, v0.93.0)

Standalone, publish-only Vue component — no PHP builder, no backend. `KinetixTimezonePicker` (`resources/js/components/`), built on the same Reka Combobox primitives as `KinetixCombobox` (Anchor/Trigger/Portal/Content/Input/Empty/Viewport/Item/ItemIndicator, now also `Group`/`Label` for region headings).

- **Zone list**: `Intl.supportedValuesOf('timeZone')` (~418 IANA zones) — no bundled/maintained zone list. Each zone's `region` = first path segment (`America`, `Europe`, … 10 total, verified via a quick `Intl.supportedValuesOf` sweep); `name` = last path segment with `_`→` ` (e.g. `America/Argentina/Buenos_Aires` → `Buenos Aires`); `offset` via `Intl.DateTimeFormat('en-US', {timeZone,timeZoneName:'longOffset'}).formatToParts()` → `GMT-06:00` reformatted to `UTC-06:00` (parsed to signed minutes for sorting).
- **Props**: `modelValue` (v-model, IANA id), `regions?: string[]|null` (filter to these region prefixes), `display?: 'name'|'offset'|'both'` (default `both` — `'offset'` drops the name entirely, e.g. just `UTC-06:00`), `groupByRegion?` (default `true`, region heading via `ComboboxLabel`), `showCurrentTime?` (default `false` — live clock next to the selection, `setInterval` 30s, cleared `onBeforeUnmount`), `locale?`, `placeholder?`, `disabled?`, `clearable?` (× button, stops propagation so it doesn't reopen the trigger). Sorted by UTC offset then name (within/across region groups).
- **`ComboboxInput` gotcha**: pass `:display-value="(value) => allZones.find(z => z.value === value)?.display ?? ''"` — without it, reopening the combobox shows the raw IANA id (`America/Mexico_City`) in the search box instead of the friendly rendered label, since Reka's Combobox defaults to displaying the underlying value.
- **Region names localized** via `t('kinetix.timezone_region_' + region.toLowerCase())` (10 keys, en/es/fr/pt/zh/ja/ru) — city/region NAMES themselves (`Mexico City`, `Buenos Aires`) are NOT translated (they come straight from the IANA identifier, matching how most real-world timezone pickers work).
- **Cost (v0.276.0)**: the zone list is a module-level cache bucketed by the hour (sorted `{value, region, name, offset, offsetMinutes}`), built only when a picker opens; region filter and display mapping stay per instance; `selected` comes from one `offsetFor(modelValue)`. Mounting N pickers calls `Intl.supportedValuesOf` zero times. No `ComboboxVirtualizer`.
- Tests: `KinetixTimezonePicker.spec.ts` (display modes, region filter/grouping, selection emit, clear, current-time toggle, `Intl.supportedValuesOf` call counts). Full guide: `docs/timezone-picker.md`.

---

## 46. Kinetix Cookie Consent (optional, simple accept/decline bar, v0.97.0)

Config-only feature (no migration/route/controller) — comparable in scope to
`spatie/laravel-cookie-consent`: a **simple accept/decline bar**, NOT a
granular per-category (necessary/analytics/marketing) consent manager.

- **Config** `kinetix.cookie_consent`: `enabled` (default false), `cookie_name`
  (default `kinetix_cookie_consent`), `expiry_days` (default 365), `position`
  (`'bottom'`|`'top'`, default bottom), `policy_url` (optional link shown in
  the bar). Shared to Inertia as `kinetix_cookie_consent` (mirrors the
  `kinetix_impersonation`/`kinetix_health` shape — a thin config-only prop, no
  business logic in the share closure).
- **Visibility is resolved entirely client-side** (mirrors `useKinetixAppearance`'s
  direct `document.cookie` read/write, not a server round-trip):
  `useKinetixCookieConsent()` → `{ config, visible, checkConsent, accept, decline }`.
  `visible`/`checked` are MODULE-LEVEL SINGLETON refs (same rationale as
  `useKinetixAppearance`'s `appearance` ref — a mount-once, app-wide banner).
  `checkConsent()` (called `onMounted`) reads the configured cookie; absent →
  show. `accept()`/`decline()` write `accepted`/`declined` for `expiry_days`
  days and hide the bar.
- **`<KinetixCookieConsent>`** — zero props, mount once in the root layout.
  Renders nothing if `config.enabled` is false. shadcn Card-style bar,
  `position:fixed` bottom/top, `Transition` fade+slide. Reads consent
  server-side via `request()->cookie(config('kinetix.cookie_consent.cookie_name'))`
  if a project needs to conditionally render a script tag.
- **Gallery gotcha**: `position:fixed` content escapes the `#specimen` crop
  the screenshot tooling uses (like teleported popovers) but needs no click to
  show — added a new `Specimen.fullPage` flag (`scripts/screenshots.mjs`) for
  this case, since the existing `openSelector` full-page path always fires a
  click first (which would have hidden the bar via its own accept/decline
  button before the screenshot).
- i18n `cookie_consent_message`/`cookie_consent_policy_link`/`cookie_consent_accept`/
  `cookie_consent_decline`. Tests: `useKinetixCookieConsent.spec.ts`,
  `KinetixCookieConsent.spec.ts`. Full guide: `docs/cookie-consent.md`.

---

## 47. Kinetix Reports Center (queued, DB-tracked, cancellable report generation, v0.98.0)

New namespace `Happones\Kinetix\ReportsCenter` (`src/ReportsCenter/`), config
`kinetix.reports_center` — deliberately separate from the existing, untouched,
email-only `Happones\Kinetix\Reports`/`kinetix.reports` (see §43). That system
emails a report on a cadence with zero persistence; this one tracks every run
in the DB with live progress, cancellation, retry, and a downloadable file.

- **`Report`** (`extends Exporter`, unchanged `query()`/`getColumns()`/`chunkSize()`/
  `format()`/`queue()`) adds `label()`/`description()` (launcher display),
  `estimatesTotal()` (default `true` — gates an upfront `COUNT(*)` for a real
  percentage; `false` skips it, `processed_rows` still increments but no %),
  and `schedule($at?, $launchedBy?, $parameters, $reportScheduleId?): ReportRun`
  — the tracked dispatch entry point. `export()` is **overridden** to redirect
  into `schedule()` (a stray call to the inherited `Exporter::export()` would
  silently bypass all tracking). `kinetix:make-report {name}` generates one
  straight into `discover_path` (default `app/Kinetix/Reports`).
- **Migrations**: `kinetix_report_schedules` (recurring **definition** — `report_class`,
  `frequency` enum-string `once|daily|weekly|monthly`, `parameters` json,
  `enabled`, `next_run_at`/`last_run_at`, plain `created_by_id` FK —
  **not** a morph pair, matches `Comment::author()`'s plain-`belongsTo`-to-the-
  configured-auth-model convention, not `Activity::causer()`'s real morph)
  and `kinetix_report_runs` (an **execution** — `status` enum-string, `processed_rows`,
  `total_rows`/`percent` nullable = indeterminate, `disk`/`path`/`file_name`,
  `expires_at`, plain `launched_by_id`).
- **`ReportRunStatus`** enum implements `HasColor`+`HasLabel` (auto-resolved by
  `TextColumn::badge()` — zero frontend color logic needed): `Pending|Running`
  →gray/info, `Completed`→success, `Failed`→danger, `Cancelled`→gray.
  `isCancellable()` (Pending|Running), `isRetryable()` (Failed|Cancelled).
- **`ReportRunJob`** mirrors `ExportProcessor`'s verified chunk-and-write shape,
  plus: a lightweight raw `status` column read at the top of `handle()` (no-op
  if already cancelled before pickup) **and once per chunk** inside the
  `chunk()` callback — returning `false` from that callback is standard
  `Builder::chunk()` behavior and halts iteration cleanly. This is **cooperative
  cancellation**: the job's own loop breaks early, it does **not** kill the
  queue-worker process, which works identically across every queue driver
  (database/Redis/SQS/Horizon) with no driver-specific job-deletion support
  needed. Progress (`processed_rows`/`percent`) is persisted via a raw
  `DB::table()->update()` once per chunk (not per row). On success:
  `expires_at = now()->addDays(retention_days)` — a real, row-backed expiry
  (unlike the plain Export/GDPR download links, which have none). `handle()`'s
  own catch **re-throws** (lets `$tries`/`backoff` retry transient errors);
  only the `failed()` lifecycle hook writes `status=Failed`. "Retry" (frontend
  action) dispatches a **fresh** `ReportRun` row+job — it does not reuse
  Laravel's own per-job retry, which stays reserved for transient failures.
- **`ReportRegistry`** — the **one deliberate exception** to Kinetix's otherwise
  universal explicit-`::register()`-in-a-provider convention (verified: every
  other registry in the codebase is manual-only). Hybrid: `discover($directory,
  $namespace)` (additive directory scan for `Report` subclasses, default wired
  to `config('kinetix.reports_center.discover_path')` = `app_path('Kinetix/Reports')`
  — exactly where `kinetix:make-report` output lands, zero extra host wiring)
  + `register($class)` (manual, for classes living elsewhere). Stable identity
  is the FQCN (`report_class` column); the frontend-facing id stays the
  existing `Crypt`-encrypted `token()`/`fromToken()` inherited from `Exporter`.
- **Route-model-binding gotcha** (verified root cause, fixed everywhere in this
  module): `tests/TestCase.php` strips `SubstituteBindings` for all test
  routes, so an implicit `cancel(ReportRun $run)`-style type-hint silently
  resolves to an **empty** model under test, not the real row. Controllers
  here use `Request $request` + `$request->route('run')` + `->whereKey()->firstOrFail()`
  instead (the established `WebhookController` pattern) — no Kinetix
  controller uses bare Eloquent route-model-binding type-hints for this reason.
  `download()` is route-model-bound + Gate-checked (not the Crypt-token
  pattern the plain Export/GDPR downloads use) specifically to get a real
  `expires_at` guard.
- **Config** `kinetix.reports_center`: `enabled`, `discover_path`/`discover_namespace`,
  `poll` (ms, shared to Inertia as `kinetix_reports_center`), `retention_days`.
  No separate disk key (reuses `KinetixDisk::name()`) or queue-connection key
  (reuses the per-class `Report::queue()` override) — both already the one
  global/per-class precedent `Exporter` established.
- **Commands**: `kinetix:report-schedules:dispatch-due` (host schedules every
  minute — Kinetix doesn't own cron, same convention as `kinetix:reports:send`;
  advances `next_run_at` via `ReportFrequency::next()`, `once` self-disables
  after firing), `kinetix:report-runs:prune {--days=}` (deletes file+row for
  expired completed runs, row-only for old failed/cancelled ones).
- **Vue**: `KinetixReportLauncher` (card per discovered type, "Run now"),
  `KinetixReportRunsTable` (`useKinetixReportRuns()` + unmodified `<KinetixTable>`
  — its own `usePoll` only activates when `table.poll` is set, which this
  definition deliberately leaves unset so the composable's external polling
  and the component coexist with zero conflict; cancel/retry/download are
  ordinary `Table` row `Action`s, not bespoke composable methods), `KinetixReportSchedules`
  (same + create/edit form), `KinetixReportsCenter` (thin Reka-tabs wrapper
  around all three — both standalone components AND the wrapper are shipped,
  either is a valid integration point). All three take zero props.
- **Idle polling (v0.276.0)**: `ReportRunController@index` returns
  `[...Table::toArray(), 'hasActive' => bool]` (TS `KinetixReportRunsPayload`).
  `hasActive` runs on the SAME base query as the table (`forCurrentTeam()` +
  `whereIn('report_class', runnableClasses())`) with
  `whereIn('status', ReportRunStatus::active())->exists()` — never a separate,
  unscoped query (another team's or a hidden report's run must not keep a list
  polling). The retry row action carries `->dispatch('report-runs-changed')`
  (fires before the request, client event `kinetix:report-runs-changed`);
  `useKinetixReportTypes` dispatches it after a launch. `useKinetixReportRuns`
  polls through `useKinetixPolling` at `max(poll, 60s)` while `hasActive` is
  false (missing = active), full speed for 2 grace ticks after the event, and
  only reassigns `table` when the JSON changed.
- **Vitest gotchas hit while testing these**: a mock composable returning a
  plain `{value: [...]}` object (not a real `ref()`) breaks `v-for` — Vue's
  template unwrapping only recognizes genuine `Ref` instances. `vi.hoisted()`
  callbacks run at true hoist time, before ES imports resolve — calling
  `ref()` inside one throws; a plain top-level `const` declared before
  `vi.mock(...)` works instead, since only the mock's *registration* is
  hoisted, not its factory's execution timing. `shallowMount` auto-stubs
  third-party primitives too (Reka `TabsRoot`/etc.), hiding their slotted
  content — use `mount()` with *targeted* `global.stubs` for your own child
  components only.
- Tests: `ReportRunJobTest` (happy path + `expires_at`, mid-chunk cancel via a
  `DB::listen()` query-counting technique, cancel-before-pickup no-op, failure
  only via `failed()`), `ReportRegistryTest` (manual+discover dedup, rejects
  non-`Report` classes), `DispatchDueReportSchedulesCommandTest`,
  `ReportRunControllerTest` (incl. `hasActive` + retry dispatch),
  `ReportsCenterTeamScopingTest` (`hasActive` per team). Full guide: `docs/reports-center.md`.

---

## 48. Kinetix Confidential Fields (encrypted, masked model attributes, v0.99.0)

New namespace `Happones\Kinetix\Confidential` (`src/Confidential/`), config
`kinetix.confidential`. Field-level encryption for Eloquent string attributes,
masked by default, revealed for a short session window after password
confirmation. Zero new Composer dependencies — `openssl_encrypt`/`decrypt`
(`aes-256-gcm`) + Laravel's own `Crypt`/`Hash`/`Cache`/`Session`.

- **Key design decision**: enforcement lives entirely in a custom Eloquent
  cast (`ConfidentialCast implements CastsAttributes` — the first custom cast
  in this codebase, confirmed via `grep -rln "implements CastsAttributes" src/`
  returning zero prior hits), NOT in any UI layer. Every consumer (Table,
  Infolist, Blade, API Resource, an Exporter/Report column, tinker) sees the
  already-masked-or-real value transparently just by reading the attribute —
  one enforcement point protects everywhere. `TextColumn::confidential()`/
  `TextEntry::confidential()` are UI-only affordance flags (a padlock icon,
  surfaced as `isConfidential` on `ColumnData`/`InfolistEntryData` following
  the exact pattern every prior column/entry field used, e.g. `TextColumn`'s
  `isBadge`) — removing the flag does not weaken security.
- **Performance-driven key architecture** (the part explicitly asked for):
  NOT one Data Encryption Key (DEK) per row — that would mean a KMS-backed
  driver gets network-called once per confidential value on every rendered
  row. Instead: one "current" DEK at a time, tracked in
  `kinetix_confidential_keys` (`key_id`, `driver`, `wrapped_key`, `is_current`,
  `retired_at` — the only migration this feature needs), generated via
  `kinetix:confidential:rotate-key`. `ConfidentialManager::currentKey()`
  unwraps it once and **caches the raw bytes** (`Cache::remember`, TTL
  `kinetix.confidential.key_cache_ttl_minutes`) so a KMS round-trip happens
  at most once per cache window, not once per field. Every encrypted
  envelope embeds the `key_id` it was encrypted under, so rotation never
  breaks decrypting older data (`dataKeyFor($keyId)` resolves + caches any
  historical key too).
- **`ConfidentialCipher`** — byte-level `aes-256-gcm` encrypt/decrypt, storing
  a self-contained JSON envelope (`{v,k,iv,tag,c}`) in the host's own column
  (no schema change beyond `TEXT`/`LONGTEXT`). `decrypt()` **fails gracefully**:
  a stored value that isn't valid envelope JSON is treated as legacy
  plaintext (masked/returned as-is, not a crash) — this is what makes
  retrofitting the cast onto an already-populated column safe by default.
  `kinetix:confidential:encrypt-existing {model} {--column=*} {--chunk=500}`
  migrates such a column in place (chunks through, re-assigns each column to
  itself inside `Confidential::revealed()` so the read isn't masked, then
  `save()` round-trips it through `set()` to actually encrypt it).
- **`KeyManager` interface** (`generateDataKey()`/`unwrap()`) — the first
  genuine interface-based pluggable driver in this codebase (confirmed
  `KinetixDisk` is a plain static helper over `Storage`, not a contract, and
  `ActivityLogger::usesSpatie()` is an internal `match` branch, not a
  swappable object). Ships `LocalKeyManager` only (wraps via the app's own
  `APP_KEY` through `Crypt::encryptString()`/`decryptString()`, zero network
  calls). `config('kinetix.confidential.key_manager')`: literal `'local'`
  binds `LocalKeyManager`; any other value is treated as a class-string and
  bound directly — so a host supplies their own AWS/GCP KMS or Vault Transit
  driver with **zero shipped cloud SDK dependency**. Documented (not built)
  AWS KMS example in `docs/confidential.md`.
- **`ConfidentialManager`/`Confidential` facade** (mirrors the
  `KinetixActivity`/`KinetixReportsCenter` static-facade-over-a-service
  style): `isUnlocked()` checks a process-local override stack first (for
  `revealed()`, below), then a session-stored `unlocked_at` timestamp + TTL
  (`kinetix.confidential.reveal_ttl_minutes`) — mirrors
  `ImpersonationManager`'s `session()->put/has/forget` storage shape (the
  only existing session-flag precedent in the codebase), adding the TTL
  check it doesn't have. **Load-bearing detail**: outside an active
  cookie-backed HTTP session (e.g. inside a queued job), `session()` resolves
  a fresh, empty, per-process store that was never populated by `unlock()` —
  so `isUnlocked()` naturally returns `false` there with zero special-casing.
  This means **Reports Center/Exporter queued jobs mask confidential columns
  by default** — a real, deliberate security property, not a gap.
  `unlock(password)` reuses GDPR's exact `Hash::check($password,
  $user->getAuthPassword())` idiom, gated by `Gate::allows('revealKinetixConfidential')`
  (same one-gate-per-module, allow-local-by-default convention as every
  other optional module). `revealed(Closure $callback)` is a process-local
  escape hatch (mirrors `Model::withoutEvents()`) for an explicitly-
  authorized, synchronous backend code path that needs real values outside
  the session/UI flow — used by the `encrypt-existing` command above.
  `unlock()`/`lock()` each log through `KinetixActivity::log()`
  (`ImpersonationManager::log()`'s exact call shape — the only other
  programmatic, non-trait-observer caller of that facade in the codebase).
- **`HasConfidentialAttributes`** concern — deliberately thin (confirmed
  `casts()` is never composed via traits anywhere in this codebase; every
  model declares it standalone). Doesn't touch `casts()` — adds one static
  helper, `confidentialColumns()`, introspecting `getCasts()` for
  `ConfidentialCast::class` entries, for a host's own audit tooling.
- **Vue**: `<KinetixConfidentialUnlock>` (zero props, mount once in a
  layout header — padlock button, opens a shadcn `Dialog` password prompt,
  shows a live countdown + "Lock now" once unlocked). `useKinetixConfidential()`
  reads the `kinetix_confidential` shared prop (`{enabled, ttlMinutes,
  unlockedUntil}`); `unlock()`/`lock()` POST then `router.reload()` (so any
  already-rendered masked Table/Infolist values refresh too — server-side
  truth is always re-checked by the cast on every request; the frontend
  countdown is cosmetic only). A masked `KinetixTableCell.vue`/
  `KinetixInfolistEntries.vue` cell's own small lock icon calls a shared,
  module-level `requestConfidentialUnlock()` (not a fresh composable/interval
  per cell) to open the same dialog instance.
- **Limitations documented, not built**: string attributes only; masking
  doesn't preserve separators (`123-45-6789` → `•••••••6789`, not
  `•••-••-6789`); confidential columns shouldn't be `->searchable()`/
  `->sortable()` (ciphertext is unique per row even for identical plaintext —
  a fresh random IV every time — so DB-level comparison is meaningless; a
  blind-index/HMAC companion column is the documented future extension);
  one global keyring in v1, not per-team (a natural future extension given
  Kinetix's existing team-scoping conventions elsewhere).
- Tests: `ConfidentialCipherTest` (round-trip, tamper detection, legacy-
  plaintext fallback), `LocalKeyManagerTest`, `ConfidentialManagerTest`
  (unlock/lock/TTL-expiry via `Carbon::setTestNow()`/`revealed()`/activity
  logging), `ConfidentialCastTest` (mask/reveal, colon-argument overrides),
  `ConfidentialControllerTest`, `ConfidentialRotateKeyCommandTest` (rotation
  keeps old envelopes decryptable), `ConfidentialEncryptExistingCommandTest`.
  Full guide: `docs/confidential.md`.

---

## 49. Kinetix Help Center (in-app manual from markdown, v0.168.0 localized)

Markdown files in a HOST-owned directory (`kinetix.help.path`, default `resources/help`) become permission-gated articles with search, TOC, screenshots and Spotlight results. Slug = filename minus `.md` (`NN-` prefix orders); FLAT front matter only (`title`/`group`/`icon`/`order`/`permission` — no YAML dep); `README.md`/`_*.md` ignored. Rendering: `Str::markdown` with `html_input=strip` + `allow_unsafe_links=false`; `<!-- kinetix:can x -->…<!-- /kinetix:can -->` blocks stripped on the RAW markdown pre-render (the renderer eats comments); a gated ARTICLE 404s and vanishes from index+search (never 403 — no existence leak).

- **Locale is a first-class ARGUMENT, never ambient (REQUIRED pattern for any content-by-language feature)**: `HelpManager::articles/find/render/search/localizedPath(..., ?string $locale = null)`; `locale(?string $requested)` validates against `supportedLocales()` (`help.locales` → Locale module's locales → variants discovered on disk + app/fallback locale) so untrusted input can neither pick files nor widen the cache keyspace. Resolution chain `{slug}.pt_BR.md` → `{slug}.pt.md` → `{slug}.{help.fallback_locale}.md` → `{slug}.md`, walked ONCE by `resolveFile()` (returns path + the locale actually written). `HelpArticle` carries `locale` + `isFallback`; `help.hide_untranslated` drops fallbacks from index/search/show. Endpoints take `?locale=` and answer with `Content-Language` + `Vary` (URL varies per language → no cache can cross-serve). `show` also returns `requestedLocale` + `availableLocales`.
- **Per-locale index (perf)**: `index(locale)` builds metadata AND the plain-text search corpus in ONE read per article (search used to re-read every file per keystroke: 2N reads → 0). Memoized per request keyed `locale@fingerprint` (mtimes) so a long-lived worker can't serve a stale index; `help.cache.strategy` = `fingerprint` (default; instant invalidation) or `ttl` (no stat per request, `Cache::remember` owns expiry — no memo). Manager bound as a SINGLETON in `registerHelp()` so endpoints + Spotlight share the index. Rendered HTML is NEVER cached (per-user gating).
- **Screenshots per language**: `render()` rewrites `src="screenshots/x.png"` to the streaming route WITH `?locale=` (the article's own locale); the controller tries `{prefix}/{locale}/{name}` → `{prefix}/{name}` on the disk, then `{help.path}/screenshots/{locale}|/{name}` locally. `kinetix:help-screenshots --locale=es` stores a localized set.
- **Vue (published)**: `KinetixHelpCenter` (grouped cards/list + 250ms debounced server search) and `KinetixHelpArticle` (body + TOC + prev/next). Both follow the app language THROUGH `useKinetixHelp`, which sends `?locale=`, caches per language client-side (module-level Maps + `clearKinetixHelpCache()` — specs must call it plus `enableAutoUnmount`, since each instance watches the locale) and **re-fetches on a locale switch** (an Inertia `router.reload()` re-renders the page component WITHOUT re-running `onMounted`, so a mount-only fetch left the manual stale — never fetch localized content only on mount). Untranslated content is marked, never silently swapped: `lang` attribute + badge on the index, `lang`/`dir="auto"` + notice on the article, and chips (`availableLocales`) to read ONE article in another language without touching the app locale (`hide-language-switcher` opts out). TOC anchors are Unicode-aware (`\p{L}\p{N}` + Latin-only diacritic folding — an ASCII `\w` rule erases Cyrillic/CJK/Arabic headings into identical ids; Arabic marks are NOT stripped, `إ` is not a decorated `ا`).
- **Commands**: `kinetix:make-help-page` (pages + sample article; `--locale=es [--from=slug]` scaffolds variants with front matter verbatim + heading skeleton + TODO markers), `kinetix:help-status [--locale=* --strict]` (coverage matrix, CI gate), `kinetix:help-screenshots [--only --locale --keep-local]`. Tests `HelpTest`, `HelpCommandsTest`, `KinetixHelpCenter.spec.ts`, `KinetixHelpArticle.spec.ts`, `useKinetixHelpToc.spec.ts`. Skill `kinetix-help`; guide `docs/help-center.md`.

## 50. Kinetix Lightbox (media viewer, v0.258.0)

One viewer for every image Kinetix shows. `KinetixLightbox` (controlled: `v-model:open` + `v-model:index` + `items`) on Reka `Dialog*` — focus trap, Escape, focus returned to the trigger, scroll lock — with sub-parts `Lightbox/LightboxToolbar|LightboxSlide|LightboxThumbnails`. Items `{ url, type?, thumbnail?, alt?, caption?, description?, downloadUrl? (false hides), downloadLabel?, origin? }`; `type` auto-detects image/pdf/other so one gallery can mix them.

- **One host, three entry points (REQUIRED — never mount a viewer per surface)**: `<KinetixFilePreview />` (the layout host) opens a `KinetixLightbox` for the `kinetix:preview` window event (single-file `{url,type,label}` AND gallery `{items,index,options}` shapes — `normalizePreviewDetail()`), for `openKinetixLightbox(items, {index, options})` (cancelable dispatch; unhandled → new tab, so a trigger never does nothing) and for clicks on `[data-kinetix-lightbox="group"]` (document delegation, skips `defaultPrevented` and modified clicks, `:bind="false"` off). Its props are the app-wide option defaults (`undefined` defaults so an omitted option keeps the viewer's own); an event's `options` override them per opening. New image surfaces call `openKinetixLightbox` or render `KinetixLightboxImage` — never dispatch a hand-built event or embed their own dialog.
- **Groups**: `collectLightboxGroup(trigger, scope?)` collects same-value triggers in document order inside `scope` → closest `[data-kinetix-lightbox-scope]` → document. Components register their item for their trigger in a module WeakMap (`registerLightboxItem`), plain markup is read from `data-src`/`href` + inner `<img>` + `data-caption|description|type|download-url`. `ImageColumn::preview(gallery: true)` groups `kinetix-column:{name}` scoped to `table`; `ImageEntry::preview()` groups `kinetix-infolist` scoped to `[data-kinetix-infolist]` (KinetixInfolist root); `KinetixMarkdownContent` (`lightbox` prop; unset = `kinetix.lightbox.markdown` config, default true, shared as `kinetix_config.lightbox.markdown` and read through `useKinetixMarkdownLightbox()`; `KinetixHelpArticle`/`KinetixDocs` thread the same prop, declared with `undefined` defaults so "unset" survives Boolean casting — v0.259.0) makes non-linked `<img>` keyboard buttons (`role=button`, `tabindex=0`, `aria-label` "View {alt}") and opens the document's images as one gallery (caption: figcaption → title → alt).
- **Motion**: open/close is a FLIP from `item.origin` (`lightboxFlipFrames()`: uniform scale + centered `clip-path` inset so an `object-cover` thumbnail matches, origin's corner radius) via WAAPI on the `<img>`; only if the image arrives within 600ms, the origin is on screen, and not zoomed; the close animation uses `fill: forwards` and closes after `finished`. Paging uses the `slide-left`/`slide-right` presets of `useKinetixTransition` (added for this). Everything goes still under `useKinetixReducedMotion()`.
- **Gestures (`useKinetixLightboxGestures`)**: one pointer model — 8px drag threshold; zoomed → pan (clamped to the stage), else horizontal = page (15% width or 0.4px/ms; rubber-band at the ends without `loop`), vertical = dismiss (overlay fades with `dismissProgress`); pinch/wheel/double-tap zoom around the point (`offset' = p − (p − offset)·ratio`, assumes media centered with `origin-center`); a non-moving release is a tap → closes only off `[data-lightbox-media], button, a, object`. Stage is `touch-none`.
- **Theme**: the content carries `class="dark"` + `[color-scheme:dark]`, scoping the HOST's dark tokens to the viewer, so toolbar buttons are plain `buttonVariants({ variant: 'ghost' })` in both modes — no raw white/black on controls. The trigger's hover overlay (`bg-black/30` + white icon over an arbitrary photo) is the one exception.
- **Rotate + slideshow (v0.260.0)**: rotation lives in `useKinetixLightboxGestures` (`rotation` accumulated in degrees, never wrapped, so a turn never spins back; `fit` = extra scale for a quarter turn measured from the slide's content box; `transform` = `translate → rotate → scale(scale·fit)`, so pan stays in screen space; bounds swap width/height on odd quarters; `resetAll()` on item change, `reset()` = zoom only). No FLIP home while rotated. Slideshow: `playing` + one `setTimeout` restarted on every `current` change (`cycle` keys the CSS progress bar so it restarts with it), wraps regardless of `loop`, pauses while `gesturing`/tab hidden, stops when zoomed in, `show(next, false)` = no live-region announcement per slide (APG carousel), `autoplay` ignored under reduced motion. Toolbar renders `buttons` IN ORDER (v-for) and hides zoom buttons below `sm` so 320px keeps one row.
- **A11y**: `DialogTitle` = caption/alt/`title`/"Media viewer"; `DialogDescription` = position; the viewer div is focused on open (arrows work at once); every icon button translated (`lightbox_*` ×7 locales); position + caption announced on user paging only; thumbnails `aria-current` + border (not color alone); ←/→ Home/End +/−/0, r / Shift+R.
- Tests `KinetixMarkdownLightboxConfig.spec.ts` + `LightboxShareTest` (config switch, prop precedence), `KinetixLightbox.spec.ts` (viewer, helpers, host delegation, Markdown, ImageCell), `KinetixFilePreview.spec.ts`, `PreviewDownloadTest`. Gallery specimens `lightbox-thumbnails` / `lightbox-open`. Skill `kinetix-lightbox`; guide `docs/lightbox.md`.

## 51. Tabs and wizard steps in the query string (v0.263.0)

UI state that should survive a reload goes through `useKinetixQueryParam` (REQUIRED — never hand-roll `history.replaceState`): `readQueryParam`, `writeQueryParam` (`router.replace` with `preserveState`/`preserveScroll`, `history.replaceState` fallback; skips a no-op write; keeps foreign params + hash), `requestedIndex(children, param)` (own `urlKey`, or a nested group with the SAME `queryParam` that owns the key → `?tab=address` opens outer + inner).

- **Server decides**: `Tabs` (forms + infolists) and `Wizard` emit `queryParam` (`QueryStringKeys::param()`: per-group `persistInQueryString()` / `persistStepInQueryString()` `string|false` wins, else `config('kinetix.forms.query_string.tabs|steps', true)` — the `true` fallback keeps old published configs on) and each child's `urlKey` (`QueryStringKeys::assign()`: `Tab/Step::key()` → `Str::slug(heading)` → `tab-N`/`step-N`, deduped `-2`). Keys ALWAYS assigned (v0.266: tours target them); the URL param only when persisted. Hidden children take no key.
- **Client**: `KinetixFormTabs` (`queryParam` prop from `KinetixFormSchema`), `KinetixInfolistEntries` (per-entry initial map) and `KinetixFormWizard` read on setup and write on every change (clicks AND error jumps). `flat` (= modal-hosted) disables both. The wizard clamps the URL step to the first step failing `beforeNext` and rewrites the URL when held back. `KinetixRelationManagers`' `?relation=` uses the same helpers.
- Tests `KinetixQueryStringTabs.spec.ts`, `QueryStringTabsTest`. Gallery specimens `layout-tabs`, `infolist-tabs`, `form-wizard`, `form-wizard-filled` (stub `router.replace` swaps the URL). Docs `docs/forms.md#tabs-in-the-query-string`, `docs/infolists.md`, `docs/wizard.md`.

---

## 52. Import rows validate like a FormRequest (v0.264.0)

The queued `ImportProcessor` only maps rows and counts; the per-row pipeline lives in `Importer::processRow()` (REQUIRED — never validate in the job): `prepareRow()` → `record()` (resolves via `resolveRecord()` once per row, memo live only inside `processRow()`, only when `rules()`/`after()` are overridden or `$validateUsing` is set) → `validateRow()` (validator from `RowValidatorSource` or empty, then `addRules()` column rules and `rules()` SEPARATELY so a field's rules accumulate, `setCustomMessages(messages())`, `addCustomAttributes(column labels + attributes())`, `after()`) → `importRow()` with the prepared row.

- **Job**: each row in `DB::transaction()` (savepoint) inside the chunk transaction when `usesTransactionPerRow()` (`$transactionPerRow` ?? `kinetix.imports.transaction_per_row`, default true). EVERYTHING per row is in one `try` — a bad rule (`validateFoo does not exist`) must fail the row, never the job. `failureReason()` joins every validation message. `->sensitive()` columns are blanked in the failed-rows CSV by their mapped header index. The job sets `forUser()` from the recipient.
- **`RowValidatorSource`**: FormRequest → `Request::create('/', 'POST', $row)` + a bound `Route` with the record as `snake(model basename)` and `record`, user resolver = importer user, `createFrom()`, then `prepareForValidation()` + `getValidatorInstance()` via `Closure::call` (no `authorize()`); prepared row = `$request->all()`. Form/Resource → `Form::make($record)` (Resource: `::form(...)`), filled from the record (else `model()`), `makeValidator($row)`.
- **`ImportColumn`**: `rules()` splits piped strings (also inside lists) like `ValidationRuleParser`; accepts objects/closures. `normalize()` = `ascii()->lower()->[^a-z0-9]` strip. `labelKey()` translates at read time and matches in every `kinetix.locale.locales` locale + fallback; `label()`/`labelKey()` last call wins. `aliases()` = `guess()`.
- **Template**: UTF-8 BOM + `fputcsv` empty escape; `getTemplateDownloadName()` (final) appends `.csv` — used by the controller AND `settings()->template`. `FileReader::skipByteOrderMark()` on both CSV read paths.
- **UI**: the modal-surface cap sits on the ScrollArea **viewport** (`viewportClass`), never the root (viewport `size-full` vs a max-height-only parent = auto → list runs over the footer). Notification sound: `audio.play().catch(() => {})`.
- Tests `ImportRowValidationTest` (fixtures `RowEmployee*`), `ImportStartTest` (BOM, extension), `KinetixImporter.spec.ts` (viewport cap), `kinetixNotifications.spec.ts` (autoplay). Docs `docs/import-export.md#validating-rows`, `#translated-templates`.

---

## 53. Action hooks and tour i18n/versions/automation (v0.265.0)

- **`data-action` (REQUIRED on every action surface)**: bind `v-bind="actionAttributes(action)"` (`composables/kinetixActionAttributes.ts`) — returns `data-action=<name>` + `extraAttributes` minus `on*`. Wired in ActionBar (button + link → page header/footer), ActionDropdown (items; trigger gets `data-action=group.name`), TableToolbar, TableBulkBar, KinetixTable (row, empty state, footer), DataTable, InfolistEntries, CalendarEventDetails, NotificationItem. NOT WidgetHeaderActions (widget links aren't Actions — no name). `Action::extraAttributes()` merges; `getExtraAttributes()` filters names (`/^[a-zA-Z_:][-a-zA-Z0-9_:.]*$/`), `on*`, `data-action`, non-scalars; `true` → bare attribute. `ActionData::$extraAttributes` null when empty.
- **Tours**: `TourStep::titleKey/descriptionKey($key, $replace)` store the key and translate in `toArray()`, which runs inside the `kinetix_tours` share closure (after the locale middleware); the plain setter and the key setter clear each other. `Tour::version()` → `seenKey()` (`id`, or `id@vN` from 2); the controller stores `seenKey()`, the store reads `tour.seenKey ?? id` for local + database drivers. `skip_when_automated` (share `skipWhenAutomated`) gates only `matchFor()` (auto-start), never `start()`; opt-in `?kinetix-tours=1` / `localStorage['kinetix.tours.automated']='1'`. **happy-dom reports `navigator.webdriver = true`** — tour specs pin it false. `store.tourFor()` = any tour matching the page (seen or `auto(false)`), used by `KinetixTourTrigger` (renders nothing without a tour; `inheritAttrs:false` → `$attrs` on the button; i18n `tour_replay` in all 7 locales + gallery messages).
- Tests `ActionExtraAttributesTest`, `KinetixActionAttributes.spec.ts`, `ToursTest` (key per locale, version, flag), `KinetixTours.spec.ts` (version, automation, trigger). Docs `docs/actions.md#stable-hooks-data-action`, `docs/tours.md` §2/4/6.

---

## 54. Tour step helpers and revealing hidden targets (v0.266.0)

- **Hooks (contract, don't rename)**: `data-kinetix-field="<name>"` on the standard field wrapper in `KinetixFormSchema`; `data-kinetix-tab="<urlKey>"` on form (`KinetixFormTabs` TabsTrigger) and infolist tab buttons; `data-kinetix-wizard-step="<key>"` on every indicator variant's step item (KinetixFormWizard passes `urlKey` as the step key); `data-kinetix-table-header` on the toolbar card header; `data-action` from §53. `TourStep::action/field/tab/wizardStep/tableHeader` build those selectors (values `addcslashes`'d); `field()`/`tab()` add `reveal`; `->optional()`.
- **Reveal**: `useKinetixTourReveal.ts` — the host dispatches `kinetix:tour-reveal` with `{field|tab, fallback:null}`; `KinetixFormTabs`, `KinetixFormWizard`, `KinetixInfolistEntries` answer via `onTourReveal()` + `holdsTourTarget()` (recursive, skips repeater item lists; `tab` matches only `type === 'tab'`). Nested groups mount only after the parent opens, so `prepare()` repeats the request up to 10 × 40 ms. The wizard never moves past a step failing `beforeNext` — it sets `request.fallback` to the target step's indicator.
- **Host (`KinetixTours.vue`)**: `findTarget()` = first visible match outside `[aria-hidden="true"]` (modal over page). Navigation goes through `onNextClick`/`onPrevClick` → `go()` → `prepare()` → `drive(i)` / `moveTo(i)`; past the end → `destroy()` (driver.js routes Done to onNextClick when no onDoneClick). Optional steps with no reveal and no target are filtered before driving (honest progress); optional + reveal skipped at nav time. Missing target → centered + one `console.warn` per selector in DEV. Not driver.js's own `waitForElement`/`skipMissingElement`: hosts may run driver.js 1.3.
- Tests `KinetixTourReveal.spec.ts` (real tabs/wizard/infolist + host; the driver mock must track the active index), `ToursTest` (helpers, escaping), `QueryStringTabsTest` (keys without the URL). Gallery `tour-reveal` (button → `gallery-reveal` tour, auto:false). Docs `docs/tours.md#pointing-at-kinetix-ui`.

---

## 55. Search guardrails (v0.284.0)

Every lookup endpoint reads its term through `Query\SearchTerm::from()` (string only, control chars → one space, ints/floats cast, trimmed, truncated to `kinetix.search.max_length`, default 100, `null` = off; never rejects) and answers `{options: [], meta: {below_min: true, min_chars: N}}` for a non-empty term under `kinetix.search.min_chars` (default 1) WITHOUT querying. Named limiters `kinetix-search` (`search.throttle` 120,1: forms.search, tags.suggest, help.search) and `kinetix-relation-picker` (`search.relation_throttle` 60,1: relations.attachable/associable) live in `KinetixThrottle::LIMITERS` (shared 429 shape, `null` = off). `Forms\SearchController` 403s carry `code: descriptor_expired|descriptor_forbidden`. Shared prop `kinetix_config.search = {min_chars, max_length}` (config only). `SelectFilter::searchScope(array)` + `searchUsing(..., ?string $modifyQueryUsing)` are sealed into the token and applied by `Forms\SearchScope` in BOTH the endpoint and `resolveSelectedOptions()` (no cross-tenant labels). With teams on, `SearchScope` also bounds both paths to the active team (`search.team_scope`/`team_column`; own scope on the column wins; `ScopedToTeam` -> `forCurrentTeam()` (`kinetixTeamRowsIncludeGlobal()` or opt-in adds NULL rows); spatie role model -> team + global; else the column when `Schema::hasColumn` (cached `search.schema_cache_ttl` + in-process (state reset), flushed on `MigrationsEnded`) = team only, `teamScopeIncludesGlobal()` adds NULL rows; no column = unbounded; `withoutTeamScope()` sealed as `team_scope:false`; no team = `1 = 0`). Also applied to `Select` `relatedQuery()` (eager options + strict rule), `SelectFilter::relationship()` options and `RelationManager::getRelatedQuery()` (unless the resource overrides `getEloquentQuery()`). Docs `docs/search.md`, skill `kinetix-search`. Tests `SearchTeamScopeTest`, `SearchTermTest`, `LookupThrottleTest`, `SelectSearchableTest`, `SelectFilterSearchableTest`.

---

## 56. Resilient lookups (v0.285.0)

`kinetix.search` gains `concurrency` (null = off; in-flight lookups per user), `concurrency_ttl` (15), `timeout` (null = off; ms) and `client` `{debounce 250, cache_ttl 30, cache_entries 100}`. `Support\KinetixLookupSlots` (alias `kinetix.lookup-slots`, registered in boot outside the route groups, listed AFTER the throttle on forms.search, tags.suggest, help.search, relations.attachable/associable) takes one of N plain `Cache::lock("kinetix:lookup:{sha1 identity}:{i}")` slots (no `Cache::funnel`, Laravel 11 floor), releases in `finally`, answers 429 `{message, code: 'busy', retry_after: 1}`; no-op unless the store is a `LockProvider`. `Query\QueryBudget::run($connection, $ms, $fn)` sets the session statement limit (MySQL `max_execution_time`, MariaDB `max_statement_time` seconds, PostgreSQL `SET LOCAL statement_timeout` in its own transaction and skipped when `transactionLevel() > 0`), restores it in `finally`, and throws `QueryBudgetExceeded` on error 3024/1969/SQLSTATE 57014; `Forms\SearchController` and `RelationManagerController::optionsResponse` answer `200 {options: [], meta: {timed_out: true}}`. `Table::searchMinLength(int)` -> `TableData.searchMinLength`. Shared prop `kinetix_config.search` = `{min_chars, max_length, debounce, cache_ttl, cache_entries}` (no queries). Doctor `checkSearchLimits()`. Keys `search_results_count` (plural), `search_throttled_retrying`, `search_timed_out` use `{count}`. Tests `KinetixLookupSlotsTest`, `QueryBudgetTest`, timeout cases in `SelectSearchableTest` / `RelationManagerScopingTest`.

Client side: every typed lookup uses `useKinetixSearch` (`composables/useKinetixSearch.ts`: debounce, latest wins via `createKinetixLatest`, in-flight join, `kinetixSearchCache` LRU+TTL, 429 `throttled`/`busy` -> status `throttled` + one retry, `meta.timed_out` -> `timedOut`, `descriptor_expired` -> `expired`; `search()` never rejects). `cacheKey` names endpoint + signed token (a custom source returns null = uncached); the identity fingerprint (auth user, impersonation, route prefix/team, locale) is added inside the composable and a navigation that changes it clears the whole cache; the cache is off under SSR; writes call `invalidate()` / `clearKinetixSearchCache(ns)`; specs get it cleared by `tests/js/support/clearSearchCache.ts`. Announce via `useKinetixSearchAnnouncer` (once per settle, `tooShort: false` where a status hint exists), `aria-busy` + spinner, never disable the input. A component/composable that pairs `setTimeout` with `kinetixFetch`/`fetch` must use `useKinetixSearch` or `createKinetixLatest`: `tests/js/lookupRequests.spec.ts` fails otherwise (exemptions need a written reason). Table search: skip the visit when the term equals `state.search`, honour `searchMinLength` (clearing always reloads).

## Generators (Artisan)

`kinetix:make-resource` (full CRUD: `--generate`/`--simple`/`--soft-deletes`/`--team`), `kinetix:make-action`, `make-table`, `make-form`, `make-infolist`, `make-importer`, `make-exporter`, `make-relation-manager`, `make-notification`, `kinetix:make-billing` (`--seeder`). All write to `app/Kinetix/{Type}/` (billing → `resources/js/pages/Billing/`) and accept `--force`. Built on a shared `GeneratorCommand` base.

## Testing & Static Analysis

- **PHPUnit + orchestra/testbench** (`vendor/bin/phpunit`, in-memory sqlite) under `tests/` (`Happones\Kinetix\Tests\`). **Larastan/PHPStan level 5** (`vendor/bin/phpstan analyse`, config `phpstan.neon`). **Vitest + @vue/test-utils + happy-dom** for Vue (`npm run test:unit`, specs in `resources/js/components/__tests__/`; i18n components need an i18n plugin via `global.plugins`). Every change must keep all three green.
- **Lint & format (aligned with the Laravel Vue starter kit, v0.39.0)**: `npm run lint`/`lint:check` (ESLint flat config — scoped to `resources/js` + `eslint.config.js`; type-imports, import/order, `@stylistic` padding + 1tbs braces, `curly:all`) and `npm run format`/`format:check` (Prettier with `.prettierrc`: **single quotes, 4-space, printWidth 80, `prettier-plugin-tailwindcss`** sorting `cn`/`clsx`/`cva` against `resources/css/kinetix.css`). Run `format` before `lint --fix` (eslint-config-prettier disables conflicts; a second `format` pass converges any eslint-rewritten files). `.editorconfig` + `.prettierignore` present. **GOTCHA**: ESLint's TS import resolver follows testbench's recursive `vendor/orchestra/testbench-core/laravel/vendor → vendor` symlink → `ELOOP`; that symlink is a PHP-test runtime artifact (gitignored), so JS lint runs cleanly in CI/fresh checkouts. Locally, `rm` it before linting and recreate (testbench remakes it on the next `phpunit`).

