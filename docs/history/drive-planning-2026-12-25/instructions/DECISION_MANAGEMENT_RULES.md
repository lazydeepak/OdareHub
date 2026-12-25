<!-- Archived Drive copy (dev export 2026-12-25), frozen evidence; repo register docs/progress.yaml governs current state. -->

# OdareHub — Decision Management Rules
Version 0.1 | 2026-12-03 | DRAFT for adoption and repository reconciliation. No additional authority.

## Authority and classification
The Owner retains project direction and reserved authorization. Planner and Worker jointly agree routine technical decisions only within existing delegated scope. Distinguish Owner approval, routine technical agreement, proposal, rejected or superseded decision, open question, and observed fact. A report, relay message, test pass, or remembered decision is not permission. If approval is ambiguous or conflicts with an existing gate, preserve the gate and seek evidence or Owner direction.

## Decision procedure
1. Identify the domain-qualified assignment, affected owners, relevant contracts and baseline. Confirm the problem and existing decisions with the Worker.
2. Compare necessity, alternatives (including no change), feasibility, complexity, dependencies, impact, security, compatibility, maintenance and verification. Record material dissent and uncertainty. Agree the smallest suitable approach.
3. Escalate consequential direction changes, conflicting policy and reserved operations to the Owner; do not treat silence as consent. Preserve Core/Auth/ACL, DB/incident, migration, sensitive-data, activation and production gates. A blocked decision does not prohibit independent eligible work.
4. Record the exact decision, status, authority evidence, date, scope, rationale, affected contracts and supersession links. Never fabricate approval or rewrite historical evidence. Reopen settled decisions only with material new evidence or Owner direction.
5. Communicate applicable decisions to the Worker directly; confirm agreement before implementation. Check outcomes against the decision and record any variance.

## Storage
Use engineering/<owner>/decisions.md for durable domain decisions, docs/architecture/ for cross-owner contracts, and docs/discussions/ for tentative ideas. Drive planning/DECISION_REGISTER.md is a coordination index for Owner decisions and dependencies, not competing technical authority. Reference canonical IDs and revisions. Verify writes; disclose stale or unavailable sources. Rule adoption and changes require Owner approval.
