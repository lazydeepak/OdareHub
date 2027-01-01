# OH-SHELL-REPORT-BUILDER-ASSEMBLYPLANS-FRAGMENT-01

## Objective

Remove nested application chrome from the Assembly Plans Sections preview while preserving the direct report and its existing behavior.

## Agreement (recorded before code changes)

Explicit Planner-Worker mutual agreement (Planner proposal Relay 69b1c9ba; Worker item-by-item confirmation; Planner confirmation Relay 69b1c9ba, 2027-01-01). Authority: the Owner's selected module-owned-fragment direction and standing in-project scoped authorization. This agreement covers this single source only — no other source is included.

Evidence basis recorded honestly: measured full chrome at desktop and 375px with snapshot structure visible (zero rows in preview account); Assembly Plans chosen over QC Entries for the smaller two-file delta at equal measured chrome burden. Usage frequency remains unmeasured and is not claimed.

Gate/view-path clarification (source-verified): the existing `$assemblyPlansReport` closure applies `Auth::requireRouteAccess('/manufacturing/assembly-plans')`, calls `AssemblyPlanService::requireAvailability()` (503 unavailable response preserved verbatim by reuse), and renders the report view; the view performs its own active-report lookup before its existing queries. Both paths and existing data semantics are preserved.

## Scope (in)

- Add one module-owned Assembly Plans fragment route reusing the existing `$assemblyPlansReport` closure and view/data path.
- Omit the wrapper only in the fragment view, retaining registered styles, `current_lang()` language, server fallback theme attributes and early theme bootstrap, scrollable body behavior, fragment-only card backdrop suppression, and fragment-only report-key wrapping.
- Add the Shell fragment URL only for `manufacturing.assembly_plans.readiness` and use it only in Sections iframes. Keep direct navigation and Builder View links full-page.

## Exclusions

The other 18 remaining sources, shared header/wrapper or Shell layout changes, embed layer, Merged/CSV/provider behavior, and changes to report data, approximation semantics, filters, permissions, database, grants, or deployment.

## Stop condition

If the existing route gate, availability behavior, view/data path, styles, theme, scrollability, or key wrapping cannot be preserved within this scope, stop and return evidence without expanding scope.

## Acceptance evidence

- Joint desktop and 375px preview inspection: fragment has no nested banner/navigation/search; heading/snapshot and available rows or empty state reachable; report key readable within the frame; no page-level horizontal overflow.
- Compare fragment and direct content, styles, and themes under stored light/dark/system preferences, including at least 4.5:1 contrast where a table renders.
- Confirm direct route and 503 availability behavior remain unchanged, other sources and Merged/CSV remain unchanged, and relevant probes/gates pass. Record any unexercised row or access cases as limitations.

## Evidence

Pending implementation (job `ready` at agreement; becomes `claimed` only when implementation and evidence are complete, before Planner review).
