<?php

declare(strict_types=1);

namespace Apps\Manufacturing\Services;

use Plugins\Products\Services\Part360Service;
use Apps\Catalog\Services\ProductOrganizationScope;
use Apps\Platform\Services\OrganizationMembershipContext;

/**
 * Responsibility: Operator Part Detail contribution — shapes the
 * Part360 payload (metrics, context, materials, molds, orders,
 * activity) into the confined operator view contract.
 * Layer: Apps\Manufacturing\Services
 * Dependencies: Part360Service, Catalog ProductOrganizationScope,
 * OperatorPartsWorkspaceService authorized-part resolution.
 * Authorization: product access resolves through the authorized-
 * part seam before any aggregation; mold context requires proven
 * organization membership, otherwise visibility is explicit.
 * Key Side Effects: read-only shaping (material requirements are
 * labeled estimates from usage × open demand).
 * Tables: Part360 sources via Part360Service.
 */
final class OperatorPartDetailContributionService
{
    /**
     * @param array<string,mixed> $query
     * @param array<string,mixed>|null $user
     * @return array<string,mixed>
     */
    public static function getData(array $query = [], string $username = '', ?array $user = null): array
    {
        $defaults = self::defaults();

        try {
            $productId = OperatorPartsWorkspaceService::resolveAuthorizedPartId($query, $user);
            if ($productId <= 0) {
                $defaults['error'] = 'operator.parts.detail.not_found';
                return $defaults;
            }

            $servicePath = APP_ROOT . '/apps/Manufacturing/modules/Products/Services/Part360Service.php';
            if (!class_exists(Part360Service::class, false) && is_file($servicePath)) {
                require_once $servicePath;
            }

            if (!class_exists(Part360Service::class)) {
                throw new \RuntimeException('Part 360 service is not available.');
            }

            $organizationScopePath = APP_ROOT . '/apps/Catalog/Services/ProductOrganizationScope.php';
            if (!class_exists(ProductOrganizationScope::class, false) && is_file($organizationScopePath)) {
                require_once $organizationScopePath;
            }
            if (!class_exists(ProductOrganizationScope::class)) {
                throw new \RuntimeException('Product organization scope is not available.');
            }

            $organization = ProductOrganizationScope::resolve($query['organization_id'] ?? null);
            $moldContext = ($organization['allowed'] ?? false) === true
                && ($organization['context'] ?? null) instanceof OrganizationMembershipContext
                ? $organization['context']
                : null;
            $payload = Part360Service::buildWithScopedMolds($productId, $moldContext, false);
            if (!is_array($payload)) {
                $defaults['error'] = 'operator.parts.detail.not_found';
                return $defaults;
            }

            return self::shapePayload($payload, $username);
        } catch (\Throwable $e) {
            error_log('OperatorPartDetailContributionService::getData: ' . $e->getMessage());
            $defaults['error'] = 'operator.parts.detail.error.load';
            return $defaults;
        }
    }

    /**
     * @return array<string,mixed>
     */
    public static function defaults(): array
    {
        return [
            'product' => null,
            'state' => ['state_label' => '', 'tone' => 'info', 'stage' => ''],
            'metrics' => [],
            'context' => [],
            'actions' => [],
            'materials' => [],
            'molds' => [],
            'mold_visibility' => 'unavailable',
            'orders' => [],
            'activity' => [],
            'empty' => true,
            'error' => '',
        ];
    }

    /**
     * @param array<string,mixed> $payload
     * @return array<string,mixed>
     */
    private static function shapePayload(array $payload, string $username): array
    {
        $product = (array)($payload['product'] ?? []);
        $productId = (int)($product['id'] ?? 0);
        $partNumber = trim((string)($product['parts_number'] ?? ''));
        $demand = (array)($payload['demand_summary'] ?? []);
        $stock = (array)($payload['stock_summary'] ?? []);
        $planned = (array)($payload['planned_supply_summary'] ?? []);
        $dispatch = (array)($payload['dispatch_summary'] ?? []);
        $risk = (array)($payload['risk_summary'] ?? []);
        $workflow = (array)($payload['workflow_context'] ?? []);
        $machineAssignment = (array)($payload['machine_assignment'] ?? []);
        $activeMachine = is_array($machineAssignment['active_machine'] ?? null) ? (array)$machineAssignment['active_machine'] : [];
        $responsibility = (array)($payload['responsibility'] ?? []);
        $assignedUser = is_array($responsibility['assigned_user'] ?? null) ? (array)$responsibility['assigned_user'] : [];
        $supply = (array)($payload['supply_profile'] ?? []);

        $prefix = '/u/' . rawurlencode($username);
        $searchPart = $partNumber !== '' ? $partNumber : (string)$productId;

        return [
            'product' => [
                'id' => $productId,
                'name' => (string)($product['parts_name'] ?? ''),
                'number' => $partNumber,
                'model' => (string)($product['model'] ?? ''),
                'status' => ((int)($product['is_active'] ?? 1) === 1) ? 'active' : 'inactive',
                'qty_per_case' => (int)($product['qty_per_case'] ?? 0),
                'case_type' => (string)($product['case_type'] ?? ''),
                'case_spec' => (string)($product['case_spec'] ?? ''),
                'cases_per_pallet' => (int)($product['cases_per_pallet'] ?? 0),
            ],
            'state' => [
                'state_label' => (string)($risk['label'] ?? ''),
                'tone' => self::tone((string)($risk['state'] ?? 'healthy')),
                'stage' => (string)($workflow['stage_label'] ?? ''),
            ],
            'metrics' => [
                ['key' => 'operator.parts.detail.metric.open_demand', 'value' => self::fmt((float)($demand['open_demand_qty'] ?? 0)), 'tone' => 'info'],
                ['key' => 'operator.parts.detail.metric.shortage', 'value' => self::fmt((float)($demand['shortage_qty'] ?? 0)), 'tone' => ((float)($demand['shortage_qty'] ?? 0) > 0 ? 'danger' : 'success')],
                ['key' => 'operator.parts.detail.metric.stock', 'value' => self::fmt((float)($stock['current_balance'] ?? $product['stock_balance'] ?? 0)), 'tone' => 'info'],
                ['key' => 'operator.parts.detail.metric.planned', 'value' => self::fmt((float)($planned['active_planned_qty'] ?? $planned['planned_qty'] ?? 0)), 'tone' => 'info'],
            ],
            'context' => [
                'next_due' => (string)($demand['next_due_at'] ?? ''),
                'low_coverage_orders' => (int)($demand['low_coverage_orders'] ?? 0),
                'due_within_48h' => (int)($demand['due_within_48h'] ?? 0),
                'ready_dispatch_qty' => self::fmt((float)($dispatch['ready_qty'] ?? 0)),
                'machine' => self::machineLabel($activeMachine),
                'machine_meta' => self::machineMeta($activeMachine),
                'owner' => self::ownerLabel($assignedUser),
                'owner_meta' => (string)($assignedUser['responsibility_label'] ?? ''),
                'supply_mode' => (string)($supply['supply_mode'] ?? 'in_house'),
                'fulfillment_mode' => (string)($supply['fulfillment_mode'] ?? ''),
                'requires_assembly' => !empty($workflow['requires_assembly']),
                'requires_qc' => !empty($supply['requires_ipm_qc']),
            ],
            'actions' => [
                ['key' => 'operator.parts.detail.action.plan', 'url' => $prefix . '/production?prefill_product_id=' . rawurlencode((string)$productId), 'tone' => 'ok'],
                ['key' => 'operator.parts.detail.action.orders', 'url' => $prefix . '/orders?q=' . rawurlencode($searchPart), 'tone' => 'default'],
                ['key' => 'operator.parts.detail.action.coverage', 'url' => $prefix . '/coverage?product_id=' . rawurlencode((string)$productId), 'tone' => 'default'],
                ['key' => 'operator.parts.detail.action.dispatch', 'url' => $prefix . '/dispatch?product_id=' . rawurlencode((string)$productId), 'tone' => 'default'],
            ],
            'materials' => self::shapeMaterials((array)($payload['part_materials'] ?? []), (float)($demand['open_demand_qty'] ?? 0)),
            'molds' => self::shapeMolds((array)($payload['molds'] ?? []), (array)($payload['mold_fit_summary'] ?? [])),
            'mold_visibility' => (string)(($payload['mold_visibility'] ?? [])['state'] ?? 'unavailable'),
            'orders' => self::shapeOrders((array)($payload['order_timeline'] ?? [])),
            'activity' => self::shapeActivity((array)($payload['timeline'] ?? []), $prefix),
            'empty' => false,
            'error' => '',
        ];
    }

    private static function fmt(float $value): string
    {
        return number_format($value, 2, '.', ',');
    }

    private static function tone(string $state): string
    {
        $state = strtolower(trim($state));
        return match ($state) {
            'blocked' => 'danger',
            'under_pressure' => 'warning',
            default => 'success',
        };
    }

    /**
     * @param array<string,mixed> $machine
     */
    private static function machineLabel(array $machine): string
    {
        $machineNo = trim((string)($machine['machine_no'] ?? ''));
        $machineName = trim((string)($machine['machine_name'] ?? ''));
        return trim($machineNo . ' ' . $machineName);
    }

    /**
     * @param array<string,mixed> $machine
     */
    private static function machineMeta(array $machine): string
    {
        return trim((string)($machine['section'] ?? '') . ((trim((string)($machine['status'] ?? '')) !== '') ? ' | ' . (string)$machine['status'] : ''));
    }

    /**
     * @param array<string,mixed> $user
     */
    private static function ownerLabel(array $user): string
    {
        return trim((string)($user['display_name'] ?? $user['email'] ?? ''));
    }

    /**
     * @param array<int,array<string,mixed>> $rows
     * @return array<int,array<string,string>>
     */
    private static function shapeMaterials(array $rows, float $openDemandQty = 0.0): array
    {
        $out = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $onHand = $row['on_hand_qty'] ?? null;
            $usageQty = (float)($row['usage_qty'] ?? 0);
            $requiredQty = $usageQty > 0.0 && $openDemandQty > 0.0 ? round($usageQty * $openDemandQty, 2) : 0.0;
            $out[] = [
                'id' => (int)($row['material_id'] ?? 0),
                'name' => (string)($row['material_name_resolved'] ?? $row['material_name_snapshot'] ?? ''),
                'code' => (string)($row['material_code_resolved'] ?? $row['material_code_snapshot'] ?? ''),
                'usage' => self::fmt($usageQty),
                'unit' => (string)($row['usage_unit'] ?? $row['material_unit'] ?? ''),
                'on_hand' => $onHand === null ? '-' : self::fmt((float)$onHand),
                'required' => self::fmt($requiredQty),
                'shortfall' => $onHand !== null && $requiredQty > (float)$onHand ? self::fmt($requiredQty - (float)$onHand) : '',
            ];
            if (count($out) >= 20) {
                break;
            }
        }
        return $out;
    }

    /**
     * Org-scoped mold + machine-fit evidence (Part360 payload). Fit
     * counts/labels are technical compatibility assessments only.
     *
     * @param array<int,array<string,mixed>> $molds
     * @param array<int,array<string,mixed>> $fitSummary
     * @return array<int,array<string,mixed>>
     */
    private static function shapeMolds(array $molds, array $fitSummary): array
    {
        $fitByMoldId = [];
        foreach ($fitSummary as $fitRow) {
            if (is_array($fitRow) && (int)($fitRow['mold_id'] ?? 0) > 0) {
                $fitByMoldId[(int)$fitRow['mold_id']] = $fitRow;
            }
        }
        $out = [];
        foreach ($molds as $mold) {
            if (!is_array($mold)) {
                continue;
            }
            $moldId = (int)($mold['id'] ?? 0);
            $fit = (array)($fitByMoldId[$moldId] ?? []);
            $fitLabels = [];
            foreach ((array)($fit['top_fits'] ?? []) as $fitMachine) {
                if (!is_array($fitMachine)) {
                    continue;
                }
                $label = trim((string)($fitMachine['machine_no'] ?? '') . ' ' . (string)($fitMachine['machine_name'] ?? ''));
                if ($label !== '') {
                    $fitLabels[] = $label;
                }
            }
            $out[] = [
                'id' => $moldId,
                'code' => (string)($mold['mold_code'] ?? ''),
                'name' => (string)($mold['mold_name'] ?? ''),
                'status' => (string)($mold['status'] ?? ''),
                'cavities' => (int)($mold['cavity_count'] ?? 0),
                'fit_count' => (int)($fit['fit_count'] ?? 0),
                'review_count' => (int)($fit['review_count'] ?? 0),
                'blocked_count' => (int)($fit['blocked_count'] ?? 0),
                'fit_labels' => $fitLabels,
            ];
            if (count($out) >= 20) {
                break;
            }
        }
        return $out;
    }

    /**
     * @param array<int,array<string,mixed>> $rows
     * @return array<int,array<string,string>>
     */
    private static function shapeOrders(array $rows): array
    {
        $out = [];
        foreach ($rows as $row) {
            if (!is_array($row) || strtolower(trim((string)($row['source_type'] ?? 'daily_order'))) !== 'daily_order') {
                continue;
            }
            $out[] = [
                'date' => (string)($row['due_date'] ?? $row['required_date'] ?? $row['order_date'] ?? ''),
                'customer' => (string)($row['customer_name'] ?? ''),
                'qty' => self::fmt((float)($row['open_demand_qty'] ?? $row['qty'] ?? 0)),
                'coverage' => self::fmt((float)($row['coverage_pct'] ?? 0)) . '%',
                'status' => (string)($row['status'] ?? ''),
            ];
            if (count($out) >= 5) {
                break;
            }
        }
        return $out;
    }

    /**
     * @param array<int,array<string,mixed>> $rows
     * @return array<int,array<string,string>>
     */
    private static function shapeActivity(array $rows, string $prefix = ''): array
    {
        $out = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $activityUrl = '';
            if ($prefix !== '' && ($row['type'] ?? '') === 'Production Plan' && (int)($row['entity_id'] ?? 0) > 0) {
                $activityUrl = $prefix . '/production?production_plan_id=' . (int)$row['entity_id'];
            }
            $out[] = [
                'when' => (string)($row['when'] ?? ''),
                'type' => (string)($row['type'] ?? ''),
                'note' => (string)($row['title'] ?? ''),
                'status' => (string)($row['status'] ?? ''),
                'url' => $activityUrl,
            ];
            if (count($out) >= 5) {
                break;
            }
        }
        return $out;
    }
}
