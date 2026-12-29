<?php

declare(strict_types=1);

namespace Apps\Shell\Composers;

use App\Core\DB;

require_once APP_ROOT . '/apps/Manufacturing/Services/ProductionKpiReadService.php';

/**
 * Builds the operator daily-order chart data contract without rendering markup.
 *
 * Production defaults retain the existing DB and translation authorities.
 * Injectable callbacks are limited to isolated non-database verification.
 * Organization scope (Pass 372): build() takes the actor's eligible
 * organization ids; production reads delegate to org-scoped
 * ProductionKpiReadService queries (empty = legacy NULL-org only,
 * fail-closed), and the injected fetchers receive the same predicate.
 */
final class OperatorDailyOrderChartComposer
{
    /** @var callable(string, array<int,mixed>):array<int,array<string,mixed>> */
    private $fetchAll;

    /** @var callable(string, string, array<string,mixed>):string */
    private $translator;

    /**
     * @param null|callable(string, array<int,mixed>):array<int,array<string,mixed>> $fetchAll
     * @param null|callable(string, string, array<string,mixed>):string $translator
     */
    private bool $usesInjectedFetchers = false;

    public function __construct(?callable $fetchAll = null, ?callable $translator = null)
    {
        $this->usesInjectedFetchers = $fetchAll !== null;
        $this->fetchAll = $fetchAll ?? static fn (string $sql, array $params = []): array => DB::fetchAll($sql, $params);
        $this->translator = $translator ?? static function (string $key, string $fallback, array $params = []): string {
            if (function_exists('t')) {
                $translated = (string)t($key, $params);
                if ($translated !== '' && $translated !== $key) {
                    return $translated;
                }
            }
            if ($params === []) {
                return $fallback;
            }
            $replace = [];
            foreach ($params as $paramKey => $paramValue) {
                $replace['{' . $paramKey . '}'] = (string)$paramValue;
            }
            return strtr($fallback, $replace);
        };
    }

    private function tr(string $key, string $fallback, array $params = []): string
    {
        return ($this->translator)($key, $fallback, $params);
    }

    /**
     * @return array{title:string,model_label:string,filter_label:string,all_label:string,date_from_label:string,date_to_label:string,date_label:string,qty_label:string,empty_label:string,dates:array<int,string>,models:array<int,array{key:string,label:string}>,products:array<int,array{key:string,label:string,model_key:string,series:array<int,int>,total:int,color_index:int}>}
     */
    /**
     * @param array<int,mixed> $organizationIds Eligible member organization
     *        ids of the actor; empty/unresolved fails closed to legacy
     *        NULL-organization products only.
     * @return array<string,mixed>
     */
    public function build(array $organizationIds = []): array
    {
        $scopedOrganizationIds = [];
        foreach ($organizationIds as $organizationId) {
            $organizationId = (int)$organizationId;
            if ($organizationId > 0) {
                $scopedOrganizationIds[$organizationId] = true;
            }
        }
        $scopedOrganizationIds = array_keys($scopedOrganizationIds);
        $orgPredicate = $scopedOrganizationIds === []
            ? '(p.organization_id IS NULL)'
            : '(p.organization_id IN (' . implode(',', array_fill(0, count($scopedOrganizationIds), '?')) . ') OR p.organization_id IS NULL)';
        $empty = [
            'title' => $this->tr('nav.daily_orders', 'Daily Orders'),
            'model_label' => $this->tr('common.model', 'Model'),
            'filter_label' => $this->tr('operator.dashboard.parts', 'Parts'),
            'all_label' => $this->tr('common.all', 'All'),
            'date_from_label' => $this->tr('common.date_range_from', 'From'),
            'date_to_label' => $this->tr('common.date_range_to', 'To'),
            'date_label' => $this->tr('common.date', 'Date'),
            'qty_label' => $this->tr('common.qty', 'Qty'),
            'empty_label' => $this->tr('nav.topbar_search_no_matches', 'No results found'),
            'dates' => [],
            'models' => [],
            'products' => [],
        ];

        try {
            $dateRows = $this->usesInjectedFetchers
                ? ($this->fetchAll)(
                    'SELECT DISTINCT order_date FROM daily_orders d JOIN products p ON p.id = d.product_id WHERE ' . $orgPredicate . ' ORDER BY order_date DESC LIMIT 60',
                    $scopedOrganizationIds
                )
                : \Apps\Manufacturing\Services\ProductionKpiReadService::dailyOrderChartDateRows($scopedOrganizationIds);
            $dates = [];
            foreach ((array)$dateRows as $row) {
                $rawDate = trim((string)($row['order_date'] ?? ''));
                if ($rawDate !== '') {
                    $dates[] = $rawDate;
                }
            }
            if ($dates === []) {
                return $empty;
            }
            sort($dates);

            $datePlaceholders = implode(',', array_fill(0, count($dates), '?'));

            $allProducts = $this->usesInjectedFetchers
                ? ($this->fetchAll)(
                    "SELECT
                        p.id AS product_id,
                        COALESCE(NULLIF(TRIM(p.parts_name), ''), CONCAT('Part #', p.id)) AS product_name,
                        COALESCE(
                            NULLIF(TRIM(p.model), ''),
                            CASE
                                WHEN INSTR(COALESCE(NULLIF(TRIM(p.parts_number), ''), CONCAT('P-', p.id)), '-') > 0
                                THEN SUBSTRING_INDEX(COALESCE(NULLIF(TRIM(p.parts_number), ''), CONCAT('P-', p.id)), '-', 1)
                                ELSE COALESCE(NULLIF(TRIM(p.parts_number), ''), CONCAT('P-', p.id))
                            END
                        ) AS model_key,
                        COALESCE(NULLIF(TRIM(p.parts_number), ''), CONCAT('P-', p.id)) AS parts_number
                     FROM products p
                     WHERE " . $orgPredicate . "
                     ORDER BY product_name ASC",
                    $scopedOrganizationIds
                )
                : \Apps\Manufacturing\Services\ProductionKpiReadService::dailyOrderChartProductRows($scopedOrganizationIds);

            if ($allProducts === []) {
                return $empty;
            }

            $productIds = [];
            $products = [];
            $models = [];
            $dateIndex = [];
            foreach ($dates as $index => $dateKey) {
                $dateIndex[$dateKey] = $index;
            }

            $colorIndex = 0;
            foreach ((array)$allProducts as $productRow) {
                $productId = (int)($productRow['product_id'] ?? 0);
                if ($productId <= 0) {
                    continue;
                }
                $productIds[] = $productId;
                $modelKey = trim((string)($productRow['model_key'] ?? ''));
                if ($modelKey === '') {
                    $modelKey = 'M' . $productId;
                }
                $products[$productId] = [
                    'key' => 'p_' . $productId,
                    'label' => trim((string)($productRow['product_name'] ?? ('Part #' . $productId))),
                    'model_key' => $modelKey,
                    'series' => array_fill(0, count($dates), 0),
                    'total' => 0,
                    'color_index' => $colorIndex,
                ];
                $models[$modelKey] = [
                    'key' => $modelKey,
                    'label' => $modelKey,
                ];
                $colorIndex++;
            }

            ksort($models, SORT_NATURAL);

            if ($productIds === []) {
                return $empty;
            }

            $productPlaceholders = implode(',', array_fill(0, count($productIds), '?'));
            $rows = $this->usesInjectedFetchers
                ? ($this->fetchAll)(
                    "SELECT
                        order_date,
                        product_id,
                        COALESCE(SUM(COALESCE(qty, 0)), 0) AS total_qty
                     FROM daily_orders
                     WHERE order_date IN ($datePlaceholders)
                       AND product_id IN ($productPlaceholders)
                     GROUP BY order_date, product_id",
                    array_merge($dates, $productIds)
                )
                : \Apps\Manufacturing\Services\ProductionKpiReadService::dailyOrderChartQuantityRows($dates, $productIds);

            foreach ((array)$rows as $qtyRow) {
                $rowDate = trim((string)($qtyRow['order_date'] ?? ''));
                $rowProductId = (int)($qtyRow['product_id'] ?? 0);
                $qty = (int)round((float)($qtyRow['total_qty'] ?? 0));
                if (!isset($products[$rowProductId], $dateIndex[$rowDate])) {
                    continue;
                }
                $idx = (int)$dateIndex[$rowDate];
                $products[$rowProductId]['series'][$idx] = $qty;
                $products[$rowProductId]['total'] += $qty;
            }

            return [
                'title' => $this->tr('nav.daily_orders', 'Daily Orders'),
                'model_label' => $this->tr('common.model', 'Model'),
                'filter_label' => $this->tr('operator.dashboard.parts', 'Parts'),
                'all_label' => $this->tr('common.all', 'All'),
                'date_from_label' => $this->tr('common.date_range_from', 'From'),
                'date_to_label' => $this->tr('common.date_range_to', 'To'),
                'date_label' => $this->tr('common.date', 'Date'),
                'qty_label' => $this->tr('common.qty', 'Qty'),
                'empty_label' => $this->tr('nav.topbar_search_no_matches', 'No results found'),
                'dates' => $dates,
                'models' => array_values($models),
                'products' => array_values($products),
            ];
        } catch (\Throwable $e) {
            error_log('OperatorSurfaceComposer::buildDailyOrderChartData: ' . $e->getMessage());
            return $empty;
        }
    }
}
