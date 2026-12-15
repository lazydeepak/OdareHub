<?php
declare(strict_types=1);

/**
 * Database-free probe for OH-MFG-SHIFT-REPORT-01.
 *
 * Behaviorally exercises ProductionEntryShiftReportService (strict
 * filters, shift normalization, linkage classification, exact-decimal
 * product-level summaries, CSV safety) and asserts the admission /
 * route / dataset-sharing contracts of the report surfaces. No
 * database is contacted; authenticated/browser/print qualification
 * remains deferred.
 */

$root = dirname(__DIR__, 5);
define('APP_ROOT', $root);
require_once $root . '/apps/Manufacturing/modules/ProductionEntries/Services/ProductionEntryShiftReportService.php';

use Plugins\ProductionEntries\Services\ProductionEntryShiftReportService as ShiftReport;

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

// --- Strict filter normalization ---
$filters = ShiftReport::normalizeFilters([], '2026-12-15');
$check($filters['state'] === 'ok' && $filters['production_date'] === '2026-12-15' && $filters['shift'] === 'all'
    && $filters['machine_id'] === null && $filters['product_id'] === null,
    'absent filters default to today/all/unrestricted');
$check(ShiftReport::normalizeFilters(['production_date' => '2024-02-29'])['production_date'] === '2024-02-29',
    'valid calendar date is accepted');
$check(ShiftReport::normalizeFilters(['production_date' => '2026-02-29'])['state'] === 'invalid',
    'nonexistent calendar date is rejected');
$check(ShiftReport::normalizeFilters(['production_date' => '15-12-2026'])['state'] === 'invalid',
    'malformed date format is rejected');
$check(ShiftReport::normalizeFilters(['production_date' => ['2026-12-15']])['state'] === 'invalid',
    'non-string date is rejected');
$check(ShiftReport::normalizeFilters(['shift' => '1st Shift'])['shift'] === 'day',
    'shift alias normalizes to canonical day');
$check(ShiftReport::normalizeFilters(['shift' => 'graveyard'])['shift'] === 'night',
    'shift alias normalizes to canonical night');
$check(ShiftReport::normalizeFilters(['shift' => 'ALL'])['shift'] === 'all',
    'explicit all-shifts selection is accepted');
$check(ShiftReport::normalizeFilters(['shift' => 'unrecognized'])['shift'] === 'unrecognized',
    'unrecognized-shift selection is accepted');
$check(ShiftReport::normalizeFilters(['shift' => 'banana'])['state'] === 'invalid',
    'unknown shift value is rejected, never widened');
$check(ShiftReport::normalizeFilters(['machine_id' => '7'])['machine_id'] === 7,
    'canonical machine identifier is accepted');
$check(ShiftReport::normalizeFilters(['machine_id' => '07'])['state'] === 'invalid',
    'padded machine identifier is rejected');
$check(ShiftReport::normalizeFilters(['machine_id' => '0'])['state'] === 'invalid',
    'zero machine identifier is malformed, not absent');
$check(ShiftReport::normalizeFilters(['product_id' => 'x'])['state'] === 'invalid',
    'non-numeric product identifier is rejected');
$check(ShiftReport::normalizeFilters(['product_id' => ''])['product_id'] === null,
    'empty product selection means unrestricted');

// --- Absent organization selection decision ---
$check(ShiftReport::absentSelectionDecision('ok', [5]) === ['action' => 'selected', 'organization_id' => 5],
    'single eligible organization is auto-selected');
$check(ShiftReport::absentSelectionDecision('ok', [])['action'] === 'required',
    'no eligible organization requires explicit selection');
$check(ShiftReport::absentSelectionDecision('ok', [1, 2])['action'] === 'required',
    'multiple eligible organizations require explicit selection');
$check(ShiftReport::absentSelectionDecision('malformed', [1])['action'] === 'malformed',
    'malformed enumeration fails closed');
$check(ShiftReport::absentSelectionDecision('unavailable', [])['action'] === 'unavailable',
    'unavailable enumeration fails closed');

// --- Row classification ---
$baseRow = static fn(array $overrides = []): array => array_merge([
    'id' => 1,
    'production_date' => '2026-12-15',
    'shift' => 'Day',
    'status' => 'Posted',
    'machine_id' => 7,
    'product_id' => 11,
    'produced_qty' => '10.00',
    'rejected_qty' => '1.00',
    'good_qty' => '9.00',
    'production_plan_id' => 5,
    'organization_id' => 3,
    'start_at' => '2026-12-15 08:00:00',
    'finish_at' => '2026-12-15 09:00:00',
    'duration_minutes' => '60.00',
    'setup_minutes' => null,
    'changeover_minutes' => null,
    'downtime_minutes' => null,
    'recorded_cycles' => null,
    'rejection_reason' => '',
    'exception_notes' => '',
    'parts_name' => 'Widget',
    'parts_number' => 'W-1',
    'product_record_id' => 11,
    'product_organization_id' => 3,
    'machine_no' => 'M7',
    'machine_name' => 'Press 7',
    'plan_id' => 5,
    'plan_organization_id' => 3,
    'plan_product_id' => 11,
], $overrides);

$exact = ShiftReport::classifyRow($baseRow());
$check($exact['linkage_state'] === 'exact' && $exact['display_plan_id'] === 5 && $exact['display_product_name'] === 'Widget',
    'fully consistent linked row is exact and displays related attributes');
$unlinked = ShiftReport::classifyRow($baseRow(['production_plan_id' => null, 'plan_id' => null, 'plan_organization_id' => null, 'plan_product_id' => null]));
$check($unlinked['linkage_state'] === 'unlinked' && $unlinked['display_plan_id'] === null,
    'organization-owned unlinked row stays unlinked');
foreach ([
    'missing plan row' => ['plan_id' => null],
    'plan organization mismatch' => ['plan_organization_id' => 9],
    'plan product mismatch' => ['plan_product_id' => 99],
    'product organization mismatch' => ['product_organization_id' => 9],
] as $label => $overrides) {
    $row = ShiftReport::classifyRow($baseRow($overrides));
    $check($row['linkage_state'] === 'inconsistent' && $row['display_plan_id'] === null,
        'contradictory linkage (' . $label . ') is inconsistent, never downgraded');
}
$check(ShiftReport::classifyRow($baseRow(['product_organization_id' => 9]))['display_product_name'] === null,
    'product attributes are withheld without Product organization parity');
$missingProduct = ShiftReport::classifyRow($baseRow([
    'product_record_id' => null,
    'parts_name' => null,
    'parts_number' => null,
    'product_organization_id' => null,
    'production_plan_id' => null,
    'plan_id' => null,
    'plan_organization_id' => null,
    'plan_product_id' => null,
]));
$check($missingProduct['linkage_state'] === 'inconsistent'
    && $missingProduct['product_evidence_state'] === 'missing'
    && $missingProduct['display_product_name'] === null,
    'missing Product record is preserved as inconsistent evidence, never dropped or attributed');
$check(ShiftReport::classifyRow($baseRow(['produced_qty' => '5.00', 'rejected_qty' => '10.00', 'good_qty' => '0.00']))['quantities_consistent'] === false,
    'rejected quantity exceeding produced quantity is contradictory evidence');
$check(ShiftReport::classifyRow($baseRow(['produced_qty' => '10.00', 'rejected_qty' => '1.00', 'good_qty' => '8.00']))['quantities_consistent'] === false,
    'good quantity inconsistent with produced-minus-rejected is contradictory evidence');
$check(ShiftReport::classifyRow($baseRow())['quantities_consistent'] === true,
    'consistent quantity triple passes the established contract');
$check(ShiftReport::classifyRow($baseRow(['shift' => '2nd']))['shift_canonical'] === 'swing',
    'stored shift alias canonicalizes at read time');
$check(ShiftReport::classifyRow($baseRow(['shift' => 'Evening ']))['shift_canonical'] === 'swing',
    'stored shift alias with padding canonicalizes');
$check(ShiftReport::classifyRow($baseRow(['shift' => 'overnight']))['shift_canonical'] === 'unrecognized',
    'unknown stored shift remains unrecognized');
$check(ShiftReport::classifyRow($baseRow(['shift' => '']))['shift_canonical'] === 'unrecognized',
    'missing stored shift is unrecognized, not guessed');
$check(ShiftReport::classifyRow($baseRow(['status' => 'Pending']))['status_class'] === 'unrecognized',
    'unknown lifecycle state is unrecognized');
$check(ShiftReport::classifyRow($baseRow(['duration_minutes' => '0.00']))['duration_cents'] === 0,
    'recorded zero duration is evidence, distinct from missing');
$check(ShiftReport::classifyRow($baseRow(['produced_qty' => '-5.00']))['produced_cents'] === null,
    'negative quantity is malformed evidence');
$check(ShiftReport::classifyRow($baseRow(['produced_qty' => '1.234']))['produced_cents'] === null,
    'over-scale quantity is rejected under the 2dp contract');
$check(ShiftReport::classifyRow($baseRow(['produced_qty' => '9999999999999']))['produced_cents'] === null,
    'over-range quantity is rejected');

// --- Summary derivation semantics ---
$rows = array_map(ShiftReport::classifyRow(...), [
    $baseRow(),
    $baseRow(['id' => 2, 'shift' => '1st shift', 'produced_qty' => '0.10', 'rejected_qty' => '0.00', 'good_qty' => '0.10', 'duration_minutes' => null, 'rejection_reason' => 'scratch']),
    $baseRow(['id' => 3, 'shift' => 'day', 'produced_qty' => '0.20', 'rejected_qty' => '0.05', 'good_qty' => '0.15', 'duration_minutes' => '0.00', 'exception_notes' => 'jam']),
    $baseRow(['id' => 4, 'shift' => 'Evening', 'product_id' => 22, 'product_record_id' => 22, 'machine_id' => 0, 'machine_no' => null, 'machine_name' => null, 'produced_qty' => '100.00', 'rejected_qty' => '10.00', 'good_qty' => '90.00', 'production_plan_id' => null, 'plan_id' => null, 'plan_organization_id' => null, 'plan_product_id' => null]),
    $baseRow(['id' => 5, 'shift' => 'swing', 'product_id' => 22, 'product_record_id' => 22, 'plan_product_id' => 22, 'status' => 'Cancelled', 'produced_qty' => '50.00', 'rejected_qty' => '5.00', 'good_qty' => '45.00']),
    $baseRow(['id' => 6, 'shift' => 'night', 'product_id' => 33, 'product_record_id' => 33, 'plan_product_id' => 33, 'status' => 'Weird', 'produced_qty' => '5.00', 'rejected_qty' => '0.00', 'good_qty' => '5.00']),
    $baseRow(['id' => 7, 'shift' => 'gen', 'product_id' => 44, 'product_record_id' => 44, 'plan_product_id' => 44, 'status' => 'Open', 'produced_qty' => null, 'rejected_qty' => '0.00', 'good_qty' => null]),
    $baseRow(['id' => 8, 'shift' => '???', 'status' => 'Posted', 'produced_qty' => '2.00', 'rejected_qty' => '0.00', 'good_qty' => '2.00']),
]);
$summary = ShiftReport::deriveSummary($rows);
$groupsByShift = [];
foreach ($summary['shifts'] as $group) {
    $groupsByShift[$group['shift']] = $group;
}
$check(array_keys($groupsByShift) === ['day', 'swing', 'night', 'general', 'unrecognized'],
    'rows group by canonical shift including unrecognized');
$check($summary['totals']['entry_count'] === 8
    && $summary['totals']['status_counts'] === ['Draft' => 0, 'Open' => 1, 'Posted' => 5, 'Cancelled' => 1, 'unrecognized' => 1],
    'organization entry and lifecycle counts aggregate independently');

$dayProducts = [];
foreach ($groupsByShift['day']['products'] as $product) {
    $dayProducts[$product['product_id']] = $product;
}
$check(($dayProducts[11]['recorded_produced_qty'] ?? null) === '10.30'
    && ($dayProducts[11]['recorded_rejected_qty'] ?? null) === '1.05'
    && ($dayProducts[11]['recorded_good_qty'] ?? null) === '9.25',
    'recorded quantities use exact decimal arithmetic within the product/shift group');
$check(($dayProducts[11]['posted_good_qty'] ?? null) === '9.25' && ($dayProducts[11]['posted_rejected_qty'] ?? null) === '1.05',
    'posted quantities are separated from recorded quantities');
$check(!isset($summary['recorded_good_qty']) && !isset($groupsByShift['day']['recorded_good_qty']),
    'no cross-Product quantity totals are presented');

$swingProducts = [];
foreach ($groupsByShift['swing']['products'] as $product) {
    $swingProducts[$product['product_id']] = $product;
}
$check(($swingProducts[22]['recorded_entry_count'] ?? null) === 1
    && ($swingProducts[22]['recorded_good_qty'] ?? null) === '90.00'
    && ($swingProducts[22]['posted_good_qty'] ?? null) === '90.00',
    'cancelled records are excluded from recorded and posted quantities');
$check($groupsByShift['swing']['status_counts']['Cancelled'] === 1,
    'cancelled records remain visible in lifecycle counts');

$generalProducts = [];
foreach ($groupsByShift['general']['products'] as $product) {
    $generalProducts[$product['product_id']] = $product;
}
$check(array_key_exists('recorded_good_qty', $generalProducts[44] ?? [])
    && $generalProducts[44]['recorded_good_qty'] === null
    && ($generalProducts[44]['incomplete_recorded_count'] ?? null) === 1,
    'incomplete quantity evidence makes the affected total unavailable');
$check($groupsByShift['night']['status_counts']['unrecognized'] === 1
    && ($groupsByShift['night']['products'][0]['recorded_entry_count'] ?? null) === 0,
    'unrecognized lifecycle states contribute no recorded quantities');
$check($groupsByShift['day']['execution']['duration_recorded_count'] === 2
    && $groupsByShift['day']['execution']['recorded_duration_minutes'] === '60.00'
    && $groupsByShift['day']['execution']['timing_recorded_count'] === 3
    && $groupsByShift['day']['execution']['rejection_reason_count'] === 1
    && $groupsByShift['day']['execution']['exception_notes_count'] === 1,
    'execution evidence distinguishes recorded, zero, and missing values descriptively');
// Inconsistent rows stay descriptive but never feed Product summaries;
// contradictory quantities make both recorded and Posted totals unavailable.
$mixedSummary = ShiftReport::deriveSummary(array_map(ShiftReport::classifyRow(...), [
    $baseRow(['id' => 21, 'produced_qty' => '100.00', 'rejected_qty' => '0.00', 'good_qty' => '100.00', 'plan_organization_id' => 9]),
    $baseRow(['id' => 22]),
    $baseRow(['id' => 23, 'product_id' => 55, 'product_record_id' => 55, 'plan_product_id' => 55, 'produced_qty' => '5.00', 'rejected_qty' => '10.00', 'good_qty' => '0.00']),
]));
$mixedGroups = [];
foreach ($mixedSummary['shifts'] as $group) {
    $mixedGroups[$group['shift']] = $group;
}
$mixedDay = $mixedGroups['day'] ?? [];
$mixedProducts = [];
foreach (($mixedDay['products'] ?? []) as $product) {
    $mixedProducts[$product['product_id']] = $product;
}
$check(($mixedDay['linkage_counts']['inconsistent'] ?? null) === 1
    && ($mixedProducts[11]['recorded_good_qty'] ?? null) === '9.00'
    && ($mixedProducts[11]['recorded_entry_count'] ?? null) === 1,
    'inconsistent linkage quantities are excluded from authoritative Product summaries');
$check(array_key_exists('recorded_good_qty', $mixedProducts[55] ?? [])
    && $mixedProducts[55]['recorded_good_qty'] === null
    && array_key_exists('posted_good_qty', $mixedProducts[55] ?? [])
    && $mixedProducts[55]['posted_good_qty'] === null
    && ($mixedProducts[55]['incomplete_recorded_count'] ?? null) === 1
    && ($mixedProducts[55]['incomplete_posted_count'] ?? null) === 1,
    'contradictory quantities make recorded and Posted totals unavailable');

$swingMachines = [];
foreach ($groupsByShift['swing']['machines'] as $machine) {
    $swingMachines[$machine['machine_id']] = $machine;
}
$check(isset($swingMachines[0]) && ($swingMachines[0]['entry_count'] ?? null) === 1,
    'machine breakdown keeps unrecorded-machine entries distinct');

$dayOnly = ShiftReport::filterByShift($rows, 'day');
$check(count($dayOnly) === 3, 'canonical shift filter narrows the classified population');
$check(count(ShiftReport::filterByShift($rows, 'unrecognized')) === 1,
    'unrecognized shift filter selects only unrecognized shifts');
$check(count(ShiftReport::filterByShift($rows, 'all')) === 8,
    'all-shifts filter keeps the complete population');

// --- CSV safety ---
$check(ShiftReport::csvSafeText('=2+5+cmd') === "'=2+5+cmd",
    'formula-leading text is neutralized');
$check(ShiftReport::csvSafeText('normal text') === 'normal text',
    'ordinary text passes through unchanged');
$csvRow = ShiftReport::csvRow($rows[0], 3);
$check(count($csvRow) === count(ShiftReport::csvHeaders()), 'CSV row matches the header contract');
$check($csvRow[7] === '5' && $csvRow[14] === '10.00',
    'exact-linkage plan reference and numeric quantities are preserved as data');
$inconsistentRow = ShiftReport::classifyRow($baseRow(['plan_id' => null, 'produced_qty' => null]));
$inconsistentCsv = ShiftReport::csvRow($inconsistentRow, 3);
$check($inconsistentCsv[7] === '' && $inconsistentCsv[14] === '',
    'inconsistent linkage plan and missing quantities export as empty, never fabricated');

// --- Source contracts: admission, routes, shared dataset ---
$controller = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionEntries/Controllers/ProductionEntriesController.php');
$routes = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionEntries/routes.php');
$serviceSource = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionEntries/Services/ProductionEntryShiftReportService.php');
$exportStart = strpos($controller, 'public static function shiftExport(): void');
$exportEnd = $exportStart === false ? false : strpos($controller, 'private static function resolveShiftReportAdmission', $exportStart);
$exportSegment = ($exportStart === false || $exportEnd === false) ? '' : substr($controller, $exportStart, $exportEnd - $exportStart);
$denialPos = strpos($exportSegment, 'http_response_code(403)');
$headerPos = strpos($exportSegment, "header('Content-Type: text/csv");
$check($denialPos !== false && $headerPos !== false && $denialPos < $headerPos,
    'CSV export denies before sending headers');
$check(str_contains($exportSegment, 'http_response_code(409)'),
    'incomplete-coverage export is refused before headers');
$check(str_contains($controller, 'ProductionEntryShiftReportService::dataset($context, $filters)'),
    'report, print, and export share one dataset derivation');
$check(substr_count($routes, "Auth::requireAppAccess('manufacturing')") >= 3
    && str_contains($routes, "/apps/manufacturing/production-entries/shift-report")
    && str_contains($routes, "/apps/manufacturing/production-entries/shift-export")
    && str_contains($routes, "/apps/manufacturing/production-entries/shift-print"),
    'canonical shift routes independently establish app access');
$check(substr_count($routes, "findActiveReport('manufacturing.production_entries.overview')") >= 3,
    'shift routes reuse the active overview report contribution');
$check(str_contains($routes, "'shift-report', 'shift-export', 'shift-print'"),
    'short shift paths are compatibility redirect aliases');
$check(str_contains($serviceSource, 'ShiftVocabularyService::normalize')
    && str_contains($serviceSource, 'LIMIT \' . (self::MAX_ADMITTED_ROWS + 1)'),
    'shift normalization and the retrieval bound live in the owner service');
$check(str_contains($serviceSource, "'incomplete_coverage'"),
    'overflow produces an explicit incomplete-coverage state');

$shiftView = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionEntries/Views/shift_report.php');
$printView = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionEntries/Views/shift_print.php');
$check(str_contains($shiftView, "['preview_rows']") && str_contains($shiftView, "['preview_truncated']"),
    'screen report separates bounded preview from complete summaries');
$check(str_contains($printView, "['rows']") && str_contains($printView, '@page'),
    'print presentation reuses the established print convention and full dataset');
$check(!str_contains($shiftView, "\$entryRow['parts_name']") && !str_contains($printView, "\$entryRow['parts_name']")
    && str_contains($shiftView, "\$entryRow['display_product_name']"),
    'screen and print never restore withheld raw Product attributes on entry rows');
$check(str_contains($serviceSource, 'LEFT JOIN products p ON p.id = pe.product_id'),
    'admitted population preserves entries whose Product record is missing');
$check(str_contains($routes, 'requireAppAccess') && substr_count($routes, "Auth::requireAppAccess('manufacturing')") >= 3,
    'declared app-access permission is enforced on report, export, and print routes');

$overviewReport = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionEntries/plugin.json');
$check(str_contains($overviewReport, 'manufacturing.production_entries.overview'),
    'existing overview report contribution remains declared');
$check(str_contains($controller, 'public static function report(View $view): void')
    && str_contains($controller, 'public static function export(): void'),
    'existing IPM-038 report and target export remain intact');

// --- Localization parity ---
$enLabels = require $root . '/apps/Manufacturing/modules/ProductionEntries/Resources/lang/en.php';
$shiftKeys = array_values(array_filter(
    array_keys(is_array($enLabels) ? $enLabels : []),
    static fn(string $key): bool => str_contains($key, '.shift_')
));
$check($shiftKeys !== [], 'shift report localization keys are declared');
foreach (['ja', 'ne'] as $locale) {
    $labels = require $root . '/apps/Manufacturing/modules/ProductionEntries/Resources/lang/' . $locale . '.php';
    $labels = is_array($labels) ? $labels : [];
    $missing = array_values(array_filter($shiftKeys, static fn(string $key): bool => trim((string)($labels[$key] ?? '')) === ''));
    $check($missing === [], $locale . ' production-entries locale defines every shift report label');
}

echo sprintf("Shift report: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
