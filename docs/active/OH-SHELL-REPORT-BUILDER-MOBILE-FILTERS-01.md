# OH-SHELL-REPORT-BUILDER-MOBILE-FILTERS-01

## Objective

Make Report Builder filters reachable before users scroll through long section previews on narrow screens.

## Agreement (recorded before code changes)

Planner-Worker agreement (Relay aadc5445, 2027-01-01): Planner confirmed agreement for this bounded Shell Report Builder usability fix, subject to recording the job and agreement in the canonical register and brief before code changes. The accepted behavior change is explicit: on desktop, filters will precede the main report content in keyboard and reading order while remaining visually in the right column; this order and any usability limitation must be verified and recorded.

Current defect (Pass 509–512 evidence): at 375px the filter aside stacks below the main content (`shell-navigation.css` ≤860px single column, DOM `<main>` before `<aside>`), so filters sit after long 70vh section previews (measured top ≈1683px) and are unreachable without scrolling through them. A CSS-only visual reorder was rejected because keyboard/assistive-technology order would still encounter previews first.

## Scope (in)

- Move the existing filters `<aside>` before the main report content in the same form, so DOM, keyboard and assistive-technology order is controls before report content. No duplicated controls, no JavaScript.
- Preserve the desktop visual layout by explicitly placing main content in the left grid column and filters in the right column; reset placement at the existing narrow-screen breakpoint so filters appear before previews.
- Focused probe assertions for DOM order and grid placement.

## Exclusions

No filter semantics, data, authorization, iframe or shared-wrapper changes, provider expansion, CSV changes, presets, Designer/E1, database, grants, or deployment.

## Acceptance evidence

- At 375px, filters appear before the long previews, are usable without first scrolling through them, and the document does not scroll sideways.
- At desktop width, main content remains left and filters remain right with the existing visual arrangement.
- Keyboard traversal follows DOM order and reaches filters before preview content at desktop and 375px; desktop filters-first reading order recorded with any usability limitation.
- Print output remains unchanged because builder controls and filters remain excluded from print.
- Summary-fit, capability labels, and CSV mode behavior remain intact.
- Relevant builder probes and Shell reporting gates pass with per-criterion expected/actual/PASS-or-FAIL evidence.
- Worker and Planner inspect the same rendered preview at desktop and 375px before technical acceptance, recording viewport, workflow/state, findings and limitations.

## Evidence

Pending implementation (Worker evidence + claimed status to be recorded here; Planner same-preview inspection before technical acceptance).
