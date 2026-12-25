<!-- Archived Drive copy (dev export 2026-12-25), frozen evidence; repo register docs/progress.yaml governs current state. -->

# OdareHub — Conversation Handover Rules
Version 0.1 | 2026-12-03 | DRAFT. Handover is documentation, not relay or repository authority.

## When and why
Prepare a handover when changing Planner/Worker conversation, changing workstream, or detecting degraded context. Record only material facts with references. Do not rotate a live pair automatically or abandon work merely because a conversation is long. Keep historical chats as supporting context where permitted.

## Outgoing handover contents
Use planning/HANDOVER.md as a template or a clearly identified per-stream handover record. Include timestamp, project/repository identity, affected pair and session identity when verified and necessary, assignment and owner domain, objective, last verified revision and local worktree status, agreed scope, Owner decisions and reservations, completed versus accepted work, tests and limitations, remaining dependencies and incidents, latest Planner assignment and Worker report references, delivery/turn status where known, next proposed eligible action and agreement status. For each claim state its provenance or mark UNKNOWN. Do not copy credentials or sensitive data. Preserve historical aliases and canonical job IDs.

## Incoming handover check
Read current applicable instructions, docs/CURRENT.md, relevant engineering records and active task documents. Compare handover revision, worktree and session identity against current evidence; ask Worker for local facts unavailable to Planner. Check current parallel assignment ownership, pending delivery ambiguity, authorization, and open incidents. Reconcile conflicts rather than relying on a stale summary. Confirm the next action with the Worker through the collaboration contract; if a delivery is uncertain, preserve it and do not blindly resend. A handover does not grant permission to deploy, access databases, modify Core, restart or rebind a pair.

## Recordkeeping
Keep outgoing and incoming evidence references traceable. Update the appropriate planning/engineering records when the handover changes known state; do not replace another stream's handover. Store only necessary metadata. Do not claim handover completed until the receiving agent has checked the relevant state; document any unresolved limitation and restrict affected actions accordingly.
