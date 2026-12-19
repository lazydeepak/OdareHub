# /apps/Procurement/AGENTS.md

> This directory owns Procurement business functionality.
> Keep Procurement logic in this app, not in core, Shell, Platform, or other apps.

---

## Scope

Procurement owns (per `manifest.json` and `engineering/Procurement/overview.md`):

- supplier, request, purchase order and receipt records, including their lifecycle and transactions;
- app-owned routes under `/apps/procurement/...` (`routes.php`);
- Procurement organization scoping (`Services/ProcurementOrganizationScope.php`);
- Procurement operator/host surface contributions, reporting, printing and export;
- capability meaning for its admin and operator surfaces.

Runtime truth: this app (`procurement`). Declared permissions: `procurement.view`, `procurement.manage`, `procurement.approve`.

---

## Rules

- Use canonical app-owned routes under `/apps/procurement/...`. Do not add compatibility aliases.
- Keep data ownership, lifecycle authority and business logic here; do not move them into Core, Shell or Platform.
- Resolve organization admission through the existing Products-owned scope; do not infer DailyOrder ownership from Product linkage.
- Enforce authorization and CSRF server-side on every mutation; GET requests stay read-only.
- All user-facing text goes through `Resources/lang/{en,ja,ne}.php`.
- Operator contributions are presentation/data descriptors, not mutation authority.
- Reports and exports are read-only consumers of owner data.
- Do not create a runtime dependency on Studio; Procurement must run when Studio is absent or disabled.
- Follow `../../docs/experience-composition-architecture-plan.md` when capabilities feed ACL, Workspace Profile, operator, display, admin or Studio composition.
- Record durable architectural decisions in `engineering/Procurement/decisions.md`; record cross-owner ambiguity in `work.md` before proceeding.

---

## Verification

- `php -l` on every changed PHP file.
- Focused probes in `apps/Procurement/Tests/probe_*.php` for changed contracts.
- `vendor/bin/phpstan analyse` from the repository root.
- `bash scripts/architecture/check_repo_layout.sh`.
- Database-backed probes only through the governed disposable runner (`OH_TEST_ONLY=...`, authorized `PHP_BIN`); never against the installed database.
- Relevant aggregate gates: `scripts/architecture/check_business_app_module_contracts.sh`, `scripts/architecture/check_capability_ownership_boundaries.sh`.

---

## Required References

Follow these with priority:

- `../../AGENTS.md`
- `../../docs/CURRENT.md`
- `../../engineering/Procurement/{overview,rules,work,decisions}.md`
- `../../docs/architecture/APP-CONTRACT.md`
- `../../docs/architecture/MODULE-CONTRACT.md`
- `../../docs/architecture/ROUTING-STANDARD.md`
- `../../docs/architecture/odarehub-future-architecture-planning-brief.md`
