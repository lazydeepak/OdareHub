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

Pending implementation (job `ready` at agreement; becomes `claimed` only when implementation and evidence are complete, before Planner review).
