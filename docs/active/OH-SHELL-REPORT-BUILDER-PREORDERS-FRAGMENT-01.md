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

Pending implementation (job `ready` at agreement; becomes `claimed` only when implementation and evidence are complete, before Planner review).
