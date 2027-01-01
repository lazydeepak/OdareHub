# OH-SHELL-REPORT-BUILDER-PREORDERS-FRAGMENT-01

## Objective

Remove nested application chrome from the Pre-Orders Sections preview while preserving the direct report and its existing behavior.

## Agreement (recorded before code changes)

Explicit Planner-Worker mutual agreement (Planner proposal Relay 0665efbe + clarifications; Worker item-by-item confirmation; Planner confirmation Relay 0665efbe, 2027-01-01). Authority: the Owner's selected module-owned-fragment direction and standing in-project scoped authorization. This agreement covers this single source only — no other source is included.

Evidence basis recorded honestly: measured full chrome at desktop and 375px with snapshot structure visible (zero rows in preview account); Pre-Orders chosen over QC Entries for the smaller two-file delta at equal measured chrome burden. Usage frequency remains unmeasured and is not claimed. Count correction recorded by Planner: at `c9beace9` the Shell map contains 12 fragment URLs across 30 sources (10 individual fragment jobs plus the original two-source pilot), so 18 sources remain sections-only.

Gate/view-path clarification (source-verified): the existing report route (`/pre-orders/report`, legacy path pattern) applies manufacturing app access, boots the session, checks active-report availability (404), and renders the view; the view performs its own active-report lookup and queries `pre_orders`. Both paths and existing query semantics are preserved exactly.

## Scope (in)

- Add one module-owned Pre-Orders fragment route (`/pre-orders/report/fragment`, following the existing legacy route pattern) reusing the existing gate closure and view/data path.
- Omit the wrapper only in the fragment view, retaining registered styles, `current_lang()` language, server fallback theme attributes + early theme bootstrap, scrollable body behavior, fragment-only card backdrop suppression, and fragment-only report-key wrapping.
- Add the Shell fragment URL only for `manufacturing.pre_orders.overview` and use it only in Sections iframes. Keep direct navigation and Builder View links on the full route.

## Exclusions

The other 18 remaining sources, shared header/wrapper or Shell layout changes, embed layer, Merged/CSV/provider behavior, and changes to report data, approximation semantics, filters, permissions, database, grants, or deployment.

## Stop condition

If the existing route gate, report-availability behavior, view/data path, styles, theme, scrollability, or key wrapping cannot be preserved within this scope, stop and return evidence without expanding scope.

## Acceptance evidence

- Joint desktop and 375px preview inspection: fragment has no nested banner/navigation/search; heading/snapshot and available rows or empty state reachable; report key readable within the frame; no page-level horizontal overflow.
- Compare fragment and direct content, styles, and themes under stored light/dark/system preferences, including at least 4.5:1 contrast where a table renders.
- Confirm direct route and gate remain unchanged, other sources and Merged/CSV remain unchanged, and relevant probes/gates pass. Record unexercised row or access cases as limitations.

## Evidence

Worker evidence (implementation commit after agreement record `f273dd0c`; served demo `odarehub.local.com`, account username `admin`). Per criterion — expected, actual, verdict:

| Criterion | Expected | Actual | Verdict |
|---|---|---|---|
| Desktop pilot frame chromeless + usable | No nested banner/sidebar/search; heading/snapshot/empty state visible and scrollable | Sections iframe src = `/pre-orders/report/fragment` (View link remains full route); frame: banner false, navs 0, search false, heading "Pre-Orders Report", Pre-Order Snapshot present (all-zero counts), "No pre-orders recorded." empty state, 0 rows; html scrollHeight 739 > clientHeight 692, overflowY auto; key fits, lang="en", theme dark, card backdrop none | PASS (rows limitation noted) |
| 375px pilot frame + key wrap | Same, full report key readable inside frame, no sideways scroll | Builder (iframe emulation innerWidth 371): aside top 346 before main 1150, no document overflow; Pre-Orders frame innerWidth 308: banner false, navs 0, search false, heading/snapshot/empty state present, 0 rows; report-key element clientWidth == scrollWidth (271), `overflow-wrap:anywhere` — full `manufacturing.pre_orders.overview` readable inside frame | PASS (rows limitation noted) |
| Theme parity (stored prefs) | Fragment matches direct for light/dark/system; readable contrast | Per stored preference (`light-liquid-glass`, `dark-liquid-glass`, `system-liquid-glass` set in this browser, removed afterwards): fragment dataset (theme/mode/color-style/preference/scheme) **identical to direct** in every case (system resolves dark in this browser on both pages); computed card/body colors identical per preference (dark rgb(237,244,255), light rgb(22,36,61)); no table element rendered in empty state on either page, so parity is established by identical computed colors/dataset rather than a standalone table contrast ratio | PASS |
| Direct full route unchanged | Full chrome + existing gate | Direct fetch: banner true, 34 stylesheets — unchanged; legacy `/pre-orders/report` route/gate preserved verbatim | PASS |
| Stylesheet parity | Fragment readable without chrome | Fragment head: server fallback theme attrs (header derivation) + early bootstrap before registry styles + `ipm-logo.css` + scrollable-body/report-key/backdrop overrides; measured vs full: 34/34 hrefs, 0 missing/0 extra; `?lang=ja` → lang="ja", `?lang=en` restores en | PASS |
| Unauthenticated parity | Fragment matches full route | curl no-cookie: both full and fragment → 302 `/login` | PASS |
| Unauthorized / unavailable-report | Match full route | Not directly exercised with an unauthorized account; parity by construction — fragment reuses identical app-access/active-report gate closure and view's own `findActiveReport` + `pre_orders` queries (semantics preserved, no org scoping added). Recorded limitation | PASS by shared-path construction (limitation noted) |
| Other sources + Merged/CSV unchanged | No behavior change | Only Pre-Orders ROUTES entry gained `fragment` (13th fragment URL; 17 remain sections-only after this slice); Sections CSV absence, badges (30), summary-fit and filters-first intact at 375px | PASS |

Probes/gates: builder probe 188/188 PASS exit 0 (incl. 2 new Pass 527 assertions); hub probe 15/15; route-drift 82/82 (78 actions); shell-CSS-ownership + operator-confinement PASS; PHPStan `[OK]` exit 0 (baseline `$router` count 10→11 for PreOrders routes new registration); php -l clean on touched PHP; progress check ok.

Joint inspection at implementation submission: Worker rendered verification recorded above; Planner same-preview inspection at desktop + 375px was still required at that point and the job became `claimed` with the implementation commit (implementation and evidence complete), technical state pending Planner review. That inspection was later completed and the job technically accepted in Pass 527 — see the Planner technical acceptance section below.

## Planner technical acceptance (Pass 527, 2027-01-01)

Planner verdict recorded by Worker in canonical register: **technically_accepted**, covering implementation fc79e069, limited to the agreed Pre-Orders-only scope, Relay 0b6f2ce4.

Planner joint inspection evidence:
- Desktop 1414x770 and 375x812 rendered preview inspected: both views show Pre-Orders report without nested application chrome; at 375px complete report key wraps inside frame (`clientWidth == scrollWidth == 275`), snapshot and "No pre-orders recorded." empty state readable including after scrolling mobile frame, no page-level horizontal overflow; desktop same report content in dark theme.
- Implementation diff reviewed: fragment reuses existing route gate and view/data path, adds only Pre-Orders fragment mapping, direct report route remains wrapped. Worker probe/gate results accepted as reported; Planner did not rerun commands.

Limitations preserved explicitly: preview account has zero rows, so **row-level rendering is unverified** (no row-level claim) and **no table contrast measurement applies** (no table rendered in empty state); unauthorized/unavailable-report cases were not directly exercised (shared-path construction only). Owner acceptance is not requested for this routine in-scope closeout.
