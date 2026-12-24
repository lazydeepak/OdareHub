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
 * Quantity rules (no double counting):
 * - Daily-order `qty` rows are distinct orders and may be summed.
 * - `usable_stock_qty`, `coverage_pct` and `shortage_qty` on daily_orders are
 *   Product-level snapshots repeated on every row: the observed value is their
 *   maximum, never a sum.
 * - Planned quantities are supply intentions; posted actuals are distinct
 *   evidence and are never added to demand or to plans.
 * - Part demand (mfg_part_demands) is one row per Product/date/type; the
 *   effective quantity is approved ?? adjusted ?? system.
 * - Missing evidence is reported as unavailable/none, never silently zero.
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
            return self::outcome('unavailable', 'assignment_scope_unavailable');
        }
        if ($scope['denied']) {
            return self::outcome('available', '', $from, $to);
        }

        $memberships = ProductionPlanRecordAdmissionService::eligibleMembershipsForCurrentUser();
        $memberOrganizationIds = $memberships['state'] === 'ok' ? $memberships['ids'] : [];
        if ($memberOrganizationIds === []) {
            return self::outcome('available', '', $from, $to);
        }

        [$partSql, $partParams] = self::scopeFilter('p', 'id', $scope['part_ids']);
        $organizationPlaceholders = implode(',', array_fill(0, count($memberOrganizationIds), '?'));

        $complete = true;
        $scanned = 0;
        try {
            $products = DB::fetchAll(
                "SELECT p.id, p.parts_name, p.parts_number, p.organization_id
                 FROM products p
                 WHERE {$partSql} AND p.is_active = 1
                   AND p.organization_id IN ({$organizationPlaceholders})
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
                    'stock_observation' => ['state' => 'unavailable', 'reason' => 'no_stock_observation', 'value' => null, 'unit' => 'pcs', 'source' => 'daily_orders', 'observed_at' => null],
                    'shortage_observation' => ['state' => 'unavailable', 'reason' => 'no_shortage_observation', 'value' => null, 'unit' => 'pcs', 'source' => 'daily_orders', 'observed_at' => null],
                    'part_demand' => ['production' => self::emptyComponent('mfg_part_demands'), 'assembly' => self::emptyComponent('mfg_part_demands'), 'qc' => self::emptyComponent('mfg_part_demands')],
                    'planned_supply_intention' => self::emptyComponent('production_plans'),
                    'posted_actual' => self::emptyComponent('production_entries'),
                    'urgency' => ['state' => 'unavailable', 'reason' => 'no_open_order', 'earliest_required_date' => null],
                ];
            }
            if ($productIds === []) {
                return self::outcome('available', '', $from, $to, $productsById, $complete, $scanned);
            }
            $productPlaceholders = implode(',', array_fill(0, count($productIds), '?'));

            // Customer orders: distinct rows may be summed; snapshot columns
            // (stock/coverage/shortage) take the observed maximum instead.
            $orderRows = DB::fetchAll(
                "SELECT d.product_id, d.qty, d.required_date, d.usable_stock_qty,
                        d.coverage_pct, d.shortage_qty, d.coverage_last_recalculated_at, d.status
                 FROM daily_orders d
                 INNER JOIN products p ON p.id = d.product_id
                 WHERE d.product_id IN ({$productPlaceholders})
                   AND p.organization_id IN ({$organizationPlaceholders})
                 ORDER BY d.required_date ASC, d.id ASC
                 LIMIT " . ($scanLimit + 1),
                array_merge($productIds, $memberOrganizationIds)
            );
            if (count($orderRows) > $scanLimit) {
                $complete = false;
                $orderRows = array_slice($orderRows, 0, $scanLimit);
            }
            $scanned += count($orderRows);
            foreach ($orderRows as $orderRow) {
                $productId = (int)$orderRow['product_id'];
                if (!isset($productsById[$productId])) {
                    continue;
                }
                $status = strtolower(trim((string)($orderRow['status'] ?? '')));
                $closed = in_array($status, ['closed', 'completed', 'cancelled', 'canceled'], true);
                self::observeStock($productsById[$productId], $orderRow);
                if ($closed) {
                    continue;
                }
                $component = &$productsById[$productId]['open_order_demand'];
                $component['state'] = 'recorded';
                $component['value'] = self::decimalAdd((string)$component['value'], (string)($orderRow['qty'] ?? '0'));
                $component['record_count']++;
                $requiredDate = trim((string)($orderRow['required_date'] ?? ''));
                if ($requiredDate !== '' && self::validDate($requiredDate) !== null) {
                    $current = $productsById[$productId]['urgency']['earliest_required_date'];
                    if ($current === null || $requiredDate < $current) {
                        $productsById[$productId]['urgency']['earliest_required_date'] = $requiredDate;
                    }
                }
                unset($component);
            }

            // Part demand: one authoritative row per Product/date/type.
            $demandRows = DB::fetchAll(
                "SELECT md.product_id, md.demand_type, md.system_qty, md.adjusted_qty, md.approved_qty, md.status
                 FROM mfg_part_demands md
                 INNER JOIN products p ON p.id = md.product_id
                 WHERE md.product_id IN ({$productPlaceholders})
                   AND p.organization_id IN ({$organizationPlaceholders})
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
                $component['value'] = self::decimalAdd((string)$component['value'], (string)($effective ?? '0'));
                $component['record_count']++;
                unset($component);
            }

            // Planned supply intention (never demand, never actuals).
            $planRows = DB::fetchAll(
                "SELECT pp.product_id, pp.planned_qty
                 FROM production_plans pp
                 WHERE pp.product_id IN ({$productPlaceholders})
                   AND pp.organization_id IN ({$organizationPlaceholders})
                   AND pp.plan_date BETWEEN ? AND ?
                   AND LOWER(COALESCE(pp.status,'')) NOT IN ('cancelled','canceled')
                 LIMIT " . ($scanLimit + 1),
                array_merge($productIds, $memberOrganizationIds, [$from, $to])
            );
            if (count($planRows) > $scanLimit) {
                $complete = false;
                $planRows = array_slice($planRows, 0, $scanLimit);
            }
            $scanned += count($planRows);
            foreach ($planRows as $planRow) {
                $productId = (int)$planRow['product_id'];
                if (!isset($productsById[$productId])) {
                    continue;
                }
                $component = &$productsById[$productId]['planned_supply_intention'];
                $component['state'] = 'recorded';
                $component['value'] = self::decimalAdd((string)$component['value'], (string)($planRow['planned_qty'] ?? '0'));
                $component['record_count']++;
                unset($component);
            }

            // Posted actuals (distinct evidence; never added to plans).
            $entryRows = DB::fetchAll(
                "SELECT pe.product_id, pe.good_qty
                 FROM production_entries pe
                 WHERE pe.product_id IN ({$productPlaceholders})
                   AND pe.organization_id IN ({$organizationPlaceholders})
                   AND pe.production_date BETWEEN ? AND ?
                   AND pe.status = 'Posted'
                 LIMIT " . ($scanLimit + 1),
                array_merge($productIds, $memberOrganizationIds, [$from, $to])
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
                $component['value'] = self::decimalAdd((string)$component['value'], (string)($entryRow['good_qty'] ?? '0'));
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
                    'state' => $earliest < $today ? 'overdue' : ($earliest === $today ? 'due_today' : 'future'),
                    'reason' => 'descriptive_due_date_comparison',
                    'earliest_required_date' => $earliest,
                ];
            }
        }
        unset($product);

        $rows = array_values(array_slice($productsById, 0, $limit));
        if (count($productsById) > $limit) {
            $complete = false;
        }

        return self::outcome('available', $complete ? '' : 'scan_limit_reached', $from, $to, $rows, $complete, $scanned);
    }

    /** @param array<string,mixed> $product */
    private static function observeStock(array &$product, array $orderRow): void
    {
        $observedAt = trim((string)($orderRow['coverage_last_recalculated_at'] ?? ''));
        $stock = $orderRow['usable_stock_qty'] ?? null;
        if ($stock !== null && is_numeric((string)$stock)) {
            $current = $product['stock_observation']['value'];
            if ($current === null || (float)$stock > (float)$current) {
                $product['stock_observation'] = [
                    'state' => 'recorded',
                    'reason' => 'daily_order_snapshot_maximum',
                    'value' => self::decimalText((string)$stock),
                    'unit' => 'pcs',
                    'source' => 'daily_orders',
                    'observed_at' => $observedAt === '' ? null : $observedAt,
                ];
            }
        }
        $shortage = $orderRow['shortage_qty'] ?? null;
        if ($shortage !== null && is_numeric((string)$shortage)) {
            $current = $product['shortage_observation']['value'];
            if ($current === null || (float)$shortage > (float)$current) {
                $product['shortage_observation'] = [
                    'state' => 'recorded',
                    'reason' => 'daily_order_snapshot_maximum',
                    'value' => self::decimalText((string)$shortage),
                    'unit' => 'pcs',
                    'source' => 'daily_orders',
                    'observed_at' => $observedAt === '' ? null : $observedAt,
                ];
            }
        }
    }

    /** @return array<string,mixed> */
    private static function emptyComponent(string $source): array
    {
        return ['state' => 'none', 'reason' => 'no_rows_in_window', 'value' => '0.00', 'unit' => 'pcs', 'source' => $source, 'record_count' => 0];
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
