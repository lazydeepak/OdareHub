<?php

declare(strict_types=1);

namespace Plugins\QCEntries\Services;

use App\Core\AclPolicy;
use Apps\Platform\Services\OrganizationMembershipContext;
use Plugins\Products\Services\ProductOrganizationScope;

require_once __DIR__ . '/QcReportService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/Products/Services/ProductOrganizationScope.php';
require_once APP_ROOT . '/apps/Platform/Services/OrganizationMembershipContext.php';

/**
 * Responsibility: Report Designer provider for the organization-admitted QC Entries overview, exposing inspection evidence only within existing QC authority.
 * Layer: Plugins\QCEntries\Services
 * Dependencies: QcReportService, ProductOrganizationScope, AclPolicy.
 * Key Side Effects: Reads QC inspection evidence for one admitted organization; performs no writes.
 */
final class QcReportDesignerProvider
{
    public const REPORT_KEY = 'manufacturing.qcentries.overview';

    /**
     * @return array<string,array{label:string,type:string}>
     */
    public static function fields(): array
    {
        return [
            'qc_entry_id' => ['label' => 'QC entry', 'type' => 'int'],
            'inspection_at' => ['label' => 'Inspection date', 'type' => 'datetime'],
            'parts_number' => ['label' => 'Part number', 'type' => 'text'],
            'parts_name' => ['label' => 'Part name', 'type' => 'text'],
            'qc_type' => ['label' => 'QC type', 'type' => 'text'],
            'quality_state' => ['label' => 'Quality state', 'type' => 'text'],
            'checked_qty' => ['label' => 'Checked qty', 'type' => 'decimal'],
            'pass_qty' => ['label' => 'Passed qty', 'type' => 'decimal'],
            'fail_qty' => ['label' => 'Failed qty', 'type' => 'decimal'],
            'unclassified_qty' => ['label' => 'Unclassified qty', 'type' => 'decimal'],
            'approval_status' => ['label' => 'Approval', 'type' => 'text'],
            'workflow_state' => ['label' => 'Workflow', 'type' => 'text'],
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
        if ($user === null || (int)($user['id'] ?? 0) <= 0) {
            return $error('An authenticated user is required.');
        }

        $filters = is_array($context['filters'] ?? null) ? $context['filters'] : [];
        $filterInput = $filters;
        foreach (['from', 'to'] as $dateKey) {
            if (isset($filters[$dateKey]) && !isset($filterInput[$dateKey . '_date'])) {
                $filterInput[$dateKey . '_date'] = $filters[$dateKey];
            }
        }
        try {
            $normalized = QcReportService::normalizeFilters($filterInput);
        } catch (\Throwable) {
            return $error('Invalid QC report filter.');
        }

        $membership = ProductOrganizationScope::resolve($organizationId, static fn (): array => $user);
        $membershipContext = $membership['context'] ?? null;
        if (($membership['allowed'] ?? false) !== true
            || !$membershipContext instanceof OrganizationMembershipContext
            || $membershipContext->organizationId() !== $organizationId) {
            return $error('Organization is not available.');
        }

        // QC-specific authority is required in addition to app access.
        $qcEvidenceAuthorized = false;
        try {
            $qcEvidenceAuthorized = AclPolicy::canAny(['qc_entries.leader.view'], $user);
        } catch (\Throwable) {
            $qcEvidenceAuthorized = false;
        }
        $assignmentScope = QcReportService::assignmentScopeForUser($user);
        if (!$qcEvidenceAuthorized
            || !QcReportService::qcModuleAccessible($user)
            || $assignmentScope === null) {
            return $error('QC report is not authorized.');
        }

        $dataset = QcReportService::exportDataset($membershipContext, $normalized, $assignmentScope['part_ids']);
        $rows = [];
        foreach ((array)($dataset['rows'] ?? []) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $rows[] = [
                'qc_entry_id' => (int)($row['qc_entry_id'] ?? 0),
                'inspection_at' => (string)($row['inspection_at'] ?? ''),
                'parts_number' => (string)($row['parts_number'] ?? ''),
                'parts_name' => (string)($row['parts_name'] ?? ''),
                'qc_type' => (string)($row['qc_type'] ?? ''),
                'quality_state' => (string)($row['quality_state'] ?? ''),
                'checked_qty' => $row['checked_qty'] ?? null,
                'pass_qty' => $row['pass_qty'] ?? null,
                'fail_qty' => $row['fail_qty'] ?? null,
                'unclassified_qty' => $row['unclassified_qty'] ?? null,
                'approval_status' => (string)($row['approval_status'] ?? ''),
                'workflow_state' => (string)($row['workflow_state'] ?? ''),
            ];
        }

        return [
            'ok' => true,
            'errors' => [],
            'fields' => self::fields(),
            'rows' => $rows,
            'meta' => [
                'organization_id' => $organizationId,
                'from_date' => (string)($normalized['from_date'] ?? ''),
                'to_date' => (string)($normalized['to_date'] ?? ''),
                'allowed_product_ids' => $assignmentScope['part_ids'],
                'truncated' => (bool)($dataset['truncated'] ?? false),
                'returned_rows' => count($rows),
            ],
        ];
    }
}
