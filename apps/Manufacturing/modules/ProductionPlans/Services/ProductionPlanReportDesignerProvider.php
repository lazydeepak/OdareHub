<?php

declare(strict_types=1);

namespace Plugins\ProductionPlans\Services;

require_once __DIR__ . '/ProductionPlanScheduleReportService.php';

/**
 * Responsibility: Report Designer provider for the IPM two-week production-plan schedule, exposing only admitted, non-engineering fields.
 * Layer: Plugins\ProductionPlans\Services
 * Dependencies: ProductionPlanScheduleReportService.
 * Key Side Effects: Reads production-plan rows for one admitted organization.
 */
final class ProductionPlanReportDesignerProvider
{
    public const REPORT_KEY = 'manufacturing.production_plans.next_two_weeks';

    /**
     * @return array<string,array{label:string,type:string}>
     */
    public static function fields(): array
    {
        return [
            'plan_id' => ['label' => 'Plan ID', 'type' => 'int'],
            'plan_date' => ['label' => 'Plan date', 'type' => 'date'],
            'sequence_no' => ['label' => 'Sequence', 'type' => 'int'],
            'machine_no' => ['label' => 'Machine no', 'type' => 'text'],
            'machine_name' => ['label' => 'Machine', 'type' => 'text'],
            'parts_number' => ['label' => 'Part number', 'type' => 'text'],
            'parts_name' => ['label' => 'Part name', 'type' => 'text'],
            'planned_qty' => ['label' => 'Planned qty', 'type' => 'decimal'],
            'status' => ['label' => 'Status', 'type' => 'text'],
            'approval_status' => ['label' => 'Approval', 'type' => 'text'],
        ];
    }

    /**
     * @param array<string,mixed> $context
     * @return array{ok:bool,errors:array<int,string>,fields:array<string,array{label:string,type:string}>,rows:array<int,array<string,mixed>>,meta:array<string,mixed>}
     */
    public static function provide(array $context): array
    {
        $organizationId = (int)($context['organization_id'] ?? 0);
        if ($organizationId <= 0) {
            return ['ok' => false, 'errors' => ['Organization is required.'], 'fields' => self::fields(), 'rows' => [], 'meta' => []];
        }

        $filters = is_array($context['filters'] ?? null) ? $context['filters'] : [];
        $data = ProductionPlanScheduleReportService::reportData($organizationId);
        $flat = ProductionPlanScheduleReportService::flattenGroups((array)($data['groups'] ?? []));

        $machineId = (int)($filters['machine_id'] ?? 0);
        $productId = (int)($filters['product_id'] ?? 0);
        $status = strtolower(trim((string)($filters['status'] ?? '')));
        $approval = strtolower(trim((string)($filters['approval_status'] ?? '')));

        $rows = [];
        foreach ($flat as $row) {
            if (!is_array($row)) {
                continue;
            }
            if ($machineId > 0 && (int)($row['machine_id'] ?? 0) !== $machineId) {
                continue;
            }
            if ($productId > 0 && (int)($row['product_id'] ?? 0) !== $productId) {
                continue;
            }
            if ($status !== '' && strtolower(trim((string)($row['status'] ?? ''))) !== $status) {
                continue;
            }
            if ($approval !== '' && strtolower(trim((string)($row['approval_status'] ?? ''))) !== $approval) {
                continue;
            }
            $rows[] = [
                'plan_id' => (int)($row['id'] ?? 0),
                'plan_date' => (string)($row['plan_date'] ?? ''),
                'sequence_no' => (int)($row['sequence_no'] ?? 0),
                'machine_no' => (string)($row['machine_no'] ?? ''),
                'machine_name' => (string)($row['machine_name'] ?? ''),
                'parts_number' => (string)($row['parts_number'] ?? ''),
                'parts_name' => (string)($row['parts_name'] ?? ''),
                'planned_qty' => (string)($row['planned_qty'] ?? ''),
                'status' => (string)($row['status'] ?? ''),
                'approval_status' => (string)($row['approval_status'] ?? ''),
            ];
        }

        return [
            'ok' => true,
            'errors' => [],
            'fields' => self::fields(),
            'rows' => $rows,
            'meta' => [
                'organization_id' => $organizationId,
                'window_start' => (string)($data['start_date'] ?? ''),
                'window_end' => (string)($data['end_date'] ?? ''),
                'source_rows' => (int)($data['total_rows'] ?? 0),
                'returned_rows' => count($rows),
            ],
        ];
    }
}
