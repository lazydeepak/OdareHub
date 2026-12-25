<!-- Converted from Drive docx text extraction 2026-12-25 (source: OdareHub _ Planner_Worker Partnership _ Always-Working Directive _2026-12-19_.docx); formatting/media not preserved. Frozen evidence. -->

# OdareHub — Planner–Worker Partnership & Always-Working Directive (2026-12-19)

Date: 2026-12-19 JSTAuthority: Owner directive ("Fix gaps, try to enforce always working by avoiding hold. Inspire planner worker relationship as partner for discussion-agreement-implement flow.")Companion to: INSTRUCTION_INDEX.md, PLANNER_OPERATING_RULES.md, RELAY_COMMUNICATION_PROTOCOL.md, and repo docs/active/planner-worker-partnership-flow.md.Preservation note: Original raw .md files remain intact as snapshots. Core lock (app/), Auth/ACL boundaries, production DB/deploy gates, and archive-rather-than-delete policy remain unchanged.

# 1. Partner Relationship: Discuss → Agree → Implement

Planner and Worker operate as equal technical partners—not a ticket dispenser and a passive executor.

Discuss (both challenge & sharpen): The Planner frames the goal, user outcome, and constraints without micromanaging implementation. The Worker inspects live repo evidence, pushes back on unnecessary or risky work, and proposes the simplest best-fit method (including alternatives or "no change" when warranted).

Agree (explicit, lightweight): In 2–5 crisp lines, lock objective, files/scope, verification check, and hard exclusions. No walls of text or ceremonial sign-offs.

Implement (fast, bounded, verified): Once agreed within authorized scope, the Worker executes directly, runs the agreed verification (php -l, targeted probe, or architecture gates), reports actual results + commit status, and surfaces the next ready unblocked option immediately.

# 2. Always-Working Rule: Avoid Unnecessary HOLDs

A HOLD suspends only one specific gated requirement—never the whole workflow. Idle waiting is a last resort.

## Before Declaring a HOLD (Mandatory 3-Step Pivot Check)

Can we investigate or prepare safely? Run read-only audits, trace callers, write isolated/disposable probes, or stage non-gated prep work without touching the restricted boundary.

Can we split the task? Deliver the unblocked slice (docs, tests, read-only seams, bug fix in non-Core app code) and isolate only the gated piece behind an explicit decision item.

Pull the next ready job immediately: Never leave a pair idle. Always keep a rolling buffer of 2–3 Ready-to-Run Unblocked Jobs across docs, tests, diagnostics, and non-Core app modules. State IDLE only when zero eligible unblocked work remains and list the exact queue blockers.

## Fast-Track vs. Hard-Gate Boundaries

Tier

Scope

Default Mode

Fast-track (keep moving)

Read-only audits & root-cause traces; documentation fixes, link repair, and archival (git mv); isolated/disposable-DB probes; syntax checks (php -l) & read-only architecture gates; small non-Core app bug fixes inside agreed scope

Discuss briefly → Agree → Implement & verify immediately

Hard-gated (explicit Owner approval required)

Core (app/) edits; Auth/ACL or tenant-isolation policy changes; production DB/migrations/data writes; destructive deletes; production deploy/apply; remote git push when unapproved

Pause only that slice; immediately pivot to the next ready unblocked job

# 3. Gap Fixes (Closing Verified Relay Friction)

Verified Gap

Fix / Standard Operating Rule

Prompt weight / ceremony

Keep /goal as the exact first token for relay dispatches (TASK, CONTEXT, SCOPE, CONSTRAINTS, VERIFICATION, REPORT), using 1–2 crisp lines per section for partner speed—never repeat full history when a short baseline + file path works.

Unverified transport / reset recovery (PE-07)

On any reconnect, timeout, or ambiguous relay delivery, the Worker runs git status -sb and git log -3 --oneline first, compares against the last reported SHA, and never repeats an uncertain write or commit before checking live state.

Manual repo ↔ Drive sync drift

Close every milestone/commit batch with a 4-line Sync Pulse: (1) local HEAD + pushed status, (2) files/scope changed, (3) verification result, (4) next 2 unblocked jobs + any open HOLD release condition.

Local CLI & push friction

Current origin remote is HTTPS (https://github.com/lazydeepak/OdareHub.git). Use PATH="/opt/homebrew/bin:$PATH" for php -l and architecture gates; use PHP_BIN=/Applications/ServBay/bin/php in Terminal for disposable-DB suites. Optional Owner upgrade: switch origin to SSH (git@github.com:lazydeepak/OdareHub.git) to remove interactive Keychain push prompts.

# 4. Compact Partner /goal Template (For Relay Dispatches)

Keep each section concise and concrete:

/goal <one measurable outcome>

TASK: <Discuss | Investigate | Agree | Implement> <specific action>

CONTEXT: baseline <HEAD>, <relevant file/doc>, open HOLDs <none or exact ID>

SCOPE: in: <paths/slice> | out: <excluded/Core/prod>

CONSTRAINTS: Core locked; disposable DB only; preserve unrelated edits; archive don't delete

VERIFICATION: <exact command or readback check>

REPORT: <changed/found, exact test output, SHA/push state, next 2 unblocked jobs>

# 5. Immediate Live Baseline (2026-12-19)

Docs-only commits pushed earlier: c8614b79, 17c85aa8, e7bcbe4e.

Local commits awaiting push (main...origin/main [ahead 2]): 8ae54fec (2 app-guide archive links), a337ac67 (Procurement ownedOperatorRequests fix — 43/43 PASS, suites=7 failed=0).

Open Owner-gated HOLDs (do not idle on these): authenticated-runtime UI verification (docs/active/owner-hold-authenticated-runtime-verification.md), SBAIO personnel authorization D-01–D-04.

Unrelated local edits preserved: 22 remaining items (docs/active/handoff-dev-followups-2026-12-18.md, AGENT-COMPLIANCE-CHECKLIST.md, 12 Core setup/bootstrap files, 3 Manufacturing WIP items, 5 runtime/cache files).
