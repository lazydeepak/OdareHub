# OH-SHELL-REPORT-BUILDER-QCPLANS-FRAGMENT-01

## Objective

Remove nested application chrome from the QC Plans Sections preview while preserving the direct report and its existing behavior.

## Agreement (recorded before code changes)

Explicit Planner-Worker mutual agreement (Planner proposal Relay 0a87b281; Worker item-by-item confirmation; Planner confirmation Relay 0a87b281 final, 2027-01-01). Authority: the Owner's selected module-owned-fragment direction and standing in-project scoped authorization. This agreement covers this single source only — no other source is included.

Evidence basis recorded honestly: measured full chrome at desktop and 375px with snapshot structure visible (zero rows in preview account); QC Plans chosen for the smaller two-file delta at equal measured chrome burden. Usage frequency remains unmeasured and is not claimed.

Gate/view-path clarification (source-verified): the existing `$renderQcPlanReport` closure applies `Auth::requireRouteAccess('/qc-plans')`, boots the session, checks report availability (`findActiveReport` → 404), and renders the report view; the view also performs its own active-report lookup before its existing queries. Both paths and existing data semantics are preserved.

## Scope (in)

- Add one module-owned QC Plans fragment route using the existing gate closure and same view/data path (`requireRouteAccess('/qc-plans')` + closures' active-report check + view's own lookup/queries unchanged).
- Render the existing QC Plans view without the wrapper only for the fragment route, with registered styles, `current_lang()` language, server fallback theme attributes + early bootstrap, scrollable body behavior, and fragment-only report-key wrapping from the start.
- Map the fragment only to `manufacturing.qc_plans.range` for Sections iframes. Keep direct navigation, Builder View links, and print/PDF routes full-page and unchanged.

## Exclusions

The other 19 remaining sources, shared header/wrapper or Shell layout changes, embed layer, Merged/CSV/provider behavior, changes to data, filters, permissions, database, grants, or deployment.

## Stop condition

If the existing route gate, report-availability behavior, view/data path, styles, theme, scrollability, or key wrapping cannot be preserved within this scope, stop and return evidence without expanding scope.

## Acceptance evidence

- Joint desktop and 375px preview inspection: fragment has no nested banner/navigation/search; heading, snapshot, and available rows or empty state are visible and reachable; full report key readable inside the frame at 375px; no page-level horizontal overflow; any table-internal scrolling matches direct.
- Fragment and direct report content, styles, and theme match under stored light, dark, and system preferences, with contrast at least 4.5:1 where a table renders.
- Direct route/gate and print/PDF remain unchanged; unauthenticated behavior matches; other sources and Merged/CSV behavior remain unchanged; relevant probes/gates pass. Record any unexercised row or access cases as limitations.

## Evidence

Worker evidence (implementation commit after agreement record `d0048f3b`; served demo `odarehub.local.com`, account username `admin`). Per criterion — expected, actual, verdict:

| Criterion | Expected | Actual | Verdict |
|---|---|---|---|
| Desktop pilot frame chromeless + usable | No nested banner/sidebar/search; heading/snapshot/empty state visible and scrollable | Sections iframe src = `/apps/manufacturing/qc-plans/report/fragment` (View link remains full route); frame: banner false, navs 0, search false, heading "QC Plan Report", Next-14-Day Snapshot present (all-zero counts), "No upcoming QC plans" empty state, 0 rows; html scrollHeight 811 > clientHeight 692, overflowY auto; key fits (client==scroll), lang="en", theme dark, card backdrop none | PASS (rows limitation noted) |
| 375px pilot frame + key wrap | Same, full report key readable inside frame, no sideways scroll | Builder (iframe emulation innerWidth 371): aside top 346 before main 1150, no document overflow; QC Plans frame innerWidth 308: banner false, navs 0, search false, heading/snapshot/empty state present, 0 rows; report-key element clientWidth == scrollWidth (271), `overflow-wrap:anywhere` — full `manufacturing.qc_plans.range` readable inside frame | PASS (rows limitation noted) |
| Theme parity (stored prefs) | Fragment matches direct for light/dark/system; readable contrast | Per stored preference (`light-liquid-glass`, `dark-liquid-glass`, `system-liquid-glass` set in this browser, removed afterwards): fragment dataset (theme/mode/color-style/preference/scheme) **identical to direct** in every case (system resolves dark in this browser on both pages); computed card/body colors identical per preference (dark rgb(237,244,255), light rgb(22,36,61)); no table element rendered in empty state on either page, so parity is established by identical computed colors/dataset rather than a standalone table contrast ratio | PASS |
| Direct full route unchanged | Full chrome + existing gate | Direct fetch: banner true, 34 stylesheets — unchanged | PASS |
| Stylesheet parity | Fragment readable without chrome | Fragment head: server fallback theme attrs (header derivation) + early bootstrap before registry styles + `ipm-logo.css` + scrollable-body/report-key/backdrop overrides; measured vs full: 34/34 hrefs, 0 missing/0 extra; `?lang=ja` → lang="ja", `?lang=en` restores en | PASS |
| Unauthenticated parity | Fragment matches full route | curl no-cookie: both full and fragment → 302 `/login` | PASS |
| Unauthorized / unavailable-report | Match full route | Not directly exercised with an unauthorized account; parity by construction — fragment reuses identical `$renderQcPlanReport` gate closure (`requireRouteAccess('/qc-plans')` + session + active-report 404) and view's own `findActiveReport` before unchanged global queries (no org scoping added). Recorded limitation | PASS by shared-path construction (limitation noted) |
| Other sources + Merged/CSV/print unchanged | No behavior change | Only QC Plans ROUTES entry gained `fragment`; Sections CSV absence, badges (30), summary-fit and filters-first intact at 375px; print/PDF routes untouched (separate routes unchanged by this diff) | PASS |

Probes/gates: builder probe 184/184 PASS exit 0 (incl. 2 new Pass 525 assertions); hub probe 15/15; route-drift 80/80 (76 actions); shell-CSS-ownership + operator-confinement PASS; PHPStan `[OK]` exit 0 (baseline `$router` count 18→19 for QCPlans routes new registration); php -l clean on touched PHP; progress check ok.

Joint inspection at implementation submission: Worker rendered verification recorded above; Planner same-preview inspection at desktop + 375px was still required at that point and the job became `claimed` with the implementation commit (implementation and evidence complete), technical state pending Planner review. That inspection was later completed and the job technically accepted in Pass 525 — see the Planner technical acceptance section below.

## Planner technical acceptance (Pass 525, 2027-01-01)

Planner verdict recorded by Worker in canonical register: **technically_accepted**, covering implementation e7dccf45, Relay 999dfb29.

Planner joint inspection evidence:
- 375x812: fragment chromeless, report key fits within frame (`clientWidth == scrollWidth == 275`), snapshot and empty state reachable by scrolling, outer page no horizontal overflow.
- Desktop: fragment chromeless with snapshot, "None." breakdowns, and upcoming-plans empty state readable. After scrolling the frame slightly so cards were clear of its bottom edge and settling, the pale band was absent — supporting the viewport-edge capture/compositor diagnosis recorded in the Pass 525 investigation (band tracked the iframe viewport bottom edge across scroll positions; computed card styles uniformly dark with backdrop `none`; no DOM overlay by hit-test). **Not recorded as a code defect.**
- Dark theme consistent in both viewports. Worker probe/gate results accepted as reported; Planner did not rerun commands.

Limitations preserved explicitly: preview has no rows, so row-level rendering is unverified (no row-level claim); unauthorized/unavailable-report cases were not directly exercised (shared-path construction only). Owner acceptance is not requested for this routine in-scope closeout.
