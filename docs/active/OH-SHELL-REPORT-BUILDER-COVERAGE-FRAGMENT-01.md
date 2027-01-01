# OH-SHELL-REPORT-BUILDER-COVERAGE-FRAGMENT-01

## Objective

Remove nested application chrome from the Coverage Sections preview with a module-owned fragment, preserving the direct full report route and all other behavior.

## Agreement (recorded before code changes)

Explicit Planner-Worker mutual agreement (Planner proposal Relay cb466138; Worker item-by-item confirmation; Planner confirmation Relay bd76c84b, 2027-01-01). Authority: the Owner's selected module-owned-fragment direction and standing in-project scoped authorization. This agreement covers this single source only — no other source is included.

Evidence basis recorded honestly: Coverage chosen over QC Entries because the measured preview shows actual snapshot content and nine table rows at desktop and 375px (QC Entries showed a required-organization empty state), and Coverage has the smaller route/view change (no form, no controller). This is a scope and visible-content rationale, **not** a usage-frequency claim — usage was not measured.

## Scope (in)

- Add a module-owned Coverage fragment route reusing the existing app-access and active-report gate (`modules/Coverage/routes.php` closure).
- Omit the wrapper only in the fragment view, with registered styles and `current_lang()` document language. No query-parameter suppression; no shared header/wrapper changes.
- Map the fragment only to `manufacturing.coverage.overview` for the Sections iframe. Keep direct/View routes full-page.
- Preserve Coverage's existing global-pool query and data semantics exactly. Do not add organization scoping.

## Exclusions

Other sources, shared wrapper/header, embed layer, Merged/CSV/provider behavior, filter/data/permission semantics, DB, grants, and deployment.

## Stop condition

If the existing gate, view-query data path, or required styles cannot be preserved without expanding scope, stop and return evidence for renewed agreement.

## Acceptance evidence

- Desktop and 375px rendering: Coverage frame has no nested banner/navigation/search, shows heading/snapshot/table content, and no horizontal overflow; fragment content compared with the direct report.
- Direct route/gate behavior, style parity, and unauthenticated parity verified; other sources/Merged/CSV unchanged.
- Relevant probes and gates pass with per-criterion expected/actual/PASS-or-FAIL. Worker and Planner inspect the same preview at desktop and 375px before technical acceptance. Record limits honestly.

## Evidence

Pending implementation (job `ready` at agreement; becomes `claimed` only when implementation and evidence are complete, before Planner review).
