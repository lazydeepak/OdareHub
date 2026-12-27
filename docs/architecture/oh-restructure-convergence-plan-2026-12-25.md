# OdareHub Restructure Convergence Plan — 2026-12-25

Status: Plan v1 (this document). Owner-authorized for planning only
(2026-12-25, "ok go on" after tooling/restructure audit). **No phase below
is authorized for execution by this document** — each phase needs its own
job record and, where marked, explicit Owner/Core approval. Nothing is
fully accepted until the Owner accepts it.

Job: `OH-ARCH-PLAN-01` · Milestone: `OH-ARCH-RESTRUCTURE` (see
`docs/progress.yaml`).

## 1. Decision summary

**No wholesale/big-bang restructure. Yes to phased convergence**
(strangler): the target architecture already exists in Charter v1
(`docs/architecture/ODAREHUB-OS-ARCHITECTURE-CHARTER-V1.md` — Core →
Shell+Platform → Apps → Modules, Studio as governed worker, System Tools
as governed maintenance). The task is convergence of the current tree to
that target, one gated slice at a time. A big-bang move is rejected: it
would invalidate the 100 architecture gates written against current
paths, freeze features, and collide with Dev's active Manufacturing
M3/M4 lane.

Per AGENTS.md Charter rule, every phase below states: architecture law
broken → owner layer responsible → why it is not sample-app polish →
validation that proves the fix.

## 2. Current-state inventory (measured 2026-12-25)

| Area | Measured size |
|---|---|
| `app/` (Core + AppManager + locales + navigation) | 130 PHP files |
| `apps/` total | 1,768 PHP files |
| — `apps/Manufacturing` (reference app) | 662 PHP / 118,061 lines |
| — `apps/Studio` (governed editor) | 466 PHP / 146,250 lines |
| — `apps/Shell` (wrapper house) | 173 PHP / 38,546 lines |
| — `apps/Platform` (system app) | 110 PHP / 19,820 lines |
| — `apps/SBAIO` / `Hospitality` / `Procurement` | 186 / 64 / 57 PHP |
| — `apps/Parties`, `apps/Shared` | 3 PHP; 1 PHP + manifest/migrations/routes stub |
| — `apps/Generated` (studio-generated apps in runtime tree) | 46 PHP / 91 tracked files |
| `platform/` (`Platform\` PSR-4 library) | 93 PHP |
| `plugins/` (ACL 8, AdminTools 31, Audit 2, Base 71, Bus 2) | 114 PHP / 32,989 lines in Base alone |
| `shared/` | 8 PHP |
| `scripts/` | 197 files; 100 `check_*.sh` architecture gates |
| Tests | 271 `*Tests*` PHP files; 594 `probe_*.php` scripts (excl. vendor) |
| `vendor/` | **4,545 tracked files** (CI already deletes + reinstalls it) |
| PHPStan | level 5, baseline 883 messages / 5,301 lines |
| Deptrac | `deptrac.yaml` starter only — not in `require-dev`, not in CI |

Largest files (convergence hotspots): `plugins/Base/Services/UserDashboardAssignmentService.php`
(7,000 lines), `app/Locale/{en,ne,ja}.php` (~7,000 each),
`apps/Studio/Services/GuiStudioService.php` (6,127),
`plugins/Base/Controllers/RoleDashboardsController.php` (3,655),
`app/Core/SidebarBuilder.php` (1,781, frozen legacy, still referenced
from `public/index.php`, `app/Navigation/*`, Shell/SBAIO/AdminTools).

Documentation discrepancies found:

- AGENTS.md lists `apps/Shell/Services/ShellCompositionService` as frozen
  legacy, but no such file exists (only reference is AGENTS.md itself) —
  deleted or renamed; Phase 0 must record which.
  **Resolved 2026-12-27 (documentation-only):** `git log --all
  --full-history` shows the class never existed in repository history;
  no code references it (sole code-adjacent hit is the migration-debt
  gate's detection-pattern string, retained intentionally). The
  AGENTS.md frozen-list entry is removed; dated historical docs retain
  the name as history. No application behavior implicated.
- 6 of 8 engineering workspaces (`Shell`, `Platform`, `Plugin`,
  `Procurement`, `SBAIO`, `Manufacturing`) still have template
  `overview.md` files; `Hospitality`/`Studio` overviews are short stubs.
  Owner maps cannot be verified against workspace docs today.

## 3. Target owner map

| Owner layer | Canonical home | Owns | Must not own | Current violation / debt |
|---|---|---|---|---|
| Core | `app/` (`App\Core\`) | Bootstrap, routing/registry/auth/migration primitives, base contracts | Shell chrome, governance, Studio, business logic/routes/CSS | Frozen `SidebarBuilder` (Shell chrome) still live in Core; composition leftovers |
| Shell | `apps/Shell/` | Generic wrapper chrome, `/u/*` + `/admin/*` + `/displays/*` composition, `ResolvedExperience` consumption | Business capability semantics, ACL decisions | Frozen `AdminSurfaceComposer`; legacy menu rendering still present |
| Platform (library) | `platform/` (`Platform\`) | Governance primitives: health, security, style, labels, recovery, updates, search | Business apps, Shell chrome | Name collision with `apps/Platform` invites duplicate-truth drift (see decision D2) |
| Platform (system app) | `apps/Platform/` | Governance UI/services as an installable system app consuming `platform/` | Business-domain logic of other apps | Shares the "Platform" name; `/ops/*` legacy bridges live here and in Base |
| Apps (business) | `apps/{Manufacturing,SBAIO,Hospitality,Procurement,Parties}/` | App/module capability catalogs, routes, widgets, permissions required | Platform law, Shell chrome, Studio runtime | None structural — reference apps; **not** restructured for their own sake (Charter §3) |
| Shared foundation | `shared/` + `apps/Shared/` stub | Cross-app foundation contracts only | App business logic | Stub app (1 PHP) vs library split is unclear — clarify, don't grow both |
| Studio | `apps/Studio/` only | Governed authoring: analyze/edit/diff/preview/apply, drafts, provenance | Runtime truth, permissions, business capabilities | Legacy GUI bridges still in `plugins/Base/Views/ops/design_studio*.php` + Platform ops routes |
| Plugins | `plugins/{ACL,AdminTools,Audit,Bus,Base}/` | Cross-cutting extension mechanisms, lifecycle hooks | Governance/business ownership | `Base` (71 PHP, 33k lines) hosts user/dashboard governance — Platform/Shell work in a plugin |
| System Tools | per-owner `scripts/system/`, `scripts/architecture/` | Governed maintenance/validation/repair (read-only gates today) | Bypassing governance, mutating runtime state | Capability exists as scripts, not a box — acceptable; keep read-only |
| Generated output | *outside* runtime app tree (decision D3) | Studio-generated sample apps as fixtures/test inputs | Runtime discovery as production apps | `apps/Generated/` (91 tracked files) inside the app tree; referenced by Studio services |

Decisions required from Owner before Phase 1 (record in this file):

- **D1 — `plugins/Base` end-state:** shrink-to-bridge then retire, or keep
  as permanent extension host with governance extracted? (Plan assumes
  extract-and-shrink.)
- **D2 — Platform naming:** keep `platform/` library + `apps/Platform`
  app with documented distinction, or rename one? (Plan assumes document
  first; rename only if Deptrac/reporting shows real duplication.)
- **D3 — `apps/Generated` home:** fixtures under `tests/` vs `tools/` —
  Studio references must be repointed either way.
- **D4 — Locale monoliths:** split `app/Locale/*.php` by domain is
  Core-touching; defer unless a loader/merge change is approved.

## 4. Laws broken → owner → proof (summary)

1. *Core is primitives only* (Charter §2) — frozen Shell chrome in Core.
   Owner: Shell (replacement) + Core (deletion approval). Not sample
   polish: it is the Core/Shell boundary. Proof: caller grep = 0,
   Shell parity probes, `check_core_lock_scope.sh` green.
2. *Apps own business logic; plugins extend* — governance in `Base`.
   Owner: Platform. Proof: Deptrac report, Admin/User-Control probes.
3. *No hidden duplicate source of truth* (Charter §2.10) — ACL layout
   fields vs `ResolvedExperience`; `/me` alias vs `/admin/{user}`;
   Studio bridges vs `apps/Studio`; Platform×2 naming. Owner: Shell +
   Platform per case. Proof: migration-debt gate stays green while
   primary links/usages go to zero.
4. *Studio edits, does not own runtime truth* — legacy Base design-studio
   views. Owner: Studio. Proof: `check_studio_boundary.sh`.
5. *CSS follows view ownership / repo hygiene* — tracked `vendor/`,
   generated apps in runtime tree. Owner: System Tools. Proof: fresh
   `composer install`, layout gate, build-payload check.

## 5. Phased ledger (strangler — each phase gate-green before the next)

| Phase | Scope | Owner | Core? | Validation / exit criteria | Blocked by |
|---|---|---|---|---|---|
| P0 Plan & freeze | This plan; decisions D1–D4; fix ShellCompositionService record; fill owner-map gaps in engineering overviews | Worker/Planner | NO | `progress_tool.py check` ok; Owner accepts plan | — (this job) |
| P1 Hygiene | Untrack `vendor/` (CI already reinstalls); relocate `apps/Generated` per D3; move/remove root `test_db_conn*.php` after ref grep; probe inventory index (no moves yet) | System Tools | NO | Fresh clone-less `composer install`; layout + readiness gates; `.github/cloud/build.sh` payload verified | D3 |
| P2 Deptrac enforce | Add `deptrac/deptrac` require-dev; report-only run; baseline legacy couplings (Core→`Plugins\Base`); wire report-only into readiness, then blocking for *new* deps | System Tools | NO | `vendor/bin/deptrac analyse` exits per baseline; no new violations | P1 |
| P3 Base extraction | Slice `UserDashboardAssignmentService` (7,000) + `RoleDashboardsController` (3,655) to Platform/Shell owners behind bridges, small slices | Platform + Shell | NO | Existing Shell/Base probes, PHPStan no-new-baseline, readiness green per slice | D1, P2 baseline |
| P4 Studio bridges retire | Remove `plugins/Base` design-studio views + Platform ops bridges after zero-primary-link proof | Studio | NO | `check_studio_boundary.sh`, migration-debt gate | P3 (Base stability) |
| P5 Experience convergence | Retire ACL transitional layout fields as runtime truth; `ResolvedExperience` sole pipeline | Shell + Platform (ACL) | NO* | Resolved-experience truth gate, parity probes, Effective Preview checks | Owner operator-token decision (`OH-LEADER-WORKSPACE-USABILITY-01`) |
| P6 Core diet | Delete/extract frozen `SidebarBuilder` + leftovers; optional locale split per D4 | Shell produces proof, **Core approval required** | **YES — explicit approval per slice** | Caller grep = 0, parity probes, core-lock gate with approval recorded | P5, Owner Core approval |
| P7 Probe consolidation | Migrate high-value probes to PHPUnit suites gradually; delete duplicates; keep disposable-DB harness | System Tools | NO | Suite counts before/after; CI `composer test` green | P1 inventory |

Non-goals: schema changes, Manufacturing/SBAIO functional restructuring,
any phase executed without its own job record. Dev's M3/M4 lane files
are untouched by every phase above.

## 6. Verification packet (this plan job)

Measures re-run at authoring time (2026-12-25):

- `python3 scripts/progress_tool.py check` → `check-progress: ok`
  (re-run after register edit; see job `verify_commands`).
- Inventory counts in §2 reproduced by `find`/`wc`/`git ls-files`
  commands recorded in the job conversation; vendor = 4,545 tracked
  files, gates = 100 `check_*.sh`, probes = 594 (excl. vendor).
- Scope proof: `git diff --name-only` for this change limited to this
  plan, `docs/progress.yaml`, generated `docs/CURRENT.md`.
- Not run: architecture gates / PHPStan / PHPUnit — docs-only change,
  no code touched; readiness gate is the host's re-run if desired.

## 7. Compliance checklist (AGENT-COMPLIANCE-CHECKLIST)

- Core touched? **NO** (plan + register only; P6 needs future approval)
- AGENTS.md followed? **YES** (Charter mapping §4, Beacon register)
- Routing under `/apps/{app}`? N/A — no routes changed
- Hardcoded UI removed? N/A — no UI changed
- Server-side auth enforced? N/A — no behavior changed
- Orphan code removed? NO — none removed; candidates ledgered in §5
- Risks: P1 vendor untrack must re-verify cloud build payload; P3 Base
  slices touch admin/user flows (probe before each slice); P5 waits on
  Owner token decision; `apps/Generated` relocation must repoint Studio
  service references (§3, D3).

## 8. Review-eligibility inspection (2026-12-27, Planner assignment 02a00ca5)

Read-only verification against current tree (baseline de6c9291):

| Criterion | Classification | Evidence |
|---|---|---|
| C1 owner map vs top-level dirs | Evidenced, requires judgment | §3 ten owner rows cover Core/Shell/Platform×2/Apps/Shared/Studio/Plugins/System Tools/Generated. Residual top-level dirs not owner-mapped: audit, bin, docs, engineering, etc, packages, public, resources, storage, tests, tools, vendor, work. Ruling needed: in-scope source dirs vs out-of-scope (docs/engineering/storage/vendor/public plausibly excluded; audit/packages/tools/tests/bin/etc need explicit disposition). |
| C2 phased ledger P0-P7 fields | Measured and satisfied | §5: 8/8 phases carry owner, Core flag, validation/exit, blocker. |
| C3 quantified inventory | Measured at authoring; drift noted | Re-run 2026-12-27: vendor tracked 4,545 (exact), app/ 130 PHP (exact), apps/ 1,769 (was 1,768), check_*.sh 104 (was 100), probe_*.php 646 (was 594). Drift is subsequent published work (qualification probes/gates), orders of magnitude unchanged; no material assumption invalidated. |
| C4 register validates + CURRENT lists job | Measured and satisfied | progress_tool check ok (re-run this round); OH-ARCH-PLAN-01 present in docs/CURRENT.md. |
| C5 zero code change | Measured and satisfied | Commit 8ab8358f touches only this plan, docs/progress.yaml, generated docs/CURRENT.md. |

Job contract: objective/scope per register (read-only plan, no code
moves; scope_out P1-P7 execution, Core changes, M3/M4 lane files,
schema). Authorization: Owner instruction 2026-12-25 "ok go on" for
planning+registration only. Lifecycle: claimed; technical pending
(auto_on_verify); Owner pending. Dependencies: P5 waits on Owner
operator-token decision; D1-D4 (Base end-state, Platform naming,
Generated home, locale split) undecided with no decision records;
P0 exit criteria in §5 ("Owner accepts plan") not yet met.

Assumption revalidation: ShellCompositionService still absent
(P0 record-fix outstanding); deptrac.yaml starter only, absent from
composer.json; SidebarBuilder still referenced from public/index.php;
engineering overviews still template-length — plan assumptions hold.

Relevance (review dimensions, not criteria): ownership boundaries §3-4;
cross-module dependencies §4 law 2 + P2 Deptrac baseline; large-file
decomposition §2 hotspots + P3; file/folder organization §3/P1;
documentation/indexing §2 discrepancies + P0 overview fill; enforcement
§5 gates per phase + P7 probe consolidation planning.

Eligibility verdict: ELIGIBLE for one bounded technical review of
this plan document (C2-C5 measured; C1 residual-dir ruling is itself
a review outcome). Review does NOT authorize P1-P7 execution, D1-D4
decisions, or Owner acceptance. Smallest outstanding evidence if
review is deferred: C1 residual-directory disposition addendum.

## 9. Bounded technical review evidence (2026-12-27, Planner assignment 9cbecdfb)

### 9.1 Residual top-level directory classification (C1 clarification)

Original §3 ten rows map the named owner layers. Residual directories
classified by inspection 2026-12-27 (no new owners invented, no moves
proposed):

| Directory | Purpose (evidence) | App architecture? | Classification | Plan effect |
|---|---|---|---|---|
| `audit/` (15 files) | Dated theme/CSS audit reports (2026-06-05 series, decomposition 2026-09-19) | No (historical evidence) | Historical material | None |
| `bin/` (1 file) | `operator-realtime-server` launcher for optional WS process | Supporting runtime entry point | Supporting infrastructure | None (realtime deferred on its own track) |
| `docs/` | Architecture/active/history/backlog docs; `CURRENT.md` generated | No | Supporting documentation | Hosts this plan |
| `engineering/` | Per-owner workspace docs (mostly template stubs) | Governance process, not runtime | Supporting documentation | P0 already flags template overviews |
| `etc/` (2 files) | systemd/supervisor unit templates | Deployment only | Supporting infrastructure | None |
| `packages/` (7 files) | Install/export/import/release lifecycle dirs + `AGENTS.md` (generic lifecycle, no business logic) | Lifecycle mechanism runtime state (temp/installed/exports/uploaded = generated state) | Generated/runtime state under a documented contract | None beyond hygiene |
| `public/` | Web root (`index.php`, assets, views); `public/assets/apps` is generated delivery output | Entry point + generated output | Generated output | P1 payload verification touches |
| `resources/themes` (31) | Theme CSS resources consumed by style chain (gate-covered) | Supporting assets | Supporting infrastructure | None |
| `storage/` | `db_config.php` secrets, logs, appstudio runtime state | Never source | Excluded runtime state | None |
| `tests/` (57) | PHPUnit integration tests + `probes/` population | Verification infrastructure | Supporting infrastructure | P7 probe consolidation touches population |
| `tools/` (20) | Dev utilities (module health, db reset, dev-router, mail diagnostics) | Developer tooling; boundary with `scripts/system` unresolved | Supporting infrastructure (ownership overlap noted, not resolved here) | None proposed |
| `vendor/` (4,545 tracked) | Composer dependencies, tracked despite CI reinstall | No | Generated content | P1 untrack target |
| `work/` (1 dir) | `shared-parties-foundation` docs/contracts singleton | No runtime role found | Historical material | None |

C1 scope preservation: the original criterion covers named application
layers; this table is a coverage clarification, not a retroactive
expansion. Intentional exclusions above are now explicit.

### 9.2 Phased ledger excerpts (from §5, condensed)

| Phase | Objective | Change boundary | Prerequisites | Exit criteria | Verification | Authorization |
|---|---|---|---|---|---|---|
| P0 Plan & freeze | This plan; D1-D4; fix ShellCompositionService record; fill overview gaps | Docs only | — | progress check ok; Owner accepts plan | Register validation | Owner instruction (recorded) |
| P1 Hygiene | Untrack vendor; relocate Generated per D3; probe index | Repo hygiene files only | D3 | Fresh composer install; layout+readiness green; cloud payload verified | Gates + build payload | Separate job; no Core |
| P2 Deptrac enforce | AST dependency rules report-only -> baseline -> block new | Tooling config + baseline file | P1 | Deptrac exits per baseline; zero new violations | Deptrac analyse in readiness | Separate job; no Core |
| P3 Base extraction | Slice UDAS + RoleDashboardsController behind bridges | plugins/Base -> Platform/Shell slices | D1, P2 baseline | Existing probes green per slice; PHPStan no-new-baseline | Shell/Base probe suites | Separate job per slice |
| P4 Studio bridges retire | Remove Base design-studio views + Platform ops bridges | Legacy bridge surfaces | P3 stability, zero-primary-link proof | Studio-boundary + migration-debt gates green | Gates | Separate job |
| P5 Experience convergence | ResolvedExperience sole pipeline; retire ACL layout truth | Shell/Platform composition | Owner operator-token decision | Resolved-experience truth gate + parity probes | Gates + Effective Preview | Separate job |
| P6 Core diet | Delete/extract SidebarBuilder + leftovers; locale split if D4 | Core `app/` (only Core phase) | P5 + explicit Core approval per slice | Caller grep = 0; parity probes; core-lock gate w/ recorded approval | Gates + probes | EXPLICIT Owner/Core approval per slice |
| P7 Probe consolidation | Migrate high-value probes to PHPUnit gradually | Test infrastructure | P1 inventory | Suite counts before/after; CI composer test green | CI suite | Separate job |

Sequencing note for review: each phase is independently gate-verifiable
and reversibly scoped; P3 is the risk concentrator (governance code
with 38 referencing files), hence its bridge+slice design and P2
baseline prerequisite. P6 is deliberately last and approval-fenced.

### 9.3 Decisions D1-D4 (exact, from §3)

- D1 `plugins/Base` end-state: shrink-to-bridge-then-retire (plan
  assumption) vs keep as permanent extension host with governance
  extracted. Affects P3 (shape), P4.
- D2 Platform naming: keep `platform/` + `apps/Platform` documented
  (assumption) vs rename one. Affects no phase structurally; P2 only
  if duplication is measured.
- D3 `apps/Generated` home: `tests/` fixtures vs `tools/`; Studio
  references repointed either way. Blocks P1.
- D4 Locale monoliths: split by domain (Core-touching loader change)
  vs defer. Affects P6 optional scope only.
None are settled by this review; D1/D3 are Planner/Owner decisions
before their phases, D2/D4 deferrable.

### 9.4 Architecture enforcement — current state

Existing gates: 104 `check_*.sh` (100 in scripts/architecture, 3
system, 1 dev); aggregate runner `run_architecture_gates.sh` carries
an explicit expected-vs-actual script inventory (~96 entries) and
enforces completeness. Gates are read-only source-pattern/boundary
contracts (core-lock diff scope, operator confinement, display
readonly, studio boundary, CSS ownership, resolved-experience truth,
migration-debt diff-focus, capability ownership, layout, CTE safety,
etc.) with a coverage index. They do NOT enforce general namespace
dependency direction or runtime behavior.
Deptrac: `deptrac.yaml` already defines 6 layers + ruleset over
app/apps/platform/shared/plugins (Charter v1 direction), but the
binary is not in require-dev/CI and no gate invokes it — enforcement
today is zero; the file is a drafted ruleset, not a starter stub.
Duplication: Deptrac (AST class dependencies) overlaps gate intent
only for class-direction rules; gates additionally cover CSS, routes,
generated output and diff-scope rules Deptrac cannot express.
Recommendation stands: Deptrac report-only (P2), baseline committed
in-tree (legacy couplings enumerated, e.g. Core -> Plugins\Base per
deptrac.yaml header), block only NEW violations — mirroring the
existing diff-focused migration-debt gate. Exceptions remain visible
as committed baseline entries (phpstan-baseline.neon is the existing
precedent, 5,301 lines); ratchet discipline (baseline may only
shrink per phase exit) should be explicit in the P2 job record to
prevent permanent-baseline drift.

### 9.5 Large-file hotspots — prioritization basis

Length alone is not the criterion; measured coupling/churn/responsibility:

| File | LOC | Referencing files | Commits since 2026-10-01 | Assessment |
|---|---|---|---|---|
| UserDashboardAssignmentService | 7,000 | 38 | 1 | Highest coupling; mixes context resolution, scope, visibility, assignment admin (Platform governance inside a plugin — law 2). Defect surface proven live (visibility misreads during qualification). P3 first slice. |
| GuiStudioService | 6,127 | 23 | 9 | Highest churn of code hotspots; legacy GUI surface tied to P4 bridge retirement. |
| Locale en/ne/ja | ~7,100 ea | loader-wide | 10 | Data monoliths, low responsibility-mixing; D4 defer stands. |
| RoleDashboardsController | 3,655 | 12 | 2 | Rendering/admin surface coupled to UDAS contexts; slice with P3. |
| SidebarBuilder | 1,781 | 8 | 0 | Frozen legacy in Core; zero churn lowers urgency; P6 last with explicit approval. |

Selection basis: responsibility mixing (UDAS) > churn x legacy surface
(GuiStudio) > approval-fenced deletion (SidebarBuilder). Testability:
UDAS/RoleDashboards have extensive existing probe coverage (Shell/Base
suites referenced in P3 exit criteria); GuiStudio guarded by studio
boundary gates.
