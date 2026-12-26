# Milestone — Metadata / Documentation Reconciliation

Status: Active brief. Read-only audit. No shared/foundation promotion. No schema/runtime change.

Canonical authority for reconciliation rules:
- `docs/CURRENT.md` (current-state router)
- `docs/architecture/archive/audits/markdown-freshness-authority-audit.md` (classification rules, bucket definitions)
- `docs/BACKLOG.md` (documentation backlog item #4 — archive/marking pass)
- `docs/architecture/ODAREHUB-OS-ARCHITECTURE-CHARTER-V1.md` (terminology authority)
- `plugins/AGENTS.md`, `plugins/Base/AGENTS.md` (plugin vocabulary debt source)
- App/manifests (`manifest.php`) — manifest vocabulary source
- `engineering/Procurement/` — classification-uncertain reference

Bounded audit scope:
1. Reconcile stale terminology (ARCHITECTURE.md vs docs/identity/; legacy Plugin naming in plugin files vs manifest vocabulary).
2. Distinguish runtime compatibility vocabulary (`Plugins\...`, legacy `Base`, transitional fields like `me_dashboard_blocks`, `operator_views`, manifest `status`/`category`/`group`) from target architecture vocabulary (`App`, `Module`, `Platform`, `Shell`, `Studio`, `Shared Foundation` contracts, `Canonical` ownership).
3. Document legacy `Plugins\...` naming compatibility debt explicitly — source of truth: `plugins/AGENTS.md` and `plugins/Base/AGENTS.md`; debt location: transitional references in Base/Platform compatibility surfaces (per audit Bucket 8 / Bucket 4).
4. Reconcile misleading design/documentation claims (e.g., `DesignSystem/README.md` claims inert; `Shell/Style/README.md` or design-system placeholders vs runtime reality) — only add status headers (`Status: superseded` / `Status: active` / `Status: historical evidence`) without rewriting content.
5. Confirm Procurement classification remains uncertain — `engineering/Procurement/work.md` shows no verified objective, no completed evidence; `engineering/Procurement/overview.md` has empty sections. Document the uncertainty explicitly (evidence-insufficient) rather than promoting a false classification.
6. Preserve protected residual files: `docs/active/README.md`, 4 hospitality reference docs, `work/shared-parties-foundation/docs/shared-parties-foundation/canonical-party-contract.md`, `storage/` artifacts.

Exclusions:
- No Shared/Foundation promotion.
- No schema/runtime change.
- No namespace migration.
- No new services/routes/controllers.
- No app/module restructuring.
- No deployment.
- No file moves/deletions (only in-place status headers on confirmed superseded/stale candidates, per audit guardrails).

Deliverable:
Single documentation commit (`docs(architecture): reconcile metadata and vocabulary`) containing:
- Reconciliation note in `docs/architecture/archive/audits/metadata-vocabulary-reconciliation.md` (new, bounded).
- Status-header updates only on confirmed superseded/stale docs (per audit list: `access-control-view-architecture.md`, `unified-operational-landing-strategy.md`, `API-DEPRECATION-POLICY.md`, `shell-overlay-implementation-roadmap.md` if superseded, `DesignSystem/README.md` factual update only, executed style-chain planning docs only if confirmed superseded — no mass edit).
- Procurement classification note appended to `engineering/Procurement/work.md` (evidence-insufficient, not promoted).
- Plugin vocabulary debt note in `docs/discussions/` or `docs/architecture/` (short, durable reference, no promotion).
- No changes to `docs/active/README.md` or active hospitality docs (preserved).

Validation before commit:
- `git diff --cached --check`
- `git diff --cached --stat` confirms only expected files
- Confirm no `work/`, `storage/`, `docs/active/hospitality-*.md` changes staged
- Confirm `docs/architecture/archive/audits/metadata-vocabulary-reconciliation.md` does not claim shared-foundation promotion

## Technical acceptance (2026-12-26)

Planner technically accepts this reconciliation at the documented
verification boundary (claimed -> verified -> technically_accepted;
Owner acceptance pending). Measured criteria:

| Measure | Actual |
|---|---:|
| In-scope records inspected | 9 |
| Previously reconciled candidates confirmed accurate | 4 |
| Existing records requiring factual correction | 0 |
| Unresolved findings retained | 2 (Procurement classification; plugin vocabulary debt) |
| Executable behavior changes | 0 |
| Protected residuals modified | 0 |

Verification commands: `python3 scripts/progress_tool.py check` (ok);
`git show faef878b --numstat` (reconciliation file +21/-0 additive only -
the transient overwrite during preparation was restored pre-commit and
is disclosed in the umbrella record); broken-reference existence check
over all cited paths (12 OK, 1 broken found and corrected:
`docs/access-control-view-architecture.md` header pointed to
`docs/architecture/experience-composition-architecture-plan.md`; actual
canonical plan path is `docs/experience-composition-architecture-plan.md`
- header path corrected, content untouched). The four previously
corrected documents are confirmed-accurate records, not newly discovered
discrepancies. Historical decisions, failed qualifications, and
Owner-pending items preserved.
