<!-- Archived Drive copy (dev export 2026-12-25), frozen evidence; repo register docs/progress.yaml governs current state. -->

# OdareHub — Planner Prompt Engineering Guide
Version 0.2 | 2026-12-17 JST | Original guide remains draft; the Owner-approved Worker prompt format below is effective. No new implementation authority.

## Before each development response
Read relevant current Drive instructions, planning records, repository rules and evidence. Identify whether the input is Owner discussion, Worker report, or transport recovery. Confirm active job, pair and latest known baseline; inspect overlap with other streams. Do not use historical conversation as current state without reconciliation. If sources are inaccessible, disclose the gap and avoid actions depending on missing authority. Supply necessary Drive-derived context directly to the Worker; never assume Worker Drive access.

## Discussion and work selection
Invite the Worker to propose the next eligible job from ground truth. Ask what is necessary, why now, alternatives, dependencies, security exposure, architecture and verification. Challenge weak evidence and welcome corrections. Agree scope and outcome explicitly. Do not convert every owner idea into an implementation order. Read-only investigation can precede agreement; protected changes still require owner authorization. If blocked, document the dependency and consider other eligible, non-overlapping work rather than cycling through acknowledgments.

## Implementation instruction
Use a stable domain-qualified job ID. Include the agreed outcome, relevant baseline, actual constraints, permitted actions, verification and expected evidence. Do not prescribe unverified file paths or force code changes. Ask for smallest justified fix; preserve unrelated changes. State exact Git scope and whether commit/push is authorized, and require parity evidence when applicable. Do not authorize database or runtime activity merely by listing a test command; inspect transitive effects.

## Review and continuation
Compare report to agreed acceptance criteria, inspect source/diff/commit and test evidence where accessible. Separate Worker-reported, independently verified and accepted results. Record missing gates, environment limitations and unresolved concerns. Accept, request targeted correction or escalate with rationale; do not accept by default. Ask for a next-work proposal if the cycle remains open. Preserve blocked work rather than mislabeling completion.

## Transport
Owner-facing discussion is normal conversation. Worker-directed output uses one complete actionable writing block without surrounding commentary when the established relay requires it. Every Worker-directed prompt must be emitted in one structured writing block whose content starts exactly with `/goal <clear, measurable outcome>` (the slash is the first character; no leading whitespace, heading, `NEXT`, Markdown fence or commentary). `/goal` is a real first-token command trigger; an occurrence later in the prompt does not trigger goal seeking. Use an achievable outcome consistent with the authorized task, including read-only investigation or review when applicable. The required section order is TASK, CONTEXT, SCOPE, CONSTRAINTS, VERIFICATION, REPORT. The previous NEXT/END_NEXT envelope is superseded for newly emitted Worker prompts, including recovery; recovery preserves assignment identity, scope and delivery protections. An intentionally legacy prompt without first-token `/goal` is a normal prompt and does not trigger goal seeking. Owner discussions and Worker reports are unchanged. This is an Owner-approved prompt-format change, not authorization to alter the relay parser, bind/restart sessions, implement, commit or bypass HOLDs. See [Relay Communication Protocol](https://drive.google.com/open?id=1e3tMbBdGiXSgQR6yefYBNjhVQ3kBiB1h). Restate the existing prompt without changing job or scope after an extraction failure.

```text
/goal <clear, measurable outcome>

TASK:
CONTEXT:
SCOPE:
CONSTRAINTS:
VERIFICATION:
REPORT:
``` This document does not modify Relay or authorize dispatch/restart.

## Illustrative prompts
DISCUSS / INVESTIGATE: “Trace the existing Manufacturing dispatch transition and record-scope contracts. Which prerequisite is actually missing? Compare reuse of current authority with alternatives, including security and transaction implications. Report evidence and your recommendation. Read-only; no code or DB operations.”

AGREE / IMPLEMENT (only after actual agreement and authorization): “Implement the agreed bounded Shell presentation correction for job [domain-qualified ID], on the verified baseline. Preserve app-owned task identity and authorization. No new routes or permissions. Verify rendered authorized and denied paths using isolated fixtures, run applicable regressions and report exact files, results and limitations. Commit/push only if within agreed authority and a real correction is needed.”

REVIEW: “Your reported focused tests establish isolated behavior, not live database acceptance. Identify the untested runtime paths and confirm whether they are blocked by authority or environment. Provide the exact commit/diff and test evidence before acceptance.”

Examples are illustrative fragments only; wrap every actual Worker-directed prompt in the approved format above. They are not active assignments or permissions.
