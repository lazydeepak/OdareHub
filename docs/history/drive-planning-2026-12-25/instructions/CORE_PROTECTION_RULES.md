<!-- Archived Drive copy (dev export 2026-12-25), frozen evidence; repo register docs/progress.yaml governs current state. -->

# OdareHub — Core Protection Rules
Version 0.1 | 2026-12-03 | DRAFT agent guidance; canonical repository contracts and explicit Owner decisions govern. No exception is granted here.

## Protected boundary
Core is locked. Kernel/bootstrap, routing primitives, DB base layer, auth/session/ACL, renderer/layout engine and extension contracts are protected. Core owns reusable platform primitives, not Shell composition, Platform governance, Studio authoring, business routes, CSS, domain logic or capability semantics. Keep Shell generic; Apps contribute; runtime consumes resolved/compiled contracts. ACL authorizes only; Workspace Profile shapes experience without granting access.

## Before proposing Core work
Planner and Worker establish the broken architecture law, owner of the fix, why existing app/plugin or owner-layer mechanisms cannot solve it, minimum necessary change, affected dependencies, security/compatibility impact and verification. Explain why the proposal is not sample-app polish. Obtain explicit approval before editing Core, including purported security or primitive fixes. If denied or unclear, investigate read-only or select a separately eligible task. Do not relocate prohibited logic merely to avoid a gate.

## Gate and evidence discipline
Run `scripts/architecture/run_architecture_gates.sh` before architecture-related runtime edits and again before committing an architecture slice. Inspect actual gate outputs and diff scope, including untracked Core files. `ARCHITECTURE_GATE_ALLOW_CORE=1` is a diagnostic override only for explicitly approved Core work; it is not permission and does not waive architecture or security law. Never set it to conceal an unauthorized change. Record approval reference, affected paths, failing law/gate, targeted fix, tests and delivered commit. A passing gate is not proof of functional or security completeness. Do not invent architecture patches when no concrete violation is established.

## Sources — retrieve current versions
- [CORE-LOCK-POLICY.md](https://github.com/lazydeepak/OdareHub/blob/main/docs/architecture/CORE-LOCK-POLICY.md)
- [Architecture charter](https://github.com/lazydeepak/OdareHub/blob/main/docs/architecture/ODAREHUB-OS-ARCHITECTURE-CHARTER-V1.md)
- [Architecture gate guide](https://github.com/lazydeepak/OdareHub/blob/main/scripts/architecture/README.md)
- [AGENTS.md](https://github.com/lazydeepak/OdareHub/blob/main/AGENTS.md) and closest owner instructions.
