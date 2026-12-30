---
title: "The guided account setup is a wizard look with CSS motion, and its page is a separate frame"
author: Omar
date: 2026-12-30
branch: main
cost: { minutes: 35, tokens: 582178 }
id: l-52def831
scope: repo
status: active
src: agent
---

## Decided
An account setup that asks one thing per screen is the `guided` variant of the existing wizard, not a new module: steps, the completion gate and the form validation are the same. The page around it is its own component, so a host picks panel or full screen, card or plain, and the width without touching the wizard. The user approved: animations in CSS only, a thin progress line that can be hidden, and saving a half-finished setup left for a later version.
In the code: `KinetixSetupPage.vue`, `Wizard/WizardGuidedStep.vue`, `useKinetixSetupPage.ts`, `HasOptionCards`.

## Tried and ruled out
motion-v: about 55 KB gzip in full (37 KB trimmed), and it would be a required package for every host, for slides that CSS transitions already do.
Remembering a skipped step's values when the wizard mounts: after a save on the same page, skipping put back the values from before the save. It reads the form's current server data instead.

## Watch out
A step can be hidden by an answer, so an address with `?step=` or a parent can point at a step with nothing to ask. The wizard moves to the nearest one shown.
The user wants UI shown with Playwright captures, or the template app when one is needed, never with published artifacts.
