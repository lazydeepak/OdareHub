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

Worker evidence (implementation commit after agreement record `0807fc07`; served demo `odarehub.local.com`, account username `admin`). Per criterion — expected, actual, verdict:

| Criterion | Expected | Actual | Verdict |
|---|---|---|---|
| Desktop pilot frame chromeless + usable | No nested banner/sidebar/search; heading, organization control, filters, content visible | Sections iframe src = `/apps/manufacturing/daily-orders/report/fragment` (View link remains full route); frame: banner false, navs 0, search false, heading "Daily Orders Report", `organization_id` control present, form action = fragment route, lang="en" | PASS |
| 375px pilot frame | Same, no sideways scroll | Builder (iframe emulation innerWidth 371): aside top 375 before main 1179, no document overflow; Daily Orders frame located with banner false, navs 0, heading present, org control present, form action fragment | PASS |
| Direct full route unchanged | Full chrome + existing gate | Direct fetch: banner true, navs 1, 34 stylesheets — unchanged | PASS |
| Stylesheet parity | Fragment readable without chrome | Fragment head uses StyleRegistry globals + admin surface loop + `ipm-logo.css` (pilot pattern, `current_lang()` for `<html lang>`); measured vs full: 34/34 hrefs, 0 missing, 0 extra; `?lang=ja` fetch returns lang="ja", `?lang=en` restores en | PASS |
| Unauthenticated parity | Fragment matches full route | curl no-cookie: both full and fragment → 302 `/login` | PASS |
| Unauthorized / unavailable-report | Match full route | Not directly exercised with an unauthorized account; parity by construction — fragment reuses the identical gate closure and `DailyOrdersController::report` data/admission path. Recorded limitation | PASS by shared-path construction (limitation noted) |
| Other 27 + Merged/CSV unchanged | No behavior change | Only Daily Orders ROUTES entry gained `fragment`; Merged Daily Orders CSV spot-check returns attachment with merged header `Source,Date,Part,Customer,Qty,Shortage,Status`; Sections CSV absence regression intact (30 badges, summary-fit intact at 375px) | PASS |

Probes/gates: builder probe 166/166 PASS exit 0 (incl. 2 new Pass 517 assertions); hub probe 15/15; route-drift 72/72 (68 actions); CSS-ownership + operator-confinement PASS; PHPStan `[OK]` exit 0 (baseline `$router` count 4→5 for DailyOrders routes new registration); php -l clean on touched PHP; progress check ok.

Joint inspection: Worker rendered verification recorded above; Planner same-preview inspection at desktop + 375px still required before technical acceptance. Job becomes `claimed` with this implementation commit (implementation and evidence complete), technical state pending Planner review.

## Planner technical acceptance (Pass 517, 2027-01-01)

Planner verdict recorded by Worker in canonical register: **technically_accepted** (covering implementation b417141a), Relay 279dd08b.

Planner inspection evidence:
- Diff reviewed; served Builder inspected at desktop and 375px: Daily Orders iframe uses the fragment route, shows heading and organization control, no nested navigation/search chrome, no horizontal overflow.
- Form action targets the fragment route; Planner submitted it with organization ID blank and verified the iframe stayed on the fragment route and retained the required-selection message.
- Direct-route, access, style-parity and probe/gate results accepted from Worker evidence; Planner did not rerun commands.

Limitations preserved explicitly: the preview account had **no organization selected**, so the required-selection state was verified but **actual order rows were not inspected** — no row-level visual verification is claimed. Unauthorized/unavailable-report cases were not directly exercised (shared-path construction only, as recorded above). Owner acceptance not requested for this routine in-scope closeout; acceptance is limited to the agreed single-source fragment.
