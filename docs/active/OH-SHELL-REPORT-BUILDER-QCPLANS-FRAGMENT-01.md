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

Pending implementation (job `ready` at agreement; becomes `claimed` only when implementation and evidence are complete, before Planner review).
