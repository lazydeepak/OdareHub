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

Pending implementation (job `ready` at agreement; becomes `claimed` only when implementation and evidence are complete, before Planner review).
