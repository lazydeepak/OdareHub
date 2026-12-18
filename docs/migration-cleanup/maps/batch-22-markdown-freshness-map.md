# Batch 22 Markdown Freshness Map

Status: executed. Batches 22a-22d were completed 2026-12-12: 15 in-place status
headers, the `docs/CURRENT.md` corrections, the root session-log extraction
(batch 23), and the placeholder/guide refreshes. No file has been moved,
renamed, deleted, or archived as a result of this map.

Authority: `docs/architecture/archive/audits/markdown-freshness-authority-audit.md`
(classification rulebook), `docs/CURRENT.md` (Documentation Rules), and
`docs/BACKLOG.md` (Documentation Backlog item 4).

Scope: re-verify the rulebook against the repository as of 2026-12-12 and
propose per-file actions. This map is the review artifact required before any
archive or marking pass; it does not authorize the pass itself.

---

## 1. Why This Is A Re-Verification

The rulebook is dated 2026-08-23. The repository has changed substantially
since then, so its inventory and several of its candidate judgements were
re-checked rather than trusted.

| Measure | Audit (2026-08-23) | Now (2026-12-12) | Drift |
|---|---|---|---|
| Project-owned markdown (audit scope) | ~550 | 714 | +164 |
| `docs/architecture/` | 107 | 245 | +138 |
| `engineering/**` | 202 | 207 | +5 |
| `docs/migration-cleanup/` | 54 | 54 | 0 |
| `docs/runtime/` | 27 | 27 | 0 |
| `audit/` | 10 | 15 (10 root + 5 nested 2026-09-19) | +5 |
| `apps/**` | 69 | 69 | 0 |
| `docs/active/` | 2 briefs | 13 files | +11 |
| Root `AGENTS.md` | 5,982 lines / 168 session blocks | 7,964 lines / 304 session blocks | +1,982 / +136 |
| Root `AGENT-COMPLIANCE-CHECKLIST.md` | 4,857 lines | 10,116 lines / 397 blocks | +5,259 |

Counts are reproducible with:

```bash
find . -name '*.md' -not -path './.git/*' -not -path './vendor/*' \
  -not -path './storage/*' -not -path './node_modules/*' -not -path './public/assets/*' | wc -l
```

Two methodology notes:

- Commit author dates are trustworthy here: 406 commits span 39 distinct days
  from 2026-09-06 to 2026-12-12. The audit's August date predates the earliest
  commit in this history, which is itself a reason to re-verify rather than
  assume.
- A `2026-09-13` metadata reconciliation already ran after the audit. Five files
  now carry `> Status:` headers, so four of the audit's Bucket 7 candidates are
  already marked and need no further action.

---

## 2. Bucket Summary And Actions

| Bucket | Audit intent | Re-verified state | Action in this batch |
|---|---|---|---|
| 1 Startup authority | Keep authoritative | `docs/CURRENT.md` has confirmed stale content; `ARCHITECTURE.md` still says "IPM ERP" | 22b: fix confirmed factual defects only |
| 2 Active task context | Highest freshness priority | 13 files in `docs/active/`; Hospitality briefs still present and current per `CURRENT.md` | None; retirement remains an owner decision |
| 3 Architecture contracts | Keep as authority | 245 files, 102/198 top-level use `Status:`, 0 use `> Status:` | None; header convention is opportunistic-on-touch |
| 4 Owner workspace state | Keep | 207 files | None |
| 5 Discussion notes | Keep, add graduation note on touch | 4 files | None |
| 6 Historical evidence | Keep permanently | Includes the `ipm` records and `audit/` | None |
| 7 Superseded/stale candidates | Review before archive | 21 candidates: 4 already marked, 15 safe to mark in place, 1 needs refresh, 1 stays semi-active | 22a: mark in place only |
| 8 Placeholder scaffolding | Keep, refresh on touch | ~40 READMEs | 22d: opportunistic only |
| 9 Duplicate/session-log | Extract into archive | Both root logs grew sharply | 22c: requires its own reviewed map |
| 10 Ignored docs | None | `vendor/`, `storage/`, `.github/` tooling | None |

---

## 3. Bucket 7 Candidate Review

Legend for "Gate refs": number of files under `scripts/` or `apps/*/Tests` that
reference the document path. Verified with a literal path grep, not a basename
grep (the audit's own basename method would have matched every `README.md`).

| # | Document | State / evidence | Gate refs | Proposed action |
|---|---|---|---|---|
| 1 | `docs/access-control-view-architecture.md` | Already marked superseded by experience-composition plan (2026-09-13) | 0 | None |
| 2 | `docs/unified-operational-landing-strategy.md` | Already marked superseded | 0 | None |
| 3 | `docs/API-DEPRECATION-POLICY.md` | Already marked superseded by `ROUTING-STANDARD.md` | 0 | None |
| 4 | `apps/Shell/DesignSystem/README.md` | Already marked factually outdated | 0 | None |
| 5 | `apps/Shell/DesignSystem/Contracts/shell-overlay-implementation-roadmap.md` | Header says "Implementation complete" (overlay program closed 2026-07-13) | 0 | Mark: implemented, retained as evidence |
| 6 | `docs/sbaio-workbook-to-suite-migration-plan.md` | One-time migration input; still names a local path `/Users/lazydeepak/Downloads/SBAIO.xlsm` | 0 | Mark: historical migration input |
| 7 | `docs/phase3-core-app-plugin-contract-hardening.md` | Old phase plan, no status header | 0 | Mark: executed phase plan |
| 8 | `docs/phase6-3-platform-assignment-interface-plan.md` | Old phase plan, no status header | 0 | Mark: executed phase plan |
| 9 | `docs/phase6-5-contract-decomposition-design.md` | Old phase design, no status header | 0 | Mark: executed phase plan |
| 10 | `docs/manufacturing-phase2-route-normalization.md` | Old phase plan, no status header | 0 | Mark: executed phase plan |
| 11 | `docs/architecture/registry-read-boundary-gate-update-plan.md` | Plan executed: gate assertions present | 1 (gate) | Mark in place; never move |
| 12 | `docs/architecture/resolved-style-consumer-reader-injection-plan.md` | Plan executed: `RSC-C001`–`C005` in `platform/Style/ResolvedStyleConsumer.php` | 2 (gates) | Mark in place; never move |
| 13 | `docs/architecture/resolved-style-consumer-registry-read-planning.md` | Planning chain executed | 1 (gate) | Mark in place; never move |
| 14 | `docs/runtime/STUDIO-CSS-EXTRACTION-PLAN.md` | "Planning only"; studio CSS implementation report says complete | 0 | Mark: planning artifact |
| 15 | `docs/runtime/STUDIO-JS-EXTRACTION-CHECKPOINT.md` | Docs-only checkpoint | 0 | Mark: checkpoint |
| 16 | `docs/runtime/STUDIO-GUI-STUDIO-EXTRACTION-PLAN.md` | Extraction plan | 0 | Mark: planning artifact |
| 17 | `docs/runtime/STUDIO-GUI-STUDIO-EXTRACTION-CHECKPOINT.md` | Checkpoint | 0 | Mark: checkpoint |
| 18 | `docs/runtime/STUDIO-TOOL-SEPARATION-PLAN.md` | "Planning only" | 0 | Mark: planning artifact |
| 19 | `docs/multilanguage-change-guide.md` | Still prescribes `app/Locale/{en,ja,ne}.php` as source of truth; canonical contract is `{OwnerRoot}/Resources/lang/{locale}.php` (124 owner locale files now) | 0 | Refresh in place; do not archive |
| 20 | `docs/operator-realtime-deployment.md` | Realtime service exists (`OperatorRealtimeService`, smoke script) | 0 | Keep as semi-active reference |
| 21 | `docs/operator-layer-phase8-realtime-updates.md` | Header says "In Planning", but realtime implementation exists | 0 | Mark: historical plan, implemented |

Net: 15 to mark, 1 to refresh, 1 to keep, 4 already done.

Marking means prepending a single `> Status:` line in the established style:

```text
> Status: <state> (freshness review 2026-12-12; no content rewritten; retained as historical evidence).
```

No body text is edited, no file is moved, and no file is deleted.

---

## 4. Bucket 1 Correctness Defects (`docs/CURRENT.md`)

Confirmed against source, not against the audit's summary:

| Line | Problem | Evidence | Proposed action |
|---|---|---|---|
| 70 | "IPM-034 is complete on branch `ipm`" | Consolidation left `main` as the only branch; the statement now reads as current delivery state | Fix in 22b (factual correction, history preserved in wording) |
| 12 | Presents `/me` as the main work surface | `AGENTS.md` defines `/me` as a legacy alias of `/admin/{username}` | Review: rewrite to canonical `/admin/{username}` |
| (none) | No repository/branch topology baseline | One branch, one worktree, stashes preserved | Add in 22b only if the owner approves the wording |
| (none) | Zero mentions of `PROC-006`, `OH-AUTO3`, `OH-AUTO4` | `grep -c` returns 0 for each | Review: needs owner-authored summaries, not audit guesses |

Line 70 is a factual error, so it is corrected in this batch. The other three
require judgement about what current-state content to add, so they stay
proposed.

---

## 5. Bucket 3 And Bucket 9 Findings

### 5.1 `docs/architecture/` composition

- 245 files: 198 top-level, 46 under `ipm/`, 1 under `audit/`.
- 96 filenames carry a date; 24 of the `ipm/` files do.
- Status convention is split: 102 of 198 top-level files use a `Status:` block,
  none use the `> Status:` quoted form used elsewhere in `docs/`.
- No file is archived by this map. The `ipm/` dated records are frozen
  historical evidence and are explicitly protected.

### 5.2 Session logs (Bucket 9)

The duplication problem grew, it did not shrink:

| File | Lines | Session blocks | Nature |
|---|---|---|---|
| `AGENTS.md` | 7,964 | 304 | Rules file carrying append-only history |
| `AGENT-COMPLIANCE-CHECKLIST.md` | 10,116 | 397 | Misnamed second session log |
| `docs/architecture/AGENT-COMPLIANCE-CHECKLIST.md` | 40 | — | Unrelated blank template, name collision |

Sampled dates (for example 2026-10-15) appear in both root logs, confirming the
duplication rather than mere accumulation. Extracting history is a structural
change to startup authority, so it belongs in its own reviewed map (22c), not
this batch.

---

## 6. Do-Not-Touch List

- `docs/architecture/ipm/*.md` (46 files) and every `Branch: ipm` /
  `origin/ipm` header: dated evidence, frozen by rule.
- `engineering/Manufacturing/work.md` `origin/ipm` parity bullets.
- `docs/architecture/css-token-editor-safety-checkpoint.md`: live mandatory
  safety reading despite the checkpoint name.
- Gate-pinned style-chain docs (#11–#13 above): marking only, never moving.
- `work/shared-parties-foundation/.../canonical-party-contract.md`: the sole
  tracked file under `work/`; referenced by an active brief.
- `docs/architecture/archive/audits/markdown-freshness-authority-audit.md` and
  `docs/architecture/archive/audits/metadata-vocabulary-reconciliation.md`: authority records.

---

## 7. Proposed Batch Split

| Batch | Content | Risk | Needs |
|---|---|---|---|
| 22a | Prepend 15 status headers (marking only) | Low: no gate references, no moves | Executed 2026-12-12 |
| 22b | `docs/CURRENT.md` factual corrections | Low to medium | Executed 2026-12-12 |
| 22c | Extract root session history into one archive | High: touches startup authority | Executed via batch 23 (`docs/history/`) |
| 22d | Refresh factually-wrong placeholder READMEs | Low | Executed 2026-12-12: DesignSystem README, multilanguage guide, migration-cleanup README, hospitality discussion note |

---

## 8. Validation Performed

- Inventory recounted by area; reconciled against the audit (714 in scope).
- Every Bucket 7 candidate re-checked for existence and gate references.
- Gate references resolved by literal path grep across `scripts/` and
  `apps/*/Tests`.
- Already-marked set enumerated (5 files carrying the 2026-09-13 header).
- Commit date range and day count verified before using dates as evidence.
- Root log sizes and session-block counts measured.
- No file moved, renamed, deleted, archived, or edited to produce this map.
