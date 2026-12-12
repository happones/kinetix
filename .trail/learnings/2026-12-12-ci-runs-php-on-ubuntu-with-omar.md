---
title: "CI runs PHP on Ubuntu with the system's zone data, which lacks the old zone aliases: reproduce CI failures there"
author: Omar
date: 2026-12-12
branch: main
cost: { minutes: 7, tokens: 150022 }
id: l-d9d957d8
scope: repo
status: active
src: agent
touches:
  - tests/Feature/DisplayTimezoneTest.php
  - src/Help/HelpManager.php
---

## Decided
GitHub's runners install PHP through setup-php (Ubuntu builds), and that PHP reads the system tzdata, not the zone data bundled with PHP. Since Ubuntu 24.04 the old aliases (`US/Eastern` and the rest of the `backward` file) live in `tzdata-legacy`, which isn't installed. So `DateTimeZone::listIdentifiers(ALL_WITH_BC)` and `new DateTimeZone('US/Eastern')` don't know them on CI, while the official php docker image (kinetix-ci-php83) and the local machine do. A test that relies on a legacy alias passes locally and in the prefer-lowest docker run, and fails on all four CI PHP jobs. That's how CI stayed red from v0.313.1 to v0.313.5.

## Watch out
The workflow logs API needs authentication (403 without it) and `gh` isn't installed. The jobs API (`/repos/happones/kinetix/actions/runs/<id>/jobs`) works anonymously and shows which step failed. Reproduce on an `ubuntu:24.04` image with `apt install php8.3-cli php8.3-{sqlite3,mbstring,xml,intl,gd,zip,bcmath,curl}` and composer. That image has PHP 8.3.6, whose `touch()` doesn't clear the stat cache; CI's setup-php build is newer. A failure there that depends on the stat cache isn't necessarily a CI failure.

In the code: tests/Feature/DisplayTimezoneTest.php (the alias assertions are conditional on listIdentifiers), src/Help/HelpManager.php fingerprint() (clearstatcache before reading mtimes).
