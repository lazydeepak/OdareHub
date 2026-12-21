<?php
declare(strict_types=1);

/**
 * Database-free probe for OH-MFG-REPORT-EXPORT-01.
 *
 * Verifies the pure CSV/formula-injection shaping, the three-state
 * organization selection integration, and the source contracts for the
 * organization-admitted Daily Orders report. No database is contacted;
 * rendered HTTP behaviour remains deferred qualification.
 */

$root = dirname(__DIR__, 5);
define('APP_ROOT', $root);
require_once $root . '/apps/Manufacturing/Services/OrganizationSelectionInput.php';
require_once $root . '/apps/Manufacturing/modules/DailyOrders/Services/DailyOrderReportService.php';

use Apps\Manufacturing\Services\OrganizationSelectionInput;
use Plugins\DailyOrders\Services\DailyOrderReportService;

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

// --- Spreadsheet formula-injection protection (actual pure function) ---
$check(DailyOrderReportService::csvSafeText('=SUM(A1)') === "'=SUM(A1)", 'equals-led cell is neutralized');
$check(DailyOrderReportService::csvSafeText('+SUM(A1)') === "'+SUM(A1)", 'plus-led cell is neutralized');
$check(DailyOrderReportService::csvSafeText('-SUM(A1)') === "'-SUM(A1)", 'minus-led text cell is neutralized');
$check(DailyOrderReportService::csvSafeText('@SUM(A1)') === "'@SUM(A1)", 'at-led cell is neutralized');
$check(DailyOrderReportService::csvSafeText('  =SUM(A1)') === "'  =SUM(A1)", 'space-prefixed formula is neutralized');
$check(DailyOrderReportService::csvSafeText("\t=SUM(A1)") === "'\t=SUM(A1)", 'tab-prefixed formula is neutralized');
$check(DailyOrderReportService::csvSafeText("\x01=SUM(A1)") === "'\x01=SUM(A1)", 'control-prefixed formula is neutralized');
$check(DailyOrderReportService::csvSafeText("\r\n@SUM(A1)") === "'\r\n@SUM(A1)", 'CRLF-prefixed formula is neutralized');
$check(DailyOrderReportService::csvSafeText('Normal Customer Ltd') === 'Normal Customer Ltd', 'ordinary text is unchanged');
$check(DailyOrderReportService::csvSafeText('Part-123 Rev B') === 'Part-123 Rev B', 'hyphen inside text is unchanged');
$check(DailyOrderReportService::csvSafeText('A=B') === 'A=B', 'trigger after first character is unchanged');
$check(DailyOrderReportService::csvSafeText('10.00') === '10.00', 'decimal numeric text stays numeric');
$check(DailyOrderReportService::csvSafeText('-5') === '-5', 'negative numeric text stays numeric');
$check(DailyOrderReportService::csvSafeText('') === '', 'empty text stays empty');
$check(DailyOrderReportService::csvSafeText(null) === '', 'null becomes empty text');
$check(DailyOrderReportService::csvSafeText(42) === '42', 'integer stays numeric text');

// --- CSV row shaping (actual pure function) ---
$check(
    DailyOrderReportService::csvHeaders() === [
        'organization_id', 'order_id', 'customer_name', 'order_date', 'required_date',
        'qty', 'shortage_qty', 'coverage_status', 'parts_number', 'parts_name',
    ],
    'CSV headers match the documented export fields'
);
$row = DailyOrderReportService::csvRow([
    'id' => '7',
    'customer_name' => '=evil()',
    'order_date' => '2026-12-14',
    'required_date' => '2026-12-20',
    'qty' => '10.00',
    'shortage_qty' => '2.50',
    'coverage_status' => 'Low',
    'parts_number' => '@part',
    'parts_name' => '  +part name',
], 3);
$check($row === [3, 7, "'=evil()", '2026-12-14', '2026-12-20', '10.00', '2.50', 'Low', "'@part", "'  +part name"],
    'CSV row preserves numerics, encodes text cells and binds the admitted organization');

// --- Actual serialized bytes use standard quoting (explicit empty escape) ---
$nastyRow = DailyOrderReportService::csvRow([
    'id' => 9,
    'customer_name' => "Acme, \"quoted\" \\path\nSecond line",
    'order_date' => '2026-12-14',
    'required_date' => '2026-12-21',
    'qty' => '3.00',
    'shortage_qty' => '0.00',
    'coverage_status' => 'Full',
    'parts_number' => 'x\\"y',
    'parts_name' => '=cmd',
], 4);
$stream = fopen('php://temp', 'r+');
fputcsv($stream, DailyOrderReportService::csvHeaders(), ',', '"', '');
fputcsv($stream, $nastyRow, ',', '"', '');
rewind($stream);
$bytes = stream_get_contents($stream);
rewind($stream);
$parsedHeaders = fgetcsv($stream, 0, ',', '"', '');
$parsedRow = fgetcsv($stream, 0, ',', '"', '');
fclose($stream);
$check($parsedHeaders === DailyOrderReportService::csvHeaders(),
    'serialized headers round-trip through a standard CSV parser');
$check($parsedRow === array_map('strval', $nastyRow),
    'serialized row with commas, quotes, backslash, line break and formula prefix round-trips exactly');
$check(is_string($bytes) && str_contains($bytes, '""quoted""'),
    'embedded quotes are doubled per standard CSV, not backslash-escaped');
$check(is_string($bytes) && str_contains($bytes, 'x\\""y'),
    'backslash before a quote stays literal and the quote is doubled (no proprietary escape)');
$check(is_string($bytes) && str_contains($bytes, "'=cmd"),
    'formula-triggering cell remains neutralized in serialized bytes');

// --- Three-state organization selection (existing shared parser) ---
$check(OrganizationSelectionInput::selectedId(OrganizationSelectionInput::parse(null)) === null
    && !OrganizationSelectionInput::isInvalid(OrganizationSelectionInput::parse(null)),
    'absent selection stays absent');
$check(OrganizationSelectionInput::selectedId(OrganizationSelectionInput::parse('')) === null
    && !OrganizationSelectionInput::isInvalid(OrganizationSelectionInput::parse('')),
    'empty selection stays absent, not invalid');
$check(OrganizationSelectionInput::selectedId(OrganizationSelectionInput::parse('0')) === null
    && !OrganizationSelectionInput::isInvalid(OrganizationSelectionInput::parse('0')),
    'zero sentinel stays absent');
$check(OrganizationSelectionInput::selectedId(OrganizationSelectionInput::parse('5')) === 5,
    'valid selection yields its id');
foreach (['abc', '05', '-1', '5.5', ' 5'] as $malformed) {
    $parsed = OrganizationSelectionInput::parse($malformed);
    $check(OrganizationSelectionInput::isInvalid($parsed)
        && OrganizationSelectionInput::selectedId($parsed) === null,
        'malformed selection is invalid and never selected: ' . var_export($malformed, true));
}

// --- Service source contracts ---
$serviceSource = (string)file_get_contents($root . '/apps/Manufacturing/modules/DailyOrders/Services/DailyOrderReportService.php');
$check(substr_count($serviceSource, 'p.organization_id = ?') === 4,
    'all four report queries carry the parameterized organization predicate');
$check(substr_count($serviceSource, 'OPEN_STATUS_EXCLUSIONS') === 4,
    'open-status exclusion is shared by summary, list and count only (status distribution keeps all statuses)');
$check(str_contains($serviceSource, 'public const PREVIEW_LIMIT = 20'), 'preview limit is the documented 20');
$check(str_contains($serviceSource, 'return self::upcoming($organizationId, 0);'),
    'export retrieves the complete admitted set without the preview limit');
$summaryStart = strpos($serviceSource, 'public static function summary');
$summaryEnd = strpos($serviceSource, 'public static function byStatus', $summaryStart === false ? 0 : $summaryStart);
$summarySource = ($summaryStart !== false && $summaryEnd !== false && $summaryEnd > $summaryStart)
    ? substr($serviceSource, $summaryStart, $summaryEnd - $summaryStart)
    : '';
$check($summarySource !== '' && !str_contains($summarySource, 'catch'),
    'summary query never swallows failure into a zero-demand result (widget enumeration catch is scoped to membership evidence)');

// --- Controller source contracts ---
$controllerSource = (string)file_get_contents($root . '/apps/Manufacturing/modules/DailyOrders/Controllers/DailyOrdersController.php');
$admissionStart = strpos($controllerSource, 'function resolveReportAdmission');
$admissionEnd = strpos($controllerSource, 'public static function order360', $admissionStart === false ? 0 : $admissionStart);
$admission = ($admissionStart !== false && $admissionEnd !== false)
    ? substr($controllerSource, $admissionStart, $admissionEnd - $admissionStart)
    : '';
$check(str_contains($admission, 'OrganizationSelectionInput::parse'), 'admission parses the strict three-state selection');
$check(str_contains($admission, 'ProductOrganizationScope::resolve'), 'admission resolves membership through the existing Products-owned scope');
$check(!str_contains($admission, 'allowsLegacyBranch'), 'admission never falls back to the legacy/global branch');

$exportStart = strpos($controllerSource, 'public static function export()');
$exportEnd = strpos($controllerSource, 'function resolveReportAdmission', $exportStart === false ? 0 : $exportStart);
$export = ($exportStart !== false && $exportEnd !== false)
    ? substr($controllerSource, $exportStart, $exportEnd - $exportStart)
    : '';
$admissionPos = strpos($export, 'resolveReportAdmission()');
$rowsPos = strpos($export, 'DailyOrderReportService::exportRows');
$headerPos = strpos($export, "header('Content-Type: text/csv");
$check($admissionPos !== false && $rowsPos !== false && $admissionPos < $rowsPos,
    'export admission runs before operational retrieval');
$check($rowsPos !== false && $headerPos !== false && $rowsPos < $headerPos,
    'CSV headers are sent only after rows are retrieved');
$check(str_contains($export, 'http_response_code(503)'), 'unavailable evidence suppresses the download');
$check(str_contains($export, 'http_response_code(403)'), 'unadmitted selection is rejected before any CSV output');
$check(substr_count($export, '\', \'"\', \'\')') === 2,
    'both fputcsv calls pass the explicit empty escape argument');
$check(str_contains($controllerSource, "'evidence_unavailable' => true")
    || str_contains($controllerSource, "['evidence_unavailable'] = true"),
    'report distinguishes unavailable evidence from a genuine empty result');

// --- Route wiring ---
$routesSource = (string)file_get_contents($root . '/apps/Manufacturing/modules/DailyOrders/routes.php');
$check(str_contains($routesSource, 'DailyOrdersController::report($view)'), 'canonical report route uses the controller');
$check(str_contains($routesSource, 'DailyOrdersController::export()'), 'canonical export route uses the controller download');
$check(!str_contains($routesSource, 'export.php'), 'export route no longer renders the placeholder view');
$check(str_contains($routesSource, "'/apps/manufacturing/daily-orders/report'")
    && str_contains($routesSource, "'/apps/manufacturing/daily-orders/export'"),
    'canonical report and export routes are retained');
$check(str_contains($routesSource, "'/daily-orders/report'")
    && str_contains($routesSource, "'/daily-orders/export'"),
    'compatibility alias redirects are retained');

// --- View contracts ---
$viewSource = (string)file_get_contents($root . '/apps/Manufacturing/modules/DailyOrders/Views/report.php');
$check(!str_contains($viewSource, 'DB::'), 'report view contains no database queries');
$check(str_contains($viewSource, 'action="/apps/manufacturing/daily-orders/report"'),
    'selector posts to the canonical report route');
$check(str_contains($viewSource, '/apps/manufacturing/daily-orders/export?organization_id='),
    'export action preserves the selected organization');

// --- Print controls and styles (OH-MFG-DAILY-REPORT-PRINT-01) ---
$check(str_contains($viewSource, '@media print') && str_contains($viewSource, '.no-print'),
    'report view declares print-only styles that hide marked controls');
$check(str_contains($viewSource, 'onclick="window.print()"')
    && str_contains($viewSource, 'common.print_page'),
    'report view offers a localized Print action');
$check(str_contains($viewSource, '<div class="card no-print">')
    && str_contains($viewSource, 'module-header-actions no-print')
    && str_contains($viewSource, 'ui-block no-print'),
    'organization form, back navigation and export/print controls are hidden in print');
$check(str_contains($viewSource, 'action="/apps/manufacturing/daily-orders/report"')
    && str_contains($viewSource, '/apps/manufacturing/daily-orders/export?organization_id='),
    'print styling leaves the canonical filter and CSV URLs unchanged');
$check(!str_contains($viewSource, 'DB::') && !str_contains($viewSource, 'SELECT '),
    'print styling adds no SQL to the report view');
$check(str_contains($viewSource, 'daily_orders.report_preview_note')
    && str_contains($viewSource, 'daily_orders.report_export_coverage'),
    'preview limit and export coverage are distinguished in the view');
$check(str_contains($viewSource, 'daily_orders.report_legacy_excluded'),
    'legacy no-organization exclusion is disclosed');
$check(str_contains($viewSource, 'daily_orders.report_evidence_unavailable'),
    'unavailable evidence state is presented distinctly from empty results');

// --- Registry declaration / placeholder retirement ---
$manifest = json_decode((string)file_get_contents($root . '/apps/Manufacturing/modules/DailyOrders/plugin.json'), true);
$declaration = [];
foreach ((array)($manifest['reports'] ?? []) as $candidate) {
    if (is_array($candidate) && ($candidate['report_key'] ?? '') === 'manufacturing.daily_orders.overview') {
        $declaration = $candidate;
        break;
    }
}
$check($declaration !== [], 'report declaration remains discoverable');
$check(($declaration['permission'] ?? '') === 'app.manufacturing.access',
    'declared report permission contract is unchanged');
$check(($declaration['export_view'] ?? '') === 'Views/export.php',
    'export_view declaration retained for the registry/gate contract (placeholder bypassed by the route, as in ProductionEntries)');
$check(file_exists($root . '/apps/Manufacturing/modules/DailyOrders/Views/export.php'),
    'declared export view file exists for registry consumers while the route delivers the CSV');

// --- Owner locale resources ---
$required = [
    'daily_orders.report_organization_label',
    'daily_orders.report_organization_apply',
    'daily_orders.report_organization_required',
    'daily_orders.report_organization_denied',
    'daily_orders.report_evidence_unavailable',
    'daily_orders.report_scope_label',
    'daily_orders.report_owner_label',
    'daily_orders.report_scope_key_label',
    'daily_orders.report_legacy_excluded',
    'daily_orders.report_export_download',
    'daily_orders.report_export_coverage',
    'daily_orders.report_preview_note',
    'daily_orders.report_eligible_orders',
    'daily_orders.report_open_orders',
    'daily_orders.report_total_qty',
    'daily_orders.report_shortage_qty',
    'daily_orders.report_due_today',
    'daily_orders.report_due_7day',
    'daily_orders.report_low_coverage',
    'daily_orders.report_full_coverage',
    'daily_orders.report_count_label',
    'daily_orders.report_no_orders',
    'daily_orders.report_no_upcoming',
    'daily_orders.report_order_label',
    'daily_orders.report_customer_label',
    'daily_orders.report_part_label',
    'daily_orders.report_required_label',
    'daily_orders.report_qty_label',
    'daily_orders.report_shortage_label',
    'daily_orders.report_coverage_label',
];
foreach (['en', 'ja', 'ne'] as $locale) {
    $labels = require $root . '/apps/Manufacturing/modules/DailyOrders/Resources/lang/' . $locale . '.php';
    $labels = is_array($labels) ? $labels : [];
    $missing = array_values(array_filter($required, static fn(string $key): bool => trim((string)($labels[$key] ?? '')) === ''));
    $check($missing === [], $locale . ' owner locale defines every new report label');
}

echo sprintf("Daily Orders report export: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
