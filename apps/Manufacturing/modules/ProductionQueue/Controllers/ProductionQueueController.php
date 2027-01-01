<?php

declare(strict_types=1);

namespace Plugins\ProductionQueue\Controllers;

use App\Core\Auth;
use App\Core\View;
use Apps\Catalog\Services\ProductOrganizationScope;
use Plugins\ProductionQueue\Services\ProductionQueueReportService;
use Apps\Manufacturing\Services\OrganizationSelectionInput;

require_once __DIR__ . '/../Services/ProductionQueueReportService.php';
require_once APP_ROOT . '/apps/Catalog/Services/ProductOrganizationScope.php';
require_once APP_ROOT . '/apps/Manufacturing/Services/OrganizationSelectionInput.php';

/**
 * Responsibility: Production queue surface — queue listing/report
 * rendering over ProductionQueueReportService for selected
 * organizations.
 * Layer: Plugins\ProductionQueue\Controllers
 * Dependencies: ProductionQueueReportService, Catalog
 * ProductOrganizationScope, OrganizationSelectionInput.
 * Authorization: organization selection resolves server-side;
 * queue rows are planning evidence only (no execution authority).
 * Tables: production queue reads via the report service.
 */
final class ProductionQueueController
{
    /**
     * Organization-admitted queue report (OH-MFG-QUEUE-REPORT-01).
     *
     * Admission runs before any operational retrieval. An absent, invalid
     * or non-member selection never falls back to global or legacy plans;
     * this explicitly organization-selected report excludes legacy
     * NULL-owned plans and discloses that scope. A query failure renders a
     * localized unavailable state instead of an empty queue.
     */
    public static function report(View $view, bool $fragment = false): void
    {
        $report = \Apps\Manufacturing\Services\ModuleReportRegistryService::findActiveReport('manufacturing.production_queue.overview');
        if (!is_array($report)) {
            http_response_code(404);
            echo t('common.report_unavailable');
            return;
        }

        $admission = self::resolveReportAdmission();
        $data = [
            'report' => $report,
            'fragment' => $fragment,
            'selection_state' => $admission['state'],
            'organization_id' => $admission['organization_id'],
            'eligible_organization_ids' => $admission['eligible'],
            'summary' => null,
            'by_status' => [],
            'by_machine' => [],
            'focus' => [],
            'eligible_count' => 0,
            'evidence_unavailable' => false,
        ];

        $context = $admission['context'];
        if ($context !== null) {
            try {
                $organizationId = $context->organizationId();
                $data['summary'] = ProductionQueueReportService::summary($organizationId);
                $data['by_status'] = ProductionQueueReportService::byStatus($organizationId);
                $data['by_machine'] = ProductionQueueReportService::byMachine($organizationId);
                $data['focus'] = ProductionQueueReportService::focus($organizationId);
                $data['eligible_count'] = ProductionQueueReportService::eligibleCount($organizationId);
            } catch (\Throwable) {
                $data['evidence_unavailable'] = true;
                $data['summary'] = null;
                $data['by_status'] = [];
                $data['by_machine'] = [];
                $data['focus'] = [];
                $data['eligible_count'] = 0;
            }
        }

        $view->render('ProductionQueue::report.php', $data);
    }

    /**
     * Real CSV download of the complete admitted planning window
     * (OH-MFG-QUEUE-REPORT-01), today through today + 14 days inclusive.
     * Headers are sent only after rows are retrieved, so unavailable
     * evidence can never contaminate the CSV response.
     */
    public static function export(): void
    {
        $admission = self::resolveReportAdmission();
        $context = $admission['context'];
        if ($context === null) {
            http_response_code(403);
            echo t(match ($admission['state']) {
                'invalid' => 'manufacturing.organization_selection_invalid',
                'denied' => 'production_queue.report_organization_denied',
                default => 'production_queue.report_organization_required',
            });
            return;
        }

        $organizationId = $context->organizationId();
        try {
            $rows = ProductionQueueReportService::exportRows($organizationId);
        } catch (\Throwable) {
            http_response_code(503);
            echo t('production_queue.report_evidence_unavailable');
            return;
        }

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="production-queue-report-org-' . $organizationId . '.csv"');
        $out = fopen('php://output', 'wb');
        if ($out === false) {
            return;
        }
        fputcsv($out, ProductionQueueReportService::csvHeaders(), ',', '"', '');
        foreach ($rows as $row) {
            fputcsv($out, ProductionQueueReportService::csvRow(is_array($row) ? $row : [], $organizationId), ',', '"', '');
        }
        fclose($out);
    }

    /**
     * Resolve the selected organization through the existing membership
     * authority. The submitted id is only a selection request; the admitted
     * identity comes from the resolved membership context.
     *
     * @return array{state:string,organization_id:int,context:?object,eligible:array<int,int>}
     */
    private static function resolveReportAdmission(): array
    {
        $organizationInput = OrganizationSelectionInput::parse(
            array_key_exists('organization_id', $_GET) ? $_GET['organization_id'] : null
        );
        $selectedOrganizationId = OrganizationSelectionInput::selectedId($organizationInput);
        if ($selectedOrganizationId === null) {
            return [
                'state' => OrganizationSelectionInput::isInvalid($organizationInput) ? 'invalid' : 'required',
                'organization_id' => 0,
                'context' => null,
                'eligible' => [],
            ];
        }

        $scope = ProductOrganizationScope::resolve($selectedOrganizationId);
        $eligible = array_values(array_map(
            'intval',
            (array)($scope['eligible_organization_ids'] ?? [])
        ));
        $context = $scope['context'] ?? null;
        $allowed = ($scope['allowed'] ?? false) === true
            && $context instanceof \Apps\Platform\Services\OrganizationMembershipContext
            && $context->organizationId() === $selectedOrganizationId;

        return [
            'state' => $allowed ? 'ready' : 'denied',
            'organization_id' => $selectedOrganizationId,
            'context' => $allowed ? $context : null,
            'eligible' => $eligible,
        ];
    }
}
