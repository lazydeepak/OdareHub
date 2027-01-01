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

Pending implementation (job `ready` at agreement; becomes `claimed` only when implementation and evidence are complete, before Planner review).
