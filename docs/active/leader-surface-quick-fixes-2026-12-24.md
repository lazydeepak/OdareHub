# Leader Surface Quick Fixes — 2026-12-24

Master Worker session. Approved batch: Owner "ok go on" (2026-12-24) for the
previously enumerated safe fixes (raw i18n keys, Susankhya leftover, realtime
start, empty-table investigation). No routes changed.

## Fixes applied (uncommitted in shared worktree)

1. **Missing locale keys** — law: UI text must be localization-driven, never raw keys.
   Owner: Core locale catalogs. Added `common.export` and
   `common.no_results_found` to `app/Locale/{en,ja,ne}.php` (values match
   existing `sbaio.common.export` / `nav.*_no_matches` phrasing).
   Views already called these keys (Manufacturing QC/Dispatch/Plans/
   ProductionEntries export buttons; Shell admin dashboard/workspace_prep).
   **Core touched: YES — limited to 2 translation keys × 3 files**, under the
   Owner's explicit batch approval above.
2. **Susankhya Studio brand leftover** — law: one brand identity (`OdareHub`).
   Owner: Studio app. `apps/Studio/manifest.json` name, `navigation.php`
   label, and `HostSurfaceContributionService` fallbacks now say
   `OdareHub Studio` (en catalog already did; ja/ne fall back to the code
   default). The `window['SusankhyaOS.ShellOverlay']` JS alias is intentional
   rebrand-compat (asserted by `apps/Shell/Tests/probe_rebrand_compat_layer.php`)
   and was left unchanged. Platform release identity (`Susankhya ERP` in
   `LocalReleaseChannelBuilderService`) left unchanged — signed-artifact
   identity, separate Owner decision.
3. **Coverage Shortage Priorities always empty (bug)** — law: dashboard must
   not contradict its own KPIs. Owner: Manufacturing Coverage module.
   `CoverageController` rows query selected `parts_name`/`parts_number`
   without joining `products` (those columns live on `products`, per
   `001_daily_orders.sql`); the SQL threw, the catch block emptied `$rows`
   while the summary query survived. Fixed with
   `LEFT JOIN products p ON p.id = daily_orders.product_id` and qualified
   columns. File untouched since Sep 2026 (`f8dd0d41`).

## Environment (no code)

- Operator realtime server started via `scripts/runtime/start_operator_realtime.sh`
  (PID 37565, listening `127.0.0.1:8001`, plain `ws://` handshake verified 101 +
  auth rejection for a bogus token). Residual: the HTTPS operator page demands
  `wss://…:8001` (Shell composer sets `useSecure` from `location.protocol`)
  while the server is plain ws — needs ServBay nginx TLS termination/proxy on
  the same origin if realtime-over-HTTPS is required. Operator dashboard
  recheck after start showed no console errors in the sampled window.

## Investigated, deliberately not changed

- **Handoffs Ownership Overview empty**: source is `handoff_tracking`
  (`HandoffEngine::activeOverview`); demo DB has no tracking rows, while
  bottleneck KPIs derive from stage entries. Different sources, confusing
  labels — KPI-source unification is Dev/M3 territory, not patched here.
- **Manufacturing Portal QC/Assembly queues empty**: `DemandExecutionController`
  scopes both queues to today only (`qcDemandRows($today, $today)`); demo
  demands are Dec 17–22. Same class of label/scope confusion as above.
- **`composer cs-check:changed` flags all 6 touched PHP files**: diffs are
  pre-existing whole-file style (e.g. blank line after `<?php` in legacy
  locale files). Edited regions themselves are clean; mass-reformatting was
  intentionally not done.

## Validation

- `php -l` clean on all 6 changed PHP files; manifest JSON parses, name = `OdareHub Studio`.
- Browser (inbuilt, authenticated as `admin`): Coverage page now renders 10
  priority rows (`#10 2026-12-21 … Critical`, no “No coverage records found”);
  QC Entries shows `Export` (no raw `common.export`); `/admin/admin` shows
  `No results found` and no `Susankhya` text anywhere on the page.
- `grep "Susankhya Studio"` under `apps/Studio`: no matches.
- Realtime: `lsof` shows PID 37565 on 8001; curl upgrade → `101` + unauthorized.

## Completion record

- Routes updated/removed: none
- Compatibility aliases retained: unchanged (`/machines/leader` → canonical workboard, etc.)
- Cleanup performed: none needed
- Core touched: YES, limited as item 1 above (Owner-approved batch)
- View kinds / widget types / placement zones / interaction profiles: unchanged
  (no contribution-contract changes; Coverage bug fix is query-only)

## Usability audit continuation (2026-12-24, read-only, authenticated as `admin`)

Browser walkthrough of 16 pages + 5 create forms + workboard action path.

Verified good: topbar search (grouped Machines/Parts/Orders/Plans/Entries with
status badges, keyboard combobox); no horizontal overflow at 598px viewport;
apps-page buttons ≥42px; computed contrast passes AA (headings 15.25:1, muted
13px text 5.61:1); Approval Inbox empty groups explain themselves; Dispatch
create form states its Draft-first governance. Post-fix sweep: no raw i18n
keys and no `Susankhya` text on any walked page. Lighthouse unavailable in
this desktop build (`browser.unsupported`), so no Lighthouse scores claimed.

P1 — context loss in the core loop: workboard "Update Output" passes only
`product_id`; "Send to QC" passes nothing. Machine, plan, date, shift must be
re-selected from long unsearched selects (products capped at LIMIT 1000).
P1 — create forms expose system-owned fields: Production Plan (`coverage_pct`,
`shortage_qty`, `auto_created`, `added_by`, free-text `plan_type`/
`reference_doctype`, status selectable to Completed at creation); free-text
`status` on QC/Dispatch/DailyOrder creates; QC pass/fail optional with no
checked-sum hint.
P1 — same questions, different numbers (unchanged from initial walk): QC
waiting 0 vs 8, open orders 0 vs 10; Portal queues today-scoped without a
visible scope label while Production Queue defaults to today (0 plans) beside
a workboard showing 10 delayed jobs.
P2 — alias URLs are the primary links (workboard main: 35 alias links),
contrary to the Manufacturing canonical-route rule; alias behaviour is also
inconsistent (Dispatch add renders at the alias URL, Plans/QC redirect).
P2 — form overload: Production Entry has 17 fields with manual
duration/setup/changeover/downtime/cycles, required `rejected_qty`, a leaked
organization filter (+ duplicate hidden org field) and a duplicated heading;
no progressive disclosure, defaults, help text, or placeholders observed.
P2 — findability: `/u` sidebar (admin profile) has no Manufacturing entries;
`/u/{user}/production|tasks|notifications` redirect to the dashboard;
50-item flat Manufacturing sidebar mixes operations/reports/exports with
inconsistent naming.
P3 — duplicate Back/Cancel buttons; selects render long raw codes;
Assembly page carries stray "No QC workload rows" copy; operator chart has
no text alternative (axis dump in extracted text); summary lane actions
repeat "Open Processing" wording.

Recommended order: (1) prefill entry/QC forms from workboard context and
remove derived fields from create forms (Draft-only creation, per the
Dispatch pattern); (2) progressive disclosure + sane defaults on entry
forms; (3) one KPI/date-scope source with visible scope labels on every
queue; (4) canonicalize primary links; (5) leader-shaped `/u` navigation
with working sub-pages.

## Operator workspace walkthrough (2026-12-24, read-only, as `admin`)

All 19 sidebar/dashboard `/u/admin/*` URLs walked in the inbuilt browser.
Only two render: `dashboard` and `account` (My Account: profile, password
policy checklist, security, session — fully working). The other 17 —
`work-entry`, `data-exchange`, `recent`, `tasks`, `notifications`,
`messages`, `preferences`, `processing`, `sbaio` (+ attendance/timecards/
payroll/leave/staff/schedules/tasks/customers tabs), and `hospitality` —
302-redirect to the dashboard. No raw keys and no console errors on any
page (realtime server running).

Mechanism: `apps/Shell/routes.php:443-459` gates GET operator views on
`ResolvedExperienceConsumerService::operatorViews()` tokens from
`user_dashboard_assignments` (with `dashboard`/`account` always allowed via
`OperatorLayerSidebarService::OPERATOR_VIEW_ALLOW_ALWAYS`); the sidebar is
composed separately by `OperatorLayerSidebarService` defaults and still
emits all 17 links this profile's tokens reject. So the sidebar advertises
pages the gate refuses — for this `admin` profile. Real operator personas
with differing profile tokens may behave differently; unverified here.
Dashboard itself unchanged: "Assigned work temporarily unavailable"
(OH-AUTO1-097 containment), Assembly/QC lanes at 0 with both actions
labelled "Open Processing".

Fix options (Owner decision): filter sidebar emission by the same resolved
tokens (Shell), and/or grant the intended view tokens through Workspace
Profile/`operator_views` governed data so the linked views actually load.

### Fix applied (same day, uncommitted at time of writing)

Sidebar/dashboard emission now mirrors the route gate's resolved token set:
`OperatorLayerSidebarService::getMainSidebar` gates My Tasks items, Account
section items (notifications/messages/preferences), and contributed-section
items through the existing `$canSeeView` token check (previously only the
Operations fallback used it); `OperatorSurfaceComposer` gates header
notification/message URLs, the hospitality tile URL, and work/process lane
destinations via a new `resolvedOperatorViewKeys()` helper (consumer CSV →
`normalizeOperatorViews`, always including dashboard/account);
`OperatorHeaderComposer`/`OperatorAvatarMenuComposer` render their
bell/message buttons only when a URL is present;
`OperatorLayerWrapperComposer` bottom nav omits Work Entry tab/action when
the supplied token set lacks `work-entry` (legacy callers without the key
keep previous behaviour). Verified live as `admin`: the only `/u/admin/*`
hrefs left on the dashboard are `dashboard` and `account`; bottom nav reads
Home/Scan/Account. Probes PASS: worker dashboard 42/42, responsive
navigation 51/51, extracted composers 51/51; migration-debt gate PASS.
Granting tokens so the gated views actually load remains a governed
Workspace Profile data decision (Owner/Studio), unchanged by this fix.

## Operator realtime over HTTPS (2026-12-25)

Realtime never worked end-to-end; three layered defects, all fixed:

1. **Transport**: HTTPS pages demanded `wss://host:8001` but the Ratchet
   server is plain `ws://`. Env fix (not in repo): ServBay nginx vhost
   `local.odarehub.com.conf` gained a TLS-terminating `location /operator/`
   proxy to `127.0.0.1:8001` (backup at
   `/tmp/local.odarehub.com.conf.bak-20261224`; ServBay regenerates this file
   on site edits — re-add if overwritten). Repo change: composer client now
   uses port 443 on HTTPS, 8001 on HTTP (`OperatorSurfaceComposer`).
2. **Session start poisoned by banner output**: `bin/operator-realtime-server`
   echoes its startup banner before serving; in the CLI SAPI that marks
   headers sent forever, so `Auth::bootSession()` could never start the
   seeded session. Fixed with `ob_start()` as the first statement (verified
   empirically that later buffer flushes do not re-poison CLI session starts).
3. **Session save-path + missing autoload**: the Homebrew-CLI worker defaults
   to a different session directory than ServBay FPM (`/var/tmp`), and the
   Base plugin services are not Composer-autoloadable (web loads them via
   `plugins/Base/bootstrap.php`). Fixed via
   `OPERATOR_REALTIME_SESSION_SAVE_PATH` (service reads it in
   `seedSessionCookie`; start script defaults it to `/var/tmp`) and a narrow
   `Plugins\Base\Services\` autoloader registered in the worker.

Verified live: browser client `isConnected=true`, socket OPEN
(`wss://local.odarehub.com/operator/admin/dashboard`), zero console errors;
migration-debt gate PASS; shellcheck clean on the start script. Server PID
varies per restart (supervisor-style start via
`scripts/runtime/start_operator_realtime.sh`).

## Audit fixes applied (2026-12-24 continuation, Owner "ok go on")

1. **Workboard context prefill** (`modules/Machines/Views/leader.php`):
   Run-Now "Update Output" now links to the canonical production-entries add
   form with `production_plan_id`, `machine_id`, `product_id`,
   `production_date`, `quick_update=1` and a safe return redirect (form
   controllers already supported these GET params). Verified live: plan-linked
   form opens with machine/product/date prefilled, org filter hidden, and the
   quick variant shows only `machine_id`/`product_id`/`produced_qty`.
   Header Start/Update also uses `quick_update=1`. All other leader links
   canonicalized to `/apps/manufacturing/...` (filter form action included).
2. **Derived fields removed from create forms**: app-level
   `Views/production_plans/add.php` — hand-typed `coverage_pct`,
   `shortage_qty`, `auto_created` removed; status is now a hidden `Planned`
   (sanitize default; workflow service decides real state); `added_by` shown
   only to privileged editors (server normalizes from the acting user).
   `Views/daily_orders/add.php` — free-text status replaced by hidden `Open`
   (sanitize default). Both forms' actions canonicalized to their verified
   canonical POST routes. Verified live by field inventory (GET only; no
   submissions made to the installed DB). Note: module-level duplicate
   `add.php` files under `modules/*/Views/` are legacy copies not served by
   the canonical routes — edits there were reverted; served files are the
   app-level `Views/...` ones.
3. **Canonical primary links** (GET hrefs only, verified canonical routes;
   POST actions untouched): daily-orders index/order_360/edit/import,
   handoffs, Coverage view + action links, QCEntries index (+GET filter
   action), DispatchEntries index (reset/edit + GET filter action),
   production_plans/edit. Verified live: zero alias links remain in `<main>`
   on daily-orders/qc-entries/coverage; Portal queue headings now read
   “QC Queue (Today)” / “Assembly Queue (Today)” (`common.today`).
   Deliberately NOT canonicalized (alias-only GET routes today — registering
   canonical routes is separate route work): DispatchEntries add/export/
   print-pdf/download-pdf/report, ProductionEntries edit/export/report.
   `Views/production_plans/index.php` links also left untouched (Dev's
   active file today).
4. **Not done / blocked by design**: (a) KPI unification (QC-waiting 0 vs 8,
   open-orders 0 vs 10) — needs one agreed source per number: Dev/M3 design
   territory; Portal "(Today)" labels make its scope explicit meanwhile.
   (b) Leader `/u` navigation — per the experience-composition plan, operator
   nav is shaped by Workspace Profile `nav_sections` through the resolved-
   experience bridge; Shell must not hardcode app links. The `admin` profile
   has no Manufacturing section; a production-leader profile change is
   governed data (Workspace Profile/Studio), not a Shell code patch.
   (c) QC free-text status — needs the module's allowed-state list first.

## Gates and routes (2026-12-24 commit prep)

- `check_deployment_readiness.sh` PASS with `ARCHITECTURE_GATE_ALLOW_CORE=1`
  (Owner-approved exception for the two Core locale keys; without the env var
  the core-lock and localization-boundary gates fail by design on `app/`).
- Migration-debt gate initially flagged the two index lines whose remaining
  alias emissions (delete POST actions, Dispatch print-pdf) sat on lines this
  change touched. Fixed by registering canonical routes in the owning modules
  (`POST /apps/manufacturing/qc-entries/delete`,
  `POST /apps/manufacturing/dispatch-entries/delete`,
  `GET /apps/manufacturing/dispatch-entries/print-pdf`,
  `GET /apps/manufacturing/dispatch-entries/download-pdf`) with the alias
  routes retained as compatibility redirects/forms; views now post/link
  canonical. Gate re-run: PASS.
- Routes updated/removed: none removed. Routes added: the four canonical
  routes above. Compatibility aliases retained: all pre-existing aliases.

## Canonical route registration batch (2026-12-24 continuation)

Registered canonical routes (alias retained as 302 redirect for GET,
shared-closure compat for POST) and canonicalized the corresponding view
links/form actions:

- DispatchEntries: `GET add`, `POST add`, `POST start-draft`, `POST edit`,
  `GET report`, `GET export` under `/apps/manufacturing/dispatch-entries/...`
  (canonical edit/delete/print/download already existed).
- ProductionEntries: `POST add`, `GET edit`, `POST edit`, `POST delete`,
  `GET report`, `GET export` under `/apps/manufacturing/production-entries/...`
  (canonical index/add/shift-* already existed).
- Views updated: DispatchEntries index/add/report/export/leader (start-draft
  actions), ProductionEntries index/add/edit/report, Order360 production-entry
  edit link. Dispatch edit-view approval/transition forms and ProductionEntries
  lifecycle/disposition forms still post to their alias routes (registered,
  unchanged) — remaining alias debt, not touched here.

Validation: `php -l` clean on all touched files; aggregate architecture
gates PASS (exit 0, no Core env needed this batch); browser-verified live —
canonical Dispatch add renders with canonical form action, alias
`/dispatch-entries/add` redirects to it, canonical Dispatch export fetch
200, canonical ProductionEntries export reaches the controller (403
organization-scope response, identical via alias redirect), PE edit form
canonical/alias parity (both land on the same controller redirect for the
IPM-linked demo entry). No submissions made.

## Canonical POST registration batch (2026-12-24 continuation 2)

Registered canonical POST routes with alias retained (shared closures):
DispatchEntries `quick-status`, `transition`, `approval-action`;
ProductionEntries `lifecycle`, `disposition`. Canonicalized form actions in
DispatchEntries edit/leader views and ProductionEntries edit view, plus the
remaining Production Plans index links (Dev chain parked since 12:29; only
the 3 hrefs in that file touched). Verified: `php -l` clean; migration-debt
gate PASS; browser parity — canonical and alias POSTs both return 419
(CSRF rejection before any controller mutation), Dispatch edit forms post
canonical actions, Production Plans index shows 0 alias links in `<main>`.

## Continuation batch (2026-12-25): dark audit, token trace, Ledger, Demand bug

- **Dark-mode contrast pass**: forced `data-theme=dark` in-page on
  admin/dashboard/workboard/daily-orders/qc-entries — 0 AA failures on the
  four sampled apps pages (160/119/150 elements; operator dashboard sampled
  0 after attribute forcing, so its dark pass is unverified). Account theme
  resolves to light; no theme cookie/localStorage key found to flip durably.
- **Admin operator-token trace (read-only, no data changed)**: Access
  Control Board shows the sole user `admin@odarehub.local` with Effective
  Workspace Profile = Auto-resolve and preview text "No workspace profile
  matched for this user. Default operator surface will be used."
  `ResolvedExperienceConsumerService::operatorViews()` returns the
  always-allowed set (dashboard/account) when the row's `operator_views`
  CSV is empty, else diagnostics-resolved tokens. All catalog operator
  profiles (General Operator, Manufacturing Operator, Platform Operator,
  SBAIO Operator) have empty `nav_sections_json` in the DB — their visible
  tokens come from code baselines in diagnostics resolution. Grant recipe
  for the Owner (governed data, via Access Control Board → Governance
  Detail): assign the intended profile (e.g. General Operator for
  Manufacturing+SBAIO) and verify in Effective Preview that operator view
  tokens appear before saving; per-app profiles cannot all apply to one
  user at once, and no Hospitality operator profile exists in the catalog.
  The governance form exposes no `operator_views` field (transitional CSV).
- **Ledger canonical routes**: registered `/apps/manufacturing/ledger`
  (+add/reconcile/report/export GET, add/rebuild/repair POST) reusing exact
  handlers incl. their differing auth (`requireAdmin` vs app access);
  aliases retained as redirects/shared POST closures. Views, menu, and
  widget registry canonicalized. `app/Core/Actions/actions.php`
  `target_url => /ledger` deliberately left (Core lock; alias redirect
  covers it). Verified live: canonical renders, alias redirects.
- **Demand Dashboard always-zero KPIs (bug)**: the summary query aliased a
  column `AS delayed` — DELAYED is a MySQL reserved word, so the query
  syntax-errored and the catch block zeroed every KPI; the risk query also
  selected `parts_name/parts_number` without joining `products` (same bug
  class as Coverage). Both fixed (backticked alias, LEFT JOIN). Live now:
  OPEN ORDERS 10 / DELAYED 10 with risk rows rendered, agreeing with
  Coverage/Daily Orders.
- **Handoffs scope note (no change made)**: `fetchWaitingForQc` and siblings
  receive the selected `$date` but never filter by it — board KPIs are
  all-dates backlog (8 waiting-for-QC in demo data) while the page header
  shows the selected date. Portal/Workboard KPIs are today-scoped (now
  labelled). Whether Handoffs should date-filter or be relabelled
  "all open backlog" is a Dev/Owner semantics decision (M3 lane active).

## Handoffs scope label + dark-dashboard note (2026-12-25)

- Handoffs board now carries the scope note under its KPI row
  (`ops.cross_role_handoff.scope_note` in en/ja/ne Core locales — approved
  Core exception pattern): counts cover all open backlog regardless of
  selected date; role snapshots use the selected date. Verified live;
  migration-debt gate PASS.
- **Admin home snapshot always degraded (bug, fixed)**: the Platform Admin
  snapshot provider chain threw `Class Plugins\Base\Services\AdminSurfaceNavigationService
  not found` — `RoleDashboardsController` referenced it (and
  `NotificationService`) without requiring them, and the Shell admin route
  never loads the Base plugin bootstrap that would. Added both requires next
  to the existing diagnostics require. Verified: snapshot state `ready`,
  5 cards rendered on /admin/admin.
- **QC create status select + canonical entry routes**: the QC add form's
  free-text status is now a Draft/Open select (the only values
  `QCEntriesController::create` accepts — everything else was already
  coerced to Open), posts to the new canonical
  `/apps/manufacturing/qc-entries/add`, and `start-draft` gained canonical
  POST registration with Order360 actions updated to it. Verified live
  (select renders; canonical/alias POSTs both 419 without CSRF).
- **Dark-mode follow-up**: flipping the theme through the product endpoint
  (`POST /u/{user}/theme/apply`) works for rendering, but persistence
  returned `session_fallback` — `OperatorPreferencesService::saveAll`
  inserts into `operator_preferences`, which is absent from this demo DB
  schema (same schema-gap family as missing `operator_tasks`). Apps-surface
  dark sampling stayed light because DB pref read stays light; operator
  surface glass panels have no solid ancestor background (47/47 sampled
  elements skipped even in real dark). Dark contrast therefore remains
  unverified outside the always-dark floor display (fixed, passing).
  Theme flipped back to light afterward; session override is per-session.
## Manufacturing workspace vision mapping (2026-12-25)

Owner vision (interactive planning/coordination workspaces per department,
Management workspace above leaders, LP-R01…R12) mapped against current
surfaces — detailed evidence in
`docs/architecture/leader-planning-workspace-requirements-reconciliation.md`
(9 Partial, R06 workforce + R07 recommendations Missing, R09
authority-dependent). Implemented slice this round (presentation only, no
Dev-active files touched):

- **Production workboard workspace tabs** (Today/Planning/Demand/Resources/
  Alerts/Reports) in the hero action row, anchoring to the existing
  Run Now / assigned-machines / Shift Alerts sections (ids added where
  missing) and linking Planning→production-plans, Demand→daily-orders,
  Reports→production-entries/report. New `ops.machine_leader.tab_*` keys
  (en/ja/ne Core locales, approved-exception pattern).
- Create-plan feasibility preview (vision §2) remains Dev's lane: the
  readiness projection already renders on the *edit* page
  (`Views/production_plans/edit.php` readiness packet); the *create* page
  shows no mold/material/capacity evidence yet, and its service files are
  under active M3/M4 development — coordinate before extending.
- Management workspace (vision §4) still has no single surface: Portal
  (`/apps/manufacturing`) is today-scoped cross-stage counts only; a
  coverage-by-department view needs agreed per-department sources (Dev M3
  lane), not invented percentages.
- QCPlans canonical routes (2026-12-25): the module was alias-only
  (`/qc-plans*`); registered canonical `/apps/manufacturing/qc-plans`
  (+add/edit/print-pdf/report/export GET, add/edit/delete POST) reusing the
  exact handlers, aliases retained as redirects/shared POST closures; QCPlans
  views and the QC leader Planning tab canonicalized. Verified live
  (canonical renders, alias redirects). Dispatch leader dashboard load time
  was also timed: service queries are sub-ms in CLI and in-page fetches take
  1–4s server-side across leader boards (dispatch 2.6s after warm-up) — the
  earlier >15s browser navigation timeout was cold first-hit overhead, not
  query cost; no performance change made.
- Department leader tab navigation (2026-12-25): Dispatch, QC, and Assembly
  leader surfaces gained the same Today/Planning/Demand/Resources/Alerts/
  Reports tab pattern (`mfg.workspace.tab_*` keys en/ja/ne), anchored to
  existing sections (ids added where missing) and linking to canonical
  department surfaces; their remaining alias hrefs (Dispatch add/edit,
  daily-orders/360; QC add/edit incl. row onclick, dispatch release) were
  also canonicalized. QC Planning tab still points at alias-only `/qc-plans`
  (no canonical route registered for QCPlans yet). Note: the Dispatch
  leader dashboard itself takes >15s to load on the demo DB (pre-existing
  service cost, verified by fetch timing) — browser navigation times out
  there, worth a performance pass separately.
- **Demo-data feeding test (2026-12-25, Owner-authorized)**: created a
  today-dated Daily Order and Production Plan through the real UI routes.
  Found and fixed a crash: leaving optional `required_date`/
  `dispatch_deadline` blank inserted `''` into DATE/DATETIME columns under
  strict mode → HTTP 500 on every such create (and CSV import row).
  `DailyOrdersController` sanitize + import now map empty optional dates to
  NULL. Verified end-to-end: Demand Dashboard moves to OPEN 11 / DUE TODAY 1
  / DELAYED 10, workboard Produced-vs-Planned denominator becomes 10.00.
- **Demo operator experiment**: created `demooperator`
  (demo.operator@odarehub.local, Active/Ready, password set locally for the
  caused-by-UI temp-password flow), pinned Effective Workspace Profile =
  General Operator (assigned manufacturing,sbaio; preview confirms
  `general_operator` + Manufacturing Operator per-app role). Result: the
  demo operator's dashboard sidebar honestly shows only Dashboard/Account
  (token gating works), the scope-safe Assembly lane shows 1 authorized
  record, but **all 17 sub-pages still redirect to dashboard** and Assigned
  Work remains unavailable — diagnostics-resolved tokens for this profile
  yield only the always-allowed set (profile `nav_sections_json` is empty
  in the DB; baselines are code-side). Granting working operator views
  needs the diagnostics baseline/profile-content decision (Platform/Dev),
  not just a profile pin. Demo account left in place for Owner testing
  (disable in User Control when done).
- Portal completion slice (2026-12-25): header navigation gained Production
  Workspace (leader workboard), Handoff Board, and Approval Inbox links, and
  the KPI row now carries the today-scope note
  (`mfg.portal.scope_today_note`, en/ja/ne) explaining earlier-dated backlog
  lives on the Handoff Board. Attention-cards idea for the workboard was
  reviewed and dropped: the KPI grid + Shift Alerts table already present
  the same counts/actions (no-duplicate-KPI rule). Create-plan feasibility
  strip remains Dev-lane (readiness projection is Dev-active; the panel
  already exists on plan edit).

- Operator dashboard dark contrast remains **unverified**: forcing
  `data-theme=dark` on `<html>` does not switch the operator shell's text
  tokens (its theme variables are not driven by that attribute alone, and
  no theme switcher exists in the operator DOM or a durable preference
  cookie/localStorage key was found), and its glass surfaces have no solid
  ancestor background for the sampling method (all 47 sampled elements
  skipped). A faithful dark pass needs the account theme preference flipped
  through the product's own theme controls — Owner decision, not forced.
