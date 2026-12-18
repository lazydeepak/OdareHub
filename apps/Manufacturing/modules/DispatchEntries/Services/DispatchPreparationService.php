<?php
declare(strict_types=1);

namespace Plugins\DispatchEntries\Services;

use App\Core\AclPolicy;
use App\Core\AuditLogService;
use App\Core\Auth;
use App\Core\DB;
use App\Core\EntityContext;
use Apps\Platform\Services\OrganizationMembershipContext;
use Plugins\DispatchEntries\DispatchEntryService;
use Plugins\Products\Services\ProductOrganizationScope;
use Plugins\ProductionEntries\Services\ProductionEntryAuthority;
use Plugins\Workflow\Services\WorkflowPolicy;

require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/Services/ProductionEntryAuthority.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/Products/Services/ProductOrganizationScope.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/DispatchEntries/Services/DispatchPreparationException.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/DispatchEntries/Services/DispatchWorkflow.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/Workflow/Services/WorkflowPolicy.php';

/**
 * OH-MFG-DISPATCH-PREP-DRAFT-01: the single authoritative Draft dispatch
 * preparation service (child of OH-MFG-DISPATCH-MUTATION-01).
 *
 * Draft preparation is anchored to an exact, organization-owned,
 * non-cancelled ProductionEntry. It never releases stock, allocates
 * quantities, moves inventory, records physical dispatch or completes a
 * dispatch entry.
 */
final class DispatchPreparationService
{
    public const CAP_DRAFT = 'manufacturing.dispatch.preparation.draft';

    /**
     * Decide whether a Draft preparation request is admitted.
     *
     * @param array<string,mixed> $input
     * @return array{allowed:bool,reason:string,entry:?array<string,mixed>,product_id:int,qc_entry_id:int,dispatch_entry_id:int}
     */
    public static function admitDraft(
        array $input,
        ?array $actor = null,
        ?array $operatorScope = null,
        ?callable $entryReader = null,
        ?callable $qcReader = null,
        ?callable $organizationScopeResolver = null,
        ?callable $aclChecker = null,
        ?callable $assignmentContextResolver = null,
        ?callable $qcAuthorizationChecker = null,
        ?callable $assignmentScopeResolver = null
    ): array {
        $actor = $actor ?? Auth::user();
        $actorArr = is_array($actor) ? $actor : [];
        $denied = ['allowed' => false, 'reason' => '', 'entry' => null, 'product_id' => 0, 'qc_entry_id' => 0, 'dispatch_entry_id' => 0];

        $entryId = self::positiveId($input['production_entry_id'] ?? null);
        if ($entryId === null) {
            return array_merge($denied, ['reason' => 'production_entry_required']);
        }

        $checkAcl = $aclChecker ?? static fn(string $capability, array $user): bool => AclPolicy::can($capability, $user);
        if (!$checkAcl(self::CAP_DRAFT, $actorArr)) {
            return array_merge($denied, ['reason' => 'capability_denied']);
        }
        $resolveContext = $assignmentContextResolver
            ?? static fn(array $user): array => class_exists(\Plugins\Base\Services\UserDashboardAssignmentService::class)
                ? \Plugins\Base\Services\UserDashboardAssignmentService::resolveUserContext($user)
                : [];
        $assignmentContext = $resolveContext($actorArr);
        if (!ProductionEntryAuthority::explicitlyGranted(is_array($assignmentContext) ? $assignmentContext : null, self::CAP_DRAFT)) {
            return array_merge($denied, ['reason' => 'explicit_grant_required']);
        }

        $readEntry = $entryReader ?? static fn(int $id): ?array => DB::fetchOne(
            'SELECT pe.id, pe.status, pe.organization_id, pe.product_id, pe.machine_id, pe.production_plan_id,
                    pp.organization_id AS linked_plan_organization_id
             FROM production_entries pe
             LEFT JOIN production_plans pp ON pp.id = pe.production_plan_id
             WHERE pe.id = ? LIMIT 1
             FOR UPDATE',
            [$id]
        );
        $entry = $readEntry($entryId);
        if (!is_array($entry) || (int)($entry['id'] ?? 0) !== $entryId) {
            return array_merge($denied, ['reason' => 'production_entry_unavailable']);
        }
        if (strtolower(trim((string)($entry['status'] ?? ''))) === 'cancelled') {
            return array_merge($denied, ['reason' => 'production_entry_cancelled']);
        }
        $productId = (int)($entry['product_id'] ?? 0);
        if ($productId <= 0) {
            return array_merge($denied, ['reason' => 'product_identity_unproven']);
        }

        $requestedProductId = array_key_exists('product_id', $input) ? self::positiveId($input['product_id']) : null;
        if (array_key_exists('product_id', $input) && $requestedProductId === null) {
            return array_merge($denied, ['reason' => 'product_identity_invalid']);
        }
        if ($requestedProductId !== null && $requestedProductId !== $productId) {
            return array_merge($denied, ['reason' => 'product_identity_mismatch']);
        }

        $dispatchEntryId = 0;
        $dispatchEntryRaw = $input['dispatch_entry_id'] ?? null;
        if ($dispatchEntryRaw !== null && $dispatchEntryRaw !== '') {
            $dispatchEntryId = self::positiveId($dispatchEntryRaw) ?? 0;
            if ($dispatchEntryId <= 0) {
                return array_merge($denied, ['reason' => 'dispatch_entry_identity_invalid']);
            }
        }

        $submittedQcId = null;
        $qcEntryRaw = $input['qc_entry_id'] ?? null;
        if ($qcEntryRaw !== null && $qcEntryRaw !== '') {
            $submittedQcId = self::positiveId($qcEntryRaw);
            if ($submittedQcId === null) {
                return array_merge($denied, ['reason' => 'qc_identity_invalid']);
            }
        }

        $organizationId = (int)($entry['organization_id'] ?? 0);
        if ($organizationId <= 0) {
            return array_merge($denied, ['reason' => 'record_ownership_unproven']);
        }
        $resolveOrganization = $organizationScopeResolver
            ?? static fn(int $requestedOrganizationId, array $user): array => ProductOrganizationScope::resolve(
                $requestedOrganizationId,
                static fn (): array => $user
            );
        $scope = $resolveOrganization($organizationId, $actorArr);
        $membership = $scope['context'] ?? null;
        if (($scope['allowed'] ?? false) !== true
            || !$membership instanceof OrganizationMembershipContext
            || $membership->organizationId() !== $organizationId) {
            return array_merge($denied, ['reason' => 'organization_scope_denied']);
        }
        $planId = (int)($entry['production_plan_id'] ?? 0);
        if ($planId > 0 && (int)($entry['linked_plan_organization_id'] ?? 0) !== $organizationId) {
            return array_merge($denied, ['reason' => 'linked_plan_organization_mismatch']);
        }

        // Applicable assignment restrictions are resolved at the owner
        // boundary for administrative and confined callers alike. The raw
        // scope contract is used directly: dispatch preparation must not
        // require unrelated production-module authority, and invalid scope
        // evidence fails closed while an absent scope imposes no restriction.
        if ($operatorScope === null) {
            $resolveAssignment = $assignmentScopeResolver ?? static function (array $user): array {
                if (!function_exists('platform_user_context_contract')) {
                    return ['denied' => true, 'can_mutate' => false, 'machine_ids' => [], 'part_ids' => []];
                }
                return self::normalizeAssignmentScope(platform_user_context_contract()->resolveUserContext($user));
            };
            $operatorScope = $resolveAssignment($actorArr);
        }
        if (!is_array($operatorScope)) {
            return array_merge($denied, ['reason' => 'assignment_context_unavailable']);
        }
        if (($operatorScope['denied'] ?? false) || !($operatorScope['can_mutate'] ?? false)) {
            return array_merge($denied, ['reason' => 'assignment_scope_denied']);
        }
        $machineIds = array_map('intval', (array)($operatorScope['machine_ids'] ?? []));
        $partIds = array_map('intval', (array)($operatorScope['part_ids'] ?? []));
        if ($machineIds !== [] && !in_array((int)($entry['machine_id'] ?? 0), $machineIds, true)) {
            return array_merge($denied, ['reason' => 'assignment_scope_denied']);
        }
        if ($partIds !== [] && !in_array($productId, $partIds, true)) {
            return array_merge($denied, ['reason' => 'assignment_scope_denied']);
        }

        // A DailyOrder carries no organization identity and has no approved
        // record-level authority; it is not admitted as a Draft reference.
        if (self::positiveId($input['daily_order_id'] ?? null) !== null) {
            return array_merge($denied, ['reason' => 'daily_order_authority_unavailable']);
        }

        $qcEntryId = 0;
        if ($submittedQcId !== null) {
            // Exact linkage is not authorization: the QC read authority is
            // required independently.
            $checkQcAcl = $qcAuthorizationChecker
                ?? static fn(array $user): bool => AclPolicy::can('qc_entries.leader.view', $user);
            if (!$checkQcAcl($actorArr)) {
                return array_merge($denied, ['reason' => 'qc_authorization_denied']);
            }
            $readQc = $qcReader ?? static fn(int $id): ?array => DB::fetchOne(
                'SELECT id, production_entry_id FROM qc_entries WHERE id = ? LIMIT 1',
                [$id]
            );
            $qcRow = $readQc($submittedQcId);
            if (!is_array($qcRow)
                || (int)($qcRow['id'] ?? 0) !== $submittedQcId
                || (int)($qcRow['production_entry_id'] ?? 0) !== $entryId) {
                return array_merge($denied, ['reason' => 'qc_identity_mismatch']);
            }
            $qcEntryId = $submittedQcId;
        }

        return [
            'allowed' => true,
            'reason' => '',
            'entry' => $entry,
            'product_id' => $productId,
            'qc_entry_id' => $qcEntryId,
            'dispatch_entry_id' => $dispatchEntryId,
        ];
    }

    /**
     * Create or update one Draft dispatch entry from an admitted preparation.
     * Draft persistence, transition history and audit are one transaction.
     *
     * @param array<string,mixed> $input
     * @return array{dispatch_entry_id:int,action:string,product_id:int,dispatch_date:string,dispatchable_qty:float,cases_count:int,pallets_count:int,note:string}
     */
    public static function prepareDraft(array $input, EntityContext $context, ?array $operatorScope = null): array
    {
        AuditLogService::ensureSchema();
        DispatchWorkflow::ensureSchema();
        // Readiness is established before the transaction opens: both
        // ensureSchema() implementations short-circuit on a static flag, so no
        // implicit-commit DDL can run inside the Draft transaction below.

        $db = DB::conn();
        $transactionOpen = false;
        try {
            if (!$db->begin_transaction()) {
                throw new \RuntimeException('Could not begin the dispatch preparation transaction.');
            }
            $transactionOpen = true;

            $admission = self::admitDraft($input, Auth::user(), $operatorScope);
            if (($admission['allowed'] ?? false) !== true) {
                throw new DispatchPreparationException('Dispatch preparation denied: ' . (string)($admission['reason'] ?? 'unknown'));
            }
            $entry = (array)$admission['entry'];
            $productId = (int)$admission['product_id'];
            $dispatchDate = self::dispatchDate($input);
            $quantity = self::positiveQuantity($input['dispatchable_qty'] ?? null);
            if ($quantity === null) {
                throw new DispatchPreparationException('Dispatch quantity must be a positive number.');
            }

            $dispatchEntryId = (int)($admission['dispatch_entry_id'] ?? 0);
            $action = 'created';
            if ($dispatchEntryId > 0) {
                $existing = DB::fetchOne('SELECT * FROM dispatch_entries WHERE id=? LIMIT 1 FOR UPDATE', [$dispatchEntryId]);
                if (!is_array($existing)) {
                    throw new DispatchPreparationException('Dispatch entry not found.');
                }
                if (WorkflowPolicy::isLocked(WorkflowPolicy::MODULE_DISPATCH_ENTRY, $existing)) {
                    throw new DispatchPreparationException('Dispatch entry is governance-locked and cannot be updated by preparation.');
                }
                if ((int)($existing['production_entry_id'] ?? 0) !== (int)($entry['id'] ?? 0)
                    || (int)($existing['product_id'] ?? 0) !== $productId) {
                    throw new DispatchPreparationException('Dispatch entry does not match the admitted production record.');
                }
                if (strtolower(trim((string)($existing['dispatch_status'] ?? ''))) !== 'draft') {
                    throw new DispatchPreparationException('Only a Draft dispatch entry may be updated by preparation.');
                }
                DispatchEntryService::update($dispatchEntryId, [
                    'dispatch_date' => $dispatchDate,
                    'dispatchable_qty' => $quantity,
                    'destination' => trim((string)($input['destination'] ?? '')),
                    'remarks' => trim((string)($input['remarks'] ?? $input['note'] ?? '')),
                    // Preserve an existing QC reference unless it was explicitly
                    // submitted and admitted; never silently remove it.
                    'qc_entry_id' => array_key_exists('qc_entry_id', $input)
                        ? ((int)$admission['qc_entry_id'] > 0 ? (int)$admission['qc_entry_id'] : null)
                        : ($existing['qc_entry_id'] ?? null),
                    'cases_count' => max(0, (int)($input['cases_count'] ?? 0)),
                    'pallets_count' => max(0, (int)($input['pallets_count'] ?? 0)),
                ], $context, $existing);
                $action = 'updated';
            } else {
                $dispatchEntryId = DispatchEntryService::create([
                    'dispatch_date' => $dispatchDate,
                    'daily_order_id' => null,
                    'production_plan_id' => (int)($entry['production_plan_id'] ?? 0) > 0 ? (int)$entry['production_plan_id'] : null,
                    'production_entry_id' => (int)$entry['id'],
                    'qc_entry_id' => (int)$admission['qc_entry_id'] > 0 ? (int)$admission['qc_entry_id'] : null,
                    'product_id' => $productId,
                    'dispatchable_qty' => $quantity,
                    'destination' => trim((string)($input['destination'] ?? '')),
                    'dispatch_type' => 'Preparation',
                    'dispatch_status' => 'Draft',
                    'approval_status' => 'Draft',
                    'remarks' => trim((string)($input['remarks'] ?? $input['note'] ?? '')),
                    'status_reason' => 'Draft preparation',
                    'status_note' => 'Created through the governed preparation workflow.',
                    'cases_count' => max(0, (int)($input['cases_count'] ?? 0)),
                    'pallets_count' => max(0, (int)($input['pallets_count'] ?? 0)),
                    'last_transition_at' => date('Y-m-d H:i:s'),
                    'status_updated_by' => (int)((Auth::user()['id'] ?? 0) ?: 0) ?: null,
                ], $context);
                DispatchWorkflow::recordTransition($dispatchEntryId, [
                    'from_status' => null,
                    'to_status' => DispatchWorkflow::STATUS_DRAFT,
                    'transition_reason' => 'Draft preparation',
                    'transition_note' => 'Created through the governed preparation workflow.',
                    'performed_by' => (int)((Auth::user()['id'] ?? 0) ?: 0) ?: null,
                    'performed_at' => date('Y-m-d H:i:s'),
                ]);
            }

            $audit = AuditLogService::logEvent(
                \Plugins\Workflow\Services\WorkflowPolicy::MODULE_DISPATCH_ENTRY,
                $dispatchEntryId,
                AuditLogService::EVENT_LIFECYCLE,
                $action === 'created' ? AuditLogService::ACTION_CREATED : AuditLogService::ACTION_UPDATED,
                Auth::user(),
                [
                    'app' => 'manufacturing',
                    'module' => 'dispatch',
                    'new_state' => 'Draft',
                    'note' => 'Draft dispatch preparation ' . $action . '.',
                ]
            );
            if (!($audit['ok'] ?? false)) {
                throw new \RuntimeException('Dispatch preparation audit evidence could not be recorded.');
            }

            if (!$db->commit()) {
                throw new \RuntimeException('Could not commit the dispatch preparation transaction.');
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
            'dispatch_entry_id' => $dispatchEntryId,
            'action' => $action,
            'product_id' => $productId,
            'dispatch_date' => $dispatchDate,
            'dispatchable_qty' => $quantity,
            'cases_count' => max(0, (int)($input['cases_count'] ?? 0)),
            'pallets_count' => max(0, (int)($input['pallets_count'] ?? 0)),
            'note' => trim((string)($input['note'] ?? $input['remarks'] ?? '')),
        ];
    }

    /**
     * Normalize the existing assignment scope contract for dispatch
     * preparation. Missing, partial, unavailable or malformed context is an
     * explicit denial; only a resolved scope with both machine and Product
     * arrays (possibly empty) is admissible.
     *
     * @param array<string,mixed>|null $context
     * @return array{denied:bool,can_mutate:bool,machine_ids:array<int,int>,part_ids:array<int,int>}
     */
    public static function normalizeAssignmentScope(?array $context): array
    {
        $denied = ['denied' => true, 'can_mutate' => false, 'machine_ids' => [], 'part_ids' => []];
        if (!is_array($context) || !array_key_exists('scope', $context) || !is_array($context['scope'])) {
            return $denied;
        }
        $raw = $context['scope'];
        // The established contract requires both scope arrays; a partial
        // scope is treated as unresolved, not as unrestricted.
        if (!array_key_exists('machine_ids', $raw) || !array_key_exists('part_ids', $raw)) {
            return $denied;
        }
        $normalized = [];
        foreach (['machine_ids', 'part_ids'] as $key) {
            $values = $raw[$key];
            if (!is_array($values)) {
                return $denied;
            }
            $out = [];
            foreach ($values as $value) {
                if ((is_int($value) || is_string($value)) && (string)$value === '-1') {
                    return $denied;
                }
                if (is_int($value) && $value > 0) {
                    $out[] = $value;
                    continue;
                }
                if (is_string($value) && preg_match('/^[1-9][0-9]*$/', $value) === 1) {
                    $out[] = (int)$value;
                    continue;
                }
                return $denied;
            }
            $normalized[$key] = array_values(array_unique($out));
        }

        $profiles = array_map(static fn($v): string => strtolower(trim((string)$v)), (array)($context['access_profiles'] ?? []));
        $roles = array_map(static fn($v): string => strtolower(trim((string)$v)), (array)($context['app_roles'] ?? []));
        $duties = $context['duty_codes'] ?? [];
        $duties = is_string($duties)
            ? (preg_split('/\s*,\s*/', strtolower(trim($duties))) ?: [])
            : array_map(static fn($v): string => strtolower(trim((string)$v)), (array)$duties);
        $nonMutating = array_intersect(['readonly_observer', 'read_only', 'display', 'materials_readonly'], array_merge($profiles, $roles, $duties)) !== [];

        return [
            'machine_ids' => $normalized['machine_ids'],
            'part_ids' => $normalized['part_ids'],
            'denied' => false,
            'can_mutate' => !$nonMutating,
        ];
    }

    private static function dispatchDate(array $input): string
    {
        $date = trim((string)($input['dispatch_date'] ?? ''));
        if ($date === '' || preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
            throw new DispatchPreparationException('A valid dispatch date is required.');
        }
        return $date;
    }

    private static function positiveQuantity(mixed $value): ?float
    {
        if (is_int($value) || is_float($value)) {
            $quantity = (float)$value;
        } elseif (is_string($value) && is_numeric(trim($value))) {
            $quantity = (float)trim($value);
        } else {
            return null;
        }
        return is_finite($quantity) && $quantity > 0 ? round($quantity, 2) : null;
    }

    private static function positiveId(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value > 0 ? $value : null;
        }
        if (!is_string($value)) {
            return null;
        }
        $trimmed = trim($value);
        if (preg_match('/^[1-9][0-9]*$/', $trimmed) !== 1) {
            return null;
        }
        $id = filter_var($trimmed, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $id === false ? null : (int)$id;
    }
}
