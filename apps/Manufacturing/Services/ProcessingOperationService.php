<?php

declare(strict_types=1);

namespace Apps\Manufacturing\Services;

use App\Core\Auth;
use App\Core\DB;
use Plugins\MaterialManagement\Services\MaterialManagementService;

require_once APP_ROOT . '/apps/Manufacturing/modules/MaterialManagement/Services/MaterialManagementService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/QCEntries/Services/QcEntryRecordingService.php';
require_once APP_ROOT . '/apps/Manufacturing/Services/ProductionOperationService.php';
require_once APP_ROOT . '/apps/Catalog/Services/ProductOrganizationScope.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/Workflow/Services/WorkflowRegistry.php';

/**
 * Responsibility: Confined Processing operator boundary — assembly
 * and QC-plan projections plus transactional locked mutations
 * (create/approve/adjust) delegated to DemandEngineService and the
 * QC recording services.
 * Layer: Apps\Manufacturing\Services
 * Dependencies: MaterialManagementService, QcEntryRecordingService,
 * ProductionOperationService scope, Catalog ProductOrganizationScope,
 * WorkflowRegistry.
 * Authorization: separate assembly/qc lane authority from the
 * resolved operator scope; mutations revalidate scope, module
 * authority, product organization membership, and current record
 * state under lock before delegating.
 * Key Side Effects: mutations run inside the delegated services'
 * transactions; projections are read-only and never initialize schema.
 * Tables: mfg_part_demands (assembly), qc_plans/qc_entries (QC).
 */
final class ProcessingOperationService
{
    /**
     * Expose the established operator read authority to owner adapters.
     * This is the same assignment, module, lane, and part-scope decision used
     * by the Processing operator projection and mutation boundary.
     *
     * @return array{part_ids:array<int,int>,denied:bool,can_mutate:bool,assembly_allowed:bool,qc_allowed:bool}|null
     */
    public static function operatorReadScope(?array $user): ?array
    {
        return self::operatorScope($user);
    }

    /**
     * Read-only operator projection. Scope is resolved before any query and
     * the projection deliberately does not call schema initializers.
     *
     * @return array<string,mixed>
     */
    public static function operatorFocus(string $date, ?array $user, int $selectedProductId = 0, string $dashboardType = 'operator'): array
    {
        $today = date('Y-m-d');
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? $date : $today;
        $toDate = date('Y-m-d', strtotime($date . ' +14 days'));
        $scope = self::operatorScope($user);
        $empty = [
            'authorized' => false,
            'can_mutate' => false,
            'selected_date' => $date,
            'selected_product_id' => 0,
            'products' => [],
            'assembly_rows' => [],
            'qc_rows' => [],
            'assembly_allowed' => false,
            'qc_allowed' => false,
        ];
        if ($scope === null || $scope['denied']) {
            return $empty;
        }

        // Processing is a mixed surface. A user may be authorized for one
        // lane without being authorized for the other; never project either
        // lane when its existing module authority is absent.
        if (!$scope['assembly_allowed'] && !$scope['qc_allowed']) {
            return $empty;
        }

        try {
            $memberOrganizationIds = self::memberOrganizationIdsForUser($user);
            [$productWhere, $productParams] = self::productScopeSql($scope['part_ids']);
            $productOrgParams = $productParams;
            $productOrgSql = self::productOrgPredicateFromIds($memberOrganizationIds, 'organization_id', $productOrgParams);
            $products = DB::fetchAll(
                "SELECT id, parts_name, parts_number
                 FROM products
                 WHERE {$productWhere}{$productOrgSql}
                 ORDER BY parts_name ASC, id ASC
                 LIMIT 300",
                $productOrgParams
            );
            $allowedProductIds = array_values(array_filter(array_map(static fn (array $row): int => (int)($row['id'] ?? 0), $products), static fn (int $id): bool => $id > 0));
            if ($selectedProductId > 0 && !in_array($selectedProductId, $allowedProductIds, true)) {
                $selectedProductId = 0;
            }

            $assemblyRows = [];
            if ($scope['assembly_allowed']) {
                $assemblySql =
                    "SELECT d.id, d.product_id, d.demand_date, d.status,
                            COALESCE(d.approved_qty, d.adjusted_qty, d.system_qty, 0) AS planned_qty,
                            COALESCE(NULLIF(TRIM(p.parts_name), ''), CONCAT('Part #', d.product_id)) AS part_name,
                            COALESCE(NULLIF(TRIM(p.parts_number), ''), '-') AS part_number,
                            CASE WHEN ? = 'assembly_leader' THEN
                                CASE LOWER(COALESCE(d.status, 'calculated')) WHEN 'approved' THEN 0 WHEN 'adjusted' THEN 1 ELSE 2 END
                            ELSE CASE LOWER(COALESCE(d.status, 'calculated')) WHEN 'adjusted' THEN 0 WHEN 'approved' THEN 1 ELSE 2 END END AS role_sort
                     FROM mfg_part_demands d INNER JOIN products p ON p.id = d.product_id
                     WHERE d.demand_type = 'assembly' AND d.demand_date BETWEEN ? AND ?";
                // Apply the scope predicate before ordering and the result limit.
                $assemblyParams = [$dashboardType, $date, $toDate];
                if ($scope['part_ids'] !== []) {
                    $ph = implode(',', array_fill(0, count($scope['part_ids']), '?'));
                    $assemblySql .= " AND d.product_id IN ({$ph})";
                    array_push($assemblyParams, ...$scope['part_ids']);
                }
                if ($selectedProductId > 0) {
                    $assemblySql .= ' AND d.product_id = ?';
                    $assemblyParams[] = $selectedProductId;
                }
                $assemblySql .= self::productOrgPredicateFromIds($memberOrganizationIds, 'p.organization_id', $assemblyParams);
                $assemblySql .= ' ORDER BY role_sort ASC, d.demand_date ASC, d.id DESC LIMIT 40';
                $assemblyRows = DB::fetchAll($assemblySql, $assemblyParams);
            }

            $qcRows = [];
            if ($scope['qc_allowed']) {
                $qcParams = [$dashboardType, $date, $toDate];
                $qcSql =
                    "SELECT q.id, q.product_id, q.plan_date, q.status, q.priority,
                            COALESCE(q.planned_qty, 0) AS planned_qty,
                            COALESCE(NULLIF(TRIM(p.parts_name), ''), CONCAT('Part #', q.product_id)) AS part_name,
                            COALESCE(NULLIF(TRIM(p.parts_number), ''), '-') AS part_number,
                            CASE WHEN ? = 'qc_leader' THEN
                                CASE LOWER(COALESCE(q.status, 'system generated')) WHEN 'system generated' THEN 0 WHEN 'verified by qc' THEN 1 WHEN 'adjusted by qc' THEN 2 ELSE 3 END
                            ELSE CASE LOWER(COALESCE(q.priority, 'normal')) WHEN 'critical' THEN 0 WHEN 'high' THEN 1 WHEN 'medium' THEN 2 WHEN 'normal' THEN 3 ELSE 4 END END AS role_sort
                     FROM qc_plans q INNER JOIN products p ON p.id = q.product_id
                     WHERE q.plan_date BETWEEN ? AND ?";
                if ($scope['part_ids'] !== []) {
                    $ph = implode(',', array_fill(0, count($scope['part_ids']), '?'));
                    $qcSql .= " AND q.product_id IN ({$ph})";
                    array_push($qcParams, ...$scope['part_ids']);
                }
                if ($selectedProductId > 0) {
                    $qcSql .= ' AND q.product_id = ?';
                    $qcParams[] = $selectedProductId;
                }
                $qcSql .= self::productOrgPredicateFromIds($memberOrganizationIds, 'p.organization_id', $qcParams);
                $qcSql .= ' ORDER BY role_sort ASC, q.plan_date ASC, q.id DESC LIMIT 40';
                $qcRows = DB::fetchAll($qcSql, $qcParams);
            }

            return [
                'authorized' => true,
                'can_mutate' => $scope['can_mutate'],
                'assembly_allowed' => $scope['assembly_allowed'],
                'qc_allowed' => $scope['qc_allowed'],
                'selected_date' => $date,
                'selected_product_id' => $selectedProductId,
                'products' => $products,
                'assembly_rows' => $assemblyRows,
                'qc_rows' => $qcRows,
            ];
        } catch (\Throwable) {
            return $empty;
        }
    }

    /**
     * Current-plan planned-machine authority for confined QC guards
     * (OH-MFG-HANDOFF-CONTINUITY-01 correction): the authoritative
     * persisted ProductionPlan row — locked inside the shared recording /
     * governance transactions, or the independently admitted selected plan
     * in presentation — must carry a positive machine identity in exact
     * plan/organization/Product parity with the entry, and that current
     * machine must fall inside the production assignment scope. The
     * entry's stored planned-machine snapshot is historical evidence and
     * never substitutes for current plan admission; missing plan evidence
     * fails closed.
     *
     * @param array<string,mixed> $entryRow
     * @param array<string,mixed>|null $planRow
     * @param array<int,int> $machineIds
     */
    private static function plannedMachineAllowed(array $entryRow, ?array $planRow, array $machineIds): bool
    {
        if (!is_array($planRow)) {
            return false;
        }
        $planId = (int)($planRow['id'] ?? 0);
        $entryPlanId = (int)($entryRow['production_plan_id'] ?? 0);
        if ($planId <= 0 || ($entryPlanId > 0 && $entryPlanId !== $planId)) {
            return false;
        }
        $entryOrganizationId = (int)($entryRow['organization_id'] ?? 0);
        $planOrganizationId = (int)($planRow['organization_id'] ?? 0);
        if ($planOrganizationId <= 0
            || ($entryOrganizationId > 0 && $entryOrganizationId !== $planOrganizationId)) {
            return false;
        }
        $planProductId = (int)($planRow['product_id'] ?? 0);
        $entryProductId = (int)($entryRow['product_id'] ?? 0);
        if ($planProductId <= 0 || $entryProductId !== $planProductId) {
            return false;
        }
        $plannedMachineId = (int)($planRow['machine_id'] ?? 0);
        if ($plannedMachineId <= 0) {
            return false;
        }

        return $machineIds === [] || in_array($plannedMachineId, $machineIds, true);
    }

    /**
     * Pure confined exact-inspection guard decision
     * (OH-MFG-OPERATOR-QC-RECORDING-01): evaluated against the locked
     * ProductionEntry row plus already-resolved scopes. QC capability comes
     * from the established Processing operator scope (`qc_allowed` +
     * `can_mutate`); Product assignment from that same scope; current
     * planned-machine assignment from the authoritative persisted plan row
     * and actual-machine assignment from the production scope; membership
     * is proven by the
     * caller before this decision. Cancelled execution is never eligible
     * for new confined inspections; Draft/Open/Posted follow the existing
     * traceability admission (which has no status predicate).
     *
     * @param array<string,mixed> $entryRow
     * @param array<string,mixed>|null $processingScope
     * @param array<string,mixed>|null $productionScope
     * @return array{allowed:bool,reason:string}
     */
    public static function qcRecordingGuardDecision(array $entryRow, ?array $processingScope, ?array $productionScope, bool $evidenceAuthorized = false, ?array $planRow = null): array
    {
        if (!is_array($processingScope) || !empty($processingScope['denied'])
            || empty($processingScope['can_mutate']) || empty($processingScope['qc_allowed'])) {
            return ['allowed' => false, 'reason' => 'operator_qc_recording_unauthorized'];
        }
        if (!is_array($productionScope) || !empty($productionScope['denied']) || empty($productionScope['can_mutate'])) {
            return ['allowed' => false, 'reason' => 'operator_qc_recording_unauthorized'];
        }
        if (!$evidenceAuthorized) {
            return ['allowed' => false, 'reason' => 'operator_qc_recording_evidence_denied'];
        }
        $status = strtolower(trim((string)($entryRow['status'] ?? '')));
        if ($status === 'cancelled') {
            return ['allowed' => false, 'reason' => 'operator_qc_recording_cancelled'];
        }
        if (!in_array($status, ['draft', 'open', 'posted'], true)) {
            return ['allowed' => false, 'reason' => 'operator_qc_recording_lifecycle_ineligible'];
        }
        $productId = (int)($entryRow['product_id'] ?? 0);
        $processingPartIds = array_map('intval', (array)($processingScope['part_ids'] ?? []));
        if ($processingPartIds !== [] && !in_array($productId, $processingPartIds, true)) {
            return ['allowed' => false, 'reason' => 'operator_qc_recording_product_not_assigned'];
        }
        $productionPartIds = array_map('intval', (array)($productionScope['part_ids'] ?? []));
        if ($productionPartIds !== [] && !in_array($productId, $productionPartIds, true)) {
            return ['allowed' => false, 'reason' => 'operator_qc_recording_product_not_assigned'];
        }
        $machineIds = array_map('intval', (array)($productionScope['machine_ids'] ?? []));
        if (!self::plannedMachineAllowed($entryRow, $planRow, $machineIds)) {
            return ['allowed' => false, 'reason' => 'operator_qc_recording_machine_not_assigned'];
        }
        $machineId = (int)($entryRow['machine_id'] ?? 0);
        if ($machineIds !== [] && !in_array($machineId, $machineIds, true)) {
            return ['allowed' => false, 'reason' => 'operator_qc_recording_machine_not_assigned'];
        }

        return ['allowed' => true, 'reason' => ''];
    }

    /**
     * Confined exact-entry inspection facade. Establishes QC capability,
     * production assignment context, persisted organization membership, and
     * lifecycle eligibility before delegating to the one authoritative
     * exact-inspection operation, whose in-transaction guard re-evaluates
     * assignment against the locked entry row. Product, organization and
     * plan identities derive from the persisted execution chain; entry
     * status is server-fixed to the existing Open initial state. No new
     * approval, posting, or inventory authority is granted.
     *
     * @param array<string,mixed> $input
     * @return array{state:string,qc_entry_id:int,ledger_posted:bool,coverage_error:?string,post_commit_error:?string}
     */
    public static function recordOperatorQcInspection(array $input, ?array $user): array
    {
        $entryId = ProductionOperationService::normalizeOperatorId($input['production_entry_id'] ?? null);
        if ($entryId === null) {
            throw new \RuntimeException('operator_qc_recording_invalid_entry');
        }

        $processingScope = self::operatorScope($user);
        if (!is_array($processingScope) || !empty($processingScope['denied'])
            || empty($processingScope['can_mutate']) || empty($processingScope['qc_allowed'])) {
            throw new \RuntimeException('operator_qc_recording_unauthorized');
        }
        $productionScope = ProductionOperationService::operatorAssignmentScope($user);
        if (!is_array($productionScope) || !empty($productionScope['denied']) || empty($productionScope['can_mutate'])) {
            throw new \RuntimeException('operator_qc_recording_unauthorized');
        }

        // Targeting read only: organization derivation for membership
        // resolution. Locked-row revalidation inside the recording
        // transaction remains authoritative.
        $targetRow = DB::fetchOne(
            'SELECT organization_id, product_id, machine_id, status FROM production_entries WHERE id=? LIMIT 1',
            [$entryId]
        );
        if (!is_array($targetRow)) {
            throw new \RuntimeException('operator_qc_recording_invalid_entry');
        }
        $organizationId = ProductionOperationService::normalizeOperatorId($targetRow['organization_id'] ?? null);
        if ($organizationId === null) {
            throw new \RuntimeException('operator_qc_recording_invalid_entry');
        }
        if (strtolower(trim((string)($targetRow['status'] ?? ''))) === 'cancelled') {
            throw new \RuntimeException('operator_qc_recording_cancelled');
        }

        $membership = \Apps\Catalog\Services\ProductOrganizationScope::resolve(
            $organizationId,
            static fn (): ?array => $user
        );
        $membershipContext = $membership['context'] ?? null;
        if (($membership['allowed'] ?? false) !== true
            || !$membershipContext instanceof \Apps\Platform\Services\OrganizationMembershipContext
            || $membershipContext->organizationId() !== $organizationId) {
            throw new \RuntimeException('operator_qc_recording_not_member');
        }

        // Explicit QC-plan linkage: an invalid explicit reference fails
        // closed (never silently falls back to unlinked recording).
        $qcPlanIdRaw = $input['qc_plan_id'] ?? null;
        $qcPlanId = $qcPlanIdRaw === null || $qcPlanIdRaw === '' ? 0 : ProductionOperationService::normalizeOperatorId($qcPlanIdRaw);
        if ($qcPlanId === null) {
            throw new \RuntimeException('operator_qc_plan_invalid');
        }
        if ($qcPlanId > 0) {
            $qcPlanTarget = DB::fetchOne(
                'SELECT id, product_id, daily_order_id, production_entry_id, status FROM qc_plans WHERE id = ? LIMIT 1',
                [$qcPlanId]
            );
            if (!is_array($qcPlanTarget)) {
                throw new \RuntimeException('operator_qc_plan_not_found');
            }
            if ((int)($qcPlanTarget['product_id'] ?? 0) !== (int)($targetRow['product_id'] ?? 0)) {
                throw new \RuntimeException('operator_qc_plan_mismatch');
            }
            if ((int)($qcPlanTarget['production_entry_id'] ?? 0) > 0
                && (int)($qcPlanTarget['production_entry_id'] ?? 0) !== $entryId) {
                throw new \RuntimeException('operator_qc_plan_mismatch');
            }
            if (in_array(strtolower(trim((string)($qcPlanTarget['status'] ?? ''))), ['closed', 'completed', 'cancelled', 'canceled'], true)) {
                throw new \RuntimeException('operator_qc_plan_ineligible');
            }
        }

        $data = [
            'qc_plan_id' => $qcPlanId,
            'daily_order_id' => 0,
            'production_plan_id' => 0,
            'production_entry_id' => $entryId,
            'organization_id' => $organizationId,
            'product_id' => (int)($targetRow['product_id'] ?? 0),
            'qc_type' => trim((string)($input['qc_type'] ?? '')) !== '' ? trim((string)$input['qc_type']) : 'Final',
            'checked_qty' => $input['checked_qty'] ?? null,
            'pass_qty' => $input['pass_qty'] ?? null,
            'fail_qty' => $input['fail_qty'] ?? null,
            'status' => 'Open',
            'remarks' => trim((string)($input['remarks'] ?? '')),
        ];

        $evidenceAuthorized = false;
        try {
            $evidenceAuthorized = \App\Core\AclPolicy::canAny(['qc_entries.leader.view'], $user);
        } catch (\Throwable) {
            $evidenceAuthorized = false;
        }

        $guard = static function (array $link, array $lockedEntry, ?array $lockedPlan = null) use ($processingScope, $productionScope, $evidenceAuthorized, $qcPlanId): void {
            $decision = self::qcRecordingGuardDecision($lockedEntry, $processingScope, $productionScope, $evidenceAuthorized, $lockedPlan);
            if (!$decision['allowed']) {
                throw new \RuntimeException($decision['reason']);
            }
            if ($qcPlanId > 0) {
                // Authoritative in-transaction revalidation under the QC
                // plan row lock (service transaction is already open).
                $qcPlan = DB::fetchOne(
                    'SELECT id, product_id, daily_order_id, production_entry_id, status FROM qc_plans WHERE id = ? FOR UPDATE',
                    [$qcPlanId]
                );
                if (!is_array($qcPlan)) {
                    throw new \RuntimeException('operator_qc_plan_not_found');
                }
                if ((int)($qcPlan['product_id'] ?? 0) !== (int)($link['product_id'] ?? 0)) {
                    throw new \RuntimeException('operator_qc_plan_mismatch');
                }
                if ((int)($qcPlan['production_entry_id'] ?? 0) > 0
                    && (int)($qcPlan['production_entry_id'] ?? 0) !== (int)($lockedEntry['id'] ?? 0)) {
                    throw new \RuntimeException('operator_qc_plan_mismatch');
                }
                if (in_array(strtolower(trim((string)($qcPlan['status'] ?? ''))), ['closed', 'completed', 'cancelled', 'canceled'], true)) {
                    throw new \RuntimeException('operator_qc_plan_ineligible');
                }
                if ((int)($qcPlan['daily_order_id'] ?? 0) > 0) {
                    $referenceMatches = is_array($lockedPlan)
                        && trim((string)($lockedPlan['reference_doctype'] ?? '')) === 'DailyOrder'
                        && (int)($lockedPlan['reference_name'] ?? 0) === (int)($qcPlan['daily_order_id'] ?? 0);
                    if (!$referenceMatches) {
                        throw new \RuntimeException('operator_qc_plan_mismatch');
                    }
                }
            }
        };

        return \Plugins\QCEntries\Services\QcEntryRecordingService::recordExactInspection($input, $data, $guard);
    }

    /**
     * Pure confined QC-governance guard decision
     * (OH-MFG-OPERATOR-QC-APPROVAL-01): evaluated against the locked
     * ProductionEntry row inside the shared governance transaction.
     * Capability, evidence authority, and the requested action's registry
     * permission intersect here; Product assignment must hold in both the
     * Processing QC scope and the production scope; planned-machine
     * assignment follows the current persisted plan (not the entry's
     * historical snapshot) and actual-machine assignment follows the
     * production scope (empty scope lists
     * keep their established unrestricted meaning, but a positive planned
     * machine identity is always required). The recording lifecycle
     * predicate is deliberately NOT reused: governance eligibility is
     * owned by the workflow engine and the QC row's established approval
     * preconditions, which is the contract the administrative path uses;
     * no ProductionEntry status is inspected here.
     *
     * @param array<string,mixed> $entryRow
     * @param array<string,mixed>|null $processingScope
     * @param array<string,mixed>|null $productionScope
     * @return array{allowed:bool,reason:string}
     */
    public static function qcApprovalGuardDecision(array $entryRow, ?array $processingScope, ?array $productionScope, bool $evidenceAuthorized, bool $actionAuthorized, ?array $planRow = null): array
    {
        if (!is_array($processingScope) || !empty($processingScope['denied'])
            || empty($processingScope['can_mutate']) || empty($processingScope['qc_allowed'])) {
            return ['allowed' => false, 'reason' => 'operator_qc_approval_unauthorized'];
        }
        if (!is_array($productionScope) || !empty($productionScope['denied']) || empty($productionScope['can_mutate'])) {
            return ['allowed' => false, 'reason' => 'operator_qc_approval_unauthorized'];
        }
        if (!$evidenceAuthorized) {
            return ['allowed' => false, 'reason' => 'operator_qc_approval_evidence_denied'];
        }
        if (!$actionAuthorized) {
            return ['allowed' => false, 'reason' => 'operator_qc_approval_action_denied'];
        }
        $productId = (int)($entryRow['product_id'] ?? 0);
        $processingPartIds = array_map('intval', (array)($processingScope['part_ids'] ?? []));
        if ($processingPartIds !== [] && !in_array($productId, $processingPartIds, true)) {
            return ['allowed' => false, 'reason' => 'operator_qc_approval_product_not_assigned'];
        }
        $productionPartIds = array_map('intval', (array)($productionScope['part_ids'] ?? []));
        if ($productionPartIds !== [] && !in_array($productId, $productionPartIds, true)) {
            return ['allowed' => false, 'reason' => 'operator_qc_approval_product_not_assigned'];
        }
        $machineIds = array_map('intval', (array)($productionScope['machine_ids'] ?? []));
        if (!self::plannedMachineAllowed($entryRow, $planRow, $machineIds)) {
            return ['allowed' => false, 'reason' => 'operator_qc_approval_machine_not_assigned'];
        }
        $machineId = (int)($entryRow['machine_id'] ?? 0);
        if ($machineIds !== [] && !in_array($machineId, $machineIds, true)) {
            return ['allowed' => false, 'reason' => 'operator_qc_approval_machine_not_assigned'];
        }

        return ['allowed' => true, 'reason' => ''];
    }

    /**
     * Registry permission for one QC governance action ('' when the action
     * is not a registered QCEntry transition).
     */
    private static function qcApprovalRegistryPermission(string $action): string
    {
        $definition = \Plugins\Workflow\Services\WorkflowRegistry::entity(
            \Plugins\Workflow\Services\WorkflowRegistry::ENTITY_QC_ENTRY
        );
        $transitions = is_array($definition['transitions'] ?? null) ? $definition['transitions'] : [];

        return trim((string)($transitions[$action]['permission'] ?? ''));
    }

    /**
     * Presentation-only governance availability for one confined evidence
     * row: the complete confined authority intersection (guard) plus the
     * engine's current-state derivation and the registry's per-action
     * from-state/permission/reason rules. This calculation never grants
     * mutation authority — the POST facade and the shared operation
     * revalidate everything against locked evidence. Schema initialization
     * is deliberately not invoked on this read path.
     *
     * @param array<string,mixed> $evidenceRow Row from the exact-linked read model.
     * @param array<string,mixed> $entryRow Locked-entry-shaped recorded entry fields.
     * @param array<string,bool> $actionAuthorized Per-action registry permission outcomes.
     * @return array{locked:bool,actions:array<int,array{action:string,requires_reason:bool,requires_note:bool,required_permission:string}>}
     */
    public static function operatorQcApprovalActions(array $evidenceRow, array $entryRow, ?array $processingScope, ?array $productionScope, bool $evidenceAuthorized, array $actionAuthorized, bool $unlockOverrideAuthorized, ?array $planRow = null): array
    {
        $record = [
            'workflow_state' => $evidenceRow['workflow_state'] ?? '',
            'approval_status' => $evidenceRow['approval_status'] ?? '',
            'status' => $evidenceRow['qc_status'] ?? $evidenceRow['status'] ?? '',
            'locked_at' => $evidenceRow['locked_at'] ?? '',
        ];
        $locked = \Plugins\Workflow\Services\WorkflowPolicy::isLocked(
            \Plugins\Workflow\Services\WorkflowPolicy::MODULE_QC_ENTRY,
            $record
        );

        $guard = self::qcApprovalGuardDecision($entryRow, $processingScope, $productionScope, $evidenceAuthorized, true, $planRow);
        if (!$guard['allowed']) {
            return ['locked' => $locked, 'actions' => []];
        }

        $state = \Plugins\Workflow\Services\WorkflowTransitionEngine::currentState(
            \Plugins\Workflow\Services\WorkflowRegistry::ENTITY_QC_ENTRY,
            $record
        );
        $definition = \Plugins\Workflow\Services\WorkflowRegistry::entity(
            \Plugins\Workflow\Services\WorkflowRegistry::ENTITY_QC_ENTRY
        );
        $transitions = is_array($definition['transitions'] ?? null) ? $definition['transitions'] : [];

        $actions = [];
        foreach (['submit', 'approve', 'reject', 'reopen', 'finalize', 'cancel'] as $action) {
            $rule = is_array($transitions[$action] ?? null) ? $transitions[$action] : null;
            if ($rule === null || empty($actionAuthorized[$action])) {
                continue;
            }
            $fromStates = array_map(
                static fn (mixed $value): string => strtolower(trim((string)$value)),
                (array)($rule['from'] ?? [])
            );
            if (!in_array($state, $fromStates, true)) {
                continue;
            }
            $actions[] = [
                'action' => $action,
                'requires_reason' => (bool)($rule['reason_required'] ?? false),
                'requires_note' => (bool)($rule['note_required'] ?? false),
                'required_permission' => trim((string)($rule['permission'] ?? '')),
            ];
        }

        if ($unlockOverrideAuthorized && $locked) {
            $actions[] = [
                'action' => 'unlock_override',
                'requires_reason' => true,
                'requires_note' => false,
                'required_permission' => '',
            ];
        }

        return ['locked' => $locked, 'actions' => $actions];
    }

    /**
     * Confined QC governance facade (OH-MFG-OPERATOR-QC-APPROVAL-01).
     * Establishes the complete confined authority intersection — Processing
     * QC mutation capability, production assignment scope, evidence
     * authority, the requested action's registry permission (plus the
     * lock-override contract for unlock_override), persisted organization
     * membership, and exact persisted linkage — then delegates to the one
     * shared QcEntryRecordingService::transitionQcInspection() operation,
     * whose locked-row guard re-evaluates assignment against the
     * authoritative locked evidence. Submitted Product, machine,
     * organization, plan, and entry identities are never trusted as
     * authority: the persisted QC row's linkage is authoritative and a
     * contradictory submitted entry identity fails closed. No downstream
     * posting, disposition, inventory, or dispatch authority is implied.
     *
     * @param array<string,mixed> $input
     * @return array{ok:true,qc_entry_id:int,production_entry_id:int,action:string,requested_action:string,from_state:string,to_state:string}
     */
    public static function approveOperatorQcInspection(array $input, ?array $user): array
    {
        $qcEntryId = ProductionOperationService::normalizeOperatorId($input['qc_entry_id'] ?? null);
        if ($qcEntryId === null) {
            throw new \RuntimeException('operator_qc_approval_invalid');
        }

        $rawAction = is_scalar($input['action'] ?? null) ? strtolower(trim((string)$input['action'])) : '';
        if (!in_array($rawAction, ['submit', 'approve', 'reject', 'reopen', 'finalize', 'cancel', 'unlock_override'], true)) {
            throw new \RuntimeException('operator_qc_approval_invalid');
        }
        $unlockOverride = $rawAction === 'unlock_override';
        $engineAction = $unlockOverride ? 'reopen' : $rawAction;

        $reasonRaw = $input['reason'] ?? '';
        $noteRaw = $input['note'] ?? '';
        if (($reasonRaw !== null && !is_scalar($reasonRaw)) || ($noteRaw !== null && !is_scalar($noteRaw))) {
            throw new \RuntimeException('operator_qc_approval_invalid');
        }
        $reason = trim((string)($reasonRaw ?? ''));
        $note = trim((string)($noteRaw ?? ''));

        $processingScope = self::operatorScope($user);
        if (!is_array($processingScope) || !empty($processingScope['denied'])
            || empty($processingScope['can_mutate']) || empty($processingScope['qc_allowed'])) {
            throw new \RuntimeException('operator_qc_approval_unauthorized');
        }
        $productionScope = ProductionOperationService::operatorAssignmentScope($user);
        if (!is_array($productionScope) || !empty($productionScope['denied']) || empty($productionScope['can_mutate'])) {
            throw new \RuntimeException('operator_qc_approval_unauthorized');
        }

        $evidenceAuthorized = false;
        try {
            $evidenceAuthorized = \App\Core\AclPolicy::canAny(['qc_entries.leader.view'], $user);
        } catch (\Throwable) {
            $evidenceAuthorized = false;
        }
        if (!$evidenceAuthorized) {
            throw new \RuntimeException('operator_qc_approval_evidence_denied');
        }

        $actionAuthorized = false;
        try {
            $permission = self::qcApprovalRegistryPermission($engineAction);
            $actionAuthorized = $permission !== '' && \App\Core\AclPolicy::can($permission, $user);
            if ($unlockOverride && $actionAuthorized) {
                $actionAuthorized = \Plugins\Workflow\Services\WorkflowPolicy::canOverrideLock(
                    \Plugins\Workflow\Services\WorkflowPolicy::MODULE_QC_ENTRY,
                    $user
                );
            }
        } catch (\Throwable) {
            $actionAuthorized = false;
        }
        if (!$actionAuthorized) {
            throw new \RuntimeException('operator_qc_approval_action_denied');
        }

        // Persisted linkage is authoritative. A confined request can never
        // target an unlinked inspection, and a contradictory submitted
        // entry identity fails closed.
        $persistedQc = DB::fetchOne(
            'SELECT id, production_entry_id, production_plan_id, product_id FROM qc_entries WHERE id=? LIMIT 1',
            [$qcEntryId]
        );
        if (!is_array($persistedQc)) {
            throw new \RuntimeException('operator_qc_approval_invalid');
        }
        $persistedEntryId = ProductionOperationService::normalizeOperatorId($persistedQc['production_entry_id'] ?? null);
        if ($persistedEntryId === null) {
            throw new \RuntimeException('operator_qc_approval_unlinked');
        }
        $submittedEntryRaw = $input['production_entry_id'] ?? null;
        if ($submittedEntryRaw !== null && $submittedEntryRaw !== '') {
            $submittedEntryId = ProductionOperationService::normalizeOperatorId($submittedEntryRaw);
            if ($submittedEntryId === null || $submittedEntryId !== $persistedEntryId) {
                throw new \RuntimeException('operator_qc_approval_invalid');
            }
        }

        // Membership pre-check against the persisted chain; the shared
        // operation re-admits under lock before any mutation.
        $entryOrganizationRow = DB::fetchOne(
            'SELECT organization_id FROM production_entries WHERE id=? LIMIT 1',
            [$persistedEntryId]
        );
        $organizationId = is_array($entryOrganizationRow)
            ? ProductionOperationService::normalizeOperatorId($entryOrganizationRow['organization_id'] ?? null)
            : null;
        if ($organizationId === null) {
            throw new \RuntimeException('operator_qc_approval_invalid');
        }
        $membership = \Apps\Catalog\Services\ProductOrganizationScope::resolve(
            $organizationId,
            static fn (): ?array => $user
        );
        $membershipContext = $membership['context'] ?? null;
        if (($membership['allowed'] ?? false) !== true
            || !$membershipContext instanceof \Apps\Platform\Services\OrganizationMembershipContext
            || $membershipContext->organizationId() !== $organizationId) {
            throw new \RuntimeException('operator_qc_approval_not_member');
        }

        $guard = static function (array $link, array $lockedEntry, array $lockedQc, ?array $lockedPlan = null) use ($processingScope, $productionScope, $evidenceAuthorized, $actionAuthorized): void {
            $decision = self::qcApprovalGuardDecision($lockedEntry, $processingScope, $productionScope, $evidenceAuthorized, $actionAuthorized, $lockedPlan);
            if (!$decision['allowed']) {
                throw new \RuntimeException($decision['reason']);
            }
        };

        $result = \Plugins\QCEntries\Services\QcEntryRecordingService::transitionQcInspection(
            $qcEntryId,
            $engineAction,
            $reason,
            $note,
            $user,
            $guard,
            $unlockOverride
        );

        return [
            'ok' => true,
            'qc_entry_id' => $qcEntryId,
            'production_entry_id' => $persistedEntryId,
            'action' => (string)($result['action'] ?? $engineAction),
            'requested_action' => $rawAction,
            'from_state' => (string)($result['from_state'] ?? ''),
            'to_state' => (string)($result['to_state'] ?? ''),
        ];
    }

    /** @return array{allowed:bool,reason:string} */
    /**
     * QC leader authority from assignment context (profile/role/dashboard),
     * independent of AclPolicy's app-grant model which grants
     * qc_entries.leader.view to every manufacturing-assigned user. The ACL
     * evidence gate is additionally required above (custom denies apply).
     */
    public static function qcLeaderAuthorized(?array $user): bool
    {
        if (!is_array($user) || (int)($user['id'] ?? 0) <= 0) {
            return false;
        }
        try {
            if (!\App\Core\AclPolicy::canAny(['qc_entries.leader.view'], $user)) {
                return false;
            }
        } catch (\Throwable) {
            return false;
        }
        try {
            $context = platform_user_context_contract()->resolveUserContext($user);
        } catch (\Throwable) {
            return false;
        }
        $profiles = array_values(array_filter(array_map(static fn ($v): string => strtolower(trim((string)$v)), (array)($context['access_profiles'] ?? []))));
        $roles = array_values(array_filter(array_map(static fn ($v): string => strtolower(trim((string)$v)), (array)($context['app_roles'] ?? []))));
        $dashboardType = strtolower(trim((string)($context['dashboard_type'] ?? '')));
        return in_array('qc_coordination', $profiles, true)
            || in_array('qc_leader', $roles, true)
            || $dashboardType === 'qc_leader';
    }

    /**
     * Decide whether a confined processing mutation may proceed.
     *
     * This is the pre-write gate for assembly/QC creation and status
     * transitions: scope/module/leader checks run here, and transactional
     * callers re-evaluate against locked rows before writing. Owned products
     * require identity-matching organization membership; legacy NULL-org
     * products rely on assignment scope alone. Read-only; unknown operations
     * fail closed.
     *
     * @return array{allowed: bool, reason: string}
     */
    public static function authorizeOperatorMutation(string $operation, int $recordId, int $productId, string $newStatus, ?array $user): array
    {
        $scope = self::operatorScope($user);
        if ($scope === null || $scope['denied'] || !$scope['can_mutate']) {
            return ['allowed' => false, 'reason' => 'operator_processing_unauthorized'];
        }
        $operation = strtolower(trim($operation));
        if (in_array($operation, ['assembly_create', 'qc_create'], true)) {
            $moduleAllowed = $operation === 'assembly_create' ? $scope['assembly_allowed'] : $scope['qc_allowed'];
            if (!$moduleAllowed || $productId <= 0 || !self::productInScope($productId, $scope['part_ids'])) {
                return ['allowed' => false, 'reason' => 'operator_processing_product_denied'];
            }
            $exists = DB::fetchOne('SELECT id, organization_id FROM products WHERE id = ? LIMIT 1', [$productId]);
            if (!is_array($exists)) {
                return ['allowed' => false, 'reason' => 'operator_processing_product_missing'];
            }
            // Organization admission mirrors the qc_status branch: an
            // owned product requires identity-matching membership
            // (assignment part-scope alone must never admit foreign-org
            // products); legacy products rely on scope alone.
            $productOrganizationId = (int)($exists['organization_id'] ?? 0);
            if ($productOrganizationId > 0) {
                $membership = \Apps\Catalog\Services\ProductOrganizationScope::resolve(
                    $productOrganizationId,
                    static fn (): ?array => $user
                );
                $membershipContext = $membership['context'] ?? null;
                if (($membership['allowed'] ?? false) !== true
                    || !$membershipContext instanceof \Apps\Platform\Services\OrganizationMembershipContext
                    || $membershipContext->organizationId() !== $productOrganizationId) {
                    return ['allowed' => false, 'reason' => 'operator_processing_organization_denied'];
                }
            }
            return ['allowed' => true, 'reason' => ''];
        }
        if ($recordId <= 0) {
            return ['allowed' => false, 'reason' => 'operator_processing_record_required'];
        }
        if ($operation === 'assembly_status') {
            if (!$scope['assembly_allowed']) {
                return ['allowed' => false, 'reason' => 'operator_processing_module_denied'];
            }
            $row = DB::fetchOne('SELECT product_id, status FROM mfg_part_demands WHERE id = ? AND demand_type = ? LIMIT 1', [$recordId, 'assembly']);
            $allowed = is_array($row) && self::productInScope((int)($row['product_id'] ?? 0), $scope['part_ids'])
                && strtolower(trim($newStatus)) === 'approved'
                && in_array(strtolower(trim((string)($row['status'] ?? ''))), ['calculated', 'adjusted'], true);
            return ['allowed' => $allowed, 'reason' => $allowed ? '' : 'operator_processing_transition_denied'];
        }
        if ($operation === 'qc_status') {
            if (!$scope['qc_allowed']) {
                return ['allowed' => false, 'reason' => 'operator_processing_module_denied'];
            }
            // Verify/approve-by-authority are leader acts: the documented
            // qc_operations worker profile carries no leader approval
            // authority. AclPolicy's app-grant model gives every
            // manufacturing-assigned user qc_entries.leader.view, so the
            // leader boundary is established from assignment context
            // (qc_coordination profile / qc_leader role or dashboard) in
            // addition to the ACL evidence gate (deny overrides honored).
            if (!self::qcLeaderAuthorized($user)) {
                return ['allowed' => false, 'reason' => 'operator_processing_leader_denied'];
            }
            $row = DB::fetchOne('SELECT product_id, status FROM qc_plans WHERE id = ? LIMIT 1', [$recordId]);
            if (is_array($row)) {
                // Organization admission via the plan product (mirrors the
                // confined recording path): part-scope emptiness must never
                // admit foreign-organization plans.
                $qcPlanProduct = DB::fetchOne('SELECT organization_id FROM products WHERE id = ? LIMIT 1', [(int)($row['product_id'] ?? 0)]);
                $qcPlanOrganizationId = is_array($qcPlanProduct) ? (int)($qcPlanProduct['organization_id'] ?? 0) : 0;
                if ($qcPlanOrganizationId > 0) {
                    $qcMembership = \Apps\Catalog\Services\ProductOrganizationScope::resolve(
                        $qcPlanOrganizationId,
                        static fn (): ?array => $user
                    );
                    $qcMembershipContext = $qcMembership['context'] ?? null;
                    if (($qcMembership['allowed'] ?? false) !== true
                        || !$qcMembershipContext instanceof \Apps\Platform\Services\OrganizationMembershipContext
                        || $qcMembershipContext->organizationId() !== $qcPlanOrganizationId) {
                        return ['allowed' => false, 'reason' => 'operator_processing_organization_denied'];
                    }
                }
            }
            $current = strtolower(trim((string)($row['status'] ?? '')));
            $target = strtolower(trim($newStatus));
            $allowed = is_array($row) && self::productInScope((int)($row['product_id'] ?? 0), $scope['part_ids'])
                && (($current === 'system generated' && $target === 'verified by qc')
                    || (in_array($current, ['verified by qc', 'adjusted by qc'], true) && $target === 'approved by authority'));
            return ['allowed' => $allowed, 'reason' => $allowed ? '' : 'operator_processing_transition_denied'];
        }
        return ['allowed' => false, 'reason' => 'operator_processing_operation_unknown'];
    }

    /**
     * @return array<string,mixed>
     */
    public static function build(string $date, ?array $user = null): array
    {
        $today = date('Y-m-d');
        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? $date : $today;
        $scope = self::scopeForUser($user);

        $memberOrganizationIds = self::memberOrganizationIdsForUser($user);
        $coverageRows = self::coverageRows($date, $scope['part_ids'], $memberOrganizationIds);
        $assemblyPlans = self::assemblyPlans($date, $scope['part_ids'], $memberOrganizationIds);
        $qcPlans = self::qcPlans($date, $scope['part_ids'], $memberOrganizationIds);

        return [
            'today' => $today,
            'date' => $date,
            'coverage_rows' => $coverageRows,
            'assembly_plans' => $assemblyPlans,
            'qc_plans' => $qcPlans,
            'summary' => [
                'coverage_count' => count($coverageRows),
                'assembly_count' => count($assemblyPlans),
                'qc_count' => count(array_filter($qcPlans, static fn (array $row): bool => (float)($row['remaining_qty'] ?? 0) > 0.0)),
            ],
            'quick_links' => [
                ['label' => 'Assembly Queue', 'url' => '/apps/manufacturing/assembly-queue?from_date=' . urlencode($date) . '&to_date=' . urlencode($date)],
                ['label' => 'QC Queue', 'url' => '/apps/manufacturing/qc-queue?from_date=' . urlencode($date) . '&to_date=' . urlencode($date)],
                ['label' => 'Assembly Plans', 'url' => '/apps/manufacturing/assembly-plans?date=' . urlencode($date) . '&only_open=1'],
                ['label' => 'QC Plans', 'url' => '/qc-plans?plan_date=' . urlencode($date)],
                ['label' => 'Stage Board', 'url' => '/apps/manufacturing/stage-board?date=' . urlencode($date)],
            ],
        ];
    }

    /**
     * Record same-day assembly progress for one assembly demand.
     *
     * The demand row is locked inside the transaction and its product and
     * effective quantity are authoritative for authorization and the write,
     * so a stale form cannot redirect progress to another product. An
     * optional production-plan link is validated and, once recorded on the
     * day's entry, immutable. Progress upserts the latest non-cancelled
     * entry for the plan/date.
     *
     * @param array<string,mixed> $input
     * @throws \RuntimeException When the plan/context is missing or admission/link validation denies the write.
     */
    public static function updateAssemblyProgress(array $input, ?array $user = null): void
    {
        AssemblyPlanService::ensureSchema();

        $planId = (int)($input['assembly_plan_id'] ?? 0);
        $completedQty = round(max(0.0, (float)($input['completed_qty'] ?? 0)), 2);
        if ($planId <= 0) {
            throw new \RuntimeException('Assembly plan is required.');
        }
        if (!is_array($user) || (int)($user['id'] ?? 0) <= 0) {
            throw new \RuntimeException('Assembly progress requires an authenticated operator context.');
        }

        $db = DB::conn();
        if (!$db->begin_transaction()) {
            throw new \RuntimeException('Could not begin the assembly progress transaction.');
        }

        try {
            // The locked demand row is the authoritative product identity
            // for authorization and for the subsequent write, mirroring
            // updateQcProgress on the same surface.
            $plan = DB::fetchOne(
                "SELECT id, product_id, demand_date,
                        COALESCE(approved_qty, adjusted_qty, system_qty, 0) AS effective_qty
                 FROM mfg_part_demands
                 WHERE id = ? AND demand_type = 'assembly'
                 FOR UPDATE",
                [$planId]
            );
            if (!$plan) {
                throw new \RuntimeException('Assembly plan not found.');
            }

            $productId = (int)($plan['product_id'] ?? 0);
            $product = $productId > 0 ? DB::fetchOne('SELECT organization_id FROM products WHERE id = ? LIMIT 1', [$productId]) : null;
            $organizationId = is_array($product) ? (int)($product['organization_id'] ?? 0) : 0;
            $membershipAllowed = false;
            $contextOrganizationId = 0;
            if ($organizationId > 0) {
                $membership = \Apps\Catalog\Services\ProductOrganizationScope::resolve(
                    $organizationId,
                    static fn (): array => $user
                );
                $membershipContext = $membership['context'] ?? null;
                if ($membershipContext instanceof \Apps\Platform\Services\OrganizationMembershipContext) {
                    $contextOrganizationId = $membershipContext->organizationId();
                    $membershipAllowed = ($membership['allowed'] ?? false) === true
                        && $contextOrganizationId === $organizationId;
                }
            }
            $decision = self::assemblyProgressScopeDecision(
                self::operatorScope($user),
                $productId,
                $membershipAllowed,
                $contextOrganizationId,
                $organizationId
            );
            if (!$decision['allowed']) {
                throw new \RuntimeException('Assembly progress denied: ' . $decision['reason']);
            }

            $planDate = (string)($plan['demand_date'] ?? date('Y-m-d'));
            $targetQty = round(max(0.0, (float)($plan['effective_qty'] ?? 0)), 2);
            $status = $completedQty <= 0
                ? 'draft'
                : ($targetQty > 0 && $completedQty >= $targetQty ? 'completed' : 'in_progress');
            $note = trim((string)($input['note'] ?? ''));
            $userLabel = self::currentUserLabel($user);

            $productionPlanId = (int)($input['production_plan_id'] ?? 0);
            if ($productionPlanId > 0) {
                AssemblyPlanService::validateProductionPlanLink($productionPlanId, $productId);
            }

            $existing = DB::fetchOne(
                "SELECT id" . ($productionPlanId > 0 ? ", production_plan_id" : "") . "
                 FROM mfg_assembly_entries
                 WHERE assembly_plan_id = ?
                   AND assembly_date = ?
                   AND LOWER(status) <> 'cancelled'
                 ORDER BY id DESC
                 LIMIT 1
                 FOR UPDATE",
                [$planId, $planDate]
            );

            if ($existing) {
                $existingLink = (int)($existing['production_plan_id'] ?? 0);
                if ($productionPlanId > 0 && $existingLink > 0 && $existingLink !== $productionPlanId) {
                    throw new \RuntimeException('Assembly entry production-plan link is immutable.');
                }
                $updateSets = 'planned_qty = ?, completed_qty = ?, status = ?, note = ?, completed_by = ?, updated_at = NOW()';
                $updateParams = [$targetQty, $completedQty, $status, $note !== '' ? $note : null, $userLabel];
                if ($productionPlanId > 0 && $existingLink <= 0) {
                    $updateSets .= ', production_plan_id = ?';
                    $updateParams[] = $productionPlanId;
                }
                $updateParams[] = (int)$existing['id'];
                DB::query(
                    "UPDATE mfg_assembly_entries SET {$updateSets} WHERE id = ?",
                    $updateParams
                );
            } else {
                $insertColumns = 'assembly_plan_id, product_id, source_type, source_id, assembly_date, planned_qty, completed_qty, rejected_qty, status, note, completed_by';
                $insertPlaceholders = '?,?,?,?,?,?,?,?,?,?,?';
                $insertValues = [
                    $planId,
                    $productId,
                    'processing_operation',
                    $planId,
                    $planDate,
                    $targetQty,
                    $completedQty,
                    0,
                    $status,
                    $note !== '' ? $note : null,
                    $userLabel,
                ];
                if ($productionPlanId > 0) {
                    $insertColumns = 'assembly_plan_id, production_plan_id, product_id, source_type, source_id, assembly_date, planned_qty, completed_qty, rejected_qty, status, note, completed_by';
                    $insertPlaceholders = '?,?,?,?,?,?,?,?,?,?,?,?';
                    array_splice($insertValues, 1, 0, [$productionPlanId]);
                }
                DB::query(
                    "INSERT INTO mfg_assembly_entries ({$insertColumns}) VALUES ({$insertPlaceholders})",
                    $insertValues
                );
            }

            if (!$db->commit()) {
                throw new \RuntimeException('Could not commit the assembly progress transaction.');
            }
        } catch (\Throwable $e) {
            $db->rollback();
            throw $e;
        }
    }

    /**
     * Approve one assembly demand through the owning DemandEngine
     * lifecycle. Authorization is re-decided on the locked demand row
     * inside the transaction (the route-level check alone would race),
     * then persistence delegates to DemandEngineService::approveDemand.
     */
    public static function approveAssemblyDemandPlan(int $demandId, ?array $user): void
    {
        AssemblyPlanService::ensureSchema();
        DemandEngineService::ensureSchema();

        $db = DB::conn();
        if (!$db->begin_transaction()) {
            throw new \RuntimeException('Could not begin the assembly approval transaction.');
        }
        try {
            $locked = DB::fetchOne(
                "SELECT id, product_id, status FROM mfg_part_demands WHERE id = ? AND demand_type = 'assembly' FOR UPDATE",
                [$demandId]
            );
            if (!is_array($locked)) {
                throw new \RuntimeException('operator_processing_transition_denied');
            }
            $decision = self::authorizeOperatorMutation('assembly_status', $demandId, 0, 'approved', $user);
            if (!($decision['allowed'] ?? false)) {
                throw new \RuntimeException((string)($decision['reason'] ?? 'operator_processing_transition_denied'));
            }
            DemandEngineService::approveDemand($demandId, null);
            if (!$db->commit()) {
                throw new \RuntimeException('Could not commit the assembly approval transaction.');
            }
        } catch (\Throwable $e) {
            $db->rollback();
            throw $e;
        }
    }

    /**
     * Transition one QC plan status on the locked row. Authorization
     * (leader boundary, organization membership, lifecycle pair) is
     * re-decided inside the transaction before the write.
     */
    public static function transitionQcPlanStatus(int $qcPlanId, string $newStatus, ?array $user): void
    {
        $db = DB::conn();
        if (!$db->begin_transaction()) {
            throw new \RuntimeException('Could not begin the QC status transaction.');
        }
        try {
            $locked = DB::fetchOne('SELECT id, product_id, status FROM qc_plans WHERE id = ? FOR UPDATE', [$qcPlanId]);
            if (!is_array($locked)) {
                throw new \RuntimeException('operator_processing_transition_denied');
            }
            $decision = self::authorizeOperatorMutation('qc_status', $qcPlanId, 0, $newStatus, $user);
            if (!($decision['allowed'] ?? false)) {
                throw new \RuntimeException((string)($decision['reason'] ?? 'operator_processing_transition_denied'));
            }
            DB::query('UPDATE qc_plans SET status = ? WHERE id = ? LIMIT 1', [$newStatus, $qcPlanId]);
            if (!$db->commit()) {
                throw new \RuntimeException('Could not commit the QC status transaction.');
            }
        } catch (\Throwable $e) {
            $db->rollback();
            throw $e;
        }
    }

    /**
     * Create or adjust the assembly demand for one product/date through
     * the owning DemandEngine lifecycle. An existing approved demand
     * keeps its approved status and approved quantity (adjustDemand
     * semantics) instead of being silently reset to adjusted.
     */
    public static function saveAssemblyDemandPlan(string $planDate, int $productId, float $plannedQty, string $note, ?array $user): void
    {
        AssemblyPlanService::ensureSchema();
        DemandEngineService::ensureSchema();

        $db = DB::conn();
        if (!$db->begin_transaction()) {
            throw new \RuntimeException('Could not begin the assembly plan transaction.');
        }
        try {
            $existing = DB::fetchOne(
                "SELECT id FROM mfg_part_demands WHERE product_id = ? AND demand_date = ? AND demand_type = 'assembly' LIMIT 1 FOR UPDATE",
                [$productId, $planDate]
            );
            $decision = self::authorizeOperatorMutation('assembly_create', 0, $productId, '', $user);
            if (!($decision['allowed'] ?? false)) {
                throw new \RuntimeException((string)($decision['reason'] ?? 'operator_processing_product_denied'));
            }
            if (is_array($existing) && (int)($existing['id'] ?? 0) > 0) {
                DemandEngineService::adjustDemand((int)$existing['id'], $plannedQty, $note);
            } else {
                $sourceSummary = json_encode([
                    'manual' => true,
                    'source' => 'operator_processing_surface',
                    'notes' => $note,
                ], JSON_UNESCAPED_SLASHES);
                DemandEngineService::createManualDemand(
                    $productId,
                    $planDate,
                    'assembly',
                    $plannedQty,
                    $note,
                    $sourceSummary === false ? '{}' : $sourceSummary
                );
            }
            if (!$db->commit()) {
                throw new \RuntimeException('Could not commit the assembly plan transaction.');
            }
        } catch (\Throwable $e) {
            $db->rollback();
            throw $e;
        }
    }

    /**
     * Create one QC plan from the confined processing surface. The
     * initial status vocabulary ('System Generated') is the lifecycle
     * entry state the qc_status transition decision consumes.
     */
    public static function createQcPlan(string $planDate, int $productId, float $plannedQty, string $priority, string $notes, ?array $user): void
    {
        $db = DB::conn();
        if (!$db->begin_transaction()) {
            throw new \RuntimeException('Could not begin the QC plan transaction.');
        }
        try {
            $decision = self::authorizeOperatorMutation('qc_create', 0, $productId, '', $user);
            if (!($decision['allowed'] ?? false)) {
                throw new \RuntimeException((string)($decision['reason'] ?? 'operator_processing_product_denied'));
            }
            $userLabel = self::currentUserLabel($user);
            DB::query(
                'INSERT INTO qc_plans (plan_date, required_date, product_id, daily_order_id, production_entry_id, planned_qty, estimated_time_minutes, priority, status, notes, assigned_to, added_by, verified_by, approved_by) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                [$planDate, null, $productId, null, null, $plannedQty, 0, $priority, 'System Generated', $notes, '', $userLabel, '', '']
            );
            if (!$db->commit()) {
                throw new \RuntimeException('Could not commit the QC plan transaction.');
            }
        } catch (\Throwable $e) {
            $db->rollback();
            throw $e;
        }
    }

    /**
     * Pure per-demand authorization decision for assembly progress. The
     * caller supplies already-resolved operator scope and organization
     * membership evidence; no database is touched here. Unlike QC plans
     * (organization-owned artifacts), assembly demands are product-keyed
     * buckets that include legacy NULL-organization products, so a
     * legacy product is admitted on assignment scope alone while an
     * owned product additionally requires identity-matching membership.
     *
     * @param array{part_ids:array<int,int>,denied:bool,can_mutate:bool,assembly_allowed:bool}|null $scope
     * @return array{allowed:bool,reason:string}
     */
    public static function assemblyProgressScopeDecision(
        ?array $scope,
        int $productId,
        bool $membershipAllowed,
        int $contextOrganizationId,
        int $productOrganizationId
    ): array {
        if (!is_array($scope) || !empty($scope['denied'])) {
            return ['allowed' => false, 'reason' => 'operator_processing_unauthorized'];
        }
        if (empty($scope['can_mutate'])) {
            return ['allowed' => false, 'reason' => 'operator_processing_unauthorized'];
        }
        if (empty($scope['assembly_allowed'])) {
            return ['allowed' => false, 'reason' => 'operator_processing_module_denied'];
        }
        if ($productId <= 0 || !self::productInScope($productId, (array)($scope['part_ids'] ?? []))) {
            return ['allowed' => false, 'reason' => 'operator_processing_product_denied'];
        }
        if ($productOrganizationId <= 0) {
            return ['allowed' => true, 'reason' => ''];
        }
        if (!$membershipAllowed || $contextOrganizationId !== $productOrganizationId) {
            return ['allowed' => false, 'reason' => 'operator_processing_organization_denied'];
        }

        return ['allowed' => true, 'reason' => ''];
    }

    /**
     * Pure per-plan authorization decision for QC progress. The caller
     * supplies already-resolved operator scope and organization membership
     * evidence; no database is touched here.
     *
     * @param array{part_ids:array<int,int>,denied:bool,can_mutate:bool,qc_allowed:bool}|null $scope
     * @return array{allowed:bool,reason:string}
     */
    public static function qcProgressScopeDecision(
        ?array $scope,
        int $productId,
        bool $membershipAllowed,
        int $contextOrganizationId,
        int $productOrganizationId
    ): array {
        if (!is_array($scope) || !empty($scope['denied'])) {
            return ['allowed' => false, 'reason' => 'operator_processing_unauthorized'];
        }
        if (empty($scope['can_mutate'])) {
            return ['allowed' => false, 'reason' => 'operator_processing_unauthorized'];
        }
        if (empty($scope['qc_allowed'])) {
            return ['allowed' => false, 'reason' => 'operator_processing_module_denied'];
        }
        if (!self::productInScope($productId, (array)($scope['part_ids'] ?? []))) {
            return ['allowed' => false, 'reason' => 'operator_processing_product_denied'];
        }
        if ($productOrganizationId <= 0) {
            return ['allowed' => false, 'reason' => 'operator_processing_product_missing'];
        }
        if (!$membershipAllowed || $contextOrganizationId !== $productOrganizationId) {
            return ['allowed' => false, 'reason' => 'operator_processing_organization_denied'];
        }

        return ['allowed' => true, 'reason' => ''];
    }

    /**
     * Pure ownership decision for a QC progress write. A valid marker is the
     * only evidence that authorizes an update; an unmarked contextual row is
     * ambiguous legacy evidence and a missing marker table fails closed.
     *
     * @param array<string,mixed>|null $marker
     * @return array{action:string,reason:string,entry_id:int}
     */
    public static function qcProgressOwnershipDecision(
        ?array $marker,
        bool $markerEntryValid,
        bool $ambiguousRowExists,
        bool $ownershipTableExists
    ): array {
        if (!$ownershipTableExists) {
            return ['action' => 'conflict', 'reason' => 'ownership_table_missing', 'entry_id' => 0];
        }
        if ($marker !== null) {
            if (!$markerEntryValid) {
                return ['action' => 'conflict', 'reason' => 'ownership_marker_invalid', 'entry_id' => 0];
            }

            return ['action' => 'update', 'reason' => 'owned_entry', 'entry_id' => (int)($marker['qc_entry_id'] ?? 0)];
        }
        if ($ambiguousRowExists) {
            return ['action' => 'conflict', 'reason' => 'unverified_contextual_ownership', 'entry_id' => 0];
        }

        return ['action' => 'create', 'reason' => 'no_contextual_entry', 'entry_id' => 0];
    }

    /**
     * Contextual QC progress for one plan. Authorization runs against the
     * locked plan row before any write; the transaction serializes
     * cooperating progress writers on that row. Admin writers that do not
     * take the same lock are not covered. The durable ownership marker is
     * the only evidence that authorizes an update; missing tables, invalid
     * markers and unmarked contextual rows fail closed and leave the QC
     * entry and plan status unchanged. Admin-created rows are never adopted.
     */
    public static function updateQcProgress(array $input, ?array $user = null): void
    {
        $planId = (int)($input['qc_plan_id'] ?? 0);
        $checkedQty = round(max(0.0, (float)($input['checked_qty'] ?? 0)), 2);
        if ($planId <= 0) {
            throw new \RuntimeException('QC plan is required.');
        }
        if (!is_array($user) || (int)($user['id'] ?? 0) <= 0) {
            throw new \RuntimeException('QC progress requires an authenticated operator context.');
        }

        $db = DB::conn();
        if (!$db->begin_transaction()) {
            throw new \RuntimeException('Could not begin the QC progress transaction.');
        }

        try {
            // The locked plan row is the authoritative product identity for
            // authorization and for the subsequent contextual write.
            $plan = DB::fetchOne(
                "SELECT id, plan_date, product_id, daily_order_id, planned_qty
                 FROM qc_plans
                 WHERE id = ?
                 FOR UPDATE",
                [$planId]
            );
            if (!$plan) {
                throw new \RuntimeException('QC plan not found.');
            }

            $productId = (int)($plan['product_id'] ?? 0);
            $product = DB::fetchOne('SELECT organization_id FROM products WHERE id = ? LIMIT 1', [$productId]);
            $organizationId = (int)($product['organization_id'] ?? 0);
            $membershipAllowed = false;
            $contextOrganizationId = 0;
            if ($organizationId > 0) {
                $membership = \Apps\Catalog\Services\ProductOrganizationScope::resolve(
                    $organizationId,
                    static fn (): array => $user
                );
                $membershipContext = $membership['context'] ?? null;
                if ($membershipContext instanceof \Apps\Platform\Services\OrganizationMembershipContext) {
                    $contextOrganizationId = $membershipContext->organizationId();
                    $membershipAllowed = ($membership['allowed'] ?? false) === true
                        && $contextOrganizationId === $organizationId;
                }
            }
            $decision = self::qcProgressScopeDecision(
                self::operatorScope($user),
                $productId,
                $membershipAllowed,
                $contextOrganizationId,
                $organizationId
            );
            if (!$decision['allowed']) {
                throw new \RuntimeException('QC progress denied: ' . $decision['reason']);
            }

            $planDate = (string)($plan['plan_date'] ?? date('Y-m-d'));
            $targetQty = round(max(0.0, (float)($plan['planned_qty'] ?? 0)), 2);
            $entryStatus = $checkedQty > 0 && $targetQty > 0 && $checkedQty >= $targetQty ? 'Approved' : 'Open';
            $planStatus = $checkedQty > 0 && $targetQty > 0 && $checkedQty >= $targetQty ? 'Completed' : 'Open';
            $note = trim((string)($input['note'] ?? ''));
            $anchorTs = $planDate . ' 12:00:00';
            // A durable marker is the only ownership evidence. Missing marker
            // tables, dangling markers and unmarked contextual rows all fail
            // closed; an admin-created row is never adopted.
            $ownershipTableExists = DB::fetchOne("SHOW TABLES LIKE 'qc_progress_entry_ownership'") !== null;
            $marker = null;
            $markerEntryValid = false;
            if ($ownershipTableExists) {
                $marker = DB::fetchOne(
                    'SELECT qc_plan_id, qc_entry_id FROM qc_progress_entry_ownership WHERE qc_plan_id=? LIMIT 1',
                    [$planId]
                );
                if (is_array($marker)) {
                    $ownedEntry = DB::fetchOne(
                        'SELECT id, qc_plan_id, production_entry_id, product_id FROM qc_entries WHERE id=? FOR UPDATE',
                        [(int)($marker['qc_entry_id'] ?? 0)]
                    );
                    $markerEntryValid = is_array($ownedEntry)
                        && (int)($ownedEntry['id'] ?? 0) === (int)($marker['qc_entry_id'] ?? 0)
                        && (int)($ownedEntry['qc_plan_id'] ?? 0) === $planId
                        && (int)($ownedEntry['production_entry_id'] ?? 0) === 0
                        && (int)($ownedEntry['product_id'] ?? 0) === (int)($plan['product_id'] ?? 0);
                }
            }
            $ambiguousRow = DB::fetchOne(
                'SELECT id FROM qc_entries WHERE qc_plan_id=? AND production_entry_id IS NULL ORDER BY id DESC LIMIT 1',
                [$planId]
            );
            $ownership = self::qcProgressOwnershipDecision(
                is_array($marker) ? $marker : null,
                $markerEntryValid,
                is_array($ambiguousRow),
                $ownershipTableExists
            );
            if ($ownership['action'] === 'conflict') {
                throw new \RuntimeException(
                    'QC progress conflict: ' . $ownership['reason']
                    . '. Review the contextual QC evidence before recording progress.'
                );
            }

            if ($ownership['action'] === 'update') {
                DB::query(
                    "UPDATE qc_entries
                     SET checked_qty = ?, pass_qty = ?, fail_qty = 0, status = ?, remarks = ?, updated_at = ?
                     WHERE id = ? AND qc_plan_id = ? AND production_entry_id IS NULL",
                    [$checkedQty, $checkedQty, $entryStatus, $note !== '' ? $note : null, $anchorTs, $ownership['entry_id'], $planId]
                );
            } else {
                DB::query(
                    "INSERT INTO qc_entries
                        (qc_plan_id, daily_order_id, production_plan_id, product_id, qc_type, checked_qty, pass_qty, fail_qty, status, remarks, created_at, updated_at)
                     VALUES (?,?,?,?,?,?,?,?,?,?,?,?)",
                    [
                        $planId,
                        (int)($plan['daily_order_id'] ?? 0) > 0 ? (int)$plan['daily_order_id'] : null,
                        null,
                        (int)($plan['product_id'] ?? 0),
                        'Final',
                        $checkedQty,
                        $checkedQty,
                        0,
                        $entryStatus,
                        $note !== '' ? $note : null,
                        $anchorTs,
                        $anchorTs,
                    ]
                );
                $createdEntryId = (int)(DB::conn()->insert_id ?: 0);
                if ($createdEntryId <= 0) {
                    throw new \RuntimeException('Could not create the contextual QC entry.');
                }
                DB::query(
                    'INSERT INTO qc_progress_entry_ownership (qc_plan_id, qc_entry_id, created_by) VALUES (?,?,?)',
                    [$planId, $createdEntryId, (string)($user['email'] ?? ('user#' . (int)($user['id'] ?? 0)))]
                );
            }

            DB::query(
                "UPDATE qc_plans
                 SET status = ?, updated_at = ?
                 WHERE id = ?",
                [$planStatus, $anchorTs, $planId]
            );

        } catch (\Throwable $e) {
            $db->rollback();

            throw $e;
        }

        if (!$db->commit()) {
            $db->rollback();
            throw new \RuntimeException('Could not commit the QC progress transaction.');
        }
    }

    /**
     * @param array<int,int> $scopePartIds
     * @return array<int,array<string,mixed>>
     */
    private static function coverageRows(string $date, array $scopePartIds = [], ?array $memberOrganizationIds = null): array
    {
        $dailyOrders = self::dailyOrderDemandRows($date, $scopePartIds, $memberOrganizationIds);
        if ($dailyOrders === []) {
            return [];
        }

        $stageMap = StageTransitionService::computeForDate($date);
        $materialMap = [];
        foreach (MaterialManagementService::partStatusRowsForProduction($date) as $materialRow) {
            $materialMap[(int)($materialRow['product_id'] ?? 0)] = $materialRow;
        }
        $assemblyMap = self::assemblyPlanSummaryMap($date, $scopePartIds, $memberOrganizationIds);
        $qcMap = self::qcPlanSummaryMap($date, $scopePartIds, $memberOrganizationIds);

        $rows = [];
        foreach ($dailyOrders as $order) {
            $productId = (int)($order['product_id'] ?? 0);
            $stage = $stageMap[$productId] ?? [];
            $stageStates = (array)($stage['stages'] ?? []);
            $assemblyState = (array)($stageStates['assembly'] ?? []);
            $qcState = (array)($stageStates['qc'] ?? []);
            $material = $materialMap[$productId] ?? [];
            $assembly = $assemblyMap[$productId] ?? ['plan_id' => 0, 'target_qty' => 0.0, 'completed_qty' => 0.0];
            $qc = $qcMap[$productId] ?? ['plan_id' => 0, 'target_qty' => 0.0, 'checked_qty' => 0.0];

            $requiredQty = round((float)($order['required_qty'] ?? 0), 2);
            $focusStage = 'assembly';
            $targetQty = $requiredQty;
            $completedQty = round((float)($assembly['completed_qty'] ?? 0), 2);
            $openUrl = '/apps/manufacturing/assembly-queue?from_date=' . urlencode($date) . '&to_date=' . urlencode($date);
            $openLabel = 'Open Assembly';
            $detailUrl = (int)($assembly['plan_id'] ?? 0) > 0
                ? '/apps/manufacturing/assembly-plans/detail?id=' . (int)$assembly['plan_id']
                : '/apps/manufacturing/assembly-plans?date=' . urlencode($date) . '&product_id=' . $productId;

            if ((int)($order['requires_assembly'] ?? 0) !== 1 || (($stage['next_stage'] ?? '') === 'qc' && (int)($order['requires_ipm_qc'] ?? 0) === 1)) {
                $focusStage = 'qc';
                $targetQty = max($requiredQty, round((float)($qc['target_qty'] ?? 0), 2));
                $completedQty = round((float)($qc['checked_qty'] ?? 0), 2);
                $openUrl = '/apps/manufacturing/qc-queue?from_date=' . urlencode($date) . '&to_date=' . urlencode($date);
                $openLabel = 'Open QC';
                $detailUrl = (int)($qc['plan_id'] ?? 0) > 0
                    ? '/qc-plans/edit?id=' . (int)$qc['plan_id']
                    : '/qc-plans?plan_date=' . urlencode($date);
            } elseif ((int)($order['requires_assembly'] ?? 0) === 1) {
                $targetQty = max($requiredQty, round((float)($assembly['target_qty'] ?? 0), 2));
            }

            $gapQty = round(max(0.0, $targetQty - $completedQty), 2);
            $blockReasons = array_values(array_filter(array_map('strval', (array)($stage['block_reasons'] ?? []))));
            $materialStatus = (string)($material['coverage_status'] ?? 'Balanced');
            $materialRisk = !$material || !empty($material['material_ready']) ? false : true;
            $riskLabel = 'At Risk';

            if ($blockReasons !== []) {
                $riskLabel = 'Blocked';
            } elseif ($materialStatus === 'Delivery Delayed') {
                $riskLabel = 'Material Delayed';
            } elseif (in_array($materialStatus, ['Critical', 'Low'], true)) {
                $riskLabel = 'Material Short';
            } elseif ($focusStage === 'assembly' && $gapQty > 0) {
                $riskLabel = 'Assembly Short';
            } elseif ($focusStage === 'qc' && $gapQty > 0) {
                $riskLabel = 'QC Short';
            }

            $score = 0;
            if ($blockReasons !== []) {
                $score += 500;
            }
            if ($materialStatus === 'Delivery Delayed') {
                $score += 260;
            } elseif ($materialStatus === 'Critical') {
                $score += 240;
            } elseif ($materialStatus === 'Low') {
                $score += 180;
            }
            if ((string)($order['required_date'] ?? '') <= date('Y-m-d')) {
                $score += 80;
            }
            if ($focusStage === 'assembly') {
                $score += 40;
            }
            $score += (int)round($gapQty);

            if ($gapQty <= 0.0 && $blockReasons === [] && !$materialRisk) {
                continue;
            }

            $rows[] = [
                'product_id' => $productId,
                'parts_name' => (string)($order['parts_name'] ?? '-'),
                'parts_number' => (string)($order['parts_number'] ?? ''),
                'daily_order_id' => (int)($order['daily_order_id'] ?? 0),
                'required_date' => (string)($order['required_date'] ?? ''),
                'required_qty' => $requiredQty,
                'focus_stage' => strtoupper($focusStage),
                'target_qty' => round($targetQty, 2),
                'completed_qty' => round($completedQty, 2),
                'gap_qty' => $gapQty,
                'risk_label' => $riskLabel,
                'material_status' => $materialStatus,
                'material_top_id' => (int)($material['top_material_id'] ?? 0),
                'material_top_name' => (string)($material['top_material_name'] ?? ''),
                'block_reason' => $blockReasons !== [] ? $blockReasons[0] : '',
                'open_url' => $openUrl,
                'open_label' => $openLabel,
                'detail_url' => $detailUrl,
                'part_url' => '/apps/manufacturing/products/360?id=' . $productId,
                'order_url' => (int)($order['daily_order_id'] ?? 0) > 0 ? '/daily-orders/360?id=' . (int)$order['daily_order_id'] : '',
                'material_url' => (int)($material['top_material_id'] ?? 0) > 0
                    ? '/apps/manufacturing/materials/stock?material_id=' . (int)$material['top_material_id']
                    : '/apps/manufacturing/materials/stock',
                'score' => $score,
            ];
        }

        usort($rows, static function (array $a, array $b): int {
            return ((int)($b['score'] ?? 0) <=> (int)($a['score'] ?? 0))
                ?: strcmp((string)($a['required_date'] ?? ''), (string)($b['required_date'] ?? ''))
                ?: strcmp((string)($a['parts_name'] ?? ''), (string)($b['parts_name'] ?? ''));
        });

        return array_slice($rows, 0, 8);
    }

    /**
     * @param array<int,int> $scopePartIds
     * @return array<int,array<string,mixed>>
     */
    private static function assemblyPlans(string $date, array $scopePartIds = [], ?array $memberOrganizationIds = null): array
    {
        $rows = AssemblyPlanService::listPlans($date, '', 0, true);
        if ($scopePartIds !== []) {
            $rows = array_values(array_filter($rows, static fn (array $row): bool => in_array((int)($row['product_id'] ?? 0), $scopePartIds, true)));
        }
        $rows = self::filterRowsByProductOrg($rows, $memberOrganizationIds);

        // Pass 249: linkable production plans per product for the
        // assembly progress form (validated + immutable downstream).
        $planOptionsByProduct = [];
        $productIds = [];
        foreach ($rows as $row) {
            $pid = (int)($row['product_id'] ?? 0);
            if ($pid > 0) {
                $productIds[$pid] = true;
            }
        }
        if ($productIds !== []) {
            try {
                $ph = implode(',', array_fill(0, count($productIds), '?'));
                $planRows = DB::fetchAll(
                    "SELECT id, product_id, plan_date, status FROM production_plans
                     WHERE product_id IN ({$ph})
                       AND LOWER(COALESCE(status, '')) NOT IN ('cancelled', 'canceled', 'completed', 'closed')
                     ORDER BY plan_date ASC, id ASC LIMIT 200",
                    array_keys($productIds)
                ) ?: [];
                foreach ($planRows as $planRow) {
                    $planOptionsByProduct[(int)($planRow['product_id'] ?? 0)][] = [
                        'id' => (int)($planRow['id'] ?? 0),
                        'label' => '#' . (int)($planRow['id'] ?? 0) . ' · ' . (string)($planRow['plan_date'] ?? '') . ' · ' . (string)($planRow['status'] ?? ''),
                    ];
                }
            } catch (\Throwable) {
                $planOptionsByProduct = [];
            }
        }

        // Current production-plan link per assembly plan (latest
        // non-cancelled entry wins), so the form can preselect/show the
        // immutable recorded link instead of always starting blank.
        $currentLinkByPlan = [];
        if ($productIds !== [] && \Apps\Manufacturing\Modules\AssemblyPlans\AssemblyPlanService::productionPlanLinkColumnAvailable()) {
            try {
                $rowIds = [];
                foreach ($rows as $row) {
                    $rid = (int)($row['id'] ?? 0);
                    if ($rid > 0) {
                        $rowIds[$rid] = true;
                    }
                }
                if ($rowIds !== []) {
                    $rph = implode(',', array_fill(0, count($rowIds), '?'));
                    $linkRows = DB::fetchAll(
                        "SELECT assembly_plan_id, production_plan_id FROM mfg_assembly_entries
                         WHERE assembly_plan_id IN ({$rph}) AND production_plan_id IS NOT NULL
                           AND LOWER(COALESCE(status, '')) <> 'cancelled'
                         ORDER BY id DESC",
                        array_keys($rowIds)
                    ) ?: [];
                    foreach ($linkRows as $linkRow) {
                        $linkPlanKey = (int)($linkRow['assembly_plan_id'] ?? 0);
                        if ($linkPlanKey > 0 && !isset($currentLinkByPlan[$linkPlanKey])) {
                            $currentLinkByPlan[$linkPlanKey] = (int)($linkRow['production_plan_id'] ?? 0);
                        }
                    }
                }
            } catch (\Throwable) {
                $currentLinkByPlan = [];
            }
        }

        return array_slice(array_map(static function (array $row) use ($planOptionsByProduct, $currentLinkByPlan): array {
            return [
                'id' => (int)($row['id'] ?? 0),
                'product_id' => (int)($row['product_id'] ?? 0),
                'parts_name' => (string)($row['parts_name'] ?? '-'),
                'parts_number' => (string)($row['parts_number'] ?? ''),
                'target_qty' => round((float)($row['effective_qty'] ?? 0), 2),
                'completed_qty' => round((float)($row['completed_qty'] ?? 0), 2),
                'remaining_qty' => round((float)($row['remaining_qty'] ?? 0), 2),
                'status' => (string)($row['execution_status'] ?? 'draft'),
                'detail_url' => '/apps/manufacturing/assembly-plans/detail?id=' . (int)($row['id'] ?? 0),
                'production_plan_id' => $currentLinkByPlan[(int)($row['id'] ?? 0)] ?? 0,
                'production_plan_options' => $planOptionsByProduct[(int)($row['product_id'] ?? 0)] ?? [],
            ];
        }, $rows), 0, 16);
    }

    /**
     * @param array<int,int> $scopePartIds
     * @return array<int,array<string,mixed>>
     */
    private static function qcPlans(string $date, array $scopePartIds = [], ?array $memberOrganizationIds = null): array
    {
        $params = [$date];
        $partFilterSql = '';
        if ($scopePartIds !== []) {
            $placeholders = implode(',', array_fill(0, count($scopePartIds), '?'));
            $partFilterSql = " AND q.product_id IN ({$placeholders})";
            foreach ($scopePartIds as $partId) {
                $params[] = $partId;
            }
        }
        $orgSql = self::productOrgPredicateFromIds($memberOrganizationIds, 'p.organization_id', $params);

        $rows = DB::fetchAll(
            "SELECT
                q.id,
                q.plan_date,
                COALESCE(q.required_date, q.plan_date) AS required_date,
                q.product_id,
                q.daily_order_id,
                q.planned_qty,
                q.status,
                p.parts_name,
                p.parts_number,
                ROUND(COALESCE(qe.checked_qty, 0), 2) AS checked_qty,
                ROUND(COALESCE(qe.pass_qty, 0), 2) AS pass_qty
             FROM qc_plans q
             INNER JOIN products p ON p.id = q.product_id
             LEFT JOIN (
                SELECT qc_plan_id, SUM(checked_qty) AS checked_qty, SUM(pass_qty) AS pass_qty
                FROM qc_entries
                GROUP BY qc_plan_id
             ) qe ON qe.qc_plan_id = q.id
             WHERE q.plan_date = ?
               AND LOWER(COALESCE(q.status, 'open')) NOT IN ('cancelled', 'canceled')
               {$partFilterSql}{$orgSql}
             ORDER BY q.id ASC",
            $params
        );

        $items = [];
        foreach ($rows as $row) {
            $targetQty = round((float)($row['planned_qty'] ?? 0), 2);
            $checkedQty = round((float)($row['checked_qty'] ?? 0), 2);
            $remainingQty = round(max(0.0, $targetQty - $checkedQty), 2);
            $deadline = (string)($row['required_date'] ?? $row['plan_date'] ?? '');
            $isCompleted = $remainingQty <= 0.0;

            $items[] = [
                'id' => (int)($row['id'] ?? 0),
                'product_id' => (int)($row['product_id'] ?? 0),
                'parts_name' => (string)($row['parts_name'] ?? '-'),
                'parts_number' => (string)($row['parts_number'] ?? ''),
                'required_date' => $deadline,
                'target_qty' => $targetQty,
                'checked_qty' => $checkedQty,
                'remaining_qty' => $remainingQty,
                'status' => $isCompleted ? 'Completed' : (string)($row['status'] ?? 'Open'),
                'is_completed' => $isCompleted,
                'detail_url' => '/qc-plans/edit?id=' . (int)($row['id'] ?? 0),
            ];
        }

        usort($items, static function (array $a, array $b): int {
            $aCompleted = !empty($a['is_completed']);
            $bCompleted = !empty($b['is_completed']);
            if ($aCompleted !== $bCompleted) {
                return $aCompleted <=> $bCompleted;
            }

            $remainingCompare = ((float)($b['remaining_qty'] ?? 0)) <=> ((float)($a['remaining_qty'] ?? 0));
            if ($remainingCompare !== 0) {
                return $remainingCompare;
            }

            $deadlineCompare = strcmp((string)($a['required_date'] ?? ''), (string)($b['required_date'] ?? ''));
            if ($deadlineCompare !== 0) {
                return $deadlineCompare;
            }

            return ((int)($a['id'] ?? 0)) <=> ((int)($b['id'] ?? 0));
        });

        return array_slice($items, 0, 16);
    }

    /**
     * @param array<int,int> $scopePartIds
     * @return array<int,array<string,mixed>>
     */
    private static function dailyOrderDemandRows(string $date, array $scopePartIds = [], ?array $memberOrganizationIds = null): array
    {
        $params = [$date];
        $partSql = '';
        if ($scopePartIds !== []) {
            $placeholders = implode(',', array_fill(0, count($scopePartIds), '?'));
            $partSql = " AND d.product_id IN ({$placeholders})";
            foreach ($scopePartIds as $partId) {
                $params[] = $partId;
            }
        }
        $orgSql = self::productOrgPredicateFromIds($memberOrganizationIds, 'p.organization_id', $params);

        return DB::fetchAll(
            "SELECT
                MIN(d.id) AS daily_order_id,
                d.product_id,
                MIN(COALESCE(d.required_date, d.order_date)) AS required_date,
                ROUND(SUM(COALESCE(d.qty, 0)), 2) AS required_qty,
                p.parts_name,
                p.parts_number,
                p.requires_assembly,
                p.requires_ipm_qc
             FROM daily_orders d
             INNER JOIN products p ON p.id = d.product_id
             WHERE COALESCE(d.required_date, d.order_date) = ?
               AND LOWER(COALESCE(d.status, 'open')) NOT IN ('cancelled', 'canceled', 'completed', 'closed')
               AND ((COALESCE(p.requires_assembly, 0) = 1) OR (COALESCE(p.requires_ipm_qc, 0) = 1))
               {$partSql}{$orgSql}
             GROUP BY d.product_id, p.parts_name, p.parts_number, p.requires_assembly, p.requires_ipm_qc
             ORDER BY required_date ASC, p.parts_name ASC",
            $params
        );
    }

    /**
     * @param array<int,int> $scopePartIds
     * @return array<int,array<string,mixed>>
     */
    private static function assemblyPlanSummaryMap(string $date, array $scopePartIds = [], ?array $memberOrganizationIds = null): array
    {
        $map = [];
        $filteredRows = self::filterRowsByProductOrg(AssemblyPlanService::listPlans($date, '', 0, false), $memberOrganizationIds);
        foreach ($filteredRows as $row) {
            $productId = (int)($row['product_id'] ?? 0);
            if ($scopePartIds !== [] && !in_array($productId, $scopePartIds, true)) {
                continue;
            }
            if (!isset($map[$productId])) {
                $map[$productId] = [
                    'plan_id' => (int)($row['id'] ?? 0),
                    'target_qty' => 0.0,
                    'completed_qty' => 0.0,
                ];
            }
            $map[$productId]['target_qty'] += (float)($row['effective_qty'] ?? 0);
            $map[$productId]['completed_qty'] += (float)($row['completed_qty'] ?? 0);
        }

        foreach ($map as $productId => $row) {
            $map[$productId]['target_qty'] = round((float)$row['target_qty'], 2);
            $map[$productId]['completed_qty'] = round((float)$row['completed_qty'], 2);
        }

        return $map;
    }

    /**
     * @param array<int,int> $scopePartIds
     * @return array<int,array<string,mixed>>
     */
    private static function qcPlanSummaryMap(string $date, array $scopePartIds = [], ?array $memberOrganizationIds = null): array
    {
        $params = [$date];
        $partFilterSql = '';
        if ($scopePartIds !== []) {
            $placeholders = implode(',', array_fill(0, count($scopePartIds), '?'));
            $partFilterSql = " AND q.product_id IN ({$placeholders})";
            foreach ($scopePartIds as $partId) {
                $params[] = $partId;
            }
        }
        $orgSql = self::productOrgPredicateFromIds($memberOrganizationIds, '(SELECT p2.organization_id FROM products p2 WHERE p2.id = q.product_id)', $params);

        $rows = DB::fetchAll(
            "SELECT
                q.product_id,
                MIN(q.id) AS plan_id,
                ROUND(SUM(q.planned_qty), 2) AS target_qty,
                ROUND(COALESCE(SUM(qe.checked_qty), 0), 2) AS checked_qty
             FROM qc_plans q
             LEFT JOIN (
                SELECT qc_plan_id, SUM(checked_qty) AS checked_qty
                FROM qc_entries
                GROUP BY qc_plan_id
             ) qe ON qe.qc_plan_id = q.id
             WHERE q.plan_date = ?
               {$partFilterSql}{$orgSql}
             GROUP BY q.product_id",
            $params
        );

        $map = [];
        foreach ($rows as $row) {
            $map[(int)($row['product_id'] ?? 0)] = [
                'plan_id' => (int)($row['plan_id'] ?? 0),
                'target_qty' => round((float)($row['target_qty'] ?? 0), 2),
                'checked_qty' => round((float)($row['checked_qty'] ?? 0), 2),
            ];
        }

        return $map;
    }

    /**
     * @return array{part_ids:array<int,int>}
     */
    private static function scopeForUser(?array $user): array
    {
        if (!$user) {
            return ['part_ids' => []];
        }

        $context = platform_user_context_contract()->resolveUserContext($user);
        return [
            'part_ids' => array_values(array_filter(array_map('intval', (array)($context['scope']['part_ids'] ?? [])), static fn (int $id): bool => $id > 0)),
        ];
    }

    /** @return array{part_ids:array<int,int>,denied:bool,can_mutate:bool,assembly_allowed:bool,qc_allowed:bool}|null */
    private static function operatorScope(?array $user): ?array
    {
        if (!is_array($user) || (int)($user['id'] ?? 0) <= 0 || !function_exists('platform_user_context_contract') || !function_exists('platform_user_access_policy_contract')) {
            return null;
        }
        try {
            $context = platform_user_context_contract()->resolveUserContext($user);
            $apps = array_map(static fn ($v): string => strtolower(trim((string)$v)), (array)($context['active_assigned_apps'] ?? $context['assigned_apps'] ?? []));
            $policy = platform_user_access_policy_contract();
            if (!in_array('manufacturing', $apps, true) || !$policy->isAppEnabled('manufacturing')) {
                return null;
            }
            $moduleAllowed = static function (array $keys) use ($policy, $user): bool {
                foreach ($keys as $key) {
                    $key = strtolower($key);
                    if ($policy->canAccessModule($user, $key)) {
                        return true;
                    }
                }
                return false;
            };
            $rawScope = (array)($context['scope'] ?? []);
            if (!array_key_exists('part_ids', $rawScope) || !is_array($rawScope['part_ids'])) {
                return null;
            }
            $rawPartIds = $rawScope['part_ids'];
            $denied = count($rawPartIds) === 1 && (($rawPartIds[0] ?? null) === -1 || (string)($rawPartIds[0] ?? '') === '-1');
            if (!$denied && in_array(-1, $rawPartIds, true)) {
                return null;
            }
            if (!$denied && in_array('-1', array_map('strval', $rawPartIds), true)) {
                return null;
            }
            $partIds = [];
            foreach ($rawPartIds as $rawPartId) {
                if (is_int($rawPartId) && $rawPartId > 0) {
                    $partIds[] = $rawPartId;
                } elseif (is_string($rawPartId) && preg_match('/^[1-9][0-9]*$/', $rawPartId) === 1) {
                    $parsed = filter_var($rawPartId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                    if ($parsed === false) {
                        return null;
                    }
                    $partIds[] = (int)$parsed;
                } else {
                    return null;
                }
            }
            $partIds = array_values(array_unique($partIds));
            sort($partIds);
            return [
                'part_ids' => $partIds,
                'denied' => $denied,
                'can_mutate' => self::canMutateFromAssignmentContext($context),
                // These are deliberately exact lane authorities. The mixed
                // Processing surface must not grant Assembly or QC access by
                // aliasing a broader token to both lanes.
                'assembly_allowed' => $moduleAllowed(['assembly']),
                'qc_allowed' => $moduleAllowed(['qc']),
            ];
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Resolve Processing mutation eligibility from the existing assignment
     * evidence. Shell's derived presentation profile is intentionally not a
     * mutation authority, and a missing field must never default to worker.
     *
     * @param array<string,mixed> $context
     */
    private static function canMutateFromAssignmentContext(array $context): bool
    {
        $rawProfiles = $context['access_profiles'] ?? null;
        if (!is_array($rawProfiles)) {
            return false;
        }
        $rawDuties = $context['duty_codes'] ?? [];
        if (!is_string($rawDuties) && !is_array($rawDuties)) {
            return false;
        }
        $rawAppRoles = $context['app_roles'] ?? [];
        if (!is_array($rawAppRoles)) {
            return false;
        }

        $profiles = array_values(array_filter(array_map(
            static fn ($value): string => strtolower(trim((string)$value)),
            $rawProfiles
        ), static fn (string $value): bool => $value !== ''));
        $duties = is_string($rawDuties)
            ? (preg_split('/\s*,\s*/', strtolower(trim($rawDuties))) ?: [])
            : array_map(static fn ($value): string => strtolower(trim((string)$value)), $rawDuties);
        $duties = array_values(array_filter($duties, static fn (string $value): bool => $value !== ''));
        $appRoles = array_values(array_filter(array_map(
            static fn ($value): string => strtolower(trim((string)$value)),
            $rawAppRoles
        ), static fn (string $value): bool => $value !== ''));

        $readOnly = ['readonly_observer', 'materials_readonly', 'read_only', 'display'];
        if (array_intersect($readOnly, array_merge($profiles, $duties, $appRoles)) !== []) {
            return false;
        }

        foreach (['dashboard_type', 'authority_role', 'account_class'] as $field) { // validate resolved assignment evidence
            if (array_key_exists($field, $context) && !is_string($context[$field])) {
                return false;
            }
        }
        $resolvedDashboardType = strtolower(trim((string)($context['dashboard_type'] ?? ''))); // resolved assignment evidence
        $authorityRole = strtolower(trim((string)($context['authority_role'] ?? '')));
        $accountClass = strtolower(trim((string)($context['account_class'] ?? '')));
        if (in_array($resolvedDashboardType, ['display', 'tv_display'], true)
            || $authorityRole === 'tv_display'
            || $accountClass === 'tv_display') {
            return false;
        }

        if ($profiles === []) {
            return false;
        }

        $mutationProfiles = [
            'production_operations', 'assembly_operations', 'assembly_coordination',
            'qc_operations', 'qc_coordination', 'manufacturing_planning',
            'production_coordination', 'manufacturing_admin',
        ];
        $mutationRoles = ['production_leader', 'assembly_leader', 'qc_leader', 'dispatch_leader'];
        $mutationDashboards = ['production_leader', 'assembly_leader', 'qc_leader', 'dispatch_leader'];

        return array_intersect($mutationProfiles, $profiles) !== []
            || array_intersect($mutationRoles, $appRoles) !== []
            || in_array($resolvedDashboardType, $mutationDashboards, true);
    }

    /**
     * Eligible organization memberships for admission filtering.
     * Null user (display/legacy callers) returns null = no filtering,
     * preserving previous behavior. Failures fail closed to legacy-only ([]).
     *
     * @return array<int,int>|null
     */
    private static function memberOrganizationIdsForUser(?array $user): ?array
    {
        if ($user === null) {
            return null;
        }
        try {
            require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/Services/ProductionPlanRecordAdmissionService.php';
            $memberships = \Plugins\ProductionPlans\Services\ProductionPlanRecordAdmissionService::eligibleMembershipsForCurrentUser();
        } catch (\Throwable) {
            return [];
        }
        $ids = [];
        if (($memberships['state'] ?? '') === 'ok') {
            foreach ((array)($memberships['ids'] ?? []) as $membershipId) {
                $membershipId = (int)$membershipId;
                if ($membershipId > 0) {
                    $ids[] = $membershipId;
                }
            }
        }
        return $ids;
    }

    /**
     * Owned-or-legacy product organization predicate. Null ids = no filter;
     * empty ids = legacy null-owned only.
     *
     * @param array<int,int>|null $memberOrganizationIds
     * @param array<int,mixed> $params
     */
    private static function productOrgPredicateFromIds(?array $memberOrganizationIds, string $orgColumn, array &$params): string
    {
        if ($memberOrganizationIds === null) {
            return '';
        }
        if ($memberOrganizationIds === []) {
            return ' AND (' . $orgColumn . ' IS NULL)';
        }
        $placeholders = implode(',', array_fill(0, count($memberOrganizationIds), '?'));
        foreach ($memberOrganizationIds as $id) {
            $params[] = (int)$id;
        }
        return ' AND (' . $orgColumn . " IN ({$placeholders}) OR {$orgColumn} IS NULL)";
    }

    /**
     * PHP-side owned-or-legacy filter for row sets that carry product_id
     * but no organization column (AssemblyPlanService::listPlans rows).
     * One batch lookup; products missing from the lookup are treated as
     * legacy and kept.
     *
     * @param array<int,array<string,mixed>> $rows
     * @param array<int,int>|null $memberOrganizationIds
     * @return array<int,array<string,mixed>>
     */
    private static function filterRowsByProductOrg(array $rows, ?array $memberOrganizationIds): array
    {
        if ($memberOrganizationIds === null || $rows === []) {
            return $rows;
        }
        $productIds = [];
        foreach ($rows as $row) {
            $productId = (int)($row['product_id'] ?? 0);
            if ($productId > 0) {
                $productIds[$productId] = true;
            }
        }
        if ($productIds === []) {
            return $rows;
        }
        $ids = array_keys($productIds);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $orgRows = DB::fetchAll(
            "SELECT id, organization_id FROM products WHERE id IN ({$placeholders})",
            $ids
        ) ?: [];
        $orgByProduct = [];
        foreach ($orgRows as $orgRow) {
            $orgByProduct[(int)($orgRow['id'] ?? 0)] = $orgRow['organization_id'] ?? null;
        }
        return array_values(array_filter($rows, static function (array $row) use ($orgByProduct, $memberOrganizationIds): bool {
            $productId = (int)($row['product_id'] ?? 0);
            if (!array_key_exists($productId, $orgByProduct)) {
                return true;
            }
            $orgId = $orgByProduct[$productId];
            return $orgId === null || in_array((int)$orgId, $memberOrganizationIds, true);
        }));
    }

    /** @return array{0:string,1:array<int,int>} */
    private static function productScopeSql(array $partIds): array
    {
        if ($partIds === []) {
            return ['1=1', []];
        }
        return ['id IN (' . implode(',', array_fill(0, count($partIds), '?')) . ')', $partIds];
    }

    /** @param array<int,int> $partIds */
    private static function productInScope(int $productId, array $partIds): bool
    {
        return $productId > 0 && ($partIds === [] || in_array($productId, $partIds, true));
    }

    /**
     * Best-effort attribution label for completed_by fields.
     *
     * Authorization never depends on this label; it prefers an explicit user,
     * falls back to the authenticated user, then email/id, then `system`.
     */
    private static function currentUserLabel(?array $user): string
    {
        $user = $user ?? Auth::user();
        if (!is_array($user)) {
            return 'system';
        }
        $email = trim((string)($user['email'] ?? ''));
        if ($email !== '') {
            return $email;
        }
        return 'user#' . (string)($user['id'] ?? '0');
    }
}
