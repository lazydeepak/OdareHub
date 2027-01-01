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

Worker evidence (implementation commit after record `6dc1387f`; served demo `odarehub.local.com`, account username `admin`). Per criterion — expected, actual, verdict:

| Criterion | Expected | Actual | Verdict |
|---|---|---|---|
| 375px filters before previews | Filters appear before long previews, usable without scrolling through them; no sideways scroll | Iframe emulation (innerWidth 371): aside top 375 (directly below Mode/View/Apply) vs main top 1179; filters first in DOM order (`date_from` first filter focusable before main actions); `scrollWidth ≤ clientWidth` | PASS |
| Desktop visual layout | Main left, filters right, existing arrangement | Main rect left 116 width 613; aside left 745 width 260 (right column) — explicit `grid-column:1/2` placement | PASS |
| Keyboard/DOM order desktop + 375px | Controls before preview content in traversal | DOM-order focusable scan: first filter (`input[name=date_from]`) precedes first main action (`#reportBuilderPrintMain`) at both widths. Recorded limitation: on desktop keyboard/AT users now encounter the filter rail (~20 stops incl. per-source groups/preset controls) before main actions and iframe contents — the accepted behavior change; visual order unchanged | PASS (with recorded limitation) |
| Print unchanged | Controls/filters excluded from print | Source unchanged: `@media print` hides `.report-builder-top` and `.report-builder-filters`, body `display:block` (css print block) — DOM position irrelevant to print. Not runtime print-previewed this slice | PASS (source-backed) |
| Regressions intact | Summary-fit, capability labels, CSV behavior unchanged | 375px: panel right 342 == parent, summary ellipsizes (truncated=true), 30 capability badges present, Sections CSV link absent; desktop: 30 badges, no CSV link in Sections, no document overflow | PASS |

Implementation shape: aside block moved unchanged before `<main>` inside the same GET form (git diff shows the 59-line block relocated; no control duplicated, no JavaScript added); CSS adds explicit desktop `grid-column` placement (main 1 / filters 2) with `grid-column:auto` reset inside the existing ≤860px media query; published asset updated (shell.navigation only). Form submission semantics unchanged (named inputs submit regardless of order; JS is ID/selector-based).

Probes/gates: builder probe 159/159 PASS exit 0 (incl. 2 new Pass 515 assertions: aside-before-main DOM order, grid placement + narrow reset); hub probe 15/15; route-drift 69/69; shell-CSS-ownership + operator-confinement gates PASS; PHPStan `[OK]` exit 0; progress check ok.

Joint inspection: Worker rendered verification recorded above; Planner same-preview inspection at desktop + 375px still required before technical acceptance (job remains claimed, technical state pending).
