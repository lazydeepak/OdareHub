# Active Task Briefs

Use this folder for live task context that should be read by agents working on an active implementation slice.

Current future-architecture pressure-test entry points:

- `future-architecture-workstream-a.md` — Identity, Context, Time, Governance
- `future-architecture-workstream-b.md` — Domain Ownership, Extensions, Evolution
- `future-architecture-workstream-c.md` — Transactions, Integrity, Failure
- `future-architecture-workstream-d.md` — Composition, UX, Search, Scale, Operability

These workstreams test `../architecture/odarehub-future-architecture-planning-brief.md`.
They must not redesign the brief or perform Shared/Foundation code, schema, storage, or
runtime restructuring.

Each active task brief should include:

- objective
- owner and source areas
- relevant requirements
- boundaries and non-goals
- implementation notes
- validation plan
- current status
- handoff notes

When a task is complete, move durable decisions to the relevant `decisions.md`, update owner `work.md`, and leave only useful historical evidence in the appropriate docs area. Do not let completed task briefs become generic memory.
