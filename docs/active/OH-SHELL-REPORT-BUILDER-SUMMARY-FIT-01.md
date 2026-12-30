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

Worker evidence (implementation commit, served demo `odarehub.local.com`, account username `admin`):

- CSS: `.report-builder-sources-panel{flex:1 1 100%;min-width:0;…}` in `apps/Shell/styles/shell-navigation.css`, published asset updated by `publish_registered_css.php --apply` (exactly 1 asset changed).
- Probe: `probe_report_hub_builder.php` 145/145 PASS exit 0 (incl. new Pass 512 min-width:0 assertion); `probe_report_hub.php` 15/15; route-drift 69/69 (65 actions); shell-CSS-ownership + operator-confinement gates PASS; progress check ok.
- Rendered desktop (1046px): summary shows both selected names in full, panel layout unchanged, no document overflow.
- Rendered 375px (same-origin 375px iframe emulation, innerWidth 371): panel right edge 342 == parent right 342 ≤ root right 359 ≤ viewport 371 (pre-fix panel was 407px/right 439 clipped at card edge); summary span now ellipsizes inside the panel (scrollWidth 385 > clientWidth 288, `text-overflow:ellipsis`, screenshot shows “…Material…” inside the card); `scrollWidth ≤ clientWidth`; Mode/View/Apply present and reachable without horizontal scrolling.
- Joint inspection: Worker rendered verification recorded above; Planner same-preview inspection at desktop + 375px still required before technical acceptance (this job remains claimed, technical state pending).

Separate confirmed issue preserved, not fixed here: sections-mode CSV returns a source listing instead of report data (Pass 512). Repeated-chrome Sections composition remains a separate design candidate.

## Planner technical acceptance (Pass 512, 2026-12-30)

Planner verdict recorded by Worker in canonical register: **technically_accepted** (limited to this summary-fit job only).

Evidence reviewed by Planner:
- Planner inspected the same served Report Builder preview at desktop and 375px (joint inspection with Worker evidence above).
- Desktop: both selected-source names visible; panel remains within its parent.
- 375px: panel right edge matches its parent, source summary ellipsizes inside the card, document scroll width equals client width, Mode/View/Apply reachable.
- Worker evidence in this brief: builder probe 145/145, hub probe 15/15, route-drift 69/69, CSS-ownership and operator-confinement gates PASS, progress validation ok. Planner reviewed these recorded results but did not rerun the commands in this pass.

Explicitly not covered by this verdict: the repeated full application chrome inside Sections-mode previews remains open (separate design candidate; no shared-header change authorized), and sections-mode CSV behavior remains a separate confirmed issue. Owner acceptance pending separately; technical acceptance does not imply it.
