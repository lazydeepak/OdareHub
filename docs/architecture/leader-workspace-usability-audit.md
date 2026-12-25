# Leader Workspace Usability Audit — OH-LEADER-WORKSPACE-USABILITY-01

**Date:** 2026-12-24 · **Baseline:** `80940787`
**Method:** code/route/service inspection plus governed disposable service/database journeys (`leader-plan-intake`, 162 checks). Authenticated browser acceptance was not re-attempted (Owner-held); findings below distinguish verified defects from authority boundaries.

## 1. Workspace inventory

| Workspace | Roles | Route(s) | Status |
|---|---|---|---|
| Production Leader (admin) | `production_leader` | `/apps/manufacturing/production-dashboard`, `/production-workboard`, `/apps/manufacturing/production-plans` (+comparison/recommendations/follow-up panels) | Partial — see findings |
| Production operator | operator/production profiles | `/u/{username}/production` (create/status/record), `/u/processing` | Delivered (service-qualified) |
| Assembly Leader | `assembly_leader` | `/apps/manufacturing/assembly-dashboard`, `/assembly-queue`, `/apps/manufacturing/assembly-plans`, `/u/processing` | Partial — no workboard (302 to queue), approve routes app-access only |
| QC Leader | `qc_leader` | `/apps/manufacturing/qc-dashboard`, `/qc-workboard`, `/apps/manufacturing/qc-entries`, `/qc-plans`, `/u/processing` | Partial — QC plans app-access only; workboard drill-links only |
| Dispatch Leader | `dispatch_leader` | `/apps/manufacturing/dispatch-dashboard`, `/dispatch-workboard`, `/apps/manufacturing/dispatch-ops`, `/u/fulfillment` | Most complete |
| Management (higher authority) | app/platform admins | `/admin/{username}`, `/ops/approval-inbox`, stage board, coverage | Partial — fragmented routes (LP-R12) |

## 2. Leader journeys attempted (service/database evidence)

1. **Planning leader, production:** open plans workspace → comparison (demand buckets, stock, shortage) → recommendations → follow-up → open plan → readiness (capacity, compatibility, availability, material historical+live) → submit via workflow. **Outcome:** works within authority; plan-field editing is admin-only (F1).
2. **Create plan (/u):** select Product/machine (+optional mold/revision) → server admission (org parity, membership, released revision) → persisted pinned plan discoverable in queue. **Outcome:** works; selector pairing was flat (F2, corrected).
3. **Invalid inputs:** whitespace/array mold, foreign/NULL/inactive records, draft/mismatched revisions → rejected, no persistence. **Outcome:** verified in governed probe.
4. **Assembly/QC:** create via `/u/processing`, approve via operator status; admin assembly approve routes are app-access only (F4).
5. **Dispatch:** create/preparation/release with inline workboard actions. **Outcome:** most complete journey.

## 3. Prioritized findings

| ID | Sev | Finding | Evidence | Disposition |
|---|---|---|---|---|
| F1 | P0 (authority) | Production leaders cannot edit plan fields (qty/date/machine); `canEditPlan()` is admin-only, leaders may only reassign `added_by`, submit/reopen/delete | `ProductionPlansController::canEditPlan/update()` | **Decided (delegated authority, 2026-12-25): retain admin-only field editing.** Leaders manage lifecycle (create via /u, submit, record, reopen) and admins correct fields; separation prevents unreviewed quantity/date changes on pinned plans. Revisit only with an explicit policy change. |
| F2 | P1 | /u create form listed all molds/revisions flat across Products, inviting mismatched pairs that the server then rejects | `apps/Shell/Views/operator/production.php` | **Corrected:** options grouped by Product (`optgroup`) |
| F3 | P1 | Comparison/recommendations panels vanished when empty — indistinguishable from "no risk" vs broken | `apps/Manufacturing/Views/production_plans/index.php` | **Corrected:** explicit localized empty states |
| F4 | P1 | Assembly approve/execution-approve and all QC-plan mutations guarded only by app access, weaker than leader scope elsewhere | `modules/AssemblyPlans/routes.php`, `modules/QCPlans/routes.php` | **Corrected:** approve routes aligned to `requireRouteAccess` (POST) like their sibling update/transition routes; all QC-plan handlers require module route access. Tightening only — no authority expanded. |
| F5 | P2 | Production/QC leader workboards are drill-link lists; only Dispatch has inline workflow actions | `modules/*/Views/leader.php` | **Corrected:** Production rows expose the authorized submit action; QC failed-queue rows expose approve/reject (reason required) — both POST to the existing canonical approval-action routes, which revalidate authority |
| F6 | P2 | Role-dashboard cards partially actionable (tile actions exist for key cards only) | `TileActionResolverService` | **Corrected in Manufacturing-owned payload:** planned/produced/rejected, assembly releases/completed, packaging candidates, dispatch completed/pending cards now carry canonical mini-actions (Core resolver untouched). |
| F7 | P3 | Legacy alias links remain in some leader views (302-canonicalized) | Routes verified | **Corrected:** leader workboard, dashboard, and host-surface links canonicalized to `/apps/manufacturing/...`; alias routes themselves remain as redirects. |
| F8 | P1 | Production/QC/Dispatch workboards linked to `/ops/approval-inbox`, which departmental leaders cannot open (`ops.approval_inbox.view` is approval-profile only) — a dead end at the moment a leader needs review actions | `modules/*/Views/leader.php` | **Corrected:** links now point to the authorized plans/entries workspaces that carry the same review actions. |

## 4. Implemented corrections (this slice)

- **F2:** mold and released-revision selectors grouped by Product in the /u production create form; server admission unchanged.
- **F3:** explicit empty-state notices for the demand/supply comparison and recommendations panels (en/ja/ne).

## 5. Verification

- Governed `leader-plan-intake` remains the journey evidence base (162 checks at baseline; structural view assertions added for optgroups/empty states).
- PHPStan, architecture gates, layout and diff checks required before publication.

## 6. Remaining queue

1. **F1 (Owner):** leader plan-field edit authority decision.
2. **F4 (Owner):** assembly/QC-plan route guard alignment.
3. **F5/F6:** inline workboard actions for Production/QC; complete tile-action coverage.
4. **M4B2/M3B:** authority-dependent (recorded separately).
5. **Authenticated HTTP acceptance:** Owner-held.
