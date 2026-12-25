<!-- Archived Drive copy (dev export 2026-12-25), frozen evidence; repo register docs/progress.yaml governs current state. -->

# OdareHub — Relay Communication Protocol
Version 0.4 | 2026-12-20 JST | Owner-approved HOLD procedure and Worker prompt format are effective; other original guidance retains draft status. No relay runtime changes authorized.

Distinguish Owner discussions, Planner-to-Worker prompts, Worker-to-Planner reports and relay-generated recovery requests. Owner discussions remain normal conversation. When addressing the Worker through the established relay, return a single complete actionable writing block without surrounding commentary; a discussion or investigation is valid and does not authorize implementation. Recover an existing prompt only under its established task and delivery identity, using the current Owner-approved format below. Do not introduce new required markers for Worker reports. Preserve recipient/session identity, task identity, existing delivery evidence and duplicate prevention. Do not rebind, restart, replay or operate a relay from a prompt-engineering draft. Treat a transport failure as distinct from implementation failure. Escalate operational issues to the responsible relay system under its approved rules.

## Worker prompt format — Owner clarification 2026-12-20 JST

Worker prompts use one actionable structured writing block. The `/goal <clear, measurable outcome>` prefix is optional. Use it as the first token only when goal-seeking behavior is desired. Without it, use the same TASK, CONTEXT, SCOPE, CONSTRAINTS, VERIFICATION, REPORT sections as a normal prompt. Preserve assignment identity, scope, authorization and delivery evidence during recovery. Owner discussions and Worker reports remain ordinary conversation. This rule changes prompt guidance only and grants no engineering or relay-runtime authority.

```text
[Optional first line: /goal <clear, measurable outcome>]

TASK:
CONTEXT:
SCOPE:
CONSTRAINTS:
VERIFICATION:
REPORT:
```

This supersedes the mandatory prefix rule of 2026-12-17. No parser, session or transport changes are authorized.

## Owner directive — HOLD handling (2026-12-16 JST)
Follow [Planner Operating Rules section 8](https://drive.google.com/open?id=1IpAAB3b7rGY6I67LkY75kLwqNpdSYWKu). Discuss urgency/risk/deadline, exact affected job/requirement, evidence and reason, recorded release condition and responsible decision-maker. A HOLD suspends the held requirement, not unrelated authorized work. Check the queue and dispatch the next eligible independent review or agreed job; state idle and queue status only if none exists. No acknowledgment loops, repeated approvals, silent abandonment, or bypassing restrictions. No parser, session or transport changes authorized.
