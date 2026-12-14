# Plugin/Base — Decisions

### 2026-12-15 — Notification read-all surface scoping

**Decision status: IMPLEMENTED.**

Bulk read actions are scoped to the surface that owns them: Messages marks only admin message/guide events, Notifications marks only operational events (excluding the message set, with NULL and legacy event types treated as operational), and the Base administrative caller retains its all-notifications behavior.

The owner service keeps persistence ownership and the existing recipient predicate; Shell supplies only the surface event scope. An explicit empty or malformed filter is invalid and performs no mutation, distinct from the intentionally unfiltered legacy call.

Notification-level display preferences still do not limit read-all persistence; that distinction is documented, not changed.

Evidence: `apps/Shell/Tests/probe_operator_notification_read_all_scope.php` (**23/23**).

No decisions recorded yet.

## Decision Record Format

### YYYY-MM-DD — Decision title

**Decision**

**Reason**

**Impact**

**Revisit when**
