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

Pending implementation (job `ready` at agreement; becomes `claimed` only when implementation and evidence are complete, before Planner review).
