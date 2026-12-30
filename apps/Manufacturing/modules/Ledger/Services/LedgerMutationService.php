<?php

declare(strict_types=1);

namespace Plugins\Ledger\Services;

use App\Core\DB;

/**
 * OH-MFG-INVENTORY-MUTATION-01: authoritative stock-ledger mutation.
 *
 * Every mutation serializes on the Product row, computes the balance inside
 * that lock, validates availability inside the lock, and is idempotent by
 * (source_module, source_id, movement_type). No balance is read-modify-written
 * outside the lock.
 *
 * Transaction participation is caller-declared (participateInTransaction):
 * server-side detection is unreliable (@@autocommit stays 1 inside an
 * explicit transaction; innodb_trx is privilege-gated and lazily populated).
 * Only verified transactional callers may pass true — the flag joins their
 * transaction without beginning/committing it. Misuse from an autocommit
 * caller degrades to per-statement commits (writes still apply atomically
 * per statement, but caller rollback cannot undo them); default false
 * keeps independent transaction ownership.
 */
final class LedgerMutationService
{
    /**
     * @param null|callable(float):void $validate Receives the locked balance before the write.
     * @return array{posted:bool,replayed:bool,ledger_id:int,balance_before:float,balance_after:float}
     */
    public static function post(
        int $productId,
        string $movementType,
        float $qtyDelta,
        string $referenceNo,
        string $sourceModule,
        int $sourceId,
        string $notes = '',
        ?callable $validate = null,
        bool $replace = false,
        ?object $connection = null,
        ?callable $locker = null,
        ?callable $ledgerReader = null,
        ?callable $writer = null,
        ?callable $afterWrite = null,
        ?callable $deleter = null,
        bool $participateInTransaction = false,
        ?int $locationId = null,
        ?array $actor = null,
        bool $allowInactiveLocation = false
    ): array {
        // Decision B (2026-12-28): on the real-writer, independent-
        // transaction path, ensure the ledger schema (including the
        // uniq_source key) before writing, so a table left unnormalized
        // by the migration runner's duplicate-swallow cannot silently
        // accumulate duplicates through this service. Injected
        // writer/connection callers (tests) and transaction participants
        // (DDL would implicit-commit the caller's transaction) skip this;
        // participants rely on their entry-point ensures.
        if ($connection === null && $writer === null && !$participateInTransaction) {
            \Plugins\Ledger\LedgerMaintenance::ensureSchema();
        }

        $movementType = strtoupper(trim($movementType));
        $sourceModule = trim($sourceModule);
        if ($productId <= 0 || $movementType === '' || $sourceModule === '' || $sourceId <= 0) {
            throw new \InvalidArgumentException('Product, movement, source module and source identity are required for a ledger mutation.');
        }

        $db = $connection ?? DB::conn();
        $lockProduct = $locker ?? static fn (int $id): bool => is_array(DB::fetchOne('SELECT id FROM products WHERE id=? LIMIT 1 FOR UPDATE', [$id]));
        $readLedger = $ledgerReader ?? static fn (int $id, string $module, int $source, string $movement): array => self::fetchCurrentLedger($id, $module, $source, $movement);
        $writeLedger = $writer ?? static fn (array $row): int => self::insert($row);
        $deleteExisting = $deleter ?? static function (int $id, string $module, int $source, string $movement): void {
            DB::query('DELETE FROM stock_ledger_entries WHERE product_id=? AND source_module=? AND source_id=? AND movement_type=?', [$id, $module, $source, $movement]);
        };

        $transactionOpen = false;
        // Caller-owned transaction participation is EXPLICIT: synchronized
        // writers whose callers already hold a transaction on this
        // connection pass participateInTransaction=true so this mutation
        // joins it instead of beginning/committing its own — beginning a
        // nested transaction would implicitly commit the caller's work.
        // Server-side detection is unreliable here (@@autocommit stays 1
        // inside an explicit transaction; innodb_trx is privilege-gated
        // and lazily populated), so callers declare participation.
        $participating = $participateInTransaction;
        try {
            if (!$participating) {
                if (!$db->begin_transaction()) {
                    throw new \RuntimeException('Could not begin the ledger mutation transaction.');
                }
                $transactionOpen = true;
            }

            if (!$lockProduct($productId)) {
                throw new \RuntimeException('Ledger Product was not found.');
            }

            if ($locationId !== null) {
                self::validateLocation($productId, $locationId, $actor, $allowInactiveLocation);
            }

            $ledger = $readLedger($productId, $sourceModule, $sourceId, $movementType);
            $balance = (float)($ledger['balance'] ?? 0);
            $existing = is_array($ledger['existing'] ?? null) ? $ledger['existing'] : null;
            if (is_array($existing) && !$replace) {
                if (!$participating && !$db->commit()) {
                    throw new \RuntimeException('Could not commit the ledger mutation transaction.');
                }
                $transactionOpen = false;
                return [
                    'posted' => false,
                    'replayed' => true,
                    'ledger_id' => (int)($existing['id'] ?? 0),
                    'balance_before' => $balance,
                    'balance_after' => (float)($existing['balance_after'] ?? $balance),
                ];
            }

            $replacedDelta = ($replace && is_array($existing)) ? (float)($existing['qty_delta'] ?? 0.0) : 0.0;
            $effectiveBalance = round($balance - $replacedDelta, 2);
            if ($validate !== null) {
                $validate($effectiveBalance);
            }
            $balanceAfter = round($effectiveBalance + $qtyDelta, 2);

            if ($replace && is_array($existing)) {
                if ($deleter === null) {
                    // Primary-key delete of the row just read under lock:
                    // record lock only, no product-index range/gap locks.
                    DB::query('DELETE FROM stock_ledger_entries WHERE id=?', [(int)$existing['id']]);
                } else {
                    $deleteExisting($productId, $sourceModule, $sourceId, $movementType);
                }
            }
            $ledgerId = $writeLedger([
                'product_id' => $productId,
                'location_id' => $locationId,
                'movement_type' => $movementType,
                'qty_delta' => $qtyDelta,
                'balance_after' => $balanceAfter,
                'reference_no' => $referenceNo,
                'source_module' => $sourceModule,
                'source_id' => $sourceId,
                'notes' => $notes,
            ]);
            if ($afterWrite !== null) {
                $afterWrite();
            }

            if (!$participating && !$db->commit()) {
                throw new \RuntimeException('Could not commit the ledger mutation transaction.');
            }
            $transactionOpen = false;
        } catch (\Throwable $e) {
            if ($transactionOpen) {
                try {
                    $db->rollback();
                } catch (\Throwable) {
                    // Preserve the original failure.
                }
            }
            throw $e;
        }

        return [
            'posted' => true,
            'replayed' => false,
            'ledger_id' => (int)$ledgerId,
            'balance_before' => $effectiveBalance,
            'balance_after' => $balanceAfter,
        ];
    }

    /**
     * Location validation for located movements (Pass 457 slice 1): the
     * location must exist and be active, belong to the product's
     * organization (legacy NULL-org products may post only unlocated),
     * and the actor must be a member of that organization. Runs inside
     * the product lock before any write; existing unlocated callers are
     * unaffected (validation is skipped when $locationId is null).
     *
     * @param array<string,mixed>|null $actor
     */
    private static function validateLocation(int $productId, int $locationId, ?array $actor, bool $allowInactiveLocation = false): void
    {
        if ($locationId <= 0) {
            throw new \InvalidArgumentException('Stock location identity is invalid.');
        }
        $location = DB::fetchOne('SELECT id, organization_id, is_active FROM stock_locations WHERE id=? LIMIT 1', [$locationId]);
        // Inactive locations reject new placements, but a compensating
        // reversal into the ORIGINAL posted location may explicitly opt
        // in via $allowInactiveLocation — stock must be able to return
        // to where it was received (Pass 461).
        if (!is_array($location) || ((int)($location['is_active'] ?? 0) !== 1 && !$allowInactiveLocation)) {
            throw new \RuntimeException('Stock location was not found or inactive.');
        }
        $product = DB::fetchOne('SELECT id, organization_id FROM products WHERE id=? LIMIT 1', [$productId]);
        $productOrganizationId = (int)($product['organization_id'] ?? 0);
        if ($productOrganizationId <= 0) {
            throw new \RuntimeException('Stock location requires an organization-owned product.');
        }
        $locationOrganizationId = (int)($location['organization_id'] ?? 0);
        if ($locationOrganizationId !== $productOrganizationId) {
            throw new \RuntimeException('Stock location organization does not match the product organization.');
        }
        $actorArr = $actor ?? \App\Core\Auth::user();
        if (!is_array($actorArr) || (int)($actorArr['id'] ?? 0) <= 0) {
            throw new \RuntimeException('Stock location movements require an authenticated actor.');
        }
        $scope = \Apps\Catalog\Services\ProductOrganizationScope::resolve(
            $locationOrganizationId,
            static fn (): array => $actorArr
        );
        $context = $scope['context'] ?? null;
        if (($scope['allowed'] ?? false) !== true
            || !$context instanceof \Apps\Platform\Services\OrganizationMembershipContext
            || $context->organizationId() !== $locationOrganizationId) {
            throw new \RuntimeException('Stock location organization scope denied.');
        }
    }

    /**
     * Current-read balance + existing-row lookup for the default reader.
     *
     * Plain consistent reads are unsafe here: a participating caller's
     * transaction snapshot may have been established before the product
     * lock below was acquired (measured: a concurrent global/per-product
     * rebuild committing during that wait stays invisible, duplicating
     * its source row and understating the balance). Locking reads always
     * see the latest committed version. NOWAIT with bounded retry is
     * used instead of blocking range locks: cross-product writers then
     * retry instead of waiting while holding locks (measured deadlocks
     * with blocking range reads).
     *
     * @return array{balance: float, existing: ?array}
     */
    private static function fetchCurrentLedger(int $id, string $module, int $source, string $movement): array
    {
        // Snapshot ids first, then primary-key locking reads: snapshot
        // ids still existing, plus a primary-key range scan from the
        // smallest snapshot id (monotonic auto-increment ids put rows
        // committed after the snapshot above every snapshot id; a
        // max-id watermark would be contaminated by this transaction's
        // own inserts). No idx_stock_ledger_product range locks are
        // taken, avoiding the measured cross-product gap-lock deadlocks.
        // Fetches repeat until the id set is stable (union across
        // rounds): a concurrent rebuild can transiently hide its row
        // from a locking range read (measured empty reads); under the
        // product lock this product's rows cannot be deleted mid-fetch,
        // so the union is safe.
        $snapshotIds = array_map(static fn (array $r): int => (int)$r['id'], DB::fetchAll('SELECT id FROM stock_ledger_entries WHERE product_id=?', [$id]) ?: []);
        $rangeFloor = $snapshotIds !== [] ? min($snapshotIds) : 0;
        $columns = 'id, product_id, qty_delta, balance_after, source_module, source_id, movement_type';
        $lastError = new \RuntimeException('Lock wait timeout during ledger read.');
        for ($attempt = 0; $attempt < 100; $attempt++) {
            try {
                $byId = [];
                $previousCount = -1;
                for ($round = 0; $round < 3; $round++) {
                    if ($snapshotIds !== []) {
                        $placeholders = implode(',', array_fill(0, count($snapshotIds), '?'));
                        foreach (DB::fetchAll("SELECT {$columns} FROM stock_ledger_entries WHERE id IN ({$placeholders}) ORDER BY id ASC FOR UPDATE NOWAIT", $snapshotIds) ?: [] as $row) {
                            if ((int)($row['product_id'] ?? 0) === $id) {
                                $byId[(int)$row['id']] = $row;
                            }
                        }
                    }
                    foreach (DB::fetchAll("SELECT {$columns} FROM stock_ledger_entries FORCE INDEX (PRIMARY) WHERE id >= ? AND product_id=? ORDER BY id ASC FOR UPDATE NOWAIT", [$rangeFloor, $id]) ?: [] as $row) {
                        $byId[(int)$row['id']] = $row;
                    }
                    if (count($byId) === $previousCount) {
                        break;
                    }
                    $previousCount = count($byId);
                    usleep(25000);
                }
                $rows = array_values($byId);
                usort($rows, static fn (array $a, array $b): int => (int)$a['id'] <=> (int)$b['id']);
                $balance = 0.0;
                $existing = null;
                foreach ($rows as $row) {
                    $balance += (float)($row['qty_delta'] ?? 0);
                    if ($existing === null
                        && (string)($row['source_module'] ?? '') === $module
                        && (int)($row['source_id'] ?? 0) === $source
                        && (string)($row['movement_type'] ?? '') === $movement) {
                        $existing = $row;
                    }
                }
                return ['balance' => $balance, 'existing' => $existing];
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
     * Delete the ledger row(s) for one source identity and repair the
     * product balance chain, under the product lock (Pass 235; the
     * Manufacturing-owned boundary the Core helper correction will
     * delegate to). Returns the number of deleted rows.
     */
    public static function deleteForSource(
        int $productId,
        string $sourceModule,
        int $sourceId,
        string $movementType,
        bool $participateInTransaction = false
    ): int {
        if ($productId <= 0 || trim($sourceModule) === '' || $sourceId <= 0 || trim($movementType) === '') {
            return 0;
        }
        $movementType = strtoupper(trim($movementType));
        $sourceModule = trim($sourceModule);
        $db = DB::conn();
        $transactionOpen = false;
        try {
            if (!$participateInTransaction) {
                if (!$db->begin_transaction()) {
                    throw new \RuntimeException('Could not begin the ledger deletion transaction.');
                }
                $transactionOpen = true;
            }
            $locked = DB::fetchOne('SELECT id FROM products WHERE id=? FOR UPDATE', [$productId]);
            if (!is_array($locked)) {
                if ($transactionOpen) {
                    $db->rollback();
                    $transactionOpen = false;
                }
                return 0;
            }
            $beforeRow = DB::fetchOne(
                'SELECT COUNT(*) AS c FROM stock_ledger_entries WHERE product_id=? AND source_module=? AND source_id=? AND movement_type=?',
                [$productId, $sourceModule, $sourceId, $movementType]
            ) ?: [];
            $deleted = (int)($beforeRow['c'] ?? 0);
            DB::query(
                'DELETE FROM stock_ledger_entries WHERE product_id=? AND source_module=? AND source_id=? AND movement_type=?',
                [$productId, $sourceModule, $sourceId, $movementType]
            );
            self::recalculateChainLocked($productId);
            if ($transactionOpen) {
                if (!$db->commit()) {
                    throw new \RuntimeException('Could not commit the ledger deletion transaction.');
                }
                $transactionOpen = false;
            }
            return $deleted;
        } catch (\Throwable $e) {
            if ($transactionOpen) {
                try {
                    $db->rollback();
                } catch (\Throwable) {
                    // Preserve the original failure.
                }
            }
            throw $e;
        }
    }

    /**
     * Recompute balance_after for one product in chain order under the
     * product lock (Pass 235). Returns false when the product does not
     * exist.
     */
    public static function recalculateBalancesForProduct(int $productId, bool $participateInTransaction = false): bool
    {
        if ($productId <= 0) {
            return false;
        }
        $db = DB::conn();
        $transactionOpen = false;
        try {
            if (!$participateInTransaction) {
                if (!$db->begin_transaction()) {
                    throw new \RuntimeException('Could not begin the ledger recalculation transaction.');
                }
                $transactionOpen = true;
            }
            $locked = DB::fetchOne('SELECT id FROM products WHERE id=? FOR UPDATE', [$productId]);
            if (!is_array($locked)) {
                if ($transactionOpen) {
                    $db->rollback();
                    $transactionOpen = false;
                }
                return false;
            }
            self::recalculateChainLocked($productId);
            if ($transactionOpen) {
                if (!$db->commit()) {
                    throw new \RuntimeException('Could not commit the ledger recalculation transaction.');
                }
                $transactionOpen = false;
            }
            return true;
        } catch (\Throwable $e) {
            if ($transactionOpen) {
                try {
                    $db->rollback();
                } catch (\Throwable) {
                    // Preserve the original failure.
                }
            }
            throw $e;
        }
    }

    /**
     * Rewrite balance_after in (created_at, id) order. Caller must
     * already hold the product row lock inside a transaction.
     */
    private static function recalculateChainLocked(int $productId): void
    {
        $rows = DB::fetchAll(
            'SELECT id, qty_delta FROM stock_ledger_entries WHERE product_id=? ORDER BY created_at ASC, id ASC FOR UPDATE',
            [$productId]
        ) ?: [];
        $balance = 0.0;
        foreach ($rows as $ledgerRow) {
            $balance = round($balance + (float)($ledgerRow['qty_delta'] ?? 0), 2);
            DB::query('UPDATE stock_ledger_entries SET balance_after=? WHERE id=?', [$balance, (int)$ledgerRow['id']]);
        }
    }

    /**
     * @param array<string,mixed> $row
     */
    private static function insert(array $row): int
    {
        // Backward-compatible column handling: installs whose ledger table
        // predates the location foundation (no location_id column) keep
        // the original insert shape for unlocated movements. Located
        // movements have already validated the locations schema exists.
        static $locationColumnExists = null;
        if ($locationColumnExists === null) {
            $locationColumnExists = DB::fetchOne("SHOW COLUMNS FROM stock_ledger_entries LIKE 'location_id'") !== null;
        }
        if ($locationColumnExists) {
            DB::query(
                'INSERT INTO stock_ledger_entries (product_id, location_id, movement_type, qty_delta, balance_after, reference_no, source_module, source_id, notes) VALUES (?,?,?,?,?,?,?,?,?)',
                [
                    (int)$row['product_id'],
                    ($row['location_id'] ?? null) !== null ? (int)$row['location_id'] : null,
                    (string)$row['movement_type'],
                    (float)$row['qty_delta'],
                    (float)$row['balance_after'],
                    (string)$row['reference_no'],
                    (string)$row['source_module'],
                    (int)$row['source_id'],
                    (string)$row['notes'],
                ]
            );
        } else {
            DB::query(
                'INSERT INTO stock_ledger_entries (product_id, movement_type, qty_delta, balance_after, reference_no, source_module, source_id, notes) VALUES (?,?,?,?,?,?,?,?)',
                [
                    (int)$row['product_id'],
                    (string)$row['movement_type'],
                    (float)$row['qty_delta'],
                    (float)$row['balance_after'],
                    (string)$row['reference_no'],
                    (string)$row['source_module'],
                    (int)$row['source_id'],
                    (string)$row['notes'],
                ]
            );
        }
        return (int)DB::conn()->insert_id;
    }
}
