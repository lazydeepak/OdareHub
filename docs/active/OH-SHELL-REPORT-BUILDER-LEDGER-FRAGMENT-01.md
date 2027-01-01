# OH-SHELL-REPORT-BUILDER-LEDGER-FRAGMENT-01

## Objective

Remove nested application chrome from the Ledger Sections preview through a Ledger-owned fragment, preserving the direct full report route and existing behavior.

## Agreement (recorded before code changes)

Explicit Planner-Worker mutual agreement (Planner proposal Relay 915a9bca; Worker item-by-item confirmation; Planner confirmation Relay 128f8a57, 2027-01-01). Authority: the Owner's selected module-owned-fragment direction and standing in-project scoped authorization. This agreement covers this single source only — no other source is included.

Evidence basis recorded honestly: Ledger chosen for smaller two-file delta (route flag + view conditional) at equal measured chrome burden; usage frequency remains unmeasured and is not claimed.

## Scope (in)

- Add one Ledger fragment route using the existing app-access and active-report gate (`modules/Ledger/routes.php` closure) and the same view/data path (view's existing ledger queries unchanged).
- Render the existing Ledger view without the wrapper only for that route, with registered styles, locale (`current_lang()`), server fallback theme attributes + early bootstrap, and scrollable body behavior — the established fragment pattern, inside the Ledger-owned view only. No query-parameter suppression; no shared header/wrapper changes.
- Map the fragment only to `manufacturing.ledger.overview` for Sections iframes. Keep direct navigation and Builder View links on the full report route.

## Exclusions

Other 22 sections-only sources, shared header/wrapper or Shell layout changes, embed layer, Merged/CSV/provider behavior, Ledger data/filter/permission changes, database, grants, and deployment.

## Stop condition

If the existing gate, data path, styles, theme behavior, or scrollability cannot be preserved inside this module-owned route/view plus the one-source Shell mapping, stop and return evidence without expanding scope.

## Acceptance evidence

- Desktop and 375px: fragment has no nested banner, navigation, or search; heading and snapshot or empty state are visible and reachable; there is no page-level horizontal overflow; any table-internal scrolling matches the direct report.
- Fragment and direct report content, styles, and theme match, including stored light, dark, and system preferences with contrast at least 4.5:1.
- Direct route retains full chrome and its existing gate; unauthenticated behavior matches.
- Other sources and Merged/CSV behavior remain unchanged.
- Relevant probes and gates pass with per-criterion expected/actual/PASS-or-FAIL. Worker and Planner inspect the same rendered preview at desktop and 375px before technical acceptance. Record any access case not directly exercised as a limitation.

## Evidence

Worker evidence (implementation commit after agreement record `4306c8cd`; served demo `odarehub.local.com`, account username `admin`). Per criterion — expected, actual, verdict:

| Criterion | Expected | Actual | Verdict |
|---|---|---|---|
| Desktop pilot frame chromeless + usable | No nested banner/sidebar/search; heading/snapshot or empty state visible and scrollable | Sections iframe src = `/apps/manufacturing/ledger/report/fragment` (View link remains full route); frame: banner false, navs 0, search false, heading "Ledger Report", 30-Day Snapshot present with "No recent ledger movements" empty state, 0 rows; html scrollHeight 762 > clientHeight 692, overflowY auto (scrollable) | PASS (rows limitation noted) |
| 375px pilot frame | Same, no sideways scroll | Builder (iframe emulation innerWidth 371): aside top 346 before main 1150, no document overflow; Ledger frame banner false, navs 0, search false, heading/snapshot/empty state present, 0 rows; html scrollHeight 954 > clientHeight 688 scrollable | PASS (rows limitation noted) |
| Theme parity (stored prefs) | Fragment matches direct for light/dark/system; readable contrast | Per stored preference (`light-liquid-glass`, `dark-liquid-glass`, `system-liquid-glass` set in this browser, removed afterwards): fragment dataset (theme/mode/color-style/preference/scheme) **identical to direct** in every case (system resolves dark in this browser on both pages); computed colors identical where measurable (dark default: body/card text rgb(237,244,255) both pages; no table element rendered in empty state on either page, so table-bg contrast is established by exact computed-color parity with the direct report rather than a standalone ratio) | PASS |
| Direct full route unchanged | Full chrome + existing gate | Direct fetch: banner true, 34 stylesheets — unchanged | PASS |
| Stylesheet parity | Fragment readable without chrome | Fragment head: server fallback theme attrs (header derivation) + early bootstrap before registry styles + `ipm-logo.css` + scrollable-body override; measured vs full: 34/34 hrefs, 0 missing/0 extra; `?lang=ja` → lang="ja", `?lang=en` restores en | PASS |
| Unauthenticated parity | Fragment matches full route | curl no-cookie: both full and fragment → 302 `/login` | PASS |
| Unauthorized / unavailable-report | Match full route | Not directly exercised with an unauthorized account; parity by construction — fragment reuses identical app-access/active-report gate closure and unchanged view ledger queries (global-pool semantics preserved, no org scoping added). Recorded limitation | PASS by shared-path construction (limitation noted) |
| Other sources + Merged/CSV unchanged | No behavior change | Only Ledger ROUTES entry gained `fragment`; Sections CSV absence, badges (30), summary-fit and filters-first intact at 375px | PASS |

Probes/gates: builder probe 178/178 PASS exit 0 (incl. 2 new Pass 522 assertions); hub probe 15/15; route-drift 77/77 (73 actions); shell-CSS-ownership + operator-confinement PASS; PHPStan `[OK]` exit 0 (baseline `$router` count 46→47 for Ledger routes new registration); php -l clean on touched PHP; progress check ok.

Joint inspection at implementation submission: Worker rendered verification recorded above; Planner same-preview inspection at desktop + 375px was still required at that point and the job became `claimed` with the implementation commit (implementation and evidence complete), technical state pending Planner review. That inspection was later completed and the job technically accepted in Pass 522 — see the Planner technical acceptance section below.

## Planner technical acceptance (Pass 522, 2027-01-01)

Planner verdict recorded by Worker in canonical register: **technically_accepted** for the agreed Ledger-only scope, covering implementation 41d5bde0, Relay 08d664a7.

Planner inspection evidence:
- Inspected the same rendered preview at desktop and 375x812: at 375x812 page width is 375px with no horizontal overflow; Ledger fragment has no nested navigation or search, shows report heading, snapshot, movement breakdown, and empty state; scrolling the frame brings "No recent ledger movements" into view. At desktop the fragment also showed heading, snapshot, and empty state without nested chrome.
- Worker contrast/parity, style, access, and probe/gate evidence accepted as reported in the evidence table above.

Limitations preserved explicitly: the preview account has 0 Ledger rows, so **row-level rendering is unverified** (no row-level claim); **no standalone table contrast measurement** was possible because no table rendered in the empty state; unauthorized/unavailable-report cases were not directly exercised (shared-path construction only). Owner acceptance is not requested for this routine in-scope closeout.
