# Plugin — Work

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
