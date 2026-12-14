---
title: "A one-byte encrypted value can be the string zero, so decode results are compared strictly, never with ?:"
author: Omar
date: 2026-12-14
branch: main
cost: { minutes: 19, tokens: 398523 }
id: l-88b56bc0
scope: repo
status: active
src: agent
touches:
  - CHANGELOG.md
  - docs/billing.md
  - gallery/specimens.ts
  - resources/boost/skills/kinetix-billing/SKILL.md
  - resources/js/components/KinetixPlanCard.vue
  - resources/js/components/KinetixPricingTable.vue
  - resources/lang/de/kinetix.php
  - resources/lang/en/kinetix.php
  - resources/lang/es/kinetix.php
  - resources/lang/fr/kinetix.php
---

## Decided
- ConfidentialCipher::decrypt() compares base64_decode() to false strictly. `?: ''` turned a ciphertext of exactly "0" into an empty string, so 1 in 256 one-character values never decrypted (stored data intact).

## Watch out
- It showed up as an intermittent failure of an unrelated-looking test (a shortened tag is refused) about 1 in 40 full runs. A flaky crypto test is a bug until proven otherwise: loop it (`--filter` x40), then write a deterministic test that encrypts until the rare case appears.

In the code: src/Confidential/ConfidentialCipher.php decrypt(); tests/Feature/ConfidentialCipherTest.php test_a_ciphertext_that_reads_as_zero_still_decrypts.
