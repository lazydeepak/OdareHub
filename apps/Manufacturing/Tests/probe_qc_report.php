<?php
declare(strict_types=1);

/**
 * Database-free probe for OH-MFG-QC-REPORT-01.
 *
 * Exercises the actual QcReportService filter normalization, exact
 * decimal parsing, quantity summarization (incomplete/contradictory
 * rows never fabricated as zero), and CSV safety, then asserts the
 * shared report/export admission contract, exact-linked dataset
 * predicates, shared quality-state expression reuse, canonical routes,
 * and SQL-free views. No database is contacted; authenticated report
 * rendering remains deferred qualification.
 */

$root = dirname(__DIR__, 3);
define('APP_ROOT', $root);
require_once $root . '/apps/Manufacturing/modules/QCEntries/Services/QcReportService.php';

use Plugins\QCEntries\Services\QcReportService;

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
        QcReportService::normalizeFilters($input, '2026-12-15');
        $check(false, $label);
    } catch (\InvalidArgumentException $e) {
        $check($e->getMessage() === 'invalid_filters', $label);
    }
};

// --- Filter normalization (actual function) ---
$filters = QcReportService::normalizeFilters([], '2026-12-15');
$check($filters['from_date'] === '2026-12-02' && $filters['to_date'] === '2026-12-15',
    'default period is the inclusive recent fourteen-day window');
$check($filters['qc_type'] === '' && $filters['quality_state'] === '' && $filters['product_id'] === 0,
    'absent optional filters normalize to unrestricted');
$filters = QcReportService::normalizeFilters(
    ['from_date' => '2026-12-01', 'to_date' => '2026-12-10', 'qc_type' => ' Final ', 'quality_state' => 'APPROVED', 'product_id' => '21', 'production_entry_id' => 51],
    '2026-12-15'
);
$check($filters === ['from_date' => '2026-12-01', 'to_date' => '2026-12-10', 'qc_type' => 'Final', 'quality_state' => 'approved', 'product_id' => 21, 'production_entry_id' => 51],
    'explicit filters normalize strictly');
$invalidFilters(['from_date' => '2026-13-01'], 'nonexistent calendar date is invalid');
$invalidFilters(['from_date' => '2026-12-10', 'to_date' => '2026-12-01'], 'reversed period is invalid');
$invalidFilters(['from_date' => '2020-01-01', 'to_date' => '2026-12-15'], 'oversized period is invalid');
$invalidFilters(['quality_state' => 'passed'], 'unknown quality state is invalid (approval is not pass)');
$invalidFilters(['product_id' => '21abc'], 'malformed product identity is invalid');
$invalidFilters(['production_entry_id' => -5], 'negative entry identity is invalid');
$invalidFilters(['from_date' => '2026/12/01'], 'non-canonical date format is invalid');

// --- Exact decimal handling (actual functions) ---
$check(QcReportService::decimalCents('123.45') === 12345, 'decimal text parses to exact hundredths');
$check(QcReportService::decimalCents('0.1') === 10 && QcReportService::decimalCents('7') === 700, 'short decimals parse exactly');
$check(QcReportService::decimalCents(null) === null && QcReportService::decimalCents('') === null, 'missing quantities are not zero evidence');
$check(QcReportService::decimalCents('1.234') === null, 'over-precise quantities are rejected, never rounded');
$check(QcReportService::decimalCents('1,234.50') === null, 'locale-grouped quantities are rejected');
$check(QcReportService::centsToText(5) === '0.05' && QcReportService::centsToText(123450) === '1234.50', 'cents render canonically');
$check(QcReportService::decimalCents('0.10') + QcReportService::decimalCents('0.20') === QcReportService::decimalCents('0.30'),
    'decimal addition is exact without float round-tripping');

// --- Summary semantics (actual function) ---
$summary = QcReportService::summarizeRows([
    ['quality_state' => 'approved', 'qc_type' => 'Final', 'checked_qty' => '100.00', 'pass_qty' => '90.00', 'fail_qty' => '5.00'],
    ['quality_state' => 'approved', 'qc_type' => 'Final', 'checked_qty' => '100.00', 'pass_qty' => '80.00', 'fail_qty' => '0.00'],
    ['quality_state' => 'not_final', 'qc_type' => 'In-process', 'checked_qty' => '50.00', 'pass_qty' => '10.00', 'fail_qty' => '40.00'],
    ['quality_state' => 'not_final', 'qc_type' => 'In-process', 'checked_qty' => null, 'pass_qty' => '5.00', 'fail_qty' => null],
    ['quality_state' => 'approved', 'qc_type' => '', 'checked_qty' => '10.00', 'pass_qty' => '12.00', 'fail_qty' => '0.00'],
]);
$check($summary['total_records'] === 5 && $summary['approved_records'] === 3 && $summary['not_final_records'] === 2,
    'summary counts records by effective quality state');
$check($summary['checked_qty'] === '260.00' && $summary['passed_qty'] === '197.00' && $summary['failed_qty'] === '45.00',
    'quantity sums use exact decimals and exclude only the missing values');
$check($summary['unclassified_qty'] === '25.00',
    'unclassified excludes incomplete and contradictory rows (5 + 20 + 0)');
$check($summary['incomplete_quantity_rows'] === 1 && $summary['contradictory_quantity_rows'] === 1,
    'incomplete and contradictory rows are counted, never fabricated as zero');
$check($summary['approved_passed_qty'] === '182.00' && $summary['by_type'] === ['(none)' => 1, 'Final' => 2, 'In-process' => 2],
    'approved subset and type distribution derive from the same rows');
$check($summary['recorded_pass_share_percent'] === 75.8,
    'pass share is a recorded inspection-event share, not physical yield');
$empty = QcReportService::summarizeRows([]);
$check($empty['total_records'] === 0 && $empty['recorded_pass_share_percent'] === null && $empty['checked_qty'] === '0.00',
    'legitimate empty dataset yields zero counts and a null share, never a misleading 0%');
$check(QcReportService::unclassifiedQtyText(['checked_qty' => '10.00', 'pass_qty' => '12.00', 'fail_qty' => '0.00']) === null,
    'contradictory stored quantities produce no unclassified quantity');
$check(QcReportService::unclassifiedQtyText(['checked_qty' => '10.00', 'pass_qty' => '3.25', 'fail_qty' => '1.05']) === '5.70',
    'unclassified quantity is exact checked minus pass minus fail');

// --- CSV safety (actual functions) ---
$check(QcReportService::csvSafeText('=SUM(A1:A9)') === "'=SUM(A1:A9)", 'formula-leading text is neutralized');
$check(QcReportService::csvSafeText('  @cmd') === "'  @cmd", 'whitespace-prefixed formula triggers are neutralized');
$check(QcReportService::csvSafeText('-2+3') === "'-2+3", 'signed formula-like text is neutralized');
$check(QcReportService::csvSafeText('123.45') === '123.45' && QcReportService::csvSafeText('Final') === 'Final',
    'ordinary numeric and label text pass through unchanged');
$csvRow = QcReportService::csvRow([
    'qc_entry_id' => 71, 'production_entry_id' => 51, 'production_plan_id' => 11, 'product_id' => 21,
    'parts_number' => '=evil', 'parts_name' => 'Widget', 'qc_type' => 'Final',
    'inspection_at' => '2026-12-15 09:30:00', 'production_date' => '2026-12-15',
    'checked_qty' => '100', 'pass_qty' => 90, 'fail_qty' => '5.5', 'unclassified_qty' => '4.5',
    'qc_status' => 'Open', 'workflow_state' => 'approved', 'approval_status' => 'Approved',
    'quality_state' => 'approved', 'historical_ipm_state' => 'attributed',
], 5);
$check($csvRow[0] === 5 && $csvRow[5] === "'=evil" && $csvRow[10] === '100.00' && $csvRow[13] === '4.50',
    'CSV rows neutralize text, canonicalize quantities, and carry organization identity');
$check(count($csvRow) === count(QcReportService::csvHeaders()), 'CSV row width matches headers');

// --- Shared admission / dataset contracts ---
$reportSource = (string)file_get_contents($root . '/apps/Manufacturing/modules/QCEntries/Services/QcReportService.php');
$check(str_contains($reportSource, 'QcTraceabilityService::qualityStateCaseSql()')
    && str_contains($reportSource, 'QcTraceabilityService::attributionCaseSql()'),
    'report reuses the one traceability quality/attribution expressions');
$check(str_contains($reportSource, "'q.production_entry_id IS NOT NULL'")
    && str_contains($reportSource, "'q.production_plan_id = pe.production_plan_id'")
    && str_contains($reportSource, "'pp.organization_id = pe.organization_id'"),
    'dataset admits only exact-linked chains with organization parity');
$check(str_contains($reportSource, "'q.created_at >= ?'") && str_contains($reportSource, 'DATE_ADD(?, INTERVAL 1 DAY)'),
    'period filters the inspection-recording date inclusively');
$check(!str_contains($reportSource, 'pe.production_date <= ?'),
    'production date is descriptive in the report, not the principal period');

$traceability = (string)file_get_contents($root . '/apps/Manufacturing/modules/QCEntries/Services/QcTraceabilityService.php');
$check(str_contains($traceability, 'self::qualityStateCaseSql()') && str_contains($traceability, 'self::attributionCaseSql()'),
    'traceability projection consumes the same shared expressions');

$controller = (string)file_get_contents($root . '/apps/Manufacturing/modules/QCEntries/Controllers/QCEntriesController.php');
$check(str_contains($controller, "canAny(['qc_entries.leader.view']"),
    'report admission requires independent QC evidence-read authority');
$check(substr_count($controller, 'resolveReportAdmission()') >= 3,
    'report and export share the one admission resolver');
$check(str_contains($controller, 'normalizeFilters($_GET)') && str_contains($controller, 'exportDataset($context, $filters)'),
    'report and export share filter normalization and dataset');
$check(str_contains($controller, "fputcsv(\$out, QcReportService::csvHeaders(), ',', '\"', '')"),
    'export uses explicit empty escape parameter');

$routes = (string)file_get_contents($root . '/apps/Manufacturing/modules/QCEntries/routes.php');
$check(str_contains($routes, "\$router->get('/apps/manufacturing/qc-entries/report'")
    && str_contains($routes, "\$router->get('/apps/manufacturing/qc-entries/export'"),
    'canonical report and export routes are registered');
$check(str_contains($routes, "\$router->get('/apps/manufacturing/qc-entries/edit'"),
    'canonical exact-record edit destination is registered');

$reportView = (string)file_get_contents($root . '/apps/Manufacturing/modules/QCEntries/Views/report.php');
$check(!str_contains($reportView, 'DB::') && !str_contains($reportView, 'SELECT '),
    'report view renders prepared evidence without executing SQL');
$check(str_contains($reportView, '/apps/manufacturing/qc-entries/edit?id='),
    'recent records link to the canonical registered edit destination');
$check(str_contains($reportView, 'report_quantity_note'),
    'view discloses inspection-event quantity semantics');

// --- Locale resources ---
$reportKeys = [
    'q_c_entries.report_organization_label', 'q_c_entries.report_organization_apply',
    'q_c_entries.report_organization_required', 'q_c_entries.report_organization_denied',
    'q_c_entries.report_evidence_unavailable', 'q_c_entries.report_filter_invalid',
    'q_c_entries.report_scope_exact', 'q_c_entries.report_period_from', 'q_c_entries.report_period_to',
    'q_c_entries.report_type_label', 'q_c_entries.report_quality_state_label', 'q_c_entries.report_any_state',
    'q_c_entries.report_state_approved', 'q_c_entries.report_state_not_final',
    'q_c_entries.report_product_label', 'q_c_entries.report_entry_label',
    'q_c_entries.report_total_records', 'q_c_entries.report_approved_records', 'q_c_entries.report_not_final_records',
    'q_c_entries.report_checked_qty', 'q_c_entries.report_passed_qty', 'q_c_entries.report_failed_qty',
    'q_c_entries.report_unclassified_qty', 'q_c_entries.report_pass_share',
    'q_c_entries.report_by_type_title', 'q_c_entries.report_by_state_title', 'q_c_entries.report_recent_title',
    'q_c_entries.report_empty', 'q_c_entries.report_export_download', 'q_c_entries.report_export_truncated',
    'q_c_entries.report_incomplete_note', 'q_c_entries.report_quantity_note',
];
foreach (['en', 'ja', 'ne'] as $locale) {
    $labels = require $root . '/apps/Manufacturing/modules/QCEntries/Resources/lang/' . $locale . '.php';
    $labels = is_array($labels) ? $labels : [];
    $missing = [];
    foreach ($reportKeys as $key) {
        if (trim((string)($labels[$key] ?? '')) === '') {
            $missing[] = $key;
        }
    }
    $check($missing === [], $locale . ' QC report locale defines every label');
}

echo sprintf("QC report: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
