# Schema/history reconciliation design (Pass 476, read-only)

Target: `odarehub_demo` @127.0.0.1:3306. No writes made. Sources: `inventory-pre.json`,
`schema-inspect-475.json`, `schema-columns-475.json`, `schema-extras-476.json`,
migration files in `apps/Manufacturing/modules/Ledger/migrations/`.

## Migration-by-migration evidence

Records today: **zero** `manufacturing.ledger` rows in `core_app_migrations`
(17 unrelated records total). Object existence is never treated as proof of
historical execution — the live schema was created by `ensureSchema()` first-touch
on the served app, and Pass 473's statements merely no-oped.

| Mig | Exact effects | Live state (verified read-only) | Verdict |
|---|---|---|---|
| 001 | CREATE `stock_ledger_entries` (11 cols; idx product/movement/created) | Table present with all 001 columns + indexes, plus `location_id` (003) and `uniq_source` (002) as superset | Equivalent-or-superset present; history missing |
| 002 | ADD UNIQUE `uniq_source (source_module, source_id, movement_type)` | Index present, exact column order/unique verified | Equivalent present; history missing |
| 003 | CREATE `stock_locations`; ADD `location_id`; ADD INDEX product/location | Table semantically identical; column `int NULL`; index present | Verified equivalent; history missing |
| 004 | CREATE `stock_transfers` with `to_location_id INT NOT NULL` | Table present, all columns/indexes match **except** `to_location_id` live `INT NULL` | **Mismatched (1 column)**; history missing |
| 005 | CREATE `stock_counts` + `stock_count_lines` | Both present, semantically identical | Verified equivalent; history missing |
| 006 | (was) ALTER `stock_transfers MODIFY to_location_id INT NULL` | File never committed (`git log --all` empty), absent from dir; never applied persistently (disposable probe only, Pass 467 iteration) | Intentionally absent; numbering gap documented; **no history row should ever be created** |
| 007 | CREATE `stock_transfer_reversals` (nullable `to_location_id` by design) | Present, semantically identical, unique transfer guard present | Verified equivalent; history missing |

Replay-safety basis (not inference from existence): statement forms are
`CREATE TABLE IF NOT EXISTS` (no-op) and 003's duplicate ADD COLUMN (1060) /
ADD INDEX (1061), both ignorable in `AppSchemaSyncService`; the Pass 473
(unauthorized) execution observed exactly these no-ops with zero errors and
zero data change, and disposable suites execute 001–005/007 on fresh DBs routinely.
004's replay would no-op and **leave the nullable deviation in place**.

## Nullable `to_location_id` compatibility

Compatible with current contracts; divergence is defense-in-depth only:

- Sole writer of `stock_transfers` is `StockTransferService::createDraft`
  (grep-verified single INSERT site), which requires destination > 0 (named).
- `post()`/`reversePosted()` read original destination as `(int)` and validate
  via `assertUsableLocation` / `assertReversalUsableLocation`; forward rows are
  non-NULL by construction. Reversal IN-to-NULL lives in
  `stock_transfer_reversals.to_location_id` (nullable by design), untouched.
- Transfers list uses LEFT JOIN (NULL-safe); rebuild/reconcile never read this
  table for balances (ledger entries are source of truth).
- Residual risk: DB constraint alone would permit a future buggy writer to
  insert NULL destinations; today no such writer exists.

## Governed reconciliation plan (disposable copy first)

- **D0 — Verified restoration rehearsal (disposable only, no authorization needed):**
  on a suite-style privileged disposable MySQL (root socket on a staged instance,
  as `run_business_integrity_regression.sh` uses), CREATE DATABASE, import the
  Pass 473 backup, verify: 124 tables; ledger 30 rows and per-product sums
  sha256 `20c3b199…` equals `inventory-pre.json`; spot SHOW CREATE matches;
  routines/triggers/views/events = 0/0/0/0 as on source. Closes the restore gap.
- **D1 — Rehearse history reconciliation on the copy:** insert `core_app_migrations`
  rows for 001, 002, 003, 004, 005, 007 only (app_key `manufacturing.ledger`,
  version `1.0.0`, sha256 checksums from git files, status `applied`,
  applied_at = rehearsal time — recorded in evidence as *reconciled-verified*,
  not executed-at-that-time). 004 recorded with the nullable deviation
  explicitly accepted/documented. No 006 row. Verify counts/sums unchanged;
  rehearse rollback (delete the six rows) and re-verify zero records.
- **D2 — Persistent execution (only after explicit authorization):** fresh
  verified backup → repeat D1 inserts on `odarehub_demo` → verify records/checksums
  and unchanged counts/sums/NULL rows → record rollback reference.
  Rollback of D2 = restore backup (preferred) or delete the six inserted rows;
  either rollback action itself needs authorization.
- **Schema changes proposed: none** in the recommended option. Optional
  alternative (tighten `to_location_id` to NOT NULL) requires ALTER MODIFY —
  non-additive, runner-blocked, zero rows affected — rejected: no functional
  gain given the sole validated writer; would need its own explicit method
  authorization if ever pursued.

## Backup limitation and verified restoration requirements

Pass 473 backup limits: (1) restore-to-temp-DB test denied for the app user
(ERROR 1044; privileges scoped to `odarehub_demo.*`); (2) routines/triggers
excluded from the dump (app user lacks RELOAD; first attempt failed ERROR 1227,
lock-free retry succeeded). Read-only check now shows source has **0 routines,
0 triggers, 0 views, 0 events**, so exclusion lost nothing for this database.
A verified restoration requires: privileged disposable instance → CREATE DATABASE
→ import dump → compare table count (124), key row counts, ledger sums sha256,
and spot SHOW CREATE vs `schema-inspect-475.json`. Future dumps should be taken
privileged with `--routines --triggers` to stay complete by construction.

## Smallest repair decision requiring authorization

One decision, after D0/D1 rehearsal passes: **authorize inserting history
records for 001, 002, 003, 004, 005, 007 only on `odarehub_demo` (checksums
from git, version 1.0.0), accepting the documented `to_location_id` nullable
deviation, with no schema definition changes and no other writes; rollback =
restore the pre-reconciliation backup or delete those six rows (separate
authorization to execute rollback).** Until then: no replay, no backfill, no
history deletion, no rollout retry, no approval re-request.
