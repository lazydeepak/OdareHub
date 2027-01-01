<?php
declare(strict_types=1);

/**
 * Database-free probe for OH-MFG-PLAN-REPORT-01.
 *
 * Verifies the pure schedule definition helpers (window bounds, grouping
 * flattening, CSV shaping/serialization) and the cross-surface source
 * contracts: shared admitted definition for report/print/PDF/CSV, declared
 * permission enforcement on module report routes, preserved route gates.
 * No database is contacted and no PDF is generated; rendered/physical
 * print behaviour remains deferred qualification.
 */

$root = dirname(__DIR__, 5);
define('APP_ROOT', $root);
require_once $root . '/apps/Manufacturing/Services/OrganizationSelectionInput.php';
require_once $root . '/apps/Manufacturing/modules/ProductionPlans/Services/ProductionPlanScheduleReportService.php';

use Apps\Manufacturing\Services\OrganizationSelectionInput;
use Plugins\ProductionPlans\Services\ProductionPlanScheduleReportService as Schedule;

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

// --- Exact date window: today through today + 13 days inclusive (14 dates) ---
[$start, $end] = Schedule::windowBounds();
$check($start === date('Y-m-d'), 'window starts today');
$check((int)((strtotime($end) - strtotime($start)) / 86400) === 13,
    'window ends today + 13 days (14 calendar dates, distinct from ProductionQueue +14)');
$check(Schedule::END_OFFSET_DAYS === 13, 'end offset constant remains the preserved ProductionPlans definition');

// --- Group flattening preserves established ordering ---
$groups = [
    ['machine_id' => 2, 'rows' => [['id' => 20], ['id' => 21]]],
    ['machine_id' => 1, 'rows' => [['id' => 10]]],
    ['machine_id' => 3, 'rows' => []],
];
$check(array_map(static fn(array $r): int => (int)$r['id'], Schedule::flattenGroups($groups)) === [20, 21, 10],
    'flattening preserves group then row order and skips empty groups/malformed rows');

// --- CSV shaping (actual pure functions) ---
$check(
    Schedule::csvHeaders() === [
        'organization_id', 'production_plan_id', 'plan_date', 'sequence_no', 'machine_id',
        'machine_no', 'machine_name', 'parts_number', 'parts_name',
        'planned_qty', 'status', 'approval_status', 'added_by', 'reference_doctype', 'reference_name',
    ],
    'CSV headers match the documented schedule fields'
);
$row = Schedule::csvRow([
    'id' => '42',
    'plan_date' => '2026-12-20',
    'sequence_no' => '3',
    'machine_id' => '7',
    'machine_no' => 'M-07',
    'machine_name' => '=evil()',
    'parts_number' => 'P-100',
    'parts_name' => 'Bracket',
    'planned_qty' => '250.00',
    'status' => 'Planned',
    'approval_status' => 'Approved',
    'added_by' => 'leader@example.com',
    'reference_doctype' => 'DailyOrder',
    'reference_name' => '  @12',
], 5);
$check($row === [5, 42, '2026-12-20', '3', '7', 'M-07', "'=evil()", 'P-100', 'Bracket', '250.00', 'Planned', 'Approved', 'leader@example.com', 'DailyOrder', "'  @12"],
    'CSV row preserves numerics, encodes text cells and binds the admitted organization');
$check(Schedule::csvSafeText("\x01=cmd") === "'\x01=cmd", 'control-prefixed formula is neutralized');
$check(Schedule::csvSafeText('Normal') === 'Normal' && Schedule::csvSafeText('-5') === '-5',
    'ordinary text and negative numerics are unchanged');

// --- Actual serialized bytes (standard quoting, explicit empty escape) ---
$nastyRow = Schedule::csvRow([
    'id' => 9,
    'plan_date' => '2026-12-21',
    'sequence_no' => 1,
    'machine_id' => null,
    'machine_no' => 'M"x',
    'machine_name' => "Line1\nLine2",
    'parts_number' => 'x\\"y',
    'parts_name' => '=cmd',
    'planned_qty' => '10.00',
    'status' => 'Planned',
    'approval_status' => null,
    'added_by' => 'a,b@example.com',
    'reference_doctype' => null,
    'reference_name' => null,
], 4);
$stream = fopen('php://temp', 'r+');
fputcsv($stream, Schedule::csvHeaders(), ',', '"', '');
fputcsv($stream, $nastyRow, ',', '"', '');
rewind($stream);
$bytes = stream_get_contents($stream);
rewind($stream);
$parsedHeaders = fgetcsv($stream, 0, ',', '"', '');
$parsedRow = fgetcsv($stream, 0, ',', '"', '');
fclose($stream);
$check($parsedHeaders === Schedule::csvHeaders(), 'serialized headers round-trip through a standard CSV parser');
$check($parsedRow === array_map('strval', $nastyRow), 'serialized schedule row round-trips exactly');
$check(is_string($bytes) && str_contains($bytes, 'x\\""y'), 'backslash-quote uses standard doubled quoting (empty escape)');
$check(is_string($bytes) && str_contains($bytes, "'=cmd"), 'formula cell remains neutralized in serialized bytes');

// --- Three-state selection (existing shared parser) ---
$check(OrganizationSelectionInput::selectedId(OrganizationSelectionInput::parse('5')) === 5, 'valid selection yields its id');
foreach (['abc', '05', '-1'] as $malformed) {
    $parsed = OrganizationSelectionInput::parse($malformed);
    $check(OrganizationSelectionInput::isInvalid($parsed) && OrganizationSelectionInput::selectedId($parsed) === null,
        'malformed selection is invalid and never selected: ' . $malformed);
}

// --- Service definition contracts ---
$serviceSource = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionPlans/Services/ProductionPlanScheduleReportService.php');
$check(substr_count($serviceSource, 'pp.organization_id = ?') === 1,
    'the single schedule query binds the admitted persisted plan organization');
$check(!str_contains($serviceSource, 'NOT IN'), 'schedule definition keeps all-status coverage (no terminal-status filter)');
$check(str_contains($serviceSource, 'LEFT JOIN machines m') && str_contains($serviceSource, 'LEFT JOIN products p'),
    'missing machine/Product references preserve plan evidence via LEFT JOINs');
$check(!str_contains($serviceSource, 'pp.*'), 'schedule query selects explicit fields only (no snapshots/raw records)');
$check(str_contains($serviceSource, 'ORDER BY m.machine_no ASC, m.machine_name ASC, pp.plan_date ASC, pp.sequence_no ASC, pp.id ASC'),
    'established machine grouping and plan ordering are preserved');
$check(!str_contains($serviceSource, 'catch'), 'service never swallows query failure into an empty schedule');

// --- App-level controller contracts ---
$controller = (string)file_get_contents($root . '/apps/Manufacturing/Controllers/ProductionPlansController.php');
$method = static function (string $signature, string $nextSignature) use ($controller): string {
    $start = strpos($controller, $signature);
    $end = $nextSignature === '' ? strlen($controller) : strpos($controller, $nextSignature, $start === false ? 0 : $start);

    return ($start !== false && $end !== false && $end > $start)
        ? substr($controller, $start, $end - $start)
        : '';
};
$report = $method('public static function scheduleReport', 'public static function scheduleExport');
$check(str_contains($report, 'resolveScheduleAdmission()')
    && strpos($report, 'resolveScheduleAdmission()') < strpos($report, 'nextTwoWeeksReportData'),
    'screen report admission precedes operational retrieval');
$export = $method('public static function scheduleExport', 'private static function resolveScheduleAdmission');
$check(str_contains($export, 'http_response_code(403)') && str_contains($export, 'http_response_code(503)'),
    'CSV admission denial and evidence failure suppress the download distinctly');
$check(substr_count($export, '\', \'"\', \'\')') === 2,
    'both CSV fputcsv calls pass the explicit empty escape argument');
$check(str_contains($export, 'production-plan-schedule-org-'), 'CSV filename is organization-specific');
$check(str_contains($controller, 'eligibleMembershipsForCurrentUser'),
    'context-free entry enumerates eligible organizations through the existing membership seam');
$check(str_contains($controller, 'OrganizationService::companyById'),
    'selector names reuse the established Platform organization mechanism');

$print = $method('public static function printNextTwoWeeks(View $view)', 'public static function printNextTwoWeeksPdf');
$check(str_contains($print, 'resolveScheduleAdmission()')
    && strpos($print, 'resolveScheduleAdmission()') < strpos($print, 'nextTwoWeeksReportData'),
    'print admission precedes schedule retrieval');
$pdf = $method('public static function printNextTwoWeeksPdf', 'private static function nextTwoWeeksReportData');
$check(str_contains($pdf, 'resolveScheduleAdmission()')
    && strpos($pdf, 'resolveScheduleAdmission()') < strpos($pdf, 'outputFromHtml'),
    'PDF admission precedes any PDF generation');
$check(str_contains($pdf, 'production-plan-schedule-org-'), 'PDF filename is organization-specific');
$check(str_contains($controller, 'return ProductionPlanScheduleReportService::reportData($organizationId);'),
    'canonical print data delegates to the single schedule service definition');

// --- Module route contracts (declared permission + preserved gates) ---
$routes = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionPlans/routes.php');
$check(str_contains($routes, "AclPolicy::can(\$declaredPermission, Auth::user())"),
    'module report/export enforce the declared report permission through ACL');
$check(substr_count($routes, 'AclPolicy::can($declaredPermission') === 2,
    'declared permission is enforced on both report and export routes');
$check(str_contains($routes, "requireRouteAccess('/production-plans')"),
    'existing route-access gate is preserved on module report routes');
$check(str_contains($routes, 'findActiveReport(\'manufacturing.production_plans.next_two_weeks\')'),
    'report registry activation contract remains intact');
$check(!str_contains($routes, 'export.php'), 'module export route no longer renders the placeholder view');
$check(str_contains($routes, "'/apps/manufacturing/production-plans/report'")
    && str_contains($routes, "'/production-plans/report'"),
    'canonical report route and alias remain registered');
$appRoutes = (string)file_get_contents($root . '/apps/Manufacturing/Routes/production_plans.php');
$check(str_contains($appRoutes, "requireRouteAccess('/production-plans/print-next-two-weeks')")
    && str_contains($appRoutes, "requireRouteAccess('/production-plans/print-next-two-weeks-pdf')"),
    'existing print/PDF route-access contracts are preserved distinctly from the module report permission');

// --- View contracts ---
$reportView = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionPlans/Views/report.php');
$check(!str_contains($reportView, 'DB::'), 'module report view contains no database queries');
$check(str_contains($reportView, "'/apps/manufacturing/production-plans/report/fragment' : '/apps/manufacturing/production-plans/report'"),
    'report selector posts to the canonical report route by default and to the fragment route when embedded (Pass 516)');
$check(str_contains($reportView, '/apps/manufacturing/production-plans/export?organization_id=')
    && str_contains($reportView, '/apps/manufacturing/production-plans/print-next-two-weeks?organization_id=')
    && str_contains($reportView, '/apps/manufacturing/production-plans/print-next-two-weeks-pdf?organization_id='),
    'report actions preserve organization context across print, PDF and CSV');
$check(str_contains($reportView, '/apps/manufacturing/production-plans/edit?id='),
    'report plan links use the canonical admitted destination');
$check(!str_contains($reportView, '/production-plans/<?='),
    'broken /production-plans/{id} links are removed from the report');
$check(str_contains($reportView, 'production_plans.schedule_legacy_excluded')
    && str_contains($reportView, 'production_plans.schedule_all_statuses_note'),
    'legacy exclusion and all-status coverage are disclosed');

$printView = (string)file_get_contents($root . '/apps/Manufacturing/Views/production_plans/print_next_two_weeks.php');
$check(str_contains($printView, 'production_plans.schedule_organization_label')
    && str_contains($printView, 'production_plans.schedule_scope_label'),
    'print view carries organization selection and visible scope');
$check(str_contains($printView, '@media print') && str_contains($printView, 'size: A4 landscape'),
    'print presentation remains A4 landscape with print-excluded controls');

$pdfView = (string)file_get_contents($root . '/apps/Manufacturing/Views/production_plans/pdf_next_two_weeks.php');
$check(str_contains($pdfView, 'production_plans.schedule_scope_label'),
    'PDF document visibly identifies the organization scope');
$check(str_contains($pdfView, "t('module.production_plans.print_window')") && str_contains($pdfView, 'strtr'),
    'PDF window uses the localized exact-date definition');

// --- Registry declaration retained ---
$manifest = json_decode((string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionPlans/plugin.json'), true);
$declaration = [];
foreach ((array)($manifest['reports'] ?? []) as $candidate) {
    if (is_array($candidate) && ($candidate['report_key'] ?? '') === 'manufacturing.production_plans.next_two_weeks') {
        $declaration = $candidate;
        break;
    }
}
$check($declaration !== [] && ($declaration['permission'] ?? '') === 'workflow.production_plan.approve',
    'report declaration and its declared permission remain intact');
$check(($declaration['export_view'] ?? '') === 'Views/export.php'
    && file_exists($root . '/apps/Manufacturing/modules/ProductionPlans/Views/export.php'),
    'export_view declaration retained for the registry/gate contract while routes bypass the placeholder');

// --- Owner locale resources ---
$required = [
    'production_plans.schedule_organization_label',
    'production_plans.schedule_organization_apply',
    'production_plans.schedule_organization_required',
    'production_plans.schedule_evidence_unavailable',
    'production_plans.schedule_scope_label',
    'production_plans.schedule_all_statuses_note',
    'production_plans.schedule_legacy_excluded',
    'production_plans.schedule_export_download',
    'production_plans.schedule_pdf_link',
    'production_plans.schedule_machine_fallback',
    'production_plans.schedule_access_denied',
];
foreach (['en', 'ja', 'ne'] as $locale) {
    $labels = require $root . '/apps/Manufacturing/modules/ProductionPlans/Resources/lang/' . $locale . '.php';
    $labels = is_array($labels) ? $labels : [];
    $missing = array_values(array_filter($required, static fn(string $key): bool => trim((string)($labels[$key] ?? '')) === ''));
    $check($missing === [], $locale . ' owner locale defines every new schedule label');
}

echo sprintf("ProductionPlans schedule report: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
