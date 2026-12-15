<?php
declare(strict_types=1);

/**
 * Database-free probe for OH-MFG-ENTRY-LIFECYCLE-01.
 *
 * Exercises the actual registered workflow guard and edit policy, and
 * asserts the administrative edit surface consumes them (allowed-next-state
 * select, non-editable terminal states) instead of free-text status.
 * No database is contacted; authenticated interaction remains deferred.
 */

$root = dirname(__DIR__, 5);
define('APP_ROOT', $root);
require_once $root . '/app/Core/EntityRegistry.php';
require_once $root . '/app/Core/EntityWorkflowGuard.php';
require_once $root . '/app/Core/EntityContext.php';
require_once $root . '/apps/Manufacturing/modules/ProductionEntries/EntityDefinition.php';
require_once $root . '/apps/Manufacturing/modules/ProductionEntries/ProductionEntryPolicies.php';

use App\Core\EntityContext;
use App\Core\EntityWorkflowGuard;
use Plugins\ProductionEntries\ProductionEntryPolicies;

\Plugins\ProductionEntries\register_production_entry_entity();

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

// --- Registered workflow transitions (actual guard) ---
$guard = new EntityWorkflowGuard();
$check($guard->getAllowedTransitions('ProductionEntry', 'Draft') === ['Open', 'Cancelled'],
    'Draft permits exactly Open and Cancelled');
$check($guard->getAllowedTransitions('ProductionEntry', 'Open') === ['Posted', 'Cancelled'],
    'Open permits exactly Posted and Cancelled');
$check($guard->getAllowedTransitions('ProductionEntry', 'Posted') === [],
    'Posted is terminal');
$check($guard->getAllowedTransitions('ProductionEntry', 'Cancelled') === [],
    'Cancelled is terminal');
$check($guard->canTransition('ProductionEntry', 'Draft', 'Posted') === false,
    'Draft cannot skip Open directly to Posted');
$check($guard->canTransition('ProductionEntry', 'Open', 'Posted') === true,
    'Open may progress to Posted');
$check($guard->canTransition('ProductionEntry', 'Posted', 'Open') === false,
    'Posted cannot transition back');

// --- Row edit policy (actual policy) ---
$context = EntityContext::fromUser(['id' => 1]);
$check(ProductionEntryPolicies::canEdit(['status' => 'Draft'], $context) === true, 'Draft rows are editable');
$check(ProductionEntryPolicies::canEdit(['status' => 'Open'], $context) === true, 'Open rows are editable');
$check(ProductionEntryPolicies::canEdit(['status' => 'Posted'], $context) === false, 'Posted rows are not editable');
$check(ProductionEntryPolicies::canEdit(['status' => 'Cancelled'], $context) === false, 'Cancelled rows are not editable');
$check(ProductionEntryPolicies::canEdit([], $context) === true, 'missing status keeps the existing Draft-default editability');

// --- Controller/view consumption contracts ---
$controller = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionEntries/Controllers/ProductionEntriesController.php');
$check(str_contains($controller, 'getAllowedTransitions'),
    'edit form consumes the registered workflow definition directly');
$check(str_contains($controller, 'ProductionEntryPolicies::canEdit'),
    'edit form derives editability from the existing row policy');
$check(str_contains($controller, "'status_options'") && str_contains($controller, "'can_edit_entry'"),
    'edit form passes lifecycle state to the view');

$view = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionEntries/Views/edit.php');
$check(str_contains($view, '<select class="input" name="status">'),
    'status is presented as a select of applicable states, not free text');
$check(!str_contains($view, 'name="status" value='),
    'free-text status input is removed');
$check(str_contains($view, 'lifecycle_locked_notice'),
    'terminal states render the localized non-editable notice');
$check(str_contains($view, 'if (empty($can_edit_entry))'),
    'posted/cancelled records render no editable form');

// --- Locale resources ---
$keys = [
    'production_entries.lifecycle_status_label',
    'production_entries.lifecycle_locked_notice',
];
foreach (['en', 'ja', 'ne'] as $locale) {
    $labels = require $root . '/apps/Manufacturing/modules/ProductionEntries/Resources/lang/' . $locale . '.php';
    $labels = is_array($labels) ? $labels : [];
    $missing = array_values(array_filter($keys, static fn(string $key): bool => trim((string)($labels[$key] ?? '')) === ''));
    $check($missing === [], $locale . ' production-entries locale defines every lifecycle label');
}

echo sprintf("Entry lifecycle: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
