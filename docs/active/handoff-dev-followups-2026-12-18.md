# Handoff to Dev — Follow-up Jobs

**Date:** 2026-12-18
**From:** Master Worker
**Status:** Item #1 complete & pushed (`a337ac67`); Manufacturing ledger fix also complete & pushed (`204e1cc7`); remaining items are Owner-gated HOLDs or environment notes.

## How to pick this up

Open the Dev session in this repository and follow `docs/active/planner-worker-partnership-flow.md`.
Each item below states its current evidence and acceptance criteria.

## 1. Procurement organization-migration probe (COMPLETE)

- **Current state:** FIXED and pushed (`a337ac67` — `fix(procurement): select r.organization_id in ownedOperatorRequests subquery`).
- **Verification:** `PHP_BIN=/Applications/ServBay/bin/php OH_TEST_ONLY=procurement-organization-migration bash scripts/testing/run_business_integrity_regression.sh` passed **43/43 assertions** (`SUITE PASS procurement-organization-migration duration=4s cleanup=true installed_service_preserved=true`; `REGRESSION RESULTS suites=7 failed=0`).
- **Follow-on completed:** Manufacturing ledger replace-mode bug fixed and pushed (`204e1cc7` — `probe_ledger_mutation_service.php`: **19 passed, 0 failed**).

## 2. Authenticated-runtime UI verification (Owner-gated HOLD)

- **Record:** `docs/active/owner-hold-authenticated-runtime-verification.md`
- **Blocked on:** a completed setup installation with DB credentials plus a first admin account, or a disposable configured environment from the Owner.
- **When unblocked:** run the same live DOM contrast audit and 375/320 px responsive checks used for the setup surface against `/admin`, `/u/*`, `/apps/*`, `/ops/*`.
- **Do not** mark this complete without a live rendered audit.

## 3. Remaining owner CSS (low value, Owner said leave unchanged)

- Only documented `!important` guards (print, sr-only, hidden utilities, inline overrides), data-driven inline widths, and shadow/alpha effect literals remain.
- The Owner explicitly said to leave the shadow and alpha-effect literals unchanged.
- Do not "fix" these without a new Owner decision.

## 4. Local development server (environment, not repo)

- The PHP built-in server is running: `php -S 127.0.0.1:8080 -t public public/router.php` (PID 41804, cwd `/Users/lazydeepak/dev/OdareHub`).
- It serves `http://local.odarehub.com:8080/` and is the only working local entry point right now.
- ServBay nginx cannot bind 443 because Tailscale Serve owns it. Do not stop Tailscale serve without the Owner's decision; see the earlier discussion.
- If the server is no longer needed, stop PID 41804. Do not kill the installed MySQL service.

## Recorded HOLDs to preserve

- Authenticated-runtime UI qualification (Owner-dependent).
- SBAIO personnel authorization D-01–D-04 (separate Owner decision family).
