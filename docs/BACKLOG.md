# OdareHub Backlog

This file tracks confirmed future work that is not the current active task. Keep speculative ideas out unless they have a clear owner or reason.

## Product Roadmap

From `README.md` short-term roadmap:

- Finalize widget-based dashboard system.
- Remove cockpit-style pages.
- Normalize routing between `/manufacturing` and `/apps/manufacturing`.
- Clean `/me` into a true command center.
- Build worker-perspective UI surfaces.

From `README.md` mid-term roadmap:

- App packaging through ZIP install/export.
- Migration runner and schema sync improvements.
- Plugin widget registry.
- API layer for integrations.

From `README.md` long-term roadmap:

- Marketplace for apps/plugins.
- Multi-tenant deployment support.
- Advanced analytics and forecasting.
- Mobile-first dashboards.

## Manufacturing Development Direction — Reconciled IPM-028

The existing Manufacturing roadmap is extended by the canonical IPM-028
reconciliation record, not by a second roadmap system:
`docs/architecture/ipm/ipm-028-mold-revision-lifecycle-and-manufacturing-roadmap-2026-11-29.md`.

The dependency order is mold revision lifecycle → mold/machine compatibility
and process configuration → BOM/material requirements and capacity →
production planning/scheduling → execution/QC/dispatch/reconciliation →
procurement, staff, inventory, containers, pallets, storage, and logistics
reservations → OEE, cost, traceability, and end-to-end acceptance.

Existing Products, BOM, Machines, PartMachineMap, MaterialManagement,
ProductionPlans, ProductionEntries, Assembly, QC, Dispatch, Procurement, and
SBAIO Staff/scheduling capabilities remain authoritative. Hako/box, pallet,
space/storage, maintenance, and telemetry are deferred candidates requiring
owner and boundary decisions; no new app, module, schema, or parallel master
data is approved by IPM-028.

### IPM next milestone after IPM-038A

The next eligible bounded milestone is a **Quality Control traceability
read-model assessment**, not IPM-039 implementation. Reuse and audit the
existing QC inspection, rejection classification, defect recording,
traceability, and corrective-action capabilities first. Any future slice must
remain read-only or explicitly owner-authorized, preserve ProductionEntries as
execution-record owner, and define organization identity, Posted/correction
semantics, and audit linkage before adding metrics. No QC schema, route,
workflow, or corrective-action implementation is approved by this record.

## Documentation Backlog

- Convert the long session-history block currently inside root `AGENTS.md` into a reviewed historical archive when there is a dedicated docs-cleanup task.
- Add or update active task briefs under `docs/active/` only when a task is truly live.
- Keep owner workspace docs synchronized with completed implementation evidence.
- Run the reviewed markdown archive/marking pass defined by `docs/architecture/markdown-freshness-authority-audit.md`: resolve the `AGENT-COMPLIANCE-CHECKLIST.md` naming collision, extract root session logs into a historical archive, and add in-place status headers to confirmed superseded/stale candidates (grep gates/probes for doc references before any change).
