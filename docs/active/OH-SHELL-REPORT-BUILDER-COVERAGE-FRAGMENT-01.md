# OH-SHELL-REPORT-BUILDER-COVERAGE-FRAGMENT-01

## Objective

Remove nested application chrome from the Coverage Sections preview with a module-owned fragment, preserving the direct full report route and all other behavior.

## Agreement (recorded before code changes)

Explicit Planner-Worker mutual agreement (Planner proposal Relay cb466138; Worker item-by-item confirmation; Planner confirmation Relay bd76c84b, 2027-01-01). Authority: the Owner's selected module-owned-fragment direction and standing in-project scoped authorization. This agreement covers this single source only — no other source is included.

Evidence basis recorded honestly: Coverage chosen over QC Entries because the measured preview shows actual snapshot content and nine table rows at desktop and 375px (QC Entries showed a required-organization empty state), and Coverage has the smaller route/view change (no form, no controller). This is a scope and visible-content rationale, **not** a usage-frequency claim — usage was not measured.

## Scope (in)

- Add a module-owned Coverage fragment route reusing the existing app-access and active-report gate (`modules/Coverage/routes.php` closure).
- Omit the wrapper only in the fragment view, with registered styles and `current_lang()` document language. No query-parameter suppression; no shared header/wrapper changes.
- Map the fragment only to `manufacturing.coverage.overview` for the Sections iframe. Keep direct/View routes full-page.
- Preserve Coverage's existing global-pool query and data semantics exactly. Do not add organization scoping.

## Exclusions

Other sources, shared wrapper/header, embed layer, Merged/CSV/provider behavior, filter/data/permission semantics, DB, grants, and deployment.

## Stop condition

If the existing gate, view-query data path, or required styles cannot be preserved without expanding scope, stop and return evidence for renewed agreement.

## Acceptance evidence

- Desktop and 375px rendering: Coverage frame has no nested banner/navigation/search, shows heading/snapshot/table content, and no horizontal overflow; fragment content compared with the direct report.
- Direct route/gate behavior, style parity, and unauthenticated parity verified; other sources/Merged/CSV unchanged.
- Relevant probes and gates pass with per-criterion expected/actual/PASS-or-FAIL. Worker and Planner inspect the same preview at desktop and 375px before technical acceptance. Record limits honestly.

## Evidence

Worker evidence (implementation commit after agreement record `e41f8e9f`; served demo `odarehub.local.com`, account username `admin`). Per criterion — expected, actual, verdict:

| Criterion | Expected | Actual | Verdict |
|---|---|---|---|
| Desktop pilot frame chromeless + content | No nested banner/sidebar/search; heading/snapshot/table visible | Sections iframe src = `/apps/manufacturing/coverage/report/fragment` (View link remains full route); frame: banner false, navs 0, search false, heading "Coverage Report", snapshot present (Open Orders 11, Demand 420, Shortage 380, Avg 18.2%), 9 table rows, lang="en" | PASS |
| 375px pilot frame | Same, no sideways scroll | Builder (iframe emulation innerWidth 371): aside top 346 before main 1150, no document overflow; Coverage frame banner false, navs 0, search false, heading + snapshot present, 9 rows | PASS |
| Fragment-vs-direct content comparison | Same content/data | Fetch comparison: full and fragment both banner differing only by wrapper (full banner true/navs 1, fragment false/0), identical snapshot sample numbers and 9 rows in both | PASS |
| Direct full route unchanged | Full chrome + existing gate | Direct fetch banner true, 34 stylesheets — unchanged | PASS |
| Stylesheet parity | Fragment readable without chrome | Fragment head: StyleRegistry globals + admin surface loop + `ipm-logo.css`, `<html lang>` from `current_lang()`; measured vs full: 34/34 hrefs, 0 missing/0 extra; `?lang=ja` → lang="ja", `?lang=en` restores en | PASS |
| Unauthenticated parity | Fragment matches full route | curl no-cookie: both full and fragment → 302 `/login` | PASS |
| Unauthorized / unavailable-report | Match full route | Not directly exercised with an unauthorized account; parity by construction — fragment reuses identical app-access + active-report gate closure and unchanged view-query data path (global-pool semantics preserved, no org scoping added). Recorded limitation | PASS by shared-path construction (limitation noted) |
| Other sources + Merged/CSV unchanged | No behavior change | Only Coverage ROUTES entry gained `fragment`; Sections CSV absence, badges (30), summary-fit and filters-first intact at 375px | PASS |

Probes/gates: builder probe 172/172 PASS exit 0 (incl. 2 new Pass 520 assertions); hub probe 15/15; route-drift 75/75 (71 actions); shell-CSS-ownership + operator-confinement PASS; PHPStan `[OK]` exit 0 (baseline `$router` count 4→5 for Coverage routes new registration); php -l clean on touched PHP; progress check ok.

Joint inspection at implementation submission: Worker rendered verification recorded above; Planner same-preview inspection at desktop + 375px was still required at that point and the job became `claimed` with the implementation commit (implementation and evidence complete), technical state pending Planner review. That inspection and later correction re-inspections were completed and the job technically accepted in Pass 520 — see the final Planner technical acceptance section below.

## Correction agreement after Planner inspection (fragment body clipping)

Planner inspection of the accepted-candidate preview found the 9 Coverage rows present in the DOM but clipped by the fragment body: global `body{height:100vh/100dvh;overflow:hidden}` from Shell `shell-layout.css:830-838` (loaded by the fragment's registry styles for parity) fixes the standalone fragment body to the iframe viewport height (measured 565px at desktop) with no scroll path, while the last row bottom sits at ~1314px. Row visibility therefore failed the acceptance intent of this job.

Planner-Worker agreement for the bounded correction (Relay 6477cb0b, 2027-01-01), recorded before code: add only a fragment-head body override (`body{height:auto;min-height:0;overflow-y:auto}`) in the Coverage fragment view, after the stylesheet links. It stays within the already agreed module-owned fragment view and the existing row-visibility acceptance requirement. No shared Shell CSS, builder iframe sizing, other fragments, or data behavior changes. The same latent mechanism in other fragments is recorded as separate follow-on candidates, not fixed here. Job remains `claimed`; technical acceptance remains pending Planner re-inspection.

Revised measurable recheck:
- Desktop + 375px: fragment vertical content scrollable; last of 9 rows can be brought into view. Report frame height, body clientHeight/scrollHeight, overflow, visible-row result.
- No horizontal overflow in Builder or fragment.
- Snapshot values and rows match the direct report.
- Direct report retains existing wrapper/body behavior.
- Other fragments, Merged mode, CSV, and global-pool semantics unchanged.
- Relevant probes/gates pass; same-preview Worker + Planner inspection afterwards. Stop-and-return if the local fragment-view correction cannot meet these checks without changing shared Shell behavior or expanding scope.

## Correction implementation evidence (fragment body clipping)

Implemented correction (commit follows agreement record `5ba9a010`): Coverage fragment head adds `<style>body{height:auto;min-height:0;overflow-y:auto}</style>` after the stylesheet links — fragment branch only, shared Shell body rule untouched. Builder probe gained the Pass 520 correction assertion.

Worker recheck (served demo, account `admin`):
- Desktop (builder viewport 1046x816, fragment iframe innerWidth 577/innerHeight 692): body computed height auto (1729px), overflowY auto; html scrollHeight 1729 > clientHeight 692 (scrollable); after scrolling frame to bottom, last row bottom 657 ≤ 692 — **last row in view**; 9 rows, snapshot present. PASS.
- 375px (iframe emulation, builder innerWidth 371, frame innerWidth 308/innerHeight 688): builder aside top 346 before main 1150, no document overflow; fragment body scrollHeight 1970 > clientHeight 688, overflowY auto; after scroll last row bottom 653 ≤ 688 — **in view**; 9 rows, snapshot present, banner false. PASS.
- Content compare: fetched full and fragment both show Coverage Snapshot with identical sample numbers and 9 rows. PASS.
- Direct report unchanged: top-level direct page body computed overflowY hidden / height 816px (viewport) with banner present and 9 rows — shared shell rule behavior retained. PASS.
- Probes/gates rerun: builder probe 173/173 PASS (incl. correction assertion), hub 15/15, route-drift 75/75, progress check ok. (PHPStan/CSS gates unaffected by this view-only change; not rerun this correction slice.)

Joint inspection at correction submission: Worker rendered recheck recorded above; Planner same-preview re-inspection at desktop + 375px was still required at that point and the job remained `claimed`, technical state pending. That re-inspection and the later theme-correction acceptance were completed in Pass 520 — see the final Planner technical acceptance section below.

## Theme correction agreement (fragment theme parity)

Planner-Worker agreement (Planner proposal Relay b4ea92f2 + Worker explicit confirmation, 2027-01-01), recorded before correction code. Job remains `claimed`; technical acceptance pending.

Agreed correction (Coverage fragment view only):
- Keep server-resolved fallback `data-theme`, `data-theme-mode`, `data-color-style`, and `data-theme-preference` attributes on the fragment `<html>`, following `header.php:159-168,532` exactly (`ThemePreferenceService::defaultPreference()` → mode/color-style derivation → effective `light` only when mode is `light`, else `dark`) so the no-JavaScript initial state matches the direct page.
- Then run the early theme bootstrap (same logic as `header.php:538-580`) **before** the fragment stylesheets: apply `localStorage['erp-theme-preference']` with server fallback, resolve `system` via `prefers-color-scheme`, set all four attributes and `colorScheme`. No hardcoded dark; no shared header/stylesheet/other-fragment/user-setting changes.
- Shared theme-bootstrap extraction remains out of scope (separate future candidate).

Acceptance recheck: isolated-browser system/light/dark preferences resolve and match the direct report; fragment/direct computed table background and text colors match per preference with text contrast >= 4.5:1; desktop + 375px rows remain vertically reachable with no horizontal overflow and snapshot/rows matching direct; direct full report unchanged; other fragments/shared theme code untouched; static probes cover fallback attributes, local-storage and system handling, and reject hardcoded dark-only output; existing probes/gates pass; joint Worker+Planner inspection before acceptance.

## Theme correction implementation evidence

Implemented correction (commit follows agreement record `60b29b25`): Coverage fragment `<html>` now carries the server-resolved fallback attributes (`data-theme`/`data-theme-mode`/`data-color-style`/`data-theme-preference`, derived via `ThemePreferenceService` exactly as `header.php:159-168,532`), and the early head bootstrap (copied logic from `header.php:538-580`) runs before the fragment stylesheets applying `localStorage['erp-theme-preference']` with server fallback and `prefers-color-scheme` system resolution. No hardcoded dark; shared header/styles, other fragments, routes/gates/data untouched. Builder probe asserts fallback attrs, local-storage/system handling, and no hardcoded dark-only output.

Worker recheck (served demo, account `admin`; stored preference set per-case in this browser, restored/removed afterwards):
- Light stored (`light-liquid-glass`): fragment dataset theme=light/mode=light/color=liquid-glass/pref=light-liquid-glass/scheme=light; table bg rgb(253,253,253), text rgb(22,36,61) — both **identical to direct** under same stored preference. Contrast 15.25:1. PASS.
- Dark stored (`dark-liquid-glass`): theme=dark/mode=dark; table bg rgb(30,41,59), text rgb(237,244,255) — identical to direct. Contrast 13.23:1 (pre-fix fragment was 1.14:1). PASS.
- System stored (`system-liquid-glass`): theme=dark via this browser's dark media, mode=system — identical to direct in same browser. PASS (system resolves from the browser's own media on both pages).
- Desktop + 375px: fragment rows remain scrollable/reachable (375px html scrollHeight 1970 > clientHeight 688, last row in view after scroll), snapshot/9 rows present, banner false, no horizontal overflow. PASS.
- Probes/gates rerun: builder 174/174 incl. theme-correction assertion, hub 15/15, route-drift 75/75, PHPStan `[OK]`, progress check ok.

Joint inspection at theme-correction submission: Worker rendered verification recorded above; Planner same-preview re-inspection at desktop + 375px was still required at that point and the job remained `claimed`, technical state pending. That re-inspection was later completed and the job technically accepted in Pass 520 — see the final Planner technical acceptance section below.

## Planner technical acceptance (Pass 520, 2027-01-01)

Planner verdict recorded by Worker in canonical register: **technically_accepted** for the agreed Coverage-only fragment scope, covering implementation through 1101ade4 (initial implementation, scroll correction, and theme correction), Relay 2848fc5a.

Planner inspection evidence:
- Independently inspected the same Builder preview at desktop and 375x812: in dark mode fragment and direct Coverage report theme attributes and table colors matched; fragment remained vertically scrollable with all 9 rows visible after scrolling; no horizontal overflow at either viewport.
- Worker light/dark/system preference checks and probe/gate results accepted as reported; Planner did not rerun commands.

Limitations preserved explicitly: unauthorized/unavailable access was not directly exercised (shared-path construction only), and Coverage's existing global-pool data behavior was preserved without adding organization scoping. Owner acceptance is not requested for this routine in-scope closeout.
