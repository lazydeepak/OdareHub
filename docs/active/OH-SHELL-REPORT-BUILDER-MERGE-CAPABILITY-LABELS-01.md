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

Pending implementation (Worker rendered verification + Planner joint inspection to be recorded here after the same-preview check).
