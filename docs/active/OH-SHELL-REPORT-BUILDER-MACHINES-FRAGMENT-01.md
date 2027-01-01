# OH-SHELL-REPORT-BUILDER-MACHINES-FRAGMENT-01

## Objective

Remove nested application chrome from the Machines Sections preview with a module-owned fragment, preserving the direct full report route and all other behavior.

## Agreement (recorded before code changes)

Explicit Planner-Worker mutual agreement (Planner proposal Relay 964a56fc; Worker item-by-item confirmation; Planner confirmation Relay 7de6a270, 2027-01-01). Authority: the Owner's selected module-owned-fragment direction and standing in-project scoped authorization. This agreement covers this single source only — no other source is included.

Evidence basis recorded honestly: measured visible fleet content (snapshot + 6 rows at desktop and 375px) and smaller route/view change support this choice over QC Entries (required-selection empty state); usage frequency remains unmeasured and is not claimed.

## Scope (in)

- Add one Machines fragment route using the existing gate closure (app-access + active-report) and the same view/data path (view's global fleet queries unchanged).
- In the fragment branch only, omit the full-page wrapper and include the registered styles, locale, server fallback theme attributes, early theme-preference bootstrap, and scrollable body behavior (the learned Coverage corrections applied from the start). No query-parameter suppression; no shared header/wrapper changes.
- Map the fragment only to `manufacturing.machines.overview` for Sections iframes. Keep View links and direct navigation on the full report route. Preserve existing global fleet query semantics exactly.

## Exclusions

The other 23 remaining sources, shared header/wrapper or Shell layout changes, embed layer, Merged/CSV/provider behavior, data/filter/permission changes, database, grants, and deployment.

## Stop condition

If the existing gate, data path, styles, theme behavior, or row scrollability cannot be preserved inside this module-owned route/view plus the one-source Shell mapping, stop and return the evidence without expanding scope.

## Acceptance evidence

- Desktop and 375px: fragment has no nested banner/navigation/search, and its heading, snapshot, and six rows are visible and scrollable through the last row without horizontal overflow.
- Fragment and direct report content, styles, and theme match, including stored light, dark, and system preferences with contrast at least 4.5:1.
- Direct navigation retains full chrome and its existing gate.
- Other sources and Merged/CSV behavior remain unchanged.
- Relevant probes and gates pass. Worker and Planner inspect the same rendered preview before technical acceptance. Record any access case not directly exercised as a limitation.

## Evidence

Worker evidence (implementation commit after agreement record `10379176`; served demo `odarehub.local.com`, account username `admin`). Per criterion — expected, actual, verdict:

| Criterion | Expected | Actual | Verdict |
|---|---|---|---|
| Desktop pilot frame chromeless + usable | No nested banner/sidebar/search; heading, snapshot, rows visible and scrollable through last row | Sections iframe src = `/apps/manufacturing/machines/report/fragment` (View link remains full route); frame: banner false, navs 0, search false, heading "Machines Report", Fleet Snapshot present, 6 rows, lang="en", theme="dark" (account default system→dark); html scrollHeight 1052 > clientHeight 692, last row bottom 1017 → 656 after scroll (in view) | PASS |
| 375px pilot frame | Same, no sideways scroll | Builder (iframe emulation innerWidth 371): aside top 346 before main 1150, no document overflow; Machines frame banner false, navs 0, search false, heading/snapshot present, 6 rows; html scrollHeight 1167 > clientHeight 688, last row in view after scroll (653 ≤ 688) | PASS |
| Theme parity (stored prefs) | Fragment matches direct for light/dark/system; contrast ≥4.5:1 | Per stored preference, fragment dataset + computed table bg/text **identical to direct**: light bg rgb(253,253,253)/text rgb(22,36,61) contrast 15.25:1; dark bg rgb(30,41,59)/text rgb(237,244,255) contrast 13.23:1; system resolves dark in this browser on both pages identically. Test preferences removed afterwards | PASS |
| Direct full route unchanged | Full chrome + existing gate | Direct fetch: banner true, 34 stylesheets, 6 rows — unchanged | PASS |
| Stylesheet parity | Fragment readable without chrome | Fragment head: server fallback theme attrs (header derivation) + early bootstrap (localStorage/system) before registry styles + `ipm-logo.css` + scrollable-body override; measured vs full: 34/34 hrefs, 0 missing/0 extra; `?lang=ja` → lang="ja", `?lang=en` restores en | PASS |
| Unauthenticated parity | Fragment matches full route | curl no-cookie: both full and fragment → 302 `/login` | PASS |
| Unauthorized / unavailable-report | Match full route | Not directly exercised with an unauthorized account; parity by construction — fragment reuses identical app-access/active-report gate closure and unchanged view fleet queries (global semantics preserved, no org scoping added). Recorded limitation | PASS by shared-path construction (limitation noted) |
| Other sources + Merged/CSV unchanged | No behavior change | Only Machines ROUTES entry gained `fragment`; Sections CSV absence, badges (30), summary-fit and filters-first intact at 375px | PASS |

Probes/gates: builder probe 176/176 PASS exit 0 (incl. 2 new Pass 521 assertions); hub probe 15/15; route-drift 76/76 (72 actions); shell-CSS-ownership + operator-confinement PASS; PHPStan `[OK]` exit 0 (baseline `$router` count 14→15 for Machines routes new registration); php -l clean on touched PHP; progress check ok.

Joint inspection at implementation submission: Worker rendered verification recorded above; Planner same-preview inspection at desktop + 375px was still required at that point and the job became `claimed` with the implementation commit (implementation and evidence complete), technical state pending Planner review. That inspection was later completed and the job technically accepted in Pass 521 — see the Planner technical acceptance section below.

## Planner technical acceptance (Pass 521, 2027-01-01)

Planner verdict recorded by Worker in canonical register: **technically_accepted** for the agreed single-source scope, covering implementation 84f17e2c, Relay 173b5400.

Planner inspection evidence:
- Independently inspected the same served preview at desktop and 375px: fragment is chrome-free, keeps the dark theme, and its content is vertically scrollable; fleet snapshot and machine rows are reachable, with no page-level horizontal overflow.
- Mobile detail recorded accurately: at 375px the machine table uses its own horizontal scrollbar, as the direct report does — **not all columns fit at once**; no claim is made that they do. Page-level (document) horizontal overflow remains absent.
- Direct route retains full chrome. Implementation diff reviewed; Worker light/dark/system checks and probe/gate results accepted as reported; Planner did not rerun commands.

Limitations preserved: unauthorized/unavailable access was not directly exercised (shared-path construction only). Owner acceptance is not requested for this routine in-scope closeout.
