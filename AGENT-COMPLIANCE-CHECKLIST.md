# AGENT-COMPLIANCE-CHECKLIST

Status: retired session log (2026-12-12). The full history is archived verbatim
at `docs/history/compliance-checklist-log.md`; nothing was edited or
deduplicated.

- Blank checklist template: `docs/architecture/AGENT-COMPLIANCE-CHECKLIST.md`
- Archived history of the rules file: `docs/history/agents-session-log.md`
- Rules and startup routing: `AGENTS.md`, `docs/CURRENT.md`

## OH-IPM-WORKFLOW-RECONCILIATION-01 — closeout

**Date:** 2026-12-16
**Status:** Read-only investigation + authorized bounded lifecycle correction complete.

- Report artifact: `docs/architecture/archive/audits/oh-ipm-workflow-reconciliation-2026-12-16.md` — committed and pushed (`1470460`).
- Closeout report: `docs/architecture/archive/audits/oh-ipm-workflow-closeout-2026-12-16.md` — committed and pushed (`1470460`).
- Lifecycle correction: nullable text fields (`notes`, `rejection_reason`, `exception_notes`) in lifecycle-only update path now preserve NULL instead of converting to `''`. File: `apps/Manufacturing/modules/ProductionEntries/Controllers/ProductionEntriesController.php`. Probe: 32/32 PASS. PHP lint PASS. Architecture gates PASS. Diff hygiene PASS.
- QC submission identity: investigated; recommended against reusing ProductionEntry mechanism. Requires Owner-approved schema change.
- Upstream handoff: traced Released mold → machine compatibility → process config → production plan → setup/changeover → production recording. Identified 4 concrete gaps; 1 independently implementable (bounded setup evidence display).
- Posting-authority HOLD recorded: OH-MFG-POSTING-AUTHORITY-01, Owner-gated, no deadline.
- No Core/Auth/ACL changes. No database access. No migration execution. No activation or deployment. No stash operations.

## OH-SETUP-BOOTSTRAP-AUDIT-01 — closeout

**Date:** 2026-12-17
**Status:** Implemented at source level; uncommitted.

Core touched? YES (Owner-approved: this task's instruction "fix all" follows the recorded request for Core approval).
AGENTS.md followed? YES. All routes under `/apps/{app}`? YES (no route changes).
Hardcoded UI removed? YES from `public/views/setup/core.php`; ja/ne translations added, native review pending.
Server-side auth enforced? YES (unchanged). Orphan code removed? YES (duplicate 2FA error block, dead static phase states).

- Brand: `APP_NAME` `'Susankhya OS'` → `'OdareHub'` (`app/Core/helpers.php`), TOTP issuer → `APP_NAME`, plus dependent Core locale labels and services (`VersionCatalogService`, `UpgradeAssistantService`, `HealthDashboardService`, `CoreSetupService`, `SetupController` defaults, `versioning/core.php`).
- Setup view: hardcoded English moved to `setup.*` keys (en/ja/ne); `aria-live`/`aria-describedby`, table caption, `autocomplete`, port bounds, timezone datalist; duplicate 2FA error suppressed; verify phase states now data-driven.
- Evidence: PHP lint PASS (12 files); `/setup` HTTP 200 rendering `OdareHub v0.5.0 © 2026`; en/ja/ne locale arrays load; architecture gates PASS with `ARCHITECTURE_GATE_ALLOW_CORE=1` (deletion family 28/28).
- Risks: ja/ne translations need native review; authenticated/browser acceptance not executed; remaining legacy "Susankhya" references are intentional compatibility or outside this scope.
