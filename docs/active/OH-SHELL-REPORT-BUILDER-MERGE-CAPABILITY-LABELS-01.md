# OH-SHELL-REPORT-BUILDER-MERGE-CAPABILITY-LABELS-01

## Objective

Show, beside each Report Builder source, whether it has a merged-table provider or remains a separate section in Merged table mode, so source-combination behavior is predictable before Apply.

## Agreement (recorded before code changes)

Planner-Worker agreement (Relay 12c31d20, 2027-01-01): Planner proposed the objective, scope, exclusions and acceptance evidence below; Worker confirmed the exact proposal without challenge (Pass 513 discussion: pre-selection capability indication as ordered first correction). This slice does not resolve the repeated chrome inside Sections previews, which remains a separate unresolved item.

## Scope (in)

- Derive capability solely from the existing `ReportMergeService::providerKeys()` list (9 provider-backed sources); do not duplicate or change provider registration.
- Show clear localized text beside all 30 sources distinguishing merged-table-capable from sections-only sources. Labels describe capability only and must not imply a provider is guaranteed to return rows.
- Preserve source order, the current two defaults, selection behavior, output, and existing empty/partial/failure notices.
- Focused probe coverage for the 9 provider-backed and 21 sections-only source labels.

## Exclusions

No provider expansion, grouping or reordering, iframe/shared-wrapper changes, mobile filter relocation, CSV or preset changes, Designer/E1, database, grants, migrations, or deployment. Repeated chrome and Sections-mode CSV remain separate unresolved items.

## Acceptance evidence

- Correct capability labels for all 30 sources, including 9 provider-backed and 21 sections-only.
- Labels readable and accessible at desktop and 375px, with no page-wide horizontal overflow.
- Defaults unchanged and applying the default pair in Merged table mode preserves existing output.
- Relevant probes and gates pass.
- Worker and Planner inspect the same rendered preview at desktop and 375px and record separate observations before technical acceptance.

## Evidence

Worker evidence (implementation commit, served demo `odarehub.local.com`, account username `admin`):

- Implementation: sources panel derives capability from `ReportMergeService::providerKeys()` set (no duplicated registration); each of the 30 source labels shows localized `Merged table` / `Separate section` text (`reports.builder_capability_merged` / `reports.builder_capability_sections_only`, en/ja/ne) in a `.report-builder-capability` pill. Labels state capability only; no row-count or guarantee language. Published Shell asset updated via `publish_registered_css.php --apply` (shell.navigation only).
- Probes: builder probe 151/151 PASS exit 0 (incl. 6 new Pass 513 assertions: providerKeys count 9, panel labeling, CSS, en/ja/ne strings); hub probe 15/15; route-drift 69/69; shell-CSS-ownership + operator-confinement gates PASS; progress check ok; php -l clean on view + 3 lang files.
- Rendered desktop (1046px, panel expanded): 30/30 sources badged — 9 "Merged table", 21 "Separate section", 0 missing; checked defaults unchanged (Production Plan Next Two Weeks + Materials & Supply Report); summary intact; no document overflow.
- Merged default pair preserved: merged GET for the two defaults renders 8 Materials rows with Production Plans named under "No rows in current filters" — same output/notices as pre-change baseline.
- Rendered 375px (same-origin 375px iframe emulation, innerWidth 371, panel expanded): 9/21 badge counts; sampled badges inside viewport; summary-fit regression holds (panel right 342 == parent right, root 359 ≤ 371, summary ellipsizes inside card); no document overflow; Mode/View/Apply present.
- Joint inspection at implementation submission: Worker rendered verification recorded above; Planner same-preview inspection at desktop + 375px was still required at that point and the job remained claimed (technical state pending). That inspection was later completed and the job technically accepted in Pass 513 — see the Planner technical acceptance section below.

Separate unresolved items preserved, untouched: repeated full chrome inside Sections previews; sections-mode CSV listing behavior.

## Planner technical acceptance (Pass 513, 2027-01-01)

Planner verdict recorded by Worker in canonical register: **technically_accepted** (limited to this capability-labels job only), Relay 41a4a4d2 / b5119aa9.

Planner same-preview inspection (signed-in Report Builder):
- Desktop: all 30 source labels visible — 9 "Merged table", 21 "Separate section"; both defaults are merged-table capable.
- 375x812: labels stay inside their source rows, selected-source summary ellipsizes inside the card, documentElement.scrollWidth == clientWidth, no page-wide horizontal overflow.

Worker evidence reviewed by Planner at commit 74bb3df9 (commands not rerun by Planner): builder probe 151/151, hub probe 15/15, route-drift 69/69, PHP lint, CSS-ownership and operator-confinement gates, progress validation passing; commit diff confirms labels/translations/Shell styling/probe assertions/docs only, with no provider-registration or selection/output behavior change.

Explicitly outside this verdict: repeated full chrome inside Sections previews and Sections-mode CSV behavior remain separate unresolved items. Owner acceptance not requested for this routine bounded correction; technical acceptance does not imply it.
