# Unit baseline repair — 2026-12-30

Cloud CI (`cloud.yml` validate job) unit step failed: 470 tests, 7 errors,
8 failures. All four root causes were stale wiring/tests left behind by
intentional refactors, not product regressions:

1. **Missing extracted-service classes (7 errors)**
   `UserDashboardAssignmentServiceTest` loads the assignment service
   directly, but the file had no `require_once` for the services extracted
   in Passes 258–270 (`UserAccessDefaultsService`,
   `UserPathClassificationService`, `UserLifecycleWriteService`, …).
   Production loads them via `plugins/Base/bootstrap.php`; the test path
   did not. Fix: the service now requires its collaborators itself,
   mirroring `ResolvedExperienceConsumerService`.

2. **`LocalizationService` pointed at a nonexistent locale directory**
   The service loaded `app/locales/{locale}.php` and walked nested arrays,
   while production locale data is the flat map in `app/Locale/{lang}.php`.
   Fix: default directory `app/Locale`, regional ids (`en_US`) fall back
   to the base language file, flat-key lookup first (nested walk kept as
   fallback). Test updated to the real key
   `action.open_platform_admin_dashboard`.

3. **Analytics CSRF regression test predated the Studio migration**
   `75b8bf87` (OH-ARCH-STUDIO-ANALYTICS-MIGRATION-01) moved the six
   analytics handlers to `apps/Studio/Routes/analytics_routes.php`
   (verified: each still uses `\App\Core\Auth::csrfToken()` and passes
   `'csrf' => $csrf`) and left Platform `/ops/analytics*` as redirects.
   The test still demanded CSRF code inside the Platform redirect
   closures and literal loop-registered stage paths. Fix: CSRF contract
   asserted against the Studio routes; Platform side asserts the compat
   redirect registrations (literal + loop forms) and no `generateCsrf`
   in either fragment.

4. **ShellCheck SC2164 in the architecture-gate regression script**
   Surfaced only after the unit step went green in CI (run #1095):
   `test_gate_boundary_corrections.sh` used a bare `cd` under
   `shellcheck -S warning`. Fix: `cd "$REPO" || exit 1`. Full-repo
   ShellCheck, repo-layout, deployment-readiness and cloud payload build
   were then pre-checked locally before re-push.

5. **`operatorViews` empty-CSV test predated the profile-resolution fix**
   `d07dcbca`/`14648ec7` intentionally resolve views from profile when a
   profile signal (`dashboard_type`/`workspace_profile_key`) is present
   and keep the `[dashboard, account]` fallback only for legacy rows
   without one. The test row carried `dashboard_type=operator` while
   expecting the no-signal fallback. Fix: minimal-set test now uses a
   no-signal row; a new test pins the with-signal resolution.

## Evidence

- `php vendor/bin/phpunit --testsuite unit --no-progress` → OK
  (472 tests, 2792 assertions; was 470 tests, 7 errors, 8 failures).
- `composer analyse` → PHPStan [OK], no errors, no new suppressions.
- Changed PHP files pass `php -l`.

No behavior change beyond restoring the contracts above; no
`generateCsrf` call or baseline entry was (re)introduced.

## Pass 480 verification (2026-12-30, DEV Worker evidence handoff)

Re-verified on current `main` (`5fb65c6a`) without code changes:

- `php vendor/bin/phpunit --testsuite unit --no-progress` → exit 0, **OK (472 tests, 2792 assertions)** — exactly the recorded criteria (was 470 tests, 7 errors, 8 failures).
- `composer analyse` → exit 0, PHPStan [OK] No errors; baseline therefore consistent with tree. No suppressions added by this verification (no code files changed); the repair commits themselves (`257cb6a6`, `50901bdc`) changed only the scoped files (LocalizationService, UserDashboardAssignmentService, three test files, gate-boundary ShellCheck script, plus records) — no `generateCsrf` reintroduced (grep: no production matches).
- Hosted arc (separate from local): push run for `257cb6a` **failure** (ShellCheck SC2164 surfaced, item 4 above), follow-up `50901bd` **success**. Current tree also passes locally what hosted validates.
- `python3 scripts/progress_tool.py check` → ok, exit 0.

Status remains **claimed**; Planner technical acceptance and Owner acceptance pending their respective decisions. No defect demonstrated in this pass; nothing fixed.
