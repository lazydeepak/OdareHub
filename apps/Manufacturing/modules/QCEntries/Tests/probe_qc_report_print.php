<?php
declare(strict_types=1);

/**
 * Database-free probe for OH-MFG-QC-REPORT-PRINT-01.
 *
 * Asserts that the printable QC report reuses the one admitted report
 * payload (admission, normalized filters, assignment-scoped dataset)
 * instead of adding a weaker path, that print/CSV links preserve the
 * normalized filters, that denied/invalid/unavailable states fail closed
 * with no dataset, and that every print label exists in en/ja/ne.
 * No database is contacted; authenticated browser rendering remains
 * deferred qualification.
 */

$root = dirname(__DIR__, 5);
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

// --- Normalized filters survive the canonical query string ---
$filters = QcReportService::normalizeFilters([
    'from_date' => '2026-12-01',
    'to_date' => '2026-12-10',
    'qc_type' => 'Final',
    'quality_state' => 'approved',
    'product_id' => '21',
    'production_entry_id' => '51',
], '2026-12-15');
$query = http_build_query([
    'organization_id' => 7,
    'from_date' => $filters['from_date'],
    'to_date' => $filters['to_date'],
    'qc_type' => $filters['qc_type'],
    'quality_state' => $filters['quality_state'],
    'product_id' => $filters['product_id'],
    'production_entry_id' => $filters['production_entry_id'],
]);
$check(str_contains($query, 'organization_id=7')
    && str_contains($query, 'from_date=2026-12-01')
    && str_contains($query, 'to_date=2026-12-10')
    && str_contains($query, 'qc_type=Final')
    && str_contains($query, 'quality_state=approved')
    && str_contains($query, 'product_id=21')
    && str_contains($query, 'production_entry_id=51'),
    'normalized filters round-trip through the canonical report query string');
$check(QcReportService::absentSelectionDecision('ok', [7]) === ['action' => 'auto', 'organization_id' => 7]
    && QcReportService::absentSelectionDecision('malformed', [7]) === ['action' => 'denied', 'organization_id' => 0],
    'existing admission decisions still distinguish admitted and denied scope');

// --- Routes ---
$routes = (string)file_get_contents($root . '/apps/Manufacturing/modules/QCEntries/routes.php');
$check(str_contains($routes, "\$router->get('/apps/manufacturing/qc-entries/print', \$renderQcPrint)"),
    'canonical QC print route is registered');
$check(str_contains($routes, "\$target = '/apps/manufacturing/qc-entries/print'")
    && str_contains($routes, "\$router->get('/qc-entries/print'"),
    'print compatibility alias redirects to the canonical route');
$printHandler = substr($routes, (int)strpos($routes, '$renderQcPrint = function'), 400);
$check(str_contains($printHandler, "Auth::requireAppAccess('manufacturing')")
    && str_contains($printHandler, 'Auth::bootSession()')
    && str_contains($printHandler, 'QCEntriesController::printReport($view)'),
    'print route preserves the module access gate and delegates to the controller');

// --- Controller: one admitted payload for screen and print ---
$controller = (string)file_get_contents($root . '/apps/Manufacturing/modules/QCEntries/Controllers/QCEntriesController.php');
$check(str_contains($controller, 'public static function printReport(View $view): void'),
    'printReport controller entry point exists');
$check(substr_count($controller, 'self::buildReportPayload()') === 3
    && substr_count($controller, 'private static function buildReportPayload(): ?array') === 1,
    'report, print and PDF share exactly one payload builder');
$check(str_contains($controller, 'resolveReportAdmission()')
    && str_contains($controller, 'normalizeFilters($_GET)')
    && str_contains($controller, "exportDataset(\$context, \$filters, \$admission['allowed_product_ids'])"),
    'shared payload keeps admission, filter normalization and assignment-scoped dataset');
$check(str_contains($controller, "canAny(['qc_entries.leader.view']")
    && str_contains($controller, 'qcModuleAccessible(')
    && str_contains($controller, 'assignmentScopeForUser('),
    'QC leader permission, module access and assignment scope remain enforced');

// --- Report screen controls ---
$reportView = (string)file_get_contents($root . '/apps/Manufacturing/modules/QCEntries/Views/report.php');
$check(str_contains($reportView, '<form method="get" action="/apps/manufacturing/qc-entries/report">'),
    'report filters stay on the canonical bookmarkable GET URL');
$check(str_contains($reportView, '/apps/manufacturing/qc-entries/print?<?= e($reportQuery) ?>')
    && str_contains($reportView, '/apps/manufacturing/qc-entries/export?<?= e($reportQuery) ?>'),
    'print and CSV controls share the normalized filter query');
$check(str_contains($reportView, "'from_date' => \$defaultFrom")
    && str_contains($reportView, "'production_entry_id' =>"),
    'report query includes the full normalized filter set');

// --- Printable view (shared body/styles partials) ---
$printView = (string)file_get_contents($root . '/apps/Manufacturing/modules/QCEntries/Views/print.php');
$bodyPartial = (string)file_get_contents($root . '/apps/Manufacturing/modules/QCEntries/Views/partials/report-body.php');
$stylesPartial = (string)file_get_contents($root . '/apps/Manufacturing/modules/QCEntries/Views/partials/report-styles.php');
$check(str_contains($stylesPartial, '@media print') && str_contains($stylesPartial, '.no-print')
    && str_contains($printView, 'onclick="window.print()"'),
    'print view provides print styling, hides controls and offers a print action');
$check(str_contains($bodyPartial, 'report_export_truncated') && str_contains($bodyPartial, '$exportTruncated'),
    'print output discloses dataset truncation when applicable');
$check(str_contains($bodyPartial, 'foreach ($rows as $r)'),
    'print output renders the full admitted dataset rows');
$check(!str_contains($bodyPartial, 'DB::') && !str_contains($bodyPartial, 'SELECT '),
    'print view executes no SQL of its own');
$readyPosition = strpos($bodyPartial, 'elseif ($ready)');
$rowsPosition = strpos($bodyPartial, 'foreach ($rows as $r)');
$check($readyPosition !== false && $rowsPosition !== false && $readyPosition < $rowsPosition,
    'dataset rows are gated behind the ready state');
$check(str_contains($bodyPartial, "elseif (\$selectionState === 'denied')")
    && str_contains($bodyPartial, 'elseif ($filterInvalid)')
    && str_contains($bodyPartial, 'elseif ($evidenceUnavailable || $summary === null)'),
    'denied scope, invalid filters and unavailable evidence fail closed with notices');
$check(str_contains($printView, '/apps/manufacturing/qc-entries/report?<?= e($reportQuery) ?>')
    && str_contains($printView, '/apps/manufacturing/qc-entries/export?<?= e($reportQuery) ?>'),
    'print toolbar returns with the same normalized filters');

// --- Locale coverage ---
$printKeys = [
    'q_c_entries.report_print_title',
    'q_c_entries.report_print_back',
    'q_c_entries.report_print_generated_at',
    'q_c_entries.report_print_rows_title',
    'q_c_entries.report_print_col_id',
    'q_c_entries.report_print_col_date',
    'q_c_entries.report_print_col_part',
    'q_c_entries.report_print_col_approval',
];
foreach (['en', 'ja', 'ne'] as $locale) {
    $labels = require $root . '/apps/Manufacturing/modules/QCEntries/Resources/lang/' . $locale . '.php';
    $labels = is_array($labels) ? $labels : [];
    $missing = [];
    foreach ($printKeys as $key) {
        if (trim((string)($labels[$key] ?? '')) === '') {
            $missing[] = $key;
        }
    }
    $check($missing === [], $locale . ' QC print locale defines every label');
}

echo sprintf("QC report print: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
