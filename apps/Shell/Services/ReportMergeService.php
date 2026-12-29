<?php

declare(strict_types=1);

namespace Apps\Shell\Services;

/**
 * Responsibility: Server-side merged report rows for the Shell report
 * builder (Pass 383) — runs registered row providers for the selected
 * reports, applies effective per-source filters, and unions the results
 * into one table (Source column first, columns aligned by key).
 * Layer: Apps\Shell\Services (static, read-only).
 * Dependencies: pilot providers over existing owner read services
 * (MaterialManagement planning rows, DailyOrderReportService export rows,
 * ProductionPlanScheduleReportService report data, ProductionQueueReportService
 * export rows, QcReportDesignerProvider / ProductionEntryReportDesignerProvider
 * fail-closed designer datasets, Catalog ProductReadService options); organization ids via
 * ProductionPlanRecordAdmissionService membership evidence.
 * Authorization: providers reuse their owner services' own scoping
 * (daily-order/plans rows are organization-filtered by those services);
 * unresolved memberships yield no org-scoped rows. Materials planning is
 * the documented global pool. The merge layer never widens visibility
 * beyond the hub's app-assignment filtering.
 * Key Side Effects: none (reads only). Provider failures degrade to
 * notices + empty output for that source, never fataling the builder.
 */
final class ReportMergeService
{
    /**
     * Pilot row providers by report_key (Pass 383). Reports not listed
     * here fall back to embedded sections in merged mode.
     *
     * @var array<int,string>
     */
    private const PROVIDERS = [
        'manufacturing.material_management.overview',
        'manufacturing.daily_orders.overview',
        'manufacturing.production_plans.next_two_weeks',
        'manufacturing.production_queue.overview',
        'manufacturing.qcentries.overview',
        'manufacturing.production_entries.overview',
        'manufacturing.products.overview',
        'manufacturing.machines.overview',
        'manufacturing.dispatch_entries.execution',
    ];

    private const PER_PROVIDER_CAP = 500;
    private const TOTAL_CAP = 2000;

    /** @var array<string,string> Provider title (English fallback) => lang key (R1 i18n). */
    private const TITLE_LABEL_KEYS = [
        'Materials & Supply Report' => 'reports.provider_materials',
        'Daily Orders Report' => 'reports.provider_daily_orders',
        'Production Plan Next Two Weeks' => 'reports.provider_plans',
        'Production Queue Report' => 'reports.provider_queue',
        'QC Entries Report' => 'reports.provider_qc_entries',
        'Production Entries Report' => 'reports.provider_production_entries',
        'Parts Report' => 'reports.provider_parts',
        'Machines Report' => 'reports.provider_machines',
        'Dispatch Execution' => 'reports.provider_dispatch',
    ];

    /** @var array<string,string> Column key => lang key; unknown keys keep provider labels. */
    private const COLUMN_LABEL_KEYS = [
        'material' => 'reports.column_material',
        'status' => 'reports.column_status',
        'on_hand' => 'reports.column_on_hand',
        'projected_available' => 'reports.column_projected_available',
        'net_need' => 'reports.column_net_need',
        'suggested_order' => 'reports.column_suggested_order',
        'order_by' => 'reports.column_order_by',
        'date' => 'reports.column_date',
        'part' => 'reports.column_part',
        'part_no' => 'reports.column_part_no',
        'customer' => 'reports.column_customer',
        'qty' => 'reports.column_qty',
        'shortage' => 'reports.column_shortage',
        'machine' => 'reports.column_machine',
        'planned_qty' => 'reports.column_planned_qty',
        'coverage_pct' => 'reports.column_coverage_pct',
        'checked_qty' => 'reports.column_checked_qty',
        'pass_qty' => 'reports.column_pass_qty',
        'fail_qty' => 'reports.column_fail_qty',
        'posted_good' => 'reports.column_posted_good',
        'section' => 'reports.column_section',
        'today_jobs' => 'reports.column_today_jobs',
        'open_jobs' => 'reports.column_open_jobs',
        'destination' => 'reports.column_destination',
    ];

    /**
     * Filter capabilities per merged provider (Slice F): which of the
     * builder's generic filters the provider rows can actually honor.
     * date = provider rows carry _date (real ranges applied in
     * filterRows); status = rows carry a status key; q = text search
     * over visible (non-underscore) row values. Unsupported active
     * filters are disclosed via unsupportedFilters, never silently
     * ignored.
     *
     * @var array<string,array<string,bool>>
     */
    private const FILTER_CAPABILITIES = [
        'manufacturing.material_management.overview' => ['date' => true, 'status' => true, 'q' => true],
        'manufacturing.daily_orders.overview' => ['date' => true, 'status' => true, 'q' => true],
        'manufacturing.production_plans.next_two_weeks' => ['date' => true, 'status' => true, 'q' => true],
        'manufacturing.production_queue.overview' => ['date' => true, 'status' => true, 'q' => true],
        'manufacturing.qcentries.overview' => ['date' => true, 'status' => true, 'q' => true],
        'manufacturing.production_entries.overview' => ['date' => true, 'status' => true, 'q' => true],
        'manufacturing.products.overview' => ['date' => false, 'status' => false, 'q' => true],
        'manufacturing.machines.overview' => ['date' => false, 'status' => true, 'q' => true],
        'manufacturing.dispatch_entries.execution' => ['date' => true, 'status' => true, 'q' => true],
    ];

    /**
     * Sortable row fields per merged provider (Slice F): validated
     * allowlists so builder sorting can never invent fields the owning
     * providers do not expose. Null/empty values always sort last.
     *
     * @var array<string,array<int,string>>
     */
    private const SORT_FIELDS = [
        'manufacturing.material_management.overview' => ['net_need', 'on_hand', 'projected_available', 'date'],
        'manufacturing.daily_orders.overview' => ['date', 'qty', 'shortage'],
        'manufacturing.production_plans.next_two_weeks' => ['date', 'planned_qty'],
        'manufacturing.production_queue.overview' => ['date', 'planned_qty', 'shortage', 'coverage_pct'],
        'manufacturing.qcentries.overview' => ['date', 'checked_qty', 'pass_qty', 'fail_qty'],
        'manufacturing.production_entries.overview' => ['date', 'planned_qty', 'posted_good'],
        'manufacturing.products.overview' => [],
        'manufacturing.machines.overview' => ['today_jobs', 'open_jobs'],
        'manufacturing.dispatch_entries.execution' => ['date', 'qty'],
    ];

    /**
     * Localized sort-field options for the selected provider keys (union).
     *
     * @param array<int,string> $selectedKeys
     * @return array<string,string>
     */
    public static function sortOptionsFor(array $selectedKeys): array
    {
        $options = [];
        foreach ($selectedKeys as $reportKey) {
            foreach ((array)(self::SORT_FIELDS[(string)$reportKey] ?? []) as $field) {
                if (!isset($options[$field])) {
                    $langKey = self::COLUMN_LABEL_KEYS[$field] ?? null;
                    $options[$field] = $langKey !== null ? self::label($langKey, $field) : $field;
                }
            }
        }
        return $options;
    }

    /**
     * Deterministic validated sort over merged rows (pure): null/empty
     * values last in both directions, numeric-aware comparison, stable
     * original-index tiebreak. Unknown fields leave order untouched.
     *
     * @param array<int,array<string,mixed>> $rows
     * @param array<int,string> $allowedFields
     * @return array<int,array<string,mixed>>
     */
    public static function sortRows(array $rows, ?string $field, string $dir, array $allowedFields): array
    {
        $field = trim((string)$field);
        if ($field === '' || !in_array($field, $allowedFields, true)) {
            return $rows;
        }
        $desc = strtolower(trim($dir)) === 'desc';
        $decorated = [];
        foreach (array_values($rows) as $index => $row) {
            $decorated[] = ['i' => $index, 'row' => $row];
        }
        usort($decorated, static function (array $a, array $b) use ($field, $desc): int {
            $aValue = $a['row'][$field] ?? null;
            $bValue = $b['row'][$field] ?? null;
            $aEmpty = $aValue === null || $aValue === '';
            $bEmpty = $bValue === null || $bValue === '';
            if ($aEmpty && $bEmpty) {
                return $a['i'] <=> $b['i'];
            }
            if ($aEmpty) {
                return 1;
            }
            if ($bEmpty) {
                return -1;
            }
            $cmp = is_numeric($aValue) && is_numeric($bValue)
                ? ((float)$aValue <=> (float)$bValue)
                : strnatcasecmp((string)$aValue, (string)$bValue);
            if ($cmp === 0) {
                return $a['i'] <=> $b['i'];
            }
            return $desc ? -$cmp : $cmp;
        });
        return array_map(static fn (array $entry): array => $entry['row'], $decorated);
    }

    /**
     * Localized label with English fallback when the catalog/helper is unavailable.
     */
    private static function label(string $key, string $fallback): string
    {
        if (!function_exists('t')) {
            return $fallback;
        }
        try {
            $translated = t($key);
        } catch (\Throwable) {
            return $fallback;
        }
        return (is_string($translated) && $translated !== '' && $translated !== $key) ? $translated : $fallback;
    }

    /**
     * @return array<int,string>
     */
    public static function providerKeys(): array
    {
        return self::PROVIDERS;
    }

    /**
     * Merged rows for the selected reports.
     *
     * @param array<int,string> $selectedKeys
     * @param array<string,array<string,string>> $perSourceFilters Per-source filter sets (builderState shape).
     * @param array<string,string> $globalFilters Fallback filters.
     * @param array<string,mixed>|null $user Actor for org resolution.
     * @return array{columns:array<string,string>,rows:array<int,array<string,mixed>>,unmapped:array<int,string>,notices:array<int,string>,truncated:bool}
     */
    public static function merged(array $selectedKeys, array $perSourceFilters, array $globalFilters, ?array $user = null, ?string $catalogAccessLevel = null, ?string $sortField = null, string $sortDir = 'asc'): array
    {
        $orgIds = self::orgIdsForUser($user);
        $outputs = [];
        $unmapped = [];
        $notices = [];
        $emptySources = [];
        $unsupportedFilters = [];

        foreach ($selectedKeys as $reportKey) {
            $reportKey = trim((string)$reportKey);
            if ($reportKey === '') {
                continue;
            }
            if (!in_array($reportKey, self::PROVIDERS, true)) {
                $unmapped[] = $reportKey;
                continue;
            }
            $filters = self::effectiveFilters($perSourceFilters[$reportKey] ?? [], $globalFilters);
            foreach (['date' => (($filters['date_from'] ?? '') !== '' || ($filters['date_to'] ?? '') !== ''), 'status' => (($filters['status'] ?? '') !== ''), 'q' => (($filters['q'] ?? '') !== '')] as $filterField => $filterActive) {
                if ($filterActive && !(self::FILTER_CAPABILITIES[$reportKey][$filterField] ?? false)) {
                    $unsupportedFilters[] = ['key' => $reportKey, 'field' => $filterField];
                }
            }
            try {
                $output = self::providerRows($reportKey, $orgIds, $user, $filters, $catalogAccessLevel ?? 'view');
            } catch (\Throwable) {
                $output = null;
            }
            if ($output === null) {
                $notices[] = 'provider_failed:' . $reportKey;
                continue;
            }
            $output['rows'] = self::filterRows($output['rows'], $filters);
            if (($output['rows'] ?? []) === []) {
                $emptySources[] = $reportKey;
            }
            $outputs[$reportKey] = $output;
        }

        $aligned = self::mergeOutputs($outputs);
        $localizedColumns = [];
        foreach ($aligned['columns'] as $columnKey => $columnLabel) {
            $columnLangKey = self::COLUMN_LABEL_KEYS[$columnKey] ?? null;
            $localizedColumns[$columnKey] = $columnLangKey !== null
                ? self::label($columnLangKey, (string)$columnLabel)
                : (string)$columnLabel;
        }
        $localizedRows = [];
        foreach ($aligned['rows'] as $alignedRow) {
            $sourceTitle = (string)($alignedRow['__source'] ?? '');
            $sourceLangKey = self::TITLE_LABEL_KEYS[$sourceTitle] ?? null;
            $alignedRow['__source'] = $sourceLangKey !== null ? self::label($sourceLangKey, $sourceTitle) : $sourceTitle;
            $localizedRows[] = $alignedRow;
        }
        $chartSeries = [];
        foreach (self::chartSeriesFromOutputs($outputs) as $seriesTitle => $points) {
            $seriesLangKey = self::TITLE_LABEL_KEYS[$seriesTitle] ?? null;
            $chartSeries[$seriesLangKey !== null ? self::label($seriesLangKey, $seriesTitle) : $seriesTitle] = $points;
        }
        $sortNotice = null;
        $sortedRows = $localizedRows;
        $requestedSort = trim((string)$sortField);
        if ($requestedSort !== '') {
            $allowedSortFields = array_keys(self::sortOptionsFor(array_keys($outputs)));
            if (in_array($requestedSort, $allowedSortFields, true)) {
                $sortedRows = self::sortRows($localizedRows, $requestedSort, $sortDir, $allowedSortFields);
            } else {
                $sortNotice = 'sort_unsupported:' . $requestedSort;
            }
        }
        return [
            'columns' => $localizedColumns,
            'rows' => $sortedRows,
            'chartSeries' => $chartSeries,
            'unmapped' => $unmapped,
            'emptySources' => $emptySources,
            'unsupportedFilters' => $unsupportedFilters,
            'sortNotice' => $sortNotice,
            'notices' => $notices,
            'truncated' => $aligned['truncated'],
        ];
    }

    /**
     * Union provider outputs into one column-aligned row set (pure).
     *
     * Each output: ['title' => string, 'columns' => [key => label],
     * 'rows' => [assoc rows]]. Internal keys starting with '_' are
     * dropped; every row gains '__source' => title. Per-provider and
     * total caps apply (truncated flag set when hit).
     *
     * @param array<string,array{title:string,columns:array<string,string>,rows:array<int,array<string,mixed>>}> $outputs
     * @return array{columns:array<string,string>,rows:array<int,array<string,mixed>>,truncated:bool}
     */
    public static function mergeOutputs(array $outputs): array
    {
        $columns = ['__source' => 'Source'];
        $rows = [];
        $truncated = false;
        foreach ($outputs as $output) {
            foreach ((array)($output['columns'] ?? []) as $key => $label) {
                $key = (string)$key;
                if (!isset($columns[$key])) {
                    $columns[$key] = (string)$label;
                }
            }
            $count = 0;
            foreach ((array)($output['rows'] ?? []) as $row) {
                if (!is_array($row)) {
                    continue;
                }
                if ($count >= self::PER_PROVIDER_CAP || count($rows) >= self::TOTAL_CAP) {
                    $truncated = true;
                    break 2;
                }
                $count++;
                $mergedRow = ['__source' => (string)($output['title'] ?? '')];
                foreach ($row as $key => $value) {
                    if (is_string($key) && !str_starts_with($key, '_')) {
                        $mergedRow[$key] = $value;
                    }
                }
                $rows[] = $mergedRow;
            }
        }
        return ['columns' => $columns, 'rows' => $rows, 'truncated' => $truncated];
    }

    /**
     * Per-source chart series from provider outputs (pure, Pass 384).
     *
     * Providers attach _chart_label/_chart_value per row; series keep the
     * first 12 numeric entries per source in provider order. Sources
     * without numeric chart values are omitted.
     *
     * @param array<string,array{title:string,rows:array<int,array<string,mixed>>}> $outputs
     * @return array<string,array<int,array{label:string,value:float}>>
     */
    public static function chartSeriesFromOutputs(array $outputs): array
    {
        $series = [];
        foreach ($outputs as $output) {
            $title = (string)($output['title'] ?? '');
            if ($title === '') {
                continue;
            }
            $points = [];
            foreach ((array)($output['rows'] ?? []) as $row) {
                if (!is_array($row) || !is_numeric($row['_chart_value'] ?? null)) {
                    continue;
                }
                $points[] = [
                    'label' => (string)($row['_chart_label'] ?? ''),
                    'value' => (float)$row['_chart_value'],
                ];
                if (count($points) >= 12) {
                    break;
                }
            }
            if ($points !== []) {
                $series[$title] = $points;
            }
        }
        return $series;
    }

    /**
     * Standalone HTML document for the PDF endpoint: merged table when
     * available, otherwise the selected-report listing. Escaped throughout.
     *
     * @param array<string,mixed> $state Builder state (selectedKeys/mode).
     * @param array<string,mixed>|null $merged Merged result or null (sections mode).
     * @param array<int,array<string,mixed>> $selectedSources Selected hub rows.
     */
    public static function pdfHtml(array $state, ?array $merged, array $selectedSources): string
    {
        $esc = static fn (mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
        $html = '<!DOCTYPE html><html><head><meta charset="UTF-8"><style>'
            . 'body{font-family:"DejaVu Sans",sans-serif;font-size:12px;color:#111}'
            . 'table{border-collapse:collapse;width:100%}'
            . 'th,td{border:1px solid #999;padding:4px 6px;text-align:left;font-size:11px}'
            . 'th{background:#eee}'
            . '</style></head><body>';
        $html .= '<h1>Reports Hub — ' . $esc((string)($state['mode'] ?? 'sections')) . ' view</h1>';
        $html .= '<p>Generated ' . $esc(date('Y-m-d H:i:s')) . '</p>';
        $pdfGlobalFilters = is_array($state['globalFilters'] ?? null) ? $state['globalFilters'] : [];
        $pdfPerSource = is_array($state['perSourceFilters'] ?? null) ? $state['perSourceFilters'] : [];
        $filterItems = [];
        foreach ($pdfGlobalFilters as $filterName => $filterValue) {
            if (trim((string)$filterValue) !== '') {
                $filterItems[] = 'All sources: ' . $filterName . ' = ' . $filterValue;
            }
        }
        foreach ($pdfPerSource as $sourceKey => $sourceFilters) {
            foreach ((array)$sourceFilters as $filterName => $filterValue) {
                if (trim((string)$filterValue) !== '') {
                    $filterItems[] = $sourceKey . ': ' . $filterName . ' = ' . $filterValue;
                }
            }
        }
        if ($filterItems !== []) {
            $html .= '<h2>Filters</h2><ul>';
            foreach ($filterItems as $filterItem) {
                $html .= '<li>' . $esc($filterItem) . '</li>';
            }
            $html .= '</ul>';
        }

        $rows = is_array($merged['rows'] ?? null) ? $merged['rows'] : [];
        $columns = is_array($merged['columns'] ?? null) ? $merged['columns'] : [];
        $pdfIsCards = (($state['layout'] ?? '') === 'cards');
        if ($pdfIsCards && $rows !== [] && $columns !== []) {
            foreach ($rows as $row) {
                $html .= '<div style="border:1px solid #999;padding:6px;margin:4px 0">';
                $html .= '<strong>' . $esc($row['__source'] ?? '') . '</strong>';
                foreach ($columns as $columnKey => $columnLabel) {
                    if ($columnKey === '__source') {
                        continue;
                    }
                    $cellValue = $row[$columnKey] ?? '';
                    if (is_scalar($cellValue) && (string)$cellValue !== '') {
                        $html .= '<br>' . $esc($columnLabel) . ': ' . $esc($cellValue);
                    }
                }
                $html .= '</div>';
            }
        } elseif ($rows !== [] && $columns !== []) {
            $html .= '<table><thead><tr>';
            foreach ($columns as $label) {
                $html .= '<th>' . $esc($label) . '</th>';
            }
            $html .= '</tr></thead><tbody>';
            foreach ($rows as $row) {
                $html .= '<tr>';
                foreach (array_keys($columns) as $key) {
                    $html .= '<td>' . $esc($row[$key] ?? '') . '</td>';
                }
                $html .= '</tr>';
            }
            $html .= '</tbody></table>';
        }

        $chartSeries = is_array($merged['chartSeries'] ?? null) ? $merged['chartSeries'] : [];
        if (($state['layout'] ?? '') === 'chart' && $chartSeries !== []) {
            $html .= '<h2>Chart</h2>';
            foreach ($chartSeries as $chartTitle => $points) {
                $html .= '<h3>' . $esc($chartTitle) . '</h3>';
                $max = 0.0;
                foreach ($points as $point) {
                    $max = max($max, (float)$point['value']);
                }
                foreach ($points as $point) {
                    $width = $max > 0 ? round(((float)$point['value'] / $max) * 100, 1) : 0.0;
                    $html .= '<div style="margin:2px 0"><span>' . $esc($point['label']) . '</span> '
                        . '<span style="display:inline-block;width:60%;height:10px;background:#dddddd;vertical-align:middle"><span style="display:block;height:100%;background:#3366aa;width:' . $esc($width) . '%"></span></span> '
                        . '<span>' . $esc(number_format((float)$point['value'], 2)) . '</span></div>';
                }
            }
        }

        $html .= '<h2>Selected reports</h2><ul>';
        foreach ($selectedSources as $source) {
            $html .= '<li>' . $esc($source['title'] ?? $source['report_key'] ?? '')
                . (!empty($source['view_url']) ? ' — ' . $esc($source['view_url']) : '') . '</li>';
        }
        $html .= '</ul></body></html>';
        return $html;
    }

    /**
     * Effective filters for one source: non-empty per-source values win
     * over globals, field by field.
     *
     * @param array<string,string> $perSource
     * @param array<string,string> $global
     * @return array<string,string>
     */
    public static function effectiveFilters(array $perSource, array $global): array
    {
        $effective = [];
        foreach (['date_from', 'date_to', 'q', 'status'] as $field) {
            $own = trim((string)($perSource[$field] ?? ''));
            $effective[$field] = $own !== '' ? $own : trim((string)($global[$field] ?? ''));
        }
        return $effective;
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    private static function filterRows(array $rows, array $filters): array
    {
        $q = strtolower(trim((string)($filters['q'] ?? '')));
        $status = strtolower(trim((string)($filters['status'] ?? '')));
        $from = trim((string)($filters['date_from'] ?? ''));
        $to = trim((string)($filters['date_to'] ?? ''));
        if ($q === '' && $status === '' && $from === '' && $to === '') {
            return $rows;
        }
        $kept = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            if ($status !== '' && (!isset($row['status']) || strtolower(trim((string)$row['status'])) !== $status)) {
                continue;
            }
            $date = trim((string)($row['_date'] ?? ''));
            if (($from !== '' || $to !== '') && $date === '') {
                continue;
            }
            if ($from !== '' && $date < $from) {
                continue;
            }
            if ($to !== '' && $date > $to) {
                continue;
            }
            if ($q !== '') {
                $visibleRow = array_filter($row, static fn (mixed $value, mixed $key): bool => !(is_string($key) && str_starts_with($key, '_')), ARRAY_FILTER_USE_BOTH);
                $haystack = strtolower(implode(' ', array_map(
                    static fn (mixed $value): string => is_scalar($value) ? (string)$value : '',
                    array_values($visibleRow)
                )));
                if (!str_contains($haystack, $q)) {
                    continue;
                }
            }
            $kept[] = $row;
        }
        return $kept;
    }

    /**
     * @return array<int,int>
     */
    private static function orgIdsForUser(?array $user): array
    {
        $userId = (int)($user['id'] ?? 0);
        if ($userId <= 0) {
            return [];
        }
        try {
            require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/Services/ProductionPlanRecordAdmissionService.php';
            $memberships = \Plugins\ProductionPlans\Services\ProductionPlanRecordAdmissionService::eligibleMembershipsForUserId($userId);
        } catch (\Throwable) {
            return [];
        }
        if (($memberships['state'] ?? '') !== 'ok') {
            return [];
        }
        $ids = [];
        foreach ((array)($memberships['ids'] ?? []) as $id) {
            if ((int)$id > 0) {
                $ids[] = (int)$id;
            }
        }
        return array_values(array_unique($ids));
    }

    /**
     * @param array<int,int> $orgIds
     * @param array<string,mixed>|null $user Actor for designer-provider admission (QC / production entries).
     * @param array<string,string> $filters Effective per-source filters for the provider.
     * @param string $catalogLevel Catalog admission level for the parts provider (view|export).
     * @return array{title:string,columns:array<string,string>,rows:array<int,array<string,mixed>>}|null
     */
    private static function providerRows(string $reportKey, array $orgIds, ?array $user = null, array $filters = [], string $catalogLevel = 'view'): ?array
    {
        if ($reportKey === 'manufacturing.material_management.overview') {
            require_once APP_ROOT . '/apps/Manufacturing/modules/MaterialManagement/Services/MaterialManagementService.php';
            $rows = [];
            foreach (\Plugins\MaterialManagement\Services\MaterialManagementService::planningRows() as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $rows[] = [
                    'material' => trim((string)($row['material_number'] ?? '') . ' ' . (string)($row['material_name'] ?? '')),
                    'status' => (string)($row['coverage_status'] ?? ''),
                    'on_hand' => $row['on_hand_qty'] ?? 0,
                    'projected_available' => $row['projected_available_30_qty'] ?? 0,
                    'net_need' => $row['net_need_30_qty'] ?? 0,
                    'suggested_order' => (float)($row['suggested_order_qty'] ?? 0) > 0 ? $row['suggested_order_qty'] : '',
                    'order_by' => $row['suggested_order_by'] ?? '',
                    '_date' => (string)($row['trace_shortage_date'] ?? ''),
                    '_chart_label' => trim((string)($row['material_number'] ?? '') . ' ' . (string)($row['material_name'] ?? '')),
                    '_chart_value' => (float)($row['net_need_30_qty'] ?? 0),
                ];
            }
            return [
                'title' => 'Materials & Supply Report',
                'columns' => ['material' => 'Material', 'status' => 'Status', 'on_hand' => 'On Hand', 'projected_available' => 'Projected Available', 'net_need' => 'Net Need', 'suggested_order' => 'Suggested Order', 'order_by' => 'Order By'],
                'rows' => $rows,
            ];
        }

        if ($reportKey === 'manufacturing.daily_orders.overview') {
            require_once APP_ROOT . '/apps/Manufacturing/modules/DailyOrders/Services/DailyOrderReportService.php';
            $rows = [];
            foreach ($orgIds as $orgId) {
                foreach (\Plugins\DailyOrders\Services\DailyOrderReportService::exportRows($orgId) as $row) {
                    if (!is_array($row)) {
                        continue;
                    }
                    $date = trim((string)($row['required_date'] ?? $row['order_date'] ?? ''));
                    $rows[] = [
                        'date' => $date,
                        'part' => trim((string)($row['parts_name'] ?? '')),
                        'customer' => (string)($row['customer_name'] ?? ''),
                        'qty' => $row['qty'] ?? 0,
                        'shortage' => $row['shortage_qty'] ?? 0,
                        'status' => (string)($row['coverage_status'] ?? ''),
                        '_date' => $date,
                        '_chart_label' => trim((string)($row['parts_name'] ?? '')),
                        '_chart_value' => (float)($row['qty'] ?? 0),
                    ];
                }
            }
            return [
                'title' => 'Daily Orders Report',
                'columns' => ['date' => 'Date', 'part' => 'Part', 'customer' => 'Customer', 'qty' => 'Qty', 'shortage' => 'Shortage', 'status' => 'Status'],
                'rows' => $rows,
            ];
        }

        if ($reportKey === 'manufacturing.production_plans.next_two_weeks') {
            require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/Services/ProductionPlanScheduleReportService.php';
            $rows = [];
            foreach ($orgIds as $orgId) {
                $data = \Plugins\ProductionPlans\Services\ProductionPlanScheduleReportService::reportData($orgId);
                foreach (\Plugins\ProductionPlans\Services\ProductionPlanScheduleReportService::flattenGroups((array)($data['groups'] ?? [])) as $row) {
                    if (!is_array($row)) {
                        continue;
                    }
                    $machine = trim(trim((string)($row['machine_no'] ?? '')) . ' ' . trim((string)($row['machine_name'] ?? '')), ' -');
                    $rows[] = [
                        'date' => (string)($row['plan_date'] ?? ''),
                        'part' => trim((string)($row['parts_name'] ?? '')),
                        'machine' => $machine,
                        'planned_qty' => $row['planned_qty'] ?? 0,
                        'status' => (string)($row['status'] ?? ''),
                        '_date' => (string)($row['plan_date'] ?? ''),
                        '_chart_label' => trim((string)($row['parts_name'] ?? '')),
                        '_chart_value' => (float)($row['planned_qty'] ?? 0),
                    ];
                }
            }
            return [
                'title' => 'Production Plan Next Two Weeks',
                'columns' => ['date' => 'Date', 'part' => 'Part', 'machine' => 'Machine', 'planned_qty' => 'Planned Qty', 'status' => 'Status'],
                'rows' => $rows,
            ];
        }

        if ($reportKey === 'manufacturing.production_queue.overview') {
            require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionQueue/Services/ProductionQueueReportService.php';
            $rows = [];
            foreach ($orgIds as $orgId) {
                foreach (\Plugins\ProductionQueue\Services\ProductionQueueReportService::exportRows($orgId) as $row) {
                    if (!is_array($row)) {
                        continue;
                    }
                    $machine = trim(trim((string)($row['machine_no'] ?? '')) . ' ' . trim((string)($row['machine_name'] ?? '')), ' -');
                    $rows[] = [
                        'date' => (string)($row['plan_date'] ?? ''),
                        'part' => trim((string)($row['parts_name'] ?? '')),
                        'machine' => $machine,
                        'planned_qty' => $row['planned_qty'] ?? 0,
                        'shortage' => $row['shortage_qty'] ?? 0,
                        'coverage_pct' => $row['coverage_pct'] ?? 0,
                        'status' => (string)($row['status'] ?? ''),
                        '_date' => (string)($row['plan_date'] ?? ''),
                        '_chart_label' => trim((string)($row['parts_name'] ?? '')),
                        '_chart_value' => (float)($row['planned_qty'] ?? 0),
                    ];
                }
            }
            return [
                'title' => 'Production Queue Report',
                'columns' => ['date' => 'Date', 'part' => 'Part', 'machine' => 'Machine', 'planned_qty' => 'Planned Qty', 'shortage' => 'Shortage', 'coverage_pct' => 'Coverage %', 'status' => 'Status'],
                'rows' => $rows,
            ];
        }

        if ($reportKey === 'manufacturing.qcentries.overview') {
            require_once APP_ROOT . '/apps/Manufacturing/modules/QCEntries/Services/QcReportDesignerProvider.php';
            $qcFilters = [];
            if (($filters['date_from'] ?? '') !== '') {
                $qcFilters['from'] = $filters['date_from'];
            }
            if (($filters['date_to'] ?? '') !== '') {
                $qcFilters['to'] = $filters['date_to'];
            }
            $rows = [];
            foreach ($orgIds as $orgId) {
                $qcData = \Plugins\QCEntries\Services\QcReportDesignerProvider::provide([
                    'organization_id' => $orgId,
                    'user' => $user,
                    'filters' => $qcFilters,
                ]);
                if (($qcData['ok'] ?? false) !== true) {
                    continue;
                }
                foreach ((array)($qcData['rows'] ?? []) as $row) {
                    if (!is_array($row)) {
                        continue;
                    }
                    $qcDate = substr(trim((string)($row['inspection_at'] ?? '')), 0, 10);
                    $rows[] = [
                        'date' => $qcDate,
                        'part' => trim((string)($row['parts_name'] ?? '')),
                        'part_no' => (string)($row['parts_number'] ?? ''),
                        'status' => (string)($row['quality_state'] ?? ''),
                        'checked_qty' => $row['checked_qty'] ?? 0,
                        'pass_qty' => $row['pass_qty'] ?? 0,
                        'fail_qty' => $row['fail_qty'] ?? 0,
                        '_date' => $qcDate,
                        '_chart_label' => trim((string)($row['parts_name'] ?? '')),
                        '_chart_value' => (float)($row['checked_qty'] ?? 0),
                    ];
                }
            }
            return [
                'title' => 'QC Entries Report',
                'columns' => ['date' => 'Date', 'part' => 'Part', 'part_no' => 'Part No', 'status' => 'Status', 'checked_qty' => 'Checked Qty', 'pass_qty' => 'Pass Qty', 'fail_qty' => 'Fail Qty'],
                'rows' => $rows,
            ];
        }

        if ($reportKey === 'manufacturing.production_entries.overview') {
            require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/Services/ProductionEntryReportDesignerProvider.php';
            $peFilters = [];
            if (($filters['date_from'] ?? '') !== '') {
                $peFilters['from'] = $filters['date_from'];
            }
            if (($filters['date_to'] ?? '') !== '') {
                $peFilters['to'] = $filters['date_to'];
            }
            if (($filters['status'] ?? '') !== '') {
                $peFilters['status'] = $filters['status'];
            }
            $rows = [];
            foreach ($orgIds as $orgId) {
                $peData = \Plugins\ProductionEntries\Services\ProductionEntryReportDesignerProvider::provide([
                    'organization_id' => $orgId,
                    'user' => $user,
                    'filters' => $peFilters,
                ]);
                if (($peData['ok'] ?? false) !== true) {
                    continue;
                }
                foreach ((array)($peData['rows'] ?? []) as $row) {
                    if (!is_array($row)) {
                        continue;
                    }
                    $rows[] = [
                        'date' => (string)($row['plan_date'] ?? ''),
                        'part' => trim((string)($row['parts_name'] ?? '')),
                        'part_no' => (string)($row['parts_number'] ?? ''),
                        'planned_qty' => $row['planned_qty'] ?? 0,
                        'posted_good' => $row['posted_good_qty'] ?? 0,
                        'status' => (string)($row['status'] ?? ''),
                        '_date' => (string)($row['plan_date'] ?? ''),
                        '_chart_label' => trim((string)($row['parts_name'] ?? '')),
                        '_chart_value' => (float)($row['posted_good_qty'] ?? 0),
                    ];
                }
            }
            return [
                'title' => 'Production Entries Report',
                'columns' => ['date' => 'Date', 'part' => 'Part', 'part_no' => 'Part No', 'planned_qty' => 'Planned Qty', 'posted_good' => 'Posted Good Qty', 'status' => 'Status'],
                'rows' => $rows,
            ];
        }

        if ($reportKey === 'manufacturing.products.overview') {
            // Slice B parity: same Catalog admission as the destination
            // (/apps/catalog/products), fail-closed without it.
            require_once APP_ROOT . '/apps/Catalog/bootstrap.php';
            require_once APP_ROOT . '/apps/Catalog/Services/ProductReadService.php';
            $catalogAllowed = $user !== null
                && function_exists('catalog_user_has_access')
                && catalog_user_has_access($user, $catalogLevel, 'products');
            $rows = [];
            foreach ($catalogAllowed ? \Apps\Catalog\Services\ProductReadService::optionsForScope($orgIds, []) : [] as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $rows[] = [
                    'part' => trim((string)($row['parts_name'] ?? '')),
                    'part_no' => (string)($row['parts_number'] ?? ''),
                ];
            }
            return [
                'title' => 'Parts Report',
                'columns' => ['part' => 'Part', 'part_no' => 'Part No'],
                'rows' => $rows,
            ];
        }

        if ($reportKey === 'manufacturing.machines.overview') {
            require_once APP_ROOT . '/apps/Manufacturing/modules/Machines/Services/MachineLeaderDashboardService.php';
            $machinePayload = \Plugins\Machines\Services\MachineLeaderDashboardService::build([], $user);
            $rows = [];
            foreach ((array)($machinePayload['assigned_machines'] ?? []) as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $machineLabel = trim(trim((string)($row['machine_no'] ?? '')) . ' ' . trim((string)($row['machine_name'] ?? '')), ' -');
                $rows[] = [
                    'machine' => $machineLabel,
                    'section' => (string)($row['section'] ?? ''),
                    'status' => (string)($row['status'] ?? ''),
                    'today_jobs' => $row['today_jobs'] ?? 0,
                    'open_jobs' => $row['open_jobs'] ?? 0,
                    '_chart_label' => $machineLabel,
                    '_chart_value' => (float)($row['today_jobs'] ?? 0),
                ];
            }
            return [
                'title' => 'Machines Report',
                'columns' => ['machine' => 'Machine', 'section' => 'Section', 'status' => 'Status', 'today_jobs' => 'Today Jobs', 'open_jobs' => 'Open Jobs'],
                'rows' => $rows,
            ];
        }

        if ($reportKey === 'manufacturing.dispatch_entries.execution') {
            require_once APP_ROOT . '/apps/Manufacturing/modules/DispatchEntries/Services/DispatchLeaderDashboardService.php';
            $dispatchPayload = \Plugins\DispatchEntries\Services\DispatchLeaderDashboardService::build([], $user);
            $rows = [];
            foreach (['ready_now', 'blocked_hold'] as $dispatchLane) {
                foreach ((array)($dispatchPayload[$dispatchLane] ?? []) as $row) {
                    if (!is_array($row)) {
                        continue;
                    }
                    $rows[] = [
                        'date' => (string)($row['dispatch_date'] ?? ''),
                        'part' => trim((string)($row['parts_name'] ?? '')),
                        'part_no' => (string)($row['parts_number'] ?? ''),
                        'qty' => $row['dispatchable_qty'] ?? 0,
                        'status' => (string)($row['dispatch_status'] ?? $dispatchLane),
                        'destination' => (string)($row['destination'] ?? ''),
                        '_date' => (string)($row['dispatch_date'] ?? ''),
                        '_chart_label' => trim((string)($row['parts_name'] ?? '')),
                        '_chart_value' => (float)($row['dispatchable_qty'] ?? 0),
                    ];
                }
            }
            return [
                'title' => 'Dispatch Execution',
                'columns' => ['date' => 'Date', 'part' => 'Part', 'part_no' => 'Part No', 'qty' => 'Qty', 'status' => 'Status', 'destination' => 'Destination'],
                'rows' => $rows,
            ];
        }

        return null;
    }
}
