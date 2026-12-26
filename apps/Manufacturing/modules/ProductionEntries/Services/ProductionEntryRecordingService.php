<?php

declare(strict_types=1);

namespace Plugins\ProductionEntries\Services;

use App\Core\AuditLogService;
use App\Core\Auth;
use App\Core\DB;
use App\Core\EntityContext;
use Plugins\Base\Services\HandoffTrackingService;
use Plugins\Coverage\Services\CoverageService;
use Plugins\ProductionEntries\ProductionEntryService;
use Plugins\Products\Services\ProductOrganizationScope;

require_once APP_ROOT . '/apps/Manufacturing/modules/Products/Services/ProductOrganizationScope.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/Ledger/Services/LedgerMutationService.php';
require_once __DIR__ . '/ProductionEntryPlanReferenceService.php';
require_once __DIR__ . '/ProductionEntrySubmissionIdentityService.php';

/**
 * The one authoritative IPM-linked ProductionEntry recording operation
 * (OH-MFG-OPERATOR-RECORDING-01), extracted behavior-preservingly from the
 * administrative controller's linked branch. Both the administrative
 * handler and the confined operator handler consume this service; the
 * generic unlinked creation path remains in the admin controller.
 *
 * The service owns the linked transaction (locked plan revalidation,
 * submission replay resolution, insert, ledger sync, commit) and the
 * post-commit coverage/handoff/audit effects. It owns no HTTP, session,
 * flash, or redirect concerns: callers map the structured outcome to their
 * own destinations. Raw input is retained only for the existing
 * exact-value quantity/execution-detail validation; every identity in the
 * persisted payload is derived from or validated against the locked plan.
 */
final class ProductionEntryRecordingService
{
    /**
     * Record one IPM-linked production entry.
     *
     * @param array<string,mixed> $input Raw submitted values (exact-value validation only).
     * @param array<string,mixed> $data Sanitized recording data (single authoritative interpretation).
     * @param null|callable(array<string,mixed>):void $planGuard Invoked with the locked plan row
     *        inside the transaction before derivation/fingerprinting; must throw to deny.
     * @return array{state:string,entry_id:int,good_qty:string,ledger_posted:bool,coverage_error:?string,post_commit_error:?string}
     */
    public static function recordLinkedEntry(
        array $input,
        array $data,
        ?callable $planGuard = null,
        bool $fixedPlannedMachine = false
    ): array {
        // Creation is Draft-only for every recording entry point; review and
        // posting belong to the ProductionEntry lifecycle authority.
        $data['status'] = 'Draft';

        // Audit schema initialization must happen before the transaction:
        // logEvent() lazily runs CREATE TABLE IF NOT EXISTS on first use,
        // and MySQL DDL implicitly commits. This mirrors the administrative
        // controller's pre-transaction precondition for every consumer.
        AuditLogService::ensureSchema();

        $connection = DB::conn();
        if (!$connection->begin_transaction()) {
            throw new \RuntimeException('Could not begin the IPM plan admission transaction.');
        }

        $transactionOpen = true;
        $submissionIdentity = null;
        $submissionFingerprint = null;
        $entryId = 0;
        $ledgerPosted = false;
        try {
            $quantities = ProductionEntryPlanReferenceService::validateQuantities(
                $input['produced_qty'] ?? null,
                $input['rejected_qty'] ?? '0'
            );
            $data = array_merge($data, $quantities);
            ProductionEntryPlanReferenceService::validateExecutionDetails($input);

            $resolved = self::resolvePlanReference(
                (int)$data['production_plan_id'],
                (int)$data['organization_id'],
                (int)$data['product_id'],
                true
            );
            if (($resolved['reference'] ?? []) === []) {
                throw new \RuntimeException((string)($resolved['error'] ?? 'IPM plan reference could not be resolved.'));
            }
            $plan = $resolved['plan'];
            $planReference = $resolved['reference'];

            if ($planGuard !== null) {
                $planGuard($plan);
            }

            // Persisted plan identity is authoritative: Product always derives
            // from the locked plan; the operator path additionally fixes the
            // actual machine to the planned machine before fingerprinting.
            $data['product_id'] = (int)($plan['product_id'] ?? $data['product_id']);
            if ($fixedPlannedMachine) {
                $data['machine_id'] = (int)($plan['machine_id'] ?? 0);
            }

            $submissionIdentity = ProductionEntrySubmissionIdentityService::normalize($input['submission_identity'] ?? null);
            $submissionFingerprint = ProductionEntrySubmissionIdentityService::fingerprint($data, $planReference);
            $replay = ProductionEntrySubmissionIdentityService::resolveReplay(
                (int)$data['organization_id'],
                $submissionIdentity,
                $submissionFingerprint
            );
            if ($replay['state'] === 'replay') {
                if (!$connection->commit()) {
                    throw new \RuntimeException('Could not commit the IPM submission replay transaction.');
                }
                $transactionOpen = false;

                return [
                    'state' => 'replayed',
                    'entry_id' => (int)$replay['entry_id'],
                    'good_qty' => (string)$data['good_qty'],
                    'ledger_posted' => false,
                    'coverage_error' => null,
                    'post_commit_error' => null,
                ];
            }

            $insertData = [
                'production_date' => $data['production_date'],
                'shift' => $data['shift'],
                'machine_id' => $data['machine_id'],
                'product_id' => $data['product_id'],
                'produced_qty' => $data['produced_qty'],
                'rejected_qty' => $data['rejected_qty'],
                'good_qty' => $data['good_qty'],
                'status' => $data['status'],
                'notes' => $data['notes'],
                'start_at' => $data['start_at'],
                'finish_at' => $data['finish_at'],
                'duration_minutes' => $data['duration_minutes'],
                'setup_minutes' => $data['setup_minutes'],
                'changeover_minutes' => $data['changeover_minutes'],
                'downtime_minutes' => $data['downtime_minutes'],
                'recorded_cycles' => $data['recorded_cycles'],
                'rejection_reason' => $data['rejection_reason'],
                'exception_notes' => $data['exception_notes'],
            ];
            $insertData['submission_identity'] = $submissionIdentity;
            $insertData['submission_fingerprint'] = $submissionFingerprint;
            $insertData = array_merge($insertData, $planReference);

            $context = EntityContext::fromUser(Auth::user());
            $entryId = ProductionEntryService::create($insertData, $context);
            $ledgerPosted = self::syncLedgerForEntry($entryId, (int)$data['product_id'], (float)$data['good_qty'], (string)$data['notes']);

            if (!$connection->commit()) {
                throw new \RuntimeException('Could not commit the IPM plan admission transaction.');
            }
            $transactionOpen = false;
        } catch (\Throwable $e) {
            if ($transactionOpen) {
                $connection->rollback();
                $transactionOpen = false;
            }

            if ($submissionIdentity !== null
                && $submissionFingerprint !== null
                && self::isDuplicateSubmissionError($e)) {
                $retryConnection = DB::conn();
                $retryOpen = false;
                try {
                    if ($retryConnection->begin_transaction()) {
                        $retryOpen = true;
                        $replay = ProductionEntrySubmissionIdentityService::resolveReplay(
                            (int)$data['organization_id'],
                            $submissionIdentity,
                            $submissionFingerprint
                        );
                        if ($replay['state'] === 'replay' && $replay['entry_id'] > 0 && $retryConnection->commit()) {
                            $retryOpen = false;

                            return [
                                'state' => 'replayed',
                                'entry_id' => (int)$replay['entry_id'],
                                'good_qty' => (string)$data['good_qty'],
                                'ledger_posted' => false,
                                'coverage_error' => null,
                                'post_commit_error' => null,
                            ];
                        }
                        $retryConnection->rollback();
                        $retryOpen = false;
                    }
                } catch (\Throwable) {
                    if ($retryOpen) {
                        $retryConnection->rollback();
                    }
                }
            }

            throw $e;
        }

        // Post-commit effects. A failure here never un-records the committed
        // entry: it is reported in the outcome so callers do not encourage a
        // second logical submission (a retry replays safely by identity).
        $coverageError = null;
        try {
            CoverageService::recalculateForProducts([$data['product_id']]);
        } catch (\Throwable $e) {
            $coverageError = $e->getMessage();
        }

        $postCommitError = null;
        try {
            HandoffTrackingService::syncProductionEntry((int)$entryId);

            $created = DB::fetchOne('SELECT * FROM production_entries WHERE id=? LIMIT 1', [(int)$entryId]) ?: [];
            AuditLogService::logEvent(
                'production_entry',
                (int)$entryId,
                AuditLogService::EVENT_LIFECYCLE,
                AuditLogService::ACTION_CREATED,
                Auth::user(),
                [
                    'app' => 'manufacturing',
                    'module' => 'production',
                    'new_state' => (string)($created['status'] ?? ''),
                    'note' => 'Production entry created.',
                    'diff' => AuditLogService::diffImportantFields([], $created, self::auditDiffFields()),
                ]
            );
            AuditLogService::logEvent(
                'production_entry',
                (int)$entryId,
                AuditLogService::EVENT_SYSTEM,
                AuditLogService::ACTION_PRODUCTION_OUTPUT_SUBMITTED,
                Auth::user(),
                [
                    'app' => 'manufacturing',
                    'module' => 'production',
                    'new_state' => (string)($created['status'] ?? ''),
                    'note' => 'Production output submitted.',
                    'metadata' => [
                        'produced_qty' => (float)($created['produced_qty'] ?? 0),
                        'rejected_qty' => (float)($created['rejected_qty'] ?? 0),
                        'good_qty' => (float)($created['good_qty'] ?? 0),
                    ],
                ]
            );
        } catch (\Throwable $e) {
            $postCommitError = $e->getMessage();
        }

        return [
            'state' => 'created',
            'entry_id' => (int)$entryId,
            'good_qty' => (string)$data['good_qty'],
            'ledger_posted' => $ledgerPosted,
            'coverage_error' => $coverageError,
            'post_commit_error' => $postCommitError,
        ];
    }

    /**
     * Resolve an IPM plan reference for an admitted organization context.
     * Logic moved verbatim from the administrative controller; with
     * $lockPlan the authoritative plan row is locked FOR UPDATE.
     *
     * @return array{plan:?array<string,mixed>,reference:array<string,mixed>,error:string}
     */
    public static function resolvePlanReference(
        int $planId,
        int $organizationId,
        int $productId,
        bool $lockPlan = false
    ): array {
        if ($planId <= 0) {
            return ['plan' => null, 'reference' => [], 'error' => ''];
        }
        if ($organizationId <= 0) {
            return ['plan' => null, 'reference' => [], 'error' => 'An explicit organization selection is required for an IPM plan reference.'];
        }
        $scope = ProductOrganizationScope::resolve($organizationId);
        $context = $scope['context'] ?? null;
        if (($scope['allowed'] ?? false) !== true || !$context instanceof \Apps\Platform\Services\OrganizationMembershipContext) {
            return ['plan' => null, 'reference' => [], 'error' => 'The selected organization is not authorized for this IPM plan.'];
        }
        $planSql = 'SELECT * FROM production_plans WHERE id=? AND organization_id=? LIMIT 1';
        if ($lockPlan) {
            $planSql .= ' FOR UPDATE';
        }
        $plan = DB::fetchOne($planSql, [$planId, $context->organizationId()]);
        if (!is_array($plan)) {
            return ['plan' => null, 'reference' => [], 'error' => 'Selected production plan was not found in the authorized organization.'];
        }
        try {
            $effectiveProductId = $productId > 0 ? $productId : (int)($plan['product_id'] ?? 0);

            return [
                'plan' => $plan,
                'reference' => ProductionEntryPlanReferenceService::buildReference($plan, $context, $effectiveProductId),
                'error' => '',
            ];
        } catch (\Throwable $e) {
            return ['plan' => $plan, 'reference' => [], 'error' => $e->getMessage()];
        }
    }

    /**
     * Post a production stock movement exactly as the administrative path
     * always has during creation. Returns whether a ledger row was actually
     * inserted (ledger table exists and good quantity is positive).
     */
    public static function syncLedgerForEntry(int $entryId, int $productId, float $goodQty, string $notes): bool
    {
        // Delegates to the serialized LedgerMutationService (product-row
        // lock, in-lock balance, idempotent source identity, replace
        // semantics); participates in the caller's transaction when one
        // is open.
        if (!self::hasLedgerTable() || $productId <= 0 || $goodQty <= 0) {
            return false;
        }

        $result = \Plugins\Ledger\Services\LedgerMutationService::post(
            $productId,
            'PRODUCTION_IN',
            $goodQty,
            'PE-' . $entryId,
            'ProductionEntries',
            $entryId,
            $notes,
            null,
            true,
            null,
            null,
            null,
            null,
            null,
            null,
            true
        );

        AuditLogService::logEvent(
            'production_entry',
            $entryId,
            AuditLogService::EVENT_SYSTEM,
            AuditLogService::ACTION_STOCK_ADJUSTMENT_POSTED,
            Auth::user(),
            [
                'app' => 'manufacturing',
                'module' => 'stock_ledger',
                'note' => 'Stock adjustment posted from production output.',
                'metadata' => [
                    'product_id' => $productId,
                    'qty_delta' => $goodQty,
                    'balance_after' => (float)($result['balance_after'] ?? 0),
                    'movement_type' => 'PRODUCTION_IN',
                ],
            ]
        );

        // Replace-by-delete+insert moves the row to the chain tail; rebuild
        // running balances so balance_after stays sequential (as before).
        self::recalculateBalancesForProduct($productId);

        return ($result['posted'] ?? false) || ($result['replayed'] ?? false);
    }

    public static function hasLedgerTable(): bool
    {
        return DB::fetchOne("SHOW TABLES LIKE 'stock_ledger_entries'") !== null;
    }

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

    private static function recalculateBalancesForProduct(int $productId): void
    {
        if (!self::hasLedgerTable() || $productId <= 0) {
            return;
        }

        $rows = self::fetchLedgerRowsForRecalc($productId);

        $balance = 0.0;
        foreach ($rows as $ledgerRow) {
            $balance += (float)($ledgerRow['qty_delta'] ?? 0);
            if ((int)round($balance * 100) !== (int)round(((float)($ledgerRow['balance_after'] ?? 0)) * 100)) {
                DB::query('UPDATE stock_ledger_entries SET balance_after=? WHERE id=?', [$balance, (int)$ledgerRow['id']]);
            }
        }
    }

    private static function isDuplicateSubmissionError(\Throwable $e): bool
    {
        $message = strtolower($e->getMessage());

        return str_contains($message, 'duplicate')
            || str_contains($message, 'uq_pe_organization_submission')
            || str_contains($message, 'submission_identity');
    }

    /**
     * @return array<int,string>
     */
    private static function auditDiffFields(): array
    {
        return [
            'production_date',
            'shift',
            'machine_id',
            'product_id',
            'produced_qty',
            'rejected_qty',
            'good_qty',
            'status',
            'notes',
            'start_at',
            'finish_at',
            'duration_minutes',
            'setup_minutes',
            'changeover_minutes',
            'downtime_minutes',
            'recorded_cycles',
            'rejection_reason',
            'exception_notes',
            'production_plan_id',
            'organization_id',
            'planned_machine_id',
            'planned_qty_snapshot',
            'execution_reference_state',
            'ipm_mold_id',
            'ipm_mold_revision_id',
            'ipm_mold_revision_no',
            'ipm_contract_version',
        ];
    }
}
