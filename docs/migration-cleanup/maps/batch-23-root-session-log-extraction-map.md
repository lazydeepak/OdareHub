# Batch 23 Root Session-Log Extraction Map

Status: executed. Batches 23a-23d were completed 2026-12-12: the full session
history of `AGENTS.md` (304 blocks, 7,453 lines) is archived, and the root
`AGENT-COMPLIANCE-CHECKLIST.md` log is archived with a pointer stub left in
place. No file has been moved or renamed, and nothing was deleted.

Authority: `docs/CURRENT.md` (Documentation Rules), `docs/BACKLOG.md`
(Documentation Backlog item 1),
`docs/architecture/archive/audits/markdown-freshness-authority-audit.md` (Bucket 9), and the
reviewed companion map
`docs/migration-cleanup/maps/batch-22-markdown-freshness-map.md`.

This map is required before any edit because the extraction changes startup
authority. It authorizes nothing on its own.

---

## 1. Inventory

| File | Lines | History blocks | Nature |
|---|---|---|---|
| `AGENTS.md` | 7,964 | 304 `## Session Summary` blocks | Rules file carrying append-only history |
| `AGENT-COMPLIANCE-CHECKLIST.md` | 10,116 | 397 `##` blocks | Misnamed second session log |
| `docs/architecture/AGENT-COMPLIANCE-CHECKLIST.md` | 40 | 0 | Unrelated blank template, name collision |

`AGENTS.md` is about **94% history**: 7,453 of 7,964 lines sit inside session
blocks, leaving roughly 511 lines of actual rules across 19 rule sections.

---

## 2. Structural Findings

### 2.1 History is interleaved, not appended at the end

| Zone | Lines | Content |
|---|---|---|
| Head | 1-1,279 | Session blocks only (94 blocks) |
| Middle | 1,280-3,929 | 19 rule sections **with 69 session blocks interleaved between them** |
| Tail | 3,930-7,964 | Session blocks only (141 blocks) |

The first session block is at **line 6**, so a new agent reads history before
reaching `## Start Here` at line 1,280. A simple head/tail cut would leave 69
blocks embedded in the rules and is therefore not sufficient.

### 2.2 Anchor references into `AGENTS.md`

`docs/worker-operating-guide.md` links to three rule headings:

- `../AGENTS.md#start-here` (line 24)
- `../AGENTS.md#deployment-readiness-and-architecture-checkup-gates-mandatory` (line 101)
- `../AGENTS.md#completion-requirement` (line 102)

Those headings and their slugs must remain in `AGENTS.md`.

### 2.3 Gate and build references

- No architecture gate asserts on root `AGENTS.md` content. Gates reference
  *app-local* `AGENTS.md` files (`apps/*/AGENTS.md`), which are out of scope.
- `AGENT-COMPLIANCE-CHECKLIST.md` appears only inside `grep -Ev` allowlists
  (`check_capability_ownership_boundaries.sh`, `check_resolved_experience_truth.sh`,
  `check_studio_boundary.sh`, `check_studio_enforcement_readiness.sh`,
  `check_surface_contribution_contracts.sh`). Renaming or archiving it would
  require updating those allowlists.
- `.github/cloud/build.sh` line 9 **excludes** `AGENTS.md` from packaging, so
  there is no runtime dependency.

### 2.4 Duplication between the two root logs

- 185 H2 headings are byte-identical across both files.
- 38 of 51 dated sessions in `AGENTS.md` also appear in the checklist
  (13 dates only in `AGENTS.md`, 6 only in the checklist).

Identical headings do **not** prove identical bodies. No automatic dedupe is
proposed; a content diff would be a separate reviewed step.

---

## 3. Proposed Archive Layout

No `docs/history/` exists today, so this creates one folder. That is a
structural decision for the owner.

Recommended (Option A):

```text
docs/history/
  README.md                                  provenance + authority note
  agents-session-log.md                      blocks extracted from AGENTS.md
  compliance-checklist-log.md                root checklist content
```

Alternatives:

- **Option B** - `docs/migration-cleanup/history/`: reuses the existing
  cleanup home, but mixes live startup-log evidence with executed cleanup maps.
- **Option C** - leave both files in place and only stop appending: zero risk,
  but keeps the context cost and the name collision.

Archives are verbatim. No block is merged, reordered, or edited, so nothing can
be lost.

---

## 4. Pointer Plan

After extraction:

- `AGENTS.md` keeps the 19 rule sections in their current order, plus one
  three-line pointer near the top:
  `Session history before 2026-12-12 is archived at docs/history/agents-session-log.md.`
- Root `AGENT-COMPLIANCE-CHECKLIST.md` becomes either a pointer stub or is
  renamed on archive (see 4.1).
- The `/AGENTS.md#...` anchors listed in 2.2 continue to resolve.

### 4.1 Name-collision options

| Option | Action | Trade-off |
|---|---|---|
| A (recommended) | Archive the root log; keep the 40-line template as the only `AGENT-COMPLIANCE-CHECKLIST.md` | Name finally means what it says; allowlists keep working |
| B | Rename the template | Touches `docs/architecture/` for a cosmetic fix |
| C | Rename the root log to `AGENT-SESSION-LOG.md` | Requires updating the 5 gate allowlists |

---

## 5. Staged Execution Order

| Phase | Work | Risk |
|---|---|---|
| 23a | Create `docs/history/` and archive the head (1-1,279) and tail (3,930-7,964): 235 blocks | Low: contiguous cuts | Executed 2026-12-12 |
| 23b | Remove the 69 interleaved blocks from the rules zone, one at a time, keeping rule order | Medium: requires per-block verification | Executed 2026-12-12: contiguous run 24-2165 archived; the standing rule at 2166 preserved |
| 23c | Archive the root checklist; resolve the collision (4.1) | Medium: gate allowlists if renamed | Executed 2026-12-12: log archived, root file reduced to a pointer stub, template untouched |
| 23d | Add pointer stubs and update `docs/CURRENT.md` / `docs/BACKLOG.md` | Low | Executed 2026-12-12 |
| 23d | Add pointer stubs and update `docs/CURRENT.md` / `docs/BACKLOG.md` | Low |

---

## 6. Acceptance Criteria

1. Exact accounting: every removed line appears in an archive file
   (`removed == archived`, checked by line count and `git diff` review).
2. The 511 rule lines are unchanged in content and order.
3. `rg -n '^## Session Summary' AGENTS.md` returns nothing.
4. The three `AGENTS.md#...` anchors still resolve.
5. Architecture gates PASS and `git diff --check` is clean.
6. No file is deleted: the archive is additive, and `git` history keeps the
   originals.

---

## 7. Risks And Mitigations

| Risk | Severity | Mitigation |
|---|---|---|
| A rule is deleted because it sits inside a session block | High | Per-block diff review; rule headings enumerated before and after |
| Startup behavior changes for agents | High | Rules-first layout is the intended improvement; pointer preserves discovery |
| Anchor links break | Medium | Keep rule headings and slugs in place |
| Gate allowlists break on rename | Medium | Option A avoids renaming the checklist |
| Duplicate evidence is archived twice | Low | Accepted: verbatim archives beat lossy dedupe |

---

## 8. Owner Decisions Required

1. Archive location: Option A (`docs/history/`) or B (`docs/migration-cleanup/history/`)?
2. Dedupe identical sessions between the two logs, or archive both verbatim?
3. Name-collision resolution: 4.1 Option A, B, or C?
4. Should the rules be moved to the top of `AGENTS.md` in the same pass?
5. Is the root checklist to be retired permanently, or kept as the live log
   under a new name?

---

## 9. Evidence Commands

```bash
wc -l AGENTS.md AGENT-COMPLIANCE-CHECKLIST.md
grep -c '^## Session Summary' AGENTS.md
awk '/^## Session Summary/ {inb=1; n++} /^## / && !/^## Session Summary/ {inb=0} inb {lines++} END {print n, lines}' AGENTS.md
awk 'NR>=1280 && NR<=3929 && /^## Session Summary/' AGENTS.md | wc -l
comm -12 <(grep '^## ' AGENTS.md | sort) <(grep '^## ' AGENT-COMPLIANCE-CHECKLIST.md | sort) | wc -l
```

No gate, build, or runtime path depends on the history content, but `AGENTS.md`
itself is startup authority, which is why this map exists.
