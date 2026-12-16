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

- Report artifact: `docs/architecture/oh-ipm-workflow-reconciliation-2026-12-16.md` — committed and pushed (`1470460`).
- Closeout report: `docs/architecture/oh-ipm-workflow-closeout-2026-12-16.md` — committed and pushed (`1470460`).
- Lifecycle correction: nullable text fields (`notes`, `rejection_reason`, `exception_notes`) in lifecycle-only update path now preserve NULL instead of converting to `''`. File: `apps/Manufacturing/modules/ProductionEntries/Controllers/ProductionEntriesController.php`. Probe: 32/32 PASS. PHP lint PASS. Architecture gates PASS. Diff hygiene PASS.
- QC submission identity: investigated; recommended against reusing ProductionEntry mechanism. Requires Owner-approved schema change.
- Upstream handoff: traced Released mold → machine compatibility → process config → production plan → setup/changeover → production recording. Identified 4 concrete gaps; 1 independently implementable (bounded setup evidence display).
- Posting-authority HOLD recorded: OH-MFG-POSTING-AUTHORITY-01, Owner-gated, no deadline.
- No Core/Auth/ACL changes. No database access. No migration execution. No activation or deployment. No stash operations.
