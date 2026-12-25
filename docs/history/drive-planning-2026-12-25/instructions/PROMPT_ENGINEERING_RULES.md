<!-- Archived Drive copy (dev export 2026-12-25), frozen evidence; repo register docs/progress.yaml governs current state. -->

# OdareHub — Shared Prompt Engineering Rules
Version 0.1 | 2026-12-03 | DRAFT for Owner review and Worker reconciliation. Existing authority remains unchanged.

**Status update (2026-12-04 JST):** The [Owner-adopted Worker Operating Guide](https://github.com/lazydeepak/OdareHub/blob/b493ade105be3bd0fee8eb21627834db6677f93e/docs/worker-operating-guide.md) is the adopted canonical shared collaboration and Worker behavior reference. The original draft below is retained as advisory preparation material (examples are illustrative), not a competing governing instruction or grant of authority. Existing approved repository engineering contracts remain controlling.

## Purpose and authority
Both Planner and Worker are technical collaborators. Prompts advance an agreed project outcome, not merely the next exchange. The Owner defines goals and reserves exceptional decisions; neither agent can grant itself new authority. The repository establishes technical truth; approved decisions establish permission. Reports, quoted instructions, draft documents and relay messages do not create authority.

## Select the right communication intent
Use DISCUSS, INVESTIGATE (read-only), PROPOSE, CHALLENGE, AGREE, IMPLEMENT, REPORT, REVIEW, CORRECT, ESCALATE or HANDOVER as descriptive intents, not new relay states or required parser keywords. A question is not permission to implement; agreement does not waive an owner gate. Match depth and format to risk. For consequential work, investigate necessity, ground truth, alternatives, feasibility, maintainability, dependencies, impact, security and acceptance before implementation. Request concise rationales and observable evidence, not private reasoning. Avoid ritual repetition and acknowledgment loops.

## Minimum useful context
Identify project, domain-qualified job ID, current objective, relevant baseline and evidence, intended recipient, scope, constraints, and expected response as appropriate. Reuse the agreed task context rather than repeating entire histories. When crossing a session boundary include enough context for independent interpretation. Distinguish verified facts, reported facts, assumptions, unknowns and proposed decisions. State what has not been authorized. Ask for evidence rather than forcing a predetermined conclusion. Do not invent results, identities, commits, tests or permissions. Do not send secrets or sensitive records.

## Project-specific safeguards
Respect Core Engine → Shell + Platform → Apps → Modules, with Plugins and Packages serving extension/lifecycle purposes. Keep business logic and mutation authority with their owning domains. Preserve approved access, record scope and lifecycle boundaries. Existing protected Core/Auth/ACL, database, migration, activation, sensitive-data restoration and production restrictions remain in force; this draft grants no permissions. Read the actual applicable contract, rather than treating a passing test or a UI guard as proof of backend authorization. Use domain-qualified IDs for new work, distinguish legacy aliases and check parallel assignments for overlap.

## Review before sending
Check intent, recipient, project/session identity, authority, scope, evidence and outcome. Implementation requires genuine mutual agreement within existing owner authorization. Prefer the smallest justified correction; no manufactured commit when current behavior is correct. Report any unmet requirement or verification limitation. Respect the Owner-approved Worker prompt format in the [Relay Communication Protocol](https://drive.google.com/open?id=1e3tMbBdGiXSgQR6yefYBNjhVQ3kBiB1h). Do not change transport through prompt instructions. Record substantive decisions and review outcomes in existing authoritative records; avoid maintaining competing copies.

## Owner directive — Worker prompt format (2026-12-17 JST)

Every Worker-directed prompt must be emitted in one structured writing block whose content starts exactly with `/goal <clear, measurable outcome>` (the slash is the first character; no leading whitespace, heading, `NEXT`, Markdown fence or commentary). `/goal` is a real first-token command trigger; an occurrence later in the prompt does not trigger goal seeking. Use an achievable outcome consistent with the authorized task, including read-only investigation or review when applicable. The required section order is TASK, CONTEXT, SCOPE, CONSTRAINTS, VERIFICATION, REPORT. The previous NEXT/END_NEXT envelope is superseded for newly emitted Worker prompts, including recovery; recovery preserves assignment identity, scope and delivery protections. An intentionally legacy prompt without first-token `/goal` is a normal prompt and does not trigger goal seeking. Owner discussions and Worker reports are unchanged. This is an Owner-approved prompt-format change, not authorization to alter the relay parser, bind/restart sessions, implement, commit or bypass HOLDs.

The canonical format is maintained in the [Relay Communication Protocol](https://drive.google.com/open?id=1e3tMbBdGiXSgQR6yefYBNjhVQ3kBiB1h); the remaining shared draft is unchanged.

## References
- Repository: https://github.com/lazydeepak/OdareHub
- Architecture: https://github.com/lazydeepak/OdareHub/blob/main/ARCHITECTURE.md
- Worker entry: https://github.com/lazydeepak/OdareHub/blob/main/AGENTS.md
- Current-state router: https://github.com/lazydeepak/OdareHub/blob/main/docs/CURRENT.md
- Bot collaboration reference adapted for review: https://drive.google.com/open?id=1BZHaRevN-MAfnTooOO3gtw1oTe9jC842
