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

Pending implementation (Worker evidence + claimed status to be recorded here; Planner same-preview inspection before technical acceptance).
