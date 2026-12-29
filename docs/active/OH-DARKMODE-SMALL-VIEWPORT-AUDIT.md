# OH-DARKMODE-SMALL-VIEWPORT-AUDIT — Brief

Status: **Technically accepted by Planner (Relay `a03fb8b6`, 2026-12-29; evidence Pass 420, commit `520f680a`). Owner acceptance remains separate/pending.** Exclusions preserved: admin module pages beyond Hub/Builder, displays/kiosk, operator preferences/account screens, and mutation flows were not audited in this pass; the light-theme body-contrast sampler flag is a documented measurement artifact, not a product defect.

Authority: standing delegation `OWNER-DELEGATION-20261228T172053Z` (verified in `docs/progress.yaml` register). Boundaries: no Core changes, no persistent DB writes (disposable qualification env only), no permission expansion, no new UI framework, fix only reproducible defects in owning shared Shell CSS primitives.

## Scope

Prioritized authenticated Manufacturing surfaces:
- Operator/leader: Production, Machines, QC, Materials, Planning (demand/coverage), Shift Handoff, Work Entry
- Report Hub + Report Builder (navigation + output controls)

Matrix: viewports **375px and 320px**, **light and dark** themes, roles via disposable seeded accounts (planner/leader/operator/QC/technician).

Checks per surface: document overflow (intentionally scrollable tables distinguished from page overflow), clipped controls, table internal scrolling, navigation fit, modal fit, form labels, validation messages, focus visibility, contrast.

## Method

Isolated Playwright Chromium contexts at exact viewports against the staged disposable environment (`scripts/testing/prepare_isolated_source_root.php` + prior browser-qual seed with role accounts), served via PHP built-in server. Measurements recorded per (role, route, viewport, theme): overflow px, clipped primary actions, focus indicator presence, contrast spot-checks.

## Acceptance

- No unintended horizontal document overflow or inaccessible primary actions on tested surfaces
- Dark-mode text/controls/focus readable
- Fixes verified through the actual served asset chain (re-staged or asset-republished env)
- Relevant probes/gates pass; unverified surfaces explicitly listed with reasons

## Results (Pass 420, 2026-12-29)

Method: isolated Playwright Chromium contexts (exact 375/320 viewports, colorScheme + `erp-theme-preference` localStorage for light/dark), staged disposable env (isolated source root + disposable MySQL + browser-qual seed role accounts), PHP built-in server over the staged tree; fixes synced into the staged tree and re-measured through the same served asset chain.

Coverage: 68 operator page-checks (bqoperator dashboard/production/machines/qc/materials/demand/handoff/work-entry, bqplanner demand/coverage/production, bqqc qc, bqleader handoff, bqtech machines, bqassembly production) × {375,320} × {light,dark} — overflow 0, clipped controls 0, fatals 0, focus indicator present on every page, unlabeled controls 0. Admin pass (bqadmin hub + builder ×2×2) after correcting the seed admin email (`admin-bq@example.test`): overflow 0, clipped 0, focus present, unlabeled 0 after fix below. 48 tables scroll inside their wraps intentionally (internal scroll, not page overflow).

Demonstrated defects found and fixed:
1. **Dashboard card overflow at 320px** — `.dashboard-top{width:100%;padding:14px}` without box-sizing made a 326px box in a 320px viewport, clipping the "Assigned work" label (span right edge 323px). Fixed in owning rule (`apps/Shell/styles/shell-surfaces.css`: `box-sizing:border-box;max-width:100%`) plus heading flex-wrap in `shell-operator.css`. Re-measured: span right edge 293px, screenshot fully readable both themes.
2. **Hub table actions off-screen at 375px** — Module column + Actions overflowed the wrap. Fixed in `apps/Shell/Views/reports/hub.php` (report-hub-table class) + `shell-navigation.css` ≤640px rules (Module column hidden, keys wrap, buttons wrap). Screenshot-verified: View/CSV/Open-in-Builder visible at 375px light.
3. **Unlabeled topbar selects** — language/currency/theme overflow selects had sibling labels without `for=` association (3 unlabeled controls on admin pages). Fixed in `public/views/layouts/header.php` with id+for pairs (existing localized labels). Re-measured unlabeled=0.

Not defects: light-theme bodyPad ratio 1.21 in the automated contrast sample is a measurement artifact (body foreground against transparent-to-fallback background); muted text measured 5.2:1 on its real surface and screenshots are readable — no change made. The first admin pass used a wrong seed email and measured the login page; invalidated and re-run corrected (recorded here for honesty).

Unverified: surfaces beyond the scoped matrix (admin module pages beyond hub/builder, displays/kiosk, operator preferences/account screens) were not audited in this pass; modal-specific flows beyond Work Entry form rendering were not exercised with mutations (read-only navigation only, per boundaries).

