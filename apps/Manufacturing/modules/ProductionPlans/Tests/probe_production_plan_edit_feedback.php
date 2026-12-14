<?php
declare(strict_types=1);

/**
 * Database-free probe for OH-MFG-MUTATION-FEEDBACK-01.
 *
 * Verifies rejected-edit input extraction, record/actor binding, one-time
 * consumption, immutability filtering, and that the active view restores only
 * editable presentation fields. The full edit view cannot be rendered here
 * because it requires the admin layout and authenticated session.
 */

$root = dirname(__DIR__, 5);
define('APP_ROOT', $root);
require_once $root . '/apps/Manufacturing/Controllers/ProductionPlansController.php';

use Apps\Manufacturing\Controllers\ProductionPlansController as Controller;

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

$_SESSION = [];

$unsafeSubmitted = [
    'plan_date' => '2026-12-20',
    'machine_id' => '7',
    'product_id' => 9,
    'planned_qty' => '12.5',
    'sequence_no' => '3',
    'runtime' => 1.5,
    'plan_type' => 'Manual',
    'reference_doctype' => 'DailyOrder',
    'reference_name' => 'DO-1',
    'notes' => 'typed note',
    'status' => 'Approved',
    'approval_status' => 'Approved',
    'locked_at' => '2026-12-01 00:00:00',
    'organization_id' => 42,
    'mold_revision_id' => 5,
    'ipm_engineering_snapshot' => '{"secret":true}',
    'added_by' => 'someone@example.com',
    'csrf' => 'token',
    'nested' => ['x'],
];
$extracted = Controller::restorableSubmittedValues($unsafeSubmitted);
$check(array_keys($extracted) === Controller::RESTORABLE_EDIT_FIELDS, 'only whitelisted fields are extracted');
foreach (['status', 'approval_status', 'locked_at', 'organization_id', 'mold_revision_id', 'ipm_engineering_snapshot', 'added_by', 'csrf', 'nested'] as $forbidden) {
    $check(!array_key_exists($forbidden, $extracted), $forbidden . ' is never restorable');
}
$check(Controller::restorableSubmittedValues(['plan_date' => ['2026-01-01'], 'notes' => true, 'runtime' => null]) === [],
    'arrays, booleans, and nulls are rejected');

$row = ['id' => 11, 'mold_revision_id' => null];
$pinnedRow = ['id' => 11, 'mold_revision_id' => 3];
$check(Controller::restorableEditValues($extracted, $row, false, false) === [], 'no edit authority restores nothing');
$check(Controller::restorableEditValues($extracted, $row, true, true) === [], 'a locked plan restores nothing');
$check(array_key_exists('product_id', Controller::restorableEditValues($extracted, $row, true, false)), 'unpinned plans may restore Product');
$pinned = Controller::restorableEditValues($extracted, $pinnedRow, true, false);
$check(!array_key_exists('product_id', $pinned) && !array_key_exists('planned_qty', $pinned), 'pinned plans keep Product and quantity immutable');
$check(($pinned['machine_id'] ?? null) === '7', 'other editable fields survive pinning');

$_SESSION['production_plans_edit_old'] = [
    'plan_id' => 11,
    'user_id' => 7,
    'stored_at' => 1000,
    'values' => $extracted,
];
$consumed = Controller::consumeEditOldInput(11, 7, $row, true, false, 1100);
$check($consumed !== [], 'matching record and actor restore values');
$check(Controller::consumeEditOldInput(11, 7, $row, true, false, 1100) === [], 'state is consumed exactly once');

$store = static function (int $planId, int $userId, int $storedAt) use ($extracted): void {
    $_SESSION['production_plans_edit_old'] = [
        'plan_id' => $planId,
        'user_id' => $userId,
        'stored_at' => $storedAt,
        'values' => $extracted,
    ];
};
$store(11, 7, 1000);
$check(Controller::consumeEditOldInput(12, 7, $row, true, false, 1100) === [], 'values cannot transfer to another plan identity');
$store(11, 7, 1000);
$check(Controller::consumeEditOldInput(11, 8, $row, true, false, 1100) === [], 'values cannot transfer to another user');
$store(11, 7, 1000);
$check(Controller::consumeEditOldInput(11, 7, $row, true, false, 1601) === [], 'stale values are discarded');
$check(!isset($_SESSION['production_plans_edit_old']), 'stale state is cleared regardless');
$_SESSION['production_plans_edit_old'] = 'malformed';
$check(Controller::consumeEditOldInput(11, 7, $row, true, false, 1100) === [], 'malformed state is ignored safely');
$check(!isset($_SESSION['production_plans_edit_old']), 'malformed state is cleared');

// --- Active source boundary ---
$controller = (string)file_get_contents($root . '/apps/Manufacturing/Controllers/ProductionPlansController.php');
$view = (string)file_get_contents($root . '/apps/Manufacturing/Views/production_plans/edit.php');
$route = (string)file_get_contents($root . '/apps/Manufacturing/Routes/production_plans.php');

$check(str_contains($route, 'Apps\\Manufacturing\\Controllers\\ProductionPlansController'), 'the canonical route uses the corrected controller');
$check(str_contains($controller, "header('Location: /apps/manufacturing/production-plans/edit?id=' . \$id);"), 'validation rejection returns to the canonical edit destination');
$check(str_contains($controller, "\$_SESSION['production_plans_edit_old']"), 'rejected input uses isolated temporary state');
$check(substr_count($controller, 'consumeEditOldInput(') >= 2, 'the state is consumed through the bounded helper');
$check(str_contains($view, "\$fieldValue('plan_date'") && str_contains($view, "\$fieldValue('notes'"),
    'the active view restores editable controls');
$check(!str_contains($view, "\$fieldValue('status'") && !str_contains($view, "\$fieldValue('added_by'")
    && !str_contains($view, "\$fieldValue('organization_id'"),
    'the view never restores governance, ownership, or identity fields');
$check(!preg_match('/\$row\s*=\s*array_merge\(\$row,\s*\$editOld/', $controller), 'rejected input is never merged into the persisted row');

echo sprintf("ProductionPlans edit feedback: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
