# Future Architecture Workstream C — Transactions, Integrity, Failure

Status: Active pressure-test brief.

Canonical authority: `docs/architecture/odarehub-future-architecture-planning-brief.md`.

## Objective

Expose failure modes around cross-domain operations, consistency, concurrency, idempotency, partial failure, and recovery before any Shared/Foundation restructuring.

## Focus

- Manufacturing, Inventory, Procurement, Sales, and Accounting consequences
- authoritative command paths and atomicity boundaries
- duplicate/retry semantics where required
- observable operation state and final-state visibility
- partial failure, compensation, retry, manual intervention, and recovery
- local transaction versus coordinated command versus orchestration versus events versus saga/compensation
- selective eventing, selective ledgers, and offline reconciliation where justified
- concurrency hazards, lost updates, duplicate effects, and permission changes during operation

## Required common gauntlet

Address these seven scenarios from this workstream's perspective:

1. multi-role object
2. multi-company contextual truth
3. historical audit
4. correction/merge-split
5. partial cross-domain failure
6. extension lifecycle
7. small-business null case

## Method

Specify required reliability properties before choosing mechanisms. Do not mandate outbox, events, saga, event sourcing, or distributed services universally. Use concrete operation flows such as manufacture-to-stock-to-accounting and intercompany transfer to reveal failure modes.

## Boundaries

- Do not redesign the canonical brief.
- Do not make implementation changes or migrations.
- Do not add runtime cross-domain command infrastructure.
- Do not restructure Shared/Foundation code, schema, storage, or runtime behavior.

## Required output

Produce the workstream deliverables listed in the canonical brief, with special attention to fatal partial-failure modes, minimum reliability properties, acceptable atomicity boundaries, and mechanisms safe to defer.
