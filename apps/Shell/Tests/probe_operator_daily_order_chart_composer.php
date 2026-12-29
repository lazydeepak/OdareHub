<?php

declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__, 3));
require_once APP_ROOT . '/apps/Shell/Composers/OperatorDailyOrderChartComposer.php';

use Apps\Shell\Composers\OperatorDailyOrderChartComposer;

$passed = 0;
$failed = 0;
$assert = static function (bool $condition, string $message) use (&$passed, &$failed): void {
    echo ($condition ? 'PASS ' : 'FAIL ') . $message . "\n";
    $condition ? $passed++ : $failed++;
};

$translator = static fn (string $key, string $fallback, array $params = []): string => 'L:' . $key;

$makeFetch = static function (array $responses, ?Throwable $error = null): callable {
    return static function (string $sql, array $params = []) use ($responses, $error): array {
        if ($error !== null) {
            throw $error;
        }
        foreach ($responses as $needle => $rows) {
            if (str_contains($sql, $needle)) {
                return $rows;
            }
        }
        throw new RuntimeException('unexpected query: ' . $sql);
    };
};

$expectedEmpty = static fn (): array => [
    'title' => 'L:nav.daily_orders',
    'model_label' => 'L:common.model',
    'filter_label' => 'L:operator.dashboard.parts',
    'all_label' => 'L:common.all',
    'date_from_label' => 'L:common.date_range_from',
    'date_to_label' => 'L:common.date_range_to',
    'date_label' => 'L:common.date',
    'qty_label' => 'L:common.qty',
    'empty_label' => 'L:nav.topbar_search_no_matches',
    'dates' => [],
    'models' => [],
    'products' => [],
];

// ── Full fixture: ordering, alignment, rounding, filtering ──
$calls = [];
$fetch = static function (string $sql, array $params = []) use (&$calls): array {
    $calls[] = ['sql' => $sql, 'params' => $params];
    if (str_contains($sql, 'SELECT DISTINCT order_date')) {
        return [
            ['order_date' => '2026-12-02'],
            ['order_date' => '2026-12-01'],
            ['order_date' => '   '],
        ];
    }
    if (str_contains($sql, 'FROM products p')) {
        return [
            ['product_id' => 2, 'product_name' => 'Part B', 'model_key' => 'MB', 'parts_number' => 'B-2'],
            ['product_id' => 1, 'product_name' => 'Part A', 'model_key' => 'MA', 'parts_number' => 'A-1'],
            ['product_id' => 0, 'product_name' => 'Invalid', 'model_key' => 'X', 'parts_number' => 'X'],
        ];
    }
    if (str_contains($sql, 'GROUP BY order_date, product_id')) {
        return [
            ['order_date' => '2026-12-01', 'product_id' => 1, 'total_qty' => '3.6'],
            ['order_date' => '2026-12-02', 'product_id' => 1, 'total_qty' => 2],
            ['order_date' => '2026-12-01', 'product_id' => 2, 'total_qty' => 0],
            ['order_date' => '2026-12-01', 'product_id' => 999, 'total_qty' => 5],
            ['order_date' => '2026-01-01', 'product_id' => 1, 'total_qty' => 5],
        ];
    }
    throw new RuntimeException('unexpected query: ' . $sql);
};

$chart = (new OperatorDailyOrderChartComposer($fetch, $translator))->build();

$assert($chart['title'] === 'L:nav.daily_orders', 'title uses the translation seam');
$assert($chart['dates'] === ['2026-12-01', '2026-12-02'], 'dates are trimmed, blank entries dropped, and sorted ascending');
$assert($chart['models'] === [
    ['key' => 'MA', 'label' => 'MA'],
    ['key' => 'MB', 'label' => 'MB'],
], 'models are natural-sorted by model key');
$assert(count($chart['products']) === 2, 'product rows with non-positive identity are skipped');
$assert($chart['products'][0]['key'] === 'p_2' && $chart['products'][0]['color_index'] === 0, 'first valid product keeps source order and first color index');
$assert($chart['products'][1]['key'] === 'p_1' && $chart['products'][1]['color_index'] === 1, 'second valid product increments the color index');
$assert($chart['products'][1]['series'] === [4, 2], 'series aligns to sorted dates and rounds quantities');
$assert($chart['products'][1]['total'] === 6, 'total accumulates rounded quantities');
$assert($chart['products'][0]['series'] === [0, 0] && $chart['products'][0]['total'] === 0, 'zero quantities remain aligned zeros');
$assert(count($calls) === 3, 'three queries run for a populated chart');
$assert(str_contains($calls[0]['sql'], 'LIMIT 60') && str_contains($calls[0]['sql'], 'ORDER BY order_date DESC'), 'date discovery preserves its ordering and limit');
$assert(str_contains($calls[1]['sql'], 'ORDER BY product_name ASC'), 'product discovery preserves its ordering');
$assert($calls[2]['params'] === ['2026-12-01', '2026-12-02', 2, 1], 'quantity query binds sorted dates followed by valid product ids');
$assert(substr_count($calls[2]['sql'], '?') === 4, 'quantity query placeholders match bound values');

// ── Empty date discovery ──
$emptyDates = (new OperatorDailyOrderChartComposer(
    $makeFetch(['SELECT DISTINCT order_date' => [['order_date' => '']]], null),
    $translator
))->build();
$assert($emptyDates === $expectedEmpty(), 'no usable dates returns the empty payload');
$assert($emptyDates['dates'] === [] && $emptyDates['products'] === [], 'empty payload has no chart rows');

// ── No products ──
$noProducts = (new OperatorDailyOrderChartComposer(
    $makeFetch([
        'SELECT DISTINCT order_date' => [['order_date' => '2026-12-01']],
        'FROM products p' => [],
    ]),
    $translator
))->build();
$assert($noProducts === $expectedEmpty(), 'no products returns the empty payload');

// ── All product identities invalid ──
$invalidProducts = (new OperatorDailyOrderChartComposer(
    $makeFetch([
        'SELECT DISTINCT order_date' => [['order_date' => '2026-12-01']],
        'FROM products p' => [['product_id' => 0, 'product_name' => '', 'model_key' => '', 'parts_number' => '']],
    ]),
    $translator
))->build();
$assert($invalidProducts === $expectedEmpty(), 'only invalid product identities returns the empty payload');

// ── Blank model key fallback ──
$fallbackModel = (new OperatorDailyOrderChartComposer(
    $makeFetch([
        'SELECT DISTINCT order_date' => [['order_date' => '2026-12-01']],
        'FROM products p' => [['product_id' => 7, 'product_name' => 'Part G', 'model_key' => '  ', 'parts_number' => '']],
        'GROUP BY order_date, product_id' => [],
    ]),
    $translator
))->build();
$assert($fallbackModel['models'] === [['key' => 'M7', 'label' => 'M7']], 'blank model key falls back to M{product id}');

// ── Query failure ──
$previousErrorLog = ini_set('error_log', '/dev/null');
$failedChart = (new OperatorDailyOrderChartComposer(
    $makeFetch([], new RuntimeException('database unavailable')),
    $translator
))->build();
ini_set('error_log', (string)$previousErrorLog);
$assert($failedChart === $expectedEmpty(), 'query failure returns the empty payload instead of propagating');

// ── Organization scoping (Pass 372): explicit ids bind, default fails closed ──
$calls = [];
$scopedChart = (new OperatorDailyOrderChartComposer($fetch, $translator))->build([7, 0, 7]);
$assert($scopedChart['dates'] === ['2026-12-01', '2026-12-02'], 'scoped chart still returns the fixture series');
$assert($calls[0]['params'] === [7] && str_contains($calls[0]['sql'], 'p.organization_id IN (?)'), 'organization ids bind the date-query predicate (deduped, positives only)');
$assert($calls[1]['params'] === [7] && str_contains($calls[1]['sql'], 'p.organization_id IN (?)'), 'organization ids bind the product-query predicate');
$assert($calls[2]['params'] === ['2026-12-01', '2026-12-02', 2, 1], 'scoped quantity query still binds dates then product ids');

$calls = [];
$legacyChart = (new OperatorDailyOrderChartComposer($fetch, $translator))->build();
$assert(str_contains($calls[0]['sql'], '(p.organization_id IS NULL)') && $calls[0]['params'] === [], 'default (unresolved) scope fails closed to legacy NULL-org products on dates');
$assert(str_contains($calls[1]['sql'], '(p.organization_id IS NULL)') && $calls[1]['params'] === [], 'default (unresolved) scope fails closed to legacy NULL-org products on products');
$assert($legacyChart['dates'] === ['2026-12-01', '2026-12-02'], 'legacy-scoped chart still returns the fixture series');

$kpiSource = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/Services/ProductionKpiReadService.php');
$assert(substr_count($kpiSource, 'dailyOrderChartOrganizationPredicate(') >= 3, 'production chart reads apply the shared org predicate helper (definition + date/product calls)');
$assert(str_contains($kpiSource, 'dailyOrderChartDateRows(array $organizationIds'), 'production date rows accept organization scope');
$assert(str_contains($kpiSource, 'dailyOrderChartProductRows(array $organizationIds'), 'production product rows accept organization scope');

echo "\nDaily-order chart composer probe: {$passed} passed, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
