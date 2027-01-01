<?php

declare(strict_types=1);

namespace Plugins\DailyOrders\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\EntityContext;
use App\Core\View;
use Plugins\DailyOrders\Services\Order360Service;
use Plugins\DailyOrders\Services\DailyOrderReportService;
use Plugins\DailyOrders\DailyOrderService;
use Plugins\Coverage\Services\CoverageService;
use Apps\Catalog\Services\ProductOrganizationScope;
use Plugins\ProductionPlans\Services\ProductionPlanRecordAdmissionService;
use Apps\Manufacturing\Services\OrganizationSelectionInput;
use ZipArchive;

require_once __DIR__ . '/../Services/Order360Service.php';
require_once __DIR__ . '/../Services/DailyOrderReportService.php';
require_once __DIR__ . '/../DailyOrderService.php';
require_once APP_ROOT . '/apps/Catalog/Services/ProductOrganizationScope.php';
require_once APP_ROOT . '/apps/Manufacturing/Services/OrganizationSelectionInput.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/Services/ProductionPlanRecordAdmissionService.php';

/**
 * Responsibility: Module daily-orders surface — list, add/import,
 * and Order360 detail over DailyOrderService with report-service
 * data.
 * Layer: Plugins\DailyOrders\Controllers
 * Dependencies: DailyOrderService, Order360Service (module),
 * DailyOrderReportService, CoverageService, Catalog
 * ProductOrganizationScope, ProductionPlanRecordAdmissionService.
 * Authorization: organization-resolving context on reads/mutations;
 * coverage mutation authority stays with CoverageService.
 * Tables: daily_orders via DailyOrderService.
 */
final class DailyOrdersController
{
    private const IMPORT_MAX_ROWS = 5000;

    public static function index(View $view): void
    {
        $q = trim((string)($_GET['q'] ?? ''));
        $status = trim((string)($_GET['status'] ?? ''));
        $productId = (int)($_GET['product_id'] ?? 0);
        $coverageFilter = strtolower(trim((string)($_GET['coverage'] ?? (string)($_GET['coverage_status'] ?? ''))));
        $fromDate = trim((string)($_GET['from_date'] ?? ''));
        $toDate = trim((string)($_GET['to_date'] ?? ''));

        // Strict admitted-organization scope (customer/order data has no
        // legacy NULL-owned allowance; precedent: DailyOrderReportService).
        // Missing/malformed/empty membership evidence fails closed (1=0).
        $memberships = DailyOrderReportService::eligibleMembershipsForCurrentUser();
        $memberOrganizationIds = [];
        if (($memberships['state'] ?? '') === 'ok') {
            foreach ((array)($memberships['ids'] ?? []) as $candidate) {
                $candidateId = (int)$candidate;
                if ($candidateId > 0) {
                    $memberOrganizationIds[$candidateId] = $candidateId;
                }
            }
        }
        $memberOrganizationIds = array_values($memberOrganizationIds);
        $organizationPredicate = $memberOrganizationIds === []
            ? '1=0'
            : 'p.organization_id IN (' . implode(',', array_fill(0, count($memberOrganizationIds), '?')) . ')';

        $sql = "SELECT d.*, p.parts_name, p.parts_number
                FROM daily_orders d
                INNER JOIN products p ON p.id = d.product_id
                WHERE 1=1 AND {$organizationPredicate}";
        $params = $memberOrganizationIds;

        if ($q !== '') {
            $sql .= " AND (d.customer_name LIKE ? OR p.parts_name LIKE ? OR p.parts_number LIKE ?)";
            $like = '%' . $q . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }
        if ($status !== '') {
            $sql .= ' AND d.status = ?';
            $params[] = $status;
        }
        if ($productId > 0) {
            $sql .= ' AND d.product_id = ?';
            $params[] = $productId;
        }
        if ($coverageFilter !== '') {
            $map = [
                'low' => 'Low',
                'partial' => 'Partial',
                'full' => 'Full',
            ];
            if (isset($map[$coverageFilter])) {
                $sql .= ' AND d.coverage_status = ?';
                $params[] = $map[$coverageFilter];
            }
        }
        if ($fromDate !== '') {
            $sql .= ' AND d.order_date >= ?';
            $params[] = $fromDate;
        }
        if ($toDate !== '') {
            $sql .= ' AND d.order_date <= ?';
            $params[] = $toDate;
        }

        $sql .= ' ORDER BY d.order_date DESC, d.id DESC LIMIT 400';

        $view->render('DailyOrders::index.php', [
            'pageTitle' => 'Daily Orders',
            'rows' => DB::fetchAll($sql, $params),
            'q' => $q,
            'status' => $status,
            'product_id' => $productId,
            'coverage' => $coverageFilter,
            'from_date' => $fromDate,
            'to_date' => $toDate,
            'flash' => self::pullFlash('ok'),
            'error' => self::pullFlash('err'),
        ]);
    }

    public static function addForm(View $view): void
    {
        $view->render('DailyOrders::add.php', [
            'pageTitle' => 'Add Daily Order',
            'products' => self::products(),
            'old' => $_SESSION['daily_orders_old'] ?? [],
            'error' => self::pullFlash('err'),
        ]);
        unset($_SESSION['daily_orders_old']);
    }

    public static function importForm(View $view): void
    {
        $view->render('DailyOrders::import.php', [
            'pageTitle' => 'Import Daily Orders',
            'error' => self::pullFlash('err'),
        ]);
    }

    /**
     * @param array<string,mixed>|null $file
     */
    public static function importUpload(?array $file): void
    {
        if (!is_array($file) || (int)($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            self::flash('err', 'Please select a CSV or Excel file to import.');
            header('Location: /daily-orders/import');
            exit;
        }

        $tmpPath = (string)($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            self::flash('err', 'Upload failed. Please try again.');
            header('Location: /daily-orders/import');
            exit;
        }

        $ext = strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));
        if (!in_array($ext, ['csv', 'xlsx'], true)) {
            self::flash('err', 'Unsupported file type. Use .csv or .xlsx');
            header('Location: /daily-orders/import');
            exit;
        }

        try {
            $rows = $ext === 'xlsx' ? self::readXlsxRows($tmpPath) : self::readCsvRows($tmpPath);
        } catch (\Throwable $e) {
            self::flash('err', 'Unable to read import file: ' . $e->getMessage());
            header('Location: /daily-orders/import');
            exit;
        }

        if (empty($rows)) {
            self::flash('err', 'No rows found in file.');
            header('Location: /daily-orders/import');
            exit;
        }

        if (count($rows) > self::IMPORT_MAX_ROWS) {
            self::flash('err', 'Too many rows. Maximum allowed per import is ' . self::IMPORT_MAX_ROWS . '.');
            header('Location: /daily-orders/import');
            exit;
        }

        $header = array_shift($rows);
        if (!is_array($header)) {
            self::flash('err', 'Header row is missing or invalid.');
            header('Location: /daily-orders/import');
            exit;
        }

        $headerMap = self::buildHeaderMap($header);
        if (!isset($headerMap['order_date']) || !isset($headerMap['customer_name']) || !isset($headerMap['qty'])) {
            self::flash('err', 'Header must include order_date, customer_name, and qty columns.');
            header('Location: /daily-orders/import');
            exit;
        }
        if (!isset($headerMap['product_id']) && !isset($headerMap['parts_number']) && !isset($headerMap['parts_name'])) {
            self::flash('err', 'Header must include product_id, parts_number, or parts_name.');
            header('Location: /daily-orders/import');
            exit;
        }

        $productMaps = self::buildProductLookupMaps();
        $inserted = 0;
        $skipped = 0;
        $reasons = [];
        $affectedProductIds = [];

        $conn = DB::conn();
        $conn->begin_transaction();
        try {
            foreach ($rows as $lineIndex => $row) {
                if (!is_array($row)) {
                    $skipped++;
                    self::collectReason($reasons, $lineIndex + 2, 'Invalid row format.');
                    continue;
                }

                $orderDate = self::cellFromMap($row, $headerMap, ['order_date']);
                $customer = self::cellFromMap($row, $headerMap, ['customer_name']);
                $qtyRaw = self::cellFromMap($row, $headerMap, ['qty']);
                $requiredDate = self::cellFromMap($row, $headerMap, ['required_date']);
                $dispatchDeadline = self::cellFromMap($row, $headerMap, ['dispatch_deadline']);
                $status = self::cellFromMap($row, $headerMap, ['status']);
                $notes = self::cellFromMap($row, $headerMap, ['notes']);

                $orderDate = self::normalizeDate($orderDate);
                $requiredDate = self::normalizeDate($requiredDate);
                $dispatchDeadline = self::normalizeDate($dispatchDeadline);
                $customer = trim($customer);
                $qty = self::parseFloat($qtyRaw);

                $productId = self::resolveProductId($row, $headerMap, $productMaps);

                if ($orderDate === '' || $customer === '' || $qty <= 0 || $productId <= 0) {
                    $skipped++;
                    self::collectReason($reasons, $lineIndex + 2, 'Required values missing or invalid (order_date, customer_name, qty, product).');
                    continue;
                }

                DB::query(
                    'INSERT INTO daily_orders (order_date, required_date, customer_name, product_id, qty, dispatch_deadline, coverage_pct, coverage_status, shortage_qty, planned_supply_qty, status, notes) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)',
                    [
                        $orderDate,
                        $requiredDate,
                        $customer,
                        $productId,
                        $qty,
                        $dispatchDeadline,
                        0.0,
                        'Low',
                        0.0,
                        0.0,
                        $status !== '' ? $status : 'Open',
                        $notes,
                    ]
                );
                $inserted++;
                $affectedProductIds[$productId] = true;
            }

            $conn->commit();
        } catch (\Throwable $e) {
            $conn->rollback();
            self::flash('err', 'Import failed: ' . $e->getMessage());
            header('Location: /daily-orders/import');
            exit;
        }

        self::recalculateCoverage(array_map('intval', array_keys($affectedProductIds)));

        if ($inserted > 0) {
            self::flash('ok', 'Import completed. Inserted ' . $inserted . ' row(s).' . ($skipped > 0 ? ' Skipped ' . $skipped . ' row(s).' : ''));
        } else {
            self::flash('err', 'Import finished with no inserted rows.');
        }

        if ($skipped > 0 && !empty($reasons)) {
            self::flash('err', 'Skipped ' . $skipped . ' row(s): ' . implode(' | ', $reasons));
        }
    }

    public static function create(array $input): void
    {
        $data = self::sanitize($input);
        $_SESSION['daily_orders_old'] = $data;

        if ($data['order_date'] === '' || $data['customer_name'] === '' || $data['product_id'] <= 0 || $data['qty'] <= 0) {
            self::flash('err', 'Order date, customer, product, and qty are required.');
            header('Location: /daily-orders/add');
            exit;
        }

        try {
            $context = EntityContext::fromUser(Auth::user());
            $insertData = [
                'order_date' => $data['order_date'],
                'required_date' => $data['required_date'],
                'customer_name' => $data['customer_name'],
                'product_id' => $data['product_id'],
                'qty' => $data['qty'],
                'dispatch_deadline' => $data['dispatch_deadline'],
                'coverage_pct' => 0.0,
                'coverage_status' => 'Low',
                'shortage_qty' => 0.0,
                'planned_supply_qty' => 0.0,
                'status' => $data['status'],
                'notes' => $data['notes'],
            ];
            DailyOrderService::create($insertData, $context);

            self::recalculateCoverage([$data['product_id']]);

            unset($_SESSION['daily_orders_old']);
            self::flash('ok', 'Daily order created.');
        } catch (\Throwable $e) {
            self::flash('err', 'Create failed: ' . $e->getMessage());
            header('Location: /daily-orders/add');
            exit;
        }
    }

    /**
     * Strict record admission for customer/order reads: the order's product
     * organization must be positively admitted for the current actor.
     * Foreign, NULL-owned and orphaned orders fail closed (null), with no
     * existence distinction for the caller.
     */
    private static function admittedDailyOrder(int $id): ?array
    {
        $memberships = DailyOrderReportService::eligibleMembershipsForCurrentUser();
        if (($memberships['state'] ?? '') !== 'ok') {
            return null;
        }
        $organizationIds = [];
        foreach ((array)($memberships['ids'] ?? []) as $candidate) {
            $candidateId = (int)$candidate;
            if ($candidateId > 0) {
                $organizationIds[$candidateId] = $candidateId;
            }
        }
        if ($organizationIds === []) {
            return null;
        }
        $placeholders = implode(',', array_fill(0, count($organizationIds), '?'));
        $row = DB::fetchOne(
            "SELECT d.* FROM daily_orders d INNER JOIN products p ON p.id = d.product_id
             WHERE d.id = ? AND p.organization_id IN ({$placeholders}) LIMIT 1",
            array_merge([$id], array_values($organizationIds))
        );
        return is_array($row) ? $row : null;
    }

    public static function editForm(View $view, int $id): void
    {
        if ($id <= 0) {
            self::flash('err', 'Invalid daily order id.');
            header('Location: /daily-orders');
            exit;
        }

        $row = self::admittedDailyOrder($id);
        if (!$row) {
            self::flash('err', 'Daily order not found.');
            header('Location: /daily-orders');
            exit;
        }

        $view->render('DailyOrders::edit.php', [
            'pageTitle' => 'Edit Daily Order',
            'row' => $row,
            'products' => self::products(),
            'error' => self::pullFlash('err'),
        ]);
    }

    /**
     * Organization-admitted operational report (OH-MFG-REPORT-EXPORT-01).
     *
     * Admission always runs before any operational retrieval. An absent,
     * invalid or non-member selection never falls back to global records.
     * A query failure renders a localized unavailable state instead of the
     * previous misleading zero-demand summary.
     */
    public static function report(View $view, bool $fragment = false): void
    {
        $report = \Apps\Manufacturing\Services\ModuleReportRegistryService::findActiveReport('manufacturing.daily_orders.overview');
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
            'upcoming' => [],
            'eligible_count' => 0,
            'evidence_unavailable' => false,
        ];

        $context = $admission['context'];
        if ($context !== null) {
            try {
                $organizationId = $context->organizationId();
                $data['summary'] = DailyOrderReportService::summary($organizationId);
                $data['by_status'] = DailyOrderReportService::byStatus($organizationId);
                $data['upcoming'] = DailyOrderReportService::upcoming($organizationId);
                $data['eligible_count'] = DailyOrderReportService::eligibleCount($organizationId);
            } catch (\Throwable) {
                $data['evidence_unavailable'] = true;
                $data['summary'] = null;
                $data['by_status'] = [];
                $data['upcoming'] = [];
                $data['eligible_count'] = 0;
            }
        }

        $view->render('DailyOrders::report.php', $data);
    }

    /**
     * Real CSV download of the complete admitted eligible set
     * (OH-MFG-REPORT-EXPORT-01). Headers are sent only after the rows have
     * been retrieved, so unavailable evidence can never contaminate or
     * masquerade as a CSV response.
     */
    public static function export(): void
    {
        $admission = self::resolveReportAdmission();
        $context = $admission['context'];
        if ($context === null) {
            http_response_code(403);
            echo t(match ($admission['state']) {
                'invalid' => 'manufacturing.organization_selection_invalid',
                'denied' => 'daily_orders.report_organization_denied',
                default => 'daily_orders.report_organization_required',
            });
            return;
        }

        $organizationId = $context->organizationId();
        try {
            $rows = DailyOrderReportService::exportRows($organizationId);
        } catch (\Throwable) {
            http_response_code(503);
            echo t('daily_orders.report_evidence_unavailable');
            return;
        }

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="daily-orders-report-org-' . $organizationId . '.csv"');
        $out = fopen('php://output', 'wb');
        if ($out === false) {
            return;
        }
        fputcsv($out, DailyOrderReportService::csvHeaders(), ',', '"', '');
        foreach ($rows as $row) {
            fputcsv($out, DailyOrderReportService::csvRow(is_array($row) ? $row : [], $organizationId), ',', '"', '');
        }
        fclose($out);
    }

    /**
     * Resolve the selected organization through the existing membership
     * authority. The submitted id is only ever a selection request; the
     * admitted identity comes from the resolved membership context.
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

    public static function order360(View $view, int $id): void
    {
        if ($id <= 0) {
            self::flash('err', 'Invalid daily order id.');
            header('Location: /daily-orders');
            exit;
        }

        $payload = Order360Service::build($id);
        if (!$payload) {
            self::flash('err', 'Daily order not found.');
            header('Location: /daily-orders');
            exit;
        }

        $order = (array)($payload['order'] ?? []);
        $user = \App\Core\Auth::user();
        $currentRole = strtolower(trim((string)($user['role'] ?? '')));
        $view->render('DailyOrders::order_360.php', [
            'pageTitle' => 'Order 360 #' . (int)($order['id'] ?? $id),
            'payload' => $payload,
            'current_role' => $currentRole,
            'error' => self::pullFlash('err'),
            'flash' => self::pullFlash('ok'),
        ]);
    }

    public static function update(array $input): void
    {
        $id = (int)($input['id'] ?? 0);
        $data = self::sanitize($input);

        if ($id <= 0 || $data['order_date'] === '' || $data['customer_name'] === '' || $data['product_id'] <= 0 || $data['qty'] <= 0) {
            self::flash('err', 'Invalid payload.');
            header('Location: /daily-orders');
            exit;
        }

        $existing = DB::fetchOne('SELECT product_id FROM daily_orders WHERE id=? LIMIT 1', [$id]);
        if (!$existing) {
            self::flash('err', 'Daily order not found.');
            header('Location: /daily-orders');
            exit;
        }
        $oldProductId = (int)($existing['product_id'] ?? 0);

        try {
            $context = EntityContext::fromUser(Auth::user());
            $updateData = [
                'order_date' => $data['order_date'],
                'required_date' => $data['required_date'],
                'customer_name' => $data['customer_name'],
                'product_id' => $data['product_id'],
                'qty' => $data['qty'],
                'dispatch_deadline' => $data['dispatch_deadline'],
                'coverage_pct' => 0.0,
                'coverage_status' => 'Low',
                'shortage_qty' => 0.0,
                'planned_supply_qty' => 0.0,
                'status' => $data['status'],
                'notes' => $data['notes'],
            ];
            DailyOrderService::update($id, $updateData, $context, $existing);

            self::recalculateCoverage([$oldProductId, $data['product_id']]);

            self::flash('ok', 'Daily order updated.');
        } catch (\Throwable $e) {
            self::flash('err', 'Update failed: ' . $e->getMessage());
            header('Location: /daily-orders/edit?id=' . $id);
            exit;
        }
    }

    public static function delete(int $id): void
    {
        if ($id <= 0) {
            self::flash('err', 'Invalid daily order id.');
            return;
        }
        $existing = DB::fetchOne('SELECT product_id FROM daily_orders WHERE id=? LIMIT 1', [$id]);
        if (!$existing) {
            self::flash('err', 'Daily order not found.');
            return;
        }

        try {
            $context = EntityContext::fromUser(Auth::user());
            DailyOrderService::delete($id, $context);
            self::recalculateCoverage([(int)($existing['product_id'] ?? 0)]);
            self::flash('ok', 'Daily order deleted.');
        } catch (\Throwable $e) {
            self::flash('err', 'Delete failed: ' . $e->getMessage());
        }
    }

    private static function products(): array
    {
        $memberships = ProductionPlanRecordAdmissionService::eligibleMembershipsForCurrentUser();
        $predicate = ProductionPlanRecordAdmissionService::indexOrganizationPredicate(
            (string)($memberships['state'] ?? ''),
            (array)($memberships['ids'] ?? []),
            ''
        );
        return DB::fetchAll(
            "SELECT id, parts_name, parts_number FROM products WHERE is_active=1 AND {$predicate['sql']} ORDER BY parts_name ASC LIMIT 1000",
            $predicate['params']
        );
    }

    private static function sanitize(array $input): array
    {
        return [
            'order_date' => trim((string)($input['order_date'] ?? '')),
            'required_date' => trim((string)($input['required_date'] ?? '')),
            'customer_name' => trim((string)($input['customer_name'] ?? '')),
            'product_id' => (int)($input['product_id'] ?? 0),
            'qty' => (float)($input['qty'] ?? 0),
            'dispatch_deadline' => trim((string)($input['dispatch_deadline'] ?? '')),
            'status' => trim((string)($input['status'] ?? 'Open')),
            'notes' => trim((string)($input['notes'] ?? '')),
        ];
    }

    /**
     * @return array<int,array<int,string>>
     */
    private static function readCsvRows(string $path): array
    {
        $fh = fopen($path, 'rb');
        if ($fh === false) {
            throw new \RuntimeException('Unable to open CSV file.');
        }

        $rows = [];
        $firstLine = fgets($fh);
        if ($firstLine === false) {
            fclose($fh);
            return [];
        }
        $delimiter = self::detectDelimiter($firstLine);
        rewind($fh);

        while (($line = fgetcsv($fh, 0, $delimiter)) !== false) {
            $rows[] = array_map(static fn ($v) => trim((string)$v), $line);
        }
        fclose($fh);
        return $rows;
    }

    /**
     * @return array<int,array<int,string>>
     */
    private static function readXlsxRows(string $path): array
    {
        if (!class_exists(ZipArchive::class)) {
            throw new \RuntimeException('ZipArchive extension is required for XLSX import.');
        }

        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new \RuntimeException('Could not open XLSX archive.');
        }

        $sharedStrings = self::readSharedStringsFromXlsx($zip);
        $sheetXml = self::readFirstWorksheetXml($zip);
        $zip->close();

        if ($sheetXml === '') {
            return [];
        }

        $xml = simplexml_load_string($sheetXml);
        if ($xml === false || !isset($xml->sheetData)) {
            return [];
        }

        $rows = [];
        foreach ($xml->sheetData->row as $rowNode) {
            $row = [];
            $maxCol = -1;
            foreach ($rowNode->c as $cell) {
                $ref = (string)($cell['r'] ?? '');
                $colIndex = self::columnIndexFromRef($ref);
                if ($colIndex > $maxCol) {
                    $maxCol = $colIndex;
                }

                $type = (string)($cell['t'] ?? '');
                $value = '';
                if ($type === 's') {
                    $sharedIdx = (int)($cell->v ?? 0);
                    $value = (string)($sharedStrings[$sharedIdx] ?? '');
                } elseif ($type === 'inlineStr') {
                    $value = isset($cell->is->t) ? (string)$cell->is->t : '';
                } else {
                    $value = isset($cell->v) ? (string)$cell->v : '';
                }

                if ($colIndex < 0) {
                    $row[] = trim($value);
                } else {
                    $row[$colIndex] = trim($value);
                }
            }

            if ($maxCol >= 0) {
                for ($i = 0; $i <= $maxCol; $i++) {
                    if (!array_key_exists($i, $row)) {
                        $row[$i] = '';
                    }
                }
                ksort($row);
                $rows[] = array_values($row);
            }
        }

        return $rows;
    }

    /**
     * @return array<int,string>
     */
    private static function readSharedStringsFromXlsx(ZipArchive $zip): array
    {
        $xml = $zip->getFromName('xl/sharedStrings.xml');
        if (!is_string($xml) || $xml === '') {
            return [];
        }

        $doc = simplexml_load_string($xml);
        if ($doc === false) {
            return [];
        }

        $strings = [];
        foreach ($doc->si as $si) {
            if (isset($si->t)) {
                $strings[] = (string)$si->t;
                continue;
            }

            $text = '';
            foreach ($si->r as $run) {
                $text .= (string)($run->t ?? '');
            }
            $strings[] = $text;
        }
        return $strings;
    }

    private static function readFirstWorksheetXml(ZipArchive $zip): string
    {
        $firstSheet = '';
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = (string)$zip->getNameIndex($i);
            if (preg_match('#^xl/worksheets/sheet\d+\.xml$#', $name)) {
                $firstSheet = $name;
                break;
            }
        }

        if ($firstSheet === '') {
            return '';
        }

        $xml = $zip->getFromName($firstSheet);
        return is_string($xml) ? $xml : '';
    }

    private static function columnIndexFromRef(string $ref): int
    {
        if ($ref === '') {
            return -1;
        }

        if (!preg_match('/^([A-Z]+)/', strtoupper($ref), $m)) {
            return -1;
        }

        $letters = $m[1];
        $idx = 0;
        $len = strlen($letters);
        for ($i = 0; $i < $len; $i++) {
            $idx = ($idx * 26) + (ord($letters[$i]) - 64);
        }
        return $idx - 1;
    }

    private static function detectDelimiter(string $line): string
    {
        $candidates = [',', ';', "\t", '|'];
        $best = ',';
        $bestCount = -1;
        foreach ($candidates as $delimiter) {
            $count = substr_count($line, $delimiter);
            if ($count > $bestCount) {
                $bestCount = $count;
                $best = $delimiter;
            }
        }
        return $best;
    }

    /**
     * @param array<int,string> $header
     * @return array<string,int>
     */
    private static function buildHeaderMap(array $header): array
    {
        $map = [];
        foreach ($header as $idx => $name) {
            $normalized = self::normalizeHeader($name);
            if ($normalized === '') {
                continue;
            }
            $map[$normalized] = $idx;
        }

        return $map;
    }

    private static function normalizeHeader(string $value): string
    {
        $k = str_replace("\xEF\xBB\xBF", '', $value);
        $k = strtolower(trim($k));
        $k = str_replace([' ', '-', '.'], '_', $k);
        $aliases = [
            'date' => 'order_date',
            'orderdate' => 'order_date',
            'customer' => 'customer_name',
            'client' => 'customer_name',
            'part_number' => 'parts_number',
            'item_code' => 'parts_number',
            'part_name' => 'parts_name',
            'product_name' => 'parts_name',
            'quantity' => 'qty',
            'amount' => 'qty',
            'deadline' => 'dispatch_deadline',
            'delivery_date' => 'required_date',
        ];
        return $aliases[$k] ?? $k;
    }

    /**
     * @return array<string,array<string,int>>
     */
    private static function buildProductLookupMaps(): array
    {
        // Strict admitted-organization scope: import resolution may only
        // select products positively admitted for the current user.
        // Missing/invalid/empty membership evidence fails closed (empty
        // maps -> every row is skipped with the generic reason).
        $memberships = DailyOrderReportService::eligibleMembershipsForCurrentUser();
        $organizationIds = [];
        if (($memberships['state'] ?? '') === 'ok') {
            foreach ((array)($memberships['ids'] ?? []) as $candidate) {
                $candidateId = (int)$candidate;
                if ($candidateId > 0) {
                    $organizationIds[$candidateId] = $candidateId;
                }
            }
        }
        $organizationIds = array_values($organizationIds);
        if ($organizationIds === []) {
            return ['id' => [], 'number' => [], 'name' => []];
        }
        $placeholders = implode(',', array_fill(0, count($organizationIds), '?'));
        $rows = DB::fetchAll(
            "SELECT id, parts_number, parts_name FROM products WHERE organization_id IN ({$placeholders})",
            $organizationIds
        );
        $byId = [];
        $byNumber = [];
        $byName = [];
        $ambiguousNumber = [];
        $ambiguousName = [];
        foreach ($rows as $row) {
            $id = (int)($row['id'] ?? 0);
            if ($id <= 0) {
                continue;
            }
            $byId[(string)$id] = $id;

            $num = strtolower(trim((string)($row['parts_number'] ?? '')));
            if ($num !== '') {
                if (isset($byNumber[$num]) && $byNumber[$num] !== $id) {
                    $ambiguousNumber[$num] = true;
                } else {
                    $byNumber[$num] = $id;
                }
            }

            $name = strtolower(trim((string)($row['parts_name'] ?? '')));
            if ($name !== '') {
                if (isset($byName[$name]) && $byName[$name] !== $id) {
                    $ambiguousName[$name] = true;
                } else {
                    $byName[$name] = $id;
                }
            }
        }
        // Ambiguous within admitted scope: never guess a record.
        foreach (array_keys($ambiguousNumber) as $num) {
            unset($byNumber[$num]);
        }
        foreach (array_keys($ambiguousName) as $name) {
            unset($byName[$name]);
        }
        return ['id' => $byId, 'number' => $byNumber, 'name' => $byName];
    }

    /**
     * @param array<int,string> $row
     * @param array<string,int> $headerMap
     * @param array<string,array<string,int>> $productMaps
     */
    private static function resolveProductId(array $row, array $headerMap, array $productMaps): int
    {
        $directId = self::cellFromMap($row, $headerMap, ['product_id']);
        if ($directId !== '') {
            $id = (int)$directId;
            if ($id > 0 && isset($productMaps['id'][(string)$id])) {
                return $id;
            }
        }

        $partsNumber = strtolower(trim(self::cellFromMap($row, $headerMap, ['parts_number'])));
        if ($partsNumber !== '' && isset($productMaps['number'][$partsNumber])) {
            return (int)$productMaps['number'][$partsNumber];
        }

        $partsName = strtolower(trim(self::cellFromMap($row, $headerMap, ['parts_name'])));
        if ($partsName !== '' && isset($productMaps['name'][$partsName])) {
            return (int)$productMaps['name'][$partsName];
        }

        return 0;
    }

    /**
     * @param array<int,string> $row
     * @param array<string,int> $headerMap
     * @param array<int,string> $keys
     */
    private static function cellFromMap(array $row, array $headerMap, array $keys): string
    {
        foreach ($keys as $key) {
            if (!isset($headerMap[$key])) {
                continue;
            }
            $idx = (int)$headerMap[$key];
            return trim((string)($row[$idx] ?? ''));
        }
        return '';
    }

    private static function normalizeDate(string $raw): string
    {
        $raw = trim($raw);
        if ($raw === '') {
            return '';
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) {
            return $raw;
        }

        if (preg_match('/^\d{4}\/\d{2}\/\d{2}$/', $raw)) {
            return str_replace('/', '-', $raw);
        }

        if (is_numeric($raw)) {
            $excelEpochDays = (float)$raw;
            if ($excelEpochDays > 0) {
                $seconds = (int)round(($excelEpochDays - 25569) * 86400);
                if ($seconds > 0) {
                    return gmdate('Y-m-d', $seconds);
                }
            }
        }

        $ts = strtotime($raw);
        if ($ts !== false) {
            return date('Y-m-d', $ts);
        }

        return '';
    }

    private static function parseFloat(string $raw): float
    {
        $raw = trim($raw);
        if ($raw === '') {
            return 0.0;
        }
        $normalized = str_replace([',', ' '], ['', ''], $raw);
        return is_numeric($normalized) ? (float)$normalized : 0.0;
    }

    /**
     * @param array<int,string> $reasons
     */
    private static function collectReason(array &$reasons, int $line, string $message): void
    {
        if (count($reasons) >= 6) {
            return;
        }
        $reasons[] = 'line ' . $line . ': ' . $message;
    }

    private static function recalculateCoverage(array $productIds): void
    {
        try {
            CoverageService::recalculateForProducts($productIds);
        } catch (\Throwable $e) {
            self::flash('err', 'Coverage refresh failed: ' . $e->getMessage());
        }
    }

    private static function flash(string $key, string $msg): void
    {
        $_SESSION['daily_orders_flash_' . $key] = $msg;
    }

    private static function pullFlash(string $key): string
    {
        $k = 'daily_orders_flash_' . $key;
        $v = (string)($_SESSION[$k] ?? '');
        unset($_SESSION[$k]);
        return $v;
    }
}
