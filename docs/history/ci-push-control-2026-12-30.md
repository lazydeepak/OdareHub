# CI push control — 2026-12-30

Owner decision (2026-12-30, mirroring Bot `BOT-CI-PUSH-CONTROL-01`):
apply run controls to this repository's Cloud workflow too
("Other repo pani hai"). OdareHub is public (standard runners
unmetered), so the driver is wall-clock/queue waste, not minutes:
back-to-back pushes queued duplicate full validate runs (observed
runs #1104/#1105 both in progress), and every docs-only push paid a
full validate (fresh composer install, full PHP lint, PHPStan,
PHPUnit, ShellCheck, layout, readiness, payload build + upload).

## Change (`.github/workflows/cloud.yml`)

- Push trigger gains `paths-ignore: ['**.md', 'docs/**']` — docs-only
  pushes skip CI; mixed code+docs pushes and all pull_requests still
  validate.
- Workflow-level concurrency `cloud-validate-${{ github.ref }}` with
  `cancel-in-progress` for push/pull_request only — superseded
  validate runs cancel instead of queueing. Manual dispatch/deploy
  runs are never cancelled by this group (deploy job keeps its own
  no-cancel group).
- Manual dispatch gains a `scope` choice (`quick` default `full`):
  quick skips PHPStan, ShellCheck, layout, deployment readiness,
  payload build and artifact upload, keeping locked-dependency
  validation, PHP lint and PHPUnit. The skip condition is
  `!(inputs.scope == 'quick' && !inputs.deploy)`, so `deploy=true`
  always runs the full gate and builds the payload the deploy job
  downloads. Push/PR runs are unaffected (always full).

## Evidence

- YAML parses; trigger/condition structure inspected post-edit.
- Hosted verification: push run for this commit (mixed
  workflow+docs, full validate) and a manual quick dispatch parse
  probe (dispatch API rejects invalid workflows with 422 before
  queueing, as demonstrated on Bot run #1039) — results recorded in
  the commit following this note if they differ from expectation.

No gate was removed from push/PR paths; the deploy path is
byte-identical in behavior.

## Pass 480 verification (2026-12-30, DEV Worker evidence handoff)

Local inspection of `.github/workflows/cloud.yml` on `main` (`5fb65c6a`) plus hosted run history (read-only; no runs dispatched):

- YAML parses; push `paths-ignore: ['**.md', 'docs/**']` on `main` only; PR has no paths-ignore (always validates); workflow concurrency `cloud-validate-${{ github.ref }}` with `cancel-in-progress` only for push/PR; deploy job keeps its own no-cancel group. Manual inputs: `deploy` boolean + `scope` choice (default `full`).
- Gate-skip condition on PHPStan/ShellCheck/layout/readiness/payload/upload is `!(inputs.scope == 'quick' && !inputs.deploy)`: with `deploy=true` the inner conjunction is false, so every gated step runs and the payload the deploy job downloads is built — `deploy=true` cannot skip required gates. Locked-dependency validation, PHP lint, and PHPUnit are unconditional (quick scope retains exactly those). Push/PR runs have empty inputs, so all gated steps run (full validation preserved).
- Hosted evidence: push run for `51a762a` (this change) **success** (full validate); manual dispatch run same SHA **success** with PHPStan/ShellCheck/layout/readiness/payload/upload **skipped** and lint+unit successful (quick, deploy=false probe behaved as designed; deploy job skipped). Superseded-run cancellation observed hosted: back-to-back evidence pushes `75362b3b`/`3277acd6` cancelled, next push `c949cc11` success. Pure docs-only pushes (`0ba1a957`, `5fb65c6a`: .md/docs/** only) produced **no runs**, confirming paths-ignore; pushes containing evidence JSON/PHP under `engineering/` still trigger (pattern-based, expected).
- Limitation: no hosted `deploy=true` run exists (dispatching one would deploy — not done, correctly). Deploy safety rests on condition inspection above plus the unchanged deploy job; hosted full-validate success on push covers the gated steps themselves.

Status remains **claimed**; Planner technical acceptance and Owner acceptance pending. No defect demonstrated; workflow unchanged in this pass.

## Review correction (independent audit, 2026-12-30)

P1 found: the workflow concurrency group was shared by push and
manual dispatch on refs/heads/main. GitHub replaces a group's
pending run whenever a new run arrives regardless of
cancel-in-progress, and a running manual deploy could be cancelled
by an incoming push — the deploy job's own group cannot prevent
workflow-level cancellation. Fixed by including github.event_name
in the group (cloud-validate-<event>-<ref>), isolating manual
dispatch runs from push/PR cancellation. Hosted validate runs
before the fix were unaffected (no dispatch overlapped).
