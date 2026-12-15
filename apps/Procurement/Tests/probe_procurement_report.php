<?php
declare(strict_types=1);

/**
 * Database-free probe for OH-PROC-REPORT-01.
 *
 * Exercises the actual ProcurementReportService filter normalization,
 * absent-selection and assignment decisions, exact-decimal parsing,
 * per-category summarization (independent grains, no cross-Product
 * totals, posted vs recorded receipt semantics), and CSV safety, then
 * asserts the shared admission contract (procurement.view + module
 * access + membership), readiness gating without schema initialization,
 * organization-parity predicates, and canonical routes/manifest
 * registration. No database is contacted; authenticated rendering
 * remains deferred qualification. Creator-owned operator visibility is
 * not widened by this report.
 */

$root = dirname(__DIR__, 3);
define('APP_ROOT', $root);
require_once $root . '/apps/Procurement/Services/ProcurementReportService.php';

use Apps\Procurement\Services\ProcurementReportService;

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label) use (&$passed, &$failed): void {
    if ($condition) {
        $passed++;
        echo "PASS: {$label}\n";
        return;
    }
    $failed++;
    echo "FAIL: {$label}\n";
};
$invalidFilters = static function (array $input, string $label) use ($check): void {
    try {
        ProcurementReportService::normalizeFilters($input, '2026-12-15');
        $check(false, $label);
    } catch (\InvalidArgumentException $e) {
        $check($e->getMessage() === 'invalid_filters', $label);
    }
};

// --- Filter normalization (actual function) ---
$filters = ProcurementReportService::normalizeFilters([], '2026-12-15');
$check($filters['from_date'] === '2026-12-02' && $filters['to_date'] === '2026-12-15',
    'default period is the inclusive recent fourteen-day window');
$check($filters['product_id'] === 0 && $filters['request_status'] === '' && $filters['po_status'] === '' && $filters['receipt_status'] === '',
    'absent optional filters normalize to unrestricted');
$filters = ProcurementReportService::normalizeFilters(
    ['from_date' => '2026-12-01', 'to_date' => '2026-12-10', 'product_id' => '21', 'request_status' => 'APPROVED', 'po_status' => 'Issued', 'receipt_status' => 'posted'],
    '2026-12-15'
);
$check($filters === ['from_date' => '2026-12-01', 'to_date' => '2026-12-10', 'product_id' => 21, 'request_status' => 'approved', 'po_status' => 'issued', 'receipt_status' => 'posted'],
    'explicit filters normalize against established status vocabularies');
$invalidFilters(['request_status' => 'pending'], 'unknown request status is invalid');
$invalidFilters(['po_status' => 'shipped'], 'unknown PO status is invalid');
$invalidFilters(['receipt_status' => 'delivered'], 'unknown receipt status is invalid');
$invalidFilters(['product_id' => '21abc'], 'malformed product identity is invalid');
$invalidFilters(['from_date' => '2026-02-30'], 'nonexistent calendar date is invalid');
$invalidFilters(['from_date' => '2020-01-01', 'to_date' => '2026-12-15'], 'oversized period is invalid');

// --- Organization selection + module decisions (actual functions) ---
$check(ProcurementReportService::absentSelectionDecision('ok', [7]) === ['action' => 'auto', 'organization_id' => 7],
    'single eligible organization is auto-admitted for absent selection');
$check(ProcurementReportService::absentSelectionDecision('ok', [7, 9]) === ['action' => 'required', 'organization_id' => 0],
    'multiple eligible organizations require an explicit choice');
$check(ProcurementReportService::absentSelectionDecision('ok', []) === ['action' => 'required', 'organization_id' => 0],
    'no eligible organizations yields the required state');
$check(ProcurementReportService::absentSelectionDecision('malformed', [7]) === ['action' => 'denied', 'organization_id' => 0]
    && ProcurementReportService::absentSelectionDecision('unavailable', []) === ['action' => 'denied', 'organization_id' => 0],
    'malformed or unavailable membership evidence fails closed');

// --- Exact decimal handling (actual functions) ---
$check(ProcurementReportService::decimalCents('123.45') === 12345, 'decimal text parses to exact hundredths');
$check(ProcurementReportService::decimalCents('-1.00') === null && ProcurementReportService::decimalCents(-5) === null,
    'negative quantities are never valid');
$check(ProcurementReportService::decimalCents('9999999999999.99') === null && ProcurementReportService::decimalCents(PHP_INT_MAX) === null,
    'nonrepresentable quantities are rejected before multiplication');
$check(ProcurementReportService::decimalCents(null) === null && ProcurementReportService::decimalCents('1.234') === null,
    'missing and over-precise quantities are not zero evidence');

// --- Category summaries (actual functions) ---
$requests = ProcurementReportService::summarizeRequests([
    ['request_status' => 'draft', 'product_id' => 21, 'requested_qty' => '10.00', 'linked_po_id' => 0],
    ['request_status' => 'approved', 'product_id' => 21, 'requested_qty' => '2.50', 'linked_po_id' => 501],
    ['request_status' => 'approved', 'product_id' => 22, 'requested_qty' => 'bad', 'linked_po_id' => 0],
    ['request_status' => 'mystery', 'product_id' => 22, 'requested_qty' => '1.00', 'linked_po_id' => 0],
]);
$check($requests['by_status'] === ['draft' => 1, 'approved' => 2, 'closed' => 0, 'cancelled' => 0] && $requests['unknown_status_records'] === 1,
    'request counts use the established status vocabulary with unknowns counted');
$check($requests['quantity_by_product'] === ['21' => '12.50', '22' => '1.00'] && $requests['incomplete_quantity_rows'] === 1,
    'requested quantities group by Product with malformed values excluded and counted');
$check($requests['linked_purchase_orders'] === 1, 'linked PO evidence counts only org-parity links');

$orders = ProcurementReportService::summarizeOrders([
    ['po_id' => 501, 'po_status' => 'partial', 'product_id' => 21, 'ordered_qty' => '100.00', 'line_posted_received_qty' => '40.00'],
    ['po_id' => 501, 'po_status' => 'partial', 'product_id' => 22, 'ordered_qty' => '10.00', 'line_posted_received_qty' => '10.00'],
    ['po_id' => 502, 'po_status' => 'issued', 'product_id' => 21, 'ordered_qty' => '5.00', 'line_posted_received_qty' => '0.00'],
]);
$check($orders['total_purchase_orders'] === 2 && $orders['by_status']['partial'] === 1 && $orders['by_status']['issued'] === 1,
    'PO counts are distinct orders, not lines');
$check($orders['ordered_qty_by_product'] === ['21' => '105.00', '22' => '10.00']
    && $orders['outstanding_qty_by_product'] === ['21' => '65.00', '22' => '0.00'],
    'ordered/posted/outstanding quantities stay at line grain per Product');
$check(ProcurementReportService::lineOutstandingText(['ordered_qty' => '10.00', 'line_posted_received_qty' => '12.50']) === '-2.50',
    'over-receipt evidence is reported as negative outstanding, never clamped');
$check(ProcurementReportService::lineOutstandingText(['ordered_qty' => 'bad', 'line_posted_received_qty' => '1.00']) === null,
    'uninterpretable line quantities produce no outstanding figure');

$receipts = ProcurementReportService::summarizeReceipts([
    ['receipt_status' => 'posted', 'product_id' => 21, 'received_qty' => '30.00'],
    ['receipt_status' => 'received', 'product_id' => 21, 'received_qty' => '10.00'],
    ['receipt_status' => 'cancelled', 'product_id' => 21, 'received_qty' => '99.00'],
    ['receipt_status' => 'posted', 'product_id' => 0, 'received_qty' => '2.00'],
], 2);
$check($receipts['recorded_qty_by_product'] === ['(none)' => '2.00', '21' => '40.00']
    && $receipts['posted_qty_by_product'] === ['(none)' => '2.00', '21' => '30.00'],
    'recorded vs posted receipt quantities follow the existing posted contract');
$check($receipts['contradictory_line_rows'] === 2 && $receipts['by_status']['cancelled'] === 1,
    'contradictory line receipts and cancelled receipts are counted, not summed as received');

// --- CSV safety (actual functions) ---
$check(ProcurementReportService::csvSafeText('=SUM(A1)') === "'=SUM(A1)", 'formula-leading text is neutralized');
$check(ProcurementReportService::csvSafeText('Supplier Co') === 'Supplier Co' && ProcurementReportService::csvSafeText('12.50') === '12.50',
    'ordinary text passes through unchanged');
$csvRow = ProcurementReportService::csvRow('purchase_orders', [
    'po_id' => 501, 'po_ref' => '=evil', 'po_status' => 'partial', 'order_date' => '2026-12-10',
    'expected_date' => '2026-12-20', 'supplier_name' => 'Acme', 'request_id' => 71, 'request_ref' => 'REQ-1',
    'line_id' => 9001, 'product_id' => 21, 'parts_number' => 'P-21', 'parts_name' => 'Widget', 'line_status' => 'open',
    'ordered_qty' => '100', 'line_posted_received_qty' => '40.0', 'outstanding_qty' => '60',
], 5);
$check($csvRow[0] === 5 && $csvRow[2] === "'=evil" && $csvRow[14] === '100.00' && $csvRow[16] === '60.00',
    'CSV rows neutralize references, canonicalize quantities, and carry organization identity');
$check(count($csvRow) === count(ProcurementReportService::csvHeaders('purchase_orders')),
    'CSV row width matches headers');

// --- Admission / dataset contracts (source) ---
$service = (string)file_get_contents($root . '/apps/Procurement/Services/ProcurementReportService.php');
$check(!str_contains($service, 'ensureSchema'),
    'report service never initializes schema');
$check(str_contains($service, "'r.organization_id = ?'") && str_contains($service, "'po.organization_id = ?'"),
    'request and order datasets require persisted organization ownership (NULL-owned legacy excluded)');
$check(str_contains($service, 'po.organization_id = r.organization_id'),
    'linked PO evidence requires organization parity with the request');
$check(str_contains($service, 'lx.po_id = rc.po_id'),
    'receipt line references must belong to the same purchase order');
$check(str_contains($service, "\\'posted\\'") || str_contains($service, "=== 'posted'"),
    'posted receipt quantities follow the existing posted-only contract');

$controller = (string)file_get_contents($root . '/apps/Procurement/Controllers/ProcurementDashboardController.php');
$check(str_contains($controller, "AclPolicy::can('procurement.view'"),
    'report admission requires established procurement.view authority');
$check(str_contains($controller, 'moduleAccessible($userArray, \'requests\')')
    && str_contains($controller, 'moduleAccessible($userArray, \'purchase_orders\')')
    && str_contains($controller, 'moduleAccessible($userArray, \'receipts\')'),
    'each report category requires its established module access');
$check(str_contains($controller, 'eligibleMembershipsForCurrentUser()') && str_contains($controller, 'absentSelectionDecision('),
    'absent organization selection enumerates through the existing membership contract');
$check(str_contains($controller, 'readReadiness()'),
    'report and export gate on read readiness without schema initialization');
$check(substr_count($controller, 'resolveReportAdmission()') >= 3,
    'report and export share the one admission resolver');
$admissionStart = strpos($controller, 'function resolveReportAdmission');
$admissionSegment = $admissionStart === false ? '' : substr($controller, $admissionStart, 7000);
$check(!str_contains($admissionSegment, 'procurement.manage') && !str_contains($admissionSegment, 'procurement.approve'),
    'manage/approve permissions are not treated as report substitutes');

$routes = (string)file_get_contents($root . '/apps/Procurement/routes.php');
$check(str_contains($routes, "\$router->get('/apps/procurement/report'") && str_contains($routes, "\$router->get('/apps/procurement/export'"),
    'canonical report and export routes are registered');
$reportRouteStart = strpos($routes, "/apps/procurement/report'");
$reportRouteEnd = strpos($routes, "/apps/procurement/suppliers/edit", $reportRouteStart === false ? 0 : $reportRouteStart);
$reportRouteSegment = ($reportRouteStart !== false && $reportRouteEnd !== false)
    ? substr($routes, $reportRouteStart, $reportRouteEnd - $reportRouteStart)
    : '';
$check(!str_contains($reportRouteSegment, 'ensureSchema'),
    'report/export routes perform no schema initialization');

$manifest = (string)file_get_contents($root . '/apps/Procurement/manifest.json');
$decoded = json_decode($manifest, true);
$check(is_array($decoded) && str_contains($manifest, '/apps/procurement/report') && str_contains($manifest, 'app.procurement.report'),
    'manifest registers the report route and menu entry');

$reportView = (string)file_get_contents($root . '/apps/Procurement/Views/report.php');
$check(!str_contains($reportView, 'DB::'),
    'report view renders prepared evidence without executing SQL');

// --- Locale resources ---
$reportKeys = [
    'proc.report.title', 'proc.report.organization_label', 'proc.report.organization_apply',
    'proc.report.organization_required', 'proc.report.organization_denied', 'proc.report.organization_invalid',
    'proc.report.evidence_unavailable', 'proc.report.filter_invalid', 'proc.report.category_denied',
    'proc.report.period_from', 'proc.report.period_to', 'proc.report.product_label',
    'proc.report.requests_title', 'proc.report.orders_title', 'proc.report.receipts_title',
    'proc.report.requests_period_note', 'proc.report.orders_period_note', 'proc.report.receipts_period_note',
    'proc.report.export_download', 'proc.report.export_truncated', 'proc.report.quantity_note',
    'proc.report.incomplete_note', 'proc.report.empty',
    'proc.report.workspace_requests', 'proc.report.workspace_orders', 'proc.report.workspace_receipts',
];
foreach (['en', 'ja', 'ne'] as $locale) {
    $labels = require $root . '/apps/Procurement/Resources/lang/' . $locale . '.php';
    $labels = is_array($labels) ? $labels : [];
    $missing = [];
    foreach ($reportKeys as $key) {
        if (trim((string)($labels[$key] ?? '')) === '') {
            $missing[] = $key;
        }
    }
    $check($missing === [], $locale . ' Procurement report locale defines every label');
}

// --- Integrity closeout contracts ---
$bigOrders = ProcurementReportService::summarizeOrders([
    ['po_id' => 601, 'po_status' => 'issued', 'product_id' => 21, 'ordered_qty' => '999999999999.99', 'line_posted_received_qty' => '0.00'],
    ['po_id' => 602, 'po_status' => 'issued', 'product_id' => 21, 'ordered_qty' => '999999999999.99', 'line_posted_received_qty' => '0.00'],
]);
$check(($bigOrders['ordered_qty_by_product']['21'] ?? null) === '1999999999999.98'
    && ($bigOrders['outstanding_qty_by_product']['21'] ?? null) === '1999999999999.98',
    'aggregate outstanding beyond single-column capacity is computed from integer cents, never reparsed to zero');
$check(str_contains($service, 'rx.organization_id = po.organization_id'),
    'populated PO request references must exist with organization parity');
$check(str_contains($service, 'lx.po_id = rc.po_id'),
    'posted receipt aggregation requires exact PO/line parity');
$check(str_contains($service, 'discloseLinkedPo') && str_contains($service, 'discloseRequest') && str_contains($service, 'disclosePurchaseOrder'),
    'related-record disclosure is gated per category in datasets');
$check(str_contains($controller, "moduleAccessible(\$userArray, 'suppliers')"),
    'supplier disclosure requires suppliers module access');
$traceStart = strpos((string)file_get_contents($root . '/apps/Procurement/Services/ProcurementOverviewService.php'), 'function ownedOperatorRequestTrace');
$traceSegment = $traceStart === false ? '' : substr((string)file_get_contents($root . '/apps/Procurement/Services/ProcurementOverviewService.php'), $traceStart, 5200);
$check(str_contains($traceSegment, 'po.organization_id = ?') && str_contains($traceSegment, 'po2.organization_id = ?'),
    'operator trace PO selection requires organization parity');
$check(str_contains($traceSegment, 'lx.po_id = rc.po_id'),
    'operator trace receipts require line parity before summation');

// --- Exact purchasing trace contracts ---
$traceInvalid = static function (mixed $value, string $label) use ($check): void {
    try {
        ProcurementReportService::normalizeTraceReference($value);
        $check(false, $label);
    } catch (\InvalidArgumentException $e) {
        $check($e->getMessage() === 'invalid_trace', $label);
    }
};
$check(ProcurementReportService::normalizeTraceReference(' REQ-1001 ') === 'REQ-1001'
    && ProcurementReportService::normalizeTraceReference('') === null
    && ProcurementReportService::normalizeTraceReference(null) === null,
    'trace references normalize strictly with absent staying absent');
$traceInvalid(['REQ-1'], 'array trace reference is invalid, never coerced');
$traceInvalid(str_repeat('x', 61), 'oversized trace reference is invalid');
$traceInvalid("REQ\t1", 'control-character trace reference is invalid');
$check(str_contains($service, 'function exactTrace') && str_contains($service, 'r.organization_id = ?') && str_contains($service, 'po.organization_id = ?'),
    'trace roots require persisted organization admission');
$check(str_contains($controller, 'exactTrace('),
    'report controller resolves exact traces through the shared admission');
$reportView = (string)file_get_contents($root . '/apps/Procurement/Views/report.php');
$check(str_contains($reportView, 'trace_request_ref') && str_contains($reportView, 'trace_po_ref'),
    'preview rows link into the exact trace within the same report');
$check(str_contains($reportView, 'proc.report.trace_back'),
    'trace offers a confined return to the filtered report');
foreach (['en', 'ja', 'ne'] as $locale) {
    $labels = require $root . '/apps/Procurement/Resources/lang/' . $locale . '.php';
    $labels = is_array($labels) ? $labels : [];
    $missing = [];
    foreach (['proc.report.trace_title', 'proc.report.trace_request', 'proc.report.trace_order', 'proc.report.trace_lines', 'proc.report.trace_receipts', 'proc.report.trace_none', 'proc.report.trace_invalid', 'proc.report.trace_denied', 'proc.report.trace_unavailable', 'proc.report.trace_back', 'proc.report.trace_view', 'proc.report.trace_orders_truncated', 'proc.report.trace_receipts_truncated', 'proc.report.trace_lines_truncated'] as $key) {
        if (trim((string)($labels[$key] ?? '')) === '') {
            $missing[] = $key;
        }
    }
    $check($missing === [], $locale . ' trace locale defines every label');
}

// --- Integrity closeout contracts ---
$mixedOrders = ProcurementReportService::summarizeOrders([
    ['po_id' => 701, 'po_status' => 'issued', 'product_id' => 31, 'ordered_qty' => '10.00', 'line_posted_received_qty' => null],
    ['po_id' => 702, 'po_status' => 'issued', 'product_id' => 31, 'ordered_qty' => null, 'line_posted_received_qty' => '4.00'],
    ['po_id' => 703, 'po_status' => 'issued', 'product_id' => 32, 'ordered_qty' => '20.00', 'line_posted_received_qty' => '5.00'],
]);
$check(($mixedOrders['outstanding_qty_by_product']['31'] ?? null) === null
    && ($mixedOrders['outstanding_complete_by_product']['31'] ?? null) === false,
    'outstanding never subtracts independently accumulated partial populations');
$check(($mixedOrders['outstanding_qty_by_product']['32'] ?? null) === '15.00'
    && ($mixedOrders['outstanding_complete_by_product']['32'] ?? null) === true,
    'complete Products still produce exact outstanding balances from mutually valid lines');
$check(str_contains($service, 'Simultaneous roots are ambiguous'),
    'simultaneous request+PO trace roots require explicit consistency validation');
$check(str_contains($service, "'lines_truncated' => \$linesTruncated"),
    'trace line previews disclose truncation instead of implying completeness');
$check(str_contains($service, 'Internal relationship validation is independent of'),
    'PO-rooted trace validation is independent of request disclosure permission');

echo sprintf("Procurement report: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
