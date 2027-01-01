# OH-SHELL-REPORT-BUILDER-FRAGMENTS-PILOT-01

## Objective

Remove duplicated application chrome from Sections previews for Production Plans and Materials, while keeping their direct full-report pages and all other Builder sources unchanged.

## Agreement (recorded before code changes)

Planner-Worker agreement (Relay 2bda46e2, 2027-01-01) under Owner direction `OWNER-DEC-20270101-BUILDER-FRAGMENTS-PILOT` (recorded in canonical register as direction only, Pass 515 follow-up). This bounded agreement defines the implementation scope; the Owner decision selects direction and pilot sources and is not blanket authorization beyond this scope. If existing route gates or required styles cannot be preserved within these module-owned routes/views and Shell source mapping, stop and return concrete evidence for renewed agreement without expanding scope.

## Scope (in)

- Add module-owned fragment routes/views for the two pilot reports. No chrome suppression through a query parameter; no shared header/wrapper behavior modification.
- Reuse each existing report's access gate and data path.
- Add fragment URLs for exactly the two pilot source keys in the Shell report source mapping; use them only for Sections iframe sources. "View" links and direct navigation keep existing full-page routes. Sources without a fragment URL continue using `view_url`.
- Production Plans keeps declared report permission and organization admission; its organization form resubmits to the fragment route while embedded.
- Materials keeps current global-data behavior (app-access + active-report checks, no organization admission or GET filters); do not claim or add organization scoping in this slice.
- Fragment responses load the styles needed for readable, usable report content without application chrome; record the stylesheet approach and compare fragment styling with each direct report.
- Focused route, builder, and gate regression checks.

## Exclusions

No shared header/wrapper changes, registered embed layer, fragments for other sources, provider expansion, filter/data semantics changes, new authorization grants, database or migration work, or deployment.

## Acceptance evidence

- Desktop + 375px: both pilot frames show report content without nested banner, sidebar, or topbar search. Production Plans organization selection remains usable inside the frame. Materials content and existing actions remain usable.
- Opening either existing full-report URL directly still shows full chrome and retains existing access checks.
- Fragment route access results match the corresponding full-report route for unauthenticated, unauthorized, and unavailable-report cases.
- Other 28 source previews continue using existing full-page routes. Merged mode and CSV behavior unchanged.
- Exact commands with expected/actual/PASS-or-FAIL for relevant probes and gates; Worker and Planner inspect the same served preview at desktop and 375px before technical acceptance.

## Evidence

Worker evidence (implementation commit after record `07886859`; served demo `odarehub.local.com`, account username `admin`). Per criterion — expected, actual, verdict:

| Criterion | Expected | Actual | Verdict |
|---|---|---|---|
| Pilot frames chromeless, desktop | Both pilot previews show report content without nested banner/sidebar/topbar search | Builder Sections defaults load fragment URLs (`/production-plans/report/fragment`, `/materials/report/fragment`); frame DOM: banner false, navs 0, search false; headings "Production Plan Report" / "Material Management Report" present | PASS |
| Pilot frames chromeless, 375px | Same at 375px | Both pilot frames at innerWidth ~308: banner false, navs 0, search false, headings present; builder: filters before previews (aside top 375 vs main 1179), summary ellipsizes in card, 30 badges, no CSV link in Sections, no document overflow | PASS |
| Plans org selection in frame | Usable, resubmits to fragment route | Fragment form action = `/apps/manufacturing/production-plans/report/fragment`; `organization_id` control + Show Report present in frame | PASS |
| Materials content/actions | Usable, unchanged global-data behavior | Fragment renders existing Material Management Report content/actions; no org scoping added or claimed | PASS |
| Direct full routes unchanged | Full chrome retained | Fetch of both full routes: banner true, navs 1, 34 stylesheets — unchanged | PASS |
| Stylesheet approach/parity | Fragment loads needed styles without chrome | Fragment head replicates the registry style loop (`StyleRegistryService::globals()` + `forSurface('admin', [])`, same pattern as display floor template) + `/assets/branding/ipm-logo.css`; measured parity vs full pages: 34/34 stylesheet hrefs, 0 missing, 0 extra for both reports | PASS |
| Unauthenticated parity | Fragment matches full route | curl no-cookie: all four URLs (full + fragment × 2 reports) → 302 to `/login` | PASS |
| Unauthorized / unavailable-report parity | Fragment matches full route | Not directly measurable with available accounts (no unauthorized-permission account; unavailable-report would require deactivating a registry report). Parity is by construction: fragment routes reuse the identical gate closures/controllers as full routes (Plans: route-access + declared permission + org admission; Materials: app-access + active-report) — recorded limitation | PASS by shared-path construction (limitation noted) |
| Other 28 + Merged unchanged | No behavior change | Only two ROUTES entries gained `fragment`; iframes prefer it, View links still `view_url`; Merged/CSV code untouched this slice | PASS |

Probes/gates: builder probe 163/163 PASS exit 0 (incl. 4 new Pass 516 assertions + prior suites); hub probe 15/15; route-drift 71/71 (67 actions); ProductionPlans schedule probe 54/54 (selector assertion updated for fragment-conditional action); shell-CSS-ownership + operator-confinement PASS; PHPStan `[OK]` exit 0 (baseline `$router` counts bumped +1 in each touched routes file for the new registrations); php -l clean on all touched PHP; progress check ok.

Joint inspection: Worker rendered verification recorded above; Planner same-preview inspection at desktop + 375px still required before technical acceptance (job remains claimed, technical state pending).

## Correction after Planner review (fragment document language)

Planner desktop/375 inspection of the first implementation confirmed chromeless pilot frames and fragment form targeting, but blocked acceptance on one source-backed defect: both fragment documents hardcoded `<html lang="en">` while the full layout derives language from the active locale (`header.php:532` `lang="<?= e($lang) ?>"` with `$lang = current_lang()` at header.php:45; `current_lang()` in `app/Core/helpers.php:171` reads session/default locale validated against supported langs).

Bounded correction (this commit, two fragment views only): fragment `<html>` now renders `lang="<?= e(function_exists('current_lang') ? (string)current_lang() : 'en') ?>"` — the existing project mechanism, escaped with `e()`. No routes, gates, report behavior, shared layouts, or pilot scope changed. Builder probe gained an assertion requiring the `current_lang()` expression in both views and forbidding hardcoded `<html lang="en">`.

Worker recheck (served demo, account `admin`):
- Locale fetch: fragment URLs with `?lang=ja` return `<html lang="ja">` for both reports; `?lang=en` restores `lang="en"` for both (session restored to en after the check). PASS.
- Desktop (1046px): both pilot frames lang="en" (account default), banner false, navs 0, search false, headings present; Plans form action `/apps/manufacturing/production-plans/report/fragment`. PASS.
- 375px (iframe emulation, innerWidth 371): builder aside top 375 before main 1179, no document overflow; both pilot frames lang="en", banner false, navs 0, headings present. PASS.
- Probes/gates rerun: builder 164/164 (incl. new locale assertion), hub 15/15, route-drift 71/71, schedule-report 54/54, CSS-ownership + operator-confinement PASS, progress check ok.

Limitation carried forward unchanged: unauthorized/unavailable-report parity remains by shared gate-construction only (no unauthorized account exercised; see evidence table above). Status unchanged: job remains claimed, technical acceptance pending Planner re-inspection.

## Planner technical acceptance (Pass 516, 2027-01-01)

Planner verdict recorded by Worker in canonical register: **technically_accepted** (covering implementation 88265b98 and language correction 6bea6d33), Relay 8a3071e8.

Planner inspection evidence:
- Independently inspected the served Builder at desktop and 375px: both pilot frames use their fragment routes, render report headings without nested navigation or search chrome, and report `lang="en"`; Production Plans form targets its fragment route; at 375px the Builder document and both frames had no horizontal overflow; Materials report content visible.
- Worker evidence for the other agreed checks accepted as reported, including style parity and probe/gate results; Planner did not rerun commands.

Limitation preserved: unauthorized-account and unavailable-report parity were not directly exercised (shared gate-path construction only, as recorded in the evidence table). Owner acceptance not requested for this routine in-scope closeout; technical acceptance does not imply it.
