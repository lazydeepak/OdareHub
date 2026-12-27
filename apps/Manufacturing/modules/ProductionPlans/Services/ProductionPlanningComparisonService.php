<?php

declare(strict_types=1);

namespace Plugins\ProductionPlans\Services;

use App\Core\Auth;
use App\Core\DB;

require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/Services/ProductionPlanRecordAdmissionService.php';

/**
 * Responsibility: bounded, read-only demand/stock/supply comparison for the
 * existing Production Leader Workspace.
 * Layer: Manufacturing module service (ProductionPlans).
 * Dependencies: ProductionPlanRecordAdmissionService, Platform assignment context.
 * Key Side Effects: none (SELECT only).
 *
 * Quantity rules (derived from CoverageService persistence semantics):
 * - Daily-order `qty` rows are distinct orders and may be summed, bucketed
 *   by required date (overdue / planning window / later / undated).
 * - `usable_stock_qty` is a Product-level snapshot repeated on every open
 *   order: exactly one distinct observed value is required; conflicting
 *   values are reported as conflicted, never resolved by summation. Only
 *   timestamped open-order observations count; closed-only evidence is
 *   historical and does not establish current stock.
 * - `shortage_qty` and `coverage_pct` are per-order allocations: shortage
 *   sums over open orders; coverage is reported for the earliest open order.
 * - Part demand (mfg_part_demands) is one row per Product/date/type; the
 *   effective quantity is approved ?? adjusted ?? system.
 * - Planned quantities are supply intentions; posted actuals are distinct
 *   evidence and are never added to demand or to plans.
 * - Missing evidence is unavailable/none (value null), never verified zero.
 * No net coverage, feasibility, buffer policy or priority weight is computed.
 */
final class ProductionPlanningComparisonService
{
    public const DEFAULT_LIMIT = 20;
    public const MAX_LIMIT = 50;
    public const DEFAULT_SCAN_LIMIT = 2000;

    /**
     * @return array<string,mixed>
     */
    public static function forUser(
        ?array $user = null,
        ?string $fromDate = null,
        ?string $toDate = null,
        int $limit = self::DEFAULT_LIMIT,
        int $scanLimit = self::DEFAULT_SCAN_LIMIT
    ): array {
        $user = $user ?? Auth::user();
        if (!is_array($user) || (int)($user['id'] ?? 0) <= 0) {
            return self::outcome('unavailable', 'authenticated_identity_required');
        }
        $limit = max(1, min(self::MAX_LIMIT, $limit));
        $scanLimit = max(1, min(self::DEFAULT_SCAN_LIMIT, $scanLimit));
        $today = date('Y-m-d');
        $from = self::validDate($fromDate) ?? $today;
        $to = self::validDate($toDate) ?? date('Y-m-d', strtotime($today . ' +30 days'));
        if ($to < $from) {
            [$from, $to] = [$to, $from];
        }

        $scope = self::assignmentScope($user);
        if ($scope === null) {
            return self::outcome('unavailable', 'assignment_scope_unavailable', $from, $to);
        }
        if ($scope['denied']) {
            return self::outcome('available', '', $from, $to);
        }

        $memberships = ProductionPlanRecordAdmissionService::eligibleMembershipsForCurrentUser();
        $memberOrganizationIds = $memberships['state'] === 'ok' ? $memberships['ids'] : [];
        // Legacy policy (Pass 14): null-organization products stay visible
        // inside assignment scope even with no memberships; owned
        // organizations remain strictly membership-filtered.
        return self::buildComparison($scope['part_ids'], $scope['machine_ids'], $memberOrganizationIds, $from, $to, $limit, $scanLimit, true);
    }

    /**
     * Organization-wide comparison for existing admins (LP-R12 Model A).
     * Independently verified here (not controller-only): admin authority,
     * coverage component permission, and positive organization membership
     * recomputed server-side. Assignment scope is intentionally not applied;
     * membership remains the hard boundary. Leader forUser() is unchanged.
     *
     * @return array<string,mixed>
     */
    public static function forAdmittedOrganizations(
        ?array $user = null,
        ?string $fromDate = null,
        ?string $toDate = null,
        int $limit = self::DEFAULT_LIMIT,
        int $scanLimit = self::DEFAULT_SCAN_LIMIT
    ): array {
        $user = $user ?? Auth::user();
        if (!is_array($user) || (int)($user['id'] ?? 0) <= 0) {
            return self::outcome('unavailable', 'authenticated_identity_required');
        }
        $authorityRole = strtolower(trim((string)($user['authority_role'] ?? '')));
        if (!in_array($authorityRole, ['platform_admin', 'app_admin'], true)) {
            return self::outcome('unavailable', 'admin_required');
        }
        if (!function_exists('platform_user_access_policy_contract')) {
            return self::outcome('unavailable', 'coverage_permission_unavailable');
        }
        $decision = platform_user_access_policy_contract()->routeAccessDecision($user, '/manufacturing/coverage', 'GET'); // legacy ACL decision key
        if (($decision['allowed'] ?? false) !== true) {
            return self::outcome('unavailable', 'coverage_permission_denied');
        }
        $limit = max(1, min(self::MAX_LIMIT, $limit));
        $scanLimit = max(1, min(self::DEFAULT_SCAN_LIMIT, $scanLimit));
        $today = date('Y-m-d');
        $from = self::validDate($fromDate) ?? $today;
        $to = self::validDate($toDate) ?? date('Y-m-d', strtotime($today . ' +30 days'));
        if ($to < $from) {
            [$from, $to] = [$to, $from];
        }
        $memberships = ProductionPlanRecordAdmissionService::eligibleMembershipsForCurrentUser();
        if (($memberships['state'] ?? '') !== 'ok') {
            return self::outcome('unavailable', 'membership_evidence_unavailable', $from, $to);
        }
        $memberOrganizationIds = $memberships['ids'];
        if ($memberOrganizationIds === []) {
            return self::outcome('available', '', $from, $to);
        }
        return self::buildComparison([], [], $memberOrganizationIds, $from, $to, $limit, $scanLimit);
    }

    /**
     * @param array<int,int> $partIds
     * @param array<int,int> $machineIds
     * @param array<int,int> $memberOrganizationIds
     * @return array<string,mixed>
     */
    private static function buildComparison(array $partIds, array $machineIds, array $memberOrganizationIds, string $from, string $to, int $limit, int $scanLimit, bool $includeLegacyNull = false): array
    {
        [$partSql, $partParams] = self::scopeFilter('p', 'id', $partIds);
        $organizationPlaceholders = $memberOrganizationIds === [] ? 'NULL' : implode(',', array_fill(0, count($memberOrganizationIds), '?'));
        $productOrgPredicate = $includeLegacyNull
            ? "(p.organization_id IN ({$organizationPlaceholders}) OR p.organization_id IS NULL)"
            : "p.organization_id IN ({$organizationPlaceholders})";

        $complete = true;
        $scanned = 0;
        try {
            $products = DB::fetchAll(
                "SELECT p.id, p.parts_name, p.parts_number, p.organization_id
                 FROM products p
                 WHERE {$partSql} AND p.is_active = 1
                   AND {$productOrgPredicate}
                 ORDER BY p.parts_name ASC, p.id ASC
                 LIMIT " . ($scanLimit + 1),
                array_merge($partParams, $memberOrganizationIds)
            );
            if (count($products) > $scanLimit) {
                $complete = false;
                $products = array_slice($products, 0, $scanLimit);
            }
            $scanned += count($products);
            $productIds = array_map(static fn (array $row): int => (int)$row['id'], $products);
            $productsById = [];
            foreach ($products as $product) {
                $productsById[(int)$product['id']] = [
                    'product_id' => (int)$product['id'],
                    'product_name' => (string)($product['parts_name'] ?? ''),
                    'product_number' => (string)($product['parts_number'] ?? ''),
                    'organization_id' => (int)$product['organization_id'],
                    'open_order_demand' => self::emptyComponent('daily_orders'),
                    'demand_buckets' => [
                        'overdue' => self::emptyComponent('daily_orders'),
                        'in_window' => self::emptyComponent('daily_orders'),
                        'later' => self::emptyComponent('daily_orders'),
                        'undated' => self::emptyComponent('daily_orders'),
                    ],
                    'stock_observation' => ['state' => 'unavailable', 'reason' => 'no_stock_observation', 'value' => null, 'values' => [], 'unit' => 'pcs', 'source' => 'daily_orders', 'observed_at' => null],
                    'shortage_observation' => ['state' => 'unavailable', 'reason' => 'no_shortage_observation', 'value' => null, 'unit' => 'pcs', 'source' => 'daily_orders', 'observed_at' => null, 'record_count' => 0],
                    'coverage_observation' => ['state' => 'unavailable', 'reason' => 'no_open_order', 'value' => null, 'unit' => 'pct', 'source' => 'daily_orders', 'required_date' => null],
                    'part_demand' => ['production' => self::emptyComponent('mfg_part_demands'), 'assembly' => self::emptyComponent('mfg_part_demands'), 'qc' => self::emptyComponent('mfg_part_demands')],
                    'planned_supply_intention' => self::emptyComponent('production_plans'),
                    'timely_intentions' => [
                        'overdue' => self::emptyComponent('production_plans'),
                        'in_window' => self::emptyComponent('production_plans'),
                        'later' => self::emptyComponent('production_plans'),
                        'undated' => self::emptyComponent('production_plans'),
                    ],
                    'late_intentions' => [
                        'overdue' => self::emptyComponent('production_plans'),
                        'in_window' => self::emptyComponent('production_plans'),
                        'later' => self::emptyComponent('production_plans'),
                    ],
                    'posted_actual' => self::emptyComponent('production_entries'),
                    'urgency' => ['state' => 'unavailable', 'reason' => 'no_open_order', 'earliest_required_date' => null],
                ];
            }
            if ($productIds === []) {
                return self::outcome('available', '', $from, $to, [], $complete, $scanned);
            }
            $productPlaceholders = implode(',', array_fill(0, count($productIds), '?'));
            [$machineSql, $machineParams] = self::scopeFilter('pp', 'machine_id', $machineIds);
            [$entryMachineSql, $entryMachineParams] = self::scopeFilter('pe', 'machine_id', $machineIds);

            // Daily orders: distinct rows may be summed by bucket; stock is
            // an observed snapshot; shortage/coverage are per-order.
            $orderRows = DB::fetchAll(
                "SELECT d.id, d.product_id, d.qty, d.required_date, d.usable_stock_qty,
                        d.coverage_pct, d.shortage_qty, d.coverage_last_recalculated_at, d.status
                 FROM daily_orders d
                 INNER JOIN products p ON p.id = d.product_id
                 WHERE d.product_id IN ({$productPlaceholders})
                   AND {$productOrgPredicate}
                 ORDER BY d.required_date IS NULL ASC, d.required_date ASC, d.id ASC
                 LIMIT " . ($scanLimit + 1),
                array_merge($productIds, $memberOrganizationIds)
            );
            if (count($orderRows) > $scanLimit) {
                $complete = false;
                $orderRows = array_slice($orderRows, 0, $scanLimit);
            }
            $scanned += count($orderRows);
            $stockCandidates = [];
            $bucketMaxDate = [];
            $hasClosedOrders = [];
            $shortageTotals = [];
            $shortageCounts = [];
            $shortageObservedAt = [];
            $shortageCalculatedCounts = [];
            $shortageUncalculatedCounts = [];
            $coverageRecorded = [];
            foreach ($orderRows as $orderRow) {
                $productId = (int)$orderRow['product_id'];
                if (!isset($productsById[$productId])) {
                    continue;
                }
                $status = strtolower(trim((string)($orderRow['status'] ?? '')));
                $closed = in_array($status, ['closed', 'completed', 'cancelled', 'canceled'], true);
                if ($closed) {
                    $hasClosedOrders[$productId] = true;
                    continue;
                }
                $qty = (string)($orderRow['qty'] ?? '0');
                $bucket = self::demandBucket($orderRow['required_date'] ?? null, $from, $to);
                $component = &$productsById[$productId]['open_order_demand'];
                $component['state'] = 'recorded';
                $component['value'] = self::decimalAdd((string)($component['value'] ?? '0.00'), $qty);
                $component['record_count']++;
                unset($component);
                $bucketComponent = &$productsById[$productId]['demand_buckets'][$bucket];
                $bucketComponent['state'] = 'recorded';
                $bucketComponent['value'] = self::decimalAdd((string)($bucketComponent['value'] ?? '0.00'), $qty);
                $bucketComponent['record_count']++;
                unset($bucketComponent);
                $bucketDate = self::validDate($orderRow['required_date'] ?? null);
                if ($bucketDate !== null && (!isset($bucketMaxDate[$productId][$bucket]) || $bucketDate > $bucketMaxDate[$productId][$bucket])) {
                    $bucketMaxDate[$productId][$bucket] = $bucketDate;
                }

                // Uncalculated orders carry default-zero shortage values that
                // would understate real shortage; they are never summed.
                $observedAt = trim((string)($orderRow['coverage_last_recalculated_at'] ?? ''));
                if ($observedAt !== '') {
                    $shortageTotals[$productId] = self::decimalAdd($shortageTotals[$productId] ?? '0.00', (string)($orderRow['shortage_qty'] ?? '0'));
                    $shortageCalculatedCounts[$productId] = ($shortageCalculatedCounts[$productId] ?? 0) + 1;
                    if (!isset($shortageObservedAt[$productId]) || $observedAt > $shortageObservedAt[$productId]) {
                        $shortageObservedAt[$productId] = $observedAt;
                    }
                } else {
                    $shortageUncalculatedCounts[$productId] = ($shortageUncalculatedCounts[$productId] ?? 0) + 1;
                }
                $shortageCounts[$productId] = ($shortageCounts[$productId] ?? 0) + 1;

                $requiredDate = self::validDate($orderRow['required_date'] ?? null);
                $earliest = $productsById[$productId]['urgency']['earliest_required_date'];
                if ($requiredDate !== null && ($earliest === null || $requiredDate < $earliest)) {
                    $productsById[$productId]['urgency']['earliest_required_date'] = $requiredDate;
                }
                // Coverage is a recalculation artifact: rows that were never
                // recalculated carry no coverage evidence.
                $recalculatedAt = trim((string)($orderRow['coverage_last_recalculated_at'] ?? ''));
                if ($recalculatedAt !== '') {
                    $currentCoverage = $productsById[$productId]['coverage_observation'];
                    $currentRequired = (string)($currentCoverage['required_date'] ?? '');
                    if (empty($coverageRecorded[$productId])
                        || ($requiredDate !== null && ($currentRequired === '' || $requiredDate < $currentRequired))) {
                        $productsById[$productId]['coverage_observation'] = [
                            'state' => 'recorded',
                            'reason' => 'earliest_recalculated_open_order_coverage',
                            'value' => self::decimalText((string)($orderRow['coverage_pct'] ?? '0')),
                            'unit' => 'pct',
                            'source' => 'daily_orders',
                            'required_date' => $requiredDate,
                            'order_id' => (int)($orderRow['id'] ?? 0),
                        ];
                        $coverageRecorded[$productId] = true;
                    }
                } elseif (empty($coverageRecorded[$productId])) {
                    $productsById[$productId]['coverage_observation']['reason'] = 'coverage_never_calculated';
                }
                $stock = $orderRow['usable_stock_qty'] ?? null;
                if ($stock !== null && is_numeric((string)$stock)) {
                    $stockCandidates[$productId][] = [
                        'value' => self::decimalText((string)$stock),
                        'observed_at' => $observedAt === '' ? null : $observedAt,
                    ];
                }
            }
            foreach ($productsById as $productId => &$product) {
                $uncalculated = $shortageUncalculatedCounts[$productId] ?? 0;
                if (isset($shortageTotals[$productId])) {
                    $product['shortage_observation'] = [
                        'state' => $uncalculated > 0 ? 'incomplete' : 'recorded',
                        'reason' => $uncalculated > 0 ? 'shortage_partially_calculated' : 'per_order_shortage_sum',
                        'value' => $shortageTotals[$productId],
                        'unit' => 'pcs',
                        'source' => 'daily_orders',
                        'observed_at' => $shortageObservedAt[$productId] ?? null,
                        'record_count' => $shortageCounts[$productId] ?? 0,
                        'calculated_count' => $shortageCalculatedCounts[$productId] ?? 0,
                        'uncalculated_count' => $uncalculated,
                    ];
                } elseif ($uncalculated > 0) {
                    $product['shortage_observation'] = [
                        'state' => 'unavailable',
                        'reason' => 'coverage_never_calculated',
                        'value' => null,
                        'unit' => 'pcs',
                        'source' => 'daily_orders',
                        'observed_at' => null,
                        'record_count' => $shortageCounts[$productId] ?? 0,
                        'calculated_count' => 0,
                        'uncalculated_count' => $uncalculated,
                    ];
                }

                $candidates = $stockCandidates[$productId] ?? [];
                if ($candidates === []) {
                    if (!empty($hasClosedOrders[$productId])) {
                        $product['stock_observation']['reason'] = 'only_closed_order_evidence';
                    }
                    continue;
                }
                $timestamped = array_values(array_filter($candidates, static fn (array $c): bool => $c['observed_at'] !== null));
                if ($timestamped === []) {
                    $product['stock_observation']['reason'] = 'observation_timestamp_missing';
                    continue;
                }
                $distinct = array_values(array_unique(array_map(static fn (array $c): string => $c['value'], $timestamped)));
                sort($distinct, SORT_STRING);
                $latestObservedAt = max(array_map(static fn (array $c): string => (string)$c['observed_at'], $timestamped));
                $product['stock_observation']['observed_at'] = $latestObservedAt;
                if (count($distinct) > 1) {
                    $product['stock_observation'] = [
                        'state' => 'conflicted',
                        'reason' => 'conflicting_stock_observations',
                        'value' => null,
                        'values' => $distinct,
                        'unit' => 'pcs',
                        'source' => 'daily_orders',
                        'observed_at' => $latestObservedAt,
                    ];
                } else {
                    $product['stock_observation'] = [
                        'state' => 'recorded',
                        'reason' => 'open_order_snapshot_agreement',
                        'value' => $distinct[0],
                        'values' => $distinct,
                        'unit' => 'pcs',
                        'source' => 'daily_orders',
                        'observed_at' => $latestObservedAt,
                    ];
                }
            }
            unset($product);

            // Part demand: one authoritative row per Product/date/type.
            $demandRows = DB::fetchAll(
                "SELECT md.product_id, md.demand_type, md.system_qty, md.adjusted_qty, md.approved_qty, md.status
                 FROM mfg_part_demands md
                 INNER JOIN products p ON p.id = md.product_id
                 WHERE md.product_id IN ({$productPlaceholders})
                   AND {$productOrgPredicate}
                   AND md.demand_date BETWEEN ? AND ?
                 ORDER BY md.demand_date ASC, md.id ASC
                 LIMIT " . ($scanLimit + 1),
                array_merge($productIds, $memberOrganizationIds, [$from, $to])
            );
            if (count($demandRows) > $scanLimit) {
                $complete = false;
                $demandRows = array_slice($demandRows, 0, $scanLimit);
            }
            $scanned += count($demandRows);
            foreach ($demandRows as $demandRow) {
                $productId = (int)$demandRow['product_id'];
                $type = strtolower(trim((string)($demandRow['demand_type'] ?? '')));
                if (!isset($productsById[$productId]) || !isset($productsById[$productId]['part_demand'][$type])) {
                    continue;
                }
                $effective = $demandRow['approved_qty'] ?? $demandRow['adjusted_qty'] ?? $demandRow['system_qty'];
                $component = &$productsById[$productId]['part_demand'][$type];
                $component['state'] = 'recorded';
                $component['value'] = self::decimalAdd((string)($component['value'] ?? '0.00'), (string)($effective ?? '0'));
                $component['record_count']++;
                unset($component);
            }

            // Planned supply intentions: dated, non-terminal intentions only.
            // Completed/closed plans are fulfilled history (their actuals live
            // in the posted lane), cancelled plans are excluded entirely.
            $planRows = DB::fetchAll(
                "SELECT pp.product_id, pp.planned_qty, pp.plan_date, pp.status
                 FROM production_plans pp
                 INNER JOIN products p ON p.id = pp.product_id AND p.organization_id <=> pp.organization_id
                 INNER JOIN machines m ON m.id = pp.machine_id AND m.organization_id <=> pp.organization_id
                 WHERE pp.product_id IN ({$productPlaceholders})
                   AND {$machineSql}
                   AND (pp.organization_id IN ({$organizationPlaceholders}) OR pp.organization_id IS NULL)
                   AND LOWER(COALESCE(pp.status,'')) NOT IN ('cancelled','canceled','completed','closed')
                 ORDER BY pp.plan_date ASC, pp.id ASC
                 LIMIT " . ($scanLimit + 1),
                array_merge($productIds, $machineParams, $memberOrganizationIds)
            );
            if (count($planRows) > $scanLimit) {
                $complete = false;
                $planRows = array_slice($planRows, 0, $scanLimit);
            }
            $scanned += count($planRows);
            $plansByProduct = [];
            foreach ($planRows as $planRow) {
                $productId = (int)$planRow['product_id'];
                if (!isset($productsById[$productId])) {
                    continue;
                }
                $plansByProduct[$productId][] = $planRow;
                $component = &$productsById[$productId]['planned_supply_intention'];
                $component['state'] = 'recorded';
                $component['value'] = self::decimalAdd((string)($component['value'] ?? '0.00'), (string)($planRow['planned_qty'] ?? '0'));
                $component['record_count']++;
                unset($component);
            }
            foreach ($productsById as $productId => &$product) {
                foreach (['overdue', 'in_window', 'later'] as $bucket) {
                    $cutoff = $bucketMaxDate[$productId][$bucket] ?? null;
                    if ($cutoff === null) {
                        continue;
                    }
                    $product['timely_intentions'][$bucket]['cutoff'] = $cutoff;
                    $product['late_intentions'][$bucket]['cutoff'] = $cutoff;
                    foreach ($plansByProduct[$productId] ?? [] as $planRow) {
                        $planDate = self::validDate($planRow['plan_date'] ?? null);
                        if ($planDate === null) {
                            continue;
                        }
                        $target = $planDate <= $cutoff ? 'timely_intentions' : 'late_intentions';
                        $component = &$product[$target][$bucket];
                        $component['state'] = 'recorded';
                        $component['value'] = self::decimalAdd((string)($component['value'] ?? '0.00'), (string)($planRow['planned_qty'] ?? '0'));
                        $component['record_count']++;
                        unset($component);
                    }
                }
                if (($product['demand_buckets']['undated']['state'] ?? '') === 'recorded') {
                    $product['timely_intentions']['undated']['reason'] = 'undated_demand_has_no_timely_cutoff';
                }
            }
            unset($product);

            // Posted actuals (machine scope + exact org parity; distinct).
            $entryRows = DB::fetchAll(
                "SELECT pe.product_id, pe.good_qty
                 FROM production_entries pe
                 INNER JOIN products p ON p.id = pe.product_id AND p.organization_id <=> pe.organization_id
                 LEFT JOIN machines m ON m.id = pe.machine_id AND m.organization_id <=> pe.organization_id
                 WHERE pe.product_id IN ({$productPlaceholders})
                   AND {$entryMachineSql}
                   AND (pe.organization_id IN ({$organizationPlaceholders}) OR pe.organization_id IS NULL)
                   AND pe.production_date BETWEEN ? AND ?
                   AND pe.status = 'Posted'
                   AND (pe.machine_id IS NULL OR m.id IS NOT NULL)
                 LIMIT " . ($scanLimit + 1),
                array_merge($productIds, $entryMachineParams, $memberOrganizationIds, [$from, $to])
            );
            if (count($entryRows) > $scanLimit) {
                $complete = false;
                $entryRows = array_slice($entryRows, 0, $scanLimit);
            }
            $scanned += count($entryRows);
            foreach ($entryRows as $entryRow) {
                $productId = (int)$entryRow['product_id'];
                if (!isset($productsById[$productId])) {
                    continue;
                }
                $component = &$productsById[$productId]['posted_actual'];
                $component['state'] = 'recorded';
                $component['value'] = self::decimalAdd((string)($component['value'] ?? '0.00'), (string)($entryRow['good_qty'] ?? '0'));
                $component['record_count']++;
                unset($component);
            }
        } catch (\Throwable) {
            return self::outcome('unavailable', 'comparison_read_unavailable', $from, $to);
        }

        foreach ($productsById as &$product) {
            $earliest = $product['urgency']['earliest_required_date'];
            if ($earliest !== null) {
                $product['urgency'] = [
                    'state' => $earliest < $from ? 'overdue' : ($earliest <= $to ? 'future' : 'future'),
                    'reason' => 'descriptive_due_date_comparison',
                    'earliest_required_date' => $earliest,
                ];
                if ($earliest === $from) {
                    $product['urgency']['state'] = 'due_today';
                } elseif ($earliest < $from) {
                    $product['urgency']['state'] = 'overdue';
                }
            }
        }
        unset($product);

        $rows = array_values(array_slice($productsById, 0, $limit));
        if (count($productsById) > $limit) {
            $complete = false;
        }

        return self::outcome('available', $complete ? '' : 'scan_limit_reached', $from, $to, $rows, $complete, $scanned);
    }

    private static function demandBucket(mixed $requiredDate, string $from, string $to): string
    {
        $date = self::validDate($requiredDate);
        if ($date === null) {
            return 'undated';
        }
        if ($date < $from) {
            return 'overdue';
        }
        return $date <= $to ? 'in_window' : 'later';
    }

    /** @return array<string,mixed> */
    private static function emptyComponent(string $source): array
    {
        return ['state' => 'none', 'reason' => 'no_rows_in_window', 'value' => null, 'unit' => 'pcs', 'source' => $source, 'record_count' => 0];
    }

    /** @return array<string,mixed> */
    private static function outcome(
        string $state,
        string $reason,
        string $from = '',
        string $to = '',
        mixed $rows = [],
        bool $complete = true,
        int $scanned = 0
    ): array {
        $rows = is_array($rows) ? array_values($rows) : [];

        return [
            'state' => $state,
            'reason' => $reason,
            'semantics' => 'descriptive_comparison_only',
            'safety_certified' => false,
            'window' => ['from' => $from === '' ? null : $from, 'to' => $to === '' ? null : $to, 'complete' => $complete],
            'complete' => $complete,
            'scanned' => $scanned,
            'rows' => $rows,
        ];
    }

    private static function validDate(mixed $value): ?string
    {
        $text = trim((string)$value);
        if ($text === '' || preg_match('/^\d{4}-\d{2}-\d{2}$/', $text) !== 1) {
            return null;
        }
        $parts = explode('-', $text);
        return checkdate((int)$parts[1], (int)$parts[2], (int)$parts[0]) ? $text : null;
    }

    private static function decimalText(string $value): string
    {
        $trimmed = trim($value);
        if (preg_match('/^-?\d+(?:\.\d{1,2})?$/', $trimmed) !== 1) {
            return '0.00';
        }
        return number_format((float)$trimmed, 2, '.', '');
    }

    private static function decimalAdd(string $left, string $right): string
    {
        $leftCents = self::cents($left);
        $rightCents = self::cents($right);
        if ($leftCents === null || $rightCents === null) {
            return self::decimalText($left);
        }
        return number_format(($leftCents + $rightCents) / 100, 2, '.', '');
    }

    private static function cents(string $value): ?int
    {
        $trimmed = trim($value);
        if (preg_match('/^(-)?(\d+)(?:\.(\d{1,2}))?$/', $trimmed, $matches) !== 1) {
            return null;
        }
        $cents = ((int)$matches[2] * 100) + (int)str_pad($matches[3] ?? '0', 2, '0');
        return $matches[1] === '-' ? -$cents : $cents;
    }

    /**
     * @return array{machine_ids:array<int,int>,part_ids:array<int,int>,denied:bool}|null
     */
    private static function assignmentScope(array $user): ?array
    {
        if (!function_exists('platform_user_context_contract')) {
            return null;
        }
        try {
            $context = platform_user_context_contract()->resolveUserContext($user);
            $raw = (array)($context['scope'] ?? []);
            $denied = false;
            $out = [];
            foreach (['machine_ids', 'part_ids'] as $key) {
                if (!array_key_exists($key, $raw) || !is_array($raw[$key])) {
                    return null;
                }
                $values = [];
                foreach ($raw[$key] as $value) {
                    if ((string)$value === '-1') {
                        $denied = true;
                        continue;
                    }
                    $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                    if ($id === false) {
                        return null;
                    }
                    $values[] = (int)$id;
                }
                $out[$key] = array_values(array_unique($values));
            }
            return ['machine_ids' => $out['machine_ids'], 'part_ids' => $out['part_ids'], 'denied' => $denied];
        } catch (\Throwable) {
            return null;
        }
    }

    /** @return array{0:string,1:array<int,int>} */
    private static function scopeFilter(string $alias, string $column, array $ids): array
    {
        if ($ids === []) {
            return ['1=1', []];
        }
        return [
            $alias . '.' . $column . ' IN (' . implode(',', array_fill(0, count($ids), '?')) . ')',
            $ids,
        ];
    }
}
