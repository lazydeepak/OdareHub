# OH-SHELL-REPORT-BUILDER-SUMMARY-FIT-01

## Objective

Make the selected-source summary in the Shell Report Builder fit inside its panel at 375px so its content wraps or ellipsizes inside the panel instead of being clipped at the card edge.

## Agreement (recorded before code changes)

Planner-Worker agreement (Pass 512): objective, scope, exclusions and acceptance evidence below were proposed by the Planner and confirmed by the Worker without challenge to any item. Authority basis recorded by the Planner: Owner direction to inspect the real workspace/report experience, agree what needs fixing first, and fix it; this small Shell-only correction is within that direction and creates no authority for the excluded shared-wrapper or cross-module changes.

Confirmed live defect (Pass 512 read-only discovery, served demo + local source `992827b8` == origin/main): at 375px the `.report-builder-sources-panel` flex item renders 407px wide inside a 310px parent (right edge 439 vs root right edge 359, `overflow-x:hidden` on `.report-builder-root`), so the selected-source summary is clipped mid-word at the card edge while the document itself does not overflow (`scrollWidth == clientWidth`). The inner span's ellipsis rule (`shell-navigation.css:32`) never engages because the panel itself cannot shrink (`flex:1 1 100%` at line 30 without `min-width:0`).

## Scope (in)

- Smallest Shell CSS correction: allow `.report-builder-sources-panel` to shrink (`min-width:0`) in `apps/Shell/styles/shell-navigation.css`, published to the registered Shell asset.
- One focused regression assertion in `apps/Shell/Tests/probe_report_hub_builder.php`.

## Exclusions

No iframe/chrome changes, no shared wrapper/header changes, no destination-route changes, no CSV behavior changes, no providers, data, permissions, presets, Designer/E1, database, or migration changes. The repeated-chrome Sections composition question is a separate design candidate (assessed in the Pass 512 reply) and is not implemented by this job.

## Acceptance evidence

- At 375px, panel right edge does not exceed its parent/root, and the full selected-source summary is readable through wrapping or visible ellipsis.
- `documentElement.scrollWidth <= clientWidth`; mode, view and Apply controls remain reachable without horizontal scrolling.
- At desktop width, the summary still presents both selected source names and the panel layout is unchanged.
- Existing Report Builder tests/probes and relevant gates pass.
- After implementation, Worker and Planner inspect the same rendered preview at desktop and 375px and record their separate observations before technical acceptance.

## Evidence

Pending implementation (Worker rendered verification + Planner joint inspection to be recorded here after the same-preview check).
