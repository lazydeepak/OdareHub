<?php
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__, 3));
require_once APP_ROOT . '/apps/Shell/Composers/OperatorOverviewCardsComposer.php';

use Apps\Shell\Composers\OperatorOverviewCardsComposer;

$passed = 0;
$failed = 0;
$assert = static function (bool $condition, string $message) use (&$passed, &$failed): void {
    echo ($condition ? 'PASS ' : 'FAIL ') . $message . "\n";
    $condition ? $passed++ : $failed++;
};

$translator = static fn(string $key, string $fallback, array $params = []): string => 'L:' . $key;

$build = static fn(array $tiles): array => (new OperatorOverviewCardsComposer($translator))->build($tiles);

// ── Populated fixture ──
$tiles = [
    [
        'key' => 'orders',
        'value' => '12',
        'trends' => [
            ['period' => 'W1', 'delta_label' => '+3'],
            ['period' => 'W2'],
        ],
        'bars' => [
            ['period' => 'W1', 'value' => '5', 'value_label' => '5', 'percent' => '41.7'],
            ['period' => 'W2'],
        ],
    ],
    ['key' => 'parts', 'value' => '7'],
    ['key' => '', 'value' => 'ignored'],
    [
        'key' => 'primary_key',
        'primary' => true,
        'label' => 'Alert',
        'items' => ['a', ' b ', '', 'c', 'd', 'e'],
    ],
];
$cards = $build($tiles);
$assert(count($cards) === 2, 'exactly two overview cards are returned');
$assert($cards[0]['title'] === 'L:operator.overview.trend.title', 'trend card title uses the translation seam');
$assert($cards[0]['tone'] === 'accent' && $cards[0]['kind'] === 'bar_chart', 'trend card keeps its tone and kind');
$assert($cards[0]['metric_label'] === 'L:operator.dashboard.parts', 'trend card keeps its translated metric label');
$assert($cards[0]['rows'] === [
    ['label' => 'W1', 'value' => '+3'],
    ['label' => 'W2', 'value' => '0'],
], 'trend rows preserve order and default a missing delta label');
$assert($cards[0]['bars'] === [
    ['period' => 'W1', 'value' => 5, 'value_label' => '5', 'percent' => 41.7],
    ['period' => 'W2', 'value' => 0, 'value_label' => '0', 'percent' => 0.0],
], 'chart bars cast types and default missing values');
$assert($cards[1]['title'] === 'L:operator.overview.priority.title' && $cards[1]['tone'] === 'warn', 'signal card keeps its translated title and tone');
$assert($cards[1]['rows'] === [
    ['label' => 'Alert', 'value' => 'a'],
    ['label' => 'Alert', 'value' => 'b'],
    ['label' => 'Alert', 'value' => 'c'],
    ['label' => 'Alert', 'value' => 'd'],
], 'primary signals trim values, skip blanks, and cap at four');

// ── Fallback signals ──
$fallbackCards = $build([
    ['key' => 'parts', 'value' => '7'],
    ['key' => 'dispatch', 'value' => '3'],
]);
$assert($fallbackCards[1]['rows'] === [
    ['label' => 'L:operator.dashboard.critical_parts', 'value' => '7'],
    ['label' => 'L:operator.dashboard.over_stock', 'value' => '--'],
    ['label' => 'L:operator.dashboard.furyo_waste', 'value' => '--'],
    ['label' => 'L:operator.dashboard.dispatch', 'value' => '3'],
], 'fallback signals map existing tile values and use -- when absent');

// ── Empty tiles ──
$emptyCards = $build([]);
$assert(count($emptyCards) === 2, 'empty tiles still return both cards');
$assert($emptyCards[0]['rows'] === [] && $emptyCards[0]['bars'] === [], 'empty tiles produce no trend rows or bars');
$assert(array_column($emptyCards[1]['rows'], 'value') === ['--', '--', '--', '--'], 'empty tiles produce fallback signals with -- values');

// ── First matching tiles win ──
$firstWins = $build([
    ['key' => 'orders', 'trends' => [['period' => 'FIRST']]],
    ['key' => 'orders', 'trends' => [['period' => 'SECOND']]],
    ['key' => 'p1', 'primary' => true, 'items' => ['first']],
    ['key' => 'p2', 'primary' => true, 'items' => ['second']],
]);
$assert($firstWins[0]['rows'] === [['label' => 'FIRST', 'value' => '0']], 'the first orders tile wins');
$assert($firstWins[1]['rows'] === [['label' => 'L:operator.overview.priority.signal', 'value' => 'first']], 'the first primary tile wins and a blank label falls back to the translated signal label');

echo "\nOverview cards composer probe: {$passed} passed, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
