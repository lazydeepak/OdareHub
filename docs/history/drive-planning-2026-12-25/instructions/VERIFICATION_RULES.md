<!-- Archived Drive copy (dev export 2026-12-25), frozen evidence; repo register docs/progress.yaml governs current state. -->

# OdareHub — Verification Rules
Version 0.1 | 2026-12-03 | DRAFT agent guidance. Existing test contracts, authorization and environment restrictions govern.

## Define proof before changes
Planner and Worker agree expected behavior, acceptance criteria, owner boundary, test environment, negative cases, regression coverage and evidence. Check current baseline and reproduce the defect when safe. Test observable behavior, not just source-string presence; distinguish source audit, isolated fixture, disposable runtime, authenticated HTTP/browser and production evidence. Record tests actually run (command, environment, counts, exit status), skipped/unavailable tests and limitations. Do not claim a broader readiness level than proven.

## Existing verification entry points
- Architecture: `bash scripts/architecture/run_architecture_gates.sh` before architecture-related runtime edits, after applicable gate-driven doc/tool updates and before architecture commits. Review exact gate output; a heuristic PASS does not establish complete functional safety.
- Focused owner probes and applicable neighboring regressions; PHP lint (`php -l` on touched PHP); `git diff --check`; applicable deletion-family checks from the current architecture suite. Confirm actual commands and side effects before executing.
- Module health: `php tools/module_health_check.php` where relevant after inspecting current read-only behavior.
- Deployment readiness: `bash scripts/system/check_deployment_readiness.sh` is the documented read-only validation entrypoint; inspect current script and use verification mode, not `--apply`. Its contract checks inventory/backfill aging, CSS publisher lint and `--verify`, architecture gates and diff/public asset cleanliness. Publication is a separate explicit operation. A readiness PASS is not deployment authorization.

## Database and live safety
Database work requires applicable authorization and independently attested disposable target identity. The non-executing `disposable_db_harness.php` validates proof only; it never authorizes execution. Executable probes require the current configuration guard before DB autoload/bootstrap and live process/endpoint attestation through the applicable existing runner/authorizer. Do not run `run_business_integrity_regression.sh` or other DB probes merely because listed here: they may provision or execute SQL. Verify isolation, test-only identity, teardown ownership and prohibited installed DB access; fail closed on contradiction. Do not run live browser/HTTP, activation, migration or production apply outside approved scope. Preserve the 105B/105R incident boundaries.

## Review and acceptance
Worker reports changed files, evidence, counts, defects, limitations, commit/push when authorized and remaining risks. Planner reviews the agreed criteria and independently inspects available evidence; marks reported, verified and accepted separately. A blocked environmental check remains unverified, not a pass. Request a bounded correction or record partial completion without changing the milestone goal. No fabricated evidence or test reruns that exceed authorization.

## Sources
- [Architecture gates README](https://github.com/lazydeepak/OdareHub/blob/main/scripts/architecture/README.md)
- [Disposable DB testing README](https://github.com/lazydeepak/OdareHub/blob/main/scripts/testing/README.md)
- [Deployment readiness contract](https://github.com/lazydeepak/OdareHub/blob/main/scripts/system/deployment-readiness-orchestration-contract.md)
- [Module contract](https://github.com/lazydeepak/OdareHub/blob/main/docs/architecture/MODULE-CONTRACT.md)
- [Current-state router](https://github.com/lazydeepak/OdareHub/blob/main/docs/CURRENT.md)
