<?php

declare(strict_types=1);

namespace Plugins\DispatchEntries\Services;

use App\Core\AuditLogService;
use App\Core\Auth;
use App\Core\DB;
use Plugins\DispatchEntries\Services\DispatchPreparationException;
use Plugins\DispatchEntries\Services\DispatchReleaseAuthority;
use Plugins\DispatchEntries\Services\DispatchWorkflow;
use Plugins\Ledger\Services\LedgerMutationService;
use Plugins\ProductionEntries\Services\ProductionEntryAuthority;
use Apps\Catalog\Services\ProductOrganizationScope;

require_once APP_ROOT . '/apps/Manufacturing/modules/DispatchEntries/Services/DispatchPreparationException.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/DispatchEntries/Services/DispatchReleaseAuthority.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/DispatchEntries/Services/DispatchWorkflow.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/Ledger/Services/LedgerMutationService.php';
require_once APP_ROOT . '/apps/Catalog/Services/ProductOrganizationScope.php';

/**
 * OH-MFG-DISPATCH-EXECUTE governed physical-dispatch execution
 * (Pass 217, Owner approval OWNER-DEC-20261228T101356Z-01 priority 5).
 *
 * Execution is the ONLY path that moves stock for a dispatch entry:
 * - the entry must satisfy the governed release boundary
 *   (DispatchReleaseAuthority::executionBoundarySatisfied: Ready +
 *   released_at + release-executor audit evidence);
 * - the actor must hold BOTH the release capability and the distinct
 *   execution capability, each with an explicit grant (Pass 449
 *   two-token design), plus organization/assignment admission on the
 *   locked row;
 * - stock decrements through LedgerMutationService under the
 *   idempotent (DispatchEntries, entry id, DISPATCH_OUT) source
 *   identity, inside the same transaction as the status transition,
 *   transition record, and audit event.
 *
 * No other writer may set Dispatched. Partial-status completion and
 * post-execution reversal are separate future decisions.
 */
final class DispatchExecutionService
{
    /** Distinct execution capability (Pass 449): required in addition to
     *  DispatchReleaseAuthority::CAP_RELEASE for physical execution. */
    public const CAP_EXECUTION = 'manufacturing.dispatch.execution';

    /**
     * @param array<string,mixed>|null $actor
     * @param array{denied?:bool,can_mutate?:bool,machine_ids?:array<int,int>,part_ids?:array<int,int>}|null $operatorScope
     * @return array{dispatch_entry_id:int,action:string,product_id:int,qty:float}
     * @throws DispatchPreparationException on any refusal (no writes committed).
     */
    public static function execute(
        int $dispatchEntryId,
        ?array $actor = null,
        ?array $operatorScope = null,
        ?callable $authorityChecker = null,
        ?callable $releaseEvidenceReader = null
    ): array {
        $actor = $actor ?? Auth::user();
        $actorId = is_array($actor) ? (int)($actor['id'] ?? 0) : 0;
        if ($dispatchEntryId <= 0 || $actorId <= 0) {
            throw new DispatchPreparationException('Dispatch execution requires an identified entry and actor.');
        }

        AuditLogService::ensureSchema();
        DispatchWorkflow::ensureSchema();

        $db = DB::conn();
        if (!$db->begin_transaction()) {
            throw new \RuntimeException('Could not begin the dispatch execution transaction.');
        }

        try {
            $entry = DB::fetchOne('SELECT * FROM dispatch_entries WHERE id = ? LIMIT 1 FOR UPDATE', [$dispatchEntryId]);
            if (!is_array($entry)) {
                throw new DispatchPreparationException('Dispatch entry not found.');
            }
            if (!DispatchReleaseAuthority::executionBoundarySatisfied($entry, $releaseEvidenceReader)) {
                throw new DispatchPreparationException('Dispatch entry has not satisfied the governed release boundary.');
            }

            $productId = (int)($entry['product_id'] ?? 0);
            $quantity = round((float)($entry['dispatchable_qty'] ?? 0), 2);
            if ($productId <= 0 || $quantity <= 0) {
                throw new DispatchPreparationException('Dispatch entry product and quantity are required for execution.');
            }

            $authorize = $authorityChecker
                ?? static fn (array $lockedEntry, array $actingUser, ?array $scope): array => self::authorizeExecution($lockedEntry, $actingUser, $scope);
            $decision = $authorize($entry, is_array($actor) ? $actor : [], $operatorScope);
            if (($decision['allowed'] ?? false) !== true) {
                throw new DispatchPreparationException('Dispatch execution denied: ' . (string)($decision['reason'] ?? 'unknown'));
            }

            $now = date('Y-m-d H:i:s');
            LedgerMutationService::post(
                $productId,
                'DISPATCH_OUT',
                -$quantity,
                'DE-' . $dispatchEntryId,
                'DispatchEntries',
                $dispatchEntryId,
                trim((string)($entry['remarks'] ?? '')),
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

            $columns = DispatchWorkflow::dispatchColumns();
            $setClause = "dispatch_status = 'Dispatched', last_transition_at = ?, status_updated_by = ?, updated_at = NOW()";
            $params = [$now, $actorId];
            if (isset($columns['dispatched_at'])) {
                $setClause .= ', dispatched_at = ?';
                $params[] = $now;
            }
            if (isset($columns['completion_status'])) {
                $setClause .= ", completion_status = 'completed'";
            }
            if (isset($columns['dispatch_completed_by'])) {
                $setClause .= ', dispatch_completed_by = ?';
                $params[] = $actorId;
            }
            if (isset($columns['dispatch_completed_at'])) {
                $setClause .= ', dispatch_completed_at = ?';
                $params[] = $now;
            }
            $params[] = $dispatchEntryId;
            DB::query(
                "UPDATE dispatch_entries SET {$setClause} WHERE id = ?",
                $params
            );

            DispatchWorkflow::recordTransition($dispatchEntryId, [
                'from_status' => (string)($entry['dispatch_status'] ?? ''),
                'to_status' => DispatchWorkflow::STATUS_DISPATCHED,
                'transition_reason' => 'Governed dispatch execution.',
                'transition_note' => 'Executed through DispatchExecutionService after release-boundary verification.',
                'performed_by' => $actorId,
                'performed_at' => $now,
            ]);

            $audit = AuditLogService::logEvent(
                'dispatch_entry',
                $dispatchEntryId,
                AuditLogService::EVENT_WORKFLOW,
                AuditLogService::ACTION_STOCK_ADJUSTMENT_POSTED,
                is_array($actor) ? $actor : null,
                [
                    'app' => 'manufacturing',
                    'module' => 'dispatch',
                    'old_state' => (string)($entry['dispatch_status'] ?? ''),
                    'new_state' => 'Dispatched',
                    'note' => 'Physical dispatch executed; stock decremented once.',
                    'metadata' => ['product_id' => $productId, 'qty' => $quantity],
                ]
            );
            if (!($audit['ok'] ?? false)) {
                throw new \RuntimeException('Dispatch execution audit evidence could not be recorded.');
            }

            if (!$db->commit()) {
                throw new \RuntimeException('Could not commit the dispatch execution transaction.');
            }

            return [
                'dispatch_entry_id' => $dispatchEntryId,
                'action' => 'executed',
                'product_id' => $productId,
                'qty' => $quantity,
            ];
        } catch (\Throwable $e) {
            try {
                $db->rollback();
            } catch (\Throwable) {
                // Preserve the original failure.
            }
            throw $e;
        }
    }

    /**
     * Default execution authority: release capability + distinct
     * execution capability, each with an explicit grant (Pass 449
     * two-token design), assignment scope, and organization admission
     * via the entry product (owned products require identity-matching
     * membership; legacy products rely on assignment part scope).
     *
     * @param array<string,mixed> $entry
     * @param array<string,mixed> $actor
     * @param array<string,mixed>|null $operatorScope
     * @return array{allowed:bool,reason:string}
     */
    private static function authorizeExecution(array $entry, array $actor, ?array $operatorScope): array
    {
        $denied = static fn (string $reason): array => ['allowed' => false, 'reason' => $reason];

        if ((int)($actor['id'] ?? 0) <= 0) {
            return $denied('actor_required');
        }
        $capability = DispatchReleaseAuthority::CAP_RELEASE;
        try {
            if (!\App\Core\AclPolicy::can($capability, $actor)) {
                return $denied('capability_denied');
            }
        } catch (\Throwable) {
            return $denied('capability_denied');
        }
        $assignmentContext = null;
        try {
            if (class_exists(\Plugins\Base\Services\UserDashboardAssignmentService::class)) {
                $assignmentContext = \Plugins\Base\Services\UserDashboardAssignmentService::resolveUserContext($actor);
            }
        } catch (\Throwable) {
            $assignmentContext = null;
        }
        if (!ProductionEntryAuthority::explicitlyGranted(is_array($assignmentContext) ? $assignmentContext : null, $capability)) {
            return $denied('explicit_grant_required');
        }
        try {
            if (!\App\Core\AclPolicy::can(self::CAP_EXECUTION, $actor)) {
                return $denied('execution_capability_denied');
            }
        } catch (\Throwable) {
            return $denied('execution_capability_denied');
        }
        if (!ProductionEntryAuthority::explicitlyGranted(is_array($assignmentContext) ? $assignmentContext : null, self::CAP_EXECUTION)) {
            return $denied('execution_grant_required');
        }

        if (!is_array($operatorScope) || ($operatorScope['denied'] ?? false) || !($operatorScope['can_mutate'] ?? false)) {
            return $denied('assignment_scope_denied');
        }
        $productId = (int)($entry['product_id'] ?? 0);
        $partIds = array_map('intval', (array)($operatorScope['part_ids'] ?? []));
        if ($productId <= 0 || ($partIds !== [] && !in_array($productId, $partIds, true))) {
            return $denied('assignment_scope_denied');
        }

        $product = DB::fetchOne('SELECT id, organization_id FROM products WHERE id = ? LIMIT 1', [$productId]);
        if (!is_array($product)) {
            return $denied('product_unavailable');
        }
        $organizationId = (int)($product['organization_id'] ?? 0);
        if ($organizationId > 0) {
            $membership = ProductOrganizationScope::resolve(
                $organizationId,
                static fn (): array => $actor
            );
            $context = $membership['context'] ?? null;
            if (($membership['allowed'] ?? false) !== true
                || !$context instanceof \Apps\Platform\Services\OrganizationMembershipContext
                || $context->organizationId() !== $organizationId) {
                return $denied('organization_scope_denied');
            }
        }

        return ['allowed' => true, 'reason' => ''];
    }
}
