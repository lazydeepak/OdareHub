<?php
declare(strict_types=1);

/**
 * Database-free probe for OH-MFG-QC-REPORT-PDF-01.
 *
 * Exercises the real glyph-coverage helper against the module-owned
 * conservative glyph policy (no vendor font internals), the 200-row PDF
 * boundary, the shared print/PDF content, the
 * standalone PDF HTML (no wrapper/navigation), the route/authorization
 * wiring and locale coverage. It also renders a synthetic 200-row PDF and
 * reports elapsed time and peak memory. No database is contacted;
 * authenticated HTTP qualification remains deferred.
 */

$root = dirname(__DIR__, 5);
define('APP_ROOT', $root);
require_once $root . '/vendor/autoload.php';
require_once $root . '/app/Core/helpers.php';
require_once $root . '/apps/Manufacturing/modules/QCEntries/Services/QcReportService.php';
require_once $root . '/apps/Manufacturing/modules/QCEntries/Services/QcReportPdfService.php';
require_once $root . '/app/Core/PdfService.php';

use App\Core\PdfService;
use Plugins\QCEntries\Services\QcReportPdfService;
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

// --- Row boundary ---
$check(QcReportPdfService::MAX_ROWS === 200, 'PDF row limit is 200');
$check(!QcReportPdfService::exceedsRowLimit(199) && !QcReportPdfService::exceedsRowLimit(200),
    'PDF accepts results up to the limit');
$check(QcReportPdfService::exceedsRowLimit(201) && QcReportPdfService::exceedsRowLimit(5000),
    'PDF refuses results above the limit');

// --- Glyph coverage against the bundled DejaVu metrics ---
$check(QcReportPdfService::unsupportedCharacters(['ABC xyz 0123']) === [],
    'ASCII text is supported');
$check(QcReportPdfService::unsupportedCharacters(['é', 'ñ', 'ü', 'Ç']) === [],
    'representative Latin-1 and Latin Extended-A characters are supported');
$check(QcReportPdfService::unsupportedCharacters(['·', '—', '–', '€', '“quoted”']) === [],
    'verified punctuation and symbols (including · and —) are supported');
$check(QcReportPdfService::unsupportedCharacters(['ABC あ']) === ['あ'],
    'Japanese text is detected as unsupported');
$check(QcReportPdfService::unsupportedCharacters(['क']) === ['क'],
    'Devanagari text is detected as unsupported');
$check(QcReportPdfService::unsupportedCharacters(['ok 😀']) === ['😀'],
    'Emoji is detected as unsupported');
$check(QcReportPdfService::unsupportedCharacters(["\xC3\x28"]) === [QcReportPdfService::MALFORMED_UTF8],
    'malformed UTF-8 is refused explicitly');
$check(QcReportPdfService::unsupportedHtmlCharacters('<style>.x{color:#000}</style><p>ABC</p>') === [],
    'HTML markup and style blocks do not count as text');
$check(QcReportPdfService::unsupportedHtmlCharacters('<p>&#12354;</p>') === ['あ'],
    'entity-encoded unsupported characters are detected');
$check(QcReportPdfService::unsupportedHtmlCharacters('<p>&mdash; &middot; &eacute;</p>') === [],
    'entity-encoded supported characters pass');

// --- Synthetic dataset and shared content ---
$rows = [];
for ($i = 1; $i <= 200; $i++) {
    $rows[] = [
        'qc_entry_id' => $i,
        'production_entry_id' => 1000 + $i,
        'production_plan_id' => 500 + $i,
        'product_id' => 21,
        'parts_number' => 'PN-' . str_pad((string)$i, 4, '0', STR_PAD_LEFT),
        'parts_name' => 'Widget ' . $i,
        'qc_type' => 'Final',
        'inspection_at' => '2026-12-10 09:00:00',
        'production_date' => '2026-12-09',
        'checked_qty' => '10.00',
        'pass_qty' => '9.00',
        'fail_qty' => '1.00',
        'unclassified_qty' => '0.00',
        'qc_status' => 'Open',
        'workflow_state' => 'approved',
        'approval_status' => 'Approved',
        'quality_state' => 'approved',
        'historical_ipm_state' => 'attributed',
    ];
}
$summary = QcReportService::summarizeRows($rows);
$baseData = [
    'report' => [
        'report_key' => 'manufacturing.qcentries.overview',
        'owner' => 'module',
        'scope' => 'qcentries',
        'permission' => 'app.manufacturing.access',
    ],
    'selection_state' => 'ready',
    'organization_id' => 7,
    'organization_labels' => [7 => 'Acme Manufacturing'],
    'filters' => [
        'from_date' => '2026-12-01',
        'to_date' => '2026-12-10',
        'qc_type' => 'Final',
        'quality_state' => 'approved',
        'product_id' => 21,
        'production_entry_id' => 0,
    ],
    'filter_invalid' => false,
    'summary' => $summary,
    'by_type' => $summary['by_type'],
    'by_quality_state' => $summary['by_quality_state'],
    'rows' => $rows,
    'evidence_unavailable' => false,
    'export_truncated' => false,
];
$renderPdf = static function (array $data): string {
    extract($data, EXTR_SKIP);
    ob_start();
    require APP_ROOT . '/apps/Manufacturing/modules/QCEntries/Views/pdf.php';
    return (string)ob_get_clean();
};
$html = $renderPdf($baseData);
$check(substr_count($html, '<td>#') === 200, 'standalone PDF HTML renders all 200 rows');
$check(!str_contains($html, 'admin-wrapper') && !str_contains($html, '<nav') && !str_contains($html, 'module-header'),
    'standalone PDF HTML excludes the admin wrapper and navigation');
$check(QcReportPdfService::unsupportedHtmlCharacters($html) === [],
    'synthetic English PDF content passes glyph verification');

$truncatedHtml = $renderPdf(['export_truncated' => true] + $baseData);
$check(str_contains($truncatedHtml, '5,000'), 'PDF discloses dataset truncation when applicable');

$unsupportedData = $baseData;
$unsupportedData['rows'][0]['parts_name'] = 'あ';
$unsupported = QcReportPdfService::unsupportedHtmlCharacters($renderPdf($unsupportedData));
$check(in_array('あ', $unsupported, true), 'end-to-end PDF HTML detects unsupported dynamic text');

// --- View/route/controller wiring ---
$printView = (string)file_get_contents($root . '/apps/Manufacturing/modules/QCEntries/Views/print.php');
$pdfView = (string)file_get_contents($root . '/apps/Manufacturing/modules/QCEntries/Views/pdf.php');
$check(str_contains($printView, "partials/report-body.php") && str_contains($pdfView, "partials/report-body.php"),
    'print and PDF share one report body partial');
$check(str_contains($printView, "partials/report-data.php") && str_contains($pdfView, "partials/report-data.php"),
    'print and PDF share one data normalization partial');
$check(!str_contains($pdfView, 'admin-wrapper-open.php'), 'PDF view is standalone');

$routes = (string)file_get_contents($root . '/apps/Manufacturing/modules/QCEntries/routes.php');
$check(str_contains($routes, "\$router->get('/apps/manufacturing/qc-entries/print-pdf', \$renderQcPrintPdf)"),
    'canonical QC PDF route is registered');
$check(str_contains($routes, "\$target = '/apps/manufacturing/qc-entries/print-pdf'")
    && str_contains($routes, "\$router->get('/qc-entries/print-pdf'"),
    'PDF compatibility alias redirects to the canonical route');
$pdfHandler = substr($routes, (int)strpos($routes, '$renderQcPrintPdf = function'), 400);
$check(str_contains($pdfHandler, "Auth::requireAppAccess('manufacturing')")
    && str_contains($pdfHandler, 'Auth::bootSession()')
    && str_contains($pdfHandler, 'QCEntriesController::printPdf($view)'),
    'PDF route preserves the module access gate');

$controller = (string)file_get_contents($root . '/apps/Manufacturing/modules/QCEntries/Controllers/QCEntriesController.php');
$pdfMethod = substr($controller, (int)strpos($controller, 'public static function printPdf'), 3200);
$check(str_contains($pdfMethod, 'self::buildReportPayload()'),
    'PDF reuses the shared admitted payload');
$check(str_contains($pdfMethod, 'QcReportPdfService::exceedsRowLimit(')
    && str_contains($pdfMethod, 'QcReportPdfService::unsupportedHtmlCharacters('),
    'PDF enforces the row limit and glyph verification');
$check(str_contains($pdfMethod, '$pdf->stream($binary, $filename, true)'),
    'PDF streams as a download attachment');
$check(!str_contains($pdfMethod, 'ExportHistoryService') && !str_contains($pdfMethod, 'recordSuccess'),
    'PDF performs no export-history writes');

$reportView = (string)file_get_contents($root . '/apps/Manufacturing/modules/QCEntries/Views/report.php');
$check(str_contains($reportView, '/apps/manufacturing/qc-entries/print-pdf?<?= e($reportQuery) ?>'),
    'report screen offers the localized PDF control with the normalized filters');

// --- Locale coverage ---
$pdfKeys = [
    'q_c_entries.report_pdf_download',
    'q_c_entries.report_pdf_refused_title',
    'q_c_entries.report_pdf_refused_rows',
    'q_c_entries.report_pdf_refused_glyphs',
    'q_c_entries.report_pdf_refused_unavailable',
];
foreach (['en', 'ja', 'ne'] as $locale) {
    $labels = require $root . '/apps/Manufacturing/modules/QCEntries/Resources/lang/' . $locale . '.php';
    $labels = is_array($labels) ? $labels : [];
    $missing = [];
    foreach ($pdfKeys as $key) {
        if (trim((string)($labels[$key] ?? '')) === '') {
            $missing[] = $key;
        }
    }
    $check($missing === [], $locale . ' QC PDF locale defines every label');
}

// --- Synthetic PDF generation and resource measurement ---
$pdf = new PdfService();
$check($pdf->isReady(), 'Dompdf renderer is available');
if ($pdf->isReady()) {
    if (function_exists('memory_reset_peak_usage')) {
        memory_reset_peak_usage();
    }
    $start = microtime(true);
    $binary = $pdf->outputFromHtml($html, ['paper' => 'A4', 'orientation' => 'portrait']);
    $elapsed = microtime(true) - $start;
    $peak = memory_get_peak_usage(true);
    $check(str_starts_with($binary, '%PDF'), 'synthetic 200-row output has a %PDF signature');
    echo sprintf(
        "MEASURE: 200-row PDF bytes=%d time=%.3fs peak=%.1fMB\n",
        strlen($binary),
        $elapsed,
        $peak / 1048576
    );
}

echo sprintf("QC report PDF: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
