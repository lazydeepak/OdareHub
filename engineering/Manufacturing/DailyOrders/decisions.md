# Manufacturing/DailyOrders — Decisions

## Decision Log

### 2026-12-15 — Order 360 inspection relationship classification

**Status:** Accepted and implemented.

**Context**
Order 360 selected QC entries by `daily_order_id` OR Product/date and rendered
them all under "Linked QC Entries". `daily_order_id` is a nullable, unvalidated,
non-FK recorded reference, so the label overstated the relationship.

**Decision**
Classify every returned row into exactly one relationship: this order, other
order, absent reference, or invalid reference. Render separate groups with a
caveat that a recorded reference is not exact production-entry linkage. Preserve
other-order evidence in its own group. The SQL selection, record visibility, and
the existing QC edit link are unchanged.

**Consequences**
Contextual history stays useful without being presented as linked. Malformed
identifiers are never coerced into an order identity.

**Evidence**
`apps/Manufacturing/Services/Order360Service.php` (`classifyQcOrderReference`,
`groupQcOrderRelations`), `Views/daily_orders/order_360.php`, and
`modules/DailyOrders/Tests/probe_order360_qc_relations.php` (**33/33**).

### YYYY-MM-DD — Decision title
**Status:** Proposed / Accepted / Superseded

**Context**
Why the decision was needed.

**Decision**
What was decided.

**Consequences**
What this enables, constrains, or requires next.

**Evidence**
Relevant validation, source references, or implementation links.
