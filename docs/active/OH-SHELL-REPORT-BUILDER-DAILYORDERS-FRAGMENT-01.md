# OH-SHELL-REPORT-BUILDER-DAILYORDERS-FRAGMENT-01

## Objective

Remove duplicated application chrome from the Daily Orders Sections preview via a module-owned fragment, while keeping its direct full-report page and all other Builder sources unchanged.

## Direction and agreement status (recorded before code)

Owner direction (Relay 383f3bf1, confirmed Relay 85d199ae, 2027-01-01): the Owner's direct message in this session — "kam rokera nabasa hai. go ahead" — came after the earlier "Stay idle — no extension" answer and supersedes it. The Planner confirms the objective, scope, exclusions, stop condition, and acceptance evidence below for this single-source Daily Orders extension only; it does not authorize fragments for the other 27 sources or changes to shared wrappers. Agreement recorded before code; job lifecycle is `ready` at agreement and becomes `claimed` only when implementation and evidence are complete.

## Proposed bounded scope (pending Planner confirmation)

- Add a module-owned Daily Orders fragment route reusing the existing route gate (`Auth::requireAppAccess('manufacturing')` + active-report check in `modules/DailyOrders/routes.php`) and report data path (`DailyOrdersController::report`, organization admission via `resolveReportAdmission`).
- Report view omits its admin wrapper only for the fragment response (module-owned conditional, registry-loop styles like the pilot); organization form resubmits to the fragment route while embedded. No query-parameter suppression; no shared header/wrapper changes.
- Add a fragment URL only for `manufacturing.daily_orders.overview` in the Shell source mapping; used only for the Sections iframe. Direct navigation and Builder "View" links keep the full report route. Other 27 sources unchanged.
- Preserve current organization admission, report data, filters, Merged mode, and CSV behavior.

## Exclusions

No other-source fragments, shared header/wrapper changes, new embed layer, provider or data/filter/permission changes, database work, grants, or deployment. If preserving the existing gate, data path, or required styles needs scope beyond this list, stop and return evidence for renewed agreement.

## Acceptance evidence (proposed)

- Desktop + 375px: Daily Orders frame has no nested banner/sidebar/search and shows heading, organization control, filters, and report content without horizontal overflow.
- Organization form submission stays on the fragment route and preserves current behavior.
- Direct full-report navigation retains full chrome and existing access gate.
- Other 27 source routes, Merged mode, and CSV unchanged.
- Relevant Builder, Daily Orders, and route/gate probes pass with per-case expected/actual/PASS-or-FAIL; Worker and Planner inspect the same rendered preview before technical acceptance. Any access case that cannot be directly exercised is recorded as a limitation.

## Evidence

Pending implementation under the confirmed agreement above (job `ready`; becomes `claimed` only when implementation and evidence are complete, before Planner review).
