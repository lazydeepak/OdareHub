<?php

declare(strict_types=1);

namespace Plugins\MaterialManagement\Services;

require_once __DIR__ . '/MaterialCoverageCalculationService.php';

use App\Core\DB;
use Apps\Manufacturing\Services\DemandEngineService;

/**
 * Responsibility: Material master and inventory movement boundary —
 * material CRUD/mapping reads, stock/coverage projections, and the
 * single governed ledger-adjustment writer used by receipts,
 * consumption, and corrections.
 * Layer: Plugins\MaterialManagement\Services
 * Dependencies: MaterialCoverageCalculationService (coverage/demand
 * math), DemandEngineService, App\Core\DB.
 * Authorization: callers pass already-admitted actors/scopes; ledger
 * adjustments serialize per material (row locks) and require the
 * purpose-scoped single-use tokens issued by the recording paths.
 * Key Side Effects: postLedgerAdjustment is the only material-stock
 * writer here and runs inside the caller's transaction discipline;
 * read-only summary mode never prepares schema on read paths.
 * Tables: materials, part_material_map, material_ledger,
 * material_reservations (master + movements owned by this module).
 */
final class MaterialManagementService
{
    /**
     * @var array<string,array<int,string>>
     */
    private static array $tableColumns = [];

    /**
     * @var array<int,array<string,mixed>>|null
     */

    /**
     * @var array<int,array<string,mixed>>|null
     */
    private static ?array $planningRowsCache = null;

    /**
     * @var array<int,array<string,mixed>>|null
     */

    /**
     * True only while the host-surface summary is being assembled. This keeps
     * the existing schema-backed service methods intact for setup and mutation
     * callers while making the host read path explicitly non-mutating.
     */
    private static bool $readOnlySummaryMode = false;

    /**
     * @var array<string,string>
     */
    private const MOVEMENT_ALIASES = [
        'opening' => 'opening',
        'receipt' => 'receipt',
        'return' => 'return',
        'issue_to_production' => 'issue_to_production',
        'adjustment_plus' => 'adjustment_plus',
        'adjustment_minus' => 'adjustment_minus',
        'reservation' => 'reservation',
        'reservation_release' => 'reservation_release',
        'adjust' => 'adjustment_plus',
        'in' => 'receipt',
        'out' => 'adjustment_minus',
        'issue' => 'issue_to_production',
        'reserve' => 'reservation',
        'release' => 'reservation_release',
    ];

    /**
     * @var array<int,string>
     */
    private const ORDER_STATUSES = ['planned', 'ordered', 'partial', 'received', 'delayed', 'cancelled'];

    /**
     * @var array<int,string>
     */
    private const RECEIPT_ITEM_CLASSES = [
        'material',
        'resin_jairo_material',
        'consumable',
        'third_party_part',
        'functional_part',
        'assembly_component',
        'other',
    ];

    private const DEMAND_HORIZON_DAYS = 30;

    /**
     * @var array<string,float>
     */
    private const COVERAGE_THRESHOLDS = [
        'critical_pct' => 80.0,
        'low_pct' => 100.0,
        'high_pct' => 150.0,
        'near_full_pct' => 85.0,
        'overflow_attention_pct' => 25.0,
    ];

    /**
     * @return array<int,array<string,mixed>>
     */
    public static function planningBuckets(): array
    {
        $today = date('Y-m-d');

        return [
            ['key' => 'today', 'label' => 'Today', 'start_date' => $today, 'end_date' => $today, 'days' => 0],
            ['key' => 'next_7', 'label' => 'Next 7 Days', 'start_date' => $today, 'end_date' => date('Y-m-d', strtotime('+7 days')), 'days' => 7],
            ['key' => 'next_14', 'label' => 'Next 14 Days', 'start_date' => $today, 'end_date' => date('Y-m-d', strtotime('+14 days')), 'days' => 14],
            ['key' => 'next_30', 'label' => 'Next 30 Days', 'start_date' => $today, 'end_date' => date('Y-m-d', strtotime('+30 days')), 'days' => 30],
        ];
    }

    /**
     * Aggregate material coverage/order evidence into dashboard counts.
     *
     * Counts derive from the same coverageRows()/orderRows() projections
     * used by the screens (with read-only summary mode synchronized into
     * the calculation service); late-incoming materials are de-duplicated
     * by material id across coverage and order evidence, and shortage risk
     * is Critical + Low coverage statuses.
     *
     * @return array<string,int>
     */
    public static function summary(): array
    {
        $coverageRows = self::coverageRows();
        $orderRows = self::orderRows();
        $statusCounts = [
            'Critical' => 0,
            'Low' => 0,
            'Balanced' => 0,
            'High' => 0,
            'Overflow Risk' => 0,
        ];
        $lateIncomingMaterials = [];
        $actionNow = 0;
        $monitor = 0;
        $delayInbound = 0;

        foreach ($coverageRows as $row) {
            $status = (string)($row['coverage_status'] ?? 'Balanced');
            if (isset($statusCounts[$status])) {
                $statusCounts[$status]++;
            }
            if (!empty($row['has_delayed_inbound']) || !empty($row['late_incoming_risk'])) {
                $materialId = (int)($row['material_id'] ?? 0);
                if ($materialId > 0) {
                    $lateIncomingMaterials[$materialId] = true;
                }
            }
            $action = (string)($row['recommended_action'] ?? '');
            if ($action === 'Buy / Plan Now') {
                $actionNow++;
            } elseif ($action === 'Monitor') {
                $monitor++;
            } elseif ($action === 'Delay Inbound') {
                $delayInbound++;
            }
        }

        foreach ($orderRows as $row) {
            if (empty($row['has_delayed_inbound']) && empty($row['late_incoming_risk'])) {
                continue;
            }
            $materialId = (int)($row['material_id'] ?? 0);
            if ($materialId > 0) {
                $lateIncomingMaterials[$materialId] = true;
            }
        }

        return [
            'materials_count' => count(self::materials()),
            'critical_count' => $statusCounts['Critical'],
            'low_count' => $statusCounts['Low'],
            'balanced_count' => $statusCounts['Balanced'],
            'high_count' => $statusCounts['High'],
            'overflow_count' => $statusCounts['Overflow Risk'],
            'incoming_delay_count' => count($lateIncomingMaterials),
            'action_now_count' => $actionNow,
            'monitor_count' => $monitor,
            'delay_inbound_count' => $delayInbound,
            'shortage_risk_count' => $statusCounts['Critical'] + $statusCounts['Low'],
            'overstock_risk_count' => $statusCounts['High'],
            'storage_overflow_count' => $statusCounts['Overflow Risk'],
        ];
    }

    /**
     * Build the host-surface summary without schema preparation or demand
     * recalculation. An empty result means the required source evidence is not
     * available; callers must not render it as verified zero activity.
     *
     * @return array<string,mixed>
     */
    public static function summaryReadOnly(): array
    {
        if (!self::readOnlySummaryStorageReady()) {
            return [];
        }

        self::$readOnlySummaryMode = true;
        try {
            return self::summary();
        } catch (\Throwable $e) {
            return [];
        } finally {
            self::$readOnlySummaryMode = false;
        }
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public static function materials(): array
    {
        self::syncCoverageReadOnlyMode();
        return MaterialCoverageCalculationService::materials();
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public static function materialOptions(): array
    {
        return DB::fetchAll(
            "SELECT
                id,
                COALESCE(NULLIF(material_number, ''), material_code) AS material_number,
                COALESCE(NULLIF(material_number, ''), material_code) AS material_code,
                material_name,
                material_type,
                material_subtype,
                storage_location,
                COALESCE(NULLIF(uom, ''), unit, 'kg') AS uom,
                COALESCE(NULLIF(uom, ''), unit, 'kg') AS unit,
                COALESCE(pack_size, 0) AS pack_size,
                COALESCE(standard_cost, standard_unit_cost, 0) AS standard_cost,
                COALESCE(standard_cost, standard_unit_cost, 0) AS standard_unit_cost
             FROM materials
             WHERE is_active = 1
             ORDER BY material_name ASC"
        );
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public static function productOptions(): array
    {
        try {
            return DB::fetchAll("SELECT id, parts_name, parts_number FROM products ORDER BY parts_name ASC");
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public static function mappingRows(): array
    {
        MaterialSchemaService::ensureSchema();

        try {
            return DB::fetchAll(
                "SELECT
                    pm.*,
                    COALESCE(NULLIF(pm.qty_per_part, 0), pm.usage_qty, 0) AS qty_per_part,
                    COALESCE(NULLIF(pm.qty_per_part, 0), pm.usage_qty, 0) AS usage_qty,
                    COALESCE(NULLIF(pm.uom, ''), pm.usage_unit, m.uom, m.unit, 'kg') AS uom,
                    COALESCE(NULLIF(pm.uom, ''), pm.usage_unit, m.uom, m.unit, 'kg') AS usage_unit,
                    p.parts_name,
                    p.parts_number,
                    COALESCE(NULLIF(m.material_number, ''), m.material_code) AS material_number,
                    COALESCE(NULLIF(m.material_number, ''), m.material_code) AS material_code,
                    m.material_name,
                    COALESCE(NULLIF(m.uom, ''), m.unit, 'kg') AS unit
                 FROM part_material_map pm
                 INNER JOIN materials m ON m.id = pm.material_id
                 LEFT JOIN products p ON p.id = pm.product_id
                 ORDER BY p.parts_name ASC, pm.sequence_no ASC, m.material_name ASC, pm.effective_from ASC"
            );
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public static function stockRows(): array
    {
        $rows = self::baseStockRows();
        usort($rows, static function (array $a, array $b): int {
            return strcmp((string)($a['material_name'] ?? ''), (string)($b['material_name'] ?? ''));
        });
        return $rows;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public static function coverageRows(): array
    {
        return self::materialCoverageModelRows();
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public static function planningRows(): array
    {
        if (self::$planningRowsCache !== null) {
            return self::$planningRowsCache;
        }

        self::ensureSchemaForCurrentOperation();

        $coverageRows = self::materialCoverageModelRows();
        $stockMap = [];
        foreach (self::baseStockRows() as $row) {
            $stockMap[(int)$row['id']] = $row;
        }

        $capacityMap = self::capacitySummaryMap();
        $incomingByMaterial = self::incomingOrdersByMaterial(self::rawOrderRows());
        $demandByMaterial = self::demandLinesByMaterial();
        $planLinesByMaterial = self::productionPlanLinesByMaterial();
        $buckets = self::planningBuckets();

        $rows = [];
        foreach ($coverageRows as $coverageRow) {
            $materialId = (int)($coverageRow['material_id'] ?? 0);
            $stock = $stockMap[$materialId] ?? [];
            $demandLines = $demandByMaterial[$materialId] ?? [];
            $incomingLines = $incomingByMaterial[$materialId] ?? [];
            $capacity = $capacityMap[$materialId] ?? ['capacity_qty' => (float)($coverageRow['max_storage_qty'] ?? 0), 'slot_count' => 0];

            $openingOnHand = (float)($stock['on_hand_qty'] ?? 0);
            $openingReserved = max(0.0, (float)($stock['reserved_qty'] ?? 0));
            $openingAvailable = (float)($stock['available_qty'] ?? ($openingOnHand - $openingReserved));
            $safetyStock = max(0.0, (float)($coverageRow['safety_stock_qty'] ?? 0));
            $materialMax = max(0.0, (float)($coverageRow['max_storage_qty'] ?? 0));
            $capacityQty = max(0.0, (float)($capacity['capacity_qty'] ?? 0));
            $effectiveCapacity = $capacityQty > 0 ? $capacityQty : $materialMax;

            $bucketSummaries = [];
            $confirmedIncomingCumulative = 0.0;
            $plannedIncomingCumulative = 0.0;
            $demandCumulative = 0.0;

            foreach ($buckets as $bucket) {
                $bucketEnd = (string)$bucket['end_date'];
                $demandInBucket = MaterialCoverageCalculationService::sumLinesUntil($demandLines, $bucketEnd, 'required_qty');
                $confirmedIncoming = MaterialCoverageCalculationService::sumIncomingUntil($incomingLines, $bucketEnd, true);
                $plannedIncoming = MaterialCoverageCalculationService::sumIncomingUntil($incomingLines, $bucketEnd, false);

                $demandCumulative = $demandInBucket;
                $confirmedIncomingCumulative = $confirmedIncoming;
                $plannedIncomingCumulative = $plannedIncoming;

                $projectedAvailable = $openingAvailable + $confirmedIncomingCumulative - $demandCumulative;
                $projectedPhysicalConfirmed = $openingOnHand + $confirmedIncomingCumulative - $demandCumulative;
                $projectedPhysicalPlanned = $openingOnHand + $confirmedIncomingCumulative + $plannedIncomingCumulative - $demandCumulative;
                $bufferRecoveryNeed = max(0.0, $safetyStock - $projectedAvailable);
                $netNeed = max(0.0, $bufferRecoveryNeed);
                $status = MaterialCoverageCalculationService::classifyCoverageStatus($projectedAvailable, $safetyStock, $effectiveCapacity, $projectedPhysicalConfirmed, $projectedPhysicalPlanned);

                $bucketSummaries[(string)$bucket['key']] = [
                    'label' => (string)$bucket['label'],
                    'end_date' => $bucketEnd,
                    'demand_qty' => round($demandCumulative, 2),
                    'confirmed_incoming_qty' => round($confirmedIncomingCumulative, 2),
                    'planned_incoming_qty' => round($plannedIncomingCumulative, 2),
                    'projected_available_qty' => round($projectedAvailable, 2),
                    'projected_physical_qty' => round($projectedPhysicalConfirmed, 2),
                    'planned_physical_qty' => round($projectedPhysicalPlanned, 2),
                    'net_need_qty' => round($netNeed, 2),
                    'status' => $status,
                ];
            }

            $trace = MaterialCoverageCalculationService::planTrace($openingAvailable, $openingOnHand, $demandLines, $incomingLines, $effectiveCapacity, $safetyStock);
            $overallStatus = (string)($coverageRow['coverage_status'] ?? MaterialCoverageCalculationService::worstStatus(array_map(static fn (array $bucket): string => (string)($bucket['status'] ?? 'Balanced'), $bucketSummaries), (string)($trace['status'] ?? 'Balanced')));
            $hasDelayedInbound = !empty($coverageRow['has_delayed_inbound']) || !empty($trace['has_delayed_inbound']) || !empty($trace['late_incoming_risk']);
            $recommendedAction = (string)($coverageRow['recommended_action'] ?? MaterialCoverageCalculationService::recommendedAction($overallStatus, (float)($trace['net_need_qty'] ?? 0), $hasDelayedInbound));
            // Recompute the suggestion with the trace first-shortage date
            // (model rows only know earliest demand).
            $suggestedOrder = MaterialCoverageCalculationService::suggestedOrderPlan(
                (float)($coverageRow['shortage_qty'] ?? 0),
                (float)($bucketSummaries['next_30']['projected_available_qty'] ?? $coverageRow['net_available_qty'] ?? 0),
                $safetyStock,
                (float)($bucketSummaries['next_30']['planned_physical_qty'] ?? 0),
                $effectiveCapacity,
                (float)($coverageRow['pack_size'] ?? 0),
                (float)($coverageRow['min_order_qty'] ?? 0),
                (float)($coverageRow['order_lot_size'] ?? 0),
                (string)($trace['first_shortage_date'] ?? ''),
                (string)($coverageRow['earliest_demand_date'] ?? ''),
                (int)($coverageRow['lead_time_days'] ?? 0)
            );

            $rows[] = [
                'material_id' => $materialId,
                'material_number' => (string)($coverageRow['material_number'] ?? $coverageRow['material_code'] ?? ''),
                'material_code' => (string)($coverageRow['material_code'] ?? ''),
                'material_name' => (string)($coverageRow['material_name'] ?? ''),
                'material_type' => (string)($coverageRow['material_type'] ?? ''),
                'unit' => (string)($coverageRow['unit'] ?? ''),
                'supplier_name' => (string)($coverageRow['supplier_name'] ?? ''),
                'lead_time_days' => (int)($coverageRow['lead_time_days'] ?? 0),
                'safety_stock_qty' => round($safetyStock, 2),
                'effective_storage_capacity_qty' => round($effectiveCapacity, 2),
                'storage_slot_count' => (int)($capacity['slot_count'] ?? 0),
                'storage_location' => (string)($coverageRow['storage_location'] ?? ''),
                'on_hand_qty' => round($openingOnHand, 2),
                'reserved_qty' => round($openingReserved, 2),
                'effective_available_qty' => round((float)($coverageRow['current_available_qty'] ?? $openingAvailable), 2),
                'confirmed_incoming_30_qty' => round((float)($bucketSummaries['next_30']['confirmed_incoming_qty'] ?? 0), 2),
                'planned_incoming_30_qty' => round((float)($bucketSummaries['next_30']['planned_incoming_qty'] ?? 0), 2),
                'demand_30_qty' => round((float)($coverageRow['scrap_adjusted_demand_qty'] ?? ($bucketSummaries['next_30']['demand_qty'] ?? 0)), 2),
                'projected_available_30_qty' => round((float)($bucketSummaries['next_30']['projected_available_qty'] ?? 0), 2),
                'net_need_30_qty' => round((float)($coverageRow['shortage_qty'] ?? $trace['net_need_qty'] ?? 0), 2),
                'gross_demand_qty' => round((float)($coverageRow['gross_demand_qty'] ?? 0), 2),
                'scrap_adjusted_demand_qty' => round((float)($coverageRow['scrap_adjusted_demand_qty'] ?? 0), 2),
                'inbound_qty' => round((float)($coverageRow['inbound_qty'] ?? 0), 2),
                'net_available_qty' => round((float)($coverageRow['net_available_qty'] ?? 0), 2),
                'shortage_qty' => round((float)($coverageRow['shortage_qty'] ?? 0), 2),
                'surplus_qty' => round((float)($coverageRow['surplus_qty'] ?? 0), 2),
                'coverage_pct' => round((float)($coverageRow['coverage_pct'] ?? 0), 2),
                'number_of_products_using_material' => (int)($coverageRow['number_of_products_using_material'] ?? 0),
                'top_contributing_products' => (array)($coverageRow['top_contributing_products'] ?? []),
                'coverage_driver_summary' => (string)($coverageRow['coverage_driver_summary'] ?? ''),
                'coverage_status' => $overallStatus,
                'has_delayed_inbound' => $hasDelayedInbound,
                'late_incoming_risk' => $hasDelayedInbound,
                'inbound_delivery_status' => $hasDelayedInbound ? 'Delayed Inbound' : 'On Schedule',
                'delayed_inbound_reason' => (string)($coverageRow['delayed_inbound_reason'] ?? $trace['delayed_inbound_reason'] ?? ''),
                'delayed_inbound_note' => (string)($coverageRow['delayed_inbound_note'] ?? $trace['delayed_inbound_note'] ?? ''),
                'delayed_inbound_order_ids' => (array)($coverageRow['delayed_inbound_order_ids'] ?? $trace['delayed_inbound_order_ids'] ?? []),
                'recommended_action' => $recommendedAction,
                'suggested_order_qty' => $suggestedOrder['suggested_order_qty'],
                'suggested_order_by' => $suggestedOrder['suggested_order_by'],
                'suggested_order_reason' => $suggestedOrder['suggested_order_reason'],
                'suggested_storage_capped' => $suggestedOrder['suggested_storage_capped'],
                'suggested_storage_headroom_qty' => $suggestedOrder['suggested_storage_headroom_qty'],
                'bucket_summaries' => $bucketSummaries,
                'affected_plans' => (array)($trace['affected_plans'] ?? []),
                'related_plan_lines' => array_slice($planLinesByMaterial[$materialId] ?? [], 0, 12),
                'trace_shortage_date' => (string)($coverageRow['earliest_demand_date'] ?? $trace['first_shortage_date'] ?? ''),
                'trace_overflow_date' => (string)($trace['first_overflow_date'] ?? ''),
            ];
        }

        usort($rows, static function (array $a, array $b): int {
            $priority = ['Critical' => 0, 'Overflow Risk' => 1, 'Low' => 2, 'High' => 3, 'Balanced' => 4];
            $aStatus = !empty($a['has_delayed_inbound']) ? -1 : ($priority[(string)($a['coverage_status'] ?? 'Balanced')] ?? 9);
            $bStatus = !empty($b['has_delayed_inbound']) ? -1 : ($priority[(string)($b['coverage_status'] ?? 'Balanced')] ?? 9);
            if ($aStatus !== $bStatus) {
                return $aStatus <=> $bStatus;
            }
            return strcmp((string)($a['material_name'] ?? ''), (string)($b['material_name'] ?? ''));
        });

        self::$planningRowsCache = $rows;
        return self::$planningRowsCache;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public static function orderRows(): array
    {
        self::ensureSchemaForCurrentOperation();

        $planningByMaterial = [];
        $delayedInboundOrderIds = [];
        foreach (self::planningRows() as $planningRow) {
            $planningByMaterial[(int)($planningRow['material_id'] ?? 0)] = $planningRow;
            foreach ((array)($planningRow['delayed_inbound_order_ids'] ?? []) as $orderId) {
                $delayedInboundOrderIds[(int)$orderId] = true;
            }
        }

        $rows = self::rawOrderRows();

        foreach ($rows as &$row) {
            $status = strtolower(trim((string)($row['status'] ?? '')));
            $remainingQty = MaterialCoverageCalculationService::remainingOrderQty($row);
            $hasDelayedInbound = !empty($delayedInboundOrderIds[(int)($row['id'] ?? 0)]);
            $planning = $planningByMaterial[(int)($row['material_id'] ?? 0)] ?? [];

            $row['remaining_qty'] = round($remainingQty, 2);
            $row['confirmed_for_coverage'] = MaterialCoverageCalculationService::isConfirmedOrderStatus($status);
            $row['has_delayed_inbound'] = $hasDelayedInbound;
            $row['late_incoming_risk'] = $hasDelayedInbound;
            $row['inbound_delivery_status'] = $hasDelayedInbound ? 'Delayed Inbound' : 'On Schedule';
            $row['status_label'] = MaterialCoverageCalculationService::orderStatusLabel($status);
            $row['delayed_inbound_reason'] = $hasDelayedInbound
                ? MaterialCoverageCalculationService::delayedInboundReasonForOrder($status, (string)($planning['delayed_inbound_reason'] ?? ''))
                : '';
        }
        unset($row);

        return $rows;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public static function capacityRows(): array
    {
        $rows = [];
        $planningMap = [];
        foreach (self::planningRows() as $row) {
            $planningMap[(int)$row['material_id']] = $row;
        }

        foreach (MaterialCoverageCalculationService::capacitySummaryRawRows() as $row) {
            $materialId = (int)($row['material_id'] ?? 0);
            $plan = $planningMap[$materialId] ?? [];
            $projectedPhysical = (float)(($plan['bucket_summaries']['next_30']['planned_physical_qty'] ?? $row['current_qty']) ?? 0);
            $maxCapacity = (float)($row['max_capacity_qty'] ?? 0);

            $row['projected_qty_30'] = round($projectedPhysical, 2);
            $row['occupancy_pct'] = $maxCapacity > 0 ? round((((float)($row['current_qty'] ?? 0)) / $maxCapacity) * 100, 2) : 0.0;
            $row['projected_occupancy_pct'] = $maxCapacity > 0 ? round(($projectedPhysical / $maxCapacity) * 100, 2) : 0.0;
            $row['storage_status'] = MaterialCoverageCalculationService::classifyStorageStatus($projectedPhysical, $maxCapacity);
            $rows[] = $row;
        }

        usort($rows, static function (array $a, array $b): int {
            return ((float)($b['projected_occupancy_pct'] ?? 0)) <=> ((float)($a['projected_occupancy_pct'] ?? 0));
        });

        return $rows;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public static function costRows(): array
    {
        MaterialSchemaService::ensureSchema();

        return DB::fetchAll(
            "SELECT
                m.id,
                COALESCE(NULLIF(m.material_number, ''), m.material_code) AS material_number,
                COALESCE(NULLIF(m.material_number, ''), m.material_code) AS material_code,
                m.material_name,
                COALESCE(NULLIF(m.uom, ''), m.unit, 'kg') AS uom,
                COALESCE(NULLIF(m.uom, ''), m.unit, 'kg') AS unit,
                COALESCE(m.standard_cost, m.standard_unit_cost, 0) AS standard_cost,
                COALESCE(m.standard_cost, m.standard_unit_cost, 0) AS standard_unit_cost,
                COALESCE(stock.on_hand_qty, 0) AS on_hand_qty,
                ROUND(COALESCE(stock.on_hand_qty, 0) * COALESCE(m.standard_cost, m.standard_unit_cost, 0), 2) AS stock_value,
                COALESCE(open_orders.open_qty, 0) AS open_order_qty,
                ROUND(COALESCE(open_orders.open_qty, 0) * COALESCE(m.standard_cost, m.standard_unit_cost, 0), 2) AS exposure_value
             FROM materials m
             LEFT JOIN (
                SELECT material_id, SUM(qty_delta) AS on_hand_qty
                FROM material_ledger
                GROUP BY material_id
             ) stock ON stock.material_id = m.id
             LEFT JOIN (
                SELECT material_id, SUM(GREATEST(planned_qty - received_qty, 0)) AS open_qty
                FROM material_orders
                WHERE LOWER(status) IN ('planned', 'ordered', 'partial', 'delayed')
                GROUP BY material_id
             ) open_orders ON open_orders.material_id = m.id
             ORDER BY exposure_value DESC, stock_value DESC, m.material_name ASC"
        );
    }

    /**
     * @return array<string,mixed>|null
     */
    public static function materialDetail(int $materialId): ?array
    {
        MaterialSchemaService::ensureSchema();

        $material = DB::fetchOne(
            "SELECT
                m.*,
                COALESCE(NULLIF(m.material_number, ''), m.material_code) AS material_number,
                COALESCE(NULLIF(m.material_number, ''), m.material_code) AS material_code,
                COALESCE(NULLIF(m.uom, ''), m.unit, 'kg') AS uom,
                COALESCE(NULLIF(m.uom, ''), m.unit, 'kg') AS unit,
                COALESCE(NULLIF(m.vendor_name, ''), m.supplier_name, '') AS vendor_name,
                COALESCE(NULLIF(m.vendor_name, ''), m.supplier_name, '') AS supplier_name,
                COALESCE(m.minimum_stock_qty, m.safety_stock_qty, 0) AS minimum_stock_qty,
                COALESCE(NULLIF(m.reorder_point_qty, 0), m.safety_stock_qty, m.minimum_stock_qty, 0) AS reorder_point_qty,
                COALESCE(NULLIF(m.maximum_stock_qty, 0), m.max_storage_qty, 0) AS maximum_stock_qty,
                COALESCE(m.storage_capacity_qty, NULLIF(m.max_storage_qty, 0)) AS storage_capacity_qty,
                COALESCE(m.standard_cost, m.standard_unit_cost, 0) AS standard_cost,
                COALESCE(m.standard_cost, m.standard_unit_cost, 0) AS standard_unit_cost
             FROM materials m
             WHERE m.id = ? LIMIT 1",
            [$materialId]
        );
        if ($material === null) {
            return null;
        }

        $stock = null;
        foreach (self::stockRows() as $row) {
            if ((int)($row['id'] ?? 0) === $materialId) {
                $stock = $row;
                break;
            }
        }

        $coverage = null;
        foreach (self::coverageRows() as $row) {
            if ((int)($row['material_id'] ?? 0) === $materialId) {
                $coverage = $row;
                break;
            }
        }

        $planning = null;
        foreach (self::planningRows() as $row) {
            if ((int)($row['material_id'] ?? 0) === $materialId) {
                $planning = $row;
                break;
            }
        }

        $orders = array_values(array_filter(
            self::orderRows(),
            static fn (array $row): bool => (int)($row['material_id'] ?? 0) === $materialId
        ));

        $capacity = array_values(array_filter(
            self::capacityRows(),
            static fn (array $row): bool => (int)($row['material_id'] ?? 0) === $materialId
        ));

        $mappings = array_values(array_filter(
            self::mappingRows(),
            static fn (array $row): bool => (int)($row['material_id'] ?? 0) === $materialId
        ));

        $reservations = DB::fetchAll(
            "SELECT *
             FROM material_reservations
             WHERE material_id = ?
             ORDER BY COALESCE(required_by_date, '9999-12-31') ASC, id DESC",
            [$materialId]
        );

        $recentLedger = DB::fetchAll(
            "SELECT id, movement_type, qty_delta, reserved_delta, ledger_reference, reference_type, reference_id, notes, created_at
             FROM material_ledger
             WHERE material_id = ?
             ORDER BY created_at DESC, id DESC
             LIMIT 12",
            [$materialId]
        );

        return [
            'material' => $material,
            'stock' => $stock,
            'coverage' => $coverage,
            'planning' => $planning,
            'orders' => $orders,
            'capacity' => $capacity,
            'mappings' => $mappings,
            'reservations' => $reservations,
            'recent_ledger' => $recentLedger,
        ];
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public static function partStatusRowsForProduction(string $date, int $machineId = 0): array
    {
        MaterialSchemaService::ensureSchema();

        $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? $date : date('Y-m-d');
        $context = MaterialAccessService::context();
        $scope = (array)($context['scope'] ?? []);
        $scopeMachineIds = array_values(array_filter(array_map('intval', (array)($scope['machine_ids'] ?? [])), static fn (int $id): bool => $id > 0));
        $scopePartIds = array_values(array_filter(array_map('intval', (array)($scope['part_ids'] ?? [])), static fn (int $id): bool => $id > 0));

        $where = ['pp.plan_date = ?'];
        $params = [$date];
        if ($machineId > 0) {
            $where[] = 'pp.machine_id = ?';
            $params[] = $machineId;
        }
        if ($scopeMachineIds !== []) {
            $ph = implode(',', array_fill(0, count($scopeMachineIds), '?'));
            $where[] = "pp.machine_id IN ({$ph})";
            foreach ($scopeMachineIds as $scopeMachineId) {
                $params[] = $scopeMachineId;
            }
        }
        if ($scopePartIds !== []) {
            $ph = implode(',', array_fill(0, count($scopePartIds), '?'));
            $where[] = "pp.product_id IN ({$ph})";
            foreach ($scopePartIds as $scopePartId) {
                $params[] = $scopePartId;
            }
        }

        $rows = DB::fetchAll(
            "SELECT DISTINCT
                pp.product_id,
                pp.machine_id,
                p.parts_name,
                p.parts_number,
                m.machine_no,
                m.machine_name
             FROM production_plans pp
             INNER JOIN products p ON p.id = pp.product_id
             INNER JOIN machines m ON m.id = pp.machine_id
             WHERE " . implode(' AND ', $where) . "
             ORDER BY m.machine_no ASC, p.parts_name ASC, p.id ASC",
            $params
        );

        $planningMap = [];
        foreach (self::planningRows() as $planningRow) {
            $planningMap[(int)($planningRow['material_id'] ?? 0)] = $planningRow;
        }

        $mappingRows = self::mappingRows();
        $materialIndex = [];
        foreach ($mappingRows as $mappingRow) {
            $materialIndex[(int)($mappingRow['product_id'] ?? 0)][] = $mappingRow;
        }

        $statusWeight = static function (string $status): int {
            return match ($status) {
                'Critical' => 4,
                'Overflow Risk' => 3,
                'Low' => 2,
                'High' => 1,
                default => 0,
            };
        };

        $partRows = [];
        foreach ($rows as $row) {
            $productId = (int)($row['product_id'] ?? 0);
            $linkedMaterials = $materialIndex[$productId] ?? [];
            $partStatus = 'Balanced';
            $delayed = false;
            $materials = [];
            $topMaterialId = 0;
            $topMaterialName = '';
            foreach ($linkedMaterials as $linkedMaterial) {
                $materialId = (int)($linkedMaterial['material_id'] ?? 0);
                $planning = $planningMap[$materialId] ?? null;
                if (!is_array($planning)) {
                    continue;
                }
                $coverageStatus = (string)($planning['coverage_status'] ?? 'Balanced');
                $lateIncoming = !empty($planning['has_delayed_inbound']) || !empty($planning['late_incoming_risk']);
                if (
                    $statusWeight($coverageStatus) > $statusWeight($partStatus)
                    || ($statusWeight($coverageStatus) === $statusWeight($partStatus) && $lateIncoming && !$delayed)
                ) {
                    $partStatus = $coverageStatus;
                    $topMaterialId = $materialId;
                    $topMaterialName = (string)($planning['material_name'] ?? $linkedMaterial['material_name'] ?? '-');
                }
                if ($lateIncoming) {
                    $delayed = true;
                    if ($topMaterialId === 0) {
                        $topMaterialId = $materialId;
                        $topMaterialName = (string)($planning['material_name'] ?? $linkedMaterial['material_name'] ?? '-');
                    }
                }
                $materials[] = [
                    'material_id' => $materialId,
                    'material_name' => (string)($planning['material_name'] ?? $linkedMaterial['material_name'] ?? '-'),
                    'coverage_status' => $coverageStatus,
                    'has_delayed_inbound' => $lateIncoming,
                    'late_incoming_risk' => $lateIncoming,
                    'detail_url' => '/apps/manufacturing/materials/detail?id=' . $materialId,
                ];
            }

            $materialReady = $partStatus === 'Balanced' || $partStatus === 'High';
            if ($delayed) {
                $materialReady = false;
            }

            $partRows[] = [
                'product_id' => $productId,
                'machine_id' => (int)($row['machine_id'] ?? 0),
                'machine_no' => (string)($row['machine_no'] ?? '-'),
                'machine_name' => (string)($row['machine_name'] ?? '-'),
                'parts_name' => (string)($row['parts_name'] ?? '-'),
                'parts_number' => (string)($row['parts_number'] ?? ''),
                'material_ready' => $materialReady,
                'coverage_status' => $delayed ? 'Delivery Delayed' : $partStatus,
                'top_material_id' => $topMaterialId,
                'top_material_name' => $topMaterialName,
                'materials' => $materials,
            ];
        }

        return $partRows;
    }

    /**
     * Create a material master, writing canonical and legacy alias columns together.
     *
     * Quantities pass through the calculation service's non-negative
     * guards; reorder defaults to minimum/safety when omitted, and both
     * naming generations (material_number/material_code, minimum/safety,
     * maximum/storage) are populated so older readers stay consistent.
     * Authorization remains the caller's responsibility.
     *
     * @param array<string,mixed> $input
     */
    public static function createMaterial(array $input): void
    {
        MaterialSchemaService::ensureSchema();

        $code = trim((string)($input['material_number'] ?? $input['material_code'] ?? ''));
        $name = trim((string)($input['material_name'] ?? ''));
        if ($code === '' || $name === '') {
            throw new \RuntimeException('Material number and material name are required.');
        }

        $leadTimeDays = max(0, (int)($input['lead_time_days'] ?? 7));
        $minimumStockQty = MaterialCoverageCalculationService::nonNegativeFloat($input['minimum_stock_qty'] ?? $input['safety_stock_qty'] ?? 0, 'Minimum stock');
        $reorderPointQty = MaterialCoverageCalculationService::nonNegativeFloat($input['reorder_point_qty'] ?? $minimumStockQty, 'Reorder point quantity');
        $maximumStockQty = MaterialCoverageCalculationService::nonNegativeFloat($input['maximum_stock_qty'] ?? $input['max_storage_qty'] ?? 0, 'Maximum stock quantity');
        $storageCapacityQty = MaterialCoverageCalculationService::nullableNonNegativeFloat($input['storage_capacity_qty'] ?? $input['max_storage_qty'] ?? null, 'Storage capacity quantity');
        $standardCost = MaterialCoverageCalculationService::nullableNonNegativeFloat($input['standard_cost'] ?? $input['standard_unit_cost'] ?? null, 'Standard cost');
        $minOrderQty = MaterialCoverageCalculationService::nonNegativeFloat($input['min_order_qty'] ?? 0, 'Minimum order quantity');
        $orderLotSize = MaterialCoverageCalculationService::nonNegativeFloat($input['order_lot_size'] ?? 0, 'Order lot size');
        $uom = trim((string)($input['uom'] ?? $input['unit'] ?? 'kg')) ?: 'kg';
        $vendorName = trim((string)($input['vendor_name'] ?? $input['supplier_name'] ?? ''));

        DB::query(
            "INSERT INTO materials
                (material_number, material_name, material_type, material_subtype, vendor_id, vendor_name, uom, pack_size, material_grade, color, lead_time_days, minimum_stock_qty, reorder_point_qty, maximum_stock_qty, storage_capacity_qty, standard_cost, currency, material_code, unit, supplier_name, supplier_ref, safety_stock_qty, max_storage_qty, storage_location, standard_unit_cost, reorder_policy, min_order_qty, order_lot_size, is_active, notes)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",
            [
                $code,
                $name,
                trim((string)($input['material_type'] ?? '材料')) ?: '材料',
                trim((string)($input['material_subtype'] ?? '')) ?: null,
                isset($input['vendor_id']) && (int)$input['vendor_id'] > 0 ? (int)$input['vendor_id'] : null,
                $vendorName !== '' ? $vendorName : null,
                $uom,
                MaterialCoverageCalculationService::nullableNonNegativeFloat($input['pack_size'] ?? null, 'Pack size'),
                trim((string)($input['material_grade'] ?? '')) ?: null,
                trim((string)($input['color'] ?? '')) ?: null,
                $leadTimeDays,
                $minimumStockQty,
                $reorderPointQty,
                $maximumStockQty,
                $storageCapacityQty,
                $standardCost,
                trim((string)($input['currency'] ?? 'USD')) ?: 'USD',
                $code,
                $uom,
                $vendorName !== '' ? $vendorName : null,
                trim((string)($input['supplier_ref'] ?? '')) ?: null,
                $minimumStockQty,
                $maximumStockQty,
                trim((string)($input['storage_location'] ?? '')),
                $standardCost ?? 0.0,
                trim((string)($input['reorder_policy'] ?? '')) ?: null,
                $minOrderQty,
                $orderLotSize,
                isset($input['is_active']) ? 1 : 0,
                trim((string)($input['notes'] ?? '')),
            ]
        );
    }

    /**
     * Create one product-to-material usage mapping.
     *
     * Validates both endpoints exist, quantity per part is positive, the
     * effective window is ordered, and no duplicate product+material pair
     * already exists. Canonical and legacy quantity/unit columns are
     * written together.
     *
     * @param array<string,mixed> $input
     */
    public static function createMapping(array $input): void
    {
        MaterialSchemaService::ensureSchema();

        $productId = (int)($input['product_id'] ?? 0);
        $materialId = (int)($input['material_id'] ?? 0);
        if ($productId <= 0 || $materialId <= 0) {
            throw new \RuntimeException('Part and material are required.');
        }
        if (!MaterialCoverageCalculationService::productExists($productId)) {
            throw new \RuntimeException('Selected part was not found.');
        }
        if (!MaterialCoverageCalculationService::materialExists($materialId)) {
            throw new \RuntimeException('Selected material was not found.');
        }

        $qtyPerPart = (float)($input['qty_per_part'] ?? $input['usage_qty'] ?? 0);
        if ($qtyPerPart <= 0) {
            throw new \RuntimeException('Quantity per part must be greater than zero.');
        }

        $scrapPct = MaterialCoverageCalculationService::nonNegativeFloat($input['scrap_pct'] ?? 0, 'Scrap percentage');
        $effectiveFrom = MaterialCoverageCalculationService::normalizeNullableDate($input['effective_from'] ?? null);
        $effectiveTo = MaterialCoverageCalculationService::normalizeNullableDate($input['effective_to'] ?? null);
        if ($effectiveFrom !== null && $effectiveTo !== null && $effectiveFrom > $effectiveTo) {
            throw new \RuntimeException('Effective-to date must be on or after effective-from date.');
        }

        $existing = DB::fetchOne(
            "SELECT id
             FROM part_material_map
             WHERE product_id = ?
               AND material_id = ?
             LIMIT 1",
            [$productId, $materialId]
        );
        if ($existing !== null) {
            throw new \RuntimeException('A part-material mapping for this product and material already exists.');
        }

        DB::query(
            "INSERT INTO part_material_map (product_id, material_id, qty_per_part, uom, usage_qty, usage_unit, scrap_pct, is_primary, notes, effective_from, effective_to, sequence_no, is_active)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)",
            [
                $productId,
                $materialId,
                $qtyPerPart,
                trim((string)($input['uom'] ?? $input['usage_unit'] ?? '')) ?: 'kg',
                $qtyPerPart,
                trim((string)($input['uom'] ?? $input['usage_unit'] ?? '')) ?: 'kg',
                $scrapPct,
                (int)((string)($input['is_primary'] ?? '1') === '0' ? 0 : 1),
                trim((string)($input['notes'] ?? '')) ?: null,
                $effectiveFrom,
                $effectiveTo,
                max(1, (int)($input['sequence_no'] ?? 1)),
                isset($input['is_active']) ? 1 : 1,
            ]
        );
    }

    /**
     * Post a governed material ledger adjustment under the material row lock.
     *
     * Existence and the stock snapshot are decided after
     * SELECT ... FOR UPDATE so concurrent movements cannot overdraw
     * against the same stale snapshot. Reservations/releases move only
     * reserved_delta; other movements normalize sign by type, reject
     * stock-negative results, and production issues fulfill source
     * reservations in the same transaction.
     *
     * @param array<string,mixed> $input
     */
    /**
     * Update editable fields of an existing part-material mapping (Pass 379).
     *
     * The product+material pair is the mapping identity and is immutable
     * here — re-pairing is deactivate + create. Validation mirrors
     * createMapping (positive qty, non-negative scrap, ordered window).
     *
     * @param array<string,mixed> $input
     */
    public static function updateMapping(int $mappingId, array $input): void
    {
        MaterialSchemaService::ensureSchema();

        if ($mappingId <= 0) {
            throw new \RuntimeException('Part-material mapping is required.');
        }
        $existing = DB::fetchOne('SELECT id FROM part_material_map WHERE id = ? LIMIT 1', [$mappingId]);
        if (!is_array($existing)) {
            throw new \RuntimeException('Part-material mapping not found.');
        }

        $qtyPerPart = (float)($input['qty_per_part'] ?? $input['usage_qty'] ?? 0);
        if ($qtyPerPart <= 0) {
            throw new \RuntimeException('Quantity per part must be greater than zero.');
        }
        $scrapPct = MaterialCoverageCalculationService::nonNegativeFloat($input['scrap_pct'] ?? 0, 'Scrap percentage');
        $effectiveFrom = MaterialCoverageCalculationService::normalizeNullableDate($input['effective_from'] ?? null);
        $effectiveTo = MaterialCoverageCalculationService::normalizeNullableDate($input['effective_to'] ?? null);
        if ($effectiveFrom !== null && $effectiveTo !== null && $effectiveFrom > $effectiveTo) {
            throw new \RuntimeException('Effective-to date must be on or after effective-from date.');
        }
        $uom = trim((string)($input['uom'] ?? $input['usage_unit'] ?? '')) ?: 'kg';

        DB::query(
            "UPDATE part_material_map
             SET qty_per_part = ?, usage_qty = ?, uom = ?, usage_unit = ?, scrap_pct = ?,
                 is_primary = ?, notes = ?, effective_from = ?, effective_to = ?, sequence_no = ?
             WHERE id = ? LIMIT 1",
            [
                $qtyPerPart,
                $qtyPerPart,
                $uom,
                $uom,
                $scrapPct,
                (int)((string)($input['is_primary'] ?? '1') === '0' ? 0 : 1),
                trim((string)($input['notes'] ?? '')) ?: null,
                $effectiveFrom,
                $effectiveTo,
                max(1, (int)($input['sequence_no'] ?? 1)),
                $mappingId,
            ]
        );
    }

    /**
     * Activate/deactivate a part-material mapping (Pass 379). Deactivated
     * mappings drop out of coverage demand lines, plan previews, and the
     * mapping read seam (all filter is_active); history rows remain.
     */
    public static function setMappingActive(int $mappingId, bool $active): void
    {
        MaterialSchemaService::ensureSchema();

        if ($mappingId <= 0) {
            throw new \RuntimeException('Part-material mapping is required.');
        }
        $existing = DB::fetchOne('SELECT id FROM part_material_map WHERE id = ? LIMIT 1', [$mappingId]);
        if (!is_array($existing)) {
            throw new \RuntimeException('Part-material mapping not found.');
        }
        DB::query('UPDATE part_material_map SET is_active = ? WHERE id = ? LIMIT 1', [$active ? 1 : 0, $mappingId]);
    }

    public static function postLedgerAdjustment(array $input, int $userId): void
    {
        MaterialSchemaService::ensureSchema();

        $materialId = (int)($input['material_id'] ?? 0);
        if ($materialId <= 0) {
            throw new \RuntimeException('Material is required.');
        }
        $movement = MaterialCoverageCalculationService::normalizeMovementType((string)($input['movement_type'] ?? 'adjust'));
        $note = trim((string)($input['notes'] ?? ''));
        $referenceType = trim((string)($input['reference_type'] ?? 'manual')) ?: 'manual';
        $referenceId = ($input['reference_id'] ?? '') !== '' ? (int)$input['reference_id'] : null;
        $ledgerReference = trim((string)($input['ledger_reference'] ?? ($input['reservation_reference'] ?? ''))) ?: null;
        $qtyInput = (float)($input['qty_delta'] ?? 0);
        $reservedInput = (float)($input['reserved_delta'] ?? 0);

        $db = DB::conn();
        $db->begin_transaction();
        try {
            // Serialize per material: existence and the stock snapshot
            // are decided under the material row lock, so concurrent
            // issues/reservations cannot both pass the availability
            // checks against the same stale snapshot and overdraw.
            $lockedMaterial = DB::fetchOne('SELECT id FROM materials WHERE id=? LIMIT 1 FOR UPDATE', [$materialId]);
            if (!is_array($lockedMaterial)) {
                throw new \RuntimeException('Selected material was not found.');
            }
            $snapshot = MaterialCoverageCalculationService::currentStockSnapshot($materialId);
            $reservedQty = abs($reservedInput > 0 ? $reservedInput : $qtyInput);

            if ($movement === 'reservation') {
                if ($reservedQty <= 0) {
                    throw new \RuntimeException('Reservation quantity must be greater than zero.');
                }
                if ($snapshot['available_qty'] + 0.0001 < $reservedQty) {
                    throw new \RuntimeException('Reservation exceeds currently available stock.');
                }

                MaterialCoverageCalculationService::createReservationRecord($materialId, $reservedQty, $input, $userId);
                MaterialCoverageCalculationService::insertLedgerRow([
                    'material_id' => $materialId,
                    'movement_type' => $movement,
                    'qty_delta' => 0.0,
                    'reserved_delta' => $reservedQty,
                    'ledger_reference' => $ledgerReference,
                    'reference_type' => $referenceType,
                    'reference_id' => $referenceId,
                    'notes' => $note,
                    'updated_by' => $userId,
                ]);
            } elseif ($movement === 'reservation_release') {
                if ($reservedQty <= 0) {
                    throw new \RuntimeException('Release quantity must be greater than zero.');
                }
                $released = MaterialCoverageCalculationService::releaseReservationQty($materialId, $reservedQty, $input, $userId);
                if ($released <= 0) {
                    throw new \RuntimeException('No active reservation matched this release request.');
                }

                MaterialCoverageCalculationService::insertLedgerRow([
                    'material_id' => $materialId,
                    'movement_type' => $movement,
                    'qty_delta' => 0.0,
                    'reserved_delta' => -1 * $released,
                    'ledger_reference' => $ledgerReference,
                    'reference_type' => $referenceType,
                    'reference_id' => $referenceId,
                    'notes' => $note,
                    'updated_by' => $userId,
                ]);
            } else {
                $qtyDelta = MaterialCoverageCalculationService::normalizeQtyDeltaForMovement($movement, $qtyInput);
                if (abs($qtyDelta) <= 0.0001) {
                    throw new \RuntimeException('Quantity change must be greater than zero.');
                }
                if (($snapshot['on_hand_qty'] + $qtyDelta) < -0.0001) {
                    throw new \RuntimeException('Ledger entry would drive stock below zero.');
                }

                MaterialCoverageCalculationService::insertLedgerRow([
                    'material_id' => $materialId,
                    'movement_type' => $movement,
                    'qty_delta' => $qtyDelta,
                    'reserved_delta' => 0.0,
                    'ledger_reference' => $ledgerReference,
                    'reference_type' => $referenceType,
                    'reference_id' => $referenceId,
                    'notes' => $note,
                    'updated_by' => $userId,
                ]);

                if ($movement === 'issue_to_production' && $referenceId !== null) {
                    MaterialCoverageCalculationService::fulfillReservationsForSource($materialId, abs($qtyDelta), $referenceType, $referenceId);
                }
            }

            $db->commit();
        } catch (\Throwable $e) {
            $db->rollback();
            throw $e;
        }
    }

    /**
     * Record a material receipt and post converted stock in one transaction.
     *
     * Received quantity is converted to the material base unit before
     * posting. When an order is linked, it must belong to the material, be
     * non-cancelled, and not be over-received; its received
     * quantity/status advance in the same transaction as the ledger row.
     *
     * @param array<string,mixed> $input
     */
    public static function recordReceipt(array $input, int $userId): void
    {
        MaterialSchemaService::ensureSchema();

        $materialId = (int)($input['material_id'] ?? 0);
        if ($materialId <= 0) {
            throw new \RuntimeException('Material is required.');
        }
        if (!MaterialCoverageCalculationService::materialExists($materialId)) {
            throw new \RuntimeException('Selected material was not found.');
        }
        $materialProfile = MaterialCoverageCalculationService::materialMeasurementProfileForId($materialId);
        $materialUnit = (string)($materialProfile['unit'] ?? 'kg');
        $materialPackSize = (float)($materialProfile['pack_size'] ?? 0);

        $receivedQty = abs((float)($input['received_qty'] ?? $input['qty_delta'] ?? 0));
        if ($receivedQty <= 0.0001) {
            throw new \RuntimeException('Received quantity must be greater than zero.');
        }

        $receivedDate = MaterialCoverageCalculationService::normalizeNullableDate($input['received_date'] ?? null) ?? date('Y-m-d');
        $orderId = ($input['order_id'] ?? '') !== '' ? (int)$input['order_id'] : null;
        $supplierName = trim((string)($input['supplier_name'] ?? ''));
        $orderReference = '';
        $referenceType = 'material_receipt';
        $referenceId = null;

        $referenceNo = trim((string)($input['reference_no'] ?? ''));
        $deliveryNote = trim((string)($input['delivery_note'] ?? ''));
        $poReference = trim((string)($input['po_reference'] ?? ''));
        $lotBatch = trim((string)($input['lot_batch'] ?? ''));
        $storageSlot = trim((string)($input['storage_slot'] ?? ''));
        $userNote = trim((string)($input['notes'] ?? ''));
        $receivedItemClass = MaterialCoverageCalculationService::normalizeReceiptItemClass((string)($input['received_item_class'] ?? 'material'));
        $receivedItemDetail = trim((string)($input['received_item_detail'] ?? ''));
        $thirdPartyProducer = trim((string)($input['third_party_producer'] ?? ''));
        $receivedUnit = MaterialCoverageCalculationService::normalizeMeasurementUnit((string)($input['received_unit'] ?? ''), $materialUnit);
        $receivedConversionRate = MaterialCoverageCalculationService::normalizeReceiptConversionRate(
            $input['received_conversion_rate'] ?? null,
            $receivedUnit,
            $materialUnit,
            $materialPackSize
        );
        $convertedReceivedQty = round($receivedQty * $receivedConversionRate, 4);

        $db = DB::conn();
        $db->begin_transaction();
        try {
            if ($orderId !== null) {
                $order = DB::fetchOne(
                    "SELECT id, material_id, order_reference, supplier_name, planned_qty, received_qty, status
                     FROM material_orders
                     WHERE id = ?
                     LIMIT 1",
                    [$orderId]
                );

                if ($order === null) {
                    throw new \RuntimeException('Selected material order was not found.');
                }
                if ((int)($order['material_id'] ?? 0) !== $materialId) {
                    throw new \RuntimeException('Selected order does not belong to the selected material.');
                }

                $status = strtolower(trim((string)($order['status'] ?? 'planned')));
                if ($status === 'cancelled') {
                    throw new \RuntimeException('Cancelled orders cannot receive stock.');
                }

                $plannedQty = (float)($order['planned_qty'] ?? 0);
                $existingReceived = (float)($order['received_qty'] ?? 0);
                $newReceived = $existingReceived + $convertedReceivedQty;
                if ($newReceived > ($plannedQty + 0.0001)) {
                    throw new \RuntimeException('Receipt exceeds the remaining quantity for this order.');
                }

                $nextStatus = $newReceived + 0.0001 >= $plannedQty ? 'received' : 'partial';
                $nextSupplier = $supplierName !== '' ? $supplierName : trim((string)($order['supplier_name'] ?? ''));

                DB::query(
                    "UPDATE material_orders
                     SET received_qty = ?, status = ?, supplier_name = ?
                     WHERE id = ?",
                    [$newReceived, $nextStatus, $nextSupplier, $orderId]
                );

                $orderReference = trim((string)($order['order_reference'] ?? ''));
                $referenceType = 'material_order';
                $referenceId = $orderId;
                if ($poReference === '' && $orderReference !== '') {
                    $poReference = $orderReference;
                }
                if ($supplierName === '') {
                    $supplierName = trim((string)($order['supplier_name'] ?? ''));
                }
            }

            $ledgerReference = $referenceNo !== ''
                ? $referenceNo
                : ($deliveryNote !== ''
                    ? $deliveryNote
                    : ($poReference !== ''
                        ? $poReference
                        : ($orderReference !== '' ? $orderReference : ('receipt:' . $receivedDate))));

            $notes = [
                'Material receipt recorded on ' . $receivedDate,
                'Received Qty: ' . number_format($receivedQty, 2, '.', '') . ' ' . $receivedUnit,
            ];
            if (abs($receivedConversionRate - 1.0) > 0.0001) {
                $notes[] = 'Conversion: 1 ' . $receivedUnit . ' = ' . number_format($receivedConversionRate, 4, '.', '') . ' ' . $materialUnit;
                $notes[] = 'Posted Qty (Base Unit): ' . number_format($convertedReceivedQty, 2, '.', '') . ' ' . $materialUnit;
            }
            if ($receivedUnit !== $materialUnit) {
                $notes[] = 'Material Base Unit: ' . $materialUnit;
            }
            if ($supplierName !== '') {
                $notes[] = 'Supplier: ' . $supplierName;
            }
            if ($poReference !== '') {
                $notes[] = 'PO Ref: ' . $poReference;
            }
            if ($deliveryNote !== '') {
                $notes[] = 'Delivery Note: ' . $deliveryNote;
            }
            $notes[] = 'Received Item Class: ' . MaterialCoverageCalculationService::receiptItemClassLabel($receivedItemClass);
            if ($receivedItemDetail !== '') {
                $notes[] = 'Received Item Detail: ' . $receivedItemDetail;
            }
            if ($thirdPartyProducer !== '') {
                $notes[] = 'Third-Party Producer: ' . $thirdPartyProducer;
            }
            if ($lotBatch !== '') {
                $notes[] = 'Lot/Batch: ' . $lotBatch;
            }
            if ($storageSlot !== '') {
                $notes[] = 'Storage Slot: ' . $storageSlot;
            }
            if ($userNote !== '') {
                $notes[] = 'Notes: ' . $userNote;
            }

            $receiptStorageWarning = self::storageOverflowWarning(
                $materialId,
                (float)(MaterialCoverageCalculationService::currentStockSnapshot($materialId)['on_hand_qty'] ?? 0) + $convertedReceivedQty
            );
            if ($receiptStorageWarning !== null) {
                $notes[] = '[' . $receiptStorageWarning . ']';
            }

            MaterialCoverageCalculationService::insertLedgerRow([
                'material_id' => $materialId,
                'movement_type' => 'receipt',
                'qty_delta' => $convertedReceivedQty,
                'reserved_delta' => 0.0,
                'ledger_reference' => $ledgerReference,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'notes' => implode("\n", $notes),
                'updated_by' => $userId > 0 ? $userId : null,
            ]);

            $db->commit();
        } catch (\Throwable $e) {
            $db->rollback();
            throw $e;
        }
    }

    /**
     * Create a material purchase order, optionally posting an intake receipt.
     *
     * Status/received-quantity consistency is enforced before insert
     * (received quantity requires partial/received; received requires the
     * full planned quantity). When receivedQty > 0, the order insert and
     * the receipt ledger row commit atomically.
     *
     * @param array<string,mixed> $input
     */
    public static function createOrder(array $input): void
    {
        MaterialSchemaService::ensureSchema();

        $materialId = (int)($input['material_id'] ?? 0);
        if ($materialId <= 0) {
            throw new \RuntimeException('Material is required.');
        }
        if (!MaterialCoverageCalculationService::materialExists($materialId)) {
            throw new \RuntimeException('Selected material was not found.');
        }

        $plannedQty = (float)($input['planned_qty'] ?? 0);
        if ($plannedQty <= 0) {
            throw new \RuntimeException('Planned quantity must be greater than zero.');
        }
        $receivedQty = MaterialCoverageCalculationService::nonNegativeFloat($input['received_qty'] ?? 0, 'Received quantity');
        if ($receivedQty > $plannedQty) {
            throw new \RuntimeException('Received quantity cannot exceed planned quantity.');
        }

        $status = strtolower(trim((string)($input['status'] ?? 'planned')) ?: 'planned');
        if (!in_array($status, self::ORDER_STATUSES, true)) {
            throw new \RuntimeException('Order status is not supported.');
        }
        if ($status === 'received' && $receivedQty < $plannedQty) {
            throw new \RuntimeException('Use partial status until the full quantity is received.');
        }
        if (in_array($status, ['planned', 'ordered', 'delayed', 'cancelled'], true) && $receivedQty > 0) {
            throw new \RuntimeException('Received quantity requires partial or received status.');
        }
        if ($status === 'partial' && $receivedQty <= 0) {
            throw new \RuntimeException('Partial orders must include received quantity.');
        }

        $expectedDeliveryDate = MaterialCoverageCalculationService::normalizeNullableDate($input['expected_delivery_date'] ?? null) ?? date('Y-m-d');
        $unitCost = MaterialCoverageCalculationService::nonNegativeFloat($input['unit_cost'] ?? 0, 'Unit cost');
        $orderedAt = in_array($status, ['ordered', 'partial', 'received', 'delayed'], true) ? date('Y-m-d H:i:s') : null;
        $confirmedAt = in_array($status, ['ordered', 'partial', 'received', 'delayed'], true) ? date('Y-m-d H:i:s') : null;
        $cancelledAt = $status === 'cancelled' ? date('Y-m-d H:i:s') : null;

        $orderNotes = trim((string)($input['notes'] ?? ''));
        $storageWarning = self::storageOverflowWarning(
            $materialId,
            (float)(MaterialCoverageCalculationService::currentStockSnapshot($materialId)['on_hand_qty'] ?? 0)
                + self::openInboundRemainingQty($materialId)
                + $plannedQty
        );
        if ($storageWarning !== null) {
            $orderNotes .= ($orderNotes !== '' ? "\n" : '') . '[' . $storageWarning . ']';
        }

        $db = DB::conn();
        $db->begin_transaction();
        try {
            DB::query(
                "INSERT INTO material_orders (material_id, order_reference, supplier_name, supplier_ref, planned_qty, expected_delivery_date, received_qty, status, unit_cost, ordered_at, confirmed_at, cancelled_at, notes)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)",
                [
                    $materialId,
                    trim((string)($input['order_reference'] ?? '')) ?: null,
                    trim((string)($input['supplier_name'] ?? '')),
                    trim((string)($input['supplier_ref'] ?? '')) ?: null,
                    $plannedQty,
                    $expectedDeliveryDate,
                    $receivedQty,
                    $status,
                    $unitCost,
                    $orderedAt,
                    $confirmedAt,
                    $cancelledAt,
                    $orderNotes,
                ]
            );

            $orderId = (int)$db->insert_id;
            if ($receivedQty > 0) {
                MaterialCoverageCalculationService::insertLedgerRow([
                    'material_id' => $materialId,
                    'movement_type' => 'receipt',
                    'qty_delta' => $receivedQty,
                    'reserved_delta' => 0.0,
                    'ledger_reference' => trim((string)($input['order_reference'] ?? '')) ?: ('material_order:' . $orderId),
                    'reference_type' => 'material_order',
                    'reference_id' => $orderId,
                    'notes' => 'Receipt posted from material order intake.',
                    'updated_by' => null,
                ]);
            }

            $db->commit();
        } catch (\Throwable $e) {
            $db->rollback();
            throw $e;
        }
    }

    /**
     * Create a storage-capacity row for a location (optionally material-specific).
     *
     * Location and positive capacity are required; a linked material must
     * exist. Capacity is planning evidence for storage-status assessment,
     * not a stock reservation.
     *
     * @param array<string,mixed> $input
     */
    /**
     * Update a material order's lifecycle status (Pass 379).
     *
     * Guards mirror createOrder's received-qty consistency rules so a
     * status can never contradict recorded receipts; timestamps follow
     * the create convention (ordered/confirmed stamped once when entering
     * an active inbound status, cancelled_at stamped/cleared with the
     * cancelled state).
     */
    public static function setOrderStatus(int $orderId, string $status): void
    {
        MaterialSchemaService::ensureSchema();

        if ($orderId <= 0) {
            throw new \RuntimeException('Material order is required.');
        }
        $status = strtolower(trim($status));
        if (!in_array($status, self::ORDER_STATUSES, true)) {
            throw new \RuntimeException('Order status is not supported.');
        }

        $row = DB::fetchOne('SELECT planned_qty, received_qty, status, ordered_at, confirmed_at, cancelled_at FROM material_orders WHERE id = ? LIMIT 1', [$orderId]);
        if (!is_array($row)) {
            throw new \RuntimeException('Material order not found.');
        }
        $plannedQty = (float)($row['planned_qty'] ?? 0);
        $receivedQty = (float)($row['received_qty'] ?? 0);
        if ($status === 'received' && $receivedQty < $plannedQty - 0.0001) {
            throw new \RuntimeException('Use partial status until the full quantity is received.');
        }
        if (in_array($status, ['planned', 'ordered', 'delayed', 'cancelled'], true) && $receivedQty > 0.0001) {
            throw new \RuntimeException('Received quantity requires partial or received status.');
        }
        if ($status === 'partial' && $receivedQty <= 0.0001) {
            throw new \RuntimeException('Partial orders must include received quantity.');
        }

        $now = date('Y-m-d H:i:s');
        $activeInbound = in_array($status, ['ordered', 'partial', 'received', 'delayed'], true);
        $orderedAt = (string)($row['ordered_at'] ?? '') !== '' ? (string)$row['ordered_at'] : ($activeInbound ? $now : null);
        $confirmedAt = (string)($row['confirmed_at'] ?? '') !== '' ? (string)$row['confirmed_at'] : ($activeInbound ? $now : null);
        $cancelledAt = $status === 'cancelled'
            ? ((string)($row['cancelled_at'] ?? '') !== '' ? (string)$row['cancelled_at'] : $now)
            : null;

        DB::query(
            'UPDATE material_orders SET status = ?, ordered_at = ?, confirmed_at = ?, cancelled_at = ? WHERE id = ? LIMIT 1',
            [$status, $orderedAt, $confirmedAt, $cancelledAt, $orderId]
        );
    }

    public static function createCapacity(array $input): void
    {
        MaterialSchemaService::ensureSchema();

        $location = trim((string)($input['location_code'] ?? ''));
        if ($location === '') {
            throw new \RuntimeException('Location code is required.');
        }
        $materialId = ($input['material_id'] ?? '') !== '' ? (int)$input['material_id'] : null;
        if ($materialId !== null && !MaterialCoverageCalculationService::materialExists($materialId)) {
            throw new \RuntimeException('Selected material was not found.');
        }
        $capacityQty = MaterialCoverageCalculationService::nonNegativeFloat($input['max_capacity_qty'] ?? 0, 'Max capacity quantity');
        if ($capacityQty <= 0) {
            throw new \RuntimeException('Max capacity quantity must be greater than zero.');
        }

        DB::query(
            "INSERT INTO material_capacity (material_id, location_code, slot_label, max_capacity_qty, is_active, notes)
             VALUES (?,?,?,?,?,?)",
            [
                $materialId,
                $location,
                trim((string)($input['slot_label'] ?? '')) ?: null,
                $capacityQty,
                isset($input['is_active']) ? 1 : 1,
                trim((string)($input['notes'] ?? '')),
            ]
        );
    }

    /** Propagate this service's read-only summary flag to the calculation service before delegating reads. */
    /**
     * Effective storage capacity for a material: summed capacity slots when
     * maintained, else master storage_capacity_qty / max_storage_qty.
     * Zero means unlimited (matches classifyStorageStatus semantics).
     */
    private static function effectiveStorageCapacityQty(int $materialId): float
    {
        $capacityMap = MaterialCoverageCalculationService::capacitySummaryMap();
        $slotCapacity = (float)($capacityMap[$materialId]['capacity_qty'] ?? 0);
        if ($slotCapacity > 0) {
            return $slotCapacity;
        }
        try {
            $row = DB::fetchOne('SELECT storage_capacity_qty, max_storage_qty FROM materials WHERE id = ? LIMIT 1', [$materialId]);
        } catch (\Throwable) {
            return 0.0;
        }
        if (!is_array($row)) {
            return 0.0;
        }
        return max(0.0, (float)($row['storage_capacity_qty'] ?? $row['max_storage_qty'] ?? 0));
    }

    /**
     * Remaining quantity across open (non-cancelled, not fully received)
     * material orders — the inbound already committed against storage.
     */
    private static function openInboundRemainingQty(int $materialId): float
    {
        try {
            $row = DB::fetchOne(
                "SELECT COALESCE(SUM(GREATEST(planned_qty - received_qty, 0)), 0) AS q
                 FROM material_orders
                 WHERE material_id = ?
                   AND LOWER(COALESCE(status, '')) NOT IN ('cancelled', 'received')",
                [$materialId]
            );
        } catch (\Throwable) {
            return 0.0;
        }
        return (float)($row['q'] ?? 0);
    }

    /**
     * Soft storage-overflow warning text, or null when projected physical
     * stock fits effective capacity. Advisory only — callers append it to
     * order/receipt notes and still proceed (plans are never blocked by
     * storage; the warning makes the overflow risk visible + auditable).
     */
    private static function storageOverflowWarning(int $materialId, float $projectedPhysicalQty): ?string
    {
        $capacityQty = self::effectiveStorageCapacityQty($materialId);
        if ($capacityQty <= 0 || $projectedPhysicalQty <= $capacityQty + 0.0001) {
            return null;
        }
        return sprintf(
            'Storage warning: projected physical %s exceeds capacity %s.',
            number_format($projectedPhysicalQty, 2, '.', ''),
            number_format($capacityQty, 2, '.', '')
        );
    }

    /**
     * Advisory material preview for a proposed production plan (Pass 378).
     *
     * For each active part-material mapping of the product (effective on
     * the plan date), required qty = planned x qty-per-part x (1+scrap%);
     * projected available at the plan date = current available + open
     * incoming remaining due on/before that date. This deliberately does
     * not net competing demand lines — the coverage/planning views remain
     * the authoritative totals; this preview answers only "does this
     * plan's own requirement fit, and is storage already over capacity?".
     * Fail-open: invalid input or any read failure returns available=false
     * with no rows, so advisory can never break plan creation.
     *
     * @return array{available:bool,rows:array<int,array<string,mixed>>,shortage_count:int,storage_risk_count:int}
     */
    public static function productionPlanMaterialPreview(int $productId, float $plannedQty, string $planDate): array
    {
        $empty = ['available' => false, 'rows' => [], 'shortage_count' => 0, 'storage_risk_count' => 0];
        if ($productId <= 0 || $plannedQty <= 0) {
            return $empty;
        }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $planDate);
        if ($date === false || $date->format('Y-m-d') !== $planDate) {
            return $empty;
        }

        try {
            $mappings = DB::fetchAll(
                "SELECT
                    pm.material_id,
                    COALESCE(NULLIF(pm.qty_per_part, 0), pm.usage_qty, 0) AS qty_per_part,
                    COALESCE(pm.scrap_pct, 0) AS scrap_pct,
                    COALESCE(NULLIF(TRIM(m.material_number), ''), m.material_code, '') AS material_number,
                    m.material_name
                 FROM part_material_map pm
                 JOIN materials m ON m.id = pm.material_id
                 WHERE pm.product_id = ?
                   AND COALESCE(pm.is_active, 1) = 1
                   AND (pm.effective_from IS NULL OR pm.effective_from <= ?)
                   AND (pm.effective_to IS NULL OR pm.effective_to >= ?)
                 ORDER BY pm.sequence_no ASC, pm.id ASC",
                [$productId, $planDate, $planDate]
            ) ?: [];
        } catch (\Throwable) {
            return $empty;
        }

        $rows = [];
        $shortageCount = 0;
        $storageRiskCount = 0;
        foreach ($mappings as $mapping) {
            if (!is_array($mapping)) {
                continue;
            }
            $materialId = (int)($mapping['material_id'] ?? 0);
            $requiredQty = round($plannedQty * (float)($mapping['qty_per_part'] ?? 0) * (1 + ((float)($mapping['scrap_pct'] ?? 0) / 100)), 4);
            if ($materialId <= 0 || $requiredQty <= 0.0001) {
                continue;
            }
            $snapshot = MaterialCoverageCalculationService::currentStockSnapshot($materialId);
            $onHandQty = (float)($snapshot['on_hand_qty'] ?? 0);
            $availableQty = (float)($snapshot['available_qty'] ?? 0);
            $incomingUntil = 0.0;
            try {
                $incomingRow = DB::fetchOne(
                    "SELECT COALESCE(SUM(GREATEST(planned_qty - received_qty, 0)), 0) AS q
                     FROM material_orders
                     WHERE material_id = ?
                       AND LOWER(COALESCE(status, '')) NOT IN ('cancelled', 'received')
                       AND expected_delivery_date <> ''
                       AND expected_delivery_date <= ?",
                    [$materialId, $planDate]
                );
                $incomingUntil = (float)($incomingRow['q'] ?? 0);
            } catch (\Throwable) {
                $incomingUntil = 0.0;
            }
            $capacityQty = self::effectiveStorageCapacityQty($materialId);
            $verdict = MaterialCoverageCalculationService::materialPreviewVerdict(
                $requiredQty,
                $availableQty + $incomingUntil,
                $onHandQty + $incomingUntil,
                $capacityQty
            );
            if ($verdict['has_shortage']) {
                $shortageCount++;
            }
            if ($verdict['storage_risk']) {
                $storageRiskCount++;
            }
            $rows[] = [
                'material_id' => $materialId,
                'material_number' => (string)($mapping['material_number'] ?? ''),
                'material_name' => (string)($mapping['material_name'] ?? ''),
                'required_qty' => round($requiredQty, 2),
                'projected_available_qty' => round($availableQty + $incomingUntil, 2),
                'shortage_qty' => $verdict['shortage_qty'],
                'has_shortage' => $verdict['has_shortage'],
                'storage_risk' => $verdict['storage_risk'],
                'storage_capacity_qty' => round($capacityQty, 2),
            ];
        }

        return [
            'available' => true,
            'rows' => $rows,
            'shortage_count' => $shortageCount,
            'storage_risk_count' => $storageRiskCount,
        ];
    }

    private static function syncCoverageReadOnlyMode(): void
    {
        MaterialCoverageCalculationService::setReadOnlySummaryMode(self::$readOnlySummaryMode);
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private static function rawOrderRows(): array
    {
        self::syncCoverageReadOnlyMode();
        return MaterialCoverageCalculationService::rawOrderRows();
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private static function baseStockRows(): array
    {
        self::syncCoverageReadOnlyMode();
        return MaterialCoverageCalculationService::baseStockRows();
    }

    /**
     * @return array<int,array{capacity_qty:float,slot_count:int}>
     */
    private static function capacitySummaryMap(): array
    {
        self::syncCoverageReadOnlyMode();
        return MaterialCoverageCalculationService::capacitySummaryMap();
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private static function materialCoverageModelRows(): array
    {
        self::syncCoverageReadOnlyMode();
        return MaterialCoverageCalculationService::materialCoverageModelRows();
    }

    /**
     * @param array<int,array<string,mixed>> $orderRows
     * @return array<int,array<string,mixed>>
     */
    private static function incomingOrdersByMaterial(array $orderRows): array
    {
        return MaterialCoverageCalculationService::incomingOrdersByMaterial($orderRows);
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private static function demandLinesByMaterial(): array
    {
        self::syncCoverageReadOnlyMode();
        return MaterialCoverageCalculationService::demandLinesByMaterial();
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private static function productionPlanLinesByMaterial(): array
    {
        self::syncCoverageReadOnlyMode();
        return MaterialCoverageCalculationService::productionPlanLinesByMaterial();
    }

    /** Fail-closed table probe for read-only summary readiness; lookup errors mean "absent". */
    private static function tableExists(string $table): bool
    {
        try {
            $safeTable = DB::conn()->real_escape_string($table);
            return DB::fetchOne("SHOW TABLES LIKE '{$safeTable}'") !== null;
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * Ensure material schema only outside read-only summary mode.
     *
     * Host-surface summaries must never trigger DDL; operational
     * reads/writes delegate to MaterialSchemaService::ensureSchema().
     */
    private static function ensureSchemaForCurrentOperation(): void
    {
        if (self::$readOnlySummaryMode) {
            return;
        }

        MaterialSchemaService::ensureSchema();
    }

    /**
     * Whether every table needed by the read-only host summary exists.
     *
     * summaryReadOnly() returns [] (unavailable, not verified zero) when
     * any required source table is missing.
     */
    private static function readOnlySummaryStorageReady(): bool
    {
        foreach ([
            'materials',
            'material_ledger',
            'material_reservations',
            'material_orders',
            'material_capacity',
            'part_material_map',
            'products',
            'mfg_part_demands',
        ] as $table) {
            if (!self::tableExists($table)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return array<int,string>
     */
    private static function columnsForTable(string $table): array
    {
        if (isset(self::$tableColumns[$table])) {
            return self::$tableColumns[$table];
        }

        try {
            $safeTable = DB::conn()->real_escape_string($table);
            $rows = DB::fetchAll("SHOW COLUMNS FROM `{$safeTable}`");
        } catch (\Throwable $e) {
            self::$tableColumns[$table] = [];
            return [];
        }

        $columns = [];
        foreach ($rows as $row) {
            $field = strtolower(trim((string)($row['Field'] ?? '')));
            if ($field !== '') {
                $columns[] = $field;
            }
        }

        self::$tableColumns[$table] = $columns;
        return $columns;
    }

    /** Case-insensitive cached column-presence probe used to tolerate schema generations. */
    private static function hasColumn(string $table, string $column): bool
    {
        return in_array(strtolower($column), self::columnsForTable($table), true);
    }

    /**
     * Material options for entry forms (moved Pass 256 from the Shell
     * Work Entry loader; SQL verbatim).
     *
     * @return array<int,array<string,mixed>>
     */
    public static function listMaterialOptions(): array
    {
        try {
            return DB::fetchAll(
                'SELECT id, material_name, COALESCE(NULLIF(uom,""), unit, "kg") AS uom FROM materials ORDER BY material_name LIMIT 200'
            ) ?: [];
        } catch (\Throwable) {
            return [];
        }
    }
}
