# Pass 473–475 rollout incident evidence (odarehub_demo)

Preserved 2026-12-30 per Planner review Relay 78dcb03e. Read-only evidence only in Pass 475; no DB writes after the Pass 474 rollback.

## Artifacts in this directory

- `inventory-pre.json` — read-only inventory before the (unauthorized-under-clarified-standard) Pass 473 apply.
- `inventory-post.json` — inventory after the apply.
- `inventory-rollback.json` — inventory after the Pass 474 records-only rollback (field-identical to pre).
- `schema-inspect-475.json` — SHOW CREATE TABLE + index/record snapshot (read-only).
- `schema-columns-475.json` — INFORMATION_SCHEMA column dump for the six Ledger tables (read-only).
- `backup-meta.json` — verified backup metadata (path, size, sha256, table counts).
- `rollout_inventory.php`, `rollout_apply.php`, `rollout_schema_inspect.php` — exact scripts used (session-temp originals copied verbatim).
- `apply-log.txt`, `rollback-and-commands.txt` — exact outputs and command lines.

## Backup (not committed, per precedent)

Full mysqldump of `odarehub_demo` taken before the Pass 473 apply (lock-free retry after a FLUSH-TABLES privilege failure on the first attempt; routines/triggers excluded for app-user privilege):

- Path: `/private/var/folders/_w/4wgfpvdd1_55pjmgt2yt99740000gn/T/opencode/rollout-backup-20261230_170225/odarehub_demo_full_20261230_170225.sql`
- Size: 675,252 bytes; sha256 `b4930d52001c202e590714cb214c2534fcec43e67ea0ce4548da8f74c168e7d4`
- 124 CREATE TABLE statements = 124 source tables; completed-dump footer present.
- Restore-to-temp-DB readiness test denied for the app user (ERROR 1044, privileges scoped to `odarehub_demo.*`); readiness = structural verification + privileged-import restore procedure.

## Exact commands (in order)

1. Inventory (pre): `php rollout_inventory.php inventory-pre.json` (SELECT-only; APP_ROOT=/Users/lazydeepak/dev/OdareHub, app DB config).
2. Backup attempt 1 (failed): python3 driving `mysqldump --single-transaction --routines --triggers` → ERROR 1227 FLUSH TABLES privilege.
3. Backup attempt 2 (verified): `mysqldump --no-defaults --host=127.0.0.1 --port=3306 --single-transaction --skip-lock-tables --no-tablespaces --set-gtid-purged=OFF --skip-routines --skip-triggers odarehub_demo` (MYSQL_PWD from storage/db_config.php, never printed).
4. Restore-readiness probe: `CREATE DATABASE odarehub_restore_check_20261230` as app user → ERROR 1044 denied.
5. Apply: `php rollout_apply.php` — per-file `AppSchemaSyncService::runMigrationSql('manufacturing.ledger', name, sql)` + `core_app_migrations` insert for 003/004/005/007 only. Blanket `runMigrations()` deliberately NOT used (001/002 unrecorded, outside authorized set).
6. Inventory (post): `php rollout_inventory.php inventory-post.json`; checksum comparison vs git files (python3).
7. Disposable regression: `OH_TEST_ONLY=ledger-transfer` and `ledger-writer-locking` suites PASS (disposable DBs only).
8. Rollback (Pass 474): PHP `DELETE FROM core_app_migrations WHERE app_key='manufacturing.ledger' AND migration_name=?` for the four names; remaining ledger records verified 0.
9. Inventory (rollback): `php rollout_inventory.php inventory-rollback.json`; field-by-field equality vs pre verified in python3 (all True).
10. Pass 475 read-only: `php rollout_schema_inspect.php schema-inspect-475.json` (SHOW/SELECT only); column dump via `php -r` SELECT from INFORMATION_SCHEMA → `schema-columns-475.json`; semantic comparison in python3.

## Findings (schema vs migration history)

Pre-existing objects before Pass 473 (from `inventory-pre.json` + Pass 475 inspection): `stock_locations`, `stock_transfers`, `stock_counts`, `stock_count_lines`, `stock_transfer_reversals` (all 0 rows, created earlier by `ensureSchema` first-touch), `stock_ledger_entries.location_id` column, `idx_stock_ledger_product_location`, `uniq_source`, products 6 rows, ledger 30 rows all NULL-location.

Semantic column comparison (migration file vs live INFORMATION_SCHEMA; `SHOW CREATE` textual diffs are MySQL normalization only):

- `stock_locations`, `stock_counts`, `stock_count_lines`, `stock_transfer_reversals`: semantically identical to 003/005/007 respectively.
- `stock_transfers`: identical **except** `to_location_id` — live `INT NULL` vs migration 004 `INT NOT NULL` (origin: Pass 467-era `ensureSchema` CREATE used NULL; the table was created on the served app before the Pass 468 revert). No missing/extra columns anywhere. (`id` nullability "diffs" in naive parsing are artifacts — PRIMARY KEY implies NOT NULL.)

Future authorized run safety: 003 (CREATE IF NOT EXISTS no-op; ADD COLUMN duplicate 1060 and ADD INDEX duplicate 1061 are ignorable in `AppSchemaSyncService`), 005 and 007 (CREATE IF NOT EXISTS no-ops on identical objects) are safe to re-run. 004's CREATE IF NOT EXISTS also no-ops, so a future run would record it applied while the live column stays nullable — a schema/history mismatch that persists until separately authorized alignment (ALTER MODIFY is non-additive and runner-blocked).

History mismatches requiring write-authorization (escalated, NOT performed): (1) 001/002 objects exist but are unrecorded, as are 003/004/005/007 objects (now rolled back to unrecorded); recording history is a DB write needing explicit authorization. (2) `stock_transfers.to_location_id` nullability alignment (definition change) needs explicit authorization and a runner-compatible method decision.

Current persistent state: zero `manufacturing.ledger` records in `core_app_migrations`; schema/data exactly as before Pass 473. Rollout remains pending the recorded target-specific Owner authorization sentence (brief Pass 472). No retry, no further DB writes.
