# Plugin/Base — Work

## 2026-12-28 — Pass 259 path-classification extraction (A4)

- Extracted the path-classification cluster from UserDashboardAssignmentService (6855 -> 6592 lines) into new Plugins\Base\Services\UserPathClassificationService: normalizeModuleKey, tokensForPath, moduleForPath, appForPath, dashboardTypeForPath, dashboard/app/QC-execution access gates, platform/supervisory/governance path predicates, enabledAppMap/isAppEnabled (cache moved), and the MODULE_SYNONYMS/PATH_MODULE_RULES/PATH_TOKEN_RULES constants (governance registry loop now reads the moved constant). Original class keeps same-signature delegates; routeAccessDecision/context resolution unchanged. Parity asserted before and after via sbaio-independence (reflection path/token/module checks + real routeAccessDecision denials). Permission-audit builders evaluated: 45-method closure through defaults/normalizers — staged behind an access-defaults extraction.


## 2026-12-15 — OH-SHELL-OPERATOR-TASK-01 surface-specific read-all

**Status: IMPLEMENTED (database-free 23/23).**

- [x] `markAllRead()` now builds a bounded query: legacy callers keep
  all-notifications behavior, while an explicit event filter is validated,
  parameterized, and applied to the complete recipient predicate.
- [x] The exclusion predicate keeps NULL and legacy event types as operational
  notifications.
- [x] Empty or malformed explicit filters perform no mutation.
- [x] Shell Messages includes admin message/guide events; Notifications excludes
  them; the Base administrative caller is unchanged.
- [ ] Actual row updates, runtime recipient isolation, and authenticated
  acceptance remain unverified.

Evidence: `apps/Shell/Tests/probe_operator_notification_read_all_scope.php`
(**23/23**); worker dashboard **42/42**, role home **26/26**, responsive
navigation **51/51**, action tray **18/18**; confinement and architecture gates
PASS.

## Current Focus

Not documented yet.

## In Progress

- None recorded.

## Next

- Establish verified workspace work items.

## Blocked

- None recorded.

## Completed

- None recorded.

## Evidence

- No verification evidence recorded yet.
