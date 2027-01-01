# OH-SHELL-REPORT-BUILDER-ASSEMBLYENTRIES-FRAGMENT-01

## Objective

Remove nested application chrome from the Assembly Entries Sections preview through a module-owned fragment, preserving the direct report and its existing behavior.

## Agreement (recorded before code changes)

Explicit Planner-Worker mutual agreement (Planner proposal Relay b2b71126 + clarifications; Worker item-by-item confirmation; Planner confirmation Relay 9acef2b5, 2027-01-01). Authority: the Owner's selected module-owned-fragment direction and standing in-project scoped authorization. This agreement covers this single source only — no other source is included.

Evidence basis recorded honestly: measured full chrome at desktop and 375px with snapshot structure visible (zero rows in preview account); Assembly Entries chosen as the smaller two-file delta at equal measured chrome burden. Usage frequency remains unmeasured and is not claimed.

Gate/view-path clarification (source-verified): the report route closure `$assemblyQueueReport` (`modules/AssemblyEntries/routes.php:15-21`) applies only `Auth::requireRouteAccess('/manufacturing/assembly-demand-queue')` and renders the view; the view itself calls `findActiveReport('manufacturing.assembly_entries.execution')` before querying report data. The fragment reuses that same closure and view path so both access and unavailable-report behavior remain unchanged.

## Scope (in)

- Add one Assembly Entries fragment route reusing the existing `$assemblyQueueReport` access closure and the same view/data path.
- Render the existing Assembly Entries view without the wrapper only for the fragment route, with registered styles, locale (`current_lang()`), server fallback theme attributes + early bootstrap, scrollable body behavior, and fragment-only report-key wrapping (`report-key-value` + `overflow-wrap:anywhere`, included from the start).
- Map the fragment only to `manufacturing.assembly_entries.execution` for Sections iframes. Keep direct navigation and Builder View links on the full route.
- Preserve the existing global view-query data semantics exactly.

## Exclusions

The other 21 sections-only sources, shared header/wrapper or Shell layout changes, embed layer, Merged/CSV/provider behavior, data/filter/permission changes, database, grants, and deployment.

## Stop condition

If the existing gate, view/data path, styles, theme, scrollability, or report-key wrapping cannot be preserved inside this one-source module-owned slice (route/view + Shell mapping), stop and return evidence without expanding scope.

## Acceptance evidence

- Joint inspection of the same rendered preview at desktop and 375px: fragment has no nested banner/navigation/search; heading, snapshot, and available rows or empty state are visible and reachable; the full report key is readable inside the frame at 375px (wraps, no clipping) with no page-level horizontal overflow.
- Compare fragment and direct content, styles, and theme under stored light, dark, and system preferences, with contrast at least 4.5:1 where a table renders.
- Verify direct route retains full chrome and gate, unauthenticated behavior matches, other sources and Merged/CSV behavior remain unchanged, and probes/gates pass. Record the zero-row limitation (preview account rows unverified) and any case not directly exercised as limitations.

## Evidence

Worker evidence (implementation commit after agreement record `860226e5`; served demo `odarehub.local.com`, account username `admin`). Per criterion — expected, actual, verdict:

| Criterion | Expected | Actual | Verdict |
|---|---|---|---|
| Desktop pilot frame chromeless + usable | No nested banner/sidebar/search; heading/snapshot/empty state visible and scrollable | Sections iframe src = `/apps/manufacturing/assembly-queue/report/fragment` (View link remains full route); frame: banner false, navs 0, search false, heading "Assembly Entries Report", 30-Day Snapshot present (all-zero counts), 0 rows empty state; html scrollHeight 707 > clientHeight 692, overflowY auto; key fits (client==scroll), lang="en", theme dark, card backdrop none | PASS (rows limitation noted) |
| 375px pilot frame + key wrap | Same, full key readable inside frame, no sideways scroll | Builder (iframe emulation innerWidth 371): aside top 346 before main 1150, no document overflow; Assembly frame innerWidth 308: banner false, navs 0, search false, heading/snapshot present, 0 rows; report-key element clientWidth == scrollWidth (271), `overflow-wrap:anywhere` — full `manufacturing.assembly_entries.execution` readable inside frame | PASS (rows limitation noted) |
| Theme parity (stored prefs) | Fragment matches direct for light/dark/system; readable contrast | Per stored preference (`light-liquid-glass`, `dark-liquid-glass`, `system-liquid-glass` set in this browser, removed afterwards): fragment dataset (theme/mode/color-style/preference/scheme) **identical to direct** in every case (system resolves dark in this browser on both pages); computed card/body colors identical per preference (dark rgb(237,244,255), light rgb(22,36,61)); no table element rendered in empty state on either page, so parity is established by identical computed colors/dataset rather than a standalone table contrast ratio | PASS |
| Direct full route unchanged | Full chrome + existing gate | Direct fetch: banner true, 34 stylesheets — unchanged | PASS |
| Stylesheet parity | Fragment readable without chrome | Fragment head: server fallback theme attrs (header derivation) + early bootstrap before registry styles + `ipm-logo.css` + scrollable-body/report-key/backdrop overrides; measured vs full: 34/34 hrefs, 0 missing/0 extra; `?lang=ja` → lang="ja", `?lang=en` restores en | PASS |
| Unauthenticated parity | Fragment matches full route | curl no-cookie: both full and fragment → 302 `/login` | PASS |
| Unauthorized / unavailable-report | Match full route | Not directly exercised with an unauthorized account; parity by construction — fragment reuses identical `$assemblyQueueReport` closure (`requireRouteAccess('/manufacturing/assembly-demand-queue')`) and same view `findActiveReport` path; global query semantics preserved, no org scoping added. Recorded limitation | PASS by shared-path construction (limitation noted) |
| Other sources + Merged/CSV unchanged | No behavior change | Only Assembly Entries ROUTES entry gained `fragment`; Sections CSV absence, badges (30), summary-fit and filters-first intact at 375px | PASS |

Probes/gates: builder probe 182/182 PASS exit 0 (incl. 2 new Pass 524 assertions); hub probe 15/15; route-drift 79/79 (75 actions); shell-CSS-ownership + operator-confinement PASS; PHPStan `[OK]` exit 0 (baseline `$router` count 4→5 for AssemblyEntries routes new registration); php -l clean on touched PHP; progress check ok.

Joint inspection at implementation submission: Worker rendered verification recorded above; Planner same-preview inspection at desktop + 375px was still required at that point and the job became `claimed` with the implementation commit (implementation and evidence complete), technical state pending Planner review. That inspection was later completed and the job technically accepted in Pass 524 — see the Planner technical acceptance section below.

## Planner technical acceptance (Pass 524, 2027-01-01)

Planner verdict recorded by Worker in canonical register: **technically_accepted** for the agreed Assembly Entries single-source scope, covering implementation 5f77da64, Relay 758f485c.

Planner joint inspection evidence:
- Desktop: chromeless fragment, Assembly Entries heading and snapshot visible, empty-state content reachable, no page-level horizontal overflow.
- 375x812: fragment remains chromeless, report key wraps inside the frame (`clientWidth == scrollWidth == 275`), empty-state cards reachable by scrolling; page width 375 with no horizontal overflow.
- Dark theme rendered consistently in both views.
- Worker probe/gate results accepted as reported; Planner did not rerun commands.

Limitations preserved explicitly: the preview account has no rows, so row-level rendering is unverified (no row-level claim); unauthorized and unavailable-report cases were not directly exercised (shared-path construction only). Owner acceptance is not requested for this routine in-scope closeout.
