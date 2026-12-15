<?php
declare(strict_types=1);

/**
 * Database-free probe for OH-MFG-QUEUE-REPORT-01.
 *
 * Verifies pure CSV/formula-injection shaping and serialized bytes, the
 * preserved queue query definitions with the admitted-organization
 * predicate, and canonical/alias route contracts. No database is contacted;
 * rendered HTTP behaviour remains deferred qualification.
 */

$root = dirname(__DIR__, 5);
define('APP_ROOT', $root);
require_once $root . '/apps/Manufacturing/Services/OrganizationSelectionInput.php';
require_once $root . '/apps/Manufacturing/modules/ProductionQueue/Services/ProductionQueueReportService.php';

use Apps\Manufacturing\Services\OrganizationSelectionInput;
use Plugins\ProductionQueue\Services\ProductionQueueReportService;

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
$check(ProductionQueueReportService::csvSafeText('=SUM(A1)') === "'=SUM(A1)", 'equals-led cell is neutralized');
$check(ProductionQueueReportService::csvSafeText('+cmd') === "'+cmd", 'plus-led cell is neutralized');
$check(ProductionQueueReportService::csvSafeText('  @cmd') === "'  @cmd", 'space-prefixed at-led cell is neutralized');
$check(ProductionQueueReportService::csvSafeText("\t-cmd") === "'\t-cmd", 'tab-prefixed minus-led cell is neutralized');
$check(ProductionQueueReportService::csvSafeText("\x02=cmd") === "'\x02=cmd", 'control-prefixed formula is neutralized');
$check(ProductionQueueReportService::csvSafeText('M-01 Heavy Duty') === 'M-01 Heavy Duty', 'ordinary machine text is unchanged');
$check(ProductionQueueReportService::csvSafeText('10.00') === '10.00', 'decimal numeric text stays numeric');
$check(ProductionQueueReportService::csvSafeText('-5') === '-5', 'negative numeric text stays numeric');
$check(ProductionQueueReportService::csvSafeText('') === '', 'empty text stays empty');

// --- CSV headers / row shaping (actual pure functions) ---
$check(
    ProductionQueueReportService::csvHeaders() === [
        'organization_id', 'production_plan_id', 'plan_date', 'sequence_no', 'machine_id',
        'machine_no', 'machine_name', 'parts_number', 'parts_name',
        'planned_qty', 'shortage_qty', 'coverage_pct', 'status', 'approval_status',
    ],
    'CSV headers match the documented export fields'
);
$row = ProductionQueueReportService::csvRow([
    'id' => '42',
    'plan_date' => '2026-12-20',
    'sequence_no' => '2',
    'machine_id' => '7',
    'machine_no' => 'M-07',
    'machine_name' => '=evil()',
    'parts_number' => 'P-100',
    'parts_name' => '  +Bracket',
    'planned_qty' => '250.00',
    'shortage_qty' => '12.50',
    'coverage_pct' => '95.0',
    'status' => 'Planned',
    'approval_status' => 'Approved',
], 3);
$check($row === [3, 42, '2026-12-20', '2', '7', 'M-07', "'=evil()", 'P-100', "'  +Bracket", '250.00', '12.50', '95.0', 'Planned', 'Approved'],
    'CSV row preserves numerics, encodes text cells and binds the admitted organization');
$missingRefs = ProductionQueueReportService::csvRow(['id' => 5], 3);
$check($missingRefs[4] === '' && $missingRefs[7] === '' && $missingRefs[8] === '',
    'missing machine/product references serialize as empty honest cells');

// --- Actual serialized bytes (standard quoting, explicit empty escape) ---
$nastyRow = ProductionQueueReportService::csvRow([
    'id' => 9,
    'plan_date' => '2026-12-21',
    'sequence_no' => 1,
    'machine_id' => null,
    'machine_no' => "M\"x",
    'machine_name' => "Line1\nLine2 \\path",
    'parts_number' => 'x\\"y',
    'parts_name' => '@cmd',
    'planned_qty' => '10.00',
    'shortage_qty' => '0.00',
    'coverage_pct' => '100',
    'status' => 'InProgress',
    'approval_status' => null,
], 4);
$stream = fopen('php://temp', 'r+');
fputcsv($stream, ProductionQueueReportService::csvHeaders(), ',', '"', '');
fputcsv($stream, $nastyRow, ',', '"', '');
rewind($stream);
$bytes = stream_get_contents($stream);
rewind($stream);
$parsedHeaders = fgetcsv($stream, 0, ',', '"', '');
$parsedRow = fgetcsv($stream, 0, ',', '"', '');
fclose($stream);
$check($parsedHeaders === ProductionQueueReportService::csvHeaders(), 'serialized headers round-trip through a standard CSV parser');
$check($parsedRow === array_map('strval', $nastyRow), 'serialized row with commas/quotes/backslash/line-break/formula round-trips exactly');
$check(is_string($bytes) && str_contains($bytes, 'x\\""y'), 'backslash before a quote stays literal with doubled quoting (no proprietary escape)');
$check(is_string($bytes) && str_contains($bytes, "'@cmd"), 'formula-triggering cell remains neutralized in serialized bytes');

// --- Three-state organization selection (existing shared parser) ---
$check(OrganizationSelectionInput::selectedId(OrganizationSelectionInput::parse(null)) === null
    && !OrganizationSelectionInput::isInvalid(OrganizationSelectionInput::parse(null)), 'absent selection stays absent');
$check(OrganizationSelectionInput::selectedId(OrganizationSelectionInput::parse('5')) === 5, 'valid selection yields its id');
foreach (['abc', '05', '-1'] as $malformed) {
    $parsed = OrganizationSelectionInput::parse($malformed);
    $check(OrganizationSelectionInput::isInvalid($parsed) && OrganizationSelectionInput::selectedId($parsed) === null,
        'malformed selection is invalid and never selected: ' . $malformed);
}

// --- Service definition contracts ---
$serviceSource = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionQueue/Services/ProductionQueueReportService.php');
$check(substr_count($serviceSource, 'pp.organization_id = ?') === 6,
    'all six report/export queries carry the admitted persisted plan organization predicate');
$check(str_contains($serviceSource, 'public const WINDOW_DAYS = 14')
    && str_contains($serviceSource, 'public const FOCUS_DAYS = 2')
    && str_contains($serviceSource, 'public const FOCUS_LIMIT = 30')
    && str_contains($serviceSource, 'public const MACHINE_LIMIT = 15'),
    'documented window and preview limits are the preserved constants');
$statusStart = strpos($serviceSource, 'function byStatus');
$machineStart = strpos($serviceSource, 'function byMachine');
$byStatusSource = ($statusStart !== false && $machineStart !== false && $machineStart > $statusStart)
    ? substr($serviceSource, $statusStart, $machineStart - $statusStart)
    : '';
$check($byStatusSource !== '' && !str_contains($byStatusSource, 'NOT IN'),
    'status distribution keeps covering all statuses (no open-plan restriction)');
$check(substr_count($serviceSource, 'OPEN_STATUS_EXCLUSIONS') === 6,
    'open-status exclusion (definition + summary, machine, focus, count and export uses only)');
$check(str_contains($serviceSource, "DATE_ADD(CURDATE(), INTERVAL ' . self::WINDOW_DAYS . ' DAY)"),
    'planning window predicate is today through today + 14 days');
$check(str_contains($serviceSource, 'LEFT JOIN products p ON p.id = pp.product_id'),
    'focus/export preserve plan evidence when the Product reference is missing');
$summaryStart = strpos($serviceSource, 'public static function summary');
$summaryEnd = strpos($serviceSource, 'public static function byStatus', $summaryStart === false ? 0 : $summaryStart);
$summarySource = ($summaryStart !== false && $summaryEnd !== false && $summaryEnd > $summaryStart)
    ? substr($serviceSource, $summaryStart, $summaryEnd - $summaryStart)
    : '';
$check($summarySource !== '' && !str_contains($summarySource, 'catch'), 'summary query never swallows failure into an empty queue (widget enumeration catch is scoped to membership evidence)');

// --- Controller source contracts ---
$controllerSource = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionQueue/Controllers/ProductionQueueController.php');
$check(str_contains($controllerSource, 'OrganizationSelectionInput::parse')
    && str_contains($controllerSource, 'ProductOrganizationScope::resolve'),
    'admission reuses the strict parser and existing membership resolver');
$reportPos = strpos($controllerSource, 'resolveReportAdmission()');
$summaryPos = strpos($controllerSource, 'ProductionQueueReportService::summary');
$check($reportPos !== false && $summaryPos !== false && $reportPos < $summaryPos,
    'report admission runs before operational retrieval');
$exportPos = strpos($controllerSource, 'public static function export()');
$exportSource = $exportPos !== false ? substr($controllerSource, $exportPos) : '';
$admissionPos = strpos($exportSource, 'resolveReportAdmission()');
$rowsPos = strpos($exportSource, 'ProductionQueueReportService::exportRows');
$headerPos = strpos($exportSource, "header('Content-Type: text/csv");
$check($admissionPos !== false && $rowsPos !== false && $admissionPos < $rowsPos,
    'export admission runs before operational retrieval');
$check($rowsPos !== false && $headerPos !== false && $rowsPos < $headerPos,
    'CSV headers are sent only after rows are retrieved');
$check(substr_count($exportSource, '\', \'"\', \'\')') === 2,
    'both fputcsv calls pass the explicit empty escape argument');
$check(str_contains($exportSource, 'http_response_code(403)') && str_contains($exportSource, 'http_response_code(503)'),
    'unadmitted selection and unavailable evidence suppress the download distinctly');
$check(str_contains($controllerSource, "['evidence_unavailable'] = true"),
    'report distinguishes unavailable evidence from a genuine empty queue');

// --- Route contracts ---
$routesSource = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionQueue/routes.php');
$check(str_contains($routesSource, "'/apps/manufacturing/production-queue/report'")
    && str_contains($routesSource, "'/apps/manufacturing/production-queue/export'"),
    'canonical report and export routes are registered');
$check(str_contains($routesSource, "'/production-queue/report'")
    && str_contains($routesSource, "'/production-queue/export'"),
    'short-path compatibility aliases are retained');
$check(str_contains($routesSource, 'ProductionQueueController::report($view)')
    && str_contains($routesSource, 'ProductionQueueController::export()'),
    'report and export routes use the controller');
$check(!str_contains($routesSource, 'export.php'), 'export route no longer renders the placeholder view');
$check(substr_count($routesSource, "requireAppAccess('manufacturing')") >= 2,
    'existing application-access requirement remains on canonical handlers');

// --- View contracts ---
$viewSource = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionQueue/Views/report.php');
$check(!str_contains($viewSource, 'DB::'), 'report view contains no database queries');
$check(str_contains($viewSource, 'action="/apps/manufacturing/production-queue/report"'),
    'selector posts to the canonical report route');
$check(str_contains($viewSource, '/apps/manufacturing/production-queue/export?organization_id='),
    'export action preserves the selected organization');
$check(str_contains($viewSource, '/apps/manufacturing/production-plans/edit?id='),
    'focus plans link to the canonical admitted plan destination');
$check(!str_contains($viewSource, '/production-plans/<?='),
    'broken /production-plans/{id} focus links are removed');
$check(str_contains($viewSource, 'production_queue.report_preview_note')
    && str_contains($viewSource, 'production_queue.report_export_coverage')
    && str_contains($viewSource, 'production_queue.report_legacy_excluded'),
    'preview limit, export coverage and legacy exclusion are disclosed');
$check(str_contains($viewSource, 'production_queue.report_machine_note'),
    'machine figures are labeled as scheduled volume, not availability');

// --- Registry declaration retained ---
$manifest = json_decode((string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionQueue/plugin.json'), true);
$declaration = [];
foreach ((array)($manifest['reports'] ?? []) as $candidate) {
    if (is_array($candidate) && ($candidate['report_key'] ?? '') === 'manufacturing.production_queue.overview') {
        $declaration = $candidate;
        break;
    }
}
$check($declaration !== [] && ($declaration['permission'] ?? '') === 'app.manufacturing.access',
    'report declaration and permission contract remain intact');
$check(($declaration['export_view'] ?? '') === 'Views/export.php'
    && file_exists($root . '/apps/Manufacturing/modules/ProductionQueue/Views/export.php'),
    'export_view declaration retained for the registry/gate contract while the route bypasses the placeholder');

// --- Owner locale resources ---
$required = [
    'production_queue.report_title',
    'production_queue.report_description',
    'production_queue.report_key_label',
    'production_queue.report_owner_label',
    'production_queue.report_scope_key_label',
    'production_queue.report_unavailable_message',
    'production_queue.report_organization_label',
    'production_queue.report_organization_apply',
    'production_queue.report_organization_required',
    'production_queue.report_organization_denied',
    'production_queue.report_evidence_unavailable',
    'production_queue.report_scope_label',
    'production_queue.report_legacy_excluded',
    'production_queue.report_export_download',
    'production_queue.report_export_coverage',
    'production_queue.report_preview_note',
    'production_queue.report_eligible_plans',
    'production_queue.report_window_note',
    'production_queue.report_snapshot_title',
    'production_queue.report_queued_plans',
    'production_queue.report_today',
    'production_queue.report_tomorrow',
    'production_queue.report_due_7day',
    'production_queue.report_planned_qty',
    'production_queue.report_shortage_qty',
    'production_queue.report_low_coverage',
    'production_queue.report_full_coverage',
    'production_queue.report_draft',
    'production_queue.report_approved',
    'production_queue.report_distribution_title',
    'production_queue.report_by_status_title',
    'production_queue.report_by_machine_title',
    'production_queue.report_count_label',
    'production_queue.report_machine_label',
    'production_queue.report_plans_label',
    'production_queue.report_qty_label',
    'production_queue.report_none',
    'production_queue.report_machine_note',
    'production_queue.report_focus_title',
    'production_queue.report_no_plans',
    'production_queue.report_col_plan',
    'production_queue.report_col_date',
    'production_queue.report_col_sequence',
    'production_queue.report_col_machine',
    'production_queue.report_col_part',
    'production_queue.report_col_qty',
    'production_queue.report_col_shortage',
    'production_queue.report_col_coverage',
    'production_queue.report_col_status',
];
foreach (['en', 'ja', 'ne'] as $locale) {
    $labels = require $root . '/apps/Manufacturing/modules/ProductionQueue/Resources/lang/' . $locale . '.php';
    $labels = is_array($labels) ? $labels : [];
    $missing = array_values(array_filter($required, static fn(string $key): bool => trim((string)($labels[$key] ?? '')) === ''));
    $check($missing === [], $locale . ' owner locale defines every new report label');
}

echo sprintf("ProductionQueue report export: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
