<?php

declare(strict_types=1);

namespace Apps\Procurement\Controllers;

use App\Core\Auth;
use Apps\Procurement\Services\ProcurementOverviewService;
use Apps\Procurement\Services\ProcurementOrganizationScope;
use Apps\Procurement\Services\ProcurementReportService;

require_once APP_ROOT . '/apps/Procurement/Services/ProcurementReportService.php';

/**
 * Responsibility: Procurement read surfaces — dashboard, requests,
 * orders, receipts, and report views over ProcurementOverviewService.
 * Layer: Apps\Procurement\Controllers
 * Dependencies: ProcurementOverviewService, ProcurementReportService,
 * ProcurementOrganizationScope, App\Core\View/Auth.
 * Authorization: readiness-gated rendering (missing storage shows
 * an explicit unavailable state, never partial/zero data); scope
 * resolution is server-side.
 * Key Side Effects: read-only controller (mutations live in the
 * owning Procurement mutation paths).
 * Tables: procurement_* via ProcurementOverviewService.
 */
final class ProcurementDashboardController
{
    public static function dashboard($view): void
    {
        $readiness = ProcurementOverviewService::readReadiness();
        if (!$readiness['available']) {
            $view->render('procurement::dashboard.php', ['pageTitle' => 'Procurement', 'readiness' => $readiness]);
            return;
        }
        $summary = ProcurementOverviewService::summary();
        $view->render('procurement::dashboard.php', [
            'pageTitle' => 'Procurement',
            'summary' => $summary,
            'latest_requests' => ProcurementOverviewService::latestRequests(8),
            'latest_orders' => ProcurementOverviewService::latestOrders(8),
            'latest_receipts' => ProcurementOverviewService::latestReceipts(8),
            'recent_transitions' => ProcurementOverviewService::recentTransitions(24),
            'suppliers' => ProcurementOverviewService::supplierOptions(120),
            'message' => (string)($_GET['ok'] ?? ''),
            'error' => (string)($_GET['err'] ?? ''),
            'readiness' => $readiness,
        ]);
    }

    public static function requests($view): void
    {
        $readiness = ProcurementOverviewService::readReadiness();
        if (!$readiness['available']) {
            $view->render('procurement::requests.php', ['pageTitle' => 'Procurement Requests', 'readiness' => $readiness]);
            return;
        }
        $view->render('procurement::requests.php', [
            'pageTitle' => 'Procurement Requests',
            'rows' => ProcurementOverviewService::latestRequests(40),
            'mfg_demands' => ($readiness['optional_sources']['manufacturing_demands'] ?? false)
                ? ProcurementOverviewService::latestManufacturingDemands(40)
                : [],
            'suppliers' => ProcurementOverviewService::eligibleSupplierOptions(120),
            'summary' => ProcurementOverviewService::summary(),
            'message' => (string)($_GET['ok'] ?? ''),
            'error' => (string)($_GET['err'] ?? ''),
            'readiness' => $readiness,
        ]);
    }

    public static function orders($view): void
    {
        $readiness = ProcurementOverviewService::readReadiness();
        if (!$readiness['available']) {
            $view->render('procurement::orders.php', ['pageTitle' => 'Purchase Orders', 'readiness' => $readiness]);
            return;
        }
        $view->render('procurement::orders.php', [
            'pageTitle' => 'Purchase Orders',
            'rows' => ProcurementOverviewService::latestOrders(40),
            'summary' => ProcurementOverviewService::summary(),
            'suppliers' => ProcurementOverviewService::eligibleSupplierOptions(120),
            'requests' => ProcurementOverviewService::eligibleRequestOptions(120),
            'message' => (string)($_GET['ok'] ?? ''),
            'error' => (string)($_GET['err'] ?? ''),
            'readiness' => $readiness,
        ]);
    }

    public static function receipts($view): void
    {
        $readiness = ProcurementOverviewService::readReadiness();
        if (!$readiness['available']) {
            $view->render('procurement::receipts.php', ['pageTitle' => 'Receipts', 'readiness' => $readiness]);
            return;
        }
        $selectedPoId = self::positiveQueryId($_GET['po_id'] ?? null);
        $view->render('procurement::receipts.php', [
            'pageTitle' => 'Receipts',
            'rows' => ProcurementOverviewService::latestReceipts(40),
            'summary' => ProcurementOverviewService::summary(),
            'orders' => ProcurementOverviewService::latestOrders(120),
            'locations' => ProcurementOverviewService::receiptLocationOptions(
                $selectedPoId > 0 ? ProcurementOverviewService::purchaseOrderOrganizationId($selectedPoId) : null
            ),
            'selected_po_id' => $selectedPoId,
            'message' => (string)($_GET['ok'] ?? ''),
            'error' => (string)($_GET['err'] ?? ''),
            'readiness' => $readiness,
        ]);
    }

    /**
     * Organization-admitted Procurement operational report
     * (OH-PROC-REPORT-01). Readiness and admission always run before
     * retrieval; no schema initialization or mutation occurs on this
     * read path, and unavailable evidence is never presented as an
     * empty report.
     */
    public static function report($view): void
    {
        $readiness = ProcurementOverviewService::readReadiness();
        $admission = self::resolveReportAdmission();
        $data = [
            'pageTitle' => 'Procurement Report',
            'readiness' => $readiness,
            'selection_state' => $admission['state'],
            'organization_id' => $admission['organization_id'],
            'eligible_organization_ids' => $admission['eligible'],
            'organization_labels' => $admission['labels'],
            'category_access' => $admission['category_access'],
            'filters' => null,
            'filter_invalid' => false,
            'evidence_unavailable' => false,
            'requests_summary' => null,
            'orders_summary' => null,
            'receipts_summary' => null,
            'requests_preview' => [],
            'orders_preview' => [],
            'receipts_preview' => [],
            'requests_truncated' => false,
            'orders_truncated' => false,
            'receipts_truncated' => false,
        ];

        $context = $admission['context'];
        if ($context !== null) {
            if (!($readiness['available'] ?? false)) {
                $data['evidence_unavailable'] = true;
            } else {
                try {
                    $filters = ProcurementReportService::normalizeFilters($_GET);
                    $data['filters'] = $filters;
                    $organizationId = $context->organizationId();
                    if ($admission['category_access']['requests']) {
                        $dataset = ProcurementReportService::requestsDataset($organizationId, $filters, ProcurementReportService::MAX_EXPORT_ROWS, $admission['category_access']['purchase_orders']);
                        $data['requests_summary'] = ProcurementReportService::summarizeRequests($dataset['rows']);
                        $data['requests_preview'] = array_slice($dataset['rows'], 0, ProcurementReportService::PREVIEW_LIMIT);
                        $data['requests_truncated'] = $dataset['truncated'];
                    }
                    if ($admission['category_access']['purchase_orders']) {
                        $dataset = ProcurementReportService::ordersDataset($organizationId, $filters, ProcurementReportService::MAX_EXPORT_ROWS, $admission['category_access']['requests'], $admission['suppliers_access']);
                        $data['orders_summary'] = ProcurementReportService::summarizeOrders($dataset['rows']);
                        $data['orders_preview'] = array_slice($dataset['rows'], 0, ProcurementReportService::PREVIEW_LIMIT);
                        $data['orders_truncated'] = $dataset['truncated'];
                    }
                    if ($admission['category_access']['receipts']) {
                        $dataset = ProcurementReportService::receiptsDataset($organizationId, $filters, ProcurementReportService::MAX_EXPORT_ROWS, $admission['category_access']['purchase_orders']);
                        $data['receipts_summary'] = ProcurementReportService::summarizeReceipts($dataset['rows'], $dataset['contradictory_rows']);
                        $data['receipts_preview'] = array_slice($dataset['rows'], 0, ProcurementReportService::PREVIEW_LIMIT);
                        $data['receipts_truncated'] = $dataset['truncated'];
                    }
                } catch (\InvalidArgumentException) {
                    $data['filter_invalid'] = true;
                } catch (\Throwable) {
                    $data['evidence_unavailable'] = true;
                    $data['requests_summary'] = null;
                    $data['orders_summary'] = null;
                    $data['receipts_summary'] = null;
                    $data['requests_preview'] = [];
                    $data['orders_preview'] = [];
                    $data['receipts_preview'] = [];
                }
            }
        }

        $traceRequested = array_key_exists('trace_request_ref', $_GET) || array_key_exists('trace_po_ref', $_GET);
        $data['trace_active'] = $traceRequested;
        $data['trace'] = ['state' => 'none', 'request' => null, 'purchase_orders' => [], 'orders_truncated' => false];
        if ($traceRequested && $context !== null) {
            if (!($readiness['available'] ?? false)) {
                $data['trace'] = ['state' => 'unavailable', 'request' => null, 'purchase_orders' => [], 'orders_truncated' => false];
            } else {
                try {
                    $traceRequestRef = ProcurementReportService::normalizeTraceReference($_GET['trace_request_ref'] ?? null);
                    $tracePoRef = ProcurementReportService::normalizeTraceReference($_GET['trace_po_ref'] ?? null);
                    $data['trace'] = ProcurementReportService::exactTrace(
                        $context->organizationId(),
                        $traceRequestRef,
                        $tracePoRef,
                        $admission['category_access']['requests'],
                        $admission['category_access']['purchase_orders'],
                        $admission['category_access']['receipts'],
                        $admission['suppliers_access']
                    );
                } catch (\InvalidArgumentException) {
                    $data['trace'] = ['state' => 'invalid', 'request' => null, 'purchase_orders' => [], 'orders_truncated' => false];
                } catch (\Throwable) {
                    $data['trace'] = ['state' => 'unavailable', 'request' => null, 'purchase_orders' => [], 'orders_truncated' => false];
                }
            }
        }

        $view->render('procurement::report.php', $data);
    }

    /**
     * Category CSV download over the same admitted dataset as the
     * report (OH-PROC-REPORT-01). Headers are sent only after rows
     * arrive, so unavailable evidence can never masquerade as CSV.
     */
    public static function exportReport(): void
    {
        $category = strtolower(trim((string)($_GET['category'] ?? '')));
        if (!in_array($category, ['requests', 'purchase_orders', 'receipts'], true)) {
            http_response_code(400);
            echo t('proc.report_filter_invalid');
            return;
        }

        $admission = self::resolveReportAdmission();
        $context = $admission['context'];
        if ($context === null) {
            http_response_code(403);
            echo t(match ($admission['state']) {
                'invalid' => 'proc.report_organization_invalid',
                'denied' => 'proc.report_organization_denied',
                default => 'proc.report_organization_required',
            });
            return;
        }
        if (!($admission['category_access'][$category] ?? false)) {
            http_response_code(403);
            echo t('proc.report_organization_denied');
            return;
        }

        $readiness = ProcurementOverviewService::readReadiness();
        if (!($readiness['available'] ?? false)) {
            http_response_code(503);
            echo t('proc.report_evidence_unavailable');
            return;
        }

        try {
            $filters = ProcurementReportService::normalizeFilters($_GET);
        } catch (\Throwable) {
            http_response_code(400);
            echo t('proc.report_filter_invalid');
            return;
        }

        $organizationId = $context->organizationId();
        try {
            $dataset = match ($category) {
                'requests' => ProcurementReportService::requestsDataset($organizationId, $filters, ProcurementReportService::MAX_EXPORT_ROWS, $admission['category_access']['purchase_orders']),
                'purchase_orders' => ProcurementReportService::ordersDataset($organizationId, $filters, ProcurementReportService::MAX_EXPORT_ROWS, $admission['category_access']['requests'], $admission['suppliers_access']),
                default => ProcurementReportService::receiptsDataset($organizationId, $filters, ProcurementReportService::MAX_EXPORT_ROWS, $admission['category_access']['purchase_orders']),
            };
        } catch (\Throwable) {
            http_response_code(503);
            echo t('proc.report_evidence_unavailable');
            return;
        }

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="procurement-' . $category . '-org-' . $organizationId . '-' . $filters['from_date'] . '_to_' . $filters['to_date'] . '.csv"');
        if ($dataset['truncated']) {
            header('X-Report-Truncated: 1');
        }
        $out = fopen('php://output', 'wb');
        if ($out === false) {
            return;
        }
        fputcsv($out, ProcurementReportService::csvHeaders($category), ',', '"', '');
        foreach ($dataset['rows'] as $row) {
            fputcsv($out, ProcurementReportService::csvRow($category, is_array($row) ? $row : [], $organizationId), ',', '"', '');
        }
        fclose($out);
    }

    /**
     * Shared report admission: procurement.view, per-category module
     * access, strict organization selection through the existing
     * membership contract (with absent-selection enumeration and
     * single-organization auto-admission), and membership identity
     * match. Creator-owned operator visibility is never widened here.
     *
     * @return array{state:string,organization_id:int,context:?object,eligible:array<int,int>,labels:array<int,string>,category_access:array<string,bool>}
     */
    private static function resolveReportAdmission(): array
    {
        $noAccess = ['requests' => false, 'purchase_orders' => false, 'receipts' => false];
        $user = Auth::user();
        $userArray = is_array($user) ? $user : null;
        $viewAuthorized = false;
        try {
            $viewAuthorized = \App\Core\AclPolicy::can('procurement.view', $userArray);
        } catch (\Throwable) {
            $viewAuthorized = false;
        }
        if (!$viewAuthorized) {
            return [
                'state' => 'denied',
                'organization_id' => 0,
                'context' => null,
                'eligible' => [],
                'labels' => [],
                'category_access' => $noAccess,
                'suppliers_access' => false,
            ];
        }

        $categoryAccess = [
            'requests' => ProcurementReportService::moduleAccessible($userArray, 'requests'),
            'purchase_orders' => ProcurementReportService::moduleAccessible($userArray, 'purchase_orders'),
            'receipts' => ProcurementReportService::moduleAccessible($userArray, 'receipts'),
        ];
        $suppliersAccess = ProcurementReportService::moduleAccessible($userArray, 'suppliers');

        $rawOrganization = $_GET['organization_id'] ?? null;
        if ($rawOrganization === null || $rawOrganization === '') {
            $enumeration = ProcurementReportService::eligibleMembershipsForCurrentUser();
            $decision = ProcurementReportService::absentSelectionDecision($enumeration['state'], $enumeration['ids']);
            if ($decision['action'] !== 'auto') {
                $eligibleIds = $decision['action'] === 'required' ? $enumeration['ids'] : [];

                return [
                    'state' => $decision['action'] === 'denied' ? 'denied' : 'required',
                    'organization_id' => 0,
                    'context' => null,
                    'eligible' => $eligibleIds,
                    'labels' => self::organizationLabels($eligibleIds),
                    'category_access' => $categoryAccess,
                    'suppliers_access' => $suppliersAccess,
                ];
            }
            $selectedOrganizationId = $decision['organization_id'];
        } else {
            $selectionScope = ProcurementOrganizationScope::resolve($rawOrganization);
            if (($selectionScope['allowed'] ?? false) !== true) {
                $reason = (string)($selectionScope['reason_code'] ?? '');

                return [
                    'state' => $reason === 'invalid_organization_selection' ? 'invalid' : 'denied',
                    'organization_id' => 0,
                    'context' => null,
                    'eligible' => [],
                    'labels' => [],
                    'category_access' => $categoryAccess,
                    'suppliers_access' => $suppliersAccess,
                ];
            }
            $selectionContext = $selectionScope['context'] ?? null;
            $selectedOrganizationId = $selectionContext instanceof \Apps\Platform\Services\OrganizationMembershipContext
                ? $selectionContext->organizationId()
                : 0;
            if ($selectedOrganizationId <= 0) {
                return [
                    'state' => 'denied',
                    'organization_id' => 0,
                    'context' => null,
                    'eligible' => [],
                    'labels' => [],
                    'category_access' => $categoryAccess,
                    'suppliers_access' => $suppliersAccess,
                ];
            }
        }

        $scope = ProcurementOrganizationScope::resolve($selectedOrganizationId);
        $eligible = array_values(array_filter(array_map('intval', (array)($scope['eligible_organization_ids'] ?? [])), static fn (int $id): bool => $id > 0));
        $context = $scope['context'] ?? null;
        $allowed = ($scope['allowed'] ?? false) === true
            && $context instanceof \Apps\Platform\Services\OrganizationMembershipContext
            && $context->organizationId() === $selectedOrganizationId;

        return [
            'state' => $allowed ? 'ready' : 'denied',
            'organization_id' => $selectedOrganizationId,
            'context' => $allowed ? $context : null,
            'eligible' => $eligible,
            'labels' => self::organizationLabels($eligible),
            'category_access' => $categoryAccess,
                    'suppliers_access' => $suppliersAccess,
        ];
    }

    /**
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
            $rows = \App\Core\DB::fetchAll(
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

    private static function positiveQueryId($value): int
    {
        if (!is_string($value) || preg_match('/^[1-9][0-9]*$/', $value) !== 1) {
            return 0;
        }

        $max = (string)PHP_INT_MAX;
        if (strlen($value) > strlen($max) || (strlen($value) === strlen($max) && strcmp($value, $max) > 0)) {
            return 0;
        }

        return (int)$value;
    }

    public static function editSupplier(): void
    {
        Auth::requireAppAccess('procurement');
        Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
        $id = (int)($_POST['supplier_id'] ?? 0);
        if ($id <= 0) {
            self::redirect('/apps/procurement', 'err', 'Invalid supplier id.');
        }

        try {
            self::requirePermission('procurement.manage');
            ProcurementOverviewService::updateSupplier($id, $_POST, (string)(Auth::user()['email'] ?? ''));
            self::redirect('/apps/procurement', 'ok', 'Supplier updated.');
        } catch (\Throwable $e) {
            self::redirect('/apps/procurement', 'err', $e->getMessage());
        }
    }

    public static function createSupplier(): void
    {
        Auth::requireAppAccess('procurement');
        Auth::requireCsrf((string)($_POST['csrf'] ?? ''));

        $supplierName = trim((string)($_POST['supplier_name'] ?? ''));
        if ($supplierName === '') {
            self::redirect('/apps/procurement', 'err', 'Supplier name is required.');
        }

        try {
            self::requirePermission('procurement.manage');
            ProcurementOverviewService::createSupplier($_POST, (string)(Auth::user()['email'] ?? ''));
            self::redirect('/apps/procurement', 'ok', 'Supplier created.');
        } catch (\Throwable $e) {
            self::redirect('/apps/procurement', 'err', $e->getMessage());
        }
    }

    public static function createRequest(): void
    {
        Auth::requireAppAccess('procurement');
        Auth::requireCsrf((string)($_POST['csrf'] ?? ''));

        $qty = (float)($_POST['requested_qty'] ?? 0);
        if ($qty <= 0) {
            self::redirect('/apps/procurement/requests', 'err', 'Requested quantity must be greater than zero.');
        }

        try {
            self::requirePermission('procurement.manage');
            $organizationId = self::requireOrganizationId($_POST['organization_id'] ?? null);
            $_POST['organization_id'] = $organizationId;
            ProcurementOverviewService::createRequest($_POST, (string)(Auth::user()['email'] ?? ''));
            self::redirect('/apps/procurement/requests', 'ok', 'Procurement request created.');
        } catch (\Throwable $e) {
            self::redirect('/apps/procurement/requests', 'err', $e->getMessage());
        }
    }

    public static function intakeManufacturingRequest(): void
    {
        Auth::requireAppAccess('procurement');
        Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
        $demandId = (int)($_POST['demand_id'] ?? 0);
        if ($demandId <= 0) {
            self::redirect('/apps/procurement/requests', 'err', 'Invalid manufacturing demand id.');
        }

        try {
            self::requirePermission('procurement.manage');
            $organizationId = self::requireOrganizationId($_POST['organization_id'] ?? null);
            $result = ProcurementOverviewService::intakeFromManufacturingDemand($demandId, (string)(Auth::user()['email'] ?? ''), $organizationId);
            if ((bool)($result['already_exists'] ?? false)) {
                self::redirect('/apps/procurement/requests', 'ok', 'Manufacturing demand was already linked to an existing procurement request.');
            }
            self::redirect('/apps/procurement/requests', 'ok', 'Manufacturing demand imported into procurement request.');
        } catch (\Throwable $e) {
            self::redirect('/apps/procurement/requests', 'err', $e->getMessage());
        }
    }

    public static function approveRequest(): void
    {
        Auth::requireAppAccess('procurement');
        Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            self::redirect('/apps/procurement/requests', 'err', 'Invalid request id.');
        }

        try {
            self::requirePermission('procurement.approve');
            self::requireRecordOrganizationId(ProcurementOverviewService::requestOrganizationId($id));
            ProcurementOverviewService::setRequestStatusDirect($id, 'approved', (string)(Auth::user()['email'] ?? ''));
            self::redirect('/apps/procurement/requests', 'ok', 'Request approved.');
        } catch (\Throwable $e) {
            self::redirect('/apps/procurement/requests', 'err', $e->getMessage());
        }
    }

    public static function cancelRequest(): void
    {
        Auth::requireAppAccess('procurement');
        Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            self::redirect('/apps/procurement/requests', 'err', 'Invalid request id.');
        }

        try {
            self::requirePermission('procurement.manage');
            self::requireRecordOrganizationId(ProcurementOverviewService::requestOrganizationId($id));
            ProcurementOverviewService::setRequestStatusDirect($id, 'cancelled', (string)(Auth::user()['email'] ?? ''), 'Request cancelled.');
            self::redirect('/apps/procurement/requests', 'ok', 'Request cancelled.');
        } catch (\Throwable $e) {
            self::redirect('/apps/procurement/requests', 'err', $e->getMessage());
        }
    }

    public static function createOrder(): void
    {
        Auth::requireAppAccess('procurement');
        Auth::requireCsrf((string)($_POST['csrf'] ?? ''));

        try {
            self::requirePermission('procurement.manage');
            $linkedRequestId = (int)($_POST['request_id'] ?? 0);
            if ($linkedRequestId > 0) {
                self::requireRecordOrganizationId(ProcurementOverviewService::requestOrganizationId($linkedRequestId));
            }
            ProcurementOverviewService::createOrder($_POST, (string)(Auth::user()['email'] ?? ''));
            self::redirect('/apps/procurement/orders', 'ok', 'Purchase order created.');
        } catch (\Throwable $e) {
            self::redirect('/apps/procurement/orders', 'err', $e->getMessage());
        }
    }

    public static function createOrderFromRequest(): void
    {
        Auth::requireAppAccess('procurement');
        Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
        $requestId = (int)($_POST['request_id'] ?? 0);
        $supplierId = (int)($_POST['supplier_id'] ?? 0);
        $redirectTo = (string)($_POST['redirect_to'] ?? '/apps/procurement/orders');
        if ($redirectTo === '' || strncmp($redirectTo, '/apps/procurement', 17) !== 0) {
            $redirectTo = '/apps/procurement/orders';
        }

        if ($requestId <= 0) {
            self::redirect($redirectTo, 'err', 'Invalid request id.');
        }

        try {
            self::requirePermission('procurement.manage');
            self::requireRecordOrganizationId(ProcurementOverviewService::requestOrganizationId($requestId));
            $result = ProcurementOverviewService::createOrderFromApprovedRequest($requestId, $supplierId > 0 ? $supplierId : null, (string)(Auth::user()['email'] ?? ''));
            if ((bool)($result['already_exists'] ?? false)) {
                self::redirect($redirectTo, 'ok', 'PO already exists for this request.');
            }
            self::redirect($redirectTo, 'ok', 'PO created from approved request.');
        } catch (\Throwable $e) {
            self::redirect($redirectTo, 'err', $e->getMessage());
        }
    }

    public static function issueOrder(): void
    {
        Auth::requireAppAccess('procurement');
        Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            self::redirect('/apps/procurement/orders', 'err', 'Invalid order id.');
        }

        try {
            self::requirePermission('procurement.manage');
            self::requireRecordOrganizationId(ProcurementOverviewService::purchaseOrderOrganizationId($id));
            ProcurementOverviewService::setOrderStatusDirect($id, 'issued', (string)(Auth::user()['email'] ?? ''));
            self::redirect('/apps/procurement/orders', 'ok', 'Purchase order issued.');
        } catch (\Throwable $e) {
            self::redirect('/apps/procurement/orders', 'err', $e->getMessage());
        }
    }

    public static function cancelOrder(): void
    {
        Auth::requireAppAccess('procurement');
        Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            self::redirect('/apps/procurement/orders', 'err', 'Invalid order id.');
        }

        try {
            self::requirePermission('procurement.manage');
            self::requireRecordOrganizationId(ProcurementOverviewService::purchaseOrderOrganizationId($id));
            ProcurementOverviewService::setOrderStatusDirect($id, 'cancelled', (string)(Auth::user()['email'] ?? ''));
            self::redirect('/apps/procurement/orders', 'ok', 'Purchase order cancelled.');
        } catch (\Throwable $e) {
            self::redirect('/apps/procurement/orders', 'err', $e->getMessage());
        }
    }

    public static function createReceipt(): void
    {
        Auth::requireAppAccess('procurement');
        Auth::requireCsrf((string)($_POST['csrf'] ?? ''));

        $qty = (float)($_POST['received_qty'] ?? 0);
        if ($qty <= 0) {
            self::redirect('/apps/procurement/receipts', 'err', 'Received quantity must be greater than zero.');
        }

        try {
            self::requirePermission('procurement.manage');
            self::requireRecordOrganizationId(ProcurementOverviewService::purchaseOrderOrganizationId((int)($_POST['po_id'] ?? 0)));
            ProcurementOverviewService::createReceipt($_POST, (string)(Auth::user()['email'] ?? ''));
            self::redirect('/apps/procurement/receipts', 'ok', 'Receipt created.');
        } catch (\Throwable $e) {
            self::redirect('/apps/procurement/receipts', 'err', $e->getMessage());
        }
    }

    public static function postReceipt(): void
    {
        Auth::requireAppAccess('procurement');
        Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            self::redirect('/apps/procurement/receipts', 'err', 'Invalid receipt id.');
        }

        try {
            self::requirePermission('procurement.manage');
            self::requireRecordOrganizationId(ProcurementOverviewService::receiptOrganizationId($id));
            ProcurementOverviewService::setReceiptStatus($id, 'posted', (string)(Auth::user()['email'] ?? ''));
            self::redirect('/apps/procurement/receipts', 'ok', 'Receipt posted.');
        } catch (\Throwable $e) {
            self::redirect('/apps/procurement/receipts', 'err', $e->getMessage());
        }
    }

    private static function redirect(string $path, string $key, string $message): void
    {
        header('Location: ' . $path . '?' . $key . '=' . rawurlencode($message));
        exit;
    }

    /**
     * Per-action permission gate (Pass 442, Owner-approved package):
     * fail-closed before any service call or write. `procurement.approve`
     * resolves only for platform_admin/admin-role or explicit grants;
     * assignment-based users receive view/manage from Core seeding.
     */
    private static function requirePermission(string $permission): void
    {
        $user = Auth::user();
        if (!is_array($user) || !\App\Core\AclPolicy::can($permission, $user)) {
            throw new \RuntimeException('You do not have permission to perform this action.');
        }
    }

    /**
     * Record-level organization predicate for mutations (Pass 425): the
     * authenticated actor must be a member of the record's organization
     * (same resolver createRequest uses). Legacy null-organization
     * records have no owning organization to enforce and remain governed
     * by app access + CSRF only.
     */
    private static function requireRecordOrganizationId(?int $organizationId): void
    {
        if ($organizationId === null) {
            return;
        }
        self::requireOrganizationId($organizationId);
    }

    private static function requireOrganizationId($raw): int
    {
        $result = ProcurementOrganizationScope::resolve($raw);
        $context = $result['context'] ?? null;
        if (($result['allowed'] ?? false) !== true || !is_object($context) || !method_exists($context, 'organizationId')) {
            throw new \RuntimeException('Authenticated organization context could not be verified.');
        }
        return (int)$context->organizationId();
    }
}
