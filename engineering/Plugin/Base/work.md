# Plugin/Base — Work

## 2026-12-28 — Pass 270 lifecycle-write extraction (A4)

- Characterized lifecycle writes in the sbaio-independence disposable probe (create success/invalid/duplicate email, basic update + self-deactivation denial, status invalid/toggle, lifecycle list search/class filter, full save persistence incl. operational scope, workspace-key validation-before-write, self-demotion/last-active-admin/only-admin demotion guards) and extracted 19 methods from UserDashboardAssignmentService (4614 -> 3821 lines) into new Plugins\Base\Services\UserLifecycleWriteService: listLifecycleUsers, createUserFromInput, updateBasicUserFromInput, setUserStatusFromInput, saveFromInput, insertScopeRows/csvInts, provisioning-role resolution, platform-admin guards, and input sanitizers. Defaults consumed from UserAccessDefaultsService, audit token filtering from UserPermissionAuditService, me-block resolution via facade public APIs; dashboard/landing compatibility predicates + routeForDashboardType remain facade APIs (visibility widened to public where needed). Facade delegates preserve all signatures; org-scope/permission/guard behavior verified identical post-extraction.


## 2026-12-28 — Pass 262 permission-audit extraction (A4)

- Extracted the permission-audit construction block from UserDashboardAssignmentService (5368 -> 4614 lines) into new Plugins\Base\Services\UserPermissionAuditService: buildEffectivePermissionAudit/buildPermissionTraceAudit/buildAreaAccessAudit/buildVisibilityAudit + source-token, surface-classification and token helpers (appendSourceTokens, primarySource, sourceLabels, normalizeOperatorViewsCsv, classifyFlags, authorityLevelForToken, allowedSurfaceClassesForAccountType, surfaceClassForToken, filterGeneratedTokensForAccountType, tokensDifference, normalizeTokenArray) and 17 audit-local constant tables. Audit bodies now consume UserAccessDefaultsService (Pass 261) for defaults/normalization and UserScopeResolutionService for module-visibility reads; moduleVisibilityForUser moved to the scope service as peer of scopeForUser. Original keeps same-signature delegates; listAssignmentRows diagnostics unchanged. Parity asserted before/after via sbaio-independence (audit structure/authority/visibility, operator-view normalization, governance/supervisory token filtering denials by account type, module-visibility read).


## 2026-12-28 — Pass 261 access-defaults extraction (A4)

- Extracted the access-defaults/normalization cluster from UserDashboardAssignmentService (6592 -> 5368 lines) into new Plugins\Base\Services\UserAccessDefaultsService: account-type/class, dashboard, operational-role/mode normalization; access-profile/permission context normalization (admin-only + leader-token denials preserved); compose* defaults (account class, assigned apps, access profiles, cross-functional); suggestedDefaultsForRole/canonicalMapping; resolveDefaultApp/resolveAssignedApps incl. governance registry chain (governanceAppRegistry/allEnabledGovernanceAppKeys/appDisplayLabel/canonicalAppKey); csvTokens/mergeTokenCsv/nullIfEmpty; plus 17 constant tables (remaining original references repointed to the owning service). Module-key normalization now calls UserPathClassificationService directly inside the moved bodies. Original keeps same-signature delegates. Parity asserted before/after via sbaio-independence (incl. denial cases). This unblocks the Pass 262 permission-audit extraction.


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
