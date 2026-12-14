<?php
declare(strict_types=1);

/**
 * Database-free probe for OH-MFG-ORDER360-QC-01.
 *
 * Verifies the pure relationship classifier and grouping, plus the view and
 * locale contracts. The full Order 360 view cannot be rendered here because it
 * requires the admin layout; that limitation is recorded rather than faked.
 */

$root = dirname(__DIR__, 5);
define('APP_ROOT', $root);
require_once $root . '/apps/Manufacturing/Services/Order360Service.php';

use Apps\Manufacturing\Services\Order360Service;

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

// --- Exact reference classification ---
$check(Order360Service::classifyQcOrderReference(5, 5) === Order360Service::QC_REFERENCE_THIS_ORDER, 'exact integer reference matches');
$check(Order360Service::classifyQcOrderReference('5', 5) === Order360Service::QC_REFERENCE_THIS_ORDER, 'exact numeric-string reference matches');
$check(Order360Service::classifyQcOrderReference(6, 5) === Order360Service::QC_REFERENCE_OTHER_ORDER, 'another order is not this order');
$check(Order360Service::classifyQcOrderReference(null, 5) === Order360Service::QC_REFERENCE_ABSENT, 'null is an absent reference');
$check(Order360Service::classifyQcOrderReference(0, 5) === Order360Service::QC_REFERENCE_ABSENT, 'zero is an absent reference');
$check(Order360Service::classifyQcOrderReference('0', 5) === Order360Service::QC_REFERENCE_ABSENT, 'string zero is an absent reference');
foreach (['abc', '05', -1, 1.5, ['5'], true, '999999999999999999999'] as $malformed) {
    $label = is_scalar($malformed) ? var_export($malformed, true) : gettype($malformed);
    $check(Order360Service::classifyQcOrderReference($malformed, 5) === Order360Service::QC_REFERENCE_INVALID,
        'malformed reference is invalid: ' . $label);
}
$check(Order360Service::classifyQcOrderReference(5, 0) === Order360Service::QC_REFERENCE_INVALID, 'missing selected order is invalid');

// --- Mutually exclusive grouping ---
$rows = [
    ['id' => 1, 'daily_order_id' => 5],
    ['id' => 2, 'daily_order_id' => 6],
    ['id' => 3, 'daily_order_id' => null],
    ['id' => 4, 'daily_order_id' => 'abc'],
    ['id' => 5, 'daily_order_id' => '5'],
    'not-a-row',
];
$groups = Order360Service::groupQcOrderRelations($rows, 5);
$check(count($groups['this_order']) === 2, 'this-order group holds exactly the matching references');
$check(count($groups['other_order']) === 1, 'other-order group preserves other-order evidence');
$check(count($groups['contextual']) === 1, 'contextual group holds rows without an order reference');
$check(count($groups['invalid']) === 1, 'invalid group holds malformed references');
$check(array_sum(array_map('count', $groups)) === 5, 'every returned record belongs to exactly one group');

// --- Existing dataset unchanged ---
$serviceSource = (string)file_get_contents($root . '/apps/Manufacturing/Services/Order360Service.php');
$check(str_contains($serviceSource, '(q.daily_order_id = ?)')
    && str_contains($serviceSource, 'OR (q.product_id = ? AND DATE(q.created_at) BETWEEN ? AND ?)'),
    'the existing QC selection SQL is unchanged');
$check(str_contains($serviceSource, 'filter_var($value, FILTER_VALIDATE_INT'),
    'identifier validation is exact, not a permissive cast');

// --- View contract ---
$viewSource = (string)file_get_contents($root . '/apps/Manufacturing/Views/daily_orders/order_360.php');
$check(str_contains($viewSource, 'groupQcOrderRelations('), 'the view uses the shared classifier');
$check(!str_contains($viewSource, "t('module.daily_orders.linked_qc_entries')"), 'the mixed-list heading is gone');
foreach (['this_order', 'contextual', 'other_order', 'invalid'] as $group) {
    $check(str_contains($viewSource, "qc_group.{$group}"), 'the view renders the ' . $group . ' group');
}
$check(str_contains($viewSource, 'module.daily_orders.qc_reference_caveat'), 'the view states the reference caveat');
$check(str_contains($viewSource, 'module.daily_orders.qc_relationship'), 'the view labels the relationship column');
$qcBlockStart = strpos($viewSource, '$qcGroups =');
$qcBlockEnd = strpos($viewSource, '$renderList((string)t(\'module.daily_orders.linked_dispatch\')');
$qcBlock = ($qcBlockStart !== false && $qcBlockEnd !== false) ? substr($viewSource, $qcBlockStart, $qcBlockEnd - $qcBlockStart) : '';
preg_match_all('/href="([^"]+)"/', $qcBlock, $links);
$check($links[1] === ['/qc-entries/edit?id=<?= (int)($r[\'id\'] ?? 0) ?>'], 'no new QC record destination is introduced');

// --- Owner locale resources ---
$required = [
    'module.daily_orders.qc_reference_caveat',
    'module.daily_orders.qc_relationship',
    'module.daily_orders.qc_relation.this_order',
    'module.daily_orders.qc_relation.absent',
    'module.daily_orders.qc_relation.other_order',
    'module.daily_orders.qc_relation.invalid',
    'module.daily_orders.qc_group.this_order',
    'module.daily_orders.qc_group.contextual',
    'module.daily_orders.qc_group.other_order',
    'module.daily_orders.qc_group.invalid',
];
foreach (['en', 'ja', 'ne'] as $locale) {
    $labels = require $root . '/apps/Manufacturing/modules/DailyOrders/Resources/lang/' . $locale . '.php';
    $labels = is_array($labels) ? $labels : [];
    $missing = array_values(array_filter($required, static fn(string $key): bool => trim((string)($labels[$key] ?? '')) === ''));
    $check($missing === [], $locale . ' owner locale defines every relationship label');
}

echo sprintf("Order 360 inspection relationships: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
