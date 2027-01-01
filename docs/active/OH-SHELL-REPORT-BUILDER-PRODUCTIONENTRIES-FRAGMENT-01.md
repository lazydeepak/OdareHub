# OH-SHELL-REPORT-BUILDER-PRODUCTIONENTRIES-FRAGMENT-01

## Objective

Remove nested application chrome from the Production Entries Sections preview with a module-owned fragment, preserving the direct full report route and all other behavior.

## Agreement (recorded before code changes)

Explicit Planner-Worker mutual agreement (Planner proposal Relay 6b2d3b2e; Worker item-by-item confirmation; Planner confirmation Relay 57cc3b27, 2027-01-01). Authority: the Owner's selected module-owned-fragment direction and standing in-project scoped authorization. This proposal/agreement is for this single source only — no other source is included.

Evidence basis for choosing this source (recorded honestly): rendered impact is indistinguishable from QC Entries (both full chrome at desktop+375px, zero rows in required-selection empty state, no telemetry); Production Entries is the smaller slice (~102-line view, 3 form controls) and its existing route gate matches the established fragment pattern. No higher-usage claim is made.

## Scope (in)

- Add a Production Entries fragment route using the existing app-access and active-report gate (`modules/ProductionEntries/routes.php` closure).
- Thread a fragment flag through the existing controller/view path (`ProductionEntriesController::report` monitoring admission/data unchanged). Only the fragment view omits the wrapper, loads equivalent registered styles and active document language (`current_lang()`), and points its GET form back to the fragment route.
- Add the fragment URL only for `manufacturing.production_entries.overview`, used only by the Sections iframe. Keep direct navigation and the Builder View link on the full route.

## Exclusions

Other sources, shared header/wrapper changes, new embed layer, Merged/CSV/provider changes, filter/data/permission semantics, database work, grants, and deployment.

## Stop condition

If the existing route gate, data/admission path, or required styles cannot be preserved within this scope, stop and bring back the evidence for renewed agreement. Do not expand scope.

## Acceptance evidence

- Desktop and 375px rendered preview has no nested banner/navigation/search, shows heading and controls plus the available rows or empty state, and has no horizontal overflow.
- Form GET stays on the fragment route.
- Direct full report remains wrapped and gated.
- Other sources, Merged mode, and CSV remain unchanged.
- Relevant probes and gates pass. Worker and Planner inspect the same preview. Record unavailable access cases and the no-organization row limitation honestly.

## Evidence

Worker evidence (implementation commit after agreement record `5fffdf11`; served demo `odarehub.local.com`, account username `admin`). Per criterion — expected, actual, verdict:

| Criterion | Expected | Actual | Verdict |
|---|---|---|---|
| Desktop pilot frame chromeless + usable | No nested banner/sidebar/search; heading, organization control, filters, content visible | Sections iframe src = `/apps/manufacturing/production-entries/report/fragment` (View link remains full route); frame: banner false, navs 0, search false, heading "Production Entries Report", `organization_id` control present, form action = fragment route, lang="en"; rows 0 (required-selection empty state — no organization selected in preview account, row-level content unverified) | PASS (rows limitation noted) |
| 375px pilot frame | Same, no sideways scroll | Builder (iframe emulation innerWidth 371): aside top 346 before main 1150, no document overflow; PE frame banner false, navs 0, search false, heading/org control/form-action correct, rows 0 empty state | PASS (rows limitation noted) |
| Direct full route unchanged | Full chrome + existing gate | Direct fetch: banner true, 34 stylesheets — unchanged | PASS |
| Stylesheet parity | Fragment readable without chrome | Fragment head: StyleRegistry globals + admin surface loop + `ipm-logo.css`, `<html lang>` from `current_lang()`; measured vs full: 34/34 hrefs, 0 missing/0 extra; `?lang=ja` → lang="ja", `?lang=en` restores en | PASS |
| Unauthenticated parity | Fragment matches full route | curl no-cookie: both full and fragment → 302 `/login` | PASS |
| Unauthorized / unavailable-report | Match full route | Not directly exercised with an unauthorized account; parity by construction — fragment reuses identical gate closure (app-access + active-report) and controller monitoring admission/data path. Recorded limitation | PASS by shared-path construction (limitation noted) |
| Other sources + Merged/CSV unchanged | No behavior change | Only Production Entries ROUTES entry gained `fragment`; Merged Production Entries CSV spot-check returns attachment with merged header `Source,Date,Part,"Part No","Planned Qty","Posted Good Qty",Status`; Sections CSV absence, badges (30), summary-fit and filters-first regressions intact at 375px | PASS |

Probes/gates: builder probe 170/170 PASS exit 0 (incl. 2 new Pass 519 assertions); hub probe 15/15; route-drift 74/74 (70 actions); shell-CSS-ownership + operator-confinement PASS; PHPStan `[OK]` exit 0 (baseline `$router` count 24→25 for ProductionEntries routes new registration); php -l clean on touched PHP; progress check ok.

Joint inspection: Worker rendered verification recorded above; Planner same-preview inspection at desktop + 375px still required before technical acceptance. Job becomes `claimed` with this implementation commit (implementation and evidence complete), technical state pending Planner review.
