<?php
declare(strict_types=1);

/**
 * Database-free probe for OH-MFG-LIFECYCLE-USABILITY-01.
 *
 * Behaviorally exercises the registered workflow guard and edit
 * policy behind the lifecycle panel, and asserts the source contracts
 * of the lifecycle-only mode: strict action input, locked-state
 * transition validation, stale-state rejection, no snapshot replay,
 * one shared transaction, and panel presentation gated by editability.
 * Concurrent database behavior is not claimed by source probes.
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

// --- Registered transitions + terminal policy (actual guard/policy) ---
$guard = new EntityWorkflowGuard();
$check($guard->getAllowedTransitions('ProductionEntry', 'Draft') === ['Open', 'Cancelled'],
    'Draft permits Open and Cancelled only');
$check($guard->getAllowedTransitions('ProductionEntry', 'Open') === ['Posted', 'Cancelled'],
    'Open permits Posted and Cancelled only');
$check($guard->getAllowedTransitions('ProductionEntry', 'Posted') === [],
    'Posted is terminal');
$check($guard->getAllowedTransitions('ProductionEntry', 'Cancelled') === [],
    'Cancelled is terminal');
$context = EntityContext::fromUser(['id' => 1]);
$check(ProductionEntryPolicies::canEdit(['status' => 'Posted'], $context) === false
    && ProductionEntryPolicies::canEdit(['status' => 'Cancelled'], $context) === false
    && ProductionEntryPolicies::canEdit(['status' => 'Draft'], $context) === true,
    'terminal states remain locked under the existing edit policy');

// --- Controller contracts ---
$controller = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionEntries/Controllers/ProductionEntriesController.php');
$start = strpos($controller, 'public static function update(array $input): void');
$end = $start === false ? false : strpos($controller, 'public static function delete(int $id): void', $start);
$segment = ($start === false || $end === false) ? '' : substr($controller, $start, $end - $start);
$actionStart = strpos($segment, 'public static function lifecycleAction(array $input, ?array $operatorScope = null, ?string $confinedRedirect = null): void');
$executeStart = strpos($segment, 'private static function executeEntryUpdate(array $input, bool $lifecycleOnly, ?array $operatorScope = null, ?string $confinedRedirect = null): void');
$actionSegment = ($actionStart === false || $executeStart === false || $executeStart < $actionStart)
    ? '' : substr($segment, $actionStart, $executeStart - $actionStart);

$check($start !== false && $actionStart !== false && $executeStart !== false,
    'update, lifecycle action, and shared executor are present');
$check(str_contains($segment, 'self::executeEntryUpdate($input, false)'),
    'ordinary edit delegates to the shared executor in full-field mode');
$check(str_contains($actionSegment, 'self::executeEntryUpdate(') && str_contains($actionSegment, 'true'),
    'lifecycle action delegates to the shared executor in lifecycle mode');
$check(substr_count($segment, 'begin_transaction()') === 1,
    'exactly one transaction implementation serves both modes (no parallel update)');
$check(substr_count($segment, 'ProductionEntryService::update($id, $updateData, $context, $existing)') === 1,
    'exactly one EntityStore update call exists across both modes');

$check(str_contains($actionSegment, "'Draft', 'Open', 'Posted', 'Cancelled'"),
    'lifecycle action accepts only recognized lifecycle states');
$check(str_contains($actionSegment, "preg_match('/^[1-9][0-9]*$/D'"),
    'lifecycle action requires a canonical positive identifier');
$check(!str_contains($actionSegment, 'sanitize('),
    'lifecycle action never sanitizes submitted business fields');
$check(!str_contains($actionSegment, 'produced_qty') && !str_contains($actionSegment, 'machine_id'),
    'lifecycle action accepts no quantity or identity fields from the request');
$check(str_contains($actionSegment, "'lifecycle_expected_status' => \$expectedStatus")
    && str_contains($actionSegment, "'lifecycle_target_status' => \$targetStatus"),
    'lifecycle action forwards only id and expected/target states');

$check(str_contains($segment, 'if ($lockedStatus !== $expectedStatus)'),
    'locked current state must match the expected state');
$check(str_contains($segment, 'Production entry state changed; reload before continuing.'),
    'stale lifecycle actions are rejected distinctly');
$check(str_contains($segment, "getAllowedTransitions('ProductionEntry', \$lockedStatus)"),
    'permitted transitions resolve from the locked state');
$check(str_contains($segment, 'Lifecycle transition is not permitted from the current state.'),
    'non-permitted transitions are rejected inside the transaction');
$check(str_contains($segment, 'ProductionEntryPolicies::canEdit($existing'),
    'terminal-state policy is rechecked against the locked row');
$entryLock = strpos($segment, "'SELECT * FROM production_entries WHERE id=? LIMIT 1 FOR UPDATE'");
$staleCheck = strpos($segment, 'if ($lockedStatus !== $expectedStatus)');
$check($entryLock !== false && $staleCheck !== false && $staleCheck > $entryLock,
    'stale-state validation runs on locked evidence, inside the transaction');
$check(str_contains($segment, "'status' => \$targetStatus") && str_contains($segment, "\$existing['produced_qty']"),
    'lifecycle update data derives unrelated fields from the locked row');
$check(str_contains($segment, "'Production entry lifecycle updated.'"),
    'lifecycle audit note distinguishes deliberate transitions');

// --- Route contracts ---
$routes = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionEntries/routes.php');
$routeStart = strpos($routes, "\$router->post('/production-entries/lifecycle'");
$routeSegment = $routeStart === false ? '' : substr($routes, $routeStart, 420);
$check($routeStart !== false
    && str_contains($routeSegment, "Auth::requireAppAccess('manufacturing')")
    && str_contains($routeSegment, 'Auth::requireCsrf')
    && str_contains($routeSegment, 'ProductionEntriesController::lifecycleAction($_POST)'),
    'lifecycle route independently establishes app access and CSRF');

// --- View contracts ---
$view = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionEntries/Views/edit.php');
$check(str_contains($view, "action=\"/production-entries/lifecycle\"")
    && str_contains($view, 'name="expected_status"') && str_contains($view, 'name="target_status"'),
    'lifecycle panel submits only id, expected, and target states');
$check(str_contains($view, "!empty(\$can_edit_entry) && !empty(\$status_options)"),
    'lifecycle panel is offered only for editable entries with permitted transitions');
$timelinePos = strpos($view, '$activityTimeline');
$panelPos = strpos($view, 'production_entries.lifecycle_title');
$check($timelinePos !== false && $panelPos !== false && $timelinePos < $panelPos,
    'activity timeline is presented before the lifecycle decision controls');
$check(str_contains($view, 'production_entries.lifecycle_separation_note'),
    'panel separates posting from QC approval and dispatch readiness');
$check(str_contains($view, 'production_entries.lifecycle_action_'),
    'panel actions use per-transition labels from the existing lifecycle vocabulary');

// --- Localization parity ---
$newKeys = [
    'production_entries.lifecycle_title',
    'production_entries.lifecycle_current_label',
    'production_entries.lifecycle_action_open',
    'production_entries.lifecycle_action_posted',
    'production_entries.lifecycle_action_cancelled',
    'production_entries.lifecycle_confirm',
    'production_entries.lifecycle_separation_note',
];
foreach (['en', 'ja', 'ne'] as $locale) {
    $labels = require $root . '/apps/Manufacturing/modules/ProductionEntries/Resources/lang/' . $locale . '.php';
    $labels = is_array($labels) ? $labels : [];
    $missing = array_values(array_filter($newKeys, static fn(string $key): bool => trim((string)($labels[$key] ?? '')) === ''));
    $check($missing === [], $locale . ' production-entries locale defines every lifecycle panel label');
}

echo sprintf("Entry lifecycle action: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
