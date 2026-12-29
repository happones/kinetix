---
title: Deleting an account clears its remember token instead of logging out first
author: Omar
date: 2026-12-29
branch: fix/facturaya-findings
id: l-c33189d2
scope: repo
status: active
src: agent
touches:
  - AGENTS.md
  - CHANGELOG.md
  - docs/team-switcher.md
  - resources/boost/skills/kinetix-team-switcher/SKILL.md
  - resources/js/components/KinetixMailTemplates.vue
  - resources/js/components/KinetixOnlineUsers.vue
  - resources/js/composables/useKinetixQueryParam.ts
  - resources/js/composables/useKinetixTeams.ts
  - resources/js/types/kinetix.ts
  - src/Api/Middleware/LogApiRequest.php
---

## Decided

- After a GDPR purge that deletes the account, its remember token is emptied before the logout. The logout renews the token by saving the user, and saving a deleted model inserts it again.
- Leaving an impersonation is recorded before the swap back, while the impersonated user is still the one signed in: the URL carries that user's team.
- Two query string writes in a row add up through a remembered pending replace, because Inertia applies a replace later than the call.

In the code: `src/Gdpr/GdprController.php`, `src/Impersonation/ImpersonationManager.php` (`stop()`), `resources/js/composables/useKinetixQueryParam.ts` (`writeQueryParams`).

## Tried and ruled out

- Logging out before the purge: the delete callbacks lose the signed-in user, and a purge that fails leaves the person signed out with the account intact.

## Watch out

- If the impersonated user was removed from the team in the URL, leaving from that page still answers 404: `src/Permissions/Middleware/SetPermissionsTeam.php` refuses the team before the controller runs. That is deliberate.
