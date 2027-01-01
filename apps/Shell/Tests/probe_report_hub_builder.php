<?php

declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__, 3));
require_once APP_ROOT . '/apps/Shell/Services/ReportHubService.php';

use Apps\Shell\Services\ReportHubService;

$passed = 0;
$failed = 0;
$assert = static function (bool $condition, string $message) use (&$passed, &$failed): void {
    echo ($condition ? 'PASS ' : 'FAIL ') . $message . "\n";
    $condition ? $passed++ : $failed++;
};

$assert(method_exists(ReportHubService::class, 'builderSources'), 'hub service exposes builderSources()');
$assert(method_exists(ReportHubService::class, 'routesFor'), 'hub service exposes routesFor() capability map');

$routesSource = (string)file_get_contents(APP_ROOT . '/apps/Shell/routes.php');
$assert(str_contains($routesSource, "/apps/shell/reports/build"), 'builder route is registered in Shell routes');
$assert(str_contains($routesSource, 'builderSources'), 'builder route resolves sources via ReportHubService');

$viewSource = (string)file_get_contents(APP_ROOT . '/apps/Shell/Views/reports/build.php');
$assert(str_contains($viewSource, 'report-builder-top'), 'builder view has the top source/view-type bar');
$assert(str_contains($viewSource, 'report-builder-filters'), 'builder view has the right-side filters panel');
$assert(str_contains($viewSource, '<iframe'), 'builder view embeds merged report frames in the main area');
$assert(str_contains($viewSource, 'window.print()'), 'builder print/save action calls window.print');
$assert(str_contains($viewSource, 'name="sources[]"'), 'builder sources are selectable checkboxes');
$assert(str_contains($viewSource, 'name="layout"'), 'builder view-type (layout) selector exists');
$assert(str_contains($viewSource, 'date_from') && str_contains($viewSource, 'date_to'), 'builder forwards date filters to embedded reports');

foreach (['en', 'ja', 'ne'] as $locale) {
    $lang = (string)file_get_contents(APP_ROOT . '/apps/Shell/Resources/lang/' . $locale . '.php');
    $assert(
        str_contains($lang, "'reports.builder_title'") && str_contains($lang, "'reports.builder_print_save'"),
        $locale . ' catalog carries builder strings'
    );
}

$css = (string)file_get_contents(APP_ROOT . '/apps/Shell/styles/shell-navigation.css');
$assert(str_contains($css, 'report-builder-body') && str_contains($css, '@media print'), 'builder layout + print CSS lives in the owning Shell stylesheet');

// ── Builder state normalization (Pass 383 v2, pure) ──
require_once APP_ROOT . '/apps/Shell/Services/ReportMergeService.php';
$sources = [
    ['report_key' => 'manufacturing.production_plans.next_two_weeks', 'view_url' => '/apps/manufacturing/production-plans/report'],
    ['report_key' => 'manufacturing.material_management.overview', 'view_url' => '/apps/manufacturing/materials/report'],
    ['report_key' => 'platform.company_setup.overview', 'view_url' => null],
];
$state = \Apps\Shell\Services\ReportHubService::builderState([], $sources);
$assert($state['selectedKeys'] === ['manufacturing.production_plans.next_two_weeks', 'manufacturing.material_management.overview'], 'first visit defaults to plans + materials when available');
$assert($state['mode'] === 'sections' && $state['layout'] === 'stacked', 'first visit defaults to sections/stacked');
$state = \Apps\Shell\Services\ReportHubService::builderState(['state_submitted' => '1', 'sources' => []], $sources);
$assert($state['selectedKeys'] === [], 'explicitly submitted empty selection stays empty (no silent defaults)');
$state = \Apps\Shell\Services\ReportHubService::builderState([
    'state_submitted' => '1',
    'sources' => ['manufacturing.material_management.overview', 'platform.company_setup.overview', 'bogus.key'],
    'mode' => 'merged',
    'layout' => 'grid',
    'date_from' => '2026-13-40',
    'date_to' => '2026-02-01',
    'q' => '  steel ',
    'f' => ['manufacturing.material_management.overview' => ['date_from' => '2026-01-05', 'status' => 'Critical']],
], $sources);
$assert($state['selectedKeys'] === ['manufacturing.material_management.overview'], 'submitted selection intersects available linkable sources only');
$assert($state['mode'] === 'merged' && $state['layout'] === 'grid', 'mode/layout whitelist normalization');
$assert($state['globalFilters']['date_from'] === '' && $state['globalFilters']['date_to'] === '2026-02-01' && $state['globalFilters']['q'] === 'steel', 'global filters validated (bad dates dropped, search trimmed)');
$assert(($state['perSourceFilters']['manufacturing.material_management.overview']['date_from'] ?? '') === '2026-01-05', 'per-source date filter captured');
$effective = \Apps\Shell\Services\ReportMergeService::effectiveFilters($state['perSourceFilters']['manufacturing.material_management.overview'], $state['globalFilters']);
$assert($effective['date_from'] === '2026-01-05' && $effective['date_to'] === '2026-02-01' && $effective['q'] === 'steel' && $effective['status'] === 'Critical', 'effective filters merge per-source overrides over globals field-by-field');

// ── Merge alignment (pure) ──
$merged = \Apps\Shell\Services\ReportMergeService::mergeOutputs([
    'a' => ['title' => 'Alpha', 'columns' => ['date' => 'Date', 'qty' => 'Qty'], 'rows' => [['date' => '2026-01-01', 'qty' => 3, '_date' => '2026-01-01']]],
    'b' => ['title' => 'Beta', 'columns' => ['part' => 'Part', 'qty' => 'Quantity'], 'rows' => [['part' => 'Widget', 'qty' => 5]]],
]);
$assert(array_keys($merged['columns']) === ['__source', 'date', 'qty', 'part'], 'merged columns union in first-seen order with Source first');
$assert(($merged['rows'][0]['__source'] ?? '') === 'Alpha' && ($merged['rows'][1]['__source'] ?? '') === 'Beta' && ($merged['rows'][1]['qty'] ?? null) === 5, 'merged rows carry source tags and keep provider values');
$assert(!isset($merged['rows'][0]['_date']), 'internal underscore keys are dropped from merged rows');
$assert(in_array('manufacturing.material_management.overview', \Apps\Shell\Services\ReportMergeService::providerKeys(), true), 'materials is a merged-mode pilot provider');
$assert(in_array('manufacturing.production_plans.next_two_weeks', \Apps\Shell\Services\ReportMergeService::providerKeys(), true), 'production plans is a merged-mode pilot provider');

// ── Chart layout normalization + series extraction (Pass 384) ──
$chartState = \Apps\Shell\Services\ReportHubService::builderState([
    'state_submitted' => '1',
    'sources' => ['manufacturing.material_management.overview'],
    'mode' => 'merged',
    'layout' => 'chart',
], $sources);
$assert($chartState['layout'] === 'chart' && $chartState['mode'] === 'merged', 'chart layout survives in merged mode');
$sectionsChart = \Apps\Shell\Services\ReportHubService::builderState([
    'state_submitted' => '1',
    'sources' => ['manufacturing.material_management.overview'],
    'mode' => 'sections',
    'layout' => 'chart',
], $sources);
$assert($sectionsChart['layout'] === 'stacked', 'chart layout normalizes back to stacked in sections mode');

$series = \Apps\Shell\Services\ReportMergeService::chartSeriesFromOutputs([
    'a' => ['title' => 'Alpha', 'rows' => [
        ['_chart_label' => 'One', '_chart_value' => 5],
        ['_chart_label' => 'Two', '_chart_value' => 'not-numeric'],
        ['_chart_label' => 'Three', '_chart_value' => 2.5],
    ]],
    'b' => ['title' => 'Beta', 'rows' => [['qty' => 9]]],
]);
$assert(isset($series['Alpha']) && count($series['Alpha']) === 2, 'chart series keeps numeric points only, grouped by source title');
$assert(($series['Alpha'][0]['value'] ?? null) === 5.0 && ($series['Alpha'][1]['value'] ?? null) === 2.5, 'chart series preserves numeric values in provider order');
$assert(!isset($series['Beta']), 'chart series omits sources without numeric chart values');

// ── Professional polish (Pass 385): chips, grouped merged rows, chart tracks ──
$assert(str_contains($css, '.report-builder-sources input[type="checkbox"]'), 'sources checkboxes are scoped-compact (Pass 385)');
$assert(str_contains($css, 'report-builder-chart-track'), 'chart bars sit on visible tracks (Pass 385)');
$assert(str_contains($css, 'report-builder-cards') && str_contains($css, 'report-builder-main-actions'), 'cards view + main-area actions styled (Pass 386)');
$assert(str_contains($viewSource, 'report-builder-chart-track') && str_contains($viewSource, 'builder_chart_all_zero'), 'chart view renders tracks + all-zero notice (Pass 385)');
$assert(str_contains($viewSource, '<progress class="report-builder-chart-bar"') && !str_contains($viewSource, 'report-builder-chart-bar" style='), 'chart bars use native progress values without inline styles (Pass 385)');
$assert(str_contains($viewSource, 'reports.builder_source_column'), 'merged view is ONE table with a Source column (Pass 386)');
$assert(str_contains($viewSource, 'report-builder-main-actions') && str_contains($viewSource, 'reportBuilderPrintMain'), 'main area carries Print/PDF actions (Pass 386)');
$assert(str_contains($viewSource, 'report-builder-cards') && str_contains($viewSource, 'builder_layout_cards'), 'cards view renders merged rows as cards (Pass 386)');
foreach (['en', 'ja', 'ne'] as $locale) {
    $lang = (string)file_get_contents(APP_ROOT . '/apps/Shell/Resources/lang/' . $locale . '.php');
    $assert(str_contains($lang, "'reports.builder_chart_all_zero'"), $locale . ' catalog carries chart all-zero string');
}

// Plan forms: conditional Machine required marker on all four twins (Pass 385).
foreach ([
    '/apps/Manufacturing/modules/ProductionPlans/Views/add.php',
    '/apps/Manufacturing/modules/ProductionPlans/Views/edit.php',
    '/apps/Manufacturing/Views/production_plans/add.php',
    '/apps/Manufacturing/Views/production_plans/edit.php',
] as $planView) {
    $planSource = (string)file_get_contents(APP_ROOT . $planView);
    $assert(
        str_contains($planSource, 'data-machine-required') && str_contains($planSource, "select[name=\"production_by\"]"),
        'plan form twin toggles Machine marker by production_by: ' . basename($planView)
    );
}

// ── True single-table merge expansion + cards state (Pass 386) ──
foreach ([
    'manufacturing.production_queue.overview',
    'manufacturing.qcentries.overview',
    'manufacturing.production_entries.overview',
    'manufacturing.products.overview',
] as $providerKey) {
    $assert(in_array($providerKey, \Apps\Shell\Services\ReportMergeService::providerKeys(), true), 'merged-mode provider registered: ' . $providerKey);
}
$cardsState = \Apps\Shell\Services\ReportHubService::builderState([
    'state_submitted' => '1',
    'sources' => ['manufacturing.material_management.overview'],
    'mode' => 'merged',
    'layout' => 'cards',
], $sources);
$assert($cardsState['layout'] === 'cards' && $cardsState['mode'] === 'merged', 'cards layout survives in merged mode');
$sectionsCards = \Apps\Shell\Services\ReportHubService::builderState([
    'state_submitted' => '1',
    'sources' => ['manufacturing.material_management.overview'],
    'mode' => 'sections',
    'layout' => 'cards',
], $sources);
$assert($sectionsCards['layout'] === 'stacked', 'cards layout normalizes back to stacked in sections mode');
foreach (['en', 'ja', 'ne'] as $locale) {
    $lang = (string)file_get_contents(APP_ROOT . '/apps/Shell/Resources/lang/' . $locale . '.php');
    $assert(str_contains($lang, "'reports.builder_layout_cards'") && str_contains($lang, "'reports.builder_source_column'"), $locale . ' catalog carries cards + source-column strings');
}

// ── Production rounds R1-R4 (Pass 387): provider i18n, table a11y, PDF filters ──
$mergeServiceSource = (string)file_get_contents(APP_ROOT . '/apps/Shell/Services/ReportMergeService.php');
$assert(str_contains($mergeServiceSource, 'TITLE_LABEL_KEYS') && str_contains($mergeServiceSource, "function_exists('t')"), 'R1 provider titles/columns localize with guarded fallback');
$assert(str_contains($viewSource, 'scope="col"') && str_contains($viewSource, 'builder_merged_caption'), 'R2 merged table has caption + column scopes');
$assert(str_contains($viewSource, '<h3><?= e((string)($mergedRow[') && !str_contains($viewSource, '<h4>'), 'R3 cards use h3 source headings');
$assert(str_contains($mergeServiceSource, '<h2>Filters</h2>'), 'R4 PDF document lists applied filters');
foreach (['en', 'ja', 'ne'] as $locale) {
    $lang = (string)file_get_contents(APP_ROOT . '/apps/Shell/Resources/lang/' . $locale . '.php');
    $assert(str_contains($lang, "'reports.column_status'") && str_contains($lang, "'reports.provider_materials'") && str_contains($lang, "'reports.builder_merged_caption'"), $locale . ' catalog carries R1/R2 strings');
}

// ── Production rounds R5-R8 (Pass 387): PDF cards, print page, filter aliases, providers ──
$assert(str_contains($mergeServiceSource, '$pdfIsCards'), 'R5 PDF renders card blocks in cards layout');
$assert(str_contains($css, '@page builder-landscape') && str_contains($css, 'table-header-group'), 'R6 print uses named landscape page + repeating table header');
$assert(str_contains($viewSource, "['from']") && str_contains($viewSource, "['from_date']") && str_contains($viewSource, "['search']"), 'R7 section frames forward filter aliases');
$assert(in_array('manufacturing.machines.overview', \Apps\Shell\Services\ReportMergeService::providerKeys(), true), 'R8 machines provider registered');
$assert(in_array('manufacturing.dispatch_entries.execution', \Apps\Shell\Services\ReportMergeService::providerKeys(), true), 'R8 dispatch provider registered');

// ── Production rounds R10-R14 (Pass 387): copy link, preset hardening, notices, busy ──
$assert(str_contains($viewSource, 'reportBuilderCopyLink') && str_contains($viewSource, 'navigator.clipboard'), 'R10 builder link copy action exists');
$assert(str_contains($viewSource, 'URLSearchParams') && str_contains($viewSource, 'presetNames.length >= 20'), 'R11 presets sanitize on apply and cap at 20');
$assert(str_contains($mergeServiceSource, "'emptySources'") && str_contains($viewSource, 'builder_merged_empty_sources'), 'R13 per-source empty/failed notices surface in merged view');
$assert(str_contains($viewSource, 'aria-busy'), 'R14 form submit marks main area busy and disables submit');
foreach (['en', 'ja', 'ne'] as $locale) {
    $lang = (string)file_get_contents(APP_ROOT . '/apps/Shell/Resources/lang/' . $locale . '.php');
    $assert(str_contains($lang, "'reports.builder_copy_link'") && str_contains($lang, "'reports.builder_merged_empty_sources'"), $locale . ' catalog carries R10/R13 strings');
}

// ── Production rounds R15-R19 (Pass 387): responsive, hub links, CSV, chart max, print head ──
$hubSource = (string)file_get_contents(APP_ROOT . '/apps/Shell/Views/reports/hub.php');
$assert(str_contains($hubSource, 'hub_open_in_builder') && str_contains($hubSource, 'mode=merged'), 'R16 hub rows preselect the source in the builder');
$routesSource2 = (string)file_get_contents(APP_ROOT . '/apps/Shell/routes.php');
$assert(str_contains($routesSource2, "format'] ?? '') === 'csv'") && str_contains($routesSource2, 'text/csv'), 'R17 merged CSV download endpoint exists');
$assert(str_contains($css, '@media (max-width:560px)'), 'R15 narrow-pane responsive rules exist');
$assert(str_contains($viewSource, 'builder_chart_max') && str_contains($viewSource, 'report-builder-print-head'), 'R18 chart maximum caption + R19 print-only header render');
foreach (['en', 'ja', 'ne'] as $locale) {
    $lang = (string)file_get_contents(APP_ROOT . '/apps/Shell/Resources/lang/' . $locale . '.php');
    $assert(str_contains($lang, "'reports.hub_open_in_builder'") && str_contains($lang, "'reports.builder_csv_save'"), $locale . ' catalog carries R16/R17 strings');
}

// ── Production rounds R20-R23 (Pass 387): chart a11y, focus visibility, section links ──
$assert(str_contains($viewSource, 'aria-label="<?= e((string)($chartPoint['), 'R20 chart progress bars carry label+value aria-labels');
$assert(str_contains($css, ':focus-visible'), 'R21 builder controls have scoped focus-visible outlines');
$sectionsOpenCount = substr_count($viewSource, "reports.action_view");
$assert($sectionsOpenCount >= 2, 'R22 every embedded section links out to its source report');
$assert(str_contains($css, 'report-builder-section-head'), 'R22 section heading row is styled in owning Shell CSS');

// ── Check-round fixes (Pass 388): clipboard fallback + filtered-empty message ──
$assert(str_contains($viewSource, "document.execCommand('copy')"), 'copy-link falls back when clipboard write is denied');
$assert(str_contains($viewSource, 'builder_merged_no_rows'), 'merged zero-row state uses its own message, not the no-source text');
foreach (['en', 'ja', 'ne'] as $locale) {
    $lang = (string)file_get_contents(APP_ROOT . '/apps/Shell/Resources/lang/' . $locale . '.php');
    $assert(str_contains($lang, "'reports.builder_merged_no_rows'"), $locale . ' catalog carries merged no-rows string');
}

// ── Screenshot fixes (Pass 389): sidebar breakpoint, single PDF affordance, empty-state recovery ──
$assert(str_contains($css, '@media (max-width:860px)'), 'filter sidebar stays right at normal pane widths (860px stack breakpoint)');
$assert(substr_count($viewSource, 'builder_pdf_save') === 1, 'PDF/Save affordance exists exactly once (main-area actions)');
$assert(str_contains($viewSource, 'builder_empty_defaults'), 'empty state offers one-click return to default sources');

// ── Compact sources panel (Pass 390) ──
$assert(str_contains($viewSource, '<details class="report-builder-sources-panel">') && str_contains($viewSource, '$selectedSummary'), 'sources live in a collapsed summary panel showing the current selection');
$assert(str_contains($css, 'report-builder-sources-panel') && str_contains($css, 'max-height:264px'), 'sources panel + capped scrollable chip grid are styled in owning Shell CSS');
foreach (['en', 'ja', 'ne'] as $locale) {
    $lang = (string)file_get_contents(APP_ROOT . '/apps/Shell/Resources/lang/' . $locale . '.php');
    $assert(str_contains($lang, "'reports.builder_sources_none'"), $locale . ' catalog carries sources-none string');
}

// ── Screenshot rounds R391-R394 (Pass 391 batch A) ──
$assert(str_contains($css, 'max-height:calc(100vh - 24px)') && str_contains($css, 'overflow-y:auto'), 'R391 filter sidebar scrolls internally instead of stretching the page');
$assert(str_contains($viewSource, 'reportBuilderSelectAll') && str_contains($viewSource, 'reportBuilderClearSelection'), 'R392 sources panel offers select-all/clear');
$assert(str_contains($css, '.report-builder-main-actions{display:flex;flex-wrap:wrap;gap:8px;align-items:center;position:sticky'), 'R393 main-area actions stay reachable while scrolling');
$assert(str_contains($css, 'max-height:70vh') && str_contains($css, '.report-builder-merged-wrap th{white-space:nowrap;position:sticky'), 'R394 merged table viewport caps height with sticky header');

// ── Screenshot rounds R395-R399 (Pass 391 batch B) ──
$assert(str_contains($css, 'td:first-child{white-space:normal;overflow-wrap:anywhere;position:sticky;left:0'), 'R395 Source column sticks during horizontal scroll');
$assert(str_contains($viewSource, 'window.innerHeight * 0.85'), 'R396 embedded frames cap screen height at 85vh (expanded only for print)');
$assert(str_contains($viewSource, '$chartFmt'), 'R397 chart values trim trailing .00');
$assert(str_contains($viewSource, 'builder_layout_table') && str_contains($viewSource, "\$mode === 'merged'"), 'R398 layout options adapt to mode (Table/Chart/Cards vs Stacked/Grid)');
$assert(str_contains($viewSource, 'builder_sources_unavailable_hint') && str_contains($viewSource, '$hasUnavailableSource'), 'R399 unavailable sources get an explanatory hint when present');

// ── Screenshot rounds R400-R404 (Pass 391 batch C) ──
$assert(str_contains($viewSource, '$filterGroupIndex === 0'), 'R400 only the first per-source filter group starts open');
$assert(str_contains($viewSource, 'pairDateInputs'), 'R401 date_from syncs date_to min per filter pair');
$assert(str_contains($css, '.report-builder-sources-panel summary span'), 'R402 sources summary ellipsizes instead of wrapping tall');
$assert(str_contains($css, '.report-builder-sources-panel{flex:1 1 100%;min-width:0'), 'Pass 512 summary panel can shrink (min-width:0) so 375px summary ellipsizes inside panel instead of clipping at card edge');
$assert(count(\Apps\Shell\Services\ReportMergeService::providerKeys()) === 9, 'Pass 513 exactly 9 merged-table provider keys registered (remaining hub sources are sections-only)');
$assert(str_contains($viewSource, 'ReportMergeService::providerKeys()') && str_contains($viewSource, 'report-builder-capability') && str_contains($viewSource, 'builder_capability_merged') && str_contains($viewSource, 'builder_capability_sections_only'), 'Pass 513 sources panel labels each source merged-table vs separate-section from providerKeys()');
$assert(str_contains($css, '.report-builder-capability{'), 'Pass 513 capability labels styled in owning Shell CSS');
$assert(str_contains($routesSource, 'csv_requires_merged') && str_contains($routesSource, 'csv_no_data') && str_contains($routesSource, "\$key !== '__source'"), 'Pass 514 direct Sections CSV redirects with localized notice; empty merged schema detected beyond internal Source column');
$assert(!str_contains($routesSource, "'report_key', 'title', 'view_url'"), 'Pass 514 source-list CSV fallback attachment removed (Sections CSV never downloads a listing)');
$assert(str_contains($viewSource, "\$mode === 'merged' && \$csvUrl !== ''") && str_contains($viewSource, 'builder_csv_requires_merged') && str_contains($viewSource, 'builder_csv_no_data'), 'Pass 514 CSV action renders only in Merged mode with localized notices');
$asidePos = strpos($viewSource, '<aside class="report-builder-filters">');
$mainPos = strpos($viewSource, '<main class="report-builder-main');
$assert($asidePos !== false && $mainPos !== false && $asidePos < $mainPos, 'Pass 515 filters aside precedes main in DOM (controls-first keyboard/AT order)');
$assert(str_contains($css, 'min-width:0;grid-column:2;grid-row:1') && str_contains($css, 'min-width:0;grid-column:1;grid-row:1') && str_contains($css, '.report-builder-main,.report-builder-filters{grid-column:auto;grid-row:auto}'), 'Pass 515 desktop grid placement main-left/filters-right same row (grid-row:1) with narrow-screen reset');
$assert((\Apps\Shell\Services\ReportHubService::routesFor('manufacturing.production_plans.next_two_weeks')['fragment'] ?? null) === '/apps/manufacturing/production-plans/report/fragment' && (\Apps\Shell\Services\ReportHubService::routesFor('manufacturing.material_management.overview')['fragment'] ?? null) === '/apps/manufacturing/materials/report/fragment', 'Pass 516 fragment URLs mapped for exactly the two pilot sources');
$assert((\Apps\Shell\Services\ReportHubService::routesFor('procurement.report.overview')['fragment'] ?? null) === null && str_contains($viewSource, '$frameUrlFor($source, true)') && str_contains($viewSource, '$source[\'fragment_url\']'), 'Pass 516 iframes prefer fragment URL when present; non-pilot sources have no fragment URL');
$plansRoutes516 = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/routes.php');
$materialsRoutes516 = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/MaterialManagement/routes.php');
$plansView516 = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/Views/report.php');
$materialsView516 = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/MaterialManagement/Views/report.php');
$assert(str_contains($plansRoutes516, '/apps/manufacturing/production-plans/report/fragment') && str_contains($materialsRoutes516, '/apps/manufacturing/materials/report/fragment'), 'Pass 516 both pilot modules register fragment routes');
$assert(str_contains($plansView516, 'if (!$fragment)') && str_contains($plansView516, '/apps/manufacturing/production-plans/report/fragment') && str_contains($materialsView516, 'if (!$fragment)'), 'Pass 516 pilot views render chromeless only in fragment mode (full pages keep admin wrapper)');
$assert(str_contains($plansView516, "e(function_exists('current_lang') ? (string)current_lang() : 'en')") && str_contains($materialsView516, "e(function_exists('current_lang') ? (string)current_lang() : 'en')") && !str_contains($plansView516, '<html lang="en">') && !str_contains($materialsView516, '<html lang="en">'), 'Pass 516 correction fragment document language follows active locale via current_lang() with escaping (no hardcoded lang)');
$assert((\Apps\Shell\Services\ReportHubService::routesFor('manufacturing.daily_orders.overview')['fragment'] ?? null) === '/apps/manufacturing/daily-orders/report/fragment' && (\Apps\Shell\Services\ReportHubService::routesFor('manufacturing.qcentries.overview')['fragment'] ?? null) === null, 'Pass 517 fragment URL mapped only for Daily Orders extension (other sources unchanged)');
$dailyRoutes517 = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/DailyOrders/routes.php');
$dailyView517 = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/DailyOrders/Views/report.php');
$assert(str_contains($dailyRoutes517, '/apps/manufacturing/daily-orders/report/fragment') && str_contains($dailyView517, 'if (!$fragment)') && str_contains($dailyView517, "'/apps/manufacturing/daily-orders/report/fragment' : '/apps/manufacturing/daily-orders/report'") && str_contains($dailyView517, "e(function_exists('current_lang') ? (string)current_lang() : 'en')"), 'Pass 517 Daily Orders fragment route registered; view omits wrapper only in fragment mode with fragment form target and locale-derived lang');
$assert((\Apps\Shell\Services\ReportHubService::routesFor('manufacturing.production_queue.overview')['fragment'] ?? null) === '/apps/manufacturing/production-queue/report/fragment' && (\Apps\Shell\Services\ReportHubService::routesFor('manufacturing.qcentries.overview')['fragment'] ?? null) === null, 'Pass 518 fragment URL mapped only for Production Queue extension (other sources unchanged)');
$queueRoutes518 = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/ProductionQueue/routes.php');
$queueView518 = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/ProductionQueue/Views/report.php');
$assert(str_contains($queueRoutes518, '/apps/manufacturing/production-queue/report/fragment') && str_contains($queueView518, 'if (!$fragment)') && str_contains($queueView518, "'/apps/manufacturing/production-queue/report/fragment' : '/apps/manufacturing/production-queue/report'") && str_contains($queueView518, "e(function_exists('current_lang') ? (string)current_lang() : 'en')"), 'Pass 518 Production Queue fragment route registered; view omits wrapper only in fragment mode with fragment form target and locale-derived lang');
$assert((\Apps\Shell\Services\ReportHubService::routesFor('manufacturing.production_entries.overview')['fragment'] ?? null) === '/apps/manufacturing/production-entries/report/fragment' && (\Apps\Shell\Services\ReportHubService::routesFor('manufacturing.qcentries.overview')['fragment'] ?? null) === null, 'Pass 519 fragment URL mapped only for Production Entries extension (other sources unchanged)');
$peRoutes519 = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/routes.php');
$peView519 = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/Views/report.php');
$assert(str_contains($peRoutes519, '/apps/manufacturing/production-entries/report/fragment') && str_contains($peView519, 'if (!$fragment)') && str_contains($peView519, "'/apps/manufacturing/production-entries/report/fragment' : '/apps/manufacturing/production-entries/report'") && str_contains($peView519, "e(function_exists('current_lang') ? (string)current_lang() : 'en')"), 'Pass 519 Production Entries fragment route registered; view omits wrapper only in fragment mode with fragment form target and locale-derived lang');
$assert((\Apps\Shell\Services\ReportHubService::routesFor('manufacturing.coverage.overview')['fragment'] ?? null) === '/apps/manufacturing/coverage/report/fragment' && (\Apps\Shell\Services\ReportHubService::routesFor('manufacturing.qcentries.overview')['fragment'] ?? null) === null, 'Pass 520 fragment URL mapped only for Coverage extension (other sources unchanged)');
$coverageRoutes520 = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/Coverage/routes.php');
$coverageView520 = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/Coverage/Views/report.php');
$assert(str_contains($coverageRoutes520, '/apps/manufacturing/coverage/report/fragment') && str_contains($coverageView520, 'if (!$fragment)') && str_contains($coverageView520, "e(function_exists('current_lang') ? (string)current_lang() : 'en')"), 'Pass 520 Coverage fragment route registered; view omits wrapper only in fragment mode with locale-derived lang');
$assert(str_contains($coverageView520, '<style>body{height:auto;min-height:0;overflow-y:auto}</style>'), 'Pass 520 correction fragment body override present (scrollable standalone fragment; shared shell body rule untouched)');
$assert(str_contains($coverageView520, 'ThemePreferenceService::defaultPreference()') && str_contains($coverageView520, 'data-theme="<?= e($fragmentEffectiveTheme) ?>"') && str_contains($coverageView520, "localStorage.getItem(storageKey)") && str_contains($coverageView520, 'prefers-color-scheme: dark') && !str_contains($coverageView520, 'data-theme="dark"'), 'Pass 520 theme correction server fallback attrs + localStorage/system bootstrap present, no hardcoded dark');
$assert((\Apps\Shell\Services\ReportHubService::routesFor('manufacturing.machines.overview')['fragment'] ?? null) === '/apps/manufacturing/machines/report/fragment' && (\Apps\Shell\Services\ReportHubService::routesFor('manufacturing.qcentries.overview')['fragment'] ?? null) === null, 'Pass 521 fragment URL mapped only for Machines extension (other sources unchanged)');
$machinesRoutes521 = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/Machines/routes.php');
$machinesView521 = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/Machines/Views/report.php');
$assert(str_contains($machinesRoutes521, '/apps/manufacturing/machines/report/fragment') && str_contains($machinesView521, 'if (!$fragment)') && str_contains($machinesView521, '<style>body{height:auto;min-height:0;overflow-y:auto}</style>') && str_contains($machinesView521, "e(function_exists('current_lang') ? (string)current_lang() : 'en')") && str_contains($machinesView521, 'ThemePreferenceService::defaultPreference()') && str_contains($machinesView521, "localStorage.getItem(storageKey)") && !str_contains($machinesView521, 'data-theme="dark"'), 'Pass 521 Machines fragment route registered; view omits wrapper only in fragment mode with scrollable body, locale-derived lang, theme fallback+bootstrap, no hardcoded dark');
$assert((\Apps\Shell\Services\ReportHubService::routesFor('manufacturing.ledger.overview')['fragment'] ?? null) === '/apps/manufacturing/ledger/report/fragment' && (\Apps\Shell\Services\ReportHubService::routesFor('manufacturing.qcentries.overview')['fragment'] ?? null) === null, 'Pass 522 fragment URL mapped only for Ledger extension (other sources unchanged)');
$ledgerRoutes522 = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/Ledger/routes.php');
$ledgerView522 = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/Ledger/Views/report.php');
$assert(str_contains($ledgerRoutes522, '/apps/manufacturing/ledger/report/fragment') && str_contains($ledgerView522, 'if (!$fragment)') && str_contains($ledgerView522, '<style>body{height:auto;min-height:0;overflow-y:auto}</style>') && str_contains($ledgerView522, "e(function_exists('current_lang') ? (string)current_lang() : 'en')") && str_contains($ledgerView522, 'ThemePreferenceService::defaultPreference()') && str_contains($ledgerView522, 'data-theme="<?= e($fragmentEffectiveTheme) ?>"') && str_contains($ledgerView522, "localStorage.getItem(storageKey)") && !str_contains($ledgerView522, 'data-theme="dark"'), 'Pass 522 Ledger fragment route registered; view omits wrapper only in fragment mode with scrollable body, locale-derived lang, theme fallback+bootstrap, no hardcoded dark');
$assert((\Apps\Shell\Services\ReportHubService::routesFor('manufacturing.dispatch_entries.execution')['fragment'] ?? null) === '/apps/manufacturing/dispatch-entries/report/fragment' && (\Apps\Shell\Services\ReportHubService::routesFor('manufacturing.qcentries.overview')['fragment'] ?? null) === null, 'Pass 523 fragment URL mapped only for Dispatch Entries extension (other sources unchanged)');
$dispatchRoutes523 = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/DispatchEntries/routes.php');
$dispatchView523 = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/DispatchEntries/Views/report.php');
$assert(str_contains($dispatchRoutes523, '/apps/manufacturing/dispatch-entries/report/fragment') && str_contains($dispatchView523, 'if (!$fragment)') && str_contains($dispatchView523, '<style>body{height:auto;min-height:0;overflow-y:auto}.report-key-value{overflow-wrap:anywhere}.card{backdrop-filter:none!important;-webkit-backdrop-filter:none!important}</style>') && str_contains($dispatchView523, 'ui-block report-key-value') && str_contains($dispatchView523, "e(function_exists('current_lang') ? (string)current_lang() : 'en')") && str_contains($dispatchView523, 'ThemePreferenceService::defaultPreference()') && str_contains($dispatchView523, 'data-theme="<?= e($fragmentEffectiveTheme) ?>"') && str_contains($dispatchView523, "localStorage.getItem(storageKey)") && !str_contains($dispatchView523, 'data-theme="dark"'), 'Pass 523 Dispatch Entries fragment route registered; view omits wrapper only in fragment mode with scrollable body, wrappable report key, backdrop-filter disabled on fragment cards, locale-derived lang, theme fallback+bootstrap, no hardcoded dark');
$assert((\Apps\Shell\Services\ReportHubService::routesFor('manufacturing.assembly_entries.execution')['fragment'] ?? null) === '/apps/manufacturing/assembly-queue/report/fragment' && (\Apps\Shell\Services\ReportHubService::routesFor('manufacturing.qcentries.overview')['fragment'] ?? null) === null, 'Pass 524 fragment URL mapped only for Assembly Entries extension (other sources unchanged)');
$assemblyRoutes524 = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/AssemblyEntries/routes.php');
$assemblyView524 = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/AssemblyEntries/Views/report.php');
$assert(str_contains($assemblyRoutes524, '/apps/manufacturing/assembly-queue/report/fragment') && str_contains($assemblyView524, 'if (!$fragment)') && str_contains($assemblyView524, 'ui-block report-key-value') && str_contains($assemblyView524, '.report-key-value{overflow-wrap:anywhere}') && str_contains($assemblyView524, '.card{backdrop-filter:none!important;-webkit-backdrop-filter:none!important}') && str_contains($assemblyView524, "e(function_exists('current_lang') ? (string)current_lang() : 'en')") && str_contains($assemblyView524, 'ThemePreferenceService::defaultPreference()') && str_contains($assemblyView524, "localStorage.getItem(storageKey)") && !str_contains($assemblyView524, 'data-theme="dark"'), 'Pass 524 Assembly Entries fragment route registered; view omits wrapper only in fragment mode with scrollable body, wrappable report key, backdrop-filter disabled, locale-derived lang, theme fallback+bootstrap, no hardcoded dark');
$assert((\Apps\Shell\Services\ReportHubService::routesFor('manufacturing.qc_plans.range')['fragment'] ?? null) === '/apps/manufacturing/qc-plans/report/fragment' && (\Apps\Shell\Services\ReportHubService::routesFor('manufacturing.qcentries.overview')['fragment'] ?? null) === null, 'Pass 525 fragment URL mapped only for QC Plans extension (other sources unchanged)');
$qcPlansRoutes525 = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/QCPlans/routes.php');
$qcPlansView525 = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/QCPlans/Views/report.php');
$assert(str_contains($qcPlansRoutes525, '/apps/manufacturing/qc-plans/report/fragment') && str_contains($qcPlansView525, 'if (!$fragment)') && str_contains($qcPlansView525, 'ui-block report-key-value') && str_contains($qcPlansView525, '.report-key-value{overflow-wrap:anywhere}') && str_contains($qcPlansView525, '.card{backdrop-filter:none!important;-webkit-backdrop-filter:none!important}') && str_contains($qcPlansView525, "e(function_exists('current_lang') ? (string)current_lang() : 'en')") && str_contains($qcPlansView525, 'ThemePreferenceService::defaultPreference()') && str_contains($qcPlansView525, "localStorage.getItem(storageKey)") && !str_contains($qcPlansView525, 'data-theme="dark"'), 'Pass 525 QC Plans fragment route registered; view omits wrapper only in fragment mode with scrollable body, wrappable report key, backdrop-filter disabled, locale-derived lang, theme fallback+bootstrap, no hardcoded dark');
$assert((\Apps\Shell\Services\ReportHubService::routesFor('manufacturing.assembly_plans.readiness')['fragment'] ?? null) === '/apps/manufacturing/assembly-plans/report/fragment' && (\Apps\Shell\Services\ReportHubService::routesFor('manufacturing.qcentries.overview')['fragment'] ?? null) === null, 'Pass 526 fragment URL mapped only for Assembly Plans extension (other sources unchanged)');
$assemblyPlansRoutes526 = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/AssemblyPlans/routes.php');
$assemblyPlansView526 = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/AssemblyPlans/Views/report.php');
$assert(str_contains($assemblyPlansRoutes526, '/apps/manufacturing/assembly-plans/report/fragment') && str_contains($assemblyPlansView526, 'if (!$fragment)') && str_contains($assemblyPlansView526, 'ui-block report-key-value') && str_contains($assemblyPlansView526, '.report-key-value{overflow-wrap:anywhere}') && str_contains($assemblyPlansView526, '.card{backdrop-filter:none!important;-webkit-backdrop-filter:none!important}') && str_contains($assemblyPlansView526, "e(function_exists('current_lang') ? (string)current_lang() : 'en')") && str_contains($assemblyPlansView526, 'ThemePreferenceService::defaultPreference()') && str_contains($assemblyPlansView526, "localStorage.getItem(storageKey)") && !str_contains($assemblyPlansView526, 'data-theme="dark"'), 'Pass 526 Assembly Plans fragment route registered; view omits wrapper only in fragment mode with scrollable body, wrappable report key, backdrop-filter disabled, locale-derived lang, theme fallback+bootstrap, no hardcoded dark');
$assert((\Apps\Shell\Services\ReportHubService::routesFor('manufacturing.pre_orders.overview')['fragment'] ?? null) === '/pre-orders/report/fragment' && (\Apps\Shell\Services\ReportHubService::routesFor('manufacturing.qcentries.overview')['fragment'] ?? null) === null, 'Pass 527 fragment URL mapped only for Pre-Orders extension (other sources unchanged)');
$preOrdersRoutes527 = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/PreOrders/routes.php');
$preOrdersView527 = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/PreOrders/Views/report.php');
$assert(str_contains($preOrdersRoutes527, '/pre-orders/report/fragment') && str_contains($preOrdersView527, 'if (!$fragment)') && str_contains($preOrdersView527, 'ui-block report-key-value') && str_contains($preOrdersView527, '.report-key-value{overflow-wrap:anywhere}') && str_contains($preOrdersView527, '.card{backdrop-filter:none!important;-webkit-backdrop-filter:none!important}') && str_contains($preOrdersView527, "e(function_exists('current_lang') ? (string)current_lang() : 'en')") && str_contains($preOrdersView527, 'ThemePreferenceService::defaultPreference()') && str_contains($preOrdersView527, "localStorage.getItem(storageKey)") && !str_contains($preOrdersView527, 'data-theme="dark"'), 'Pass 527 Pre-Orders fragment route registered; view omits wrapper only in fragment mode with scrollable body, wrappable report key, backdrop-filter disabled, locale-derived lang, theme fallback+bootstrap, no hardcoded dark');
foreach (['en', 'ja', 'ne'] as $locale) {
    $lang = (string)file_get_contents(APP_ROOT . '/apps/Shell/Resources/lang/' . $locale . '.php');
    $assert(
        str_contains($lang, "'reports.builder_csv_requires_merged'") && str_contains($lang, "'reports.builder_csv_no_data'"),
        $locale . ' catalog carries Pass 514 CSV notice strings'
    );
}
foreach (['en', 'ja', 'ne'] as $locale) {
    $lang = (string)file_get_contents(APP_ROOT . '/apps/Shell/Resources/lang/' . $locale . '.php');
    $assert(
        str_contains($lang, "'reports.builder_capability_merged'") && str_contains($lang, "'reports.builder_capability_sections_only'"),
        $locale . ' catalog carries Pass 513 capability strings'
    );
}
$assert(str_contains($viewSource, '(<?= (int)count($selectedSources) ?>)'), 'R403 sources summary shows selected count');
$assert(str_contains($css, '.report-builder-merged-wrap caption'), 'R404 merged table caption is styled left/muted');

// ── Screenshot rounds R405-R409 (Pass 391 batch D) ──
$assert(str_contains($viewSource, "params.get(key) !== ''"), 'R405 preset apply drops empty values from rebuilt URLs');
$assert(str_contains($css, 'cursor:pointer;color:var(--text)}'), 'R406 source chip labels use explicit text color');
$hubViewSource = (string)file_get_contents(APP_ROOT . '/apps/Shell/Views/reports/hub.php');
$assert(str_contains($hubViewSource, 'count((array)$rows)') && str_contains($hubViewSource, 'reportHubSearch'), 'R407/R408 hub shows group counts and live search');
$assert(str_contains($css, '.report-builder-top select{max-width:100%'), 'R409 top controls cannot overflow narrow panes');

// ── Search discoverability (Pass 411, owner screenshot: "report" found nothing) ──
$providerSource = (string)file_get_contents(APP_ROOT . '/apps/Shell/Services/Search/ShellReportSearchProvider.php');
$searchRegistration = (string)file_get_contents(APP_ROOT . '/apps/Shell/search.php');
$assert(str_contains($providerSource, 'implements SearchProviderInterface') && str_contains($searchRegistration, 'ShellReportSearchProvider'), 'Shell reports surfaces are registered as search candidates');
$assert(str_contains($providerSource, "pathAllowed('/apps/shell/reports')") && str_contains($providerSource, "pathAllowed('/apps/shell/reports/build')"), 'report search candidates are route-authority gated');

// ── Slice A (Pass 413): Machines canonical report routes registered by owning module ──
$machinesRoutes = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/Machines/routes.php');
$assert(str_contains($machinesRoutes, "\$router->get('/apps/manufacturing/machines/report', \$renderMachinesReport)"), 'machines canonical report route registered in owning module');
$assert(str_contains($machinesRoutes, "\$router->get('/apps/manufacturing/machines/export', \$renderMachinesExport)"), 'machines canonical export route registered in owning module');
$assert(substr_count($machinesRoutes, "Auth::requireAppAccess('manufacturing')") >= 2, 'machines canonical handlers keep the original app-access gate');

// ── Slice B (Pass 414): Catalog admission parity for merged parts ──
$catalogBootstrap = (string)file_get_contents(APP_ROOT . '/apps/Catalog/bootstrap.php');
$assert(str_contains($catalogBootstrap, 'function catalog_user_has_access') && str_contains($catalogBootstrap, 'catalog_user_has_access($userArr, $level, $module)'), 'Catalog admission policy lives in one predicate shared by screens and builder');
$assert(str_contains($mergeServiceSource, "catalog_user_has_access(\$user, \$catalogLevel, 'products')"), 'merged parts provider enforces Catalog predicate fail-closed');
$builderRoutes = (string)file_get_contents(APP_ROOT . '/apps/Shell/routes.php');
$assert(str_contains($builderRoutes, "['csv', 'pdf']") && str_contains($builderRoutes, '? \'export\' : \'view\''), 'builder CSV/PDF require Catalog export level, screen requires view');

// ── Slice C (Pass 415): Procurement + HR hub discovery ──
$hrRegistry = (string)file_get_contents(APP_ROOT . '/apps/Hr/Services/ModuleReportRegistryService.php');
$procRegistry = (string)file_get_contents(APP_ROOT . '/apps/Procurement/Services/ModuleReportRegistryService.php');
$assert(str_contains($hrRegistry, "glob(APP_ROOT . '/apps/Hr/modules/*/plugin.json')") && str_contains($hrRegistry, 'installed_plugins'), 'HR registry reuses manifest + activation contract');
$assert(str_contains($procRegistry, "core_apps") && str_contains($procRegistry, "'enabled'"), 'Procurement registry gates on core_apps activation and degrades to empty');
$procRoutes = \Apps\Shell\Services\ReportHubService::routesFor('procurement.report.overview');
$assert(($procRoutes['view'] ?? '') === '/apps/procurement/report' && !isset($procRoutes['export']), 'procurement hub row links View only (export needs a category)');
foreach (['attendance', 'leave', 'schedules', 'staff'] as $hrModule) {
    $hrRoutes = \Apps\Shell\Services\ReportHubService::routesFor('hr.' . $hrModule . '.overview');
    $assert(($hrRoutes['view'] ?? '') === '/apps/hr/' . $hrModule . '/report' && ($hrRoutes['export'] ?? '') === '/apps/hr/' . $hrModule . '/export', 'HR ' . $hrModule . ' hub routes resolve to owner destinations');
}

// ── Slice F (Pass 418): filter capabilities + validated deterministic sort ──
$sortFixture = [
    ['__source' => 'A', 'qty' => 5],
    ['__source' => 'B', 'qty' => null],
    ['__source' => 'C', 'qty' => 12],
    ['__source' => 'D', 'qty' => 5],
    ['__source' => 'E', 'qty' => ''],
];
$sortedAsc = \Apps\Shell\Services\ReportMergeService::sortRows($sortFixture, 'qty', 'asc', ['qty']);
$assert(array_column($sortedAsc, '__source') === ['A', 'D', 'C', 'B', 'E'], 'sort asc: numeric order, stable tiebreak, nulls last');
$sortedDesc = \Apps\Shell\Services\ReportMergeService::sortRows($sortFixture, 'qty', 'desc', ['qty']);
$assert(array_column($sortedDesc, '__source') === ['C', 'A', 'D', 'B', 'E'], 'sort desc: reversed values, nulls still last');
$assert(\Apps\Shell\Services\ReportMergeService::sortRows($sortFixture, 'not_allowed', 'asc', ['qty']) === $sortFixture, 'sort with unapproved field leaves provider order untouched');
$assert(\Apps\Shell\Services\ReportMergeService::sortRows($sortFixture, '', 'asc', ['qty']) === $sortFixture, 'empty sort leaves provider order untouched (deterministic default)');
$assert(!isset(\Apps\Shell\Services\ReportMergeService::sortOptionsFor(['manufacturing.products.overview'])['date']), 'parts expose no date sort (capability parity)');
$assert(isset(\Apps\Shell\Services\ReportMergeService::sortOptionsFor(['manufacturing.material_management.overview'])['net_need']), 'materials expose validated sort fields');
$assert(str_contains($mergeServiceSource, "'date' => false") && str_contains($viewSource, 'builder_unsupported_filters'), 'unsupported merged filters are disclosed, never silently ignored');
$assert(str_contains($viewSource, 'builder_sort_unsupported') && str_contains($viewSource, 'name="sort"'), 'sort controls + unsupported-sort notice render in builder');
foreach (['en', 'ja', 'ne'] as $locale) {
    $lang = (string)file_get_contents(APP_ROOT . '/apps/Shell/Resources/lang/' . $locale . '.php');
    $assert(str_contains($lang, "'reports.builder_sort'") && str_contains($lang, "'reports.builder_unsupported_filters'"), $locale . ' catalog carries Slice F strings');
}

echo "\nReport hub builder probe: {$passed} passed, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
