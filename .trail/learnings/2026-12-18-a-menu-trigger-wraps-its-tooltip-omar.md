---
title: "A menu trigger wraps its tooltip, never the other way round, or the menu opens off screen"
author: Omar
date: 2026-12-18
branch: main
cost: { minutes: 82, tokens: 192574 }
id: l-c3c5e4c9
scope: repo
status: active
src: agent
touches:
  - CHANGELOG.md
  - resources/js/components/Channels/KinetixChannelCard.vue
  - resources/js/components/Inbox/KinetixInboxComposer.vue
  - resources/js/components/Inbox/KinetixInboxThread.vue
  - resources/js/components/KinetixAccessibilityMenu.vue
  - resources/js/components/KinetixFlowList.vue
  - resources/js/components/KinetixModeToggle.vue
  - resources/js/components/KinetixTypedPickerTrigger.vue
  - resources/js/components/primitives/KinetixTooltip.vue
  - tests/js/components/menuTriggerTooltips.spec.ts
---

## Decided
A Popover/DropdownMenu (any layer with its own anchor) is written `<XTrigger as-child><KinetixTooltip label :text><button …>`. KinetixTooltip has `inheritAttrs: false` and binds `$attrs` on its TooltipTrigger (or a reka `Slot` when there is no text), so the trigger's aria-expanded/aria-controls and handlers land on the button.

## Tried and ruled out
- Fixing it once inside KinetixTooltip by re-providing the outer popper context: reka keeps `providePopperRootContext` internal (not exported).
- Passing `:reference` to every menu content: works, but every new menu would have to remember it, and a scan can't check it.

## Watch out
reka's TooltipRoot opens its own PopperRoot. A menu trigger inside it registers as the tooltip's anchor, the menu's root never gets one, and the menu stays at `translate(0, -200%)`: invisible, no error. In Playwright the click on an item inside it waits forever (the test hangs, it doesn't fail). A trigger whose popover uses a PopoverAnchor outside the tooltip (typed date pickers) was not affected.

In the code: resources/js/components/primitives/KinetixTooltip.vue; tests/js/components/menuTriggerTooltips.spec.ts (behaviour + scan); shipped in v0.329.1.
