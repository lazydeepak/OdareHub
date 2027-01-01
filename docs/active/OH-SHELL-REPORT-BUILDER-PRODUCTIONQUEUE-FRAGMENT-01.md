# OH-SHELL-REPORT-BUILDER-PRODUCTIONQUEUE-FRAGMENT-01

## Objective

Remove duplicated application chrome from the Production Queue Sections preview via a module-owned fragment, keeping its direct full-report page and all other Builder sources unchanged.

## Authority and agreement (recorded before code changes)

Owner direct instruction in this session (2027-01-01): owner authorization/acceptance must not stop the work — everything scoped within the project is authorized, and work must keep moving rather than staying idle. Worker interprets this as standing authorization for the next bounded, in-project slice following the proven fragment pattern; it does not expand scope beyond the single source named below. Planner-Worker agreement for this slice follows the accepted Daily Orders pattern; technical acceptance still requires joint Planner+Worker rendered inspection (Pass 505) — Owner authorization to proceed is not acceptance of the result.

## Scope (in)

- Add a module-owned Production Queue fragment route reusing the existing route gate (`Auth::requireAppAccess('manufacturing')` + active-report check) and report data path (`ProductionQueueController::report`, organization admission unchanged).
- Report view omits its admin wrapper only for the fragment response (module-owned conditional, registry-loop styles, `<html lang>` from `current_lang()`); organization form resubmits to the fragment route while embedded. No query-parameter suppression; no shared header/wrapper changes.
- Add a fragment URL only for `manufacturing.production_queue.overview` in the Shell source mapping; used only for the Sections iframe. Direct navigation and Builder "View" links keep the full report route. Other sources unchanged (Production Plans, Materials, Daily Orders fragments from prior jobs remain as-is).
- Preserve current organization admission (strict, no legacy fallback), report data, filters, Merged mode, and CSV behavior.

## Exclusions

No other-source fragments, shared header/wrapper changes, new embed layer, provider or data/filter/permission changes, database work, grants, or deployment. If preserving the existing gate, data path, or required styles needs scope beyond this list, stop and return evidence for renewed agreement.

## Acceptance evidence

- Desktop + 375px: Production Queue frame has no nested banner/sidebar/search and shows heading, organization control, filters, and report content without horizontal overflow.
- Organization form submission stays on the fragment route and preserves current behavior.
- Direct full-report navigation retains full chrome and existing access gate.
- Other source routes, Merged mode, and CSV unchanged.
- Relevant Builder, Production Queue, and route/gate probes pass with per-case expected/actual/PASS-or-FAIL; Worker and Planner inspect the same rendered preview before technical acceptance. Any access case that cannot be directly exercised is recorded as a limitation.

## Evidence

Pending implementation (job `ready` at agreement; becomes `claimed` only when implementation and evidence are complete, before Planner review).
