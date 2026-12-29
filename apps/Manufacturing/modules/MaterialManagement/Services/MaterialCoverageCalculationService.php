<?php

declare(strict_types=1);

namespace Plugins\MaterialManagement\Services;

use App\Core\DB;
use Apps\Manufacturing\Services\DemandEngineService;

/**
 * Material coverage/demand calculation engine (extracted Pass 257
 * from MaterialManagementService; SQL and math verbatim). Owns the
 * coverage model cache and demand-trace computations;
 * MaterialManagementService delegates read-model assembly here.
 */
final class MaterialCoverageCalculationService
{
    /** @var array<int,array<string,mixed>>|null */
    private static ?array $coverageModelCache = null;

    /** @var array<int,array<string,mixed>>|null */
    private static ?array $demandSummaryCache = null;

    private static bool $readOnlySummaryMode = false;

    /** @var array<string,array<int,string>> */
    private static array $tableColumns = [];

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

    /** Set the request-scoped static flag that suppresses schema DDL during host-summary reads. */
    public static function setReadOnlySummaryMode(bool $readOnly): void
    {
        self::$readOnlySummaryMode = $readOnly;
    }

    /**
     * Ensure material schema only outside read-only summary mode.
     *
     * Host-surface summaries must never trigger DDL; operational paths
     * delegate to MaterialSchemaService::ensureSchema().
     */
    private static function ensureSchemaForCurrentOperation(): void
    {
        if (self::$readOnlySummaryMode) {
            return;
        }

        MaterialSchemaService::ensureSchema();
    }

    /** Fail-closed table probe; lookup errors are treated as "absent". */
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

    /** Case-insensitive column-presence check over the cached table column list. */
    private static function hasColumn(string $table, string $column): bool
    {
        return in_array(strtolower($column), self::columnsForTable($table), true);
    }

    /**
     * Material masters with canonical/legacy alias columns coalesced.
     *
     * Effective reorder point treats stored 0 as unconfigured and falls
     * back reorder -> safety -> minimum -> 0 (Pass 344 contract); number,
     * unit, vendor, maximum, capacity, and cost aliases fall back to their
     * legacy counterparts so both column generations read consistently.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function materials(): array
    {
        self::ensureSchemaForCurrentOperation();
        return DB::fetchAll(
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
             ORDER BY m.is_active DESC, m.material_name ASC, m.id ASC"
        );
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public static function rawOrderRows(): array
    {
        return DB::fetchAll(
            "SELECT
                o.*,
                COALESCE(NULLIF(m.material_number, ''), m.material_code) AS material_number,
                COALESCE(NULLIF(m.material_number, ''), m.material_code) AS material_code,
                m.material_name,
                m.material_type,
                m.material_subtype,
                COALESCE(NULLIF(m.uom, ''), m.unit, 'kg') AS uom,
                COALESCE(NULLIF(m.uom, ''), m.unit, 'kg') AS unit
             FROM material_orders o
             INNER JOIN materials m ON m.id = o.material_id
             ORDER BY
                CASE LOWER(o.status)
                    WHEN 'delayed' THEN 0
                    WHEN 'partial' THEN 1
                    WHEN 'ordered' THEN 2
                    WHEN 'planned' THEN 3
                    WHEN 'received' THEN 4
                    ELSE 5
                END,
                o.expected_delivery_date ASC, o.id DESC"
        );
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public static function baseStockRows(): array
    {
        self::ensureSchemaForCurrentOperation();

        return DB::fetchAll(
            "SELECT
                m.id,
                COALESCE(NULLIF(m.material_number, ''), m.material_code) AS material_number,
                COALESCE(NULLIF(m.material_number, ''), m.material_code) AS material_code,
                m.material_name,
                m.material_type,
                COALESCE(NULLIF(m.uom, ''), m.unit, 'kg') AS uom,
                COALESCE(NULLIF(m.uom, ''), m.unit, 'kg') AS unit,
                COALESCE(NULLIF(m.vendor_name, ''), m.supplier_name, '') AS vendor_name,
                COALESCE(NULLIF(m.vendor_name, ''), m.supplier_name, '') AS supplier_name,
                m.lead_time_days,
                COALESCE(m.minimum_stock_qty, m.safety_stock_qty, 0) AS minimum_stock_qty,
                COALESCE(m.minimum_stock_qty, m.safety_stock_qty, 0) AS safety_stock_qty,
                COALESCE(NULLIF(m.maximum_stock_qty, 0), m.max_storage_qty, 0) AS maximum_stock_qty,
                COALESCE(NULLIF(m.maximum_stock_qty, 0), m.max_storage_qty, 0) AS max_storage_qty,
                COALESCE(m.storage_capacity_qty, NULLIF(m.max_storage_qty, 0)) AS storage_capacity_qty,
                m.storage_location,
                COALESCE(m.standard_cost, m.standard_unit_cost, 0) AS standard_cost,
                COALESCE(m.standard_cost, m.standard_unit_cost, 0) AS standard_unit_cost,
                m.is_active,
                COALESCE(ledger.on_hand_qty, 0) AS on_hand_qty,
                COALESCE(reservations.reserved_qty, 0) AS reserved_qty,
                COALESCE(incoming.confirmed_incoming_qty, 0) AS incoming_qty,
                COALESCE(issued.issued_qty, 0) AS issued_qty,
                COALESCE(adjustments.adjustment_qty, 0) AS adjustment_qty,
                (COALESCE(ledger.on_hand_qty, 0) - COALESCE(reservations.reserved_qty, 0)) AS available_qty
             FROM materials m
             LEFT JOIN (
                SELECT material_id, SUM(qty_delta) AS on_hand_qty
                FROM material_ledger
                GROUP BY material_id
             ) ledger ON ledger.material_id = m.id
             LEFT JOIN (
                SELECT material_id, SUM(GREATEST(reserved_qty - fulfilled_qty, 0)) AS reserved_qty
                FROM material_reservations
                WHERE LOWER(COALESCE(status, 'active')) IN ('active', 'partial')
                GROUP BY material_id
             ) reservations ON reservations.material_id = m.id
             LEFT JOIN (
                SELECT material_id, SUM(GREATEST(planned_qty - received_qty, 0)) AS confirmed_incoming_qty
                FROM material_orders
                WHERE LOWER(status) IN ('ordered', 'partial', 'delayed')
                GROUP BY material_id
             ) incoming ON incoming.material_id = m.id
             LEFT JOIN (
                SELECT material_id, SUM(ABS(qty_delta)) AS issued_qty
                FROM material_ledger
                WHERE LOWER(movement_type) = 'issue_to_production'
                GROUP BY material_id
             ) issued ON issued.material_id = m.id
             LEFT JOIN (
                SELECT material_id, SUM(qty_delta) AS adjustment_qty
                FROM material_ledger
                WHERE LOWER(movement_type) IN ('adjustment_plus', 'adjustment_minus')
                GROUP BY material_id
             ) adjustments ON adjustments.material_id = m.id
             ORDER BY m.is_active DESC, m.material_name ASC"
        );
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public static function capacitySummaryRawRows(): array
    {
        self::ensureSchemaForCurrentOperation();

        return DB::fetchAll(
            "SELECT
                c.material_id,
                c.location_code,
                MAX(c.slot_label) AS slot_label,
                COALESCE(MAX(c.max_capacity_qty), 0) AS max_capacity_qty,
                MAX(c.notes) AS notes,
                COALESCE(NULLIF(m.material_number, ''), m.material_code) AS material_number,
                COALESCE(NULLIF(m.material_number, ''), m.material_code) AS material_code,
                m.material_name,
                m.storage_location,
                COALESCE(stock.on_hand_qty, 0) AS current_qty
             FROM material_capacity c
             LEFT JOIN materials m ON m.id = c.material_id
             LEFT JOIN (
                SELECT material_id, SUM(qty_delta) AS on_hand_qty
                FROM material_ledger
                GROUP BY material_id
             ) stock ON stock.material_id = c.material_id
             WHERE COALESCE(c.is_active, 1) = 1
             GROUP BY c.material_id, c.location_code, material_number, material_code, m.material_name, m.storage_location, stock.on_hand_qty"
        );
    }

    /**
     * @return array<int,array{capacity_qty:float,slot_count:int}>
     */
    public static function capacitySummaryMap(): array
    {
        $map = [];
        foreach (self::capacitySummaryRawRows() as $row) {
            $materialId = (int)($row['material_id'] ?? 0);
            if ($materialId <= 0) {
                continue;
            }
            if (!isset($map[$materialId])) {
                $map[$materialId] = ['capacity_qty' => 0.0, 'slot_count' => 0];
            }
            $map[$materialId]['capacity_qty'] += (float)($row['max_capacity_qty'] ?? 0);
            $map[$materialId]['slot_count']++;
        }
        return $map;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public static function materialCoverageModelRows(): array
    {
        if (self::$coverageModelCache !== null) {
            return self::$coverageModelCache;
        }

        self::ensureSchemaForCurrentOperation();

        $materials = self::materials();
        $stockMap = [];
        foreach (self::baseStockRows() as $row) {
            $stockMap[(int)($row['id'] ?? 0)] = $row;
        }

        $capacityMap = self::capacitySummaryMap();
        $incomingByMaterial = self::incomingOrdersByMaterial(self::rawOrderRows());
        $demandSummaryByMaterial = self::demandSummaryByMaterial();
        $rows = [];

        foreach ($materials as $material) {
            $materialId = (int)($material['id'] ?? 0);
            $stock = $stockMap[$materialId] ?? [];
            $capacity = $capacityMap[$materialId] ?? ['capacity_qty' => (float)($material['max_storage_qty'] ?? 0), 'slot_count' => 0];
            $demand = $demandSummaryByMaterial[$materialId] ?? self::emptyDemandSummary($materialId);
            $incomingLines = $incomingByMaterial[$materialId] ?? [];

            $onHandQty = round((float)($stock['on_hand_qty'] ?? 0), 2);
            $reservedQty = round(max(0.0, (float)($stock['reserved_qty'] ?? 0)), 2);
            $currentAvailableQty = round((float)($stock['available_qty'] ?? ($onHandQty - $reservedQty)), 2);
            $confirmedInboundQty = round(self::sumIncomingUntil($incomingLines, date('Y-m-d', strtotime('+' . self::DEMAND_HORIZON_DAYS . ' days')), true), 2);
            $plannedInboundQty = round(self::sumIncomingUntil($incomingLines, date('Y-m-d', strtotime('+' . self::DEMAND_HORIZON_DAYS . ' days')), false), 2);
            $inboundQty = round($confirmedInboundQty + $plannedInboundQty, 2);
            $netAvailableQty = round($onHandQty + $inboundQty - $reservedQty, 2);
            $grossDemandQty = round((float)($demand['gross_demand_qty'] ?? 0), 2);
            $scrapAdjustedDemandQty = round((float)($demand['scrap_adjusted_demand_qty'] ?? 0), 2);
            $shortageQty = round(max(0.0, $scrapAdjustedDemandQty - $netAvailableQty), 2);
            $surplusQty = round(max(0.0, $netAvailableQty - $scrapAdjustedDemandQty), 2);
            $coveragePct = self::coveragePct($netAvailableQty, $scrapAdjustedDemandQty);
            $storageCapacityQty = round(max(0.0, (float)($capacity['capacity_qty'] ?? ($material['storage_capacity_qty'] ?? $material['max_storage_qty'] ?? 0))), 2);
            $projectedPhysicalQty = round($onHandQty + $inboundQty, 2);
            $coverageStatus = self::normalizedCoverageStatus($coveragePct, $shortageQty, $projectedPhysicalQty, $storageCapacityQty);

            $delayMeta = self::delayedInboundMeta(
                $incomingLines,
                (string)($demand['earliest_demand_date'] ?? ''),
                $shortageQty > 0.0001
            );
            $recommendedAction = self::recommendedAction($coverageStatus, $shortageQty, $delayMeta['has_delayed_inbound']);

            $suggestedOrder = self::suggestedOrderPlan(
                $shortageQty,
                $netAvailableQty,
                (float)($material['minimum_stock_qty'] ?? $material['safety_stock_qty'] ?? 0),
                $projectedPhysicalQty,
                $storageCapacityQty,
                (float)($material['pack_size'] ?? 0),
                (float)($material['min_order_qty'] ?? 0),
                (float)($material['order_lot_size'] ?? 0),
                '',
                (string)($demand['earliest_demand_date'] ?? ''),
                (int)($material['lead_time_days'] ?? 0)
            );

            $rows[] = [
                'material_id' => $materialId,
                'material_number' => (string)($material['material_number'] ?? $material['material_code'] ?? ''),
                'material_code' => (string)($material['material_code'] ?? $material['material_number'] ?? ''),
                'material_name' => (string)($material['material_name'] ?? ''),
                'material_type' => (string)($material['material_type'] ?? ''),
                'unit' => (string)($material['unit'] ?? ''),
                'uom' => (string)($material['uom'] ?? $material['unit'] ?? ''),
                'supplier_name' => (string)($material['supplier_name'] ?? ''),
                'lead_time_days' => (int)($material['lead_time_days'] ?? 0),
                'storage_location' => (string)($material['storage_location'] ?? ''),
                'safety_stock_qty' => round((float)($material['minimum_stock_qty'] ?? $material['safety_stock_qty'] ?? 0), 2),
                'max_storage_qty' => round((float)($material['storage_capacity_qty'] ?? $material['max_storage_qty'] ?? 0), 2),
                'storage_capacity_qty' => $storageCapacityQty,
                'gross_demand_qty' => $grossDemandQty,
                'scrap_adjusted_demand_qty' => $scrapAdjustedDemandQty,
                'number_of_products_using_material' => (int)($demand['number_of_products_using_material'] ?? 0),
                'top_contributing_products' => (array)($demand['top_contributing_products'] ?? []),
                'coverage_driver_summary' => (string)($demand['coverage_driver_summary'] ?? ''),
                'demand_driver_lines' => (array)($demand['demand_driver_lines'] ?? []),
                'earliest_demand_date' => (string)($demand['earliest_demand_date'] ?? ''),
                'on_hand_qty' => $onHandQty,
                'reserved_qty' => $reservedQty,
                'current_available_qty' => $currentAvailableQty,
                'confirmed_incoming_30_qty' => $confirmedInboundQty,
                'planned_incoming_30_qty' => $plannedInboundQty,
                'inbound_qty' => $inboundQty,
                'net_available_qty' => $netAvailableQty,
                'effective_available_qty' => $currentAvailableQty,
                'projected_available_qty' => $netAvailableQty,
                'shortage_qty' => $shortageQty,
                'surplus_qty' => $surplusQty,
                'coverage_pct' => $coveragePct,
                'coverage_status' => $coverageStatus,
                'demand_qty' => $scrapAdjustedDemandQty,
                'net_need_qty' => $shortageQty,
                'has_delayed_inbound' => $delayMeta['has_delayed_inbound'],
                'late_incoming_risk' => $delayMeta['has_delayed_inbound'],
                'inbound_delivery_status' => $delayMeta['has_delayed_inbound'] ? 'Delayed Inbound' : 'On Schedule',
                'delayed_inbound_reason' => (string)($delayMeta['delayed_inbound_reason'] ?? ''),
                'delayed_inbound_note' => (string)($delayMeta['delayed_inbound_note'] ?? ''),
                'delayed_inbound_order_ids' => (array)($delayMeta['delayed_inbound_order_ids'] ?? []),
                'recommended_action' => $recommendedAction,
                'suggested_order_qty' => $suggestedOrder['suggested_order_qty'],
                'suggested_order_by' => $suggestedOrder['suggested_order_by'],
                'suggested_order_reason' => $suggestedOrder['suggested_order_reason'],
                'suggested_storage_capped' => $suggestedOrder['suggested_storage_capped'],
                'suggested_storage_headroom_qty' => $suggestedOrder['suggested_storage_headroom_qty'],
                'pack_size' => round((float)($material['pack_size'] ?? 0), 4),
                'min_order_qty' => round((float)($material['min_order_qty'] ?? 0), 2),
                'order_lot_size' => round((float)($material['order_lot_size'] ?? 0), 2),
            ];
        }

        usort($rows, static function (array $a, array $b): int {
            $priority = ['Critical' => 0, 'Overflow Risk' => 1, 'Low' => 2, 'High' => 3, 'Balanced' => 4];
            $left = $priority[(string)($a['coverage_status'] ?? 'Balanced')] ?? 9;
            $right = $priority[(string)($b['coverage_status'] ?? 'Balanced')] ?? 9;
            if ($left !== $right) {
                return $left <=> $right;
            }

            return strcmp((string)($a['material_name'] ?? ''), (string)($b['material_name'] ?? ''));
        });

        self::$coverageModelCache = $rows;
        return self::$coverageModelCache;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private static function demandSummaryByMaterial(): array
    {
        if (self::$demandSummaryCache !== null) {
            return self::$demandSummaryCache;
        }

        $rows = self::openMaterialDemandRows();
        $summary = [];

        foreach ($rows as $row) {
            $materialId = (int)($row['material_id'] ?? 0);
            $productId = (int)($row['product_id'] ?? 0);
            if ($materialId <= 0 || $productId <= 0) {
                continue;
            }

            $effectiveDemandQty = round(max(0.0, (float)($row['effective_demand_qty'] ?? 0)), 2);
            $qtyPerPart = round(max(0.0, (float)($row['qty_per_part'] ?? 0)), 4);
            $scrapPct = max(0.0, (float)($row['scrap_pct'] ?? 0));
            $grossDemandQty = round($effectiveDemandQty * $qtyPerPart, 4);
            $scrapAdjustedDemandQty = round($grossDemandQty * (1 + ($scrapPct / 100)), 4);
            if ($scrapAdjustedDemandQty <= 0.0001) {
                continue;
            }

            if (!isset($summary[$materialId])) {
                $summary[$materialId] = self::emptyDemandSummary($materialId);
            }

            $summary[$materialId]['gross_demand_qty'] += $grossDemandQty;
            $summary[$materialId]['scrap_adjusted_demand_qty'] += $scrapAdjustedDemandQty;
            $summary[$materialId]['products'][$productId] = true;

            $earliestDemandDate = (string)($summary[$materialId]['earliest_demand_date'] ?? '');
            $demandDate = (string)($row['demand_date'] ?? '');
            if ($demandDate !== '' && ($earliestDemandDate === '' || $demandDate < $earliestDemandDate)) {
                $summary[$materialId]['earliest_demand_date'] = $demandDate;
            }

            if (!isset($summary[$materialId]['drivers'][$productId])) {
                $summary[$materialId]['drivers'][$productId] = [
                    'product_id' => $productId,
                    'part_name' => (string)($row['parts_name'] ?? ''),
                    'part_number' => (string)($row['parts_number'] ?? ''),
                    'effective_demand_qty' => 0.0,
                    'gross_demand_qty' => 0.0,
                    'scrap_adjusted_demand_qty' => 0.0,
                ];
            }

            $summary[$materialId]['drivers'][$productId]['effective_demand_qty'] += $effectiveDemandQty;
            $summary[$materialId]['drivers'][$productId]['gross_demand_qty'] += $grossDemandQty;
            $summary[$materialId]['drivers'][$productId]['scrap_adjusted_demand_qty'] += $scrapAdjustedDemandQty;
            $summary[$materialId]['demand_driver_lines'][] = [
                'demand_id' => (int)($row['demand_id'] ?? 0),
                'plan_id' => 0,
                'plan_date' => $demandDate,
                'product_id' => $productId,
                'part_name' => (string)($row['parts_name'] ?? ''),
                'part_number' => (string)($row['parts_number'] ?? ''),
                'planned_qty' => round($effectiveDemandQty, 2),
                'required_qty' => round($scrapAdjustedDemandQty, 2),
                'gross_demand_qty' => round($grossDemandQty, 2),
                'scrap_pct' => $scrapPct,
            ];
        }

        foreach ($summary as $materialId => $row) {
            $drivers = array_values((array)($row['drivers'] ?? []));
            usort($drivers, static function (array $a, array $b): int {
                return ((float)($b['scrap_adjusted_demand_qty'] ?? 0)) <=> ((float)($a['scrap_adjusted_demand_qty'] ?? 0));
            });

            $topContributors = array_slice(array_map(static function (array $driver): array {
                return [
                    'product_id' => (int)($driver['product_id'] ?? 0),
                    'part_name' => (string)($driver['part_name'] ?? ''),
                    'part_number' => (string)($driver['part_number'] ?? ''),
                    'effective_demand_qty' => round((float)($driver['effective_demand_qty'] ?? 0), 2),
                    'gross_demand_qty' => round((float)($driver['gross_demand_qty'] ?? 0), 2),
                    'scrap_adjusted_demand_qty' => round((float)($driver['scrap_adjusted_demand_qty'] ?? 0), 2),
                ];
            }, $drivers), 0, 3);

            $summary[$materialId]['gross_demand_qty'] = round((float)$summary[$materialId]['gross_demand_qty'], 2);
            $summary[$materialId]['scrap_adjusted_demand_qty'] = round((float)$summary[$materialId]['scrap_adjusted_demand_qty'], 2);
            $summary[$materialId]['number_of_products_using_material'] = count((array)($summary[$materialId]['products'] ?? []));
            $summary[$materialId]['top_contributing_products'] = $topContributors;
            $summary[$materialId]['coverage_driver_summary'] = self::coverageDriverSummary($topContributors);
            unset($summary[$materialId]['drivers'], $summary[$materialId]['products']);
        }

        self::$demandSummaryCache = $summary;
        return self::$demandSummaryCache;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private static function openMaterialDemandRows(): array
    {
        if (!self::tableExists('part_material_map') || !self::tableExists('products')) {
            return [];
        }

        $today = date('Y-m-d');
        $windowEnd = date('Y-m-d', strtotime('+' . self::DEMAND_HORIZON_DAYS . ' days'));
        if (!self::$readOnlySummaryMode) {
            DemandEngineService::ensureSchema();
        }

        if (self::tableExists('mfg_part_demands')) {
            $existingCount = (int)(DB::fetchOne(
                "SELECT COUNT(*) AS c
                 FROM mfg_part_demands
                 WHERE demand_type = 'production'
                   AND demand_date >= ?
                   AND demand_date <= ?",
                [$today, $windowEnd]
            )['c'] ?? 0);

            if ($existingCount === 0 && !self::$readOnlySummaryMode) {
                DemandEngineService::recalculateDemands([], $today, $windowEnd);
            }
        }

        return DB::fetchAll(
            "SELECT
                d.id AS demand_id,
                d.product_id,
                d.demand_date,
                COALESCE(d.approved_qty, d.adjusted_qty, d.system_qty, 0) AS effective_demand_qty,
                p.parts_name,
                p.parts_number,
                pm.material_id,
                COALESCE(NULLIF(pm.qty_per_part, 0), pm.usage_qty, 0) AS qty_per_part,
                COALESCE(pm.scrap_pct, 0) AS scrap_pct
             FROM mfg_part_demands d
             INNER JOIN part_material_map pm ON pm.product_id = d.product_id
             LEFT JOIN products p ON p.id = d.product_id
             WHERE d.demand_type = 'production'
               AND d.demand_date >= ?
               AND d.demand_date <= ?
               AND COALESCE(d.approved_qty, d.adjusted_qty, d.system_qty, 0) > 0
               AND COALESCE(pm.is_active, 1) = 1
               AND (pm.effective_from IS NULL OR pm.effective_from <= d.demand_date)
               AND (pm.effective_to IS NULL OR pm.effective_to >= d.demand_date)
             ORDER BY d.demand_date ASC, d.product_id ASC, pm.sequence_no ASC",
            [$today, $windowEnd]
        );
    }

    /**
     * @return array<string,mixed>
     */
    private static function emptyDemandSummary(int $materialId): array
    {
        return [
            'material_id' => $materialId,
            'gross_demand_qty' => 0.0,
            'scrap_adjusted_demand_qty' => 0.0,
            'number_of_products_using_material' => 0,
            'top_contributing_products' => [],
            'coverage_driver_summary' => '',
            'demand_driver_lines' => [],
            'earliest_demand_date' => '',
            'products' => [],
            'drivers' => [],
        ];
    }

    /**
     * @return array<int,array<int,array<string,mixed>>>
     */
    public static function incomingOrdersByMaterial(array $orderRows): array
    {
        $rows = [];
        foreach ($orderRows as $row) {
            $materialId = (int)($row['material_id'] ?? 0);
            if ($materialId <= 0) {
                continue;
            }
            $remaining = self::remainingOrderQty($row);
            if ($remaining <= 0.0001) {
                continue;
            }
            $status = strtolower(trim((string)($row['status'] ?? '')));
            $confirmed = self::isConfirmedOrderStatus($status);
            $rows[$materialId][] = [
                'order_id' => (int)($row['id'] ?? 0),
                'order_reference' => trim((string)($row['order_reference'] ?? '')),
                'expected_delivery_date' => trim((string)($row['expected_delivery_date'] ?? '')),
                'remaining_qty' => $remaining,
                'confirmed' => $confirmed,
                'status' => $status,
                'explicit_delay' => self::isExplicitDelayedOrderStatus($status),
            ];
        }

        foreach ($rows as &$materialRows) {
            usort($materialRows, static function (array $a, array $b): int {
                return strcmp((string)$a['expected_delivery_date'], (string)$b['expected_delivery_date']);
            });
        }
        unset($materialRows);

        return $rows;
    }

    /**
     * @return array<int,array<int,array<string,mixed>>>
     */
    public static function demandLinesByMaterial(): array
    {
        if (!$thisRows = self::openMaterialDemandRows()) {
            return [];
        }

        $lines = [];
        foreach ($thisRows as $row) {
            $materialId = (int)($row['material_id'] ?? 0);
            if ($materialId <= 0) {
                continue;
            }

            $plannedQty = (float)($row['effective_demand_qty'] ?? 0);
            $usageQty = (float)($row['qty_per_part'] ?? $row['usage_qty'] ?? 0);
            $scrapPct = max(0.0, (float)($row['scrap_pct'] ?? 0));
            $requiredQty = $plannedQty * $usageQty * (1 + ($scrapPct / 100));

            if ($requiredQty <= 0.0001) {
                continue;
            }

            $lines[$materialId][] = [
                'plan_id' => (int)($row['demand_id'] ?? 0),
                'plan_date' => (string)($row['demand_date'] ?? ''),
                'product_id' => (int)($row['product_id'] ?? 0),
                'part_name' => (string)($row['parts_name'] ?? ''),
                'part_number' => (string)($row['parts_number'] ?? ''),
                'planned_qty' => $plannedQty,
                'usage_qty' => $usageQty,
                'scrap_pct' => $scrapPct,
                'required_qty' => $requiredQty,
                'approval_status' => 'approved',
                'status' => 'open_demand',
            ];
        }

        foreach ($lines as &$materialLines) {
            usort($materialLines, static function (array $a, array $b): int {
                $cmp = strcmp((string)$a['plan_date'], (string)$b['plan_date']);
                if ($cmp !== 0) {
                    return $cmp;
                }
                return ((int)$a['plan_id']) <=> ((int)$b['plan_id']);
            });
        }
        unset($materialLines);

        return $lines;
    }

    /**
     * @return array<int,array<int,array<string,mixed>>>
     */
    public static function productionPlanLinesByMaterial(): array
    {
        $rows = self::productionPlanDemandRows();
        if ($rows === []) {
            return [];
        }

        $lines = [];
        foreach ($rows as $row) {
            $materialId = (int)($row['material_id'] ?? 0);
            if ($materialId <= 0) {
                continue;
            }

            $plannedQty = (float)($row['planned_qty'] ?? 0);
            $usageQty = (float)($row['qty_per_part'] ?? $row['usage_qty'] ?? 0);
            $scrapPct = max(0.0, (float)($row['scrap_pct'] ?? 0));
            $requiredQty = round($plannedQty * $usageQty * (1 + ($scrapPct / 100)), 2);
            if ($requiredQty <= 0.0001) {
                continue;
            }

            $lines[$materialId][] = [
                'plan_id' => (int)($row['plan_id'] ?? 0),
                'plan_date' => (string)($row['plan_date'] ?? ''),
                'product_id' => (int)($row['product_id'] ?? 0),
                'part_name' => (string)($row['parts_name'] ?? ''),
                'part_number' => (string)($row['parts_number'] ?? ''),
                'planned_qty' => round($plannedQty, 2),
                'required_qty' => $requiredQty,
            ];
        }

        return $lines;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private static function productionPlanDemandRows(): array
    {
        if (!self::tableExists('production_plans') || !self::tableExists('part_material_map')) {
            return [];
        }

        $today = date('Y-m-d');
        $windowEnd = date('Y-m-d', strtotime('+30 days'));
        $hasApproval = self::hasColumn('production_plans', 'approval_status');

        $approvalExpr = $hasApproval ? 'COALESCE(pp.approval_status, \'\') AS approval_status,' : "'' AS approval_status,";
        $approvalFilter = $hasApproval
            ? "AND LOWER(COALESCE(pp.approval_status, 'draft')) = 'approved'"
            : '';

        return DB::fetchAll(
            "SELECT
                pp.id AS plan_id,
                pp.plan_date,
                pp.product_id,
                pp.planned_qty,
                pp.status,
                {$approvalExpr}
                pm.material_id,
                COALESCE(NULLIF(pm.qty_per_part, 0), pm.usage_qty, 0) AS qty_per_part,
                COALESCE(NULLIF(pm.qty_per_part, 0), pm.usage_qty, 0) AS usage_qty,
                pm.scrap_pct,
                p.parts_name,
                p.parts_number
             FROM production_plans pp
             INNER JOIN part_material_map pm ON pm.product_id = pp.product_id
             LEFT JOIN products p ON p.id = pp.product_id
             WHERE pp.plan_date >= ?
               AND pp.plan_date <= ?
               AND LOWER(COALESCE(pp.status, 'planned')) NOT IN ('cancelled', 'canceled', 'completed', 'closed')
               {$approvalFilter}
               AND COALESCE(pm.is_active, 1) = 1
               AND (pm.effective_from IS NULL OR pm.effective_from <= pp.plan_date)
               AND (pm.effective_to IS NULL OR pm.effective_to >= pp.plan_date)
             ORDER BY pp.plan_date ASC, pp.id ASC, pm.sequence_no ASC",
            [$today, $windowEnd]
        );
    }

    /**
     * @param array<int,array<string,mixed>> $lines
     */
    public static function sumLinesUntil(array $lines, string $endDate, string $qtyKey): float
    {
        $sum = 0.0;
        foreach ($lines as $line) {
            $lineDate = trim((string)($line['plan_date'] ?? ''));
            if ($lineDate !== '' && $lineDate <= $endDate) {
                $sum += (float)($line[$qtyKey] ?? 0);
            }
        }
        return $sum;
    }

    /**
     * @param array<int,array<string,mixed>> $lines
     */
    public static function sumIncomingUntil(array $lines, string $endDate, bool $confirmedOnly): float
    {
        $sum = 0.0;
        foreach ($lines as $line) {
            $date = trim((string)($line['expected_delivery_date'] ?? ''));
            if ($date === '' || $date > $endDate) {
                continue;
            }
            $confirmed = (bool)($line['confirmed'] ?? false);
            if ($confirmedOnly && !$confirmed) {
                continue;
            }
            if (!$confirmedOnly && $confirmed) {
                continue;
            }
            $sum += (float)($line['remaining_qty'] ?? 0);
        }
        return $sum;
    }

    /**
     * @param array<int,array<string,mixed>> $demandLines
     * @param array<int,array<string,mixed>> $incomingLines
     * @return array<string,mixed>
     */
    public static function planTrace(float $openingAvailable, float $openingOnHand, array $demandLines, array $incomingLines, float $capacity, float $safetyStock): array
    {
        $events = [];
        foreach ($incomingLines as $incoming) {
            $date = trim((string)($incoming['expected_delivery_date'] ?? ''));
            if ($date === '') {
                continue;
            }
            $events[$date]['incoming'][] = $incoming;
        }
        foreach ($demandLines as $demand) {
            $date = trim((string)($demand['plan_date'] ?? ''));
            if ($date === '') {
                continue;
            }
            $events[$date]['demand'][] = $demand;
        }

        ksort($events);

        $available = $openingAvailable;
        $physical = $openingOnHand;
        $affectedPlans = [];
        $firstShortageDate = '';
        $firstOverflowDate = '';
        $hasDelayedInbound = false;
        $latestNetNeed = 0.0;
        $delayedInboundReasons = [];
        $delayedInboundOrderIds = [];

        foreach ($events as $date => $event) {
            foreach ((array)($event['incoming'] ?? []) as $incoming) {
                if ((bool)($incoming['confirmed'] ?? false)) {
                    $qty = (float)($incoming['remaining_qty'] ?? 0);
                    $available += $qty;
                    $physical += $qty;
                }
            }

            foreach ((array)($event['demand'] ?? []) as $demand) {
                $required = (float)($demand['required_qty'] ?? 0);
                $available -= $required;
                $physical -= $required;

                if ($available < 0 && $firstShortageDate === '') {
                    $firstShortageDate = $date;
                }

                if ($available < 0) {
                    $affectedPlans[] = [
                        'plan_id' => (int)($demand['plan_id'] ?? 0),
                        'plan_date' => $date,
                        'part_name' => (string)($demand['part_name'] ?? ''),
                        'part_number' => (string)($demand['part_number'] ?? ''),
                        'required_qty' => round($required, 2),
                        'shortage_after_allocation' => round(abs($available), 2),
                    ];
                }

                $bufferNeed = max(0.0, $safetyStock - $available);
                $latestNetNeed = max($latestNetNeed, $bufferNeed);
            }

            $plannedInbound = 0.0;
            foreach ((array)($event['incoming'] ?? []) as $incoming) {
                if (!(bool)($incoming['confirmed'] ?? false)) {
                    $plannedInbound += (float)($incoming['remaining_qty'] ?? 0);
                }
            }

            if ($capacity > 0 && ($physical + $plannedInbound) > $capacity && $firstOverflowDate === '') {
                $firstOverflowDate = $date;
            }
        }

        foreach ($incomingLines as $incoming) {
            if (!empty($incoming['explicit_delay'])) {
                $hasDelayedInbound = true;
                $delayedInboundReasons['explicit_delay'] = true;
                $orderId = (int)($incoming['order_id'] ?? 0);
                if ($orderId > 0) {
                    $delayedInboundOrderIds[] = $orderId;
                }
            }
        }

        if ($firstShortageDate !== '') {
            foreach ($incomingLines as $incoming) {
                if (!(bool)($incoming['confirmed'] ?? false)) {
                    continue;
                }
                $incomingDate = trim((string)($incoming['expected_delivery_date'] ?? ''));
                if ($incomingDate !== '' && $incomingDate > $firstShortageDate) {
                    $hasDelayedInbound = true;
                    $delayedInboundReasons['post_shortage_arrival'] = true;
                    $orderId = (int)($incoming['order_id'] ?? 0);
                    if ($orderId > 0) {
                        $delayedInboundOrderIds[] = $orderId;
                    }
                }
            }
        }

        $delayedInboundOrderIds = array_values(array_unique(array_filter(array_map('intval', $delayedInboundOrderIds), static fn (int $id): bool => $id > 0)));
        $delayedInboundReason = '';
        $delayedInboundNote = '';
        if (!empty($delayedInboundReasons['explicit_delay']) && !empty($delayedInboundReasons['post_shortage_arrival'])) {
            $delayedInboundReason = 'Explicit delayed status and post-shortage arrival';
            $delayedInboundNote = 'Confirmed inbound is already marked delayed and still lands after the projected shortage date.';
        } elseif (!empty($delayedInboundReasons['explicit_delay'])) {
            $delayedInboundReason = 'Explicit delayed inbound status';
            $delayedInboundNote = 'Open inbound is explicitly marked delayed.';
        } elseif (!empty($delayedInboundReasons['post_shortage_arrival'])) {
            $delayedInboundReason = 'Confirmed inbound arrives after shortage date';
            $delayedInboundNote = 'Confirmed inbound lands after the projected shortage date.';
        }

        $status = self::classifyCoverageStatus($available, $safetyStock, $capacity, $physical, $physical, $firstOverflowDate !== '');

        return [
            'status' => $status,
            'first_shortage_date' => $firstShortageDate,
            'first_overflow_date' => $firstOverflowDate,
            'has_delayed_inbound' => $hasDelayedInbound,
            'late_incoming_risk' => $hasDelayedInbound,
            'delayed_inbound_reason' => $delayedInboundReason,
            'delayed_inbound_note' => $delayedInboundNote,
            'delayed_inbound_order_ids' => $delayedInboundOrderIds,
            'net_need_qty' => round($latestNetNeed, 2),
            'affected_plans' => array_slice($affectedPlans, 0, 5),
        ];
    }

    /**
     * Net-available coverage percentage, clamped to 0..999.
     *
     * Zero (epsilon) demand is defined as 100% covered rather than
     * undefined/infinite; the clamp keeps display ratios bounded.
     */
    private static function coveragePct(float $netAvailableQty, float $demandQty): float
    {
        if ($demandQty <= 0.0001) {
            return 100.0;
        }

        return round(max(0.0, min(999.0, ($netAvailableQty / $demandQty) * 100)), 2);
    }

    /**
     * Coverage status by documented precedence.
     *
     * Overflow with at least overflow_attention_pct coverage wins first
     * (so surplus, not shortage, is the story), then Critical (<80% with
     * shortage), Low (shortage or <100%), remaining Overflow, then High
     * (near-full >=85% capacity, or >=150% coverage), else Balanced.
     */
    private static function normalizedCoverageStatus(float $coveragePct, float $shortageQty, float $projectedPhysicalQty, float $storageCapacityQty): string
    {
        if ($storageCapacityQty > 0 && $projectedPhysicalQty > $storageCapacityQty && $coveragePct >= self::COVERAGE_THRESHOLDS['overflow_attention_pct']) {
            return 'Overflow Risk';
        }
        if ($shortageQty > 0 && $coveragePct < self::COVERAGE_THRESHOLDS['critical_pct']) {
            return 'Critical';
        }
        if ($shortageQty > 0 || $coveragePct < self::COVERAGE_THRESHOLDS['low_pct']) {
            return 'Low';
        }
        if ($storageCapacityQty > 0 && $projectedPhysicalQty > $storageCapacityQty) {
            return 'Overflow Risk';
        }
        if ($storageCapacityQty > 0 && $projectedPhysicalQty >= ($storageCapacityQty * self::COVERAGE_THRESHOLDS['near_full_pct'] / 100)) {
            return 'High';
        }
        if ($coveragePct >= self::COVERAGE_THRESHOLDS['high_pct']) {
            return 'High';
        }

        return 'Balanced';
    }

    /**
     * @param array<int,array<string,mixed>> $topContributors
     */
    private static function coverageDriverSummary(array $topContributors): string
    {
        if ($topContributors === []) {
            return 'No open part demand is currently consuming this material.';
        }

        $parts = array_map(static function (array $row): string {
            $label = trim((string)($row['part_name'] ?? ''));
            $partNumber = trim((string)($row['part_number'] ?? ''));
            $qty = round((float)($row['scrap_adjusted_demand_qty'] ?? 0), 2);
            if ($partNumber !== '') {
                $label .= ' (' . $partNumber . ')';
            }
            return trim($label) . ' ' . $qty;
        }, $topContributors);

        return implode(' · ', $parts);
    }

    /**
     * @param array<int,array<string,mixed>> $incomingLines
     * @return array<string,mixed>
     */
    private static function delayedInboundMeta(array $incomingLines, string $earliestDemandDate, bool $hasShortage): array
    {
        $hasExplicitDelay = false;
        $postShortageArrival = false;
        $orderIds = [];

        foreach ($incomingLines as $incoming) {
            if (!empty($incoming['explicit_delay'])) {
                $hasExplicitDelay = true;
            }
            $orderId = (int)($incoming['order_id'] ?? 0);
            if ($orderId > 0 && (!empty($incoming['explicit_delay']) || !empty($incoming['confirmed']))) {
                $orderIds[] = $orderId;
            }
            if ($hasShortage && $earliestDemandDate !== '' && !empty($incoming['confirmed'])) {
                $incomingDate = trim((string)($incoming['expected_delivery_date'] ?? ''));
                if ($incomingDate !== '' && $incomingDate > $earliestDemandDate) {
                    $postShortageArrival = true;
                }
            }
        }

        $hasDelayedInbound = $hasExplicitDelay || $postShortageArrival;
        $reason = '';
        $note = '';
        if ($hasExplicitDelay && $postShortageArrival) {
            $reason = 'Explicit delayed status and post-shortage arrival';
            $note = 'Open inbound is already marked delayed and confirmed replenishment lands after the earliest demand date.';
        } elseif ($hasExplicitDelay) {
            $reason = 'Explicit delayed inbound status';
            $note = 'Open inbound order is explicitly marked delayed.';
        } elseif ($postShortageArrival) {
            $reason = 'Confirmed inbound arrives after demand date';
            $note = 'Confirmed replenishment lands after the earliest open demand date.';
        }

        return [
            'has_delayed_inbound' => $hasDelayedInbound,
            'delayed_inbound_reason' => $reason,
            'delayed_inbound_note' => $note,
            'delayed_inbound_order_ids' => array_values(array_unique(array_filter(array_map('intval', $orderIds), static fn (int $id): bool => $id > 0))),
        ];
    }

    /**
     * Projected coverage status from absolute quantities (not percentages).
     *
     * Forced overflow or either physical projection above capacity wins;
     * then negative projected available is Critical, below safety is Low,
     * >=85% planned capacity or >2.5x safety is High, else Balanced.
     */
    public static function classifyCoverageStatus(float $projectedAvailable, float $safetyStock, float $capacity, float $projectedPhysicalConfirmed, float $projectedPhysicalPlanned, bool $forceOverflow = false): string
    {
        if ($forceOverflow || ($capacity > 0 && max($projectedPhysicalConfirmed, $projectedPhysicalPlanned) > $capacity)) {
            return 'Overflow Risk';
        }
        if ($projectedAvailable < 0) {
            return 'Critical';
        }
        if ($projectedAvailable < $safetyStock) {
            return 'Low';
        }
        if ($capacity > 0 && $projectedPhysicalPlanned >= ($capacity * 0.85)) {
            return 'High';
        }
        if ($safetyStock > 0 && $projectedAvailable > ($safetyStock * 2.5)) {
            return 'High';
        }
        return 'Balanced';
    }

    /**
     * Storage-only status: No Limit without capacity, Overflow above
     * capacity, High at >=85% of capacity, else Balanced.
     */
    public static function classifyStorageStatus(float $projectedQty, float $capacity): string
    {
        if ($capacity <= 0) {
            return 'No Limit';
        }
        if ($projectedQty > $capacity) {
            return 'Overflow Risk';
        }
        if ($projectedQty >= ($capacity * 0.85)) {
            return 'High';
        }
        return 'Balanced';
    }

    /**
     * Canonicalize a ledger movement type through the alias map.
     *
     * Empty means `adjust`; unknown types throw so a misspelled movement
     * can never post with an invented sign or meaning.
     */
    public static function normalizeMovementType(string $movementType): string
    {
        $normalized = strtolower(trim($movementType));
        if ($normalized === '') {
            $normalized = 'adjust';
        }

        if (!isset(self::MOVEMENT_ALIASES[$normalized])) {
            throw new \RuntimeException('Unsupported ledger movement type.');
        }

        return self::MOVEMENT_ALIASES[$normalized];
    }

    /** Receipt descriptive class whitelist; unknown values fall back to `material` (labeling only, never stock logic). */
    public static function normalizeReceiptItemClass(string $value): string
    {
        $normalized = strtolower(trim($value));
        if (in_array($normalized, self::RECEIPT_ITEM_CLASSES, true)) {
            return $normalized;
        }

        return 'material';
    }

    /** Human label for a normalized receipt item class; unknown classes read as Material. */
    public static function receiptItemClassLabel(string $value): string
    {
        return match ($value) {
            'resin_jairo_material' => 'Resin / Jairo / Material',
            'consumable' => 'Consumables delivered',
            'third_party_part' => 'Parts delivered by third-party producers',
            'functional_part' => 'Functional parts delivered',
            'assembly_component' => 'Assembly components',
            'other' => 'Other received item',
            default => 'Material',
        };
    }

    /**
     * Derive the signed on-hand delta from the movement type.
     *
     * Sign comes from the movement (opening/receipt/return/adjustment_plus
     * are +, issues/adjustment_minus are -) applied to the absolute input;
     * reservation movements return 0 here because they move reserved_delta
     * instead of on-hand quantity.
     */
    public static function normalizeQtyDeltaForMovement(string $movementType, float $qtyInput): float
    {
        $qty = abs($qtyInput);

        return match ($movementType) {
            'opening', 'receipt', 'return', 'adjustment_plus' => $qty,
            'issue_to_production', 'adjustment_minus' => -1 * $qty,
            default => 0.0,
        };
    }

    /**
     * @return array{on_hand_qty:float,reserved_qty:float,available_qty:float}
     */
    public static function currentStockSnapshot(int $materialId): array
    {
        $row = DB::fetchOne(
            "SELECT
                COALESCE(ledger.on_hand_qty, 0) AS on_hand_qty,
                COALESCE(reservations.reserved_qty, 0) AS reserved_qty
             FROM materials m
             LEFT JOIN (
                SELECT material_id, SUM(qty_delta) AS on_hand_qty
                FROM material_ledger
                WHERE material_id = ?
                GROUP BY material_id
             ) ledger ON ledger.material_id = m.id
             LEFT JOIN (
                SELECT material_id, SUM(GREATEST(reserved_qty - fulfilled_qty, 0)) AS reserved_qty
                FROM material_reservations
                WHERE material_id = ?
                  AND LOWER(COALESCE(status, 'active')) IN ('active', 'partial')
                GROUP BY material_id
             ) reservations ON reservations.material_id = m.id
             WHERE m.id = ?
             LIMIT 1",
            [$materialId, $materialId, $materialId]
        );

        $onHandQty = (float)($row['on_hand_qty'] ?? 0);
        $reservedQty = (float)($row['reserved_qty'] ?? 0);

        return [
            'on_hand_qty' => $onHandQty,
            'reserved_qty' => $reservedQty,
            'available_qty' => $onHandQty - $reservedQty,
        ];
    }

    /**
     * @param array<string,mixed> $payload
     */
    public static function insertLedgerRow(array $payload): void
    {
        DB::query(
            "INSERT INTO material_ledger (material_id, movement_type, qty_delta, reserved_delta, ledger_reference, reference_type, reference_id, notes, updated_by)
             VALUES (?,?,?,?,?,?,?,?,?)",
            [
                (int)$payload['material_id'],
                (string)$payload['movement_type'],
                (float)($payload['qty_delta'] ?? 0),
                (float)($payload['reserved_delta'] ?? 0),
                $payload['ledger_reference'] ?? null,
                $payload['reference_type'] ?? null,
                $payload['reference_id'] ?? null,
                trim((string)($payload['notes'] ?? '')),
                $payload['updated_by'] ?? null,
            ]
        );
    }

    /**
     * Insert an active reservation row (fulfilled starts at 0).
     *
     * Callers must already hold the material lock and availability
     * snapshot check (see postLedgerAdjustment); this helper only persists.
     *
     * @param array<string,mixed> $input
     */
    public static function createReservationRecord(int $materialId, float $reservedQty, array $input, int $userId): void
    {
        DB::query(
            "INSERT INTO material_reservations
                (material_id, reservation_reference, demand_source_type, demand_source_id, reserved_qty, fulfilled_qty, required_by_date, status, notes, created_by)
             VALUES (?,?,?,?,?,?,?,?,?,?)",
            [
                $materialId,
                trim((string)($input['reservation_reference'] ?? '')) ?: trim((string)($input['ledger_reference'] ?? '')) ?: null,
                trim((string)($input['reference_type'] ?? 'manual')) ?: 'manual',
                ($input['reference_id'] ?? '') !== '' ? (int)$input['reference_id'] : null,
                $reservedQty,
                0.0,
                self::normalizeNullableDate($input['required_by_date'] ?? null),
                'active',
                trim((string)($input['notes'] ?? '')),
                $userId,
            ]
        );
    }

    /**
     * Release active/partial reservations FIFO and return the released qty.
     *
     * Rows are consumed earliest required_by/id first among reservations
     * matching the material and any supplied reservation-reference or
     * demand-source filter. Release reduces reserved_qty (unlike
     * fulfillment, which raises fulfilled_qty) and marks rows
     * released/partial; 0 means nothing matched, which callers treat as an error.
     *
     * @param array<string,mixed> $input
     */
    public static function releaseReservationQty(int $materialId, float $releaseQty, array $input, int $userId): float
    {
        $referenceType = trim((string)($input['reference_type'] ?? ''));
        $referenceId = ($input['reference_id'] ?? '') !== '' ? (int)$input['reference_id'] : null;
        $reservationReference = trim((string)($input['reservation_reference'] ?? ''));

        $sql = "SELECT *
                FROM material_reservations
                WHERE material_id = ?
                  AND LOWER(COALESCE(status, 'active')) IN ('active', 'partial')";
        $params = [$materialId];

        if ($reservationReference !== '') {
            $sql .= " AND reservation_reference = ?";
            $params[] = $reservationReference;
        }
        if ($referenceType !== '' && $referenceId !== null) {
            $sql .= " AND demand_source_type = ? AND demand_source_id = ?";
            $params[] = $referenceType;
            $params[] = $referenceId;
        }

        $sql .= " ORDER BY COALESCE(required_by_date, '9999-12-31') ASC, id ASC";
        $rows = DB::fetchAll($sql, $params);

        $remaining = $releaseQty;
        $released = 0.0;
        foreach ($rows as $row) {
            if ($remaining <= 0.0001) {
                break;
            }
            $outstanding = max(0.0, (float)($row['reserved_qty'] ?? 0) - (float)($row['fulfilled_qty'] ?? 0));
            if ($outstanding <= 0.0001) {
                continue;
            }

            $apply = min($remaining, $outstanding);
            $newReserved = max(0.0, (float)($row['reserved_qty'] ?? 0) - $apply);
            $newStatus = $newReserved <= ((float)($row['fulfilled_qty'] ?? 0) + 0.0001) ? 'released' : 'partial';

            DB::query(
                "UPDATE material_reservations
                 SET reserved_qty = ?, status = ?, released_by = ?, released_at = CASE WHEN ? = 'released' THEN NOW() ELSE released_at END
                 WHERE id = ?",
                [$newReserved, $newStatus, $userId, $newStatus, (int)$row['id']]
            );

            $remaining -= $apply;
            $released += $apply;
        }

        return round($released, 4);
    }

    /**
     * Fulfill reservations for one exact demand source, FIFO by required date.
     *
     * Raises fulfilled_qty on active/partial rows for the exact
     * material+source and marks them fulfilled/partial. Any issue quantity
     * beyond outstanding reservations is intentionally unapplied residue.
     */
    public static function fulfillReservationsForSource(int $materialId, float $issueQty, string $referenceType, int $referenceId): void
    {
        $rows = DB::fetchAll(
            "SELECT *
             FROM material_reservations
             WHERE material_id = ?
               AND demand_source_type = ?
               AND demand_source_id = ?
               AND LOWER(COALESCE(status, 'active')) IN ('active', 'partial')
             ORDER BY COALESCE(required_by_date, '9999-12-31') ASC, id ASC",
            [$materialId, $referenceType, $referenceId]
        );

        $remaining = $issueQty;
        foreach ($rows as $row) {
            if ($remaining <= 0.0001) {
                break;
            }
            $outstanding = max(0.0, (float)($row['reserved_qty'] ?? 0) - (float)($row['fulfilled_qty'] ?? 0));
            if ($outstanding <= 0.0001) {
                continue;
            }

            $apply = min($remaining, $outstanding);
            $newFulfilled = (float)($row['fulfilled_qty'] ?? 0) + $apply;
            $newStatus = $newFulfilled + 0.0001 >= (float)($row['reserved_qty'] ?? 0) ? 'fulfilled' : 'partial';

            DB::query(
                "UPDATE material_reservations
                 SET fulfilled_qty = ?, status = ?, released_at = CASE WHEN ? = 'fulfilled' THEN NOW() ELSE released_at END
                 WHERE id = ?",
                [$newFulfilled, $newStatus, $newStatus, (int)$row['id']]
            );

            $remaining -= $apply;
        }
    }

    /** Cast to float and reject negatives with a labeled exception (form/input guard). */
    public static function nonNegativeFloat(mixed $value, string $label): float
    {
        $float = (float)$value;
        if ($float < 0) {
            throw new \RuntimeException($label . ' cannot be negative.');
        }
        return $float;
    }

    /**
     * Nullable variant: empty/whitespace means unconfigured (null), which
     * is distinct from an explicit entered 0.
     */
    public static function nullableNonNegativeFloat(mixed $value, string $label): ?float
    {
        $raw = trim((string)$value);
        if ($raw === '') {
            return null;
        }

        return self::nonNegativeFloat($value, $label);
    }

    /**
     * Normalize a nullable date to Y-m-d, or null when empty.
     *
     * Unparseable values (including the strtotime epoch fallback for
     * non-epoch input) throw instead of silently becoming 1970-01-01.
     */
    public static function normalizeNullableDate(mixed $value): ?string
    {
        $date = trim((string)$value);
        if ($date === '') {
            return null;
        }

        $normalized = date('Y-m-d', strtotime($date));
        if ($normalized === false || $normalized === '1970-01-01' && $date !== '1970-01-01') {
            throw new \RuntimeException('Invalid date supplied.');
        }

        return $normalized;
    }

    /** Whether a material master row exists (existence only; no authorization implied). */
    public static function materialExists(int $materialId): bool
    {
        return DB::fetchOne("SELECT id FROM materials WHERE id = ? LIMIT 1", [$materialId]) !== null;
    }

    /**
     * @return array{unit:string,pack_size:float}
     */
    public static function materialMeasurementProfileForId(int $materialId): array
    {
        $row = DB::fetchOne(
            "SELECT
                COALESCE(NULLIF(uom, ''), NULLIF(unit, ''), 'kg') AS unit,
                COALESCE(pack_size, 0) AS pack_size
             FROM materials
             WHERE id = ?
             LIMIT 1",
            [$materialId]
        );

        return [
            'unit' => self::normalizeMeasurementUnit((string)($row['unit'] ?? 'kg'), 'kg'),
            'pack_size' => max(0.0, (float)($row['pack_size'] ?? 0)),
        ];
    }

    /**
     * Resolve the received-unit -> base-unit conversion rate.
     *
     * Same-unit receipts are always 1.0 (supplied rate ignored). Differing
     * units require a positive rate, except `pack` receipts default to the
     * material's pack size when known; otherwise the receipt fails closed
     * rather than posting in the wrong unit.
     */
    public static function normalizeReceiptConversionRate(mixed $value, string $receivedUnit, string $materialUnit, float $materialPackSize): float
    {
        if (strcasecmp($receivedUnit, $materialUnit) === 0) {
            return 1.0;
        }

        $raw = trim((string)$value);
        if ($raw === '' || (float)$raw <= 0) {
            if ($receivedUnit === 'pack' && $materialPackSize > 0) {
                return $materialPackSize;
            }
            throw new \RuntimeException('Conversion rate is required when received unit differs from material base unit.');
        }

        $rate = (float)$raw;
        if ($rate <= 0) {
            throw new \RuntimeException('Conversion rate must be greater than zero.');
        }

        return $rate;
    }

    /**
     * Canonicalize a measurement unit (aliases, sanitize, length cap).
     *
     * Empty falls back (then `kg`); known spellings map to canonical codes
     * (kilograms->kg, pieces->pcs, packs->pack, ...); anything else is
     * restricted to [a-z0-9._/-] and truncated to 20 chars so units cannot
     * smuggle markup into labels/exports.
     */
    public static function normalizeMeasurementUnit(string $value, string $fallback = 'kg'): string
    {
        $normalized = strtolower(trim($value));
        if ($normalized === '') {
            $normalized = strtolower(trim($fallback));
        }
        if ($normalized === '') {
            $normalized = 'kg';
        }

        $aliases = [
            'kilogram' => 'kg',
            'kilograms' => 'kg',
            'kgs' => 'kg',
            'numbers' => 'pcs',
            'number' => 'pcs',
            'piece' => 'pcs',
            'pieces' => 'pcs',
            'pc' => 'pcs',
            'pcs' => 'pcs',
            'packs' => 'pack',
            'package' => 'pack',
            'packages' => 'pack',
            'pk' => 'pack',
            'set' => 'set',
            'sets' => 'set',
            'box' => 'box',
            'boxes' => 'box',
        ];

        if (isset($aliases[$normalized])) {
            return $aliases[$normalized];
        }

        $sanitized = preg_replace('/[^a-z0-9._\/-]/', '', $normalized) ?? '';
        if ($sanitized === '') {
            return 'kg';
        }

        return substr($sanitized, 0, 20);
    }

    /** Whether a product row exists; false when the products table itself is absent (fail-closed). */
    public static function productExists(int $productId): bool
    {
        if (!self::tableExists('products')) {
            return false;
        }

        return DB::fetchOne("SELECT id FROM products WHERE id = ? LIMIT 1", [$productId]) !== null;
    }

    /**
     * @param array<int,string> $statuses
     */
    public static function worstStatus(array $statuses, string $fallback = 'Balanced'): string
    {
        $priority = ['Critical' => 0, 'Overflow Risk' => 1, 'Low' => 2, 'High' => 3, 'Balanced' => 4];
        $best = $fallback;
        $bestPriority = $priority[$fallback] ?? 9;

        foreach ($statuses as $status) {
            $current = $priority[$status] ?? 9;
            if ($current < $bestPriority) {
                $best = $status;
                $bestPriority = $current;
            }
        }

        return $best;
    }

    /**
     * Planning action from coverage status, precedence-ordered.
     *
     * Overflow/High means delay inbound; Critical, late-incoming risk, or
     * positive net need means buy/plan now (late risk upgrades even Low or
     * Balanced rows); Low alone is Monitor; otherwise no action.
     */
    /**
     * Advisory verdict for one material requirement against a plan date (pure).
     *
     * Shortage is required minus projected available at the plan date;
     * storage risk is projected physical stock above effective capacity
     * (zero capacity = unlimited, never at risk). Advisory only — callers
     * surface it and still proceed.
     *
     * @return array{shortage_qty:float,has_shortage:bool,storage_risk:bool}
     */
    public static function materialPreviewVerdict(float $requiredQty, float $availableAtDate, float $projectedPhysicalQty, float $storageCapacityQty): array
    {
        $shortageQty = round(max(0.0, $requiredQty - $availableAtDate), 2);
        return [
            'shortage_qty' => $shortageQty,
            'has_shortage' => $shortageQty > 0.0001,
            'storage_risk' => $storageCapacityQty > 0 && $projectedPhysicalQty > $storageCapacityQty + 0.0001,
        ];
    }

    /**
     * Suggested order quantity + order-by date for one material (pure).
     *
     * Raw need is the larger of demand shortage and safety-buffer recovery,
     * rounded up to pack size, minimum order, and lot size (in that order).
     * The suggestion is then capped so projected physical stock (including
     * inbound) does not exceed storage capacity when a capacity is set
     * (capped suggestions round down to whole packs; storage wins over
     * min/lot). Order-by anchors on the first shortage date (falling back
     * to earliest demand, then today) minus lead time. Zero capacity means
     * unlimited storage (uncapped), matching classifyStorageStatus.
     *
     * @return array{suggested_order_qty:float,suggested_order_by:?string,suggested_order_reason:string,suggested_storage_capped:bool,suggested_storage_headroom_qty:?float}
     */
    public static function suggestedOrderPlan(
        float $shortageQty,
        float $projectedAvailableQty,
        float $safetyStockQty,
        float $projectedPhysicalQty,
        float $storageCapacityQty,
        float $packSize,
        float $minimumOrderQty,
        float $orderLotSize,
        string $firstShortageDate,
        string $earliestDemandDate,
        int $leadTimeDays
    ): array {
        $bufferNeed = max(0.0, $safetyStockQty - $projectedAvailableQty);
        $rawNeed = max($shortageQty, $bufferNeed);
        $reason = 'none';
        if ($rawNeed > 0.0001) {
            $reason = $shortageQty >= $bufferNeed ? 'net_need' : 'buffer_recovery';
        }

        $suggested = $rawNeed;
        if ($suggested > 0.0001) {
            if ($packSize > 0) {
                $suggested = ceil($suggested / $packSize) * $packSize;
            }
            if ($minimumOrderQty > $suggested) {
                $suggested = $minimumOrderQty;
            }
            if ($orderLotSize > 0) {
                $suggested = ceil($suggested / $orderLotSize) * $orderLotSize;
            }
        }

        $headroom = null;
        $capped = false;
        if ($storageCapacityQty > 0) {
            $headroom = round(max(0.0, $storageCapacityQty - $projectedPhysicalQty), 2);
            if ($suggested > $headroom) {
                $capped = true;
                $suggested = $packSize > 0 ? floor($headroom / $packSize) * $packSize : $headroom;
            }
        }
        $suggested = round(max(0.0, $suggested), 2);

        $orderBy = null;
        if ($suggested > 0.0001) {
            $anchor = trim($firstShortageDate) !== '' ? trim($firstShortageDate) : trim($earliestDemandDate);
            if ($anchor !== '') {
                $dt = \DateTimeImmutable::createFromFormat('!Y-m-d', $anchor);
                if ($dt !== false) {
                    $orderBy = $dt->modify('-' . max(0, $leadTimeDays) . ' days')->format('Y-m-d');
                }
            }
            $orderBy ??= date('Y-m-d');
        }

        return [
            'suggested_order_qty' => $suggested,
            'suggested_order_by' => $orderBy,
            'suggested_order_reason' => $reason,
            'suggested_storage_capped' => $capped,
            'suggested_storage_headroom_qty' => $headroom,
        ];
    }

    public static function recommendedAction(string $status, float $netNeedQty, bool $lateIncomingRisk): string
    {
        if ($status === 'Overflow Risk' || $status === 'High') {
            return 'Delay Inbound';
        }
        if ($status === 'Critical' || $lateIncomingRisk || $netNeedQty > 0.0001) {
            return 'Buy / Plan Now';
        }
        if ($status === 'Low') {
            return 'Monitor';
        }
        return 'No Action Needed';
    }

    /**
     * @param array<string,mixed> $row
     */
    public static function remainingOrderQty(array $row): float
    {
        return max(0.0, (float)($row['planned_qty'] ?? 0) - (float)($row['received_qty'] ?? 0));
    }

    /** Confirmed open-inbound statuses only (ordered/partial/delayed); planned, received, and cancelled are not confirmed inbound. */
    public static function isConfirmedOrderStatus(string $status): bool
    {
        return in_array($status, ['ordered', 'partial', 'delayed'], true);
    }

    /** Exact normalized `delayed` status check (callers pass normalized order statuses). */
    private static function isExplicitDelayedOrderStatus(string $status): bool
    {
        return $status === 'delayed';
    }

    /** Display label for an order status; unknown statuses are capitalized as-is. */
    public static function orderStatusLabel(string $status): string
    {
        return match ($status) {
            'delayed' => 'Delayed Inbound',
            'partial' => 'Partial',
            'ordered' => 'Ordered',
            'planned' => 'Planned',
            'received' => 'Received',
            'cancelled' => 'Cancelled',
            default => ucfirst($status),
        };
    }

    /**
     * Per-order delayed-inbound explanation.
     *
     * An explicit delayed order status is the authoritative reason;
     * otherwise the material-level reason (or the default post-shortage
     * arrival explanation) is used.
     */
    public static function delayedInboundReasonForOrder(string $status, string $materialReason): string
    {
        if (self::isExplicitDelayedOrderStatus($status)) {
            return 'Open inbound is explicitly marked delayed.';
        }

        return $materialReason !== '' ? $materialReason : 'Confirmed inbound lands after the projected shortage date.';
    }

}
