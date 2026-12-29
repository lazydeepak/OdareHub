<?php

declare(strict_types=1);

namespace Plugins\QCEntries\Services;

use App\Core\AuditLogService;
use App\Core\Auth;
use App\Core\DB;
use App\Core\EntityContext;
use Plugins\Base\Services\HandoffTrackingService;
use Plugins\Coverage\Services\CoverageService;
use Plugins\QCEntries\QCEntryService;
use Apps\Catalog\Services\ProductOrganizationScope;
use Plugins\Workflow\Services\WorkflowGovernance;
use Plugins\Workflow\Services\WorkflowPolicy;

require_once APP_ROOT . '/plugins/Base/Services/HandoffTrackingService.php';
require_once APP_ROOT . '/apps/Catalog/Services/ProductOrganizationScope.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/Ledger/Services/LedgerMutationService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/Workflow/Services/WorkflowTransitionEngine.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/Workflow/Services/WorkflowPolicy.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/Workflow/Services/WorkflowGovernance.php';
require_once __DIR__ . '/QcTraceabilityService.php';
require_once dirname(__DIR__) . '/QCEntryService.php';

/**
 * The one authoritative exact-linked QC inspection recording operation
 * (OH-MFG-OPERATOR-QC-RECORDING-01), extracted behavior-preservingly from
 * the administrative controller's linked creation branch. Both the
 * administrative handler and the confined operator handler consume this
 * service; generic unlinked creation and the contextual QC progress writer
 * remain in their existing owners. The service owns workflow/audit
 * initialization, the transaction, exact-chain admission, insert, failed-
 * quantity ledger sync, and post-commit coverage/handoff/audit. It owns
 * no HTTP, session, flash, or wrapper navigation.
 */
final class QcEntryRecordingService
{
    /**
     * Record one exact-linked inspection.
     *
     * @param array<string,mixed> $input Raw submitted values (exact quantities validated from here).
     * @param array<string,mixed> $data Sanitized recording data (single authoritative interpretation).
     * @param null|callable(array<string,mixed>,array<string,mixed>):void $entryGuard Invoked with the
     *        admitted link and the locked ProductionEntry row inside the transaction; must throw to deny.
     * @return array{state:string,qc_entry_id:int,ledger_posted:bool,coverage_error:?string,post_commit_error:?string}
     */
    public static function recordExactInspection(array $input, array $data, ?callable $entryGuard = null): array
    {
        if ((int)($data['production_entry_id'] ?? 0) <= 0) {
            throw new \InvalidArgumentException('Exact QC recording requires a production entry identity.');
        }

        WorkflowGovernance::ensureSchema();
        AuditLogService::ensureSchema();

        [$checkedText, $passText, $failText] = QcTraceabilityService::validateExactQuantities(
            $input['checked_qty'] ?? null,
            $input['pass_qty'] ?? null,
            $input['fail_qty'] ?? null
        );

        $db = DB::conn();
        if (!$db->begin_transaction()) {
            throw new \RuntimeException('Could not begin the QC recording transaction.');
        }

        $transactionOpen = true;
        $entryId = 0;
        $ledgerPosted = false;
        try {
            // Authoritative transaction-time admission: the traceability
            // query locks the entry+plan rows, and every derived identity
            // is re-checked against that same locked evidence below.
            $link = self::resolveTraceabilityLink($data, null, true);
            if ($link === null) {
                throw new \RuntimeException('Exact QC recording requires an admitted production entry.');
            }

            $lockedEntry = DB::fetchOne(
                'SELECT * FROM production_entries WHERE id=? FOR UPDATE',
                [$link['production_entry_id']]
            );
            if (!is_array($lockedEntry)
                || (int)($lockedEntry['id'] ?? 0) !== (int)$link['production_entry_id']
                || (int)($lockedEntry['organization_id'] ?? 0) !== (int)$link['organization_id']
                || (int)($lockedEntry['product_id'] ?? 0) !== (int)$link['product_id']
                || (int)($lockedEntry['production_plan_id'] ?? 0) !== (int)$link['production_plan_id']) {
                throw new \RuntimeException('The locked ProductionEntry does not match the admitted execution chain.');
            }
            $lockedPlan = DB::fetchOne(
                'SELECT * FROM production_plans WHERE id=? FOR UPDATE',
                [$link['production_plan_id']]
            );
            if (!is_array($lockedPlan)
                || (int)($lockedPlan['id'] ?? 0) !== (int)$link['production_plan_id']
                || (int)($lockedPlan['organization_id'] ?? 0) !== (int)$link['organization_id']
                || (int)($lockedPlan['product_id'] ?? 0) !== (int)$link['product_id']
                || (int)($lockedPlan['machine_id'] ?? 0) !== (int)($link['plan_machine_id'] ?? 0)) {
                throw new \RuntimeException('The locked ProductionPlan does not match the admitted execution chain.');
            }
            if ($entryGuard !== null) {
                $entryGuard($link, $lockedEntry, $lockedPlan);
            }

            $insertData = [
                'qc_plan_id' => $data['qc_plan_id'] > 0 ? $data['qc_plan_id'] : null,
                'daily_order_id' => $data['daily_order_id'] > 0 ? $data['daily_order_id'] : null,
                'production_plan_id' => $link['production_plan_id'],
                'production_entry_id' => $link['production_entry_id'],
                'product_id' => $link['product_id'],
                'qc_type' => $data['qc_type'],
                'checked_qty' => $checkedText,
                'pass_qty' => $passText,
                'fail_qty' => $failText,
                'status' => $data['status'],
                'remarks' => $data['remarks'],
            ];

            $context = EntityContext::fromUser(Auth::user());
            $entryId = QCEntryService::create($insertData, $context);
            $ledgerPosted = self::syncLedgerForEntry($entryId, (int)$link['product_id'], (float)$failText, (string)$data['remarks']);

            if (!$db->commit()) {
                throw new \RuntimeException('Could not commit the QC recording transaction.');
            }
            $transactionOpen = false;
        } catch (\Throwable $e) {
            if ($transactionOpen) {
                $db->rollback();
            }

            throw $e;
        }

        $coverageError = null;
        try {
            CoverageService::recalculateForProducts([(int)$data['product_id']]);
        } catch (\Throwable $e) {
            $coverageError = $e->getMessage();
        }

        $postCommitError = null;
        try {
            HandoffTrackingService::syncQcEntry((int)$entryId);

            $created = DB::fetchOne('SELECT * FROM qc_entries WHERE id=? LIMIT 1', [$entryId]) ?: [];
            AuditLogService::logEvent(
                WorkflowPolicy::MODULE_QC_ENTRY,
                $entryId,
                AuditLogService::EVENT_LIFECYCLE,
                AuditLogService::ACTION_CREATED,
                Auth::user(),
                [
                    'app' => 'manufacturing',
                    'module' => 'qc',
                    'new_state' => (string)($created['status'] ?? ''),
                    'note' => 'QC entry created.',
                    'diff' => AuditLogService::diffImportantFields([], $created, self::auditDiffFields()),
                ]
            );
        } catch (\Throwable $e) {
            $postCommitError = $e->getMessage();
        }

        return [
            'state' => 'created',
            'qc_entry_id' => (int)$entryId,
            'ledger_posted' => $ledgerPosted,
            'coverage_error' => $coverageError,
            'post_commit_error' => $postCommitError,
        ];
    }

    /**
     * The one authoritative QC governance transition
     * (OH-MFG-QC-APPROVAL-INTEGRITY-01), consumed by the administrative
     * approval handler today and the confined consumer prospectively.
     * Workflow/audit initialization precedes the transaction; the QC and
     * (for linked records) execution rows are locked before admission,
     * guard evaluation, and the engine transition, so authorization and
     * mutation always act on the same persisted evidence. The engine
     * remains the sole transition validator (per-action permission, state,
     * reason, assignment scope) and sole recorder of transition/audit/
     * governance events — no duplicate event is produced here.
     *
     * @param null|callable(array<string,mixed>,array<string,mixed>,array<string,mixed>,array<string,mixed>):void $linkedGuard
     *        Invoked with (admitted link, locked ProductionEntry, locked QC row,
     *        locked ProductionPlan) for exact-linked records only; must throw to deny.
     * @return array{ok:true,qc_entry_id:int,action:string,from_state:string,to_state:string}
     */
    public static function transitionQcInspection(
        int $qcEntryId,
        string $action,
        string $reason,
        string $note,
        ?array $user,
        ?callable $linkedGuard = null,
        bool $unlockOverride = false
    ): array {
        if ($qcEntryId <= 0) {
            throw new \RuntimeException('Invalid governance request.');
        }

        WorkflowGovernance::ensureSchema();
        AuditLogService::ensureSchema();
        \Plugins\Workflow\Services\WorkflowTransitionEngine::ensureSchema();
        if (class_exists('\\Plugins\\Base\\Services\\NotificationService')) {
            \Plugins\Base\Services\NotificationService::ensureSchema();
        }

        $db = DB::conn();
        if (!$db->begin_transaction()) {
            throw new \RuntimeException('Could not begin the QC governance transaction.');
        }

        $transactionOpen = true;
        try {
            $row = DB::fetchOne('SELECT * FROM qc_entries WHERE id=? FOR UPDATE', [$qcEntryId]);
            if (!is_array($row)) {
                throw new \RuntimeException('QC entry not found.');
            }
            $row = WorkflowGovernance::withDefaults($row);

            // A confined caller supplying a guard contracts for exact-linked
            // governance only: legacy unlinked records can never pass
            // through this seam's guarded branch.
            if ($linkedGuard !== null && (int)($row['production_entry_id'] ?? 0) <= 0) {
                throw new \RuntimeException('Exact QC governance requires a linked ProductionEntry.');
            }

            if ($unlockOverride) {
                if (!\Plugins\Workflow\Services\WorkflowPolicy::canOverrideLock(\Plugins\Workflow\Services\WorkflowPolicy::MODULE_QC_ENTRY, $user)
                    || !\Plugins\Workflow\Services\WorkflowPolicy::isLocked(\Plugins\Workflow\Services\WorkflowPolicy::MODULE_QC_ENTRY, $row)
                    || trim($reason) === '') {
                    throw new \RuntimeException('You are not allowed to override lock for this record.');
                }
            }

            if ((int)($row['production_entry_id'] ?? 0) > 0) {
                // Exact linkage is contradictory when the persisted plan
                // reference is missing: a missing plan is never an optional
                // filter for governance.
                if ((int)($row['production_plan_id'] ?? 0) <= 0) {
                    throw new \RuntimeException('Invalid governance request.');
                }
                $link = self::resolveTraceabilityLink([
                    'production_entry_id' => (int)$row['production_entry_id'],
                    'organization_id' => 0,
                    'product_id' => (int)($row['product_id'] ?? 0),
                    'production_plan_id' => (int)($row['production_plan_id'] ?? 0),
                ], $row, true);
                if ($link === null
                    || (int)($link['production_plan_id'] ?? 0) <= 0
                    || (int)($link['production_plan_id'] ?? 0) !== (int)($row['production_plan_id'] ?? 0)) {
                    throw new \RuntimeException('Invalid governance request.');
                }
                $lockedEntry = DB::fetchOne(
                    'SELECT * FROM production_entries WHERE id=? FOR UPDATE',
                    [$link['production_entry_id']]
                );
                if (!is_array($lockedEntry)
                    || (int)($lockedEntry['id'] ?? 0) !== (int)$link['production_entry_id']
                    || (int)($lockedEntry['organization_id'] ?? 0) !== (int)$link['organization_id']
                    || (int)($lockedEntry['product_id'] ?? 0) !== (int)$link['product_id']
                    || (int)($lockedEntry['production_plan_id'] ?? 0) !== (int)$link['production_plan_id']) {
                    throw new \RuntimeException('The locked ProductionEntry does not match the admitted execution chain.');
                }
                $lockedPlan = DB::fetchOne(
                    'SELECT * FROM production_plans WHERE id=? FOR UPDATE',
                    [$link['production_plan_id']]
                );
                if (!is_array($lockedPlan)
                    || (int)($lockedPlan['id'] ?? 0) !== (int)$link['production_plan_id']
                    || (int)($lockedPlan['organization_id'] ?? 0) !== (int)$link['organization_id']
                    || (int)($lockedPlan['product_id'] ?? 0) !== (int)$link['product_id']
                    || (int)($lockedPlan['machine_id'] ?? 0) !== (int)($link['plan_machine_id'] ?? 0)) {
                    throw new \RuntimeException('The locked ProductionPlan does not match the admitted execution chain.');
                }
                if ($linkedGuard !== null) {
                    $linkedGuard($link, $lockedEntry, $row, $lockedPlan);
                }
            }

            if (in_array($action, ['approve', 'finalize'], true)
                && ($validationError = \Plugins\Workflow\Services\WorkflowPolicy::validateForApproval(\Plugins\Workflow\Services\WorkflowPolicy::MODULE_QC_ENTRY, $row)) !== null) {
                throw new \RuntimeException($validationError);
            }

            $result = \Plugins\Workflow\Services\WorkflowTransitionEngine::transition(
                \Plugins\Workflow\Services\WorkflowPolicy::MODULE_QC_ENTRY,
                $qcEntryId,
                $action,
                $user,
                $reason,
                $note
            );
            if (!($result['ok'] ?? false)) {
                throw new \RuntimeException((string)($result['message'] ?? 'Invalid governance request.'));
            }
            if (!$db->commit()) {
                throw new \RuntimeException('Could not commit the QC governance transaction.');
            }
            $transactionOpen = false;

            return [
                'ok' => true,
                'qc_entry_id' => $qcEntryId,
                'action' => $action,
                'from_state' => (string)($result['from_state'] ?? ''),
                'to_state' => (string)($result['to_state'] ?? ''),
            ];
        } catch (\Throwable $e) {
            if ($transactionOpen) {
                $db->rollback();
            }

            throw $e;
        }
    }

    /**
     * Resolve only an explicit exact execution link. Logic moved verbatim
     * from the administrative controller: immutability is asserted for
     * existing records only; admission is authoritative for new links.
     *
     * @param array<string,mixed> $data
     * @param array<string,mixed>|null $existing
     * @return array<string,mixed>|null
     */
    public static function resolveTraceabilityLink(array $data, ?array $existing, bool $lock = false): ?array
    {
        $submittedEntryId = (int)($data['production_entry_id'] ?? 0);
        $existingEntryId = (int)($existing['production_entry_id'] ?? 0);
        if ($existingEntryId > 0 && $submittedEntryId <= 0) {
            $submittedEntryId = $existingEntryId;
        }
        if ($existing !== null) {
            QcTraceabilityService::assertImmutableLink(
                $existing,
                $submittedEntryId,
                (int)($data['production_plan_id'] ?? 0)
            );
        }
        if ($submittedEntryId <= 0) {
            return null;
        }

        $organizationId = (int)($data['organization_id'] ?? 0);
        if ($organizationId <= 0 && $existingEntryId > 0) {
            $persisted = DB::fetchOne(
                'SELECT organization_id FROM production_entries WHERE id=? LIMIT 1',
                [$existingEntryId]
            ) ?: [];
            $organizationId = (int)($persisted['organization_id'] ?? 0);
        }
        $scope = ProductOrganizationScope::resolve($organizationId);
        $context = $scope['context'] ?? null;
        if (($scope['allowed'] ?? false) !== true
            || !$context instanceof \Apps\Platform\Services\OrganizationMembershipContext) {
            throw new \RuntimeException('An authorized organization context is required for IPM-linked QC evidence.');
        }

        return QcTraceabilityService::admitProductionEntry(
            $context,
            $submittedEntryId,
            (int)$data['product_id'],
            (int)($data['production_plan_id'] ?? 0),
            $lock
        );
    }

    /**
     * Post the failed-quantity stock movement exactly as the administrative
     * path always has during creation. Returns whether a ledger row was
     * actually inserted.
     */
    public static function syncLedgerForEntry(int $entryId, int $productId, float $failQty, string $remarks): bool
    {
        if (!self::hasLedgerTable() || $productId <= 0 || $failQty <= 0) {
            return false;
        }

        // Delegates to the serialized LedgerMutationService (product-row
        // lock, in-lock balance, idempotent source identity, replace
        // semantics); participates in the caller's transaction when one
        // is open.
        $result = \Plugins\Ledger\Services\LedgerMutationService::post(
            $productId,
            'PRODUCTION_OUT',
            -abs($failQty),
            'QC-' . $entryId,
            'QCEntries',
            $entryId,
            $remarks,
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

        self::recalculateBalancesForProduct($productId);

        return ($result['posted'] ?? false) || ($result['replayed'] ?? false);
    }

    /** Whether the stock ledger table exists (balance recalculation degrades to no-op when absent). */
    public static function hasLedgerTable(): bool
    {
        return DB::fetchOne("SHOW TABLES LIKE 'stock_ledger_entries'") !== null;
    }

    /**
     * Fetch this product's ledger rows for balance recalculation.
     *
     * The inline rationale below is load-bearing: plain snapshot reads can
     * miss concurrently rebuilt rows, while product-index range reads can
     * gap-lock/deadlock, so rows are fetched by primary key with NOWAIT,
     * snapshot/range union, stability rounds, and bounded retry. The caller
     * must hold the product lock.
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
     * Replay qty_delta in created_at/id order and repair balance_after drift.
     *
     * No-op when the ledger table is absent or the product id is invalid.
     * Updates are written only when the recomputed cent balance differs,
     * avoiding noisy writes on already-consistent ledgers.
     */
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

    /**
     * @return array<int,string>
     */
    private static function auditDiffFields(): array
    {
        return [
            'qc_plan_id',
            'daily_order_id',
            'production_plan_id',
            'production_entry_id',
            'product_id',
            'qc_type',
            'checked_qty',
            'pass_qty',
            'fail_qty',
            'status',
            'remarks',
            'approval_status',
            'workflow_state',
        ];
    }

    /**
     * Persist an unlinked defect-report QC row (Pass 256; extracted
     * from the Shell Work Entry composer). Product admission is the
     * caller's responsibility (QcTraceabilityService seam) and must
     * happen before this call; this method owns persistence only.
     *
     * @param array{product_id:int,checked_qty:float,pass_qty:float,fail_qty:float,remarks:string} $data
     */
    public static function recordDefectReport(array $data): int
    {
        DB::query(
            'INSERT INTO qc_entries (product_id, qc_type, checked_qty, pass_qty, fail_qty, status, remarks, approval_status)
             VALUES (?,?,?,?,?,?,?,?)',
            [
                (int)$data['product_id'],
                'Defect',
                (float)$data['checked_qty'],
                (float)$data['pass_qty'],
                (float)$data['fail_qty'],
                'Open',
                (string)$data['remarks'],
                'Draft',
            ]
        );

        return (int)DB::conn()->insert_id;
    }
}
