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
