<?php

declare(strict_types=1);

namespace Plugins\QCEntries\Controllers;

use App\Core\AuditLogService;
use App\Core\Auth;
use App\Core\DB;
use App\Core\EntityContext;
use App\Core\HandoffEngine;
use App\Core\PdfService;
use App\Core\View;
use Plugins\Base\Services\HandoffTrackingService;
use Plugins\QCEntries\QCEntryService;
use Plugins\QCEntries\Services\QcEntryRecordingService;
use Plugins\QCEntries\Services\QcLeaderDashboardService;
use Plugins\QCEntries\Services\QcTraceabilityService;
use Plugins\Coverage\Services\CoverageService;
use Plugins\Workflow\Services\WorkflowGovernance;
use Plugins\Workflow\Services\WorkflowPolicy;
use Plugins\Workflow\Services\WorkflowTransitionEngine;

require_once APP_ROOT . '/plugins/Base/Services/HandoffTrackingService.php';
require_once __DIR__ . '/../Services/QcLeaderDashboardService.php';
require_once __DIR__ . '/../Services/QcTraceabilityService.php';
require_once __DIR__ . '/../Services/QcEntryRecordingService.php';
require_once __DIR__ . '/../QCEntryService.php';
require_once APP_ROOT . '/apps/Catalog/Services/ProductOrganizationScope.php';
require_once APP_ROOT . '/apps/Manufacturing/Services/OrganizationSelectionInput.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/QCEntries/Services/QcReportService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/QCEntries/Services/QcReportPdfService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/QCEntries/Services/QcSubmissionTokenService.php';

use Apps\Manufacturing\Services\OrganizationSelectionInput;
use Plugins\QCEntries\Services\QcReportPdfService;
use Plugins\QCEntries\Services\QcSubmissionTokenService;
use Plugins\QCEntries\Services\QcReportService;

/**
 * Responsibility: Administrative QC surface — reports/PDF/export,
 * leader dashboard, CRUD, and draft creation over the QC owning
 * services.
 * Layer: Plugins\QCEntries\Controllers
 * Dependencies: QCEntryService, QcEntryRecordingService,
 * QcLeaderDashboardService, QcTraceabilityService, Catalog
 * ProductOrganizationScope, HandoffTrackingService.
 * Authorization: admin ACL per action; organization admission is
 * recomputed server-side (admin scope decision) and never trusted
 * from input. Recorded pass quantity is evidence, not approval.
 * Tables: qc_entries/qc_plans via owning services only.
 */
final class QCEntriesController
{
    /**
     * Organization-admitted exact-linked QC operational report
     * (OH-MFG-QC-REPORT-01). Admission always runs before retrieval; an
     * absent, invalid, or non-member selection never falls back to
     * global records. Retrieval failures render an explicit unavailable
     * state instead of misleading zeroes.
     */
    public static function report(View $view): void
    {
        $data = self::buildReportPayload();
        if ($data === null) {
            return;
        }

        $view->render('QCEntries::report.php', $data);
    }

    /**
     * Printable HTML report over the same admitted dataset and normalized
     * filters as the report screen (OH-MFG-QC-REPORT-PRINT-01). It adds no
     * weaker admission path: denied scope, invalid filters and unavailable
     * evidence render as explicit notices with no dataset.
     */
    public static function printReport(View $view): void
    {
        $data = self::buildReportPayload();
        if ($data === null) {
            return;
        }

        $view->render('QCEntries::print.php', $data);
    }

    /**
     * Bounded PDF download over the same admitted payload
     * (OH-MFG-QC-REPORT-PDF-01). Refuses more than MAX_ROWS and any text
     * the configured PDF font cannot render, always offering Print/CSV.
     */
    public static function printPdf(View $view): void
    {
        $data = self::buildReportPayload();
        if ($data === null) {
            return;
        }

        $state = (string)($data['selection_state'] ?? 'required');
        if ($state !== 'ready' || !is_array($data['summary'] ?? null)) {
            http_response_code(match ($state) {
                'invalid' => 400,
                'denied', 'required' => 403,
                default => 503,
            });
            echo t(match ($state) {
                'invalid' => 'manufacturing.organization_selection_invalid',
                'denied' => 'q_c_entries.report_organization_denied',
                'required' => 'q_c_entries.report_organization_required',
                default => 'q_c_entries.report_evidence_unavailable',
            });
            return;
        }
        if (!empty($data['filter_invalid'])) {
            http_response_code(400);
            echo t('q_c_entries.report_filter_invalid');
            return;
        }
        if (!empty($data['evidence_unavailable'])) {
            http_response_code(503);
            echo t('q_c_entries.report_evidence_unavailable');
            return;
        }

        $rows = is_array($data['rows'] ?? null) ? $data['rows'] : [];
        if (QcReportPdfService::exceedsRowLimit(count($rows))) {
            http_response_code(413);
            $view->render('QCEntries::pdf-refused.php', $data + [
                'reason' => 'rows',
                'row_count' => count($rows),
                'row_limit' => QcReportPdfService::MAX_ROWS,
            ]);
            return;
        }

        $pdf = new PdfService();
        if (!$pdf->isReady()) {
            self::renderPdfRefusal($view, $data, 'unavailable');
            return;
        }

        ob_start();
        $view->renderRaw('QCEntries::pdf.php', $data);
        $html = (string)ob_get_clean();

        try {
            $unsupported = QcReportPdfService::unsupportedHtmlCharacters($html);
        } catch (\Throwable) {
            self::renderPdfRefusal($view, $data, 'unavailable');
            return;
        }
        if ($unsupported !== []) {
            self::renderPdfRefusal($view, $data, 'glyphs', ['unsupported_chars' => $unsupported]);
            return;
        }

        try {
            $binary = $pdf->outputFromHtml($html, ['paper' => 'A4', 'orientation' => 'portrait']);
        } catch (\Throwable) {
            self::renderPdfRefusal($view, $data, 'unavailable');
            return;
        }

        $organizationId = (int)($data['organization_id'] ?? 0);
        $filters = is_array($data['filters'] ?? null) ? $data['filters'] : [];
        $filename = 'qc-inspection-report-org-' . $organizationId
            . '-' . (string)($filters['from_date'] ?? '')
            . '_to_' . (string)($filters['to_date'] ?? '') . '.pdf';
        $pdf->stream($binary, $filename, true);
    }

    /**
     * @param array<string,mixed> $data
     * @param array<string,mixed> $extra
     */
    private static function renderPdfRefusal(View $view, array $data, string $reason, array $extra = []): void
    {
        http_response_code($reason === 'glyphs' ? 422 : 503);
        $view->render('QCEntries::pdf-refused.php', $data + $extra + [
            'reason' => $reason,
            'row_limit' => QcReportPdfService::MAX_ROWS,
        ]);
    }

    /**
     * Shared report payload for the screen and print consumers. Admission
     * always runs before retrieval; every consumer receives the same
     * normalized filters and assignment-scoped dataset.
     *
     * @return array<string,mixed>|null
     */
    private static function buildReportPayload(): ?array
    {
        $report = \Apps\Manufacturing\Services\ModuleReportRegistryService::findActiveReport('manufacturing.qcentries.overview');
        if (!is_array($report)) {
            http_response_code(404);
            echo t('common.report_unavailable');
            return null;
        }

        $admission = self::resolveReportAdmission();
        $data = [
            'report' => $report,
            'selection_state' => $admission['state'],
            'organization_id' => $admission['organization_id'],
            'eligible_organization_ids' => $admission['eligible'],
            'organization_labels' => $admission['labels'],
            'filters' => null,
            'filter_invalid' => false,
            'summary' => null,
            'by_type' => [],
            'by_quality_state' => [],
            'recent' => [],
            'rows' => [],
            'evidence_unavailable' => false,
            'export_truncated' => false,
        ];

        $context = $admission['context'];
        if ($context !== null) {
            try {
                $filters = QcReportService::normalizeFilters($_GET);
                $data['filters'] = $filters;
                $dataset = QcReportService::exportDataset($context, $filters, $admission['allowed_product_ids']);
                $data['export_truncated'] = $dataset['truncated'];
                $data['summary'] = QcReportService::summarizeRows($dataset['rows']);
                $data['by_type'] = $data['summary']['by_type'];
                $data['by_quality_state'] = $data['summary']['by_quality_state'];
                $data['recent'] = array_slice($dataset['rows'], 0, QcReportService::PREVIEW_LIMIT);
                $data['rows'] = $dataset['rows'];
            } catch (\InvalidArgumentException) {
                $data['filter_invalid'] = true;
            } catch (\Throwable) {
                $data['evidence_unavailable'] = true;
                $data['summary'] = null;
                $data['by_type'] = [];
                $data['by_quality_state'] = [];
                $data['recent'] = [];
                $data['rows'] = [];
            }
        }

        return $data;
    }

    /**
     * Real CSV download over the same admitted dataset as the report
     * (OH-MFG-QC-REPORT-01). Headers are sent only after rows arrive,
     * so unavailable evidence can never masquerade as a CSV response.
     */
    public static function export(): void
    {
        $admission = self::resolveReportAdmission();
        $context = $admission['context'];
        if ($context === null) {
            http_response_code(403);
            echo t(match ($admission['state']) {
                'invalid' => 'manufacturing.organization_selection_invalid',
                'denied' => 'q_c_entries.report_organization_denied',
                default => 'q_c_entries.report_organization_required',
            });
            return;
        }

        try {
            $filters = QcReportService::normalizeFilters($_GET);
        } catch (\Throwable) {
            http_response_code(400);
            echo t('q_c_entries.report_filter_invalid');
            return;
        }

        $organizationId = $context->organizationId();
        try {
            $dataset = QcReportService::exportDataset($context, $filters, $admission['allowed_product_ids']);
        } catch (\Throwable) {
            http_response_code(503);
            echo t('q_c_entries.report_evidence_unavailable');
            return;
        }

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="qc-inspection-report-org-' . $organizationId . '-' . $filters['from_date'] . '_to_' . $filters['to_date'] . '.csv"');
        if ($dataset['truncated']) {
            header('X-Report-Truncated: 1');
        }
        $out = fopen('php://output', 'wb');
        if ($out === false) {
            return;
        }
        fputcsv($out, QcReportService::csvHeaders(), ',', '"', '');
        foreach ($dataset['rows'] as $row) {
            fputcsv($out, QcReportService::csvRow(is_array($row) ? $row : [], $organizationId), ',', '"', '');
        }
        fclose($out);
    }

    /**
     * Resolve report admission through the existing membership authority
     * plus the independent QC evidence-read permission. The submitted
     * organization id is only a selection request; the admitted identity
     * comes from the resolved membership context.
     *
     * @return array{state:string,organization_id:int,context:?object,eligible:array<int,int>,labels:array<int,string>}
     */
    private static function resolveReportAdmission(): array
    {
        $organizationInput = OrganizationSelectionInput::parse(
            array_key_exists('organization_id', $_GET) ? $_GET['organization_id'] : null
        );
        $selectedOrganizationId = OrganizationSelectionInput::selectedId($organizationInput);
        if ($selectedOrganizationId === null) {
            if (OrganizationSelectionInput::isInvalid($organizationInput)) {
                return [
                    'state' => 'invalid',
                    'organization_id' => 0,
                    'context' => null,
                    'eligible' => [],
                    'labels' => [],
                    'allowed_product_ids' => [],
                ];
            }
            // Absent selection: enumerate eligible organizations through
            // the existing membership contract. A single eligible
            // organization is auto-admitted (membership still proven
            // below); multiple choices are presented for selection;
            // malformed/unavailable enumeration fails closed.
            $enumeration = QcReportService::eligibleMembershipsForCurrentUser();
            $decision = QcReportService::absentSelectionDecision($enumeration['state'], $enumeration['ids']);
            if ($decision['action'] !== 'auto') {
                $eligibleIds = $decision['action'] === 'required' ? $enumeration['ids'] : [];

                return [
                    'state' => $decision['action'] === 'denied' ? 'denied' : 'required',
                    'organization_id' => 0,
                    'context' => null,
                    'eligible' => $eligibleIds,
                    'labels' => self::organizationLabels($eligibleIds),
                    'allowed_product_ids' => [],
                ];
            }
            $selectedOrganizationId = $decision['organization_id'];
        }

        $scope = \Apps\Catalog\Services\ProductOrganizationScope::resolve($selectedOrganizationId);
        $eligible = array_values(array_map(
            'intval',
            (array)($scope['eligible_organization_ids'] ?? [])
        ));
        $context = $scope['context'] ?? null;
        $qcEvidenceAuthorized = false;
        try {
            $qcEvidenceAuthorized = \App\Core\AclPolicy::canAny(['qc_entries.leader.view'], Auth::user());
        } catch (\Throwable) {
            $qcEvidenceAuthorized = false;
        }
        $currentUser = Auth::user();
        $assignmentScope = is_array($currentUser) ? QcReportService::assignmentScopeForUser($currentUser) : null;
        $allowed = ($scope['allowed'] ?? false) === true
            && $context instanceof \Apps\Platform\Services\OrganizationMembershipContext
            && $context->organizationId() === $selectedOrganizationId
            && $qcEvidenceAuthorized
            && QcReportService::qcModuleAccessible(is_array($currentUser) ? $currentUser : null)
            && $assignmentScope !== null;

        return [
            'state' => $allowed ? 'ready' : 'denied',
            'organization_id' => $selectedOrganizationId,
            'context' => $allowed ? $context : null,
            'eligible' => $eligible,
            'labels' => self::organizationLabels($eligible),
            'allowed_product_ids' => $allowed ? $assignmentScope['part_ids'] : [],
        ];
    }

    /**
     * Readable organization labels for eligible ids where the admitted
     * metadata supports them; opaque ids remain the fallback.
     *
     * @param array<int,int> $eligibleIds
     * @return array<int,string>
     */
    private static function organizationLabels(array $eligibleIds): array
    {
        if ($eligibleIds === []) {
            return [];
        }
        try {
            $placeholders = implode(',', array_fill(0, count($eligibleIds), '?'));
            $rows = DB::fetchAll(
                'SELECT id, company_name FROM org_companies WHERE id IN (' . $placeholders . ')',
                $eligibleIds
            ) ?: [];
        } catch (\Throwable) {
            return [];
        }
        $labels = [];
        foreach ($rows as $row) {
            $name = trim((string)($row['company_name'] ?? ''));
            if ($name !== '') {
                $labels[(int)($row['id'] ?? 0)] = $name;
            }
        }

        return $labels;
    }

    public static function leaderDashboard(View $view, ?array $currentUser = null): void
    {
        WorkflowGovernance::ensureSchema();

        $payload = QcLeaderDashboardService::build($_GET, $currentUser);
        $view->render('QCEntries::leader.php', [
            'pageTitle' => 'QC Workspace',
            'dashboard' => $payload,
        ]);
    }

    public static function index(View $view): void
    {
        WorkflowGovernance::ensureSchema();
        AuditLogService::ensureSchema();

        $status = trim((string)($_GET['status'] ?? ''));
        $qcType = trim((string)($_GET['qc_type'] ?? ''));
        $productId = filter_var($_GET['product_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $productId = $productId === false ? 0 : (int)$productId;

        $sql = "SELECT q.*, p.parts_name, p.parts_number
                FROM qc_entries q
                INNER JOIN products p ON p.id = q.product_id
                WHERE 1=1";
        $params = [];

        if ($status !== '') {
            $sql .= ' AND q.status = ?';
            $params[] = $status;
        }
        if ($qcType !== '') {
            $sql .= ' AND q.qc_type = ?';
            $params[] = $qcType;
        }
        if ($productId > 0) {
            $sql .= ' AND q.product_id = ?';
            $params[] = $productId;
        }

        $sql .= ' ORDER BY q.id DESC LIMIT 350';

        $rows = DB::fetchAll($sql, $params);
        $auditSummary = AuditLogService::latestByEntityIds(WorkflowPolicy::MODULE_QC_ENTRY, array_map(static fn (array $row): int => (int)($row['id'] ?? 0), $rows));

        $view->render('QCEntries::index.php', [
            'pageTitle' => 'QC Entries',
            'rows' => $rows,
            'audit_summary' => $auditSummary,
            'status' => $status,
            'qc_type' => $qcType,
            'product_id' => $productId,
            'flash' => self::pullFlash('ok'),
            'error' => self::pullFlash('err'),
        ]);
    }

    public static function addForm(View $view): void
    {
        WorkflowGovernance::ensureSchema();

        // OH-MFG-QC-EXACT-RECORDING-01: explicit entry navigation establishes
        // context through the pure resolver (stale rejected input for a
        // different entry can never override it).
        $formContext = QcTraceabilityService::resolveFormContext(
            is_array($_SESSION['qc_entries_old'] ?? null) ? $_SESSION['qc_entries_old'] : [],
            $_GET
        );
        $old = $formContext['old'];
        $explicitEntryInvalid = $formContext['explicit_entry_invalid'];
        $explicitOrganizationInvalid = $formContext['explicit_organization_invalid'] ?? false;
        if ((int)($old['product_id'] ?? 0) <= 0 && (int)($_GET['product_id'] ?? 0) > 0) {
            $old['product_id'] = (int)$_GET['product_id'];
        }
        if ((int)($old['qc_plan_id'] ?? 0) <= 0 && (int)($_GET['qc_plan_id'] ?? 0) > 0) {
            $old['qc_plan_id'] = (int)$_GET['qc_plan_id'];
        }
        if ((int)($old['daily_order_id'] ?? 0) <= 0 && (int)($_GET['daily_order_id'] ?? 0) > 0) {
            $old['daily_order_id'] = (int)$_GET['daily_order_id'];
        }
        if ((int)($old['production_plan_id'] ?? 0) <= 0 && (int)($_GET['production_plan_id'] ?? 0) > 0) {
            $old['production_plan_id'] = (int)$_GET['production_plan_id'];
        }
        if ((int)($old['production_entry_id'] ?? 0) <= 0 && (int)($_GET['production_entry_id'] ?? 0) > 0) {
            $old['production_entry_id'] = (int)$_GET['production_entry_id'];
        }
        if ((int)($old['organization_id'] ?? 0) <= 0 && (int)($_GET['organization_id'] ?? 0) > 0) {
            $old['organization_id'] = (int)$_GET['organization_id'];
        }

        // Admitted linked context: organization and Product derive from the
        // persisted execution chain; any failure renders no usable form.
        $linkedContextFailed = $explicitEntryInvalid
            || ($explicitOrganizationInvalid && (int)($old['production_entry_id'] ?? 0) > 0);
        $linkedEntry = null;
        $intendedEntryId = (int)($old['production_entry_id'] ?? 0);
        if ($intendedEntryId > 0 && !$linkedContextFailed) {
            try {
                $organizationId = 0;
                try {
                    $organizationId = QcTraceabilityService::optionalPositiveId($old['organization_id'] ?? null);
                } catch (\Throwable) {
                    $organizationId = 0;
                }
                $entryRow = null;
                if ($organizationId <= 0) {
                    $entryRow = DB::fetchOne(
                        'SELECT organization_id, product_id FROM production_entries WHERE id=? LIMIT 1',
                        [$intendedEntryId]
                    ) ?: [];
                    try {
                        $organizationId = QcTraceabilityService::optionalPositiveId($entryRow['organization_id'] ?? null);
                    } catch (\Throwable) {
                        $organizationId = 0;
                    }
                    if ($organizationId > 0 && (int)($old['product_id'] ?? 0) <= 0) {
                        $old['product_id'] = (int)($entryRow['product_id'] ?? 0);
                    }
                }
                if ($organizationId <= 0) {
                    throw new \RuntimeException('An authorized organization context is required for IPM-linked QC evidence.');
                }
                $scope = \Apps\Catalog\Services\ProductOrganizationScope::resolve($organizationId);
                $context = $scope['context'] ?? null;
                if (($scope['allowed'] ?? false) !== true
                    || !$context instanceof \Apps\Platform\Services\OrganizationMembershipContext
                    || $context->organizationId() !== $organizationId) {
                    throw new \RuntimeException('An authorized organization context is required for IPM-linked QC evidence.');
                }
                $linkedEntry = QcTraceabilityService::admitProductionEntry(
                    $context,
                    $intendedEntryId,
                    (int)($old['product_id'] ?? 0),
                    (int)($old['production_plan_id'] ?? 0)
                );
                // Contradictory explicit Product/Plan parameters are rejected,
                // never silently replaced by the admitted chain values.
                foreach (['product_id' => $linkedEntry['product_id'], 'production_plan_id' => $linkedEntry['production_plan_id']] as $field => $admittedId) {
                    if (array_key_exists($field, $_GET)) {
                        $rawField = $_GET[$field];
                        try {
                            $parsedField = ($rawField === '' || $rawField === '0' || $rawField === 0)
                                ? 0
                                : QcTraceabilityService::optionalPositiveId($rawField);
                        } catch (\Throwable) {
                            $parsedField = -1;
                        }
                        if ($parsedField !== (int)$admittedId) {
                            throw new \RuntimeException('Explicit linked context contradicts the admitted execution chain.');
                        }
                    }
                }
                // Optional contextual references must be product-compatible
                // with the admitted chain or they attach nothing.
                if ((int)($old['qc_plan_id'] ?? 0) > 0) {
                    $qcPlanRow = DB::fetchOne('SELECT product_id FROM qc_plans WHERE id=? LIMIT 1', [(int)$old['qc_plan_id']]);
                    if (!is_array($qcPlanRow) || (int)($qcPlanRow['product_id'] ?? 0) !== (int)$linkedEntry['product_id']) {
                        throw new \RuntimeException('Explicit linked context contradicts the admitted execution chain.');
                    }
                }
                if ((int)($old['daily_order_id'] ?? 0) > 0) {
                    $dailyOrderRow = DB::fetchOne('SELECT product_id FROM daily_orders WHERE id=? LIMIT 1', [(int)$old['daily_order_id']]);
                    if (!is_array($dailyOrderRow) || (int)($dailyOrderRow['product_id'] ?? 0) !== (int)$linkedEntry['product_id']) {
                        throw new \RuntimeException('Explicit linked context contradicts the admitted execution chain.');
                    }
                }
                $old['product_id'] = $linkedEntry['product_id'];
                $old['production_plan_id'] = $linkedEntry['production_plan_id'];
                $old['organization_id'] = $linkedEntry['organization_id'];
            } catch (\Throwable) {
                $linkedContextFailed = true;
                $linkedEntry = null;
            }
        }
        if ((string)($old['qc_type'] ?? '') === '' && trim((string)($_GET['qc_type'] ?? '')) !== '') {
            $old['qc_type'] = trim((string)$_GET['qc_type']);
        }
        if ((string)($old['status'] ?? '') === '' && trim((string)($_GET['status'] ?? '')) !== '') {
            $old['status'] = trim((string)$_GET['status']);
        }

        $view->render('QCEntries::add.php', [
            'pageTitle' => 'Add QC Entry',
            'products' => self::products(),
            'qc_plans' => self::qcPlans(),
            'daily_orders' => self::dailyOrders(),
            'production_plans' => self::productionPlans(),
            'old' => $old,
            'error' => self::pullFlash('err'),
            'linked_context_failed' => $linkedContextFailed,
            'linked_entry' => $linkedEntry,
            'submission_token' => QcSubmissionTokenService::issue(),
        ]);
        unset($_SESSION['qc_entries_old']);
    }

    /**
     * Pure admin QC mutation scope decision. Combines the Owner-approved
     * qc_entries.leader.manage authority with existing QC module access,
     * assignment product scope and resolved organization membership.
     *
     * @param array{part_ids:array<int,int>}|null $assignmentScope
     * @return array{allowed:bool,reason:string}
     */
    public static function adminQcScopeDecision(
        bool $permissionGranted,
        bool $moduleAccessible,
        ?array $assignmentScope,
        int $productId,
        bool $membershipAllowed,
        int $contextOrganizationId,
        int $productOrganizationId
    ): array {
        if (!$permissionGranted) {
            return ['allowed' => false, 'reason' => 'qc_admin_permission_denied'];
        }
        if (!$moduleAccessible) {
            return ['allowed' => false, 'reason' => 'qc_admin_module_denied'];
        }
        if ($assignmentScope === null) {
            return ['allowed' => false, 'reason' => 'qc_admin_scope_missing'];
        }
        if ($productId <= 0) {
            return ['allowed' => false, 'reason' => 'qc_admin_product_missing'];
        }
        $partIds = array_values(array_map('intval', (array)($assignmentScope['part_ids'] ?? [])));
        if ($partIds !== [] && !in_array($productId, $partIds, true)) {
            return ['allowed' => false, 'reason' => 'qc_admin_product_denied'];
        }
        if ($productOrganizationId <= 0) {
            return ['allowed' => false, 'reason' => 'qc_admin_product_missing'];
        }
        if (!$membershipAllowed || $contextOrganizationId !== $productOrganizationId) {
            return ['allowed' => false, 'reason' => 'qc_admin_organization_denied'];
        }

        return ['allowed' => true, 'reason' => ''];
    }

    /**
     * Enforce the Owner-approved admin QC mutation scope and linkage
     * consistency. Existing-record and requested-linkage checks are
     * separate callers on update.
     */
    private static function requireAdminQcScope(int $productId, int $qcPlanId = 0, int $productionEntryId = 0): void
    {
        $user = Auth::user();
        $userArray = is_array($user) ? $user : null;
        $permissionGranted = $userArray !== null && \App\Core\AclPolicy::can('qc_entries.leader.manage', $userArray);
        $moduleAccessible = $userArray !== null && QcReportService::qcModuleAccessible($userArray);
        $assignmentScope = $userArray !== null ? QcReportService::assignmentScopeForUser($userArray) : null;

        $productOrganizationId = 0;
        $contextOrganizationId = 0;
        $membershipAllowed = false;
        if ($productId > 0) {
            $product = DB::fetchOne('SELECT organization_id FROM products WHERE id=? LIMIT 1', [$productId]);
            $productOrganizationId = (int)($product['organization_id'] ?? 0);
            if ($productOrganizationId > 0 && $userArray !== null) {
                $membership = \Apps\Catalog\Services\ProductOrganizationScope::resolve(
                    $productOrganizationId,
                    static fn (): array => $userArray
                );
                $context = $membership['context'] ?? null;
                if ($context instanceof \Apps\Platform\Services\OrganizationMembershipContext) {
                    $contextOrganizationId = $context->organizationId();
                    $membershipAllowed = ($membership['allowed'] ?? false) === true
                        && $contextOrganizationId === $productOrganizationId;
                }
            }
        }

        $decision = self::adminQcScopeDecision(
            $permissionGranted,
            $moduleAccessible,
            $assignmentScope,
            $productId,
            $membershipAllowed,
            $contextOrganizationId,
            $productOrganizationId
        );
        if (!$decision['allowed']) {
            throw new \RuntimeException('QC administration denied: ' . $decision['reason'] . '.');
        }

        if ($qcPlanId > 0) {
            $plan = DB::fetchOne('SELECT product_id FROM qc_plans WHERE id=? LIMIT 1', [$qcPlanId]);
            if (!is_array($plan) || (int)($plan['product_id'] ?? 0) !== $productId) {
                throw new \RuntimeException('QC plan does not match the selected product.');
            }
        }
        if ($productionEntryId > 0) {
            $entry = DB::fetchOne('SELECT product_id FROM production_entries WHERE id=? LIMIT 1', [$productionEntryId]);
            if (!is_array($entry) || (int)($entry['product_id'] ?? 0) !== $productId) {
                throw new \RuntimeException('Production entry does not match the selected product.');
            }
        }
    }

    public static function create(array $input): void
    {
        // Single-use submission identity: consume before any QC, ledger,
        // coverage or handoff mutation. A replay or expired form is rejected
        // even when the transaction later fails (at-most-once mutation).
        if (!QcSubmissionTokenService::consume((string)($input['submission_token'] ?? ''))) {
            self::flash('err', 'This inspection form was already submitted or has expired. Reopen the form and try again.');
            header('Location: /qc-entries/add');
            exit;
        }

        WorkflowGovernance::ensureSchema();
        AuditLogService::ensureSchema();

        try {
            $data = self::sanitize($input);
        } catch (\Throwable $e) {
            self::flash('err', 'Create failed: ' . $e->getMessage());
            header('Location: /qc-entries/add');
            exit;
        }
        $_SESSION['qc_entries_old'] = $data;

        // Creation may only enter the lifecycle at its initial states;
        // approval-sensitive initial states are never accepted from input.
        if (!in_array($data['status'], ['Draft', 'Open'], true)) {
            $data['status'] = 'Open';
            $_SESSION['qc_entries_old'] = $data;
        }

        if ($data['product_id'] <= 0 || $data['checked_qty'] <= 0) {
            self::flash('err', 'Product and checked qty are required.');
            header('Location: /qc-entries/add');
            exit;
        }

        try {
            if ($data['production_entry_id'] > 0) {
                // The authoritative chain identity, not the submitted ids,
                // decides which Product/organization is authorized.
                $preflightLink = self::resolveTraceabilityLink($data, null);
                if ($preflightLink === null) {
                    throw new \RuntimeException('Exact QC creation requires an admitted production chain.');
                }
                if ($data['product_id'] > 0 && (int)$data['product_id'] !== (int)$preflightLink['product_id']) {
                    throw new \RuntimeException('The selected product does not match the production chain.');
                }
                self::requireAdminQcScope(
                    (int)$preflightLink['product_id'],
                    (int)$data['qc_plan_id'],
                    (int)$preflightLink['production_entry_id']
                );
            } else {
                self::requireAdminQcScope((int)$data['product_id'], (int)$data['qc_plan_id']);
            }
        } catch (\Throwable $e) {
            self::flash('err', 'Create failed: ' . $e->getMessage());
            header('Location: /qc-entries/add');
            exit;
        }

        if ($data['production_entry_id'] > 0) {
            // Exact-linked creation is owned by QcEntryRecordingService; this
            // handler keeps session feedback and administrative destinations.
            try {
                $outcome = QcEntryRecordingService::recordExactInspection($input, $data);
            } catch (\Throwable $e) {
                self::flash('err', 'Create failed: ' . $e->getMessage());
                header('Location: /qc-entries/add');
                exit;
            }
            if (($outcome['coverage_error'] ?? null) !== null) {
                self::flash('err', 'Coverage refresh failed: ' . $outcome['coverage_error']);
            }
            if (($outcome['post_commit_error'] ?? null) !== null) {
                self::flash('err', 'QC entry was recorded, but a follow-up step failed: ' . $outcome['post_commit_error']);
            }
            unset($_SESSION['qc_entries_old']);
            self::flash('ok', ($outcome['ledger_posted'] ?? false) ? 'QC entry created and ledger synced for failed quantity.' : 'QC entry created.');
            return;
        }

        [$passQty, $failQty] = self::normalizePassFail($data['checked_qty'], $data['pass_qty'], $data['fail_qty']);

        $db = DB::conn();
        $db->begin_transaction();
        try {
            $insertData = [
                'qc_plan_id' => $data['qc_plan_id'] > 0 ? $data['qc_plan_id'] : null,
                'daily_order_id' => $data['daily_order_id'] > 0 ? $data['daily_order_id'] : null,
                'production_plan_id' => $data['production_plan_id'] > 0 ? $data['production_plan_id'] : null,
                'production_entry_id' => $data['production_entry_id'] > 0 ? $data['production_entry_id'] : null,
                'product_id' => $data['product_id'],
                'qc_type' => $data['qc_type'],
                'checked_qty' => $data['checked_qty'],
                'pass_qty' => $passQty,
                'fail_qty' => $failQty,
                'status' => $data['status'],
                'remarks' => $data['remarks'],
            ];

            $context = EntityContext::fromUser(Auth::user());
            $entryId = QCEntryService::create($insertData, $context);

            self::syncLedgerForEntry($entryId, $data['product_id'], $failQty, $data['remarks']);
            $db->commit();
        } catch (\Throwable $e) {
            $db->rollback();
            self::flash('err', 'Create failed: ' . $e->getMessage());
            header('Location: /qc-entries/add');
            exit;
        }

        self::recalculateCoverage([$data['product_id']]);
        HandoffTrackingService::syncQcEntry((int)$entryId);

        $created = DB::fetchOne('SELECT * FROM qc_entries WHERE id=? LIMIT 1', [$entryId]) ?: [];
        AuditLogService::logEvent(
            WorkflowPolicy::MODULE_QC_ENTRY,
            $entryId,
            AuditLogService::EVENT_LIFECYCLE,
            AuditLogService::ACTION_CREATED,
            \App\Core\Auth::user(),
            [
                'app' => 'manufacturing',
                'module' => 'qc',
                'new_state' => (string)($created['status'] ?? ''),
                'note' => 'QC entry created.',
                'diff' => AuditLogService::diffImportantFields([], $created, self::auditDiffFields()),
            ]
        );

        unset($_SESSION['qc_entries_old']);
        self::flash('ok', self::hasLedgerTable() ? 'QC entry created and ledger synced for failed quantity.' : 'QC entry created.');
    }

    public static function createDraft(array $input): void
    {
        WorkflowGovernance::ensureSchema();
        AuditLogService::ensureSchema();

        $productId = (int)($input['product_id'] ?? 0);
        $dailyOrderId = (int)($input['daily_order_id'] ?? 0);
        $checkedQty = round(max(0.0, (float)($input['covered_qty'] ?? 0)), 2);
        $qcType = trim((string)($input['qc_type'] ?? 'Final'));
        $fallback = self::normalizeRedirect((string)($input['failure_fallback'] ?? '/manufacturing/coverage'), '/manufacturing/coverage');

        if ($productId <= 0 || $checkedQty <= 0) {
            self::flash('err', 'Draft QC entry requires a product and covered quantity.');
            header('Location: ' . $fallback);
            exit;
        }

        $remarks = self::buildDraftNotes([
            'Coverage QC draft created from dashboard.',
            $dailyOrderId > 0 ? 'Daily Order #' . $dailyOrderId : '',
            'Checked qty ' . number_format($checkedQty, 2, '.', ''),
        ]);

        $context = EntityContext::fromUser(Auth::user());
        $draftId = QCEntryService::create([
            'qc_plan_id' => null,
            'daily_order_id' => $dailyOrderId > 0 ? $dailyOrderId : null,
            'production_plan_id' => null,
            'product_id' => $productId,
            'qc_type' => $qcType !== '' ? $qcType : 'Final',
            'checked_qty' => $checkedQty,
            'pass_qty' => 0,
            'fail_qty' => 0,
            'status' => 'Draft',
            'remarks' => $remarks,
        ], $context);
        $created = DB::fetchOne('SELECT * FROM qc_entries WHERE id=? LIMIT 1', [$draftId]) ?: [];
        AuditLogService::logEvent(
            WorkflowPolicy::MODULE_QC_ENTRY,
            $draftId,
            AuditLogService::EVENT_LIFECYCLE,
            AuditLogService::ACTION_CREATED,
            \App\Core\Auth::user(),
            [
                'app' => 'manufacturing',
                'module' => 'qc',
                'new_state' => (string)($created['status'] ?? ''),
                'note' => 'Draft QC entry created from coverage flow.',
                'metadata' => ['source' => 'coverage_draft_flow'],
                'diff' => AuditLogService::diffImportantFields([], $created, self::auditDiffFields()),
            ]
        );
        self::flash('ok', 'Draft QC entry created.');
        header('Location: /qc-entries/edit?id=' . $draftId);
        exit;
    }

    public static function editForm(View $view, mixed $idInput): void
    {
        WorkflowGovernance::ensureSchema();
        AuditLogService::ensureSchema();

        try {
            $id = QcTraceabilityService::optionalPositiveId($idInput);
            if ($id <= 0) {
                throw new \InvalidArgumentException('Invalid QC entry id.');
            }
        } catch (\Throwable) {
            self::flash('err', 'Invalid QC entry id.');
            header('Location: /qc-entries');
            exit;
        }

        $row = DB::fetchOne('SELECT * FROM qc_entries WHERE id=? LIMIT 1', [$id]);
        if (!$row) {
            self::flash('err', 'QC entry not found.');
            header('Location: /qc-entries');
            exit;
        }

        $row = WorkflowGovernance::withDefaults($row);

        // Exact-linked admission precedes any evidence exposure or handoff
        // synchronization for this record.
        if ((int)($row['production_entry_id'] ?? 0) > 0) {
            try {
                $entryRow = DB::fetchOne(
                    'SELECT organization_id FROM production_entries WHERE id=? LIMIT 1',
                    [(int)$row['production_entry_id']]
                ) ?: [];
                $organizationId = QcTraceabilityService::optionalPositiveId($entryRow['organization_id'] ?? null);
                if ($organizationId <= 0) {
                    throw new \RuntimeException('An authorized organization context is required for IPM-linked QC evidence.');
                }
                $scope = \Apps\Catalog\Services\ProductOrganizationScope::resolve($organizationId);
                $context = $scope['context'] ?? null;
                if (($scope['allowed'] ?? false) !== true
                    || !$context instanceof \Apps\Platform\Services\OrganizationMembershipContext
                    || $context->organizationId() !== $organizationId) {
                    throw new \RuntimeException('An authorized organization context is required for IPM-linked QC evidence.');
                }
                QcTraceabilityService::admitProductionEntry(
                    $context,
                    (int)$row['production_entry_id'],
                    (int)($row['product_id'] ?? 0),
                    (int)($row['production_plan_id'] ?? 0)
                );
            } catch (\Throwable $e) {
                self::flash('err', $e->getMessage());
                header('Location: /qc-entries');
                exit;
            }
        }

        HandoffTrackingService::syncQcEntry($id);
        $currentUser = \App\Core\Auth::user();
        $workflowActions = WorkflowTransitionEngine::allowedActions(WorkflowPolicy::MODULE_QC_ENTRY, $row, $currentUser);
        $workflowActionKeys = array_column($workflowActions, 'action');

        // Presentation eligibility mirrors mutation authority: state,
        // per-action permission and assignment scope via the engine, with
        // reason/note presence supplied by the forms themselves at POST.
        $actionAvailable = static function (string $action) use ($row, $currentUser): bool {
            $validation = WorkflowTransitionEngine::validateTransition(
                WorkflowPolicy::MODULE_QC_ENTRY,
                $row,
                $action,
                $currentUser,
                'reason',
                'note'
            );

            return (bool)($validation['ok'] ?? false);
        };
        $canEditEntry = \Plugins\QCEntries\QCEntryPolicies::canEdit($row, EntityContext::fromUser($currentUser));
        $statusOptions = (new \App\Core\EntityWorkflowGuard())->getAllowedTransitions(
            'QCEntry',
            (string)($row['status'] ?? 'Draft')
        );

        $view->render('QCEntries::edit.php', [
            'pageTitle' => 'Edit QC Entry',
            'row' => $row,
            'products' => self::products(),
            'qc_plans' => self::qcPlans(),
            'daily_orders' => self::dailyOrders(),
            'production_plans' => self::productionPlans(),
            'error' => self::pullFlash('err'),
            'governance' => [
                'locked' => WorkflowPolicy::isLocked(WorkflowPolicy::MODULE_QC_ENTRY, $row),
                'can_submit' => $actionAvailable('submit'),
                'can_approve' => $actionAvailable('approve'),
                'can_reject' => $actionAvailable('reject'),
                'can_reopen' => $actionAvailable('reopen'),
                'can_finalize' => $actionAvailable('finalize'),
                'can_cancel' => $actionAvailable('cancel'),
                'can_override' => WorkflowPolicy::canTransitionApproval(WorkflowPolicy::MODULE_QC_ENTRY, $row, 'unlock_override', $currentUser),
                'role' => WorkflowPolicy::roleSlug($currentUser),
                'actions' => $workflowActions,
            ],
            'can_edit_entry' => $canEditEntry,
            'status_options' => $statusOptions,
            'approval_events' => self::approvalEvents(WorkflowPolicy::MODULE_QC_ENTRY, $id),
            'ownership_summary' => HandoffEngine::summaryForEntity('qc_entry', $id),
            'activity_timeline' => AuditLogService::timeline(WorkflowPolicy::MODULE_QC_ENTRY, $id, 80),
        ]);
    }

    public static function update(array $input): void
    {
        WorkflowGovernance::ensureSchema();
        AuditLogService::ensureSchema();

        $id = (int)($input['id'] ?? 0);
        try {
            $data = self::sanitize($input);
        } catch (\Throwable $e) {
            self::flash('err', 'Update failed: ' . $e->getMessage());
            header('Location: /qc-entries/edit?id=' . $id);
            exit;
        }

        if ($id <= 0 || $data['product_id'] <= 0 || $data['checked_qty'] <= 0) {
            self::flash('err', 'Invalid payload.');
            header('Location: /qc-entries');
            exit;
        }

        [$passQty, $failQty] = self::normalizePassFail($data['checked_qty'], $data['pass_qty'], $data['fail_qty']);

        $db = DB::conn();
        $db->begin_transaction();

        // The locked row is authoritative for the workflow lock state, the
        // owner fields, linkage validation and the ledger cleanup that follows.
        $existing = DB::fetchOne('SELECT * FROM qc_entries WHERE id=? FOR UPDATE', [$id]);
        if (!$existing) {
            $db->rollback();
            self::flash('err', 'QC entry not found.');
            header('Location: /qc-entries');
            exit;
        }

        $existing = WorkflowGovernance::withDefaults($existing);
        if (WorkflowPolicy::isLocked(WorkflowPolicy::MODULE_QC_ENTRY, $existing)) {
            $db->rollback();
            self::flash('err', 'This QC entry is locked. Reopen the record before editing.');
            header('Location: /qc-entries/edit?id=' . $id);
            exit;
        }

        $existingProductId = (int)($existing['product_id'] ?? 0);
        try {
            self::requireAdminQcScope($existingProductId);
        } catch (\Throwable $e) {
            $db->rollback();
            self::flash('err', $e->getMessage());
            header('Location: /qc-entries/edit?id=' . $id);
            exit;
        }

        // Approval-sensitive status changes are reserved to the governed
        // approval operation: ordinary editing must not produce their
        // business outcome without the authoritative transition effects
        // (workflow/approval synchronization, lock fields, governance and
        // audit events). Preparation transitions (Draft -> Open) remain
        // ordinary entity-guarded edits.
        if ((string)$data['status'] !== (string)($existing['status'] ?? '')
            && in_array((string)$data['status'], ['Submitted', 'Approved', 'Rejected', 'Cancelled'], true)) {
            $db->rollback();
            self::flash('err', 'Approval-sensitive status changes must use the governed approval actions.');
            header('Location: /qc-entries/edit?id=' . $id);
            exit;
        }

        if ((int)($existing['production_entry_id'] ?? 0) > 0 || $data['production_entry_id'] > 0) {
            try {
                $exactQuantities = QcTraceabilityService::validateExactQuantities(
                    $input['checked_qty'] ?? null,
                    $input['pass_qty'] ?? null,
                    $input['fail_qty'] ?? null
                );
            } catch (\Throwable $e) {
                $db->rollback();
                self::flash('err', 'Update failed: ' . $e->getMessage());
                header('Location: /qc-entries/edit?id=' . $id);
                exit;
            }
            $passQty = (float)$exactQuantities[1];
            $failQty = (float)$exactQuantities[2];
        }
        try {
            $link = self::resolveTraceabilityLink($data, $existing);
        } catch (\Throwable $e) {
            $db->rollback();
            throw $e;
        }
        if ($link !== null) {
            $data['product_id'] = $link['product_id'];
        }

        try {
            self::requireAdminQcScope(
                (int)$data['product_id'],
                (int)$data['qc_plan_id'],
                (int)($link['production_entry_id'] ?? $data['production_entry_id'])
            );
        } catch (\Throwable $e) {
            $db->rollback();
            self::flash('err', $e->getMessage());
            header('Location: /qc-entries/edit?id=' . $id);
            exit;
        }

        try {
            $updateData = [
                'qc_plan_id' => $data['qc_plan_id'] > 0 ? $data['qc_plan_id'] : null,
                'daily_order_id' => $data['daily_order_id'] > 0 ? $data['daily_order_id'] : null,
                'production_plan_id' => $link['production_plan_id']
                    ?? ($data['production_plan_id'] > 0 ? $data['production_plan_id'] : null),
                'production_entry_id' => $link['production_entry_id'] ?? null,
                'product_id' => $data['product_id'],
                'qc_type' => $data['qc_type'],
                'checked_qty' => $data['checked_qty'],
                'pass_qty' => $passQty,
                'fail_qty' => $failQty,
                'status' => $data['status'],
                'remarks' => $data['remarks'],
            ];

            $context = EntityContext::fromUser(Auth::user());
            QCEntryService::update($id, $updateData, $context, $existing);

            self::deleteLedgerForEntry($id);
            self::syncLedgerForEntry($id, $data['product_id'], $failQty, $data['remarks']);

            if ($existingProductId > 0 && $existingProductId !== $data['product_id'] && self::hasLedgerTable()) {
                self::recalculateBalancesForProduct($existingProductId);
            }

            $db->commit();
        } catch (\Throwable $e) {
            $db->rollback();
            self::flash('err', 'Update failed: ' . $e->getMessage());
            header('Location: /qc-entries/edit?id=' . $id);
            exit;
        }

        self::recalculateCoverage([$existingProductId, $data['product_id']]);
        HandoffTrackingService::syncQcEntry($id);

        $after = DB::fetchOne('SELECT * FROM qc_entries WHERE id=? LIMIT 1', [$id]) ?: [];
        AuditLogService::logEvent(
            WorkflowPolicy::MODULE_QC_ENTRY,
            $id,
            AuditLogService::EVENT_LIFECYCLE,
            AuditLogService::ACTION_UPDATED,
            \App\Core\Auth::user(),
            [
                'app' => 'manufacturing',
                'module' => 'qc',
                'old_state' => (string)($existing['status'] ?? ''),
                'new_state' => (string)($after['status'] ?? ''),
                'note' => 'QC entry updated.',
                'diff' => AuditLogService::diffImportantFields($existing, $after, self::auditDiffFields()),
            ]
        );

        self::flash('ok', self::hasLedgerTable() ? 'QC entry updated and ledger resynced.' : 'QC entry updated.');
    }

    public static function delete(int $id): void
    {
        WorkflowGovernance::ensureSchema();
        AuditLogService::ensureSchema();

        if ($id <= 0) {
            self::flash('err', 'Invalid QC entry id.');
            return;
        }

        $db = DB::conn();
        $db->begin_transaction();

        // The locked row is authoritative for the workflow lock state and
        // for the product whose ledger rows are cleaned up below.
        $existing = DB::fetchOne('SELECT * FROM qc_entries WHERE id=? FOR UPDATE', [$id]);
        if (!$existing) {
            $db->rollback();
            self::flash('err', 'QC entry not found.');
            return;
        }

        $existing = WorkflowGovernance::withDefaults($existing);
        if (WorkflowPolicy::isLocked(WorkflowPolicy::MODULE_QC_ENTRY, $existing)) {
            $db->rollback();
            self::flash('err', 'Locked QC entries cannot be deleted. Reopen first with governance reason.');
            return;
        }

        $productId = (int)($existing['product_id'] ?? 0);
        try {
            self::requireAdminQcScope($productId);
        } catch (\Throwable $e) {
            $db->rollback();
            self::flash('err', $e->getMessage());
            return;
        }

        try {
            $context = EntityContext::fromUser(Auth::user());

            self::deleteLedgerForEntry($id);
            if ($productId > 0) {
                self::recalculateBalancesForProduct($productId);
            }
            QCEntryService::delete($id, $context);

            $db->commit();
        } catch (\Throwable $e) {
            $db->rollback();
            self::flash('err', 'Delete failed: ' . $e->getMessage());
            return;
        }

        self::recalculateCoverage([$productId]);
        HandoffTrackingService::syncQcEntry($id);

        AuditLogService::logEvent(
            WorkflowPolicy::MODULE_QC_ENTRY,
            $id,
            AuditLogService::EVENT_LIFECYCLE,
            AuditLogService::ACTION_DELETED,
            Auth::user(),
            [
                'app' => 'manufacturing',
                'module' => 'qc',
                'old_state' => (string)($existing['status'] ?? ''),
                'note' => 'QC entry deleted.',
                'diff' => AuditLogService::diffImportantFields($existing, [], self::auditDiffFields()),
            ]
        );

        self::flash('ok', self::hasLedgerTable() ? 'QC entry deleted and ledger adjusted.' : 'QC entry deleted.');
    }

    public static function approvalAction(array $input): void
    {
        try {
            $id = QcTraceabilityService::optionalPositiveId($input['id'] ?? null);
        } catch (\Throwable) {
            $id = 0;
        }
        $rawAction = strtolower(trim((string)($input['action'] ?? '')));
        $action = $rawAction === 'unlock_override' ? 'reopen' : $rawAction;
        $note = trim((string)($input['note'] ?? ''));
        $reason = trim((string)($input['reason'] ?? ''));
        $redirect = self::normalizeRedirect((string)($input['redirect'] ?? ('/qc-entries/edit?id=' . $id)), '/qc-entries');

        if ($id <= 0 || !in_array($action, ['submit', 'approve', 'reject', 'reopen', 'finalize', 'cancel'], true)) {
            self::flash('err', 'Invalid governance request.');
            header('Location: /qc-entries');
            exit;
        }

        $currentUser = \App\Core\Auth::user();

        // One authoritative governance operation (OH-MFG-QC-APPROVAL-INTEGRITY-01):
        // locked-row admission (exact-linked chain + membership), engine
        // per-action permission/state/reason/scope validation, and the
        // established transition/audit/governance events, atomically.
        try {
            QcEntryRecordingService::transitionQcInspection(
                $id,
                $action,
                $reason,
                $note,
                $currentUser,
                null,
                $rawAction === 'unlock_override'
            );
            self::flash('ok', 'Governance action applied: ' . ucfirst($action) . '.');
        } catch (\Throwable $e) {
            self::flash('err', $e->getMessage());
        }
        header('Location: ' . $redirect);
        exit;
    }

    private static function syncLedgerForEntry(int $entryId, int $productId, float $failQty, string $remarks): void
    {
        QcEntryRecordingService::syncLedgerForEntry($entryId, $productId, $failQty, $remarks);
    }

    private static function deleteLedgerForEntry(int $entryId): void
    {
        if (!self::hasLedgerTable()) {
            return;
        }

        DB::query('DELETE FROM stock_ledger_entries WHERE source_module=? AND source_id=?', ['QCEntries', $entryId]);
    }

    private static function fetchLedgerRowsForRecalc(int $productId): array
    {
        // Current-read fetch without product-index gap locks. Plain reads
        // can use a snapshot established before the caller's product lock
        // was acquired (measured stale/missing rows after a concurrent
        // rebuild), while range locking reads on
        // idx_stock_ledger_product deadlocked cross-product writers
        // (measured: gap locks vs insert intentions). Instead take this
        // product's snapshot ids, then fetch by primary key with NOWAIT
        // + bounded retry: snapshot ids still existing, plus a
        // primary-key range scan from the smallest snapshot id (rows
        // committed after the snapshot have monotonic auto-increment
        // ids above every snapshot id, so the range catches exactly
        // those; a max-id watermark would be contaminated by this
        // transaction's own inserts and hide interleaved rows).
        // Fetches repeat until the id set is stable (union across
        // rounds): a concurrent rebuild committing or recalculating
        // during the first round can transiently hide its row from a
        // locking range read (measured empty reads). Recalculation
        // runs under the product lock, so same-product rows cannot be
        // deleted mid-fetch and the union is safe.
        $snapshotIds = array_map(static fn (array $r): int => (int)$r['id'], DB::fetchAll('SELECT id FROM stock_ledger_entries WHERE product_id=?', [$productId]) ?: []);
        $rangeFloor = $snapshotIds !== [] ? min($snapshotIds) : 0;
        $lastError = new \RuntimeException('Lock wait timeout during balance recalculation.');
        for ($attempt = 0; $attempt < 100; $attempt++) {
            try {
                $byId = [];
                $previousCount = -1;
                for ($round = 0; $round < 3; $round++) {
                    if ($snapshotIds !== []) {
                        $placeholders = implode(',', array_fill(0, count($snapshotIds), '?'));
                        foreach (DB::fetchAll("SELECT id, product_id, qty_delta, balance_after, created_at FROM stock_ledger_entries WHERE id IN ({$placeholders}) ORDER BY id ASC FOR UPDATE NOWAIT", $snapshotIds) ?: [] as $row) {
                            if ((int)($row['product_id'] ?? 0) === $productId) {
                                $byId[(int)$row['id']] = $row;
                            }
                        }
                    }
                    foreach (DB::fetchAll('SELECT id, product_id, qty_delta, balance_after, created_at FROM stock_ledger_entries FORCE INDEX (PRIMARY) WHERE id >= ? AND product_id=? ORDER BY id ASC FOR UPDATE NOWAIT', [$rangeFloor, $productId]) ?: [] as $row) {
                        $byId[(int)$row['id']] = $row;
                    }
                    if (count($byId) === $previousCount) {
                        break;
                    }
                    $previousCount = count($byId);
                    usleep(25000);
                }
                $rows = array_values($byId);
                usort($rows, static fn (array $a, array $b): int => [(string)($a['created_at'] ?? ''), (int)$a['id']] <=> [(string)($b['created_at'] ?? ''), (int)$b['id']]);
                return $rows;
            } catch (\Throwable $e) {
                $message = $e->getMessage();
                if (!str_contains($message, 'NOWAIT')
                    && !str_contains($message, 'could not be acquired immediately')
                    && !str_contains($message, 'Lock wait timeout')
                    && !str_contains($message, 'Deadlock found')) {
                    throw $e;
                }
                $lastError = $e;
                usleep(50000);
            }
        }
        throw $lastError;
    }

    private static function recalculateBalancesForProduct(int $productId): void
    {
        if (!self::hasLedgerTable() || $productId <= 0) {
            return;
        }

        $rows = self::fetchLedgerRowsForRecalc($productId);

        $balance = 0.0;
        foreach ($rows as $ledgerRow) {
            $balance += (float)($ledgerRow['qty_delta'] ?? 0);
            if ((int)round($balance * 100) !== (int)round(((float)($ledgerRow['balance_after'] ?? 0)) * 100)) {
                DB::query('UPDATE stock_ledger_entries SET balance_after=? WHERE id=?', [$balance, (int)$ledgerRow['id']]);
            }
        }
    }

    private static function hasLedgerTable(): bool
    {
        return QcEntryRecordingService::hasLedgerTable();
    }

    private static function normalizePassFail(float $checked, float $pass, float $fail): array
    {
        if ($pass <= 0 && $fail <= 0) {
            return [$checked, 0.0];
        }
        if ($pass <= 0) {
            $pass = max(0, $checked - $fail);
        }
        if ($fail <= 0) {
            $fail = max(0, $checked - $pass);
        }

        if (($pass + $fail) > $checked) {
            $fail = max(0, $checked - $pass);
        }

        return [round($pass, 2), round($fail, 2)];
    }

    /**
     * @return array<int,string>
     */
    private static function auditDiffFields(): array
    {
        return [
            'qc_plan_id',
            'daily_order_id',
            'production_plan_id',
            'production_entry_id',
            'product_id',
            'qc_type',
            'checked_qty',
            'pass_qty',
            'fail_qty',
            'status',
            'remarks',
            'approval_status',
            'workflow_state',
        ];
    }

    private static function products(): array
    {
        return DB::fetchAll('SELECT id, parts_name, parts_number FROM products WHERE is_active=1 ORDER BY parts_name ASC LIMIT 1000');
    }

    private static function qcPlans(): array
    {
        return DB::fetchAll('SELECT id, plan_date, planned_qty FROM qc_plans ORDER BY id DESC LIMIT 300');
    }

    private static function dailyOrders(): array
    {
        return DB::fetchAll('SELECT id, customer_name, order_date FROM daily_orders ORDER BY id DESC LIMIT 300');
    }

    private static function productionPlans(): array
    {
        return DB::fetchAll('SELECT id, plan_date, planned_qty FROM production_plans ORDER BY id DESC LIMIT 300');
    }

    private static function sanitize(array $input): array
    {
        return [
            'qc_plan_id' => (int)($input['qc_plan_id'] ?? 0),
            'daily_order_id' => (int)($input['daily_order_id'] ?? 0),
            'production_plan_id' => (int)($input['production_plan_id'] ?? 0),
            'production_entry_id' => QcTraceabilityService::optionalPositiveId($input['production_entry_id'] ?? null),
            'organization_id' => QcTraceabilityService::optionalPositiveId($input['organization_id'] ?? null),
            'product_id' => (int)($input['product_id'] ?? 0),
            'qc_type' => trim((string)($input['qc_type'] ?? 'Final')),
            'checked_qty' => (float)($input['checked_qty'] ?? 0),
            'pass_qty' => (float)($input['pass_qty'] ?? 0),
            'fail_qty' => (float)($input['fail_qty'] ?? 0),
            'status' => trim((string)($input['status'] ?? 'Open')),
            'remarks' => trim((string)($input['remarks'] ?? '')),
        ];
    }

    /**
     * Resolve only an explicit exact execution link. Legacy QC paths remain
     * unchanged and return null; linked rows never receive inferred identity.
     *
     * @param array<string,mixed> $data
     * @param array<string,mixed>|null $existing
     * @return array<string,mixed>|null
     */
    private static function resolveTraceabilityLink(array $data, ?array $existing): ?array
    {
        return QcEntryRecordingService::resolveTraceabilityLink($data, $existing);
    }

    /**
     * @param array<int,string> $parts
     */
    private static function buildDraftNotes(array $parts): string
    {
        $parts = array_values(array_filter(array_map(static fn (string $part): string => trim($part), $parts), static fn (string $part): bool => $part !== ''));
        return implode(' | ', $parts);
    }

    private static function normalizeRedirect(string $candidate, string $fallback): string
    {
        $candidate = trim($candidate);
        if ($candidate === '' || !str_starts_with($candidate, '/') || str_starts_with($candidate, '//')) {
            return $fallback;
        }
        return $candidate;
    }

    private static function flash(string $key, string $msg): void
    {
        $_SESSION['qc_entries_flash_' . $key] = $msg;
    }

    private static function pullFlash(string $key): string
    {
        $k = 'qc_entries_flash_' . $key;
        $v = (string)($_SESSION[$k] ?? '');
        unset($_SESSION[$k]);
        return $v;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private static function approvalEvents(string $module, int $recordId, int $limit = 20): array
    {
        if ($recordId <= 0) {
            return [];
        }

        $limit = max(1, min(100, $limit));
        return DB::fetchAll(
            'SELECT e.*, u.email AS actor_email
             FROM workflow_approval_events e
             LEFT JOIN users u ON u.id = e.acted_by
             WHERE e.module_name = ? AND e.record_id = ?
             ORDER BY e.acted_at DESC, e.id DESC
             LIMIT ' . $limit,
            [$module, $recordId]
        );
    }

    private static function recalculateCoverage(array $productIds): void
    {
        try {
            CoverageService::recalculateForProducts($productIds);
        } catch (\Throwable $e) {
            self::flash('err', 'Coverage refresh failed: ' . $e->getMessage());
        }
    }
}
