# Hospitality — Decisions

### 2026-12-15 — Owner-local operational counts for workspace home tiles (OH-OPS-WORKSPACE-INTEGRATION-01)

**Status:** Accepted and implemented.

Home tiles use new narrow aggregate reads (`FrontDeskService::
operationalCounts()`, `HousekeepingService::attentionCount()`) rather
than the complete focus payload: complete COUNT totals over booked-
today arrivals, checked-in stays, and active rooms in recorded
attention states. No guest identities, folio charges, notes, or
rates are retrieved for the tile, and counts are never derived from
bounded preview slices. Evidence failures omit the tile at the Shell
layer instead of fabricating zeroes.

**Evidence:** `probe_operator_home_operational_tiles.php` (**18/18**);
continuity **27/27**; architecture gates PASS.

### 2026-12-15 — NULL-assignment consistency across eligibility, candidates, presentation, persistence (OH-HOSP-RESERVATION-PREPARATION-01 correction)

**Status:** Accepted and implemented.

Only a genuinely absent (`room_id IS NULL`) assignment now qualifies
for first assignment, consistently across the pure eligibility
decision, candidate eligibility, confined presentation, and the CAS
persistence predicate. Populated zero, negative, or malformed room
identities are inconsistent evidence (`HOSPITALITY_RES_ROOM_INCONSISTENT`)
with explicit presentation, never treated as unassigned; the
same-room idempotent outcome is preserved. Candidate generation
revalidates persisted dates with the same validators as mutation and
returns no candidates (`invalid_dates`) for malformed or contradictory
date evidence instead of apparently valid planned-conflict data.

**Evidence:** `probe_operator_room_assignment.php` (**30/30**);
continuity **27/27**; transition authorization **62/62**; architecture
gates PASS.

### 2026-12-15 — First room assignment for booked unassigned reservations (OH-HOSP-RESERVATION-PREPARATION-01)

**Status:** Accepted and implemented.

`ReservationsService::assignRoomToBookedReservation()` is the single
shared operation for administrative and confined consumers. Lock
order matches creation (room row, then reservation row); state is
re-read under lock and classified by the pure
`assignmentEligibility()` decision (booked + unassigned + active room
required; same-room repeats report `already_assigned_same_room`
idempotently without mutation; different-room repeats and
non-booked states are rejected distinctly). Persisted dates are
revalidated and the established `assertNoOverlap()` predicate is
reused; the write is a compare-and-set on booked+unassigned with
affected-row verification, so competing assignments and delayed
requests cannot overwrite each other and rejections leave the
reservation unchanged. Only `room_id` changes. Candidate evidence is
advisory only (active rooms, descriptive planned-conflict and
housekeeping fields, bounded with disclosed truncation) and never
establishes authority; the operation revalidates everything.
Check-in eligibility is unchanged (unassigned check-in remains
permitted; assignment is not a prerequisite), and reassignment,
removal, date modification, and post-check-in assignment remain
unauthorized.

**Evidence:** `probe_operator_room_assignment.php` (**24/24** —
behavioral eligibility decisions incl. idempotent same-room and
competing-room cases); modification integrity **33/33**; transition
authorization **62/62**; architecture gates PASS. Database-backed
concurrency qualification remains deferred.

### 2026-12-15 — Strict administrative identity, omitted-field preservation, handoff coverage honesty (OH-HOSP-RESERVATION-PREPARATION-01 corrections)

**Status:** Accepted and implemented.

Administrative reservation transitions now strictly validate the
reservation identity (canonical positive decimal, overflow rejected)
before dispatch, matching the confined operator approach, instead of
lossy `(int)` coercion. Housekeeping status updates write only
caller-supplied fields: omitted assignee/note keys leave stored
values untouched (no read-back overwrite of concurrent administrative
edits), while explicitly submitted values — including empty — keep
their established clearing semantics. The handoff projection orders
active rooms first within its bound, returns explicit truncation
state, and treats equal cleaning/departure timestamps as
contemporaneous (ordering unprovable) rather than conclusively after.

**Evidence:** `probe_operator_housekeeping_handoff.php` (**20/20** —
contemporaneous derivation); continuity **27/27**; transition
authorization **62/62**; architecture gates PASS.

### 2026-12-15 — Descriptive checkout-to-housekeeping handoff (OH-HOSP-HOUSEKEEPING-CONTINUITY-01)

**Status:** Accepted and implemented (descriptive); automatic
dirty-on-checkout remains an unapproved proposal.

`HousekeepingService::handoffBoard()` projects every room with its
current housekeeping record, persisted checked-in occupancy (contradictory
when multiple stays reference one room), and latest recorded departure;
pure `handoffRow()` interpretation distinguishes cleaning after vs
before departure, not-recorded cleaning, absent housekeeping records,
and no-departure rooms without deriving readiness or selecting guest
or assignee fields. The confined housekeeping board consumes the
projection with the existing status-update action (active rooms only,
matching the service prerequisite); administrative board behavior is
unchanged. Status-only updates now preserve stored assignee/note when
those keys are absent from the submission instead of silently clearing
them (explicitly submitted values, including empty, still apply).

**Automatic dirty-on-checkout — preserved proposal, not implemented.**
No established approved requirement mandating it was found in the
inspected records. The pending decision remains: whether successful
departure from an assigned room establishes a housekeeping-required
condition (candidate status `dirty`, preserving maintenance/
out_of_service, assignee, notes, and cleaning timestamps), its
interaction with concurrent manual updates, unassigned reservations,
duplicate/rejected checkouts, reassignment/overlap protections, and
whether housekeeping completion may ever gate check-in (it does not
today and must not silently become a prerequisite).

**Reservation preparation findings (no behavior changed):** creation
permits unassigned rooms; assigned-room creation locks the room row
and validates overlap, but check-in does not require assignment, room
status can change after booking, and room reassignment/date correction
operations do not exist. Any preparation operation needs its own
established authority and lifecycle contract before implementation.

**Evidence:** `probe_operator_housekeeping_handoff.php` (**15/15** —
behavioral occupancy/timing derivation); continuity **27/27**,
transition authorization **62/62**; architecture gates PASS.

### 2026-12-15 — Authoritative checkout routing, minimized lookup payload, bounded folio summary (OH-HOSP-HOUSEKEEPING-CONTINUITY-01 corrections)

**Status:** Accepted and implemented.

The administrative reservations transition now routes `checked_out`
through `FrontDeskService::checkout()` — the single operation that
transitions the lifecycle and closes the open folio atomically —
instead of calling the bare lifecycle transition, which left folios
open after administrative checkout. Check-in/cancel/no-show have no
divergent bypass (FrontDeskService delegates those to the same
canonical transition), so they are unchanged. The confined lookup
payload is now an explicit allowlist (`operatorReservationProjection`):
the unrestricted `findById` result (note, rate, guest identity fields)
never leaves the adapter, while the room label needed by the card is
preserved. The operator summary no longer retrieves every checked-in
folio and charge: detail is bounded to the displayed stays via
`folioSummariesForReservations()` (query-bound charge previews), the
KPI total comes from the complete posted-charge aggregate query, and
retrieval failure surfaces as unavailable evidence instead of an
apparent zero total. The lookup card now also displays room status
and housekeeping update timestamps descriptively, distinguishing
inconsistent assigned-room references from genuinely unassigned stays.

**Evidence:** `probe_operator_reservation_continuity.php` (**27/27**);
lookup **36/36**, transition authorization **62/62**, modification
integrity **33/33**; architecture gates PASS.

### 2026-12-15 — Exact reservation continuity in the confined lookup (OH-HOSP-OPERATIONAL-CONTINUITY-01)

**Status:** Implemented.

The existing exact lookup now resolves continuity evidence for the
same admitted reservation in one `findById()` retrieval: an
allowlisted reservation projection (no note, rate, or contact fields),
assigned-room state via an exact room read, recorded housekeeping
evidence via an exact per-room read (missing record stays explicitly
absent, never clean; cleaning predating checkout is flagged
descriptively; no readiness authorization is derived), and read-only
local folio evidence through a new `folioForReservation()` lookup
that never creates a folio on GET, a bounded `listCharges()` preview
(limit+1 truncation detection, existing unbounded default preserved),
and the existing posted-only `openTotal()` contract. Lookup actions
render through one shared form structure and only when
`hospitality.manage` and the lifecycle state allow; charge voiding
additionally requires the existing posted-charge/open-folio/
checked-in prerequisites in the service. Post-action redirects
preserve the exact reservation through the existing confined lookup
parameter — server-derived from the persisted charge→folio→reservation
relationship for voids, never from a submitted identity alone — for
both success and rejection. Arrivals rows show assigned-room
housekeeping evidence, and search rows link into the exact lookup
preserving search context. Checkout does not mutate housekeeping
state in this increment; automatic dirty-on-checkout remains a
separate lifecycle decision.

**Evidence:** `probe_operator_reservation_continuity.php` (**22/22**);
lookup **36/36**, search **36/36**, behavioral **57/57**, input
identity **25/25**, created continuation **21/21**; architecture
gates PASS. Authenticated/database acceptance remains deferred.

### 2026-12-15 — Current-connection charge identity (OH-HOSP-OPERATIONAL-CONTINUITY-01)

**Status:** Implemented.

`FrontDeskService::addCharge()` previously returned the globally
latest charge id (`ORDER BY id DESC LIMIT 1`), which under concurrent
insertion could return another charge's identity. It now uses the
current connection's `insert_id` (the established reservation-creation
approach), validates it is positive, and confirms the inserted row
belongs to the target folio before returning. Transaction ownership
is unchanged; no concurrency qualification is claimed from this
source-level correction.

**Evidence:** existing identity-continuity and operator behavioral
probes pass (6/6, 57/57).

## 2026-10-26 — OH-AUTO3-HOSP-OP-PAGING-001 keyset pagination

**Decision: Use an opaque, filter-bound keyset cursor over the existing bounded reservation search.**

The cursor represents the final displayed `(check_in_date, id)` pair and is
validated as a strict base64url JSON payload with version, valid date, positive
integer ID, and the normalized status/date filter fingerprint. A cursor whose
filters differ from the current request, or whose shape/value is malformed,
fails closed. No offset scan or new pagination framework is introduced.

The owner query adds the lexicographic predicate
`check_in_date > cursor_date OR (check_in_date = cursor_date AND id > cursor_id)`
before the existing deterministic order and `LIMIT 51`. The view renders at
most 50 rows and emits a same-user `/u/{username}/hospitality` next link that
preserves the active filters and cursor state.

## 2026-10-26 — OH-AUTO3-HOSP-OP-SEARCH-001 bounded operator reservation search

**Decision: Extend the existing Hospitality reservation service with a bounded date/status search, not a new search authority.**

The operator search runs only after the existing operator assignment/provider
admission and `hospitality.view` gate. It accepts no guest identity or free-text
selector. The only filters are established reservation statuses and inclusive
planned `check_in_date` `from`/`to` boundaries; reversed, malformed, unknown,
or non-scalar filters fail closed.

The owner service orders by `check_in_date ASC, id ASC`, queries one bounded
window of 51 rows, returns at most 50, and exposes truncation evidence. This
supports historical and future records without changing arrivals semantics or
inferring creator ownership. Exact-ID lookup and all existing lifecycle paths
remain unchanged.

## 2026-10-26 — OH-AUTO3-HOSP-OP-LOOKUP-001 persistent reservation lookup

**Decision: Use the existing operator Hospitality view authority and canonical reservation read.**

The persistent operator lookup accepts only a canonical positive decimal
reservation ID from the existing `/u/{username}/hospitality` GET query; leading,
trailing, signed, fractional, scientific, and overflow values are rejected.
The view's existing `hospitality.view` check and operator assignment/provider
admission remain the authority boundary; no creator ownership is inferred and
no new permission or route is introduced. The adapter delegates to
`ReservationsService::findById()`, which performs one exact-ID bounded joined
read and returns no details for a missing ID. Malformed input is rejected
before service access, and service/schema failure fails closed.

The lookup intentionally does not broaden the arrivals projection or lifecycle
state machine. It can therefore retrieve valid past-date reservations that the
arrivals board excludes, while preserving all existing mutation controls and
same-user operator navigation.

## 2026-10-25 — OH-AUTO3-HOSP-001 created-reservation continuation

**Status: Implemented and verified within the bounded Hospitality owner boundary.**

The operator create redirect may continue only through the exact positive
reservation ID retained in the server-side session. Hospitality now performs a
bounded joined read for that identity and renders a localized continuation card
before the normal arrivals board. This preserves valid past-date reservations
that the arrivals projection intentionally excludes (`check_in_date >=
CURDATE()`) without changing date validation or lifecycle semantics.

The card reuses the existing jailed check-in, cancel, and no-show routes and
the existing `hospitality.manage`/CSRF controls. No browser reservation
selector, new permission, route, schema, shared-app dependency, or Shell
business logic was added. Missing, invalid, unknown, or unavailable exact
reads fail closed.

Evidence: database-free continuation probe **21/21**, operator behavioral
probe **57/57**, input-identity probe **24/24**, PHP lint, operator confinement,
business-app/module contracts, architecture gates, deletion-family gates
**28/28**, deployment readiness, and diff hygiene passed. No database, browser,
HTTP, activation, deployment, commit, or push operation occurred.

## 2026-10-21 — OH-AUTO2-HOSP-004 disposable runtime acceptance

**Status:** Runtime acceptance passed in an independently attested disposable
development MySQL instance; authenticated browser/HTTP acceptance remains
unverified and production deployment remains a separate decision.

The configured `127.0.0.1:3306` / `os.susankhya.com` / `root` target was not
used because it was not independently attested as development-only and no
server was listening. A fresh temporary MySQL instance with no-defaults,
loopback-only networking, disabled X Plugin, generated test credentials, a
runner-owned source root, and a recoverable pre-fixture backup was used instead.

Real reservation lifecycle **27/27**, Front Desk/local folio **26/26**,
reservation-lock concurrency **3/3**, and two-process current-connection ID
separation passed. Fixtures were confined to and removed with the disposable
instance. No product defect was independently reproduced; no code correction
was authorized or made.

## 2026-10-21 — OH-AUTO2-HOSP-003 reservation identity continuity

**Status:** Implemented and accepted within the bounded non-Core assignment.

`ReservationsService::create()` now returns the ID from the current connection's
`insert_id`, rejects non-positive generated identities before commit, and uses a
transaction for both assigned and unassigned-room creation so identity failure
rolls back. The unsafe global latest-row query is removed.

The operator action stores only the exact positive returned ID in the existing
session, sets the existing localized success key, and redirects to the same
jailed Hospitality workspace. The view consumes/unsets the ID once and renders
an escaped localized confirmation. No arbitrary lookup, extra details, action,
route, permission, or authorization authority was added.

Verification is isolated offline only. Actual database concurrency,
browser/HTTP acceptance, activation, deployment, and live acceptance remain
blocked; mocked concurrency evidence is explicitly not treated as real DB
proof.

## 2026-10-21 — OH-AUTO2-HOSP-002 create-to-manage assessment

**Status:** Read-only assessment complete; **INCOMPLETE** for one valid input
class. No implementation is authorized by this assessment.

The existing operator workflow preserves reservation identity and status-action
continuity for today/future booked reservations. A valid past-date reservation
can also be created by the canonical service, but the operator board only
projects booked reservations with `check_in_date >= CURDATE()`. The operator
action discards the service-returned ID, so that valid record has no operator
focus/list continuation.

Recommend a separate bounded implementation decision for an owner-owned
post-create identity/focus or narrow lookup projection. Do not change the
canonical reservation write service, broaden Shell ownership, or alter date
semantics speculatively. The aggregate Hospitality runner remains prohibited
under current restrictions; safe individual probes only were used.

## 2026-10-21 — OH-AUTO2-HOSP-001 operator reservation creation

**Status:** Accepted and implemented within the bounded non-Core assignment.

Hospitality reservation creation is an intended v1 operator workflow for
assigned users with explicit `hospitality.manage`. The operator edge must reuse
`ReservationsService::create()` exclusively; it must not duplicate reservation
validation, overlap handling, SQL, transaction, or rollback behavior.

The operator form uses the existing active guest and eligible-room sources and
existing guest, optional room, planned dates, occupancy, rate, and note fields.
An empty room selection preserves the canonical service's allowed unassigned
reservation behavior. Assignment, operator-view eligibility, own-handle
confinement, ACL, and CSRF remain mandatory. Success and failure return to the
same user's jailed Hospitality workspace with localized feedback and no internal
error disclosure.

Verification is offline and isolated only. Database-backed probes, browser/HTTP
acceptance, activation, deployment, and live acceptance remain excluded; live
acceptance remains blocked under OH-AUTO2-119. Room/guest CRUD, reservation
modification/reassignment, new permissions, schema changes, shared-app
dependencies, audit redesign, and generic operator framework work remain out of
scope.
