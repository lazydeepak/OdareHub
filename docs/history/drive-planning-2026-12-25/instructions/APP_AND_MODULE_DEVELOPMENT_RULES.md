<!-- Archived Drive copy (dev export 2026-12-25), frozen evidence; repo register docs/progress.yaml governs current state. -->

# OdareHub — App and Module Development Rules
Version 0.1 | 2026-12-03 | DRAFT agent guidance; existing architecture and owner contracts remain authoritative.

## Ownership and composition
Apps own domain meaning and cross-module workflows; Modules own focused business services, schema/migrations, permissions, views, queues, forms, reports and exports. Shell owns generic runtime composition and wrapper chrome; Platform owns shared governance/infrastructure; Core runs primitives; Studio edits owner resources under governance and does not own runtime truth. Plugins and Packages are extension/lifecycle mechanisms. Use structured owner declarations; one feature, one source; no manual UI injection or duplicated module surfaces. Keep business actions and their record-level authority with the owning domain, not a host dashboard.

## Design before implementation
Identify the actual owner, module type, maturity target, declared capabilities, dependencies, existing contracts, source of truth, affected workflows, permission and lifecycle implications. Discuss alternatives with the Worker. Prefer existing suitable mechanisms and smallest coherent correction. No broad refactoring or sample-app polishing merely to produce work. Where older architecture focus and later product-roadmap records differ, reconcile the applicable direction with Owner decisions; do not silently rewrite either.

## Routes, surfaces, lifecycle
Canonical business routes use `/apps/{app}/...`; module feature routes remain in the app namespace. Legacy aliases are temporary compatibility paths, not new primary links. Respect existing operator `/u/{username}/*` confinement and display read-only/actionless behavior; do not expose admin links or actions on jailed operator surfaces. Preserve ACL authorization, Workspace Profile shaping, resolved runtime contracts and server-side destination checks. Lifecycle must control route/menu/widget/report/dashboard availability: installed is not active; inactive retains schema but not active surfaces; uninstall removes runtime registration, destructive purge is explicit. No activation, schema changes or migration execution without applicable authorization.

## Maturity and verification
Use the actual module type (business_entity, planning, process_execution, dashboard_only, service_only, governance, integration) and L0–L4 maturity contract; do not force CRUD UI on service-only modules. A declared capability is a target, not evidence. Check actual files, registrations, permissions, lifecycle, dependencies and appropriate language resources (EN/JA/NE for promoted L3/L4 user-facing rollout). Use `php tools/module_health_check.php` after confirming the current read-only runner; check focused behavioral and negative tests and architecture gates. Do not turn an activation flag on merely to improve a diagnostic score.

## Sources
- [APP-CONTRACT](https://github.com/lazydeepak/OdareHub/blob/main/docs/architecture/APP-CONTRACT.md)
- [MODULE-CONTRACT](https://github.com/lazydeepak/OdareHub/blob/main/docs/architecture/MODULE-CONTRACT.md)
- [Business ownership contract](https://github.com/lazydeepak/OdareHub/blob/main/docs/architecture/business-app-module-ownership-contract.md)
- [ROUTING-STANDARD](https://github.com/lazydeepak/OdareHub/blob/main/docs/architecture/ROUTING-STANDARD.md)
- [Current context and owner routing](https://github.com/lazydeepak/OdareHub/blob/main/docs/CURRENT.md)
