# Shell Composer Extraction Handoff

**Date:** 2026-12-17
**Assignment:** `OH-SHELL-COMPOSER-EXTRACTION-01` (reserved; no registry conflict)
**Classification:** MISC maintenance (refactoring)
**Status:** Handoff finalized. Publication authorization **pending integration review**. No commit or push.
**Owner / source area:** Shell composition (`apps/Shell/Composers`)
**Baseline:** `a37759af956c2b8696bbf0905ab73e04cc4d02f3` (`HEAD == origin/main`)

## Objective

Continue the declared in-progress Shell decomposition item in
`engineering/Shell/work.md`: extract non-rendering business-data blocks from
`OperatorSurfaceComposer` into focused composer classes without changing
runtime output, routes, authority, schema or database behavior.

This is behavior-preserving maintenance. It delivers no business capability and
is **not** a functional DEV milestone.

## Assignment identity

- Identifier reserved 2026-12-17: `OH-SHELL-COMPOSER-EXTRACTION-01`.
- Conflict check: repository-wide search found no existing use; the legacy
  registry (`docs/active/oh-auto2-assignment-registry.md`) contains no
  `OH-SHELL-*` entry. The registry is scoped to legacy `OH-AUTO2-*` identifiers,
  so this domain-qualified identifier is recorded here rather than in it.
- DEV IPM cycle remains closed; these slices do not reopen it.

## Delivered slices (all uncommitted)

| # | Extraction | Composer | Probe | Worker-reported result |
|---|---|---|---|---|
| 1 | `buildDailyOrderChartData()` | `apps/Shell/Composers/OperatorDailyOrderChartComposer.php` | `apps/Shell/Tests/probe_operator_daily_order_chart_composer.php` | 20/20 |
| 2 | `buildOverviewCards()` | `apps/Shell/Composers/OperatorOverviewCardsComposer.php` | `apps/Shell/Tests/probe_operator_overview_cards_composer.php` | 14/14 |
| 3 | `buildPreparationFocusData()` | `apps/Shell/Composers/OperatorPreparationFocusComposer.php` | `apps/Shell/Tests/probe_operator_preparation_focus_composer.php` | 22/22 |
| 4 | `buildNotificationsFocusData()` + `resolveNotificationLevel()` | `apps/Shell/Composers/OperatorNotificationsFocusComposer.php` | `apps/Shell/Tests/probe_operator_notifications_focus_composer.php` | 27/27 |
| 5 | `buildMessagesFocusData()` | `apps/Shell/Composers/OperatorMessagesFocusComposer.php` | `apps/Shell/Tests/probe_operator_messages_focus_composer.php` | 17/17 |

Slice 3 also removed 12,681 bytes of legacy code following the method's
unconditional `return`; PHPStan had already baselined it as unreachable and no
`goto` target exists in the file. Slice 4 replaced a request-scoped `static`
level cache with an instance cache (same runtime output, fixture-testable).

## Scoped changed-file manifest

Included in this handoff:

```
 M apps/Shell/Composers/OperatorSurfaceComposer.php     (façade: -754 / +6)
 M engineering/Shell/work.md
?? apps/Shell/Composers/OperatorDailyOrderChartComposer.php
?? apps/Shell/Composers/OperatorOverviewCardsComposer.php
?? apps/Shell/Composers/OperatorPreparationFocusComposer.php
?? apps/Shell/Composers/OperatorNotificationsFocusComposer.php
?? apps/Shell/Composers/OperatorMessagesFocusComposer.php
?? apps/Shell/Tests/probe_operator_daily_order_chart_composer.php
?? apps/Shell/Tests/probe_operator_overview_cards_composer.php
?? apps/Shell/Tests/probe_operator_preparation_focus_composer.php
?? apps/Shell/Tests/probe_operator_notifications_focus_composer.php
?? apps/Shell/Tests/probe_operator_messages_focus_composer.php
?? docs/active/shell-composer-extraction-handoff-2026-12-17.md
```

Explicitly excluded and untouched: another session's Core/rebranding changes
(`app/*`, `public/views/setup/core.php`), Shell CSS edits, the compliance
checklist, and the separate uncommitted tooling work (PHPStan/PHPUnit/
PHP-CS-Fixer setup, Composer/vendor changes, ShellCheck fixes, CI workflow).

## Evidence status

**Independently verified from repository state:**

- `HEAD == origin/main == a37759a`; this work has produced no commit.
- Façade diffstat `-754 / +6` (`git diff --stat`).
- The five composers and five probes exist; nothing is staged.
- Sixth-slice absence: `OperatorCriticalZairyoDetailComposer.php` does not
  exist, and the restored `buildCriticalZairyoDetailData()` method is
  byte-identical to the `HEAD` version.

**Local Worker-reported (re-runnable by the reviewer):**

- Parity probe totals 20/20, 14/14, 22/22, 27/27, 17/17.
- PHPStan: no errors. PHPUnit unit suite: 461 tests, 2,601 assertions,
  2 skipped. `check_shell_rendering_contract.sh` and
  `check_operator_confinement.sh`: PASS. PHP lint and `git diff --check`: PASS.

## Aggregate gate failures (exact, not caused by this work)

From the local aggregate run while another session's unapproved Core edits were
present in the working tree:

- `scripts/architecture/check_core_lock_scope.sh`:
  `RESULT: FAIL (Core Engine changes require explicit approval; run with ARCHITECTURE_GATE_ALLOW_CORE=1 only for approved exceptional Core work)`.
  Paths named by the gate: `app/AppManager/Controllers/SetupController.php`,
  `app/Core/TOTP.php`, `app/Core/helpers.php`, `app/Locale/en.php`,
  `app/Locale/ja.php`, `app/Locale/ne.php`,
  `app/Services/CoreSetupService.php`,
  `app/Services/HealthDashboardService.php`,
  `app/Services/UpgradeAssistantService.php`,
  `app/Services/VersionCatalogService.php`, `app/versioning/core.php`.
- `scripts/architecture/check_localization_studio_boundaries.sh`:
  `ok: Core locale files untouched` then
  `FAIL: Core files changed (app/) — possible locale behavior change`;
  `RESULT: FAIL (1 invariant(s) broken)`.

Aggregate outcome: `ARCHITECTURE GATES: FAIL (2 script(s) failed)`;
deletion-family gates `PASS (28/28)`; deployment readiness exits non-zero for
the same two gates. An earlier run before those edits appeared was
`ARCHITECTURE GATES: PASS` / `DEPLOYMENT READINESS: PASS`. No Core override was
used.

## Boundaries and non-goals

- No route, schema, ACL, database, activation, deployment or Core change.
- No sixth extraction: the in-progress `buildCriticalZairyoDetailData()` slice
  was discarded as described above.
- No commit, push, revert of another session's work, Core override, or relay
  rebinding.
- Concurrent unrelated changes remain preserved.

## Independent review

```
git diff -- apps/Shell/Composers/OperatorSurfaceComposer.php engineering/Shell/work.md
git ls-files --others --exclude-standard apps/Shell
for p in daily_order_chart overview_cards preparation_focus notifications_focus messages_focus; do php "apps/Shell/Tests/probe_operator_${p}_composer.php"; done
```

## Authorization dependencies

- Publication (commit/push) requires integration review and explicit
  authorization.
- Aggregate-gate cleanliness depends on resolving the other session's Core
  changes or an approved Core disposition; this handoff does not touch them.
- Owner-dependent business HOLDs (posting authority, dispatch mutation,
  material/inventory authority, SBAIO personnel authority, release
  coordination) remain unchanged.
