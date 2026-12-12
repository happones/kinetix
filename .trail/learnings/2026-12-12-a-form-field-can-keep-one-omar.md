---
title: "A form field can keep one value in several columns, and address search for maps runs on the server only on request"
author: Omar
date: 2026-12-12
branch: main
cost: { minutes: 28, tokens: 513363 }
id: l-f3f7c54a
scope: repo
status: active
src: agent
touches:
  - CHANGELOG.md
  - config/kinetix.php
  - docs/activity.md
  - resources/boost/skills/kinetix-activity/SKILL.md
  - resources/js/components/KinetixActivityLog.vue
  - resources/js/types/kinetix.ts
  - resources/lang/de/kinetix.php
  - resources/lang/en/kinetix.php
  - resources/lang/es/kinetix.php
  - resources/lang/fr/kinetix.php
---

## Decided
- A field whose value spans several attributes (MapPicker: latitude, longitude, radius columns) implements a small contract instead of every caller special-casing it: the form fills the field from those attributes and getState() writes them back in place of the field's name. Every reader of a form's stored values had to learn it: Form::fill (model and array branches), Form::getState, SettingsPage::currentValues (one setting per attribute) and the relation-manager attach check (each attribute must be a pivot column). The FormRequest bridge goes through getState(), so it is covered.
- Geocoding runs on the server behind a signed token that names the geocoder (user + team + expiry). The browser only ever gets each map driver's public settings, from an allow-list (Leaflet tiles, Google browser key + map id, Mapbox pk token + style, MapLibre style). Answers are cached globally (they are public places, not team data); failures are never cached and never carry the URL.
- Map libraries are host-registered loaders (registerKinetixMaps), like tiptap: published code never imports leaflet / mapbox-gl / maplibre-gl. Google needs no package: Kinetix injects the script with the browser key.
- Clustering in later releases: supercluster for every driver, so behaviour is the same everywhere.

## Tried and ruled out
- Search as you type: Nominatim's usage policy forbids autocomplete on the public instance, and every keystroke costs paid geocoders a request. Search runs on Enter / the Search button only.
- Calling hydrate() in the array fill for the composed value: array fills never run field hooks (the Dec 11 learning).

## Watch out
- createKinetixMap must hand the adapter the driver's settings from the server config, not the caller's options: the first version passed an empty object and no adapter saw tiles, tokens or the map id. The adapter spec now asserts them.
- The picker must render without mapConfig (generic lazy-field specs, hosts rendering it directly): it falls back to Leaflet, with no search and no radius.

In the code: src/Forms/Contracts/WritesAttributes.php, src/Forms/Form.php (fill, writeAttributes), src/Maps/*, src/Forms/Components/MapPicker.php, resources/js/composables/kinetixMaps.ts, resources/js/components/KinetixMapPicker.vue, docs/maps.md.
