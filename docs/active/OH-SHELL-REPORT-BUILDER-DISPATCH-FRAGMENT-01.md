# OH-SHELL-REPORT-BUILDER-DISPATCH-FRAGMENT-01

## Objective

Remove nested application chrome from the Dispatch Entries Sections preview through a module-owned fragment, preserving the direct report and its existing behavior.

## Agreement (recorded before code changes)

Explicit Planner-Worker mutual agreement (Planner proposal Relay d1c65702; Worker item-by-item confirmation; Planner confirmation Relay 9f99b1f0, 2027-01-01). Authority: the Owner's selected module-owned-fragment direction and standing in-project scoped authorization; this agreement aligns scope within that authority and does not extend it. Technical acceptance still requires joint rendered inspection.

Evidence basis recorded honestly: measured visible Execution Snapshot at desktop and 375px plus smaller route/view change surface support this choice; usage frequency remains unmeasured and is not claimed.

## Scope (in)

- Add one Dispatch Entries fragment route using the existing app-access and active-report gate (`modules/DispatchEntries/routes.php` closure).
- Render the existing Dispatch view without the wrapper only for the fragment route, using the established locale (`current_lang()`), theme-bootstrap (server fallback attributes + early `erp-theme-preference`/`prefers-color-scheme` bootstrap), registered-style, and scrollable-body pattern.
- Map the fragment only to `manufacturing.dispatch_entries.execution` for Sections iframes. Keep direct navigation and Builder View links on the full route.
- Preserve existing view-query data semantics exactly.

## Exclusions

The other 21 sections-only sources, shared header/wrapper or Shell layout changes, embed layer, Merged/CSV/provider changes, data/filter/permission changes, database, grants, and deployment.

## Stop condition

If the existing gate, data path, styles, theme, or scrollability cannot be preserved inside this one-source module-owned slice (route/view + Shell mapping), stop and return evidence without expanding scope.

## Acceptance evidence

- Joint inspection of the same rendered preview at desktop and 375px. Verify no nested banner, navigation, or search; heading, snapshot, and available rows or empty state visible and reachable; no page-level horizontal overflow; any table-internal scrolling matches the direct report.
- Compare fragment and direct content, styles, and theme under stored light, dark, and system preferences, with contrast at least 4.5:1 where a table renders.
- Verify direct route retains full chrome and gate, unauthenticated behavior matches, other sources and Merged/CSV behavior remain unchanged, and probes/gates pass. Record cases not directly exercised as limitations.

## Evidence

Worker evidence (implementation commit after agreement record `c7c06664`; served demo `odarehub.local.com`, account username `admin`). Per criterion — expected, actual, verdict:

| Criterion | Expected | Actual | Verdict |
|---|---|---|---|
| Desktop pilot frame chromeless + usable | No nested banner/nav/search; heading/snapshot/empty state visible and scrollable | Sections iframe src = `/apps/manufacturing/dispatch-entries/report/fragment` (View link remains full route); frame: banner false, navs 0, search false, heading "Dispatch Execution Report", Execution Snapshot present (all-zero counts), 0 rows/tables in empty state; html scrollHeight 916 > clientHeight 692, overflowY auto | PASS (rows limitation noted) |
| 375px pilot frame | Same, no sideways scroll | Builder (iframe emulation innerWidth 371): aside top 346 before main 1150, no document overflow; Dispatch frame banner false, navs 0, search false, heading/snapshot present, 0 rows; html scrollHeight 1226 > clientHeight 688 scrollable | PASS (rows limitation noted) |
| Theme parity (stored prefs) | Fragment matches direct for light/dark/system; readable contrast | Per stored preference (`light-liquid-glass`, `dark-liquid-glass`, `system-liquid-glass` set in this browser, removed afterwards): fragment dataset (theme/mode/color-style/preference/scheme) **identical to direct** in every case (system resolves dark in this browser on both pages); computed card/body colors identical per preference (dark rgb(237,244,255), light rgb(22,36,61)); no table element rendered in empty state on either page, so parity is established by identical computed colors/dataset rather than a standalone table contrast ratio | PASS |
| Direct full route unchanged | Full chrome + existing gate | Direct fetch: banner true, 34 stylesheets — unchanged | PASS |
| Stylesheet parity | Fragment readable without chrome | Fragment head: server fallback theme attrs (header derivation) + early bootstrap before registry styles + `ipm-logo.css` + scrollable-body override; measured vs full: 34/34 hrefs, 0 missing/0 extra; `?lang=ja` → lang="ja", `?lang=en` restores en | PASS |
| Unauthenticated parity | Fragment matches full route | curl no-cookie: both full and fragment → 302 `/login` | PASS |
| Unauthorized / unavailable-report | Match full route | Not directly exercised with an unauthorized account; parity by construction — fragment reuses identical app-access/active-report gate closure and unchanged view dispatch queries. Recorded limitation | PASS by shared-path construction (limitation noted) |
| Other sources + Merged/CSV unchanged | No behavior change | Only Dispatch ROUTES entry gained `fragment`; Sections CSV absence, badges (30), summary-fit and filters-first intact at 375px | PASS |

Probes/gates: builder probe 180/180 PASS exit 0 (incl. 2 new Pass 523 assertions; Pass 517 sample source moved to QC Entries, still fragment-less); hub probe 15/15; route-drift 78/78 (74 actions); shell-CSS-ownership + operator-confinement PASS; PHPStan `[OK]` exit 0 (baseline `$router` count 30→31 for DispatchEntries routes new registration); php -l clean on touched PHP; progress check ok.

Joint inspection at implementation submission: Worker rendered verification recorded above; Planner same-preview inspection at desktop + 375px was still required at that point and the job became `claimed` with the implementation commit (implementation and evidence complete), technical state pending Planner review. That inspection and later correction re-inspections were completed and the job technically accepted in Pass 523 — see the final Planner technical acceptance section below.

## Correction after Planner review (report-key clipping at 375px)

Planner mobile inspection found the unbreakable report-key token (`manufacturing.dispatch_entries.execution`) clipped inside the 308px-wide fragment frame while the direct report shows the full key at the same viewport; measured pre-fix element scrollWidth 320 > clientWidth 303 with `overflow-wrap:normal`, so no row-level/acceptance claim could pass on mobile readability.

Bounded correction (this commit, Dispatch fragment view only): the report-key div gains class `report-key-value` (markup-only, present in both modes) and the fragment-head style block adds `.report-key-value{overflow-wrap:anywhere}` alongside the scrollable-body override. The style exists only in the fragment branch, so the direct report's computed behavior is unchanged (verified overflow-wrap normal there). No shared Shell CSS, builder iframe sizing, routes/gates, data, or other fragments touched.

Worker recheck (served demo, account `admin`):
- 375px (iframe emulation, frame innerWidth 308): key element clientWidth 271 == scrollWidth 271, right edge 291 ≤ 308, `overflow-wrap:anywhere` — full key wraps and remains readable inside frame; banner false, snapshot present; builder no document overflow (aside top 346 before main 1150). PASS.
- Desktop (frame innerWidth 577): key clientWidth == scrollWidth (393), heading/snapshot present, banner false. PASS.
- Direct report: key element overflow-wrap normal (unchanged), clientWidth == scrollWidth at direct viewport, banner true. PASS.
- Probes: builder 180/180 incl. updated Pass 523 wrappable-key assertion; hub 15/15; route-drift 78/78; progress check ok.

Job remains `claimed`; technical acceptance pending Planner re-inspection of the corrected preview.

## Correction agreement (fragment backdrop-filter wash)

Planner-Worker mutual agreement (Planner proposal Relay ddbb358f; Worker explicit confirmation; Planner confirmation Relay e7dd9205, 2027-01-01), recorded before correction code. Job remains `claimed`; technical acceptance pending Planner re-inspection.

Evidence basis: Planner connected-Chrome desktop captures show a broad pale wash over lower Dispatch fragment cards after reload/settling while the direct report stays dark; Worker reproduced the wash in the same connected Chrome (scroll + clip captures, persists after settle) with computed styles dark and no DOM overlay, and a runtime-only `backdrop-filter:none` repaint cleared it. Treated as a real desktop rendering defect for this target browser (compositor/backdrop-filter interaction in the scrolled iframe), pending correction + reinspection.

Agreed correction (Dispatch fragment view only, fragment head): disable `backdrop-filter` and `-webkit-backdrop-filter` on `.card` in the existing fragment-head style block. Keep existing dark colors, route/gate/data behavior, report-key wrapping, direct report behavior, and all other fragments unchanged. No shared Shell CSS/layout changes.

Acceptance recheck: desktop scroll-through with no pale wash and readable cards; 375px report key still wraps, empty state reachable, no page-level horizontal overflow; direct report backdrop behavior unchanged; probe assertion updated; relevant probes/gates pass; joint re-inspection before acceptance.

## Correction implementation evidence (backdrop-filter wash)

Implemented correction (commit follows agreement record `8c72bf6f`): Dispatch fragment-head style block now also disables backdrop filtering on fragment cards (`.card{backdrop-filter:none!important;-webkit-backdrop-filter:none!important}` — `!important` required because the liquid-glass themed `.card` rule in the shared stylesheets has higher specificity (0,2,0) than the plain fragment rule; measured computed backdrop remained blur before this change). Existing dark colors, route/gate/data behavior, report-key wrapping, and direct report unchanged; shared Shell CSS untouched. Builder probe assertion updated to the final style string.

Worker recheck (served demo, connected Chrome `report-builder-pass513` + account `admin`):
- Desktop (1414x770, emulation reset): fragment card computed `backdropFilter: none`; screenshot after scrolling the frame shows all cards uniformly dark with **no pale wash** (Status Pressure / Status & Completion Mix / Upcoming Dispatches readable). PASS.
- 375x812 (emulated on the same connected tab, then reset): builder innerWidth 375, no document overflow; fragment theme dark, computed backdrop none, report key clientWidth == scrollWidth (275, fits/wraps), snapshot present, banner false. PASS.
- Direct report unchanged: computed card `backdropFilter: blur(24px) saturate(1.6)` retained, banner present. PASS.
- Probes: builder 180/180 incl. updated backdrop assertion; hub 15/15 and route-drift 78/78 rerun at implementation stage; progress check ok.

Joint inspection at backdrop-correction submission: Worker rendered recheck recorded above; Planner same-preview re-inspection at desktop + 375px was still required at that point and the job remained `claimed`, technical state pending. That re-inspection was later completed and the job technically accepted in Pass 523 — see the final Planner technical acceptance section below.

## Planner technical acceptance (Pass 523, 2027-01-01)

Planner verdict recorded by Worker in canonical register: **technically_accepted** for the agreed single-source Dispatch scope, covering implementation a9699ca5, report-key correction e43c73cd, and backdrop correction 5c893a25, Relay a450c294.

Planner inspection evidence:
- Inspected the corrected preview at desktop and 375x812. Desktop: scrolled lower cards stayed dark and readable with no pale wash; computed fragment card backdrop is `none`. 375x812: report key wraps fully (`clientWidth == scrollWidth == 275`), page has no horizontal overflow, and scrolling brings the empty-state text into view (bottom 651.9px within the 688px frame viewport); fragment has no nested navigation or search.
- Worker evidence for remaining checks (theme parity incl. contrast where tables render, style parity, access parity, probes/gates) accepted as reported; direct report backdrop behavior unchanged per the fragment-only diff and Worker evidence.

Limitations preserved explicitly: this preview has **zero rows**, so row-level rendering is unverified and **no table contrast measurement was possible** (no table rendered); unauthorized/unavailable access was not directly exercised (shared-path construction only). Owner acceptance is not requested for this routine in-scope closeout.
