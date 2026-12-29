<?php

declare(strict_types=1);

namespace Apps\Manufacturing\Services\OperatorLayerAdapters;

use App\Core\DB;
use Plugins\Machines\Services\MachineAvailabilityReadService;
use Plugins\Machines\Services\MachineLeaderDashboardService;
use Plugins\DispatchEntries\Services\DispatchLeaderDashboardService;
use Apps\Catalog\Services\ProductOrganizationScope;

/**
 * MachinesAdapter
 *
 * Data-only adapter for the /u/{operator}/machines operator view.
 * Delegates to MachineLeaderDashboardService and returns pure data arrays — no HTML.
 */
final class MachinesAdapter
{
    /**
     * @return array{
     *   kpi: array<string,int|float|null>,
     *   run_now: array<int,array<string,mixed>>,
     *   next_queue: array<int,array<string,mixed>>,
     *   delayed_jobs: array<int,array<string,mixed>>,
     *   waiting_qc: array<int,array<string,mixed>>,
     *   shift_exceptions: array<int,array<string,mixed>>,
     *   sections: array<int,string>,
     *   filters: array<string,mixed>,
     *   scope: array<string,mixed>,
     *   invalid_filters: array<int,string>,
     *   today: string,
     *   empty: bool,
     *   error: string
     * }
     */
    public static function getData(?array $user = null, string $surface = 'operator', array $query = []): array
    {
        $defaults = [
            'kpi' => [
                'run_now'       => 0,
                'next_queue'    => 0,
                'delayed_jobs'  => 0,
                'waiting_qc'    => 0,
                'planned_qty'   => 0.0,
                'produced_qty'  => 0.0,
            ],
            'run_now'      => [],
            'next_queue'   => [],
            'delayed_jobs' => [],
            'waiting_qc'   => [],
            'unallocated_qc' => null,
            'machine_availability' => [],
            'shift_exceptions' => [],
            'sections'     => [],
            'filters'      => ['machines' => [], 'sections' => []],
            'scope'        => ['machine_id' => 0, 'section' => ''],
            'invalid_filters' => [],
            'disruption'   => ['state' => 'none'],
            'today'        => date('Y-m-d'),
            'empty'        => true,
            'error'        => '',
        ];

        try {
            if ($surface !== 'display' && !self::operatorContextIsAuthorized($user)) {
                $defaults['error'] = 'operator.common.data_unavailable';
                return $defaults;
            }

            $result = MachineLeaderDashboardService::build(
                array_merge($query, ['date' => date('Y-m-d'), 'surface' => $surface]),
                $surface === 'display' ? null : $user
            );
            if ($surface !== 'display') {
                $result = self::projectScopedData($result);
                if ($result === null) {
                    $defaults['error'] = 'operator.common.data_unavailable';
                    return $defaults;
                }
            }
            $defaults['run_now']      = (array)($result['run_now'] ?? []);
            $defaults['next_queue']   = (array)($result['next_queue'] ?? []);
            $defaults['delayed_jobs'] = (array)($result['delayed_jobs'] ?? []);
            $defaults['waiting_qc']   = (array)($result['waiting_qc'] ?? []);
            $defaults['unallocated_qc'] = $result['unallocated_qc'] ?? null;
            if ($surface !== 'display') {
                $defaults['machine_availability'] = self::machineAvailabilityForRows($defaults, is_array($user) ? $user : null);
            }
            $defaults['shift_exceptions'] = self::buildShiftExceptions(
                $defaults['delayed_jobs'],
                $defaults['waiting_qc'],
                (array)($result['risk_jobs'] ?? [])
            );
            if ($surface !== 'display') {
                [$dispatchBlockedIds, $dispatchReleasableIds] = self::dispatchStageProductSets(is_array($user) ? $user : null);
                $defaults['shift_exceptions'] = self::applyDispatchStageOwnership(
                    $defaults['shift_exceptions'],
                    $dispatchBlockedIds,
                    $dispatchReleasableIds
                );
            }
            $defaults['sections']     = (array)($result['sections'] ?? []);
            $defaults['filters']      = (array)($result['filters'] ?? ['machines' => [], 'sections' => []]);
            $defaults['scope']        = (array)($result['scope'] ?? ['machine_id' => 0, 'section' => '']);
            $defaults['invalid_filters'] = (array)($result['invalid_filters'] ?? []);
            if ($surface !== 'display' && (int)($defaults['scope']['machine_id'] ?? 0) > 0) {
                try {
                    $defaults['disruption'] = self::disruptionForMachine(is_array($user) ? $user : null, (int)$defaults['scope']['machine_id']);
                } catch (\Throwable) {
                    $defaults['disruption'] = ['state' => 'unavailable'];
                }
            }
            $defaults['today']        = (string)($result['today'] ?? date('Y-m-d'));
            $defaults['kpi'] = [
                'run_now'      => count($defaults['run_now']),
                'next_queue'   => count($defaults['next_queue']),
                'delayed_jobs' => count($defaults['delayed_jobs']),
                'waiting_qc'   => count($defaults['waiting_qc']),
                'planned_qty'  => self::quantityValue($result['kpi'] ?? [], 'today_planned_qty'),
                'produced_qty' => self::quantityValue($result['kpi'] ?? [], 'today_produced_qty'),
            ];
            $total = $defaults['kpi']['run_now'] + $defaults['kpi']['next_queue'] + $defaults['kpi']['delayed_jobs'];
            $defaults['empty'] = ($total === 0);
        } catch (\Throwable $e) {
            error_log('MachinesAdapter::getData: ' . $e->getMessage());
            $defaults['error'] = 'operator.common.data_unavailable';
        }

        return $defaults;
    }

    /**
     * Consolidate already-scope-filtered workboard rows into one bounded
     * exception list for the shift leader. Delayed jobs come first, then
     * waiting QC, then at-risk jobs. Nothing is inferred beyond the existing
     * row classification, and no row is duplicated.
     *
     * @param array<int,mixed> $delayed
     * @param array<int,mixed> $waitingQc
     * @param array<int,mixed> $risk
     * @return array<int,array<string,mixed>>
     */
    /**
     * Disruption impact for the selected machine (operator surface only):
     * resolves the assignment scope and per-machine organization context
     * with the same fail-closed patterns as the availability evidence
     * below, then delegates to the read-only impact service.
     *
     * @param array<string,mixed>|null $user
     * @return array<string,mixed>
     */
    private static function disruptionForMachine(?array $user, int $machineId): array
    {
        if ($user === null) {
            return ['state' => 'unavailable'];
        }
        $scope = \Apps\Manufacturing\Services\ProductionOperationService::operatorAssignmentScope($user);
        if (!is_array($scope) || !empty($scope['denied'])) {
            return ['state' => 'unavailable'];
        }
        $machine = DB::fetchOne('SELECT id, organization_id FROM machines WHERE id = ? LIMIT 1', [$machineId]);
        if (!is_array($machine)) {
            return ['state' => 'unavailable'];
        }
        $organizationId = (int)($machine['organization_id'] ?? 0);
        $context = null;
        if ($organizationId > 0) {
            $membership = ProductOrganizationScope::resolve($organizationId, static fn () => $user);
            $resolved = $membership['context'] ?? null;
            if (($membership['allowed'] ?? false) !== true
                || !$resolved instanceof \Apps\Platform\Services\OrganizationMembershipContext
                || $resolved->organizationId() !== $organizationId) {
                return ['state' => 'unavailable'];
            }
            $context = $resolved;
        }

        return \Apps\Manufacturing\Services\ProductionDisruptionImpactService::forMachine($machineId, $context, $scope);
    }

    /**
     * Bounded per-machine availability evidence for machines already
     * present in the scoped datasets. Reuses the IPM-045 read contract
     * as-is (per-machine lookup, organization membership context per
     * distinct organization, fail-closed unresolved); display surface
     * receives no enrichment. Evidence only: never safety certification,
     * readiness, or authorization.
     *
     * @param array<string,mixed> $defaults
     * @return array<int,array<string,mixed>>
     */
    private static function machineAvailabilityForRows(array $defaults, ?array $user): array
    {
        $machineIds = [];
        foreach (['run_now', 'next_queue', 'delayed_jobs', 'waiting_qc'] as $key) {
            foreach ((array)($defaults[$key] ?? []) as $row) {
                $machineId = is_array($row) ? (int)($row['machine_id'] ?? 0) : 0;
                if ($machineId > 0 && !isset($machineIds[$machineId])) {
                    $machineIds[$machineId] = (int)($row['machine_organization_id'] ?? 0);
                }
            }
        }
        $machineIds = array_slice($machineIds, 0, 60, true);
        if ($machineIds === []) {
            return [];
        }

        $contextByOrganization = [];
        $out = [];
        foreach ($machineIds as $machineId => $organizationId) {
            if (!array_key_exists($organizationId, $contextByOrganization)) {
                $contextByOrganization[$organizationId] = null;
                if ($organizationId > 0 && is_array($user)) {
                    try {
                        $membership = ProductOrganizationScope::resolve(
                            $organizationId,
                            static fn () => $user
                        );
                        $ctx = $membership['context'] ?? null;
                        if (($membership['allowed'] ?? false) === true
                            && $ctx instanceof \Apps\Platform\Services\OrganizationMembershipContext
                            && $ctx->organizationId() === $organizationId) {
                            $contextByOrganization[$organizationId] = $ctx;
                        }
                    } catch (\Throwable) {
                        $contextByOrganization[$organizationId] = null;
                    }
                }
            }
            $evidence = MachineAvailabilityReadService::forOrganization(
                $machineId,
                $contextByOrganization[$organizationId]
            );
            $out[$machineId] = [
                'state' => (string)($evidence['state'] ?? 'unresolved'),
                'reason' => (string)($evidence['reason'] ?? ''),
                'operational_state' => $evidence['operational_state'] ?? null,
                'operational_state_observed_at' => $evidence['operational_state_observed_at'] ?? null,
                'open_intervention' => $evidence['open_intervention'] ?? null,
                'next_pinned_plan' => null,
            ];
        }

        // Next-pinned-plan context for mold setup (Pass 283): earliest
        // Planned revision-pinned plan per scoped machine/organization,
        // so technicians see which plan a setup serves. Derived only
        // for machines already present in the scoped availability rows.
        try {
            $pinnedMachineIds = array_keys($machineIds);
            $pinnedPlaceholders = implode(',', array_fill(0, count($pinnedMachineIds), '?'));
            $pinnedRows = DB::fetchAll(
                "SELECT pp.id, pp.machine_id, pp.organization_id, pp.plan_date, pp.planned_qty, pp.mold_id, pp.mold_revision_id,
                        COALESCE(NULLIF(TRIM(p.parts_name), ''), CONCAT('Part #', pp.product_id)) AS part_name
                 FROM production_plans pp
                 LEFT JOIN products p ON p.id = pp.product_id
                 WHERE pp.machine_id IN ({$pinnedPlaceholders})
                   AND pp.mold_revision_id > 0
                   AND LOWER(pp.status) = 'planned'
                 ORDER BY pp.plan_date ASC, pp.id ASC",
                $pinnedMachineIds
            ) ?: [];
            foreach ($pinnedRows as $pinnedRow) {
                if (!is_array($pinnedRow)) {
                    continue;
                }
                $pinnedMachineId = (int)($pinnedRow['machine_id'] ?? 0);
                $pinnedOrgId = (int)($pinnedRow['organization_id'] ?? 0);
                if ($pinnedMachineId <= 0 || !isset($out[$pinnedMachineId]) || ($machineIds[$pinnedMachineId] ?? null) !== $pinnedOrgId) {
                    continue;
                }
                if (($out[$pinnedMachineId]['next_pinned_plan'] ?? null) === null) {
                    $out[$pinnedMachineId]['next_pinned_plan'] = [
                        'id' => (int)($pinnedRow['id'] ?? 0),
                        'plan_date' => (string)($pinnedRow['plan_date'] ?? ''),
                        'planned_qty' => (float)($pinnedRow['planned_qty'] ?? 0),
                        'part_name' => (string)($pinnedRow['part_name'] ?? ''),
                        'mold_id' => (int)($pinnedRow['mold_id'] ?? 0),
                        'mold_revision_id' => (int)($pinnedRow['mold_revision_id'] ?? 0),
                    ];
                }
            }
        } catch (\Throwable) {
            // Presentation context only; setup mutation gates remain authoritative.
        }

        return $out;
    }

    /**
     * Assign Dispatch Leader ownership to risk exceptions whose
     * product has actual dispatch-stage evidence (blocked/hold
     * dispatch entries or releasable QC-pass candidates), following
     * the documented order-risk precedence (blocked/releasable
     * first). Pure over already-fetched evidence sets; rows without
     * dispatch evidence keep their existing mapping/unknown state.
     *
     * @param array<int,array<string,mixed>> $exceptions
     * @param array<int,int> $blockedProductIds
     * @param array<int,int> $releasableProductIds
     * @return array<int,array<string,mixed>>
     */
    public static function applyDispatchStageOwnership(array $exceptions, array $blockedProductIds, array $releasableProductIds): array
    {
        $dispatchProducts = [];
        foreach (array_merge($blockedProductIds, $releasableProductIds) as $pid) {
            if ((int)$pid > 0) {
                $dispatchProducts[(int)$pid] = true;
            }
        }
        if ($dispatchProducts === []) {
            return $exceptions;
        }
        foreach ($exceptions as &$exception) {
            if (!is_array($exception) || ($exception['kind'] ?? '') !== 'risk') {
                continue;
            }
            if (isset($dispatchProducts[(int)($exception['product_id'] ?? 0)])) {
                $exception['owner_role'] = 'Dispatch Leader';
            }
        }
        unset($exception);
        return $exceptions;
    }

    /**
     * Blocked/releasable product sets from the owning dispatch
     * dashboard service for the same actor. Fail-open: any read
     * failure yields empty sets (ownership enrichment only).
     *
     * @param array<string,mixed>|null $user
     * @return array{0:array<int,int>,1:array<int,int>}
     */
    private static function dispatchStageProductSets(?array $user): array
    {
        try {
            $dispatch = DispatchLeaderDashboardService::build(['date' => date('Y-m-d')], $user);
        } catch (\Throwable) {
            return [[], []];
        }
        $idsOf = static function (array $rows): array {
            $ids = [];
            foreach ($rows as $row) {
                if (is_array($row) && (int)($row['product_id'] ?? 0) > 0) {
                    $ids[] = (int)$row['product_id'];
                }
            }
            return array_values(array_unique($ids));
        };
        return [
            $idsOf((array)($dispatch['blocked_hold'] ?? [])),
            $idsOf((array)($dispatch['release_candidates'] ?? [])),
        ];
    }

    /**
     * Responsible lane for a risk exception row, mirroring the
     * documented order-risk ownership defaults
     * (HandoffTrackingContributionService) over the signals machine
     * risk rows actually carry. Null when no contract establishes
     * an owner for the row's signals.
     *
     * @param array<string,mixed> $row
     */
    private static function riskOwnerRole(array $row): ?string
    {
        if ((float)($row['pending_qc_qty'] ?? 0) > 0.0) {
            return 'QC Leader';
        }
        if ((float)($row['demand_shortage_qty'] ?? 0) > 0.0
            || (float)($row['min_coverage_pct'] ?? 100) < 80.0
            || (int)($row['low_orders'] ?? 0) > 0
            || (int)($row['partial_orders'] ?? 0) > 0
        ) {
            return 'Machine Leader';
        }
        return null;
    }

    public static function buildShiftExceptions(array $delayed, array $waitingQc, array $risk, int $limit = 20): array
    {
        $out = [];
        $seen = [];
        foreach ([
            'delayed' => $delayed,
            'waiting_qc' => $waitingQc,
            'risk' => $risk,
        ] as $kind => $rows) {
            foreach ($rows as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $machineId = (int)($row['machine_id'] ?? 0);
                $product = trim((string)($row['product_name'] ?? $row['parts_name'] ?? ''));
                // OH-MFG-EXECUTION-NAV-01: carry the exact plan identity when
                // the workboard row has one (pp.id); distinct plans are never
                // collapsed into one another, and no identity is fabricated
                // for contextual rows that lack one.
                $productionPlanId = (int)($row['production_plan_id'] ?? $row['id'] ?? 0);
                $productionPlanId = $productionPlanId > 0 ? $productionPlanId : 0;
                $identity = $productionPlanId > 0
                    ? 'plan:' . $productionPlanId . '|' . $kind
                    : $machineId . '|' . $product . '|' . (string)($row['planned_qty'] ?? '');
                if (isset($seen[$identity])) {
                    continue;
                }
                $seen[$identity] = true;
                // Responsible lane from existing ownership contracts:
                // delayed plans belong to the Machine Leader workboard
                // lane; waiting-QC items to the QC Leader prod→QC stage
                // owner. Risk rows follow the documented order-risk
                // defaults (HandoffTrackingContributionService) using
                // the signals present on machine risk rows: pending QC
                // → QC Leader; shortage/coverage risk → Machine Leader;
                // otherwise explicitly unknown (null). The dispatch
                // blocked/releasable branch has no signal on these rows,
                // so no Dispatch Leader assignment is inferred.
                $ownerRole = match ($kind) {
                    'delayed' => 'Machine Leader',
                    'waiting_qc' => 'QC Leader',
                    'risk' => self::riskOwnerRole($row),
                    default => null,
                };
                $out[] = [
                    'kind' => $kind,
                    'owner_role' => $ownerRole,
                    'production_plan_id' => $productionPlanId,
                    'product_id' => (int)($row['product_id'] ?? 0),
                    'machine_id' => $machineId,
                    'machine' => trim((string)($row['machine_no'] ?? $row['machine_name'] ?? '')),
                    'product' => $product,
                    'planned_qty' => $row['planned_qty'] ?? null,
                    'produced_qty' => $row['produced_qty'] ?? null,
                    'pending_qc_qty' => $row['pending_qc_qty'] ?? null,
                    'status' => trim((string)($row['status'] ?? '')),
                ];
                if (count($out) >= $limit) {
                    return $out;
                }
            }
        }

        return $out;
    }

    /**
     * Operator access requires the resolved Platform context, active app
     * assignment, module access, and an explicit scope object. An empty scope
     * object retains the existing contract's authorized-unrestricted meaning;
     * missing scope evidence does not.
     *
     * @param array<string,mixed>|null $user
     */
    public static function operatorContextIsAuthorized(?array $user): bool
    {
        if (!is_array($user) || (int)($user['id'] ?? 0) <= 0) {
            return false;
        }
        try {
            if (!function_exists('platform_user_context_contract') || !function_exists('platform_user_access_policy_contract')) {
                return false;
            }
            $context = platform_user_context_contract()->resolveUserContext($user);
            if (!is_array($context) || !array_key_exists('scope', $context) || !is_array($context['scope'])) {
                return false;
            }
            $assignedApps = array_map(
                static fn ($value): string => strtolower(trim((string)$value)),
                (array)($context['active_assigned_apps'] ?? [])
            );
            if (!in_array('manufacturing', $assignedApps, true)) {
                return false;
            }

            $policy = platform_user_access_policy_contract();
            return $policy->isAppEnabled('manufacturing')
                && $policy->canAccessModule($user, 'machines');
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Pure post-projection guard used by the runtime and isolated fixtures.
     * The Manufacturing service performs the SQL scope; this second boundary
     * keeps rows, assigned machines, filters, and count KPIs aligned if a
     * provider returns an over-broad projection.
     *
     * @param array<string,mixed> $result
     * @return array<string,mixed>|null
     */
    public static function projectScopedData(array $result): ?array
    {
        $scope = is_array($result['scope'] ?? null) ? $result['scope'] : null;
        if ($scope === null || !array_key_exists('scope_machine_ids', $scope) || !array_key_exists('scope_part_ids', $scope)
            || !is_array($scope['scope_machine_ids']) || !is_array($scope['scope_part_ids'])) {
            return null;
        }
        $machineRestriction = self::normalizeRestriction($scope['scope_machine_ids']);
        $partRestriction = self::normalizeRestriction($scope['scope_part_ids']);
        if ($machineRestriction === null || $partRestriction === null) {
            return null;
        }
        $scopeDenied = $machineRestriction['denied'] || $partRestriction['denied'];
        $machineIds = $machineRestriction['ids'];
        $partIds = $partRestriction['ids'];
        $filterRows = static function (array $rows) use ($machineIds, $partIds): array {
            return array_values(array_filter($rows, static function ($row) use ($machineIds, $partIds): bool {
                if (!is_array($row)) {
                    return false;
                }
                if ($machineIds !== [] && !in_array((int)($row['machine_id'] ?? 0), $machineIds, true)) {
                    return false;
                }
                $partId = (int)($row['product_id'] ?? $row['part_id'] ?? 0);
                return $partIds === [] || in_array($partId, $partIds, true);
            }));
        };

        foreach (['run_now', 'next_queue', 'delayed_jobs', 'waiting_qc', 'risk_jobs'] as $key) {
            $result[$key] = $filterRows((array)($result[$key] ?? []));
        }
        $machines = array_values(array_filter((array)($result['assigned_machines'] ?? []), static function ($machine) use ($machineIds): bool {
            return is_array($machine) && ($machineIds === [] || in_array((int)($machine['id'] ?? 0), $machineIds, true));
        }));

        if ($partIds !== []) {
            $recordMachineIds = [];
            foreach (['run_now', 'next_queue', 'delayed_jobs', 'waiting_qc', 'risk_jobs'] as $key) {
                foreach ((array)($result[$key] ?? []) as $row) {
                    if (is_array($row) && (int)($row['machine_id'] ?? 0) > 0) {
                        $recordMachineIds[(int)$row['machine_id']] = true;
                    }
                }
            }
            $machines = array_values(array_filter($machines, static fn (array $machine): bool => isset($recordMachineIds[(int)($machine['id'] ?? 0)])));
        }
        $result['assigned_machines'] = $machines;

        $filters = is_array($result['filters'] ?? null) ? $result['filters'] : [];
        if (isset($filters['machines']) && is_array($filters['machines']) && $machineIds !== []) {
            $filters['machines'] = array_values(array_filter($filters['machines'], static fn ($machine): bool => is_array($machine) && in_array((int)($machine['id'] ?? 0), $machineIds, true)));
        }
        if ($partIds !== []) {
            $filters['machines'] = $machines;
        }
        $filters['sections'] = array_values(array_unique(array_filter(array_map(
            static fn ($machine): string => is_array($machine) ? trim((string)($machine['section'] ?? '')) : '',
            $filters['machines'] ?? $machines
        ), static fn (string $section): bool => $section !== '')));
        sort($filters['sections']);
        $result['filters'] = $filters;
        $result['sections'] = $filters['sections'];

        if ($scopeDenied) {
            foreach (['run_now', 'next_queue', 'delayed_jobs', 'waiting_qc', 'risk_jobs', 'assigned_machines'] as $key) {
                $result[$key] = [];
            }
            $machines = [];
            $result['filters'] = ['machines' => [], 'sections' => []];
            $result['sections'] = [];
        }

        $kpi = is_array($result['kpi'] ?? null) ? $result['kpi'] : [];
        $kpi['assigned_machines'] = count($machines);
        $kpi['run_now_jobs'] = count((array)$result['run_now']);
        $kpi['next_queue_jobs'] = count((array)$result['next_queue']);
        $kpi['delayed_jobs'] = count((array)$result['delayed_jobs']);
        $kpi['waiting_qc_jobs'] = count((array)$result['waiting_qc']);
        $kpi['risk_jobs'] = count((array)$result['risk_jobs']);
        $provenance = is_array($result['quantity_provenance'] ?? null) ? $result['quantity_provenance'] : [];
        $provenanceMachineRestriction = isset($provenance['scope_machine_ids']) && is_array($provenance['scope_machine_ids'])
            ? self::normalizeRestriction($provenance['scope_machine_ids']) : null;
        $provenancePartRestriction = isset($provenance['scope_part_ids']) && is_array($provenance['scope_part_ids'])
            ? self::normalizeRestriction($provenance['scope_part_ids']) : null;
        $provenanceMachineIds = $provenanceMachineRestriction['ids'] ?? null;
        $provenancePartIds = $provenancePartRestriction['ids'] ?? null;
        $quantitiesAreScoped = ($provenance['source'] ?? '') === 'MachineLeaderDashboardService::fetchPlanRows'
            && ($provenance['complete_window'] ?? false) === true
            && !$scopeDenied
            && $provenanceMachineRestriction !== null
            && $provenancePartRestriction !== null
            && !$provenanceMachineRestriction['denied']
            && !$provenancePartRestriction['denied']
            && $provenanceMachineIds === $machineIds
            && $provenancePartIds === $partIds;
        if (!$quantitiesAreScoped) {
            $kpi['today_planned_qty'] = null;
            $kpi['today_produced_qty'] = null;
        }
        $result['kpi'] = $kpi;
        return $result;
    }

    /**
     * Normalize the existing scope contract without converting invalid values
     * into the explicit-empty unrestricted representation. The owner uses
     * [-1] as a denial sentinel when production task types are unavailable.
     *
     * @param array<int,mixed> $values
     * @return array{ids:array<int,int>,denied:bool}|null
     */
    private static function normalizeRestriction(array $values): ?array
    {
        if ($values !== [] && array_keys($values) !== range(0, count($values) - 1)) {
            return null;
        }
        if ($values === []) {
            return ['ids' => [], 'denied' => false];
        }
        if (count($values) === 1 && ($values[0] === -1 || $values[0] === '-1')) {
            return ['ids' => [], 'denied' => true];
        }

        $ids = [];
        foreach ($values as $value) {
            if (is_int($value)) {
                if ($value <= 0) {
                    return null;
                }
                $id = $value;
            } elseif (is_string($value) && preg_match('/^[1-9][0-9]*$/', $value) === 1) {
                $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                if ($id === false) {
                    return null;
                }
            } else {
                return null;
            }
            $ids[$id] = $id;
        }

        $ids = array_values($ids);
        sort($ids);
        return ['ids' => $ids, 'denied' => false];
    }

    /** @param array<string,mixed> $kpi */
    private static function quantityValue(array $kpi, string $key): ?float
    {
        if (!array_key_exists($key, $kpi) || !is_numeric($kpi[$key])) {
            return null;
        }
        return (float)$kpi[$key];
    }
}
