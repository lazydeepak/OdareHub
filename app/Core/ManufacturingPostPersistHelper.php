<?php

declare(strict_types=1);

namespace App\Core;

class ManufacturingPostPersistHelper
{
    public static function afterEntryCreated(int $entryId, string $entryType, int $productId, float $qty, string $notes = '', ?string $user = null): void
    {
        self::syncLedgerForEntry($entryId, $entryType, $productId, $qty, $notes);
        self::recalculateCoverage([$productId]);
        self::syncHandoff($entryId, $entryType);
        self::logAuditEntry($entryId, $entryType, AuditLogService::ACTION_CREATED, $user, [
            'app' => 'manufacturing',
            'module' => strtolower($entryType),
            'note' => $entryType . ' created.',
        ]);
    }

    public static function afterEntryUpdated(int $entryId, string $entryType, array $existing, array $after, int $oldProductId, int $newProductId, ?string $user = null): void
    {
        self::recalculateCoverage([$oldProductId, $newProductId]);
        self::syncHandoff($entryId, $entryType);
        self::logAuditEntry($entryId, $entryType, AuditLogService::ACTION_UPDATED, $user, [
            'app' => 'manufacturing',
            'module' => strtolower($entryType),
            'old_state' => (string)($existing['status'] ?? ''),
            'new_state' => (string)($after['status'] ?? ''),
            'note' => $entryType . ' updated.',
        ]);
    }

    public static function afterEntryDeleted(int $entryId, string $entryType, int $productId, ?string $user = null): void
    {
        self::recalculateCoverage([$productId]);
        self::syncHandoff($entryId, $entryType);
        self::logAuditEntry($entryId, $entryType, AuditLogService::ACTION_DELETED, $user, [
            'app' => 'manufacturing',
            'module' => strtolower($entryType),
            'note' => $entryType . ' deleted.',
        ]);
    }

    public static function syncLedgerForEntry(int $entryId, string $entryType, int $productId, float $qty, string $notes = ''): void
    {
        // CORE-1 (approved 2026-12-28, Pass 238): delegate to the
        // Manufacturing-owned ledger boundary (locked, uniq_source-
        // idempotent, transaction-participating). See
        // docs/architecture/core-ledger-helper-correction-proposal.md.
        if ($productId <= 0 || $entryId <= 0 || trim($entryType) === '') {
            return;
        }
        if (!self::hasLedgerTable()
            || !class_exists(\Plugins\Ledger\Services\LedgerMutationService::class)) {
            return; // Manufacturing absent: no ledger write (prior table-guard parity).
        }
        \Plugins\Ledger\Services\LedgerMutationService::post(
            $productId,
            'PRODUCTION_IN',
            $qty,
            strtoupper($entryType) . '-' . $entryId,
            $entryType,
            $entryId,
            $notes,
            null,
            true,   // replace: re-posting one source identity never duplicates
            null,
            null,
            null,
            null,
            null,
            null,
            DB::conn()->in_transaction ?? false // participate iff caller opened a tx
        );
    }

    public static function deleteLedgerForEntry(int $entryId, string $entryType): void
    {
        // CORE-1 (approved 2026-12-28, Pass 238): delegate to the
        // Manufacturing ledger boundary (locked, chain-repairing).
        if (!self::hasLedgerTable()
            || !class_exists(\Plugins\Ledger\Services\LedgerMutationService::class)) {
            return;
        }
        // Legacy callers passed no product id; resolve the owning
        // product from the existing source row (read-only).
        $row = DB::fetchOne(
            'SELECT product_id FROM stock_ledger_entries WHERE source_module=? AND source_id=? LIMIT 1',
            [$entryType, $entryId]
        );
        if (!is_array($row)) {
            return;
        }
        \Plugins\Ledger\Services\LedgerMutationService::deleteForSource(
            (int)$row['product_id'],
            $entryType,
            $entryId,
            'PRODUCTION_IN',
            DB::conn()->in_transaction ?? false
        );
    }

    public static function recalculateBalancesForProduct(int $productId): void
    {
        // CORE-1 (approved 2026-12-28, Pass 238): delegate to the
        // Manufacturing ledger boundary (locked chain rewrite).
        if (!self::hasLedgerTable()
            || !class_exists(\Plugins\Ledger\Services\LedgerMutationService::class)) {
            return;
        }
        \Plugins\Ledger\Services\LedgerMutationService::recalculateBalancesForProduct(
            $productId,
            DB::conn()->in_transaction ?? false
        );
    }

    public static function recalculateCoverage(array $productIds): void
    {
        if (empty($productIds)) {
            return;
        }

        try {
            $productIds = array_map('intval', $productIds);
            $productIds = array_filter($productIds, static fn (int $id): bool => $id > 0);
            if (empty($productIds)) {
                return;
            }

            if (class_exists(\Plugins\Coverage\Services\CoverageService::class)) {
                \Plugins\Coverage\Services\CoverageService::recalculateForProducts($productIds);
            }
        } catch (\Throwable $e) {
        }
    }

    public static function syncHandoff(int $entryId, string $entryType): void
    {
        try {
            if ($entryType === 'ProductionEntries' && class_exists(\Plugins\Base\Services\HandoffTrackingService::class)) {
                \Plugins\Base\Services\HandoffTrackingService::syncProductionEntry($entryId);
            } elseif ($entryType === 'QCEntries' && class_exists(\Plugins\Base\Services\HandoffTrackingService::class)) {
                \Plugins\Base\Services\HandoffTrackingService::syncQcEntry($entryId);
            }
        } catch (\Throwable $e) {
        }
    }

    private static function logAuditEntry(int $id, string $module, string $action, ?string $user, array $extra): void
    {
        try {
            if (!class_exists(AuditLogService::class)) {
                return;
            }

            AuditLogService::ensureSchema();
            AuditLogService::logEvent($module, $id, AuditLogService::EVENT_LIFECYCLE, $action, $user, $extra);
        } catch (\Throwable $e) {
        }
    }

    public static function hasLedgerTable(): bool
    {
        return DB::fetchOne("SHOW TABLES LIKE 'stock_ledger_entries'") !== null;
    }

    public static function afterPlanCreated(int $planId, int $productId): void
    {
        self::recalculateCoverage([$productId]);
    }

    public static function afterPlanUpdated(int $planId, int $oldProductId, int $newProductId): void
    {
        self::recalculateCoverage([$oldProductId, $newProductId]);
    }

    public static function afterPlanDeleted(int $planId, int $productId): void
    {
        self::recalculateCoverage([$productId]);
    }
}
