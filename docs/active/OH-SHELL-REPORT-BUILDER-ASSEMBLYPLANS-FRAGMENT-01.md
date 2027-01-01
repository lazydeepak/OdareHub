# OH-SHELL-REPORT-BUILDER-ASSEMBLYPLANS-FRAGMENT-01

## Objective

Remove nested application chrome from the Assembly Plans Sections preview while preserving the direct report and its existing behavior.

## Agreement (recorded before code changes)

Explicit Planner-Worker mutual agreement (Planner proposal Relay 69b1c9ba; Worker item-by-item confirmation; Planner confirmation Relay 69b1c9ba, 2027-01-01). Authority: the Owner's selected module-owned-fragment direction and standing in-project scoped authorization. This agreement covers this single source only — no other source is included.

Evidence basis recorded honestly: measured full chrome at desktop and 375px with snapshot structure visible (zero rows in preview account); Assembly Plans chosen over QC Entries for the smaller two-file delta at equal measured chrome burden. Usage frequency remains unmeasured and is not claimed.

Gate/view-path clarification (source-verified): the existing `$assemblyPlansReport` closure applies `Auth::requireRouteAccess('/manufacturing/assembly-plans')`, calls `AssemblyPlanService::requireAvailability()` (503 unavailable response preserved verbatim by reuse), and renders the report view; the view performs its own active-report lookup before its existing queries. Both paths and existing data semantics are preserved.

## Scope (in)

- Add one module-owned Assembly Plans fragment route reusing the existing `$assemblyPlansReport` closure and view/data path.
- Omit the wrapper only in the fragment view, retaining registered styles, `current_lang()` language, server fallback theme attributes and early theme bootstrap, scrollable body behavior, fragment-only card backdrop suppression, and fragment-only report-key wrapping.
- Add the Shell fragment URL only for `manufacturing.assembly_plans.readiness` and use it only in Sections iframes. Keep direct navigation and Builder View links full-page.

## Exclusions

The other 18 remaining sources, shared header/wrapper or Shell layout changes, embed layer, Merged/CSV/provider behavior, and changes to report data, approximation semantics, filters, permissions, database, grants, or deployment.

## Stop condition

If the existing route gate, availability behavior, view/data path, styles, theme, scrollability, or key wrapping cannot be preserved within this scope, stop and return evidence without expanding scope.

## Acceptance evidence

- Joint desktop and 375px preview inspection: fragment has no nested banner/navigation/search; heading/snapshot and available rows or empty state reachable; report key readable within the frame; no page-level horizontal overflow.
- Compare fragment and direct content, styles, and themes under stored light/dark/system preferences, including at least 4.5:1 contrast where a table renders.
- Confirm direct route and 503 availability behavior remain unchanged, other sources and Merged/CSV remain unchanged, and relevant probes/gates pass. Record any unexercised row or access cases as limitations.

## Evidence

Worker evidence (implementation commit after agreement record `6f7087c2`; served demo `odarehub.local.com`, account username `admin`). Per criterion — expected, actual, verdict:

| Criterion | Expected | Actual | Verdict |
|---|---|---|---|
| Desktop pilot frame chromeless + usable | No nested banner/sidebar/search; heading/snapshot/empty state visible and scrollable | Sections iframe src = `/apps/manufacturing/assembly-plans/report/fragment` (View link remains full route); frame: banner false, navs 0, search false, heading "Assembly Plans Readiness Report", Plan Coverage Snapshot present (all-zero counts) with not-yet-provisioned approximation notice, 0 rows; html scrollHeight 766 > clientHeight 692, overflowY auto; key fits, lang="en", theme dark, card backdrop none | PASS (rows limitation noted) |
| 375px pilot frame + key wrap | Same, full report key readable inside frame, no sideways scroll | Builder (iframe emulation innerWidth 371): aside top 346 before main 1150, no document overflow; Assembly frame innerWidth 308: banner false, navs 0, search false, heading/snapshot/notice present, 0 rows; report-key element clientWidth == scrollWidth (271), `overflow-wrap:anywhere` — full `manufacturing.assembly_plans.readiness` readable inside frame | PASS (rows limitation noted) |
| Theme parity (stored prefs) | Fragment matches direct for light/dark/system; readable contrast | Per stored preference (`light-liquid-glass`, `dark-liquid-glass`, `system-liquid-glass` set in this browser, removed afterwards): fragment dataset (theme/mode/color-style/preference/scheme) **identical to direct** in every case (system resolves dark in this browser on both pages); computed card/body colors identical per preference (dark rgb(237,244,255), light rgb(22,36,61)); no table element rendered in empty state on either page, so parity is established by identical computed colors/dataset rather than a standalone table contrast ratio | PASS |
| Direct full route unchanged | Full chrome + existing gate/availability | Direct fetch: banner true, 34 stylesheets — unchanged; closure/view availability paths reused verbatim | PASS |
| Stylesheet parity | Fragment readable without chrome | Fragment head: server fallback theme attrs (header derivation) + early bootstrap before registry styles + `ipm-logo.css` + scrollable-body/report-key/backdrop overrides; measured vs full: 34/34 hrefs, 0 missing/0 extra; `?lang=ja` → lang="ja", `?lang=en` restores en | PASS |
| Unauthenticated parity | Fragment matches full route | curl no-cookie: both full and fragment → 302 `/login` | PASS |
| Unauthorized / unavailable-report | Match full route | Not directly exercised with an unauthorized account; parity by construction — fragment reuses identical `$assemblyPlansReport` closure (`requireRouteAccess('/manufacturing/assembly-plans')` + `requireAvailability()` 503 preserved) and same view path (`findActiveReport` + approximation queries unchanged, no org scoping added). Recorded limitation | PASS by shared-path construction (limitation noted) |
| Other sources + Merged/CSV unchanged | No behavior change | Only Assembly Plans ROUTES entry gained `fragment`; Sections CSV absence, badges (30), summary-fit and filters-first intact at 375px | PASS |

Probes/gates: builder probe 186/186 PASS exit 0 (incl. 2 new Pass 526 assertions); hub probe 15/15; route-drift 81/81 (77 actions); shell-CSS-ownership + operator-confinement PASS; PHPStan `[OK]` exit 0 (baseline `$router` count 10→11 for AssemblyPlans routes new registration); php -l clean on touched PHP; progress check ok.

Joint inspection at implementation submission: Worker rendered verification recorded above; Planner same-preview inspection at desktop + 375px was still required at that point and the job became `claimed` with the implementation commit (implementation and evidence complete), technical state pending Planner review. That inspection was later completed and the job technically accepted in Pass 526 — see the Planner technical acceptance section below.

## Planner technical acceptance (Pass 526, 2027-01-01)

Planner verdict recorded by Worker in canonical register: **technically_accepted** for the agreed single-source scope, covering implementation ee647764, Relay 216ae448.

Planner joint inspection evidence:
- 375x812: fragment chromeless; report key wraps within frame; approximation notice, snapshot, and "No assembly entries are linked to a plan yet" empty state visible and readable; outer page no horizontal overflow.
- Desktop: heading, report key, approximation notice, snapshot, and empty state readable in dark theme. The pale band seen in an earlier capture was absent in the staged, settled preview — recorded as viewport-edge capture/compositor behavior, **not a code defect**.
- Worker probe/gate results accepted as reported; Planner did not rerun commands.

Limitations preserved explicitly: no rows were available in the preview account, so row-level rendering is unverified (no row-level claim); unauthorized/unavailable-report cases were not directly exercised (shared-path construction only). Owner acceptance is not requested for this routine in-scope closeout.
