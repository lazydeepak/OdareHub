# OH-LEADER-WORKSPACE-USABILITY-01

## Workspace Inventory (initial)

- Manufacturing / Machines: `/machines/leader` (redirects to `/manufacturing/production-workboard`), `MachineLeaderDashboardService`, view `Machines/Views/leader.php` (374 LOC)
- Manufacturing / QCEntries: `/qc-entries/leader`, `QcLeaderDashboardService`, view `QCEntries/Views/leader.php`
- Manufacturing / DispatchEntries: `/dispatch-entries/leader`, `DispatchLeaderDashboardService`, view `DispatchEntries/Views/leader.php`
- Manufacturing / ProductionPlans: controllers `ProductionPlansController` (app + module), services: PlanningComparison, Recommendation, FollowUp
- Manufacturing / ProductionEntries: controller + disposition service
- Manufacturing / Demand: `DemandDashboardController`, `DemandExecutionController`
- Shell / Operator layer: `OperatorSurfaceComposer`, `OperatorRoleHomeComposer`, adapters (Coverage, Qc, Dispatch, Machines, Assembly, Materials)
- Shell / Admin layer: `AdminSurfaceComposer`, context_prep
- Hospitality: routes exist, operator slices present
- SBAIO: Attendance, Timecards, Payroll, Leave widget registries
- Procurement, Parties, Platform, Studio, Shared

## Status

In progress: discovery. Need to audit each leader journey end-to-end.

## Findings (initial)

### Machines Leader Workspace (`/apps/manufacturing/production-workboard`)

- P2: Hardcoded English labels in shift-alerts table: "Delayed Jobs", "Coverage / Material Risk", "Machine", "Plan", "Product", "Remaining", "Risk", "Action", "Count", "Go". These bypass i18n (`t()`), violating localization rule.
- P2: Table headers are untranslated in run-now/queue sections (Machine, Plan, Product, Remaining, Risk, Action) — hardcoded English.
- P1: `/machines/leader` is legacy redirect to production-workboard; potential confusion, but compatibility alias documented.
- Empty states present (good). KPIs present. Links to actions present.

### Next

Audit QC and Dispatch leader views; inspect services and controllers for data flow.
## Corrections delivered (2026-12-24, batches F2-F26)

- F2 /u mold+revision selectors grouped by Product; F3 comparison/recommendations empty states (en/ja/ne).
- F4 assembly approve + QC-plan guards aligned to module route access (tightening only).
- F5 inline submit (production) and approve/reject (QC) workboard actions.
- F6 leader dashboard tile mini-actions from the Manufacturing payload.
- F7 canonical /apps/manufacturing links across leader surfaces.
- F8 dead approval-inbox workboard links replaced with authorized surfaces.
- F9/F10/F11 workboard header and meta localization.
- F12 delayed-row direct plan links; F13 waiting-QC product context; F14 plans status-filter values; F15 production-entries labels/status select; F16 QC status select; F17 daily-orders status select; F18 assembly/dispatch labels+selects; F19 Part 360/Last Activity labels; F20 assembly/entry timeline headers; F21 report headers; F22 remaining leader headers; F23 module report headers; F24 material/QC-plan report headers; F25 Part 360 headers; F26 material workspace headers (+ duplicate-key cleanup).
- F1 decided under delegated authority: retain admin-only plan-field editing.

## Verification measures

- Governed disposable: `OH_TEST_ONLY=leader-plan-intake bash scripts/testing/run_business_integrity_regression.sh` (187 passed at F26 completion; SUITE PASS cleanup=true installed_service_preserved=true).
- IPM-044A governed qualification: 65 passed.
- PHPStan full project: [OK]. Architecture gates + layout + diff check: PASS.
- Authenticated browser journey verification remains outstanding (Owner-held environment).

## Remaining queue

- Authenticated browser journey verification (Owner-held).
- M4B2 staffing-evidence seam, M3B stock/purchasing (authority-dependent).
- LP-R12 Management Workspace composition.

## F27 evidence (2026-12-24)

- Localized Count headers in Assembly/Dispatch/QC report views (5 headers, module keys en/ja/ne). Governed leader-plan-intake 188 checks PASS (disposable runner, cleanup=true, installed service preserved). PHPStan [OK]; architecture gates PASS. Verification remains legacy_unmeasured until host rerun; owner acceptance pending.
