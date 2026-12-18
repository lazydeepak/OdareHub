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
        ?callable $deleter = null
    ): array {
        $movementType = strtoupper(trim($movementType));
        $sourceModule = trim($sourceModule);
        if ($productId <= 0 || $movementType === '' || $sourceModule === '' || $sourceId <= 0) {
            throw new \InvalidArgumentException('Product, movement, source module and source identity are required for a ledger mutation.');
        }

        $db = $connection ?? DB::conn();
        $lockProduct = $locker ?? static fn(int $id): bool => is_array(DB::fetchOne('SELECT id FROM products WHERE id=? LIMIT 1 FOR UPDATE', [$id]));
        $readLedger = $ledgerReader ?? static fn(int $id, string $module, int $source, string $movement): array => [
            'balance' => (float)(DB::fetchOne('SELECT COALESCE(SUM(qty_delta), 0) AS balance FROM stock_ledger_entries WHERE product_id = ?', [$id])['balance'] ?? 0),
            'existing' => DB::fetchOne('SELECT id, balance_after, qty_delta FROM stock_ledger_entries WHERE product_id=? AND source_module=? AND source_id=? AND movement_type=? ORDER BY id ASC LIMIT 1', [$id, $module, $source, $movement]),
        ];
        $writeLedger = $writer ?? static fn(array $row): int => self::insert($row);
        $deleteExisting = $deleter ?? static function (int $id, string $module, int $source, string $movement): void {
            DB::query('DELETE FROM stock_ledger_entries WHERE product_id=? AND source_module=? AND source_id=? AND movement_type=?', [$id, $module, $source, $movement]);
        };

        $transactionOpen = false;
        try {
            if (!$db->begin_transaction()) {
                throw new \RuntimeException('Could not begin the ledger mutation transaction.');
            }
            $transactionOpen = true;

            if (!$lockProduct($productId)) {
                throw new \RuntimeException('Ledger Product was not found.');
            }

            $ledger = $readLedger($productId, $sourceModule, $sourceId, $movementType);
            $balance = (float)($ledger['balance'] ?? 0);
            $existing = is_array($ledger['existing'] ?? null) ? $ledger['existing'] : null;
            if (is_array($existing) && !$replace) {
                if (!$db->commit()) {
                    throw new \RuntimeException('Could not commit the ledger mutation transaction.');
                }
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
                $deleteExisting($productId, $sourceModule, $sourceId, $movementType);
            }
            $ledgerId = $writeLedger([
                'product_id' => $productId,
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

            if (!$db->commit()) {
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
     * @param array<string,mixed> $row
     */
    private static function insert(array $row): int
    {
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
        return (int)DB::conn()->insert_id;
    }
}
