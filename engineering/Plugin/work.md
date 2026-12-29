# Plugin — Work

## 2026-12-29 — Pass 370 Base controllers class-gap docblocks

- Documentation-only increment: class-level contract headers for the final 3 previously undocumented Base controllers. Documents MyAccountController session+CSRF self-service boundaries (own-account-only mutations, invite-token setup, delegated persistence), PasskeyController session/CSRF boundaries (authenticated management/registration/deletion vs unauthenticated login ceremonies fully delegated to PasskeyService), and RoleDashboardsController transitional host-surface role (login + dashboard-type/assignment-manage gates, Manufacturing contribution first with Base fallbacks, ACL hard-deny preserved, legacy /me redirect documented). Index regenerated: **undocumented classes 3 -> 0** — all 375 services + 70 controllers now carry class docblocks. Diff is docblocks plus fixer normalization (incl. splitting two statements onto separate lines in PasskeyController login-complete). Verified: served-bootstrap-loading PASS (35/35); Studio boundary gate PASS; PHPStan/CS clean.

## 2026-12-29 — Pass 369 Base services class-gap docblocks

- Documentation-only increment: class-level contract headers for the 12 previously undocumented Base services. Documents AdminToolsAccessService fail-closed owner/ACL gate with legacy fallback, Escalation/HandoffTracking/MyWork removable Manufacturing-facade semantics (silent no-op when contributions are absent, never fabricated data), GovernanceInbox/RoleInbox role+scope-filtered read models with Manufacturing-disabled degradation, HostSurfaceRegistryService vocabulary/admission shaping (presentation only, ACL remains hard deny), NotificationService per-user reads and internal-only creation with SLA attention signals, OperatorWorkboardService scope-first queues, RateLimitService per-session-only limits, SuitePermissionTemplateService grant-nothing templates, and UserDashboardAssignmentService central context/visibility/landing resolution (readOnlyPreflight without DDL vs full legacy resolution; baseline-view policy). Index regenerated: undocumented classes 15 -> 3 (only Base controllers remain). Diff is docblocks plus fixer whitespace/argument-wrap normalization (whitespace-ignored diff is docblocks plus one NotificationService call rewrap). Verified: notification read-safety probe 16/16; admin-surface navigation probe 8/8; operator contributed-catalog probe 17/17; served-bootstrap-loading PASS (35/35); Studio boundary gate PASS; `studio-controller-http` PASS; PHPStan/CS clean.

## 2026-12-29 — Pass 368 ACL/AdminTools class-gap docblocks

- Documentation-only increment: class-level contract headers for the 4 previously undocumented ACL/AdminTools classes. Documents AclManagementService transactional grant/revoke/reset (critical-safety guard inside the transaction with atomic rollback, cache invalidation so own writes re-read, audit after commit; anonymous role refused), ModuleHealthReportService read-only maturity scoring (invalid manifests score zero instead of throwing; heuristics not runtime evidence), ResilienceActivityMonitorService per-source failure degradation (available=false capture, never fatal), and AdminToolsController per-action platform-admin/ACL/feature gating with plugin-removability boundaries (Studio references are legacy conditional bridges only). Index regenerated: undocumented classes 19 -> 15. Diff is docblocks plus fixer whitespace normalization in AdminToolsController (trailing whitespace/fn spacing). In-pass catch: the ModuleHealth header initially contained a `*/` glob sequence that terminated the block comment (php -l parse error) — reworded and re-linted clean. Verified: resilience activity monitor probe 16/16; served-bootstrap-loading PASS (35/35); Studio boundary gate PASS; PHPStan/CS clean.

## 2026-12-20 — OH-ARCH-REFACTOR-3D-04 admin surface navigation extraction

- Extracted `platformAdminParentSurfaces()` and its four exclusive helpers (`isParentAdminSurfaceRoute`, `normalizePath`, `canonicalRouteFor`, `labelFromPath`) from `RoleDashboardsController` into `Plugins\Base\Services\AdminSurfaceNavigationService`; the controller keeps a private delegate.
- Added an optional manifest-path seam for DB-free characterization. Probe `plugins/Base/Tests/probe_admin_surface_navigation.php`: **8/8** (missing/empty/malformed/non-array manifests, malformed entries, denied prefixes, unloaded routes, pinned output hash, delegate parity).
- Happy-path role fixtures remain runtime-bound: `canonicalRouteFor()` consults `RouteRuntimeAuthority::diagnostics()` (app-status data).
- Removed one now-unmatched PHPStan baseline entry; no baseline expansion. PHPStan clean; layout gate PASS; diff check PASS.


## Current Focus

OH-AUTO2-101 retains Base as a removable compatibility boundary while keeping
notification reads read-only and escalation execution explicit.

## In Progress

- [x] User assignment preflight reads existing evidence without invoking
  `ensureSchema()`; full legacy resolution remains available for unrestricted
  compatibility behavior.
- [x] Notification summary/recent reads no longer invoke `ensureTable()` or
  escalation sweeps; missing storage returns explicit unavailable read results.

## Next

- [x] OH-AUTO2-101 — unrestricted notification/escalation read safety.

## Blocked

- None recorded.

## Completed

- No completed work recorded yet.

## Evidence

- Notification read proof: **16/16**; explicit escalation entry point remains
  callable, with no scheduler/route added.
- Base contributed-operator-focus catalog bridge + probe (see Hospitality work.md cross-reference)
