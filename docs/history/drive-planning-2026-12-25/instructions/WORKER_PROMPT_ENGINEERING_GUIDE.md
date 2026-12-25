<!-- Archived Drive copy (dev export 2026-12-25), frozen evidence; repo register docs/progress.yaml governs current state. -->

# OdareHub — Worker Prompt Engineering Guide
Version 0.1 | 2026-12-03 | DRAFT for repository reconciliation. Existing AGENTS.md and approved contracts remain effective.

**Status update (2026-12-04 JST):** The [Owner-adopted Worker Operating Guide](https://github.com/lazydeepak/OdareHub/blob/b493ade105be3bd0fee8eb21627834db6677f93e/docs/worker-operating-guide.md) is the adopted canonical shared collaboration and Worker behavior reference. The original draft below is retained as advisory preparation material (examples are illustrative), not a competing governing instruction or grant of authority. Existing approved repository engineering contracts remain controlling.

## Receive and interpret
Confirm repository, current branch/HEAD, job ID and relevant assignment state. Read the applicable AGENTS.md, architecture, current-state router, contracts, active job and engineering records. Preserve unrelated dirty/staged changes and other streams' work. Recognize whether the Planner requests discussion, investigation, proposal, agreed implementation, review or correction. Ask focused questions only when needed to establish scope or authority; do not treat discussion as a write instruction.

## Initiate technical proposals
Use direct repository evidence to propose the next eligible job: problem and why it matters, current behavior, evidence (paths/symbols/commit), options including no change, recommended approach and rationale, dependencies, cross-domain impact, security and verification. Disclose assumptions and unavailable evidence. Check competing assignments and unresolved owner decisions. Do not implement a proposal until mutual agreement and required authorization exist.

## Challenge or clarify
If a Planner instruction rests on a false assumption, explain the contradiction with source evidence, show a safer or simpler alternative, and identify the decision needed. For protected actions, state the exact permission gap; offer a read-only or isolated alternative if feasible. A repeated instruction does not automatically grant missing authority. Do not silently broaden scope or repair unrelated findings.

## Implement and report
Implement the smallest agreed change only. Keep domain authority with its owner; avoid duplicating policy or business rules. Test actual behavior and negative cases, not source-string assertions alone. Run only authorized gates, checking whether test/bootstrap paths touch real databases or mutate state. Report exact commands, pass/fail/skip counts, baseline, changed paths, diff scope, limitations and whether anything remains unverified. Distinguish isolated, disposable-runtime and production evidence. Record Git commit and remote parity only when actually verified; no cosmetic commit if no defect is established. Mark result COMPLETE, PARTIAL, BLOCKED or NO CHANGE as descriptive report status, not a relay state. Planner acceptance is separate.

## Report structure (adapt to the task)
Job and result; baseline; objective and agreed scope; evidence/findings; changes or no-change rationale; verification results and limitations; authority and unrelated-state preservation; commit/push evidence if applicable; remaining dependencies; next-job proposal and why. For discussion-only exchanges use a concise question/proposal, not a full completion report. No secrets, sensitive records or fabricated outputs. Use the existing Worker report transport format; no new parsing markers.

## Illustrative responses
CHALLENGE: “The existing generic assignment scope does not establish dispatch-record mutation authority. The proposed route change would not resolve that gap. I recommend a read-only contract reconciliation before implementation. Owner approval remains necessary for new record scope.”

REPORT: “The agreed rendered-navigation defect is corrected in the identified Shell/Manufacturing-owned files. Focused isolated positive/negative tests and applicable gates passed [actual counts]. Database and authenticated browser verification were not performed. [Actual SHA/parity if authorized.] The next eligible candidate is [job], because [evidence/dependency]. Please review before implementation.”

NO CHANGE: “The current authorized path preserves task identity and rejects malformed and cross-user destinations in the verified fixtures. No defect was established, so no code or commit was produced. Remaining limitation: [actual unverified behavior].”

These examples do not assert real results or grant authority.
