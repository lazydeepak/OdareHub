<?php

declare(strict_types=1);

namespace Plugins\Ledger;

use App\Core\DB;

final class LedgerMaintenance
{
    private static bool $schemaEnsured = false;

    /**
     * Ensure the product stock ledger table and its source-uniqueness key.
     *
     * Runs at most once per process. ensureUniqSourceIndex() is called
     * directly (not via the additive migration runner) because that runner
     * can record migration 002 as applied without creating the key when
     * duplicate source rows exist; see that helper.
     */
    public static function ensureSchema(): void
    {
        if (self::$schemaEnsured) {
            return;
        }

        DB::query("CREATE TABLE IF NOT EXISTS stock_ledger_entries (
	id INT AUTO_INCREMENT PRIMARY KEY,
	product_id INT NOT NULL,
	location_id INT NULL,
	movement_type ENUM('IN','OUT','ADJUST','PRODUCTION_IN','PRODUCTION_OUT','DISPATCH_OUT') NOT NULL DEFAULT 'ADJUST',
	qty_delta DECIMAL(14,2) NOT NULL DEFAULT 0,
	balance_after DECIMAL(14,2) NOT NULL DEFAULT 0,
	reference_no VARCHAR(120) NULL,
	source_module VARCHAR(80) NULL,
	source_id INT NULL,
	notes TEXT NULL,
	created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
	updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
	UNIQUE KEY uniq_source (source_module, source_id, movement_type),
	KEY idx_stock_ledger_product (product_id),
	KEY idx_stock_ledger_product_location (product_id, location_id),
	KEY idx_stock_ledger_movement (movement_type),
	KEY idx_stock_ledger_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        self::ensureUniqSourceIndex();
        self::ensureLocationSchema();

        self::$schemaEnsured = true;
    }

    /**
     * Additive location foundation (Pass 457 slice 1): org-scoped location
     * master + nullable ledger location. Pre-existing installs gain the
     * column/table here (guarded, idempotent); historical rows keep
     * location_id NULL (the Unlocated legacy bucket) and product-level
     * balances are unchanged.
     */
    private static function ensureLocationSchema(): void
    {
        DB::query("CREATE TABLE IF NOT EXISTS stock_locations (
	id INT AUTO_INCREMENT PRIMARY KEY,
	organization_id INT NOT NULL,
	code VARCHAR(60) NOT NULL,
	name VARCHAR(160) NOT NULL DEFAULT '',
	location_type ENUM('warehouse','zone','bin') NOT NULL DEFAULT 'bin',
	is_active TINYINT(1) NOT NULL DEFAULT 1,
	created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
	updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
	UNIQUE KEY uniq_stock_location_code (organization_id, code),
	KEY idx_stock_locations_org (organization_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        if (DB::fetchOne("SHOW COLUMNS FROM stock_ledger_entries LIKE 'location_id'") === null) {
            $result = DB::query('ALTER TABLE stock_ledger_entries ADD COLUMN location_id INT NULL AFTER product_id');
            if ($result === false) {
                throw new \RuntimeException('Failed to add location_id to stock_ledger_entries: ' . DB::conn()->error);
            }
        }
        $indexes = DB::fetchAll("SHOW INDEX FROM stock_ledger_entries WHERE Key_name = 'idx_stock_ledger_product_location'") ?: [];
        if ($indexes === []) {
            $result = DB::query('ALTER TABLE stock_ledger_entries ADD INDEX idx_stock_ledger_product_location (product_id, location_id)');
            if ($result === false) {
                throw new \RuntimeException('Failed to add stock location index: ' . DB::conn()->error);
            }
        }

        DB::query("CREATE TABLE IF NOT EXISTS stock_transfers (
	id INT AUTO_INCREMENT PRIMARY KEY,
	organization_id INT NOT NULL,
	product_id INT NOT NULL,
	from_location_id INT NULL,
	to_location_id INT NOT NULL,
	qty DECIMAL(14,2) NOT NULL DEFAULT 0,
	status ENUM('draft','posted','cancelled') NOT NULL DEFAULT 'draft',
	reference_no VARCHAR(120) NULL,
	reversal_of_id INT NULL,
	created_by VARCHAR(190) NULL,
	posted_by VARCHAR(190) NULL,
	posted_at DATETIME NULL,
	created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
	updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
	KEY idx_stock_transfers_org (organization_id),
	KEY idx_stock_transfers_product (product_id),
	KEY idx_stock_transfers_status (status),
	KEY idx_stock_transfers_from (from_location_id),
	KEY idx_stock_transfers_to (to_location_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        // Pass 468: reversal documents live in their own additive table so
        // existing stock_transfers column definitions are never altered at
        // runtime (ALTER ... MODIFY would implicitly commit caller
        // transactions and bypass the additive migration runner). The
        // reversals table is nullable-by-design from creation.
        DB::query("CREATE TABLE IF NOT EXISTS stock_transfer_reversals (
	id INT AUTO_INCREMENT PRIMARY KEY,
	transfer_id INT NOT NULL,
	organization_id INT NOT NULL,
	product_id INT NOT NULL,
	from_location_id INT NOT NULL,
	to_location_id INT NULL,
	qty DECIMAL(14,2) NOT NULL DEFAULT 0,
	reference_no VARCHAR(120) NULL,
	created_by VARCHAR(190) NULL,
	posted_by VARCHAR(190) NULL,
	posted_at DATETIME NULL,
	created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
	updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
	UNIQUE KEY uniq_stock_transfer_reversal_transfer (transfer_id),
	KEY idx_stock_transfer_reversals_org (organization_id),
	KEY idx_stock_transfer_reversals_product (product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        // Pass 488: multi-line transfer documents (additive CREATEs only;
        // existing single-product tables/columns are never altered).
        DB::query("CREATE TABLE IF NOT EXISTS stock_transfer_documents (
	id INT AUTO_INCREMENT PRIMARY KEY,
	organization_id INT NOT NULL,
	from_location_id INT NULL,
	to_location_id INT NOT NULL,
	status ENUM('draft','posted','cancelled') NOT NULL DEFAULT 'draft',
	reference_no VARCHAR(120) NULL,
	reversal_of_id INT NULL,
	created_by VARCHAR(190) NULL,
	posted_by VARCHAR(190) NULL,
	posted_at DATETIME NULL,
	created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
	updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
	UNIQUE KEY uniq_stock_transfer_document_reversal (reversal_of_id),
	KEY idx_stock_transfer_documents_org (organization_id),
	KEY idx_stock_transfer_documents_status (status),
	KEY idx_stock_transfer_documents_from (from_location_id),
	KEY idx_stock_transfer_documents_to (to_location_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        DB::query("CREATE TABLE IF NOT EXISTS stock_transfer_document_lines (
	id INT AUTO_INCREMENT PRIMARY KEY,
	document_id INT NOT NULL,
	product_id INT NOT NULL,
	qty DECIMAL(14,2) NOT NULL DEFAULT 0,
	created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
	updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
	UNIQUE KEY uniq_stock_transfer_document_line_product (document_id, product_id),
	KEY idx_stock_transfer_document_lines_document (document_id),
	KEY idx_stock_transfer_document_lines_product (product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        DB::query("CREATE TABLE IF NOT EXISTS stock_counts (
	id INT AUTO_INCREMENT PRIMARY KEY,
	organization_id INT NOT NULL,
	location_id INT NULL,
	is_blind TINYINT(1) NOT NULL DEFAULT 0,
	status ENUM('draft','counting','review','approved','posted','cancelled') NOT NULL DEFAULT 'draft',
	reference_no VARCHAR(120) NULL,
	review_note VARCHAR(500) NULL,
	created_by VARCHAR(190) NULL,
	submitted_by VARCHAR(190) NULL,
	approved_by VARCHAR(190) NULL,
	posted_by VARCHAR(190) NULL,
	posted_at DATETIME NULL,
	created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
	updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
	KEY idx_stock_counts_org (organization_id),
	KEY idx_stock_counts_status (status),
	KEY idx_stock_counts_location (location_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        DB::query("CREATE TABLE IF NOT EXISTS stock_count_lines (
	id INT AUTO_INCREMENT PRIMARY KEY,
	count_id INT NOT NULL,
	product_id INT NOT NULL,
	expected_qty DECIMAL(14,2) NOT NULL DEFAULT 0,
	counted_qty DECIMAL(14,2) NULL,
	snapshot_ledger_max_id INT NOT NULL DEFAULT 0,
	notes TEXT NULL,
	created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
	updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
	UNIQUE KEY uniq_stock_count_line (count_id, product_id),
	KEY idx_stock_count_lines_count (count_id),
	KEY idx_stock_count_lines_product (product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

        // Pass 492: blind-mode column for pre-existing installs (guarded,
        // additive; existing counts default to visible).
        if (DB::fetchOne("SHOW COLUMNS FROM stock_counts LIKE 'is_blind'") === null) {
            $result = DB::query('ALTER TABLE stock_counts ADD COLUMN is_blind TINYINT(1) NOT NULL DEFAULT 0 AFTER location_id');
            if ($result === false) {
                throw new \RuntimeException('Failed to add is_blind to stock_counts: ' . DB::conn()->error);
            }
        }
    }

    /**
     * Per-location balances for one product (Pass 457 slice 1): grouped
     * ledger sums including the NULL-location Unlocated bucket. Their sum
     * always equals the product-level ledger balance.
     *
     * @return array<int,array{location_id:int|null,code:string,name:string,balance:float}>
     */
    public static function balancesByLocation(int $productId): array
    {
        self::ensureSchema();
        if ($productId <= 0) {
            return [];
        }
        $rows = DB::fetchAll(
            "SELECT s.location_id AS location_id, COALESCE(l.code, '') AS code, COALESCE(l.name, '') AS name, SUM(s.qty_delta) AS balance
             FROM stock_ledger_entries s
             LEFT JOIN stock_locations l ON l.id = s.location_id
             WHERE s.product_id = ?
             GROUP BY s.location_id, l.code, l.name
             ORDER BY (s.location_id IS NULL) ASC, l.code ASC",
            [$productId]
        ) ?: [];
        return array_map(static fn (array $row): array => [
            'location_id' => $row['location_id'] === null ? null : (int)$row['location_id'],
            'code' => (string)($row['code'] ?? ''),
            'name' => (string)($row['name'] ?? ''),
            'balance' => round((float)($row['balance'] ?? 0), 2),
        ], $rows);
    }

    /**
     * Decision B normalization (2026-12-28): tables created by migration
     * 001 lack uniq_source, and the additive migration runner classifies
     * the duplicate-data error (1062) as ignorable, so migration 002 can
     * record "applied" without creating the key when duplicates exist.
     * Ensure the key here directly: a duplicate-present ALTER fails
     * loudly (propagates) instead of silently leaving the table
     * unnormalized; after remediation the next ensureSchema applies it.
     */
    private static function ensureUniqSourceIndex(): void
    {
        $rows = DB::fetchAll("SHOW INDEX FROM stock_ledger_entries WHERE Key_name = 'uniq_source'") ?: [];
        if ($rows !== []) {
            return;
        }
        $result = DB::query('ALTER TABLE stock_ledger_entries ADD UNIQUE KEY uniq_source (source_module, source_id, movement_type)');
        if ($result === false) {
            throw new \RuntimeException('Failed to create uniq_source index on stock_ledger_entries: ' . DB::conn()->error);
        }
    }

    /**
     * Whether a dispatch entry represents completed physical execution
     * (the only state live governed posting recognizes): executed
     * dispatch statuses, or legacy completed completion state. Draft,
     * Ready, and Hold entries have posted no stock and must never be
     * rebuild-synced as DISPATCH_OUT (Pass 453).
     *
     * @param array<string,mixed> $entry
     */
    private static function isExecutedDispatchEntry(array $entry): bool
    {
        $status = strtolower(trim((string)($entry['dispatch_status'] ?? '')));
        if (in_array($status, ['dispatched', 'completed', 'delivered', 'closed'], true)) {
            return true;
        }
        return strtolower(trim((string)($entry['completion_status'] ?? ''))) === 'completed';
    }

    /**
     * Rebuild synced ledger entries from production/dispatch/QC/QR sources.
     *
     * With $resetSyncedEntries, synced rows are deleted and rebuilt inside
     * one transaction after locking all products in ascending id order, so
     * synchronized writers either committed before the snapshot or wait
     * (products created after the scan are the documented phantom residual,
     * healed by the next non-reset pass). Without reset, missing source
     * entries are inserted idempotently and balances recalculated. QR rows
     * post through LedgerMutationService; other sources use exists-checks
     * against the uniq_source identity.
     *
     * @return array{production:int,dispatch:int,qc:int,qr:int,deleted:int}
     */
    public static function rebuildFromSources(bool $resetSyncedEntries = false): array
    {
        self::ensureSchema();

        $counts = [
            'production' => 0,
            'dispatch' => 0,
            'qc' => 0,
            'qr' => 0,
            'deleted' => 0,
        ];

        $transactional = $resetSyncedEntries;
        $conn = null;
        if ($transactional) {
            $conn = DB::conn();
            if (!$conn->begin_transaction()) {
                throw new \RuntimeException('Could not begin ledger rebuild transaction.');
            }
        }
        try {
            if ($transactional) {
                // Serialize synchronized writers (they lock the product row
                // inside LedgerMutationService::post) against this rebuild:
                // lock every product in deterministic ascending order BEFORE
                // any delete or source read, so each writer either committed
                // before this snapshot or waits until we commit. Products
                // created after this scan are the documented phantom residual
                // (healed by the next bootstrap reset=false pass).
                DB::fetchAll('SELECT id FROM products ORDER BY id ASC FOR UPDATE');
            }

            if ($resetSyncedEntries) {
                $deleted = DB::query("DELETE FROM stock_ledger_entries WHERE source_module IN ('ProductionEntries', 'DispatchEntries', 'QCEntries', 'QRCode')");
                if ($deleted !== false) {
                    $counts['deleted'] = (int)DB::conn()->affected_rows;
                }
            }

            if (DB::fetchOne("SHOW TABLES LIKE 'production_entries'") !== null) {
                $entries = DB::fetchAll("SELECT id, product_id, good_qty, notes FROM production_entries ORDER BY id ASC");
                foreach ($entries as $entry) {
                    $entryId = (int)($entry['id'] ?? 0);
                    $productId = (int)($entry['product_id'] ?? 0);
                    $goodQty = (float)($entry['good_qty'] ?? 0);
                    if ($entryId <= 0 || $productId <= 0 || $goodQty <= 0) {
                        continue;
                    }
                    $exists = DB::fetchOne('SELECT id FROM stock_ledger_entries WHERE source_module=? AND source_id=? AND movement_type=? LIMIT 1 FOR UPDATE', ['ProductionEntries', $entryId, 'PRODUCTION_IN']);
                    if ($exists) {
                        continue;
                    }
                    DB::query(
                        'INSERT INTO stock_ledger_entries (product_id, movement_type, qty_delta, balance_after, reference_no, source_module, source_id, notes) VALUES (?,?,?,?,?,?,?,?)',
                        [$productId, 'PRODUCTION_IN', $goodQty, 0, 'PE-' . $entryId, 'ProductionEntries', $entryId, (string)($entry['notes'] ?? '')]
                    );
                    $counts['production']++;
                }
            }

            if (DB::fetchOne("SHOW TABLES LIKE 'dispatch_entries'") !== null) {
                $hasCompletionStatus = DB::fetchOne("SHOW COLUMNS FROM dispatch_entries LIKE 'completion_status'") !== null;
                $completionSelect = $hasCompletionStatus ? 'completion_status' : "'' AS completion_status";
                $entries = DB::fetchAll("SELECT id, product_id, dispatchable_qty, remarks, dispatch_status, {$completionSelect} FROM dispatch_entries ORDER BY id ASC");
                foreach ($entries as $entry) {
                    $entryId = (int)($entry['id'] ?? 0);
                    $productId = (int)($entry['product_id'] ?? 0);
                    $dispatchQty = (float)($entry['dispatchable_qty'] ?? 0);
                    if ($entryId <= 0 || $productId <= 0 || $dispatchQty <= 0 || !self::isExecutedDispatchEntry($entry)) {
                        continue;
                    }
                    $exists = DB::fetchOne('SELECT id FROM stock_ledger_entries WHERE source_module=? AND source_id=? AND movement_type=? LIMIT 1 FOR UPDATE', ['DispatchEntries', $entryId, 'DISPATCH_OUT']);
                    if ($exists) {
                        continue;
                    }
                    DB::query(
                        'INSERT INTO stock_ledger_entries (product_id, movement_type, qty_delta, balance_after, reference_no, source_module, source_id, notes) VALUES (?,?,?,?,?,?,?,?)',
                        [$productId, 'DISPATCH_OUT', -abs($dispatchQty), 0, 'DE-' . $entryId, 'DispatchEntries', $entryId, (string)($entry['remarks'] ?? '')]
                    );
                    $counts['dispatch']++;
                }
            }

            if (DB::fetchOne("SHOW TABLES LIKE 'qr_stock_updates'") !== null) {
                $entries = DB::fetchAll("SELECT id, product_id, movement_type, qty, reference_no, notes FROM qr_stock_updates ORDER BY id ASC");
                foreach ($entries as $entry) {
                    $entryId = (int)($entry['id'] ?? 0);
                    $productId = (int)($entry['product_id'] ?? 0);
                    $movementType = (string)($entry['movement_type'] ?? 'ADJUST');
                    $qty = (float)($entry['qty'] ?? 0);
                    if ($entryId <= 0 || $productId <= 0 || $qty <= 0) {
                        continue;
                    }
                    $delta = $movementType === 'OUT' ? -abs($qty) : ($movementType === 'IN' ? abs($qty) : $qty);
                    // QRCode participation via the mutation boundary
                    // (M1 remaining scope): identity replay replaces the
                    // manual exists-check; balances computed in-lock.
                    $qrResult = \Plugins\Ledger\Services\LedgerMutationService::post(
                        $productId,
                        $movementType,
                        $delta,
                        (string)($entry['reference_no'] ?? ''),
                        'QRCode',
                        $entryId,
                        (string)($entry['notes'] ?? ''),
                        null,
                        false,
                        null,
                        null,
                        null,
                        null,
                        null,
                        null,
                        $transactional
                    );
                    if (($qrResult['posted'] ?? false) === true) {
                        $counts['qr']++;
                    }
                }
            }

            if (DB::fetchOne("SHOW TABLES LIKE 'qc_entries'") !== null) {
                $entries = DB::fetchAll("SELECT id, product_id, fail_qty, remarks FROM qc_entries ORDER BY id ASC");
                foreach ($entries as $entry) {
                    $entryId = (int)($entry['id'] ?? 0);
                    $productId = (int)($entry['product_id'] ?? 0);
                    $failQty = (float)($entry['fail_qty'] ?? 0);
                    if ($entryId <= 0 || $productId <= 0 || $failQty <= 0) {
                        continue;
                    }
                    $exists = DB::fetchOne('SELECT id FROM stock_ledger_entries WHERE source_module=? AND source_id=? AND movement_type=? LIMIT 1 FOR UPDATE', ['QCEntries', $entryId, 'PRODUCTION_OUT']);
                    if ($exists) {
                        continue;
                    }
                    DB::query(
                        'INSERT INTO stock_ledger_entries (product_id, movement_type, qty_delta, balance_after, reference_no, source_module, source_id, notes) VALUES (?,?,?,?,?,?,?,?)',
                        [$productId, 'PRODUCTION_OUT', -abs($failQty), 0, 'QC-' . $entryId, 'QCEntries', $entryId, (string)($entry['remarks'] ?? '')]
                    );
                    $counts['qc']++;
                }
            }

            if ($transactional) {
                self::recalculateBalancesInternal();
                if (!$conn->commit()) {
                    throw new \RuntimeException('Could not commit ledger rebuild transaction.');
                }
            } else {
                self::recalculateBalances();
            }
        } catch (\Throwable $e) {
            if ($transactional) {
                try {
                    $conn->rollback();
                } catch (\Throwable) {
                }
            }
            throw $e;
        }

        return $counts;
    }

    /**
     * Recompute every product's balance_after from qty_delta order.
     *
     * Ensures schema first; callers already inside a transaction must use
     * the internal variant to avoid DDL implicit commit.
     */
    public static function recalculateBalances(): void
    {
        self::ensureSchema();

        self::recalculateBalancesInternal();
    }

    /**
     * Balance recomputation without schema DDL: safe inside an open
     * transaction (ensureSchema's CREATE TABLE would implicitly commit).
     */
    private static function recalculateBalancesInternal(): void
    {
        $productRows = DB::fetchAll('SELECT DISTINCT product_id FROM stock_ledger_entries ORDER BY product_id ASC');
        foreach ($productRows as $productRow) {
            $productId = (int)($productRow['product_id'] ?? 0);
            if ($productId <= 0) {
                continue;
            }
            $balance = 0.0;
            $ledgerRows = self::fetchLedgerRowsForRecalc($productId);
            foreach ($ledgerRows as $ledgerRow) {
                $balance += (float)($ledgerRow['qty_delta'] ?? 0);
                if ((int)round($balance * 100) !== (int)round(((float)($ledgerRow['balance_after'] ?? 0)) * 100)) {
                    DB::query('UPDATE stock_ledger_entries SET balance_after=? WHERE id=?', [$balance, (int)$ledgerRow['id']]);
                }
            }
        }
    }

    /**
     * Atomically rebuild one product's synced ledger entries.
     *
     * Deletes and reinserts ProductionEntries/DispatchEntries/QCEntries/
     * QRCode rows for the product under the product-row lock, then
     * recomputes balances; any failure rolls back so synced entries are
     * never left deleted or partial. QR rows post through
     * LedgerMutationService.
     */
    public static function rebuildForProduct(int $productId): void
    {
        self::ensureSchema();

        if ($productId <= 0) {
            return;
        }

        // Atomic per-product rebuild: delete + reinsert + balance
        // recomputation commit or roll back together, so a mid-rebuild
        // failure can never leave synced entries deleted or partial.
        $conn = DB::conn();
        if (!$conn->begin_transaction()) {
            throw new \RuntimeException('Could not begin ledger rebuild transaction.');
        }
        try {
            // Serialize against concurrent stock writers for this product:
            // postEntry() takes the same product-row lock inside its tx.
            DB::fetchOne('SELECT id FROM products WHERE id=? LIMIT 1 FOR UPDATE', [$productId]);

            DB::query(
                "DELETE FROM stock_ledger_entries WHERE product_id=? AND source_module IN ('ProductionEntries', 'DispatchEntries', 'QCEntries', 'QRCode')",
                [$productId]
            );

            if (DB::fetchOne("SHOW TABLES LIKE 'production_entries'") !== null) {
                $entries = DB::fetchAll("SELECT id, good_qty, notes FROM production_entries WHERE product_id=? ORDER BY id ASC", [$productId]);
                foreach ($entries as $entry) {
                    $entryId = (int)($entry['id'] ?? 0);
                    $goodQty = (float)($entry['good_qty'] ?? 0);
                    if ($entryId <= 0 || $goodQty <= 0) {
                        continue;
                    }
                    DB::query(
                        'INSERT INTO stock_ledger_entries (product_id, movement_type, qty_delta, balance_after, reference_no, source_module, source_id, notes) VALUES (?,?,?,?,?,?,?,?)',
                        [$productId, 'PRODUCTION_IN', $goodQty, 0, 'PE-' . $entryId, 'ProductionEntries', $entryId, (string)($entry['notes'] ?? '')]
                    );
                }
            }

            if (DB::fetchOne("SHOW TABLES LIKE 'dispatch_entries'") !== null) {
                $hasCompletionStatus = DB::fetchOne("SHOW COLUMNS FROM dispatch_entries LIKE 'completion_status'") !== null;
                $completionSelect = $hasCompletionStatus ? 'completion_status' : "'' AS completion_status";
                $entries = DB::fetchAll("SELECT id, dispatchable_qty, remarks, dispatch_status, {$completionSelect} FROM dispatch_entries WHERE product_id=? ORDER BY id ASC", [$productId]);
                foreach ($entries as $entry) {
                    $entryId = (int)($entry['id'] ?? 0);
                    $dispatchQty = (float)($entry['dispatchable_qty'] ?? 0);
                    if ($entryId <= 0 || $dispatchQty <= 0 || !self::isExecutedDispatchEntry($entry)) {
                        continue;
                    }
                    DB::query(
                        'INSERT INTO stock_ledger_entries (product_id, movement_type, qty_delta, balance_after, reference_no, source_module, source_id, notes) VALUES (?,?,?,?,?,?,?,?)',
                        [$productId, 'DISPATCH_OUT', -abs($dispatchQty), 0, 'DE-' . $entryId, 'DispatchEntries', $entryId, (string)($entry['remarks'] ?? '')]
                    );
                }
            }

            if (DB::fetchOne("SHOW TABLES LIKE 'qr_stock_updates'") !== null) {
                $entries = DB::fetchAll("SELECT id, movement_type, qty, reference_no, notes FROM qr_stock_updates WHERE product_id=? ORDER BY id ASC", [$productId]);
                foreach ($entries as $entry) {
                    $entryId = (int)($entry['id'] ?? 0);
                    $movementType = (string)($entry['movement_type'] ?? 'ADJUST');
                    $qty = (float)($entry['qty'] ?? 0);
                    if ($entryId <= 0 || $qty == 0.0) {
                        continue;
                    }
                    $delta = $movementType === 'OUT' ? -abs($qty) : ($movementType === 'IN' ? abs($qty) : $qty);
                    \Plugins\Ledger\Services\LedgerMutationService::post(
                        $productId,
                        $movementType,
                        $delta,
                        (string)($entry['reference_no'] ?? ''),
                        'QRCode',
                        $entryId,
                        (string)($entry['notes'] ?? ''),
                        null,
                        false,
                        null,
                        null,
                        null,
                        null,
                        null,
                        null,
                        true
                    );
                }
            }

            if (DB::fetchOne("SHOW TABLES LIKE 'qc_entries'") !== null) {
                $entries = DB::fetchAll("SELECT id, fail_qty, remarks FROM qc_entries WHERE product_id=? ORDER BY id ASC", [$productId]);
                foreach ($entries as $entry) {
                    $entryId = (int)($entry['id'] ?? 0);
                    $failQty = (float)($entry['fail_qty'] ?? 0);
                    if ($entryId <= 0 || $failQty <= 0) {
                        continue;
                    }
                    DB::query(
                        'INSERT INTO stock_ledger_entries (product_id, movement_type, qty_delta, balance_after, reference_no, source_module, source_id, notes) VALUES (?,?,?,?,?,?,?,?)',
                        [$productId, 'PRODUCTION_OUT', -abs($failQty), 0, 'QC-' . $entryId, 'QCEntries', $entryId, (string)($entry['remarks'] ?? '')]
                    );
                }
            }

            self::recalculateBalancesForProductInternal($productId);

            if (!$conn->commit()) {
                throw new \RuntimeException('Could not commit ledger rebuild transaction.');
            }
        } catch (\Throwable $e) {
            try {
                $conn->rollback();
            } catch (\Throwable) {
            }
            throw $e;
        }
    }

    /**
     * Fetch one product's ledger rows for recalculation (see inline rationale).
     *
     * Primary-key NOWAIT reads with snapshot/range union and bounded retry
     * avoid stale snapshots and product-index gap-lock deadlocks; the
     * caller holds the product lock.
     */
    private static function fetchLedgerRowsForRecalc(int $productId): array
    {
        // Current-read fetch without product-index gap locks. Plain reads
        // can use a snapshot established before the caller's product lock
        // was acquired (measured stale/missing rows after a concurrent
        // rebuild), while range locking reads on
        // idx_stock_ledger_product deadlocked cross-product writers
        // (measured: gap locks vs insert intentions). Instead take this
        // product's snapshot ids, then fetch by primary key with NOWAIT
        // + bounded retry: snapshot ids still existing, plus a
        // primary-key range scan from the smallest snapshot id (rows
        // committed after the snapshot have monotonic auto-increment
        // ids above every snapshot id, so the range catches exactly
        // those; a max-id watermark would be contaminated by this
        // transaction's own inserts and hide interleaved rows).
        // Fetches repeat until the id set is stable (union across
        // rounds): a concurrent rebuild committing or recalculating
        // during the first round can transiently hide its row from a
        // locking range read (measured empty reads). Recalculation
        // runs under the product lock, so same-product rows cannot be
        // deleted mid-fetch and the union is safe.
        $snapshotIds = array_map(static fn (array $r): int => (int)$r['id'], DB::fetchAll('SELECT id FROM stock_ledger_entries WHERE product_id=?', [$productId]) ?: []);
        $rangeFloor = $snapshotIds !== [] ? min($snapshotIds) : 0;
        $lastError = new \RuntimeException('Lock wait timeout during balance recalculation.');
        for ($attempt = 0; $attempt < 100; $attempt++) {
            try {
                $byId = [];
                $previousCount = -1;
                for ($round = 0; $round < 3; $round++) {
                    if ($snapshotIds !== []) {
                        $placeholders = implode(',', array_fill(0, count($snapshotIds), '?'));
                        foreach (DB::fetchAll("SELECT id, product_id, qty_delta, balance_after, created_at FROM stock_ledger_entries WHERE id IN ({$placeholders}) ORDER BY id ASC FOR UPDATE NOWAIT", $snapshotIds) ?: [] as $row) {
                            if ((int)($row['product_id'] ?? 0) === $productId) {
                                $byId[(int)$row['id']] = $row;
                            }
                        }
                    }
                    foreach (DB::fetchAll('SELECT id, product_id, qty_delta, balance_after, created_at FROM stock_ledger_entries FORCE INDEX (PRIMARY) WHERE id >= ? AND product_id=? ORDER BY id ASC FOR UPDATE NOWAIT', [$rangeFloor, $productId]) ?: [] as $row) {
                        $byId[(int)$row['id']] = $row;
                    }
                    if (count($byId) === $previousCount) {
                        break;
                    }
                    $previousCount = count($byId);
                    usleep(25000);
                }
                $rows = array_values($byId);
                usort($rows, static fn (array $a, array $b): int => [(string)($a['created_at'] ?? ''), (int)$a['id']] <=> [(string)($b['created_at'] ?? ''), (int)$b['id']]);
                return $rows;
            } catch (\Throwable $e) {
                $message = $e->getMessage();
                if (!str_contains($message, 'NOWAIT')
                    && !str_contains($message, 'could not be acquired immediately')
                    && !str_contains($message, 'Lock wait timeout')
                    && !str_contains($message, 'Deadlock found')) {
                    throw $e;
                }
                $lastError = $e;
                usleep(50000);
            }
        }
        throw $lastError;
    }

    /**
     * Recompute one product's balance_after values (ensures schema first).
     *
     * Transactional rebuild paths use the internal variant directly to
     * avoid CREATE TABLE implicit commit.
     */
    public static function recalculateBalancesForProduct(int $productId): void
    {
        self::ensureSchema();

        self::recalculateBalancesForProductInternal($productId);
    }

    /**
     * Balance recomputation without schema DDL: safe inside an open
     * transaction (ensureSchema's CREATE TABLE would implicitly commit).
     */
    private static function recalculateBalancesForProductInternal(int $productId): void
    {
        if ($productId <= 0) {
            return;
        }

        $balance = 0.0;
        $ledgerRows = self::fetchLedgerRowsForRecalc($productId);
        foreach ($ledgerRows as $ledgerRow) {
            $balance += (float)($ledgerRow['qty_delta'] ?? 0);
            if ((int)round($balance * 100) !== (int)round(((float)($ledgerRow['balance_after'] ?? 0)) * 100)) {
                DB::query('UPDATE stock_ledger_entries SET balance_after=? WHERE id=?', [$balance, (int)$ledgerRow['id']]);
            }
        }
    }
}
