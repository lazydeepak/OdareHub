# Beacon Progress Format v1 Adoption — OdareHub (2026-12-25)

Documentation correction adopting Relay Beacon progress format v1
(`docs/progress.yaml`, generated `docs/CURRENT.md`) in OdareHub, following
the Bot pilot (Bot `DDD-DEC-05` + `docs/progress-format.md`). Native
OdareHub documentation is pointed to by `.relay-beacon/manifest.yaml`, not
moved or duplicated.

## Seed inventory

- Milestones (3): `OH-AUTO1-FOUNDATION` (technically_accepted),
  `OH-SHELL-SURFACE` (active), `OH-IPM-LIFECYCLE` (active).
- Jobs (45): from native `docs/BACKLOG.md` cross-domain queue (delivered
  items → `technically_accepted`, decision-gated → `proposed` with Owner
  blockers, deferred → `deferred`), Product Roadmap bullets (short-term
  re-verified against native CURRENT 2026-12-25 where stated; mid/long-term
  → `proposed`), CURRENT open items (IPM attestation `blocked`, operator
  token-grant decision, dark-mode/small-viewport audit, KPI unification),
  and every live brief in `docs/active/` (21 files + README index;
  CURRENT-referenced briefs → `active`, owner-hold release-condition brief
  → `technically_accepted`, rest → `proposed` pending re-verify on touch).
- Every job: Owner acceptance `pending` (0 fully accepted at adoption);
  legacy-verification grandfathered (`legacy_unmeasured`) until touched.
- Native `docs/CURRENT.md` archived verbatim at
  `docs/history/native-current-2026-12-25.md`; generated CURRENT replaces
  the working file (same path, links intact).
- Tooling: `scripts/progress_tool.py` (check/generate; requires PyYAML).
  Conversation archive seeded empty (`.relay-beacon/conversations/`,
  bodies gitignored).

## Verification

| Criterion | Measure | Actual |
|---|---|---|
| Register valid | `python3 scripts/progress_tool.py check` | `check-progress: ok` |
| Generated view fresh | tool `check` (CURRENT vs register) | fresh after generate |
| Counts | register census | 45 jobs: 5 technically_accepted, 2 active, 1 blocked, 1 deferred, 36 proposed; 3 milestones |

## Known gaps (tracked, not hidden)

- Brief-derived jobs carry heuristic statuses from filenames/CURRENT
  references; each brief must be re-verified when touched.
- Most jobs have `milestone: null` until assigned on touch.
- Roadmap short-term items may be partially delivered; flagged
  `stale_review` where status was not re-verified at seed time.
- Runtime enforcement (host prompting/promotion, conversation recording)
  is Beacon product work; this adoption is documentation + validation only.

## Post-adoption reconciliation (2026-12-25, dev stopped by Owner)

Parallel OdareHub work after adoption (`eeb2748d` F26 localization,
`01efc6e1` register evidence update) already exercised the format
correctly: `OH-LEADER-WORKSPACE-USABILITY-01` moved proposed → active with
descriptive title/objective, real `verify_commands`, evidence appended to
its brief, and `docs/CURRENT.md` regenerated. Counts at that point:
45 jobs (5 technically_accepted, 3 active, 1 blocked, 1 deferred,
35 proposed). This addendum assigns that job to milestone
`OH-SHELL-SURFACE` (it was seeded with `milestone: null`). Owner stopped
OdareHub development later on 2026-12-25; the worktree's untracked files
(.DS_Store files, a `.php.backup`, untracked `oh-auto3-*` architecture
docs, `document/`, a PDF) and the modified runtime log were left
untouched by this documentation update.

## Drive dev-export import (2026-12-25, later same day)

The Owner supplied the full Google Drive `dev` export
(`dev-20261225T055129Z-1-001.zip`), which contains Planner-maintained
OdareHub planning/instructions/knowledge records beyond the repo-native
seed sources. Imported here:

- Archived verbatim (Markdown) under
  `docs/history/drive-planning-2026-12-25/` (40 files) plus 4 docx
  documents converted to Markdown text (formatting/media not preserved).
  These are frozen evidence; the register governs current state.
- Live records added to `docs/progress.yaml` (45 → 51 jobs, 3 → 4
  milestones): `OH-MFG-INVENTORY-MUTATION-01` (blocked, Owner M1
  approval), `OH-MFG-DISPATCH-EXECUTE-01` (blocked NO-GO, depends on it),
  `OH-MFG-DISPATCH-RELEASE-01` (technically_accepted source),
  milestone `OH-LEADER-PLANNING-WORKSPACES` with `OH-LP-P0-ACCEPTANCE`
  and `OH-LP-M2-INTEGRITY-CORRECTION` (claimed) and
  `OH-LP-R10-R12-REQUIREMENTS` (proposed).
- ~86 additional historical IDs referenced in Drive narratives
  (OH-ARCH-*, OH-AUTO1/2/4 sub-items, etc.) are preserved in the archived
  files only; they are completed/superseded evidence, not forward jobs.
- Verification: `python3 scripts/progress_tool.py check` ok after
  regeneration; CURRENT.md regenerated from the updated register.


## Owner register (2026-12-25, later)

Created `docs/governance/owner-register/` (schema `relay-owner-register-entry/v1`, Bot pattern) with 24 entries imported from the archived Drive DECISION_REGISTER — only records that record an Owner decision/approval/direction (proposals, challenges, and pending-decision records were excluded and remain only in the archive). Live link: `OH-MFG-POSTING-AUTHORITY-01` now references its approval entry and its decision blocker was removed (see register). Validation: `scripts/progress_tool.py check` includes owner-register structure/scope/cross-reference checks.
