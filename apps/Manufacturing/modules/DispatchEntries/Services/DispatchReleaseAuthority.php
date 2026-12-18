<?php
declare(strict_types=1);

namespace Plugins\DispatchEntries\Services;

use App\Core\AclPolicy;
use App\Core\Auth;
use Apps\Platform\Services\OrganizationMembershipContext;
use Plugins\ProductionEntries\Services\ProductionEntryAuthority;
use Plugins\Products\Services\ProductOrganizationScope;
use Plugins\Supply\Services\SupplyModel;

require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/Services/ProductionEntryAuthority.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/Products/Services/ProductOrganizationScope.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/DispatchEntries/Services/DispatchPreparationService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/DispatchEntries/Services/DispatchWorkflow.php';

/**
 * OH-MFG-DISPATCH-RELEASE-01 conditional dispatch release authority.
 *
 * Release authorizes later execution only. It reserves no quantity, moves no
 * stock, and does not authorize physical loading. Quantity safety remains the
 * execution-time revalidation in DispatchWorkflow::validateRelease().
 */
final class DispatchReleaseAuthority
{
    public const CAP_RELEASE = 'manufacturing.dispatch.release';

    /** Code-controlled audit action written only by the release executor. */
    public const RELEASE_AUDIT_ACTION = 'dispatch_release_authorized';

    public const ACTION_RELEASE = 'release';
    public const ACTION_CLEAR = 'clear';
    public const ACTION_SUSPEND = 'suspend';
    public const ACTION_CANCEL = 'cancel';

    /** @var array<string,string> */
    public const TARGETS = [
        self::ACTION_RELEASE => 'Ready',
        self::ACTION_CLEAR => 'Ready',
        self::ACTION_SUSPEND => 'Hold',
        self::ACTION_CANCEL => 'Cancelled',
    ];

    /**
     * Physical execution requires a governed release: Ready status, release
     * evidence and the executor-written audit authorization.
     *
     * @param array<string,mixed> $entry
     */
    public static function executionBoundarySatisfied(array $entry, ?callable $releaseEvidenceReader = null): bool
    {
        if (strtolower(trim((string)($entry['dispatch_status'] ?? ''))) !== 'ready') {
            return false;
        }
        if (trim((string)($entry['released_at'] ?? '')) === '') {
            return false;
        }
        $readEvidence = $releaseEvidenceReader ?? static fn(int $id): ?array => \App\Core\DB::fetchOne(
            'SELECT action_name, new_state FROM audit_activity_log
             WHERE entity_type = ? AND entity_id = ?
             ORDER BY id DESC LIMIT 1',
            ['dispatch_entry', $id]
        );
        $evidence = $readEvidence((int)($entry['id'] ?? 0));
        return is_array($evidence)
            && trim((string)($evidence['action_name'] ?? '')) === self::RELEASE_AUDIT_ACTION
            && trim((string)($evidence['new_state'] ?? '')) === 'Ready';
    }

    /**
     * Revalidate a mutation against the row that is about to be written.
     *
     * @param array<string,mixed>|null $locked Row read under the persistence lock.
     * @param array<string,mixed>|null $previouslyRead Row used for the earlier decision.
     */
    public static function staleMutationReason(?array $locked, ?array $previouslyRead, string $requestedStatus): ?string
    {
        if (!is_array($locked)) {
            return 'record_unavailable';
        }
        if ((string)($locked['dispatch_status'] ?? '') !== (string)($previouslyRead['dispatch_status'] ?? '')) {
            return 'record_stale';
        }
        return self::ordinaryMutationBlocked($locked, $requestedStatus);
    }

    /**
     * Ordinary create/edit must not change a record into or out of Ready.
     *
     * @param array<string,mixed>|null $existing
     */
    public static function ordinaryMutationBlocked(?array $existing, string $requestedStatus): ?string
    {
        $current = strtolower(trim((string)($existing['dispatch_status'] ?? '')));
        $requested = strtolower(trim($requestedStatus));
        if ($current === '') {
            return null;
        }
        if (in_array($current, ['ready', 'partial', 'dispatched'], true) || in_array($requested, ['ready', 'partial', 'dispatched'], true)) {
            // Cleared or executed records are changed only through the
            // governed release/execution actions.
            return 'release_state_requires_governed_action';
        }
        return null;
    }

    /**
     * @return array{allowed:bool,reason:string,capability:?string,target:string}
     */
    public static function authorize(
        array $entry,
        string $action,
        ?array $user = null,
        ?array $operatorScope = null,
        ?callable $entryReader = null,
        ?callable $productReader = null,
        ?callable $qcReader = null,
        ?callable $organizationScopeResolver = null,
        ?callable $aclChecker = null,
        ?callable $assignmentContextResolver = null,
        ?callable $qcAuthorizationChecker = null,
        ?callable $releaseEvidenceReader = null,
        ?callable $assignmentScopeResolver = null
    ): array {
        $action = strtolower(trim($action));
        $target = self::TARGETS[$action] ?? '';
        $denied = ['allowed' => false, 'reason' => '', 'capability' => self::CAP_RELEASE, 'target' => $target];
        if ($target === '') {
            return array_merge($denied, ['reason' => 'action_not_authorized']);
        }

        $currentStatus = trim((string)($entry['dispatch_status'] ?? ''));
        $current = strtolower($currentStatus);
        if (in_array($current, ['dispatched', 'cancelled'], true)) {
            return array_merge($denied, ['reason' => 'record_terminal']);
        }
        if ($action === self::ACTION_RELEASE && $current !== 'draft') {
            return array_merge($denied, ['reason' => 'record_not_draft']);
        }
        if ($action === self::ACTION_CLEAR) {
            if ($current !== 'ready' || trim((string)($entry['released_at'] ?? '')) !== '') {
                return array_merge($denied, ['reason' => 'clearance_not_applicable']);
            }
        } elseif ($action !== self::ACTION_RELEASE && $current !== 'ready') {
            return array_merge($denied, ['reason' => 'record_not_released']);
        }
        if (!in_array($action, [self::ACTION_RELEASE, self::ACTION_CLEAR], true)) {
            $readEvidence = $releaseEvidenceReader ?? static fn(int $id): ?array => \App\Core\DB::fetchOne(
                'SELECT action_name, new_state FROM audit_activity_log
                 WHERE entity_type = ? AND entity_id = ?
                 ORDER BY id DESC LIMIT 1',
                ['dispatch_entry', $id]
            );
            $evidence = $readEvidence((int)($entry['id'] ?? 0));
            $releasedAt = trim((string)($entry['released_at'] ?? ''));
            if (!is_array($evidence)
                || $releasedAt === ''
                || trim((string)($evidence['action_name'] ?? '')) !== self::RELEASE_AUDIT_ACTION
                || trim((string)($evidence['new_state'] ?? '')) !== 'Ready') {
                // Timestamps and historical/submitted reasons alone are not
                // evidence of an independently authorized release.
                return array_merge($denied, ['reason' => 'release_evidence_missing']);
            }
        }

        $user = $user ?? Auth::user();
        $userArr = is_array($user) ? $user : [];

        // Applicable assignment restrictions are resolved at the owner
        // boundary for administrative and confined callers alike.
        if ($operatorScope === null) {
            $resolveAssignment = $assignmentScopeResolver ?? static function (array $actor): array {
                if (!function_exists('platform_user_context_contract')) {
                    return ['denied' => true, 'can_mutate' => false, 'machine_ids' => [], 'part_ids' => []];
                }
                return DispatchPreparationService::normalizeAssignmentScope(platform_user_context_contract()->resolveUserContext($actor));
            };
            $operatorScope = $resolveAssignment($userArr);
        }
        if (!is_array($operatorScope)) {
            return array_merge($denied, ['reason' => 'assignment_context_unavailable']);
        }
        if (($operatorScope['denied'] ?? false) || !($operatorScope['can_mutate'] ?? false)) {
            return array_merge($denied, ['reason' => 'assignment_scope_denied']);
        }
        $scopeMachineIds = array_map('intval', (array)($operatorScope['machine_ids'] ?? []));
        $scopePartIds = array_map('intval', (array)($operatorScope['part_ids'] ?? []));
        if ($scopeMachineIds !== [] && !in_array((int)($entry['machine_id'] ?? 0), $scopeMachineIds, true)) {
            return array_merge($denied, ['reason' => 'assignment_scope_denied']);
        }
        if ($scopePartIds !== [] && !in_array((int)($entry['product_id'] ?? 0), $scopePartIds, true)) {
            return array_merge($denied, ['reason' => 'assignment_scope_denied']);
        }

        $checkAcl = $aclChecker ?? static fn(string $capability, array $actor): bool => AclPolicy::can($capability, $actor);
        if (!$checkAcl(self::CAP_RELEASE, $userArr)) {
            return array_merge($denied, ['reason' => 'capability_denied']);
        }
        $resolveContext = $assignmentContextResolver
            ?? static fn(array $actor): array => class_exists(\Plugins\Base\Services\UserDashboardAssignmentService::class)
                ? \Plugins\Base\Services\UserDashboardAssignmentService::resolveUserContext($actor)
                : [];
        if (!ProductionEntryAuthority::explicitlyGranted(
            is_array($resolveContext($userArr)) ? $resolveContext($userArr) : null,
            self::CAP_RELEASE
        )) {
            return array_merge($denied, ['reason' => 'explicit_grant_required']);
        }

        // Organization ownership derives from the anchored production entry.
        $productionEntryId = (int)($entry['production_entry_id'] ?? 0);
        if ($productionEntryId <= 0) {
            return array_merge($denied, ['reason' => 'production_entry_required']);
        }
        $readEntry = $entryReader ?? static fn(int $id): ?array => \App\Core\DB::fetchOne(
            'SELECT id, status, organization_id, product_id, machine_id FROM production_entries WHERE id=? LIMIT 1',
            [$id]
        );
        $productionEntry = $readEntry($productionEntryId);
        if (!is_array($productionEntry) || (int)($productionEntry['id'] ?? 0) !== $productionEntryId) {
            return array_merge($denied, ['reason' => 'production_entry_unavailable']);
        }
        if (strtolower(trim((string)($productionEntry['status'] ?? ''))) !== 'posted') {
            return array_merge($denied, ['reason' => 'production_entry_not_posted']);
        }
        $productId = (int)($productionEntry['product_id'] ?? 0);
        if ($productId <= 0 || (int)($entry['product_id'] ?? 0) !== $productId) {
            return array_merge($denied, ['reason' => 'product_identity_mismatch']);
        }

        $organizationId = (int)($productionEntry['organization_id'] ?? 0);
        if ($organizationId <= 0) {
            return array_merge($denied, ['reason' => 'record_ownership_unproven']);
        }
        $resolveOrganization = $organizationScopeResolver
            ?? static fn(int $requestedOrganizationId, array $actor): array => ProductOrganizationScope::resolve(
                $requestedOrganizationId,
                static fn (): array => $actor
            );
        $scope = $resolveOrganization($organizationId, $userArr);
        $membership = $scope['context'] ?? null;
        if (($scope['allowed'] ?? false) !== true
            || !$membership instanceof OrganizationMembershipContext
            || $membership->organizationId() !== $organizationId) {
            return array_merge($denied, ['reason' => 'organization_scope_denied']);
        }

        if (($operatorScope['denied'] ?? false) || !($operatorScope['can_mutate'] ?? false)) {
            return array_merge($denied, ['reason' => 'assignment_scope_denied']);
        }
        $machineIds = array_map('intval', (array)($operatorScope['machine_ids'] ?? []));
        $partIds = array_map('intval', (array)($operatorScope['part_ids'] ?? []));
        if ($machineIds !== [] && !in_array((int)($productionEntry['machine_id'] ?? 0), $machineIds, true)) {
            return array_merge($denied, ['reason' => 'assignment_scope_denied']);
        }
        if ($partIds !== [] && !in_array($productId, $partIds, true)) {
            return array_merge($denied, ['reason' => 'assignment_scope_denied']);
        }

        if (in_array($action, [self::ACTION_RELEASE, self::ACTION_CLEAR], true)) {
            $readProduct = $productReader ?? static fn(int $id): ?array => \App\Core\DB::fetchOne(
                'SELECT id, requires_ipm_qc, fulfillment_mode FROM products WHERE id=? LIMIT 1',
                [$id]
            );
            $product = $readProduct($productId);
            if (!is_array($product) || (int)($product['id'] ?? 0) !== $productId) {
                return array_merge($denied, ['reason' => 'product_unavailable']);
            }
            $requiresQc = SupplyModel::normalizeRequiresIpmQc($product['requires_ipm_qc'] ?? 1);
            $fulfillmentMode = SupplyModel::normalizeFulfillmentMode((string)($product['fulfillment_mode'] ?? ''));
            $qcEntryId = (int)($entry['qc_entry_id'] ?? 0);
            if ($requiresQc && $fulfillmentMode !== SupplyModel::FULFILL_DIRECT_SUPPLIER) {
                if ($qcEntryId <= 0) {
                    return array_merge($denied, ['reason' => 'qc_reference_required']);
                }
                $checkQcAcl = $qcAuthorizationChecker
                    ?? static fn(array $actor): bool => AclPolicy::can('qc_entries.leader.view', $actor);
                if (!$checkQcAcl($userArr)) {
                    return array_merge($denied, ['reason' => 'qc_authorization_denied']);
                }
                $readQc = $qcReader ?? static fn(int $id): ?array => \App\Core\DB::fetchOne(
                    'SELECT id, production_entry_id FROM qc_entries WHERE id=? LIMIT 1',
                    [$id]
                );
                $qcRow = $readQc($qcEntryId);
                if (!is_array($qcRow)
                    || (int)($qcRow['id'] ?? 0) !== $qcEntryId
                    || (int)($qcRow['production_entry_id'] ?? 0) !== $productionEntryId) {
                    return array_merge($denied, ['reason' => 'qc_identity_mismatch']);
                }
            }
        }

        return ['allowed' => true, 'reason' => '', 'capability' => self::CAP_RELEASE, 'target' => $target];
    }
}
