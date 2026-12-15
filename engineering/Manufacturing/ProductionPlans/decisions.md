# Manufacturing/ProductionPlans — Decisions

## Decision Log

### 2026-12-15 — Owned-plan record admission and canonical pinned-field integrity (OH-MFG-RECORD-AUTH-01)

**Status:** Accepted and implemented.

**Context**
Only the readiness packet performed organization admission; index, detail,
update, added-by, workflow, delete and print paths exposed or mutated
organization-owned plans by id for any otherwise-authorized user. The
canonical update handler also wrote raw SQL and never invoked the service
pinned-field guard, leaving pinned Product/quantity server-side mutable.

**Decision**
Add one ProductionPlans-owned admission seam
(`ProductionPlanRecordAdmissionService::decide`, pure) driven by the
persisted plan organization and membership resolved through the existing
`ProductOrganizationScope`. Matrix: member admitted (subject to existing
permissions); non-member denied; unavailable/malformed membership evidence
denied; actual NULL organization preserves existing behavior;
zero/nonpositive/malformed persisted identities denied, never legacy.
**Bounded correction (2026-12-15, same assignment):** the column is
`organization_id INT NULL` (migration 004), so legacy is actual SQL NULL
only — the index predicate no longer compares against `''` (which could
numerically coerce identity 0), `''` classifies as malformed,
`isAdmitted()` whitelists permitted verdicts, identity comparison is
string-normalized (no saturating int cast), float quantity normalization
uses the DECIMAL(14,2) column scale, and unchanged pinned writes preserve
persisted values verbatim. MySQL comparison semantics remain
database-unverified (source-level correction);
explicit selection contradicting persisted ownership denied. Admission is
additional to app access, ACL, role, workflow, CSRF and lock controls, and
precedes rendering, session-state storage, mutation and PDF generation.
Index membership enumeration reuses `OrganizationMembershipRepository` +
`OrganizationMembershipResolver::resolve(..., null)` (no fabricated
selection): multiple valid memberships are a legitimate id set, while
unavailable/malformed evidence is distinguished from a legitimate empty
set and fails closed to legacy-only visibility. Full, added-by and delete
mutations bind the admitted identity with `organization_id <=> ?`.

Pinned integrity uses one implementation: `ProductionPlanService::
pinnedFieldViolation` extracted as a pure validator (integer Product
identity, decimal-normalized quantity so persisted DECIMAL strings and
sanitized floats compare equal; snapshot/org/mold fields string-compared),
reused by both the service guard and the canonical raw-SQL update without
rerouting through EntityStore. For owned unpinned plans, a changed Product
must currently belong to the plan organization; legacy plans gain no new
restriction.

**Supervisory disposition**
Existing supervisory contracts are preserved exactly where they already
apply: approve/reject/hold/resume/finalize/cancel and explicit
unlock_override keep their authority-role gate (unlock additionally keeps
`canOverrideLock` + locked + reason), and the admission seam admits those
purposes for that established authority. Ordinary reopen and submit are
not supervisory purposes and require membership. No generic admin bypass
was added to read/mutate/delete/print. Whether supervisory authority is
intended to be cross-organization (rather than membership-bound) is **not**
established by existing documentation and is retained as a separate policy
question; this assignment neither expands nor silently revokes it.

**Consequences**
Cross-organization owned-plan browsing and id-based access/mutation/print
are closed on canonical paths; own-organization and legacy behavior is
unchanged; index owned-row visibility is membership-scoped. The
pre-existing app-access-only deletion gate (no role requirement) is
unchanged and remains a separate recorded concern, as are legacy creation
policy, deletion retention, and audit/persistence redesign.

**Evidence**
`modules/ProductionPlans/Services/ProductionPlanRecordAdmissionService.php`,
`modules/ProductionPlans/ProductionPlanService.php` (`pinnedFieldViolation`),
`apps/Manufacturing/Controllers/ProductionPlansController.php` (index,
editForm, update, delete, approvalAction, printPdf, `admitPlanRecord`),
`modules/ProductionPlans/Tests/probe_production_plan_record_admission.php`
(**73/73**).

### YYYY-MM-DD — Decision title
**Status:** Proposed / Accepted / Superseded

**Context**
Why the decision was needed.

**Decision**
What was decided.

**Consequences**
What this enables, constrains, or requires next.

**Evidence**
Relevant validation, source references, or implementation links.
