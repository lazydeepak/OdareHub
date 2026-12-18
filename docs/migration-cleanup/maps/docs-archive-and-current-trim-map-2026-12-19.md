# Docs Archive & `docs/CURRENT.md` Trim Migration Map

**Date:** 2026-12-19  
**Status:** Proposed migration map (read-only planning artifact; no files moved or deleted yet)  
**Scope:** `docs/architecture/` (258 `.md` files), `docs/CURRENT.md` (394 lines), and `engineering/_template/`

## 1. Safety Constraints

- No historical docs are moved or deleted until this map is reviewed and approved.
- Core (`/app`) and `storage/manual-rehearsal-test-*` snapshots are excluded.
- Files pinned by architecture gates (such as `docs/architecture/registry-read-boundary-gate-update-plan.md`) must remain at their current paths unless the owning gate scripts are updated in the same change set.
- Before removing or renaming any file, re-check relative links and `scripts/architecture/` references.

## 2. `docs/architecture/` Proposed Grouping (258 files)

| Current group / pattern | Count | Recommended destination | Notes |
| --- | ---: | --- | --- |
| Contracts, policies, and charter (`*contract*`, `*policy*`, `*charter*`, `*spec*`, `*matrix*`) | 47 | Keep in `docs/architecture/` | Canonical cross-owner law and active boundary contracts. |
| `ipm/` subfolder | 47 | Keep `docs/architecture/ipm/` (or archive completed pre-`IPM-040` closeouts into `docs/architecture/ipm/archive/`) | Active Manufacturing/IPM design and closeout history. |
| `oh-auto1-*` | 34 | `docs/architecture/archive/oh-auto1/` | Completed release/update foundation and early operator workstreams (through `OH-AUTO1-097`). |
| `oh-auto2-*` | 17 | `docs/architecture/archive/oh-auto2/` (keep active registry links in `docs/active/oh-auto2-assignment-registry.md` updated) | Completed/superseded `OH-AUTO2-*` audits and acceptance records. |
| `oh-auto3-*` | 6 | `docs/architecture/archive/oh-auto3/` | Completed/historical SBAIO containment records. |
| `oh-auto4-*` | 10 | `docs/architecture/archive/oh-auto4/` | Historical cross-owner readiness reconciliations. |
| `oh-other-*` | 10 | Review individually | Keep active operational reconciliations (`oh-ops-*`); archive completed closeouts. |
| Audits, checkpoints, verifications, reconciliations, closeouts | 33 | `docs/architecture/archive/audits/` | Point-in-time validation evidence; preserve verbatim without rewriting. |
| Plans, proposals, roadmaps, designs | 20 | Keep active plans in `docs/architecture/`; move executed/superseded plans to `docs/architecture/archive/plans/` | Check gate-pinned paths first (e.g. `registry-read-boundary-gate-update-plan.md`). |
| Other | 34 | Review individually during execution batch | Classify as canonical contract vs historical evidence before moving. |

## 3. `docs/CURRENT.md` Trim Plan (394 lines → ~120 lines)

Current section layout:

| Line range | Section | Action |
| --- | --- | --- |
| `L5–L206` | `## Current State` | Keep a concise 15–25 line summary of the active baseline (2026-12-12 repo state, active Manufacturing/IPM/Hospitality/Shell boundaries, and links). Move the long completed `IPM-025` through `IPM-044` narratives to `docs/history/current-state-milestones-2026-12.md` (or `engineering/Manufacturing/work.md`). |
| `L207–L249` | `## Active Focus` | Keep current active focus and link completed `OH-AUTO1-*` execution history to `docs/architecture/archive/oh-auto1/`. |
| `L250–L331` | `## Next Product Focus` | Move completed `OH-AUTO1-095` through `OH-AUTO2-113` milestone logs into `docs/history/current-state-milestones-2026-12.md` and keep only the active/next executable milestone plus roadmap bullets. |
| `L332–L345` | `## Deferred Product Work` | Keep verbatim. |
| `L346–L370` | `## Context Routing` | Keep verbatim (update archive links after any move). |
| `L371–L387` | `## Documentation Rules` | Keep verbatim. |
| `L388–L394` | `## Working Safety` | Keep verbatim. |

## 4. `engineering/_template/` — Archived (Preserved)

`engineering/_template/` (4 stub files, 0 Markdown links pointing to it) was moved via `git mv` to `docs/history/engineering-template-legacy/` instead of being deleted, leaving `engineering/_templates/` as the sole active template directory.

The **13 exact code/protocol references** to `_template` remain untouched and valid because they reject or exclude `_template` as a reserved legacy name:

- `platform/Security/EngineeringWorkspaceContentContract.php:118` (`$legacyName = '_template';`)
- `platform/Engineering/EngineeringWorkspaceAgentProtocol.md:212` (`engineering/_template`)
- 6 test/probe files under `platform/Engineering/tests/` and `apps/Studio/tests/` that explicitly test rejecting or excluding `_template`.

## 5. Execution Order (When Approved)

1. Run `bash scripts/architecture/run_architecture_gates.sh` to capture a baseline pass.
2. Create `docs/architecture/archive/` subfolders and move **Batch 1** (`oh-auto1-*`, `oh-auto2-*`, `oh-auto3-*`, `oh-auto4-*`) with `git mv`.
3. Update inbound relative links in `docs/CURRENT.md`, `docs/active/`, and `docs/architecture/`.
4. Extract historical milestone narratives from `docs/CURRENT.md` into `docs/history/current-state-milestones-2026-12.md` and trim `docs/CURRENT.md`.
5. Re-run broken-link check, `git diff --check`, and `bash scripts/architecture/run_architecture_gates.sh`.
