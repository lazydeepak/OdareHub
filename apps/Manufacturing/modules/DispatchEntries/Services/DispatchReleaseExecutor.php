<?php
declare(strict_types=1);

namespace Plugins\DispatchEntries\Services;

use App\Core\AuditLogService;
use App\Core\Auth;
use App\Core\DB;
use App\Core\EntityContext;
use Plugins\DispatchEntries\DispatchEntryService;
use Plugins\Workflow\Services\WorkflowPolicy;

require_once APP_ROOT . '/apps/Manufacturing/modules/DispatchEntries/DispatchEntryService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/DispatchEntries/Services/DispatchPreparationException.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/DispatchEntries/Services/DispatchReleaseAuthority.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/DispatchEntries/Services/DispatchWorkflow.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/Workflow/Services/WorkflowPolicy.php';

/**
 * OH-MFG-DISPATCH-RELEASE-01 transactional conditional-clearance executor.
 *
 * Ready authorizes later execution only: this executor writes no ledger row,
 * moves no stock and reserves no quantity. Quantity safety remains the
 * execution-time revalidation in DispatchWorkflow::validateRelease().
 */
final class DispatchReleaseExecutor
{
    /**
     * @param array<string,mixed> $input action, dispatch_entry_id, expected_status, reason, note
     * @return array{dispatch_entry_id:int,action:string,target:string}
     */
    public static function execute(
        array $input,
        EntityContext $context,
        ?array $operatorScope = null,
        ?array $actor = null,
        ?callable $lockedEntryReader = null,
        ?callable $entryUpdater = null,
        ?callable $transitionRecorder = null,
        ?callable $auditLogger = null,
        ?callable $releaseValidator = null,
        ?callable $authorityChecker = null,
        ?object $connection = null
    ): array {
        if ($connection === null) {
            AuditLogService::ensureSchema();
            DispatchWorkflow::ensureSchema();
        }

        $rawId = $input['dispatch_entry_id'] ?? null;
        $dispatchEntryId = null;
        if (is_int($rawId) && $rawId > 0) {
            $dispatchEntryId = $rawId;
        } elseif (is_string($rawId) && preg_match('/^[1-9][0-9]*$/', trim($rawId)) === 1) {
            $parsed = filter_var(trim($rawId), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $dispatchEntryId = $parsed === false ? null : (int)$parsed;
        }
        if ($dispatchEntryId === null) {
            throw new DispatchPreparationException('A canonical dispatch record identity is required.');
        }

        $action = strtolower(trim((string)($input['action'] ?? DispatchReleaseAuthority::ACTION_RELEASE)));
        $target = DispatchReleaseAuthority::TARGETS[$action] ?? '';
        if ($target === '') {
            throw new DispatchPreparationException('Unknown dispatch release action.');
        }
        $expectedStatus = trim((string)($input['expected_status'] ?? ''));
        if ($expectedStatus === '') {
            throw new DispatchPreparationException('An expected dispatch state is required.');
        }
        $reason = trim((string)($input['reason'] ?? ''));
        if (in_array($action, [DispatchReleaseAuthority::ACTION_SUSPEND, DispatchReleaseAuthority::ACTION_CANCEL], true) && $reason === '') {
            throw new DispatchPreparationException('A reason is required for suspension or cancellation.');
        }
        $now = date('Y-m-d H:i:s');

        $db = $connection ?? DB::conn();
        $transactionOpen = false;
        try {
            if (!$db->begin_transaction()) {
                throw new \RuntimeException('Could not begin the dispatch release transaction.');
            }
            $transactionOpen = true;

            $readEntry = $lockedEntryReader
                ?? static fn(int $id): ?array => DB::fetchOne('SELECT * FROM dispatch_entries WHERE id=? LIMIT 1 FOR UPDATE', [$id]);
            $entry = $readEntry($dispatchEntryId);
            if (!is_array($entry) || (int)($entry['id'] ?? 0) !== $dispatchEntryId) {
                throw new DispatchPreparationException('Dispatch entry not found.');
            }

            $currentStatus = trim((string)($entry['dispatch_status'] ?? ''));
            if (in_array(strtolower($currentStatus), ['dispatched', 'cancelled'], true)
                || trim((string)($entry['dispatched_at'] ?? '')) !== ''
                || strtolower(trim((string)($entry['completion_status'] ?? ''))) === 'completed') {
                throw new DispatchPreparationException('Dispatch record is already executed or terminal.');
            }
            if ($expectedStatus !== $currentStatus) {
                throw new DispatchPreparationException('Dispatch entry state changed; reload before continuing.');
            }
            if (WorkflowPolicy::isLocked(WorkflowPolicy::MODULE_DISPATCH_ENTRY, $entry)) {
                throw new DispatchPreparationException('Dispatch entry is governance-locked.');
            }

            $authorize = $authorityChecker
                ?? static fn(array $record, string $act, ?array $scope): array => DispatchReleaseAuthority::authorize($record, $act, Auth::user(), $scope);
            $decision = $authorize($entry, $action, $operatorScope);
            if (($decision['allowed'] ?? false) !== true) {
                throw new DispatchPreparationException('Release authority denied: ' . (string)($decision['reason'] ?? 'unknown'));
            }

            if (in_array($action, [DispatchReleaseAuthority::ACTION_RELEASE, DispatchReleaseAuthority::ACTION_CLEAR], true)) {
                $validate = $releaseValidator
                    ?? static fn(array $record): array => DispatchWorkflow::validateReleaseAuthorization($record, $record);
                $validate($entry);
            }

            $actorArr = $actor ?? Auth::user();
            $actorId = (int)(($actorArr['id'] ?? 0)) ?: null;
            $updateData = [
                'dispatch_status' => $target,
                'status_reason' => trim((string)($input['reason'] ?? '')),
                'status_note' => trim((string)($input['note'] ?? '')),
                'last_transition_at' => $now,
                'status_updated_by' => $actorId,
            ];
            if (in_array($action, [DispatchReleaseAuthority::ACTION_RELEASE, DispatchReleaseAuthority::ACTION_CLEAR], true)) {
                $updateData['released_at'] = $now;
            }

            $update = $entryUpdater
                ?? static fn(int $id, array $data, EntityContext $ctx, array $original): bool => DispatchEntryService::update($id, $data, $ctx, $original);
            if (!$update($dispatchEntryId, $updateData, $context, $entry)) {
                throw new \RuntimeException('Dispatch entry update failed.');
            }

            $recordTransition = $transitionRecorder
                ?? static function (int $id, string $from, string $to, string $reason) use ($actorId): void {
                    DispatchWorkflow::recordTransition($id, [
                        'from_status' => $from,
                        'to_status' => $to,
                        'transition_reason' => $reason,
                        'transition_note' => 'Conditional dispatch release action.',
                        'performed_by' => $actorId,
                        'performed_at' => date('Y-m-d H:i:s'),
                    ]);
                };
            $recordTransition($dispatchEntryId, $currentStatus, $target, $action);

            $audit = $auditLogger
                ?? static fn(int $id, string $from, string $to, string $act): array => AuditLogService::logEvent(
                    'dispatch_entry',
                    $id,
                    AuditLogService::EVENT_LIFECYCLE,
                    in_array($act, [DispatchReleaseAuthority::ACTION_RELEASE, DispatchReleaseAuthority::ACTION_CLEAR], true)
                        ? DispatchReleaseAuthority::RELEASE_AUDIT_ACTION
                        : 'dispatch_release_' . $act,
                    Auth::user(),
                    [
                        'app' => 'manufacturing',
                        'module' => 'dispatch',
                        'old_state' => $from,
                        'new_state' => $to,
                        'note' => 'Conditional dispatch ' . $act . ' authorized; no quantity reserved and no stock moved.',
                        'diff' => [],
                    ]
                );
            $auditResult = $audit($dispatchEntryId, $currentStatus, $target, $action);
            if (!(bool)($auditResult['ok'] ?? false)) {
                throw new \RuntimeException('Dispatch release audit evidence could not be recorded.');
            }

            if (!$db->commit()) {
                throw new \RuntimeException('Could not commit the dispatch release transaction.');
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

        return ['dispatch_entry_id' => $dispatchEntryId, 'action' => $action, 'target' => $target];
    }
}
