# OdareHub Future Architecture Plan

**Status: CANONICAL PLANNING BRIEF — APPROVED**

## 1. Objective

OdareHub must remain simple for a small business while still being able to evolve into a multi-company, multi-industry platform without requiring another foundational rewrite.

The planning sequence is:

**future complexity → hard invariants → architectural decision axes → adversarial testing → surviving combinations → current OdareHub reconciliation → implementation**

Current code is evidence and migration reality.

It is not architectural law.

---

# 2. Provisional Architecture Direction

The strongest current direction is:

## Domain-Owned Modular Platform with Pressure-Tested Shared Foundations

OdareHub remains a modular monolith initially.

Business domains own their:

* operational models
* business invariants
* lifecycle
* authoritative mutations
* domain-specific history

Domains interact through explicit contracts rather than directly mutating one another's internals.

Extensions own their additional state and behavior.

Shared foundations may exist where pressure testing proves that common identity, reference resolution, context, equivalence, or another shared capability creates more value than duplication or federation.

No Shared business concept is assumed canonical merely because several domains use similar terminology.

---

# 3. Architecture Taxonomy

The following terms must remain distinct.

## Platform Foundation

Technical mechanisms required by the platform itself.

Examples may include:

* authentication
* authorization
* context/scope mechanics
* contract infrastructure
* audit/provenance support
* extension registration
* generic reference-resolution mechanisms

Platform Foundation provides mechanisms, not automatically business records.

Platform Foundation owns generic mechanisms for scoped references, contracts, audit, resolution, context, and enforcement.

It must not own concrete business identities such as Item, Party, Location, Asset, Customer, Supplier, Guest, Product, or Part unless a separate pressure test explicitly promotes that concept into a shared foundation.

---

## Business Domain

Owns a coherent set of business invariants and operational truth.

Examples include:

* Inventory
* Accounting
* Procurement
* Sales
* Manufacturing production

A domain owns authoritative mutations for the truth it governs.

---

## Suite

A business-facing composition of domains, modules, workflows, extensions, and presentation suited to a business area or industry.

Examples may include:

* Manufacturing Suite
* Hospitality Suite
* Retail Suite

A suite is not automatically a data owner.

Some names may appear at different architectural levels depending on scope.

For example, **Manufacturing** may mean:

* a business domain when discussing production/BOM invariants; or
* a suite when discussing an industry-facing composition of production, inventory, quality, scheduling, procurement, costing, and UI.

Architecture decisions must identify which meaning is intended before assigning ownership.

---

## Module

A bounded implementation unit inside a domain or suite.

Examples:

* BOM
* Reservations
* Stock Ledger
* Purchase Orders

---

## Extension

Adds domain- or industry-specific behavior or state without uncontrolled mutation of another owner's internals.

---

## Shared Foundation

A narrowly scoped reusable capability whose common ownership has been justified through pressure testing.

A Shared Foundation owns concept-specific shared business semantics only after pressure testing explicitly promotes that concept.

Shared Foundation does not mean:

> Put common-looking business data in Shared.

---

# 4. What Is Explicitly NOT Decided

This plan does not decide that:

* `Item` must be canonical.
* `Party` must be canonical.
* `Location` must be canonical.
* `Asset` must be canonical.
* Customer, Supplier, Guest, Product, Part, Material, etc. must collapse into common tables.
* current Shared/Item work defines the target architecture.
* Shared Apps should own common business objects.
* all extensions use child tables or facets.
* all cross-domain communication uses events.
* every domain has its own database/schema.
* every row has `company_id`.
* microservices are required.
* CQRS is required.
* event sourcing is required.
* offline operation requires CRDTs.
* unified presentation implies unified identity, storage, or ownership.

All remain hypotheses or implementation options.

---

# 5. Fundamental Separation of Concerns

For every important business concept, distinguish the following.

## Identity

What business subject are we talking about?

Identity may be:

* local
* canonical
* equivalent
* aliased
* merged
* split
* revised
* context-specific

Shared identity must not imply shared operational truth.

---

## Reference / Descriptive Truth

Examples:

* name
* specification
* dimensions
* image
* manufacturer
* descriptive classification

This information may be reusable, but must not be assumed globally universal.

---

## Operational Truth

Examples:

* stock quantity
* cost
* valuation
* price
* tax treatment
* supplier terms
* production state
* reservation state
* accounting balance

Operational truth belongs to an authoritative domain and context.

---

## Authority

For each concept determine separately:

* identity authority
* descriptive/reference stewardship
* lifecycle authority
* transaction authority
* policy authority
* presentation authority

One business subject may legitimately have different authorities for different truths.

---

## Context

Truth may depend on:

* organization/group
* legal entity
* business unit
* site
* warehouse
* jurisdiction
* channel
* currency
* language
* customer relationship
* supplier relationship
* effective time

Therefore:

**same identity ≠ same contextual state**

---

## History

Where required, distinguish:

* current state
* effective time
* business date
* posting date
* recorded time
* revision
* historical belief
* later correction

Historical records must not silently acquire today's meaning.

---

## Composition

Users may experience one coherent business object assembled from multiple domains.

That does not imply:

* one row
* one table
* one owner
* one lifecycle
* one storage mechanism

**Unified experience, unified identity, unified storage, and unified ownership are independent decisions.**

---

# 6. Hard Architectural Invariants

These are proposed hard invariants to validate through pressure testing. Surviving invariants become architecture law after synthesis.

## 1. Domain Authority

A domain responsible for a business invariant controls authoritative mutation of that invariant.

## 2. Identity / State Separation

Shared or equivalent identity must not automatically create shared operational state.

## 3. Legal Isolation

Legal-company boundaries must remain enforceable even where reference identity is shared.

## 4. Historical Integrity

Financial, operational, contractual, and regulatory history must remain reconstructable.

## 5. Correction Without Destruction

Mistaken identity, classification, relationship, or transaction assumptions must be correctable without falsifying legitimate history.

## 6. Explicit Mutation Authority

Consequential state changes must have a clearly authoritative path.

## 7. Cross-Domain Failure Safety

Multi-domain operations must not silently leave impossible or ambiguous business state.

## 8. Context Preservation

Context-sensitive truth must preserve enough scope to prevent accidental global interpretation.

## 9. Extension Containment

Extensions must not silently corrupt or permanently pollute unrelated domains.

## 10. Security Below Presentation

Authorization and data isolation cannot depend only on frontend behavior.

## 11. Privacy, Retention and Historical Evidence

The architecture must distinguish:

* correction
* deletion
* anonymization
* retention
* legal hold
* historical evidence

Historical integrity does not automatically mean personal or sensitive information remains identifiable forever.

Jurisdictional and policy requirements must determine the appropriate treatment.

---

# 7. Safe Shared Foundation Rule

A shared foundation may provide platform-level mechanisms for:

* stable references
* reference resolution
* equivalence
* aliases
* merge/split tracking
* contextual scope
* historical traceability
* validation contracts

A business identity such as Item, Party, Location, or Asset becomes canonical only after its own pressure test demonstrates that:

1. canonicalization creates materially more value than duplication or federation;
2. centralization does not absorb domain-owned operational truth;
3. authority remains clear;
4. contextual differences remain expressible;
5. historical meaning remains recoverable;
6. the decision remains sufficiently reversible or migration-safe.

Existing Shared/Item work is therefore:

**evidence and migration input**

not:

* final architecture law;
* proof that Item must be canonical;
* a mandatory pattern for Party, Location, Asset, or other concepts.

## Shared Foundation Promotion Record

Promoting a business concept such as Item, Party, Location, Asset, or another identity into a canonical Shared Foundation requires a recorded architecture decision containing pressure-test evidence, rejected alternatives, authority boundaries, context/scope implications, historical semantics, migration impact, reversibility, and evidence that duplication or federation is materially worse.

---

# 8. Cross-Domain Reliability Rule

Every consequential cross-domain operation must define:

* authoritative command path
* atomicity boundary
* duplicate/retry semantics where relevant
* observable operation state
* partial-failure behavior
* recovery behavior
* compensation or manual intervention where necessary
* final-state visibility

Implementation mechanisms may include:

* local database transaction
* coordinated command
* durable operation record
* outbox
* event
* saga
* compensation
* another mechanism appropriate to the invariant

No mechanism is universally mandatory.

Required reliability properties come first.

---

# 9. Design Principles

Preferred unless pressure testing disproves them:

* strong logical domain ownership;
* modular monolith before distributed services;
* explicit contracts for operational dependencies;
* domain-owned extension state;
* controlled projections for cross-domain reading;
* selective eventing instead of eventing everything;
* minimal uncontrolled shared-schema mutation;
* reversible choices where practical;
* simple physical deployment while domain boundaries remain strong;
* no future-enterprise machinery unless expensive to retrofit later;
* no abstraction becomes universal merely because it looks elegant.

---

# 10. The Deliberately Boring Baseline

Every architectural proposal must beat this baseline:

## Current Modular Domains + Stronger Boundaries and Contracts

* existing domains retain operational ownership;
* direct cross-domain mutation is removed or prevented;
* contracts become explicit;
* duplication is corrected only where evidence proves it harmful;
* cross-domain reads use projections/contracts where appropriate;
* no new universal shared business entity is introduced without proof.

Complexity does not win by default.

---

# 11. Architectural Decision Axes

Do not compare only packaged architectures.

Test decisions independently.

## Identity Topology

* domain-local
* canonical
* federated/equivalent
* hierarchical
* hybrid

## State Ownership

* domain-owned
* contextual
* central
* hybrid

## Context / Scope

Possible dimensions:

* instance
* group
* legal entity
* unit
* site
* warehouse
* jurisdiction
* relationship
* currency
* language
* effective time

## Mutation Model

* owner command
* coordinated command
* orchestration
* event reaction
* saga/compensation
* selective ledger

## History Model

* current state + audit
* versioned records
* selective immutable ledger
* event stream
* event sourcing only where justified

## Extension Model

* extension-owned storage
* linked domain entity
* capability provider
* metadata/custom fields
* controlled schema extension
* hybrid

## Integration Model

* in-process contracts
* commands
* events
* projections
* adapters

## Deployment Model

* modular monolith
* isolated workers
* selective service extraction
* distributed services if justified

## Presentation Model

* domain-local screens
* contextual views
* composed projections
* cross-domain search/reporting

---

# 12. BusinessContext / ScopeContext

OdareHub must eventually support a formal notion of business context rather than relying only on `company_id`.

A context may include:

* organization/group
* legal company
* business unit
* site
* warehouse
* jurisdiction
* channel
* customer/supplier relationship
* currency
* language
* effective date

The exact implementation remains undecided.

The architecture must distinguish conceptually between:

* ownership scope
* visibility scope
* operational scope
* reporting scope
* legal scope

Not every record needs every scope dimension.

The purpose is to prevent false global truth.

---

# 13. Identity Correction Requirements

If canonical or equivalent identity is introduced, the model must be able to represent:

* aliases
* equivalence
* merge
* split
* supersession
* incorrect prior linkage
* historical dereferencing
* effective-dated relationships
* source/provenance of identity assertions

Immutable technical IDs may be useful, but a universal immutable global identity model is not assumed.

Identity must be traceable and correctable.

---

# 14. Potential Shared Business Concepts

Candidates may include:

* Item
* Party
* Asset
* Location
* Organization

Each candidate must be tested independently.

For each ask:

### Duplication pressure

What breaks if several domains maintain separate representations?

### Centralization pressure

What breaks if one central owner is introduced?

### Authority

Who legitimately owns identity, reference data, lifecycle, operational state, policy, and presentation?

### Context dependence

Which facts vary by domain, company, site, jurisdiction, relationship, or time?

### Historical sensitivity

Must previous meaning remain reconstructable?

### Evolution pressure

Could today's simple concept later become a rich domain entity?

### Reversibility

How difficult would it be to split, federate, or re-centralize later?

The central question is:

> **Which truths are expensive if duplicated, dangerous if centralized, and who has legitimate authority to change them?**

---

# 15. Future Complexity Gauntlet

The architecture must survive combinations of the following.

## Core Scenarios

### A. Multi-role object

The same object is purchased, manufactured, stocked, consumed as a component, sold, serialized, and later represented by actual assets.

### B. Revision-controlled engineering

Historical BOMs and production orders retain correct revisions after engineering changes.

### C. Multi-company contextual truth

Several companies recognize the same underlying subject while differing in:

* code
* price
* tax
* valuation
* purchasing policy
* regulatory treatment
* permissions
* local description

### D. Intercompany operation

One company manufactures, another distributes, another sells.

A physical movement may require legal sale/purchase, tax, accounting, and transfer-pricing consequences.

### E. Historical audit

Years later, the system must reconstruct what was legally and operationally true at a particular date.

### F. Correction after long history

Two identities were wrongly merged or linked.

The correction must preserve legitimate historical records.

### G. Cross-domain partial failure

Manufacturing succeeds, Inventory succeeds, Accounting fails.

The system must expose and recover the resulting state explicitly.

### H. Extension lifecycle

An extension is upgraded, incompatible, broken, disabled, or removed while historical records remain relevant.

### I. M&A / Divestiture

Companies merge, split, or leave a group while retaining legal and historical continuity.

### J. Concurrency

Multiple users or integrations update related state simultaneously.

### K. Quality / Lot / Recall

A batch moves across sites or companies and later requires quality hold or recall.

### L. Scale

The platform accumulates very large ledgers, transaction histories, catalog data, search indexes, and reports.

### M. Schema / Domain Evolution

A concept changes name, splits, merges, changes ownership, or develops a richer lifecycle.

### N. Small-Business Null Case

One company, one location, few users.

Enterprise architecture must not become visible operational burden.

---

# 16. Secondary Stress Dimensions

Where relevant, test:

* multi-currency
* FX
* transfer pricing
* accounting period closure
* franchises
* regulatory retention
* legal hold
* deletion obligations
* anonymization
* data residency
* delegated administration
* permission evolution
* offline operation
* permission revocation while offline
* retries/idempotency
* disaster recovery
* archival/partitioning
* zero-downtime migration
* business export/offboarding
* defective third-party extensions
* malicious extension behavior
* external API compatibility

---

# 17. Offline Position

Offline is workflow-specific.

Offline-capable operations must preserve enough:

* operation identity
* causality
* idempotency
* context
* version information
* conflict information
* deterministic reconciliation behavior

Possible techniques include:

* local relational persistence
* operation journals
* optimistic concurrency
* selective append-only records
* CRDTs where their semantics genuinely fit

No universal offline architecture is assumed.

---

# 18. Cross-Domain Read / Write Rule

## Foreign-Domain Mutation

Must go through the authoritative domain's contract or command path.

## Operational Dependency

Should use the owner's public contract.

## Reporting / Search / Composed UX

May use controlled projections, read models, indexes, or composition services.

## Direct Coupling to Foreign Internals

Treat as architectural leakage.

This keeps write ownership strict without forcing every read through costly service chains.

---

# 19. Projection Truth Rule

A projection, index, report model, or composed read model may improve:

* search
* reporting
* dashboards
* composed UX
* analytics

But it must declare:

* source domains
* freshness/staleness semantics
* access-control filtering
* rebuild behavior
* whether it represents current state, effective-time state, or historical state
* whether eventual consistency applies

A projection must never silently become an undeclared source of operational truth or mutation authority.

---

# 20. Extension Rule

Extensions add capability without uncontrolled mutation of another owner's internals.

Example:

```text
Manufacturing owns:
ProductionOrder

Injection Molding extension owns:
Mold
CycleConfiguration
InjectionProductionData
production_order_ref
```

They may appear together in one UI.

Their storage ownership remains explicit.

A lightweight extension may use metadata or small owned state.

A complex extension may own full domain entities.

No single extension mechanism is universal.

---

# 21. Extension Historical Readability Rule

Extensions that create historically relevant records must provide a preservation strategy.

Possible strategies include:

* retained readable data
* versioned decoders
* archived schema interpretation
* compatibility adapters
* migration/export behavior

Disabling or removing an extension must not make legitimate historical records meaningless.

---

# 22. Physical Storage Boundaries

Logical ownership is mandatory.

Physical database separation is optional.

Possible enforcement mechanisms include:

* module/repository boundaries
* architecture tests
* naming conventions
* restricted repositories
* database permissions
* separate schemas
* later database/service extraction

Physical separation should be introduced where it provides concrete value, not merely architectural symbolism.

---

# 23. What Must Exist Now vs What Must Remain Possible

Every worker must classify proposed mechanisms into two categories.

## Must Exist in Foundation Now

Only things that are extremely expensive or dangerous to retrofit later.

## Must Remain Possible Later

Future capabilities whose implementation can safely wait if the current design preserves an evolutionary path.

Future-proofing must not become premature enterprise machinery.

---

# 24. Overnight Workstreams

Workers do not choose the final architecture.

They expose constraints and failure modes.

## Workstream A — Identity, Context, Time, Governance

Focus on:

* identity topology
* reference versus operational truth
* equivalence
* merge/split
* historical meaning
* scope/context
* multi-company
* M&A
* governance
* legal isolation

## Workstream B — Domain Ownership, Extensions, Evolution

Focus on:

* authority boundaries
* lifecycle ownership
* domain autonomy
* extension models
* customization
* dependency/version conflicts
* upgrade/deactivation/removal
* concept evolution

## Workstream C — Transactions, Integrity, Failure

Focus on:

* Manufacturing
* Inventory
* Procurement
* Sales
* Accounting consequences
* cross-domain transactions
* concurrency
* idempotency
* partial failure
* compensation/recovery
* selective eventing
* offline reconciliation

## Workstream D — Composition, UX, Search, Scale, Operability

Focus on:

* unified experience versus backend reality
* search
* reporting projections
* progressive complexity
* permissions visibility
* performance
* indexing
* archival
* support burden
* developer cognitive load

---

# 25. Common Architecture Gauntlet

All workstreams must address these seven scenarios from their own perspective:

1. multi-role object
2. multi-company contextual truth
3. historical audit
4. correction/merge-split
5. partial cross-domain failure
6. extension lifecycle
7. small-business null case

Other scenarios are assigned where they create the most pressure.

---

# 26. Worker Method

Workers must:

* remain architecture-neutral;
* compare against the boring baseline;
* steelman alternatives before attacking them;
* distinguish foundation-now from possible-later;
* expose interactions between decision axes;
* actively attempt to falsify their own conclusions;
* use concrete state transitions, schemas, or flows when abstraction hides difficulty;
* make no implementation changes;
* make no migrations;
* make no Shared restructuring;
* avoid treating current Shared/Item work as architectural law.

---

# 27. Failure Classification

## Fatal

Cannot satisfy correctness, legal integrity, security, or data integrity without changing the architecture fundamentally.

## Severe

Repair requires substantial coupling, migration, or operational complexity.

## Moderate

Needs additional mechanism but does not invalidate the architecture.

## Minor

Implementation-level weakness.

Also record:

* fundamental vs repairable
* repair cost
* confidence
* evidence required to reverse the conclusion

Fatal flaws cannot be averaged away.

---

# 28. Required Workstream Output

Each workstream must end with:

1. Top 5 irreversible decisions
2. Top 5 reversible decisions
3. Top 5 dangerous assumptions
4. Hard invariants that survived
5. Architectural patterns that failed
6. Fatal failure modes
7. Repairable weaknesses
8. Decisions safe to defer
9. Important axis interactions
10. Cross-workstream dependencies
11. Evidence that could falsify its own conclusions

Each major scenario finding should use:

```text
Scenario:
Architectural choices involved:
Approach tested:
What works:
What breaks:
Severity:
Fundamental or repairable:
Repair mechanism:
Repair cost:
Confidence:
Invariant exposed:
Alternative performing better:
Evidence that would reverse the conclusion:
```

---

# 29. Current OdareHub Enters After Future Testing

Only after future-pressure analysis should surviving approaches be reconciled against current:

* Parts
* Raw Materials
* Products
* BOM/history
* Customers
* Suppliers
* Guests
* Inventory concepts
* existing Shared/Item experiments/contracts
* extension mechanisms
* current domain boundaries
* current data/references

The purpose is:

**migration and reconciliation feasibility**

not:

**letting existing implementation determine target architecture**

---

# 30. Migration Classification

For each surviving architecture:

* incremental and cheap
* incremental but expensive
* requires staged compatibility
* requires destructive/big-bang migration
* practically infeasible

Migration cost matters strongly but must not protect a fundamentally wrong architecture.

---

# 31. Final Synthesis Artifact

The planning session must ultimately produce:

## Decision Matrix

What architectural choices survived and failed.

## Recommended Architecture

Only after pressure testing and current-system reconciliation.

## Hard Invariants

What the final architecture must preserve.

## Deferred Decisions

What is intentionally left unresolved.

## Migration Map

How current OdareHub can evolve incrementally.

## Rejected Alternatives

What failed and why.

## Foundation-Now vs Possible-Later

What must be built early versus what only requires an evolutionary path.

---

# 32. Decision Gate Before Implementation

No Shared/Foundation code, schema, storage, or runtime restructuring begins until planning can answer the following. Architecture documentation, analysis, probes, and read-only pressure testing remain allowed.

1. Which truths need common identity, if any?
2. Which truths remain domain-owned?
3. Which state is contextual?
4. Who owns identity, lifecycle, transaction, policy, and presentation authority?
5. What temporal semantics are required?
6. Which relationships need stable representation?
7. Which mutation patterns are permitted?
8. How are cross-domain failures recovered?
9. How are legal-company boundaries preserved?
10. How can extensions contribute capability safely?
11. How does the platform stay simple for small businesses?
12. How can simple concepts become richer later?
13. Which decisions are irreversible?
14. Which are reversible?
15. Which must be made now?
16. Which merely need an evolutionary path?
17. Which are safe to defer?
18. Which approaches were rejected and why?

---

# 33. Success Criterion

The overnight exercise does not need to design the final database.

It succeeds when we know:

* what cannot safely be centralized;
* what cannot safely remain duplicated;
* which authority boundaries must be explicit;
* which assumptions are most dangerous;
* which architectural choices fail catastrophically;
* which choices remain reversible;
* which foundations are expensive to retrofit;
* which future capabilities can safely remain unbuilt;
* where decision axes conflict;
* how current OdareHub can evolve toward the surviving architecture.

---

# 34. North Star

OdareHub should establish only the foundations that are extremely expensive to change later.

Everything else should remain evolvable.

The guiding principle is:

> **Preserve business meaning, authority, context, history, and domain ownership as complexity grows—without forcing future complexity onto today's simple business.**

The practical architecture principle is:

> **Strong domain ownership first. Shared foundations only where pressure testing proves their value. Extensions add capability without contaminating domain cores. Cross-domain reliability is explicit. Deployment stays simple until reality requires otherwise.**
