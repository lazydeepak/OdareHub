<!-- Archived Drive copy (dev export 2026-12-25), frozen evidence; repo register docs/progress.yaml governs current state. -->

# OdareHub — Security Rules
Version 0.1 | 2026-12-03 | DRAFT operational guidance; canonical security/owner contracts and existing authorization gates govern.

## Security requirements
Apply server-side authorization to every route and action, including direct requests, reports, exports and provider callbacks. No UI-only protection, hidden endpoints, production debug routes or bypass flags. Validate input and identity, escape output, avoid data leakage. App removal removes access surface. ACL allow/deny is not presentation; module access alone does not prove record-level or tenant/organization scope. Fail closed when authority is missing, ambiguous, malformed or stale; do not infer broad access from absent evidence. Preserve existing explicit unrestricted-scope semantics only where the owning contract establishes them.

## Change review
Planner and Worker identify affected identities, trust boundaries, entry points, data and mutation paths, lifecycle, permission/record scope, cross-user access, sensitive outputs, validation/CSRF, audit attribution, concurrency/idempotency and failure modes where applicable. Test denial and negative paths in addition to allowed paths. Do not add a competing authorization subsystem or use tests to legitimize an unapproved policy. No secrets, real personnel/payroll records or credentials in prompts, logs, Drive or commits. Protect existing incident evidence and unrelated artifacts.

## Restricted operations and incident handling
Core/Auth/ACL changes, live database/SQL, migrations, activation, sensitive-data restoration and production deployment remain subject to explicit applicable authority; this draft provides none. Never bootstrap the installed DB for a supposedly read-only probe. Check transitive initialization and current disposable-entry-point safeguards before execution. Do not use installed configuration or ServBay credentials for business probes. OH-AUTO2-105R is a separately recorded open incident with impact undetermined; OH-AUTO2-105B assessment remains separately blocked in inspected records. The 105S guard does not resolve the incident. Reconfirm current state and authority before action; preserve evidence; do not clean up or investigate via database operations without authorization.

## Sources
- [SECURITY-POLICY](https://github.com/lazydeepak/OdareHub/blob/main/docs/architecture/SECURITY-POLICY.md)
- [Core lock](https://github.com/lazydeepak/OdareHub/blob/main/docs/architecture/CORE-LOCK-POLICY.md)
- [Business ownership contract](https://github.com/lazydeepak/OdareHub/blob/main/docs/architecture/business-app-module-ownership-contract.md)
- [Disposable database testing guide](https://github.com/lazydeepak/OdareHub/blob/main/scripts/testing/README.md)
- [Auto 2 assignment registry](https://github.com/lazydeepak/OdareHub/blob/main/docs/active/oh-auto2-assignment-registry.md)
