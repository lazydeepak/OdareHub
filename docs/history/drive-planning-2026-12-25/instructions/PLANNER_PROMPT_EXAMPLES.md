<!-- Archived Drive copy (dev export 2026-12-25), frozen evidence; repo register docs/progress.yaml governs current state. -->

# OdareHub — Planner Prompt Examples
Version 0.2 | 2026-12-17 JST | DRAFT illustrative examples; the format in section 3 follows the Owner-approved directive. Not active assignments, owner approval or new transport syntax. Replace placeholders with verified current facts. Follow the actual Relay parser; Worker-directed messages use one actionable writing block.

## 1. Discuss before assigning
"Review the reported [problem] in [owner domain] against the current repository and approved contracts. What is the actual behavior and cause? Is the change necessary, or is it already resolved? Compare the smallest viable alternatives, dependencies, security/record-scope risks, and verification. Recommend an approach or explain why no change is warranted. Read-only investigation only; no implementation, database access, publication or deployment."

## 2. Worker-led work selection
"Given the current objective [objective] and verified assignment registry, identify the most useful eligible next item. Show its domain-qualified ID or propose one only after checking collisions; explain the dependency and ownership boundaries and any overlap with parallel assignments. Distinguish known blockers from assumptions. Recommend one bounded next step for mutual agreement; do not begin implementation."

## 3. Current Worker prompt format (Owner-approved)
```text
/goal [achievable, measurable agreed outcome]

TASK: [verified domain-qualified assignment ID]
CONTEXT: [current baseline, evidence, approach and decision reference]
SCOPE: Implement only the agreed [owner-local scope]. Preserve unrelated edits. Stop and report if a protected boundary or changed dependency invalidates agreement.
CONSTRAINTS: [applicable explicit authorization and prohibitions; no additional authority inferred]
VERIFICATION: [agreed focused probes, negative cases, architecture/regression gates as applicable and authorized]
REPORT: Exact changed paths, verification commands/results, limitations, baseline and authorized delivery evidence, next proposal.
```
The actual writing block must begin with `/goal` as its first token, without the illustrative code fence, headings or leading whitespace. All other examples are content fragments to place within this format. Do not use the example to imply permission to write, run a DB test or publish. If extraction fails, restate the same task in the required envelope, rather than inventing a new assignment.

## 4. Review and partial acceptance
"The report supports [specific bounded criterion] at [evidence/revision]. It does not prove [missing runtime or authorization criterion]. Please identify whether the missing proof is in scope, executable and necessary for acceptance. Preserve the distinction between delivered and verified; propose a bounded follow-up or document the blocker. Do not rerun protected operations."

## 5. Reject unsafe expansion without abandoning collaboration
"The proposed restoration depends on record-level authority not yet established by the applicable owner contract. Module access alone does not prove that scope. Keep current containment; explain available existing authorization mechanisms, evidence gaps, and any decision that must be referred to the Owner. Recommend independent eligible work if this remains blocked. Read-only discussion only."

## 6. No-change outcome
"The cited evidence indicates this slice is already complete. Verify the relevant current revision and newer work records for any regression or conflicting status. If none is found, recommend closing the duplicate proposal without manufacturing an implementation or commit."

## 7. Handover
"Reconcile the proposed handover against your current repository/worktree, session identity, assignment ownership, last report, existing authorization and verified delivery status. Identify discrepancies and a safe next step. Do not silently rebind, restart, replay or execute pending work."
