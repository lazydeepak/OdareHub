<?php

declare(strict_types=1);

namespace Plugins\ProductionEntries\Services;

use Plugins\Products\Services\ProductOrganizationScope;

require_once __DIR__ . '/ProductionEntryMonitoringService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/Products/Services/ProductOrganizationScope.php';
require_once APP_ROOT . '/apps/Platform/Services/OrganizationMembershipContext.php';

/**
 * Responsibility: Report Designer provider for the organization-admitted Production Entries overview, exposing production actuals without engineering identity fields.
 * Layer: Plugins\ProductionEntries\Services
 * Dependencies: ProductionEntryMonitoringService, ProductOrganizationScope.
 * Key Side Effects: Reads production-plan and production-entry evidence for one admitted organization.
 */
final class ProductionEntryReportDesignerProvider
{
    public const REPORT_KEY = 'manufacturing.production_entries.overview';

    private const MAX_PERIOD_DAYS = 366;

    /**
     * @return array<string,array{label:string,type:string}>
     */
    public static function fields(): array
    {
        return [
            'production_plan_id' => ['label' => 'Production plan ID', 'type' => 'int'],
            'plan_date' => ['label' => 'Plan date', 'type' => 'date'],
            'planned_qty' => ['label' => 'Planned qty', 'type' => 'decimal'],
            'status' => ['label' => 'Plan status', 'type' => 'text'],
            'machine_id' => ['label' => 'Machine reference', 'type' => 'int'],
            'product_id' => ['label' => 'Product reference', 'type' => 'int'],
            'parts_number' => ['label' => 'Part number', 'type' => 'text'],
            'parts_name' => ['label' => 'Part name', 'type' => 'text'],
            'posted_good_qty' => ['label' => 'Posted good qty', 'type' => 'decimal'],
            'posted_rejected_qty' => ['label' => 'Posted rejected qty', 'type' => 'decimal'],
            'posted_entry_count' => ['label' => 'Posted entries', 'type' => 'int'],
            'incomplete_entry_count' => ['label' => 'Incomplete entries', 'type' => 'int'],
        ];
    }

    /**
     * @param array<string,mixed> $context
     * @return array{ok:bool,errors:array<int,string>,fields:array<string,array{label:string,type:string}>,rows:array<int,array<string,mixed>>,meta:array<string,mixed>}
     */
    public static function provide(array $context): array
    {
        $error = static fn (string $message): array => [
            'ok' => false,
            'errors' => [$message],
            'fields' => self::fields(),
            'rows' => [],
            'meta' => [],
        ];

        $organizationId = (int)($context['organization_id'] ?? 0);
        if ($organizationId <= 0) {
            return $error('Organization is required.');
        }
        $user = is_array($context['user'] ?? null) ? $context['user'] : null;
        $filters = is_array($context['filters'] ?? null) ? $context['filters'] : [];

        $from = trim((string)($filters['from'] ?? $filters['from_date'] ?? date('Y-m-d', strtotime('-14 days'))));
        $to = trim((string)($filters['to'] ?? $filters['to_date'] ?? date('Y-m-d')));
        try {
            [$from, $to] = self::normalizePeriod($from, $to);
        } catch (\InvalidArgumentException) {
            return $error('Invalid production date filter.');
        }

        if ($user === null || (int)($user['id'] ?? 0) <= 0) {
            return $error('An authenticated user is required.');
        }
        $membership = ProductOrganizationScope::resolve($organizationId, static fn (): array => $user);
        $membershipContext = $membership['context'] ?? null;
        if (($membership['allowed'] ?? false) !== true
            || !$membershipContext instanceof \Apps\Platform\Services\OrganizationMembershipContext
            || $membershipContext->organizationId() !== $organizationId) {
            return $error('Organization is not available.');
        }

        $targets = ProductionEntryMonitoringService::targets($membershipContext, $from, $to);
        $machineId = (int)($filters['machine_id'] ?? 0);
        $productId = (int)($filters['product_id'] ?? 0);
        $status = strtolower(trim((string)($filters['status'] ?? '')));

        $rows = [];
        foreach ($targets as $row) {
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
            $rows[] = [
                'production_plan_id' => (int)($row['production_plan_id'] ?? 0),
                'plan_date' => (string)($row['plan_date'] ?? ''),
                'planned_qty' => $row['planned_qty'] ?? null,
                'status' => (string)($row['status'] ?? ''),
                'machine_id' => (int)($row['machine_id'] ?? 0),
                'product_id' => (int)($row['product_id'] ?? 0),
                'parts_number' => (string)($row['parts_number'] ?? ''),
                'parts_name' => (string)($row['parts_name'] ?? ''),
                'posted_good_qty' => $row['posted_good_qty'] ?? null,
                'posted_rejected_qty' => $row['posted_rejected_qty'] ?? null,
                'posted_entry_count' => (int)($row['posted_entry_count'] ?? 0),
                'incomplete_entry_count' => (int)($row['incomplete_entry_count'] ?? 0),
            ];
        }

        return [
            'ok' => true,
            'errors' => [],
            'fields' => self::fields(),
            'rows' => $rows,
            'meta' => [
                'organization_id' => $organizationId,
                'from_date' => $from,
                'to_date' => $to,
                'source_rows' => count($targets),
                'returned_rows' => count($rows),
            ],
        ];
    }

    /**
     * @return array{0:string,1:string}
     */
    private static function normalizePeriod(string $from, string $to): array
    {
        $fromDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $from);
        $toDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $to);
        if ($fromDate === false
            || $toDate === false
            || $fromDate->format('Y-m-d') !== $from
            || $toDate->format('Y-m-d') !== $to
            || $fromDate > $toDate) {
            throw new \InvalidArgumentException('invalid_period');
        }
        if ((int)$fromDate->diff($toDate)->days + 1 > self::MAX_PERIOD_DAYS) {
            throw new \InvalidArgumentException('period_too_large');
        }

        return [$from, $to];
    }
}
