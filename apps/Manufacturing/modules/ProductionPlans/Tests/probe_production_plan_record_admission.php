<?php
declare(strict_types=1);

/**
 * Database-free probe for OH-MFG-RECORD-AUTH-01.
 *
 * Verifies the pure admission decision matrix, index predicate construction,
 * pinned-field validation (actual ProductionPlanService guard), and the
 * canonical controller source contracts. No database is contacted; rendered
 * and database-backed behaviour remains deferred qualification.
 */

$root = dirname(__DIR__, 5);
define('APP_ROOT', $root);
require_once $root . '/apps/Manufacturing/modules/ProductionPlans/Services/ProductionPlanRecordAdmissionService.php';
require_once $root . '/apps/Manufacturing/modules/ProductionPlans/ProductionPlanService.php';

use Plugins\ProductionPlans\ProductionPlanService;
use Plugins\ProductionPlans\Services\ProductionPlanRecordAdmissionService as Admission;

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

// --- Persisted organization classification ---
$check(Admission::classifyPersistedOrganization(null) === 'legacy', 'actual SQL NULL organization is legacy (INT NULL column)');
$check(Admission::classifyPersistedOrganization('') === 'malformed', 'empty string is malformed for an INT NULL column; no empty-string legacy comparison exists');
$check(Admission::classifyPersistedOrganization(5) === 'owned', 'positive int organization is owned');
$check(Admission::classifyPersistedOrganization('5') === 'owned', 'positive numeric-string organization is owned');
foreach ([0, '0', -1, '-3', 'abc', '05', 1.5, ' 5', true, [5]] as $malformed) {
    $label = is_scalar($malformed) ? var_export($malformed, true) : gettype($malformed);
    $check(Admission::classifyPersistedOrganization($malformed) === 'malformed',
        'nonpositive/malformed organization is never legacy: ' . $label);
}

// --- Admission decision matrix ---
$check(Admission::decide(null, false, false, Admission::PURPOSE_READ) === 'legacy', 'legacy plan preserves existing read behavior');
$check(Admission::decide(null, false, false, Admission::PURPOSE_DELETE) === 'legacy', 'legacy plan preserves existing delete behavior');
$check(Admission::decide(5, true, false, Admission::PURPOSE_READ) === 'member', 'member is admitted to owned plan');
$check(Admission::decide(5, true, false, Admission::PURPOSE_MUTATE) === 'member', 'member is admitted to owned-plan mutation');
$check(Admission::decide(5, false, false, Admission::PURPOSE_READ) === 'denied', 'non-member is denied read');
$check(Admission::decide(5, false, false, Admission::PURPOSE_MUTATE) === 'denied', 'non-member is denied mutation');
$check(Admission::decide(5, false, false, Admission::PURPOSE_DELETE) === 'denied', 'non-member is denied delete');
$check(Admission::decide(5, false, false, Admission::PURPOSE_PRINT) === 'denied', 'non-member is denied print');
$check(Admission::decide(5, false, false, Admission::PURPOSE_SUBMIT) === 'denied', 'non-member is denied submit');
$check(Admission::decide(5, false, false, Admission::PURPOSE_REOPEN) === 'denied', 'ordinary reopen is not a supervisory bypass');
$check(Admission::decide(5, false, true, Admission::PURPOSE_REOPEN) === 'denied', 'supervisory eligibility does not extend ordinary reopen');
$check(Admission::decide(5, false, true, Admission::PURPOSE_SUPERVISORY) === 'supervisory', 'established supervisory authority is preserved for supervisory purposes');
$check(Admission::decide(5, false, false, Admission::PURPOSE_SUPERVISORY) === 'denied', 'supervisory purpose still requires supervisory eligibility');
$check(Admission::decide(5, true, false, Admission::PURPOSE_SUPERVISORY) === 'member', 'membership alone admits supervisory purposes subject to caller permissions');
$check(Admission::decide(0, true, true, Admission::PURPOSE_SUPERVISORY) === 'denied', 'malformed persisted identity is denied even for member/supervisor');
$check(Admission::decide('abc', true, true, Admission::PURPOSE_READ) === 'denied', 'non-numeric persisted identity is denied');
$check(Admission::decide(5, true, false, Admission::PURPOSE_MUTATE, 7, true) === 'denied', 'explicit requested organization contradicting persisted ownership is denied');
$check(Admission::decide(5, true, false, Admission::PURPOSE_MUTATE, 5, true) === 'member', 'explicit requested organization matching persisted ownership is admitted for members');
$check(Admission::decide(5, true, false, Admission::PURPOSE_MUTATE, 'abc', true) === 'denied', 'malformed explicit selection against an owned plan is denied');
$check(Admission::decide(5, true, false, Admission::PURPOSE_MUTATE, 7, false) === 'member', 'unsubmitted requested value is not treated as an explicit selection');
$check(Admission::isAdmitted('member') && Admission::isAdmitted('legacy') && Admission::isAdmitted('supervisory')
    && !Admission::isAdmitted('denied'), 'admitted verdicts are exactly the permitted verdict set');
$check(!Admission::isAdmitted('bogus') && !Admission::isAdmitted('') && !Admission::isAdmitted('Legacy'),
    'unknown or malformed verdict strings are never admitted');
$check(Admission::decide('', true, true, Admission::PURPOSE_SUPERVISORY) === 'denied',
    'empty-string persisted identity is denied, matching the SQL predicate');

// --- Product replacement organization boundary ---
$check(Admission::submittedProductBelongsToPlanOrganization(null, 10, 11, 6) === true, 'legacy plan product replacement gains no new restriction');
$check(Admission::submittedProductBelongsToPlanOrganization(5, 10, 10, 6) === true, 'unchanged product passes for owned plan');
$check(Admission::submittedProductBelongsToPlanOrganization(5, 10, 11, 5) === true, 'replacement product in the plan organization passes');
$check(Admission::submittedProductBelongsToPlanOrganization(5, 10, 11, 6) === false, 'replacement product in another organization is rejected');
$check(Admission::submittedProductBelongsToPlanOrganization(5, 10, 11, null) === false, 'replacement product without organization is rejected for owned plan');
$check(Admission::submittedProductBelongsToPlanOrganization(0, 10, 11, 0) === false, 'malformed plan organization never passes product replacement');

// --- Index predicate construction ---
$ok = Admission::indexOrganizationPredicate('ok', [3, 2, '2', 0, 'x']);
$check($ok['params'] === [2, 3], 'index predicate keeps strictly validated unique eligible ids sorted');
$check(str_contains($ok['sql'], 'pp.organization_id IS NULL') && str_contains($ok['sql'], 'IN (?,?)'),
    'index predicate retains legacy visibility and bounds owned rows to eligible ids');
$check(!str_contains($ok['sql'], "''"),
    'index predicate uses actual SQL NULL only (no empty-string comparison that could coerce identity 0)');
$empty = Admission::indexOrganizationPredicate('ok', []);
$check($empty['params'] === [] && !str_contains($empty['sql'], ' IN '), 'legitimate empty membership set yields legacy-only index');
$unavailable = Admission::indexOrganizationPredicate('unavailable', [2]);
$check($unavailable['params'] === [] && !str_contains($unavailable['sql'], ' IN '), 'unavailable membership evidence fails closed to legacy-only');
$malformed = Admission::indexOrganizationPredicate('malformed', [2]);
$check($malformed['params'] === [] && !str_contains($malformed['sql'], ' IN '), 'malformed membership evidence fails closed to legacy-only');

// --- Pinned-field guard (actual shared pure validation) ---
$pinned = [
    'mold_revision_id' => 9,
    'product_id' => 10,
    'planned_qty' => '100.00',
    'organization_id' => 5,
    'ipm_engineering_snapshot' => '{"a":1}',
];
$check(ProductionPlanService::pinnedFieldViolation($pinned, ['product_id' => 10, 'planned_qty' => 100.0]) === null,
    'equivalent float quantity does not falsely reject a pinned plan');
$check(ProductionPlanService::pinnedFieldViolation($pinned, ['product_id' => '10', 'planned_qty' => '100.0']) === null,
    'equivalent decimal-string quantity and numeric-string product do not falsely reject');
$check(ProductionPlanService::pinnedFieldViolation($pinned, ['product_id' => 11, 'planned_qty' => 100.0]) === 'product_id',
    'pinned product change is rejected');
$check(ProductionPlanService::pinnedFieldViolation($pinned, ['product_id' => 10, 'planned_qty' => 100.5]) === 'planned_qty',
    'pinned quantity change is rejected');
$check(ProductionPlanService::pinnedFieldViolation($pinned, ['ipm_engineering_snapshot' => '{"a":2}']) === 'ipm_engineering_snapshot',
    'pinned snapshot change is rejected');
$check(ProductionPlanService::pinnedFieldViolation($pinned, ['organization_id' => 6]) === 'organization_id',
    'pinned organization change is rejected');
$unpinned = $pinned;
$unpinned['mold_revision_id'] = 0;
$check(ProductionPlanService::pinnedFieldViolation($unpinned, ['product_id' => 11, 'planned_qty' => 1]) === null,
    'unpinned plan fields remain editable through the guard');
$check(ProductionPlanService::pinnedFieldViolation($pinned, []) === null,
    'absent submitted pinned fields do not violate');

// Identity overflow: distinct beyond-PHP_INT_MAX identities must not saturate-equal.
$hugePinned = $pinned;
$hugePinned['product_id'] = '99999999999999999999999';
$check(ProductionPlanService::pinnedFieldViolation($hugePinned, ['product_id' => '99999999999999999999998']) === 'product_id',
    'distinct overflowing identity strings are not coerced into equality');
$check(ProductionPlanService::pinnedFieldViolation($hugePinned, ['product_id' => '099999999999999999999999']) === null,
    'leading-zero identity representation of the same value is equivalent');

// DECIMAL(14,2) precision at legitimate large magnitudes.
$largePinned = $pinned;
$largePinned['planned_qty'] = '999999999999.99';
$check(ProductionPlanService::pinnedFieldViolation($largePinned, ['planned_qty' => (float)'999999999999.99']) === null,
    'maximum-scale equivalent quantity does not falsely reject');
$check(ProductionPlanService::pinnedFieldViolation($largePinned, ['planned_qty' => (float)'999999999999.98']) === 'planned_qty',
    'maximum-scale differing quantity is still rejected');

// --- Controller source contracts ---
$controller = (string)file_get_contents($root . '/apps/Manufacturing/Controllers/ProductionPlansController.php');
$method = static function (string $signature, string $nextSignature) use ($controller): string {
    $start = strpos($controller, $signature);
    $end = $nextSignature === '' ? strlen($controller) : strpos($controller, $nextSignature, $start === false ? 0 : $start);

    return ($start !== false && $end !== false && $end > $start)
        ? substr($controller, $start, $end - $start)
        : '';
};
$index = $method('public static function index(View $view)', 'public static function addForm');
$check(str_contains($index, 'eligibleMembershipsForCurrentUser') && str_contains($index, 'indexOrganizationPredicate'),
    'index filters through the membership enumeration and predicate');
$check(str_contains($index, 'LIMIT 400') && str_contains($index, 'ORDER BY pp.plan_date DESC'),
    'index ordering and limit behavior are preserved');

$editForm = $method('public static function editForm', 'public static function update');
$admissionPos = strpos($editForm, 'PURPOSE_READ');
$syncPos = strpos($editForm, 'HandoffEngine::syncProductionPlan');
$renderPos = strpos($editForm, "view->render('manufacturing::production_plans/edit.php'");
$check($admissionPos !== false && $syncPos !== false && $renderPos !== false
    && $admissionPos < $syncPos && $syncPos < $renderPos,
    'edit/detail admission precedes handoff sync and rendering');

$update = $method('public static function update(array $input)', 'public static function delete');
$mutatePos = strpos($update, 'PURPOSE_MUTATE');
$oldInputPos = strpos($update, 'production_plans_edit_old');
$check($mutatePos !== false && $oldInputPos !== false && $mutatePos < $oldInputPos,
    'update admission precedes any rejected-input session state');
$check(str_contains($update, 'ProductionPlanService::pinnedFieldViolation'),
    'canonical update reuses the single pinned-field guard');
$check(str_contains($update, 'submittedProductBelongsToPlanOrganization'),
    'canonical update validates replacement Product ownership for owned plans');
$check(substr_count($update, 'organization_id <=> ?') === 2,
    'full and added-by mutations bind the admitted persisted organization identity');
$check(str_contains($update, '$isPinnedPlan') && str_contains($update, '$persistedPlannedQty'),
    'unchanged pinned records write persisted values instead of float-converted equivalents');
$check(!str_contains($update, 'organization_id=?') && !str_contains($update, 'mold_revision_id=?'),
    'canonical update SET list still cannot write organization or mold identity');

$delete = $method('public static function delete(int $id)', 'public static function approvalAction');
$deleteAdmissionPos = strpos($delete, 'PURPOSE_DELETE');
$deleteSqlPos = strpos($delete, 'DELETE FROM production_plans');
$check($deleteAdmissionPos !== false && $deleteSqlPos !== false && $deleteAdmissionPos < $deleteSqlPos
    && str_contains($delete, 'organization_id <=> ?'),
    'delete admission precedes deletion and binds persisted organization');

$approval = $method('public static function approvalAction', 'public const RESTORABLE_EDIT_FIELDS');
$approvalAdmissionPos = strpos($approval, 'PURPOSE_SUPERVISORY');
$transitionPos = strpos($approval, 'WorkflowTransitionEngine::transition(');
$check($approvalAdmissionPos !== false && $transitionPos !== false && $approvalAdmissionPos < $transitionPos,
    'workflow admission precedes any transition');
$check(str_contains($approval, 'PURPOSE_SUBMIT') && str_contains($approval, 'PURPOSE_REOPEN'),
    'submit and ordinary reopen use non-supervisory membership purposes');
$check(str_contains($approval, 'canOverrideLock'),
    'unlock override keeps its distinct established permission contract');

$print = $method('public static function printPdf(int $id, bool $download)', 'public static function printNextTwoWeeks');
$printAdmissionPos = strpos($print, 'PURPOSE_PRINT');
$printRenderPos = strpos($print, 'renderPdfTemplate');
$check($printAdmissionPos !== false && $printRenderPos !== false && $printAdmissionPos < $printRenderPos,
    'print admission precedes PDF generation');

// --- Admission service source contracts ---
$serviceSource = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionPlans/Services/ProductionPlanRecordAdmissionService.php');
$check(str_contains($serviceSource, 'new OrganizationMembershipRepository()')
    && str_contains($serviceSource, 'listEvidenceForUser'),
    'membership enumeration reuses the authoritative repository');
$check(str_contains($serviceSource, 'OrganizationMembershipResolver::resolve'),
    'membership enumeration reuses the authoritative pure resolver');
$check(!str_contains($serviceSource, 'ProductOrganizationScope'),
    'enumeration fabricates no selected organization through the selection resolver');

// --- Localized denial message ---
foreach (['en', 'ja', 'ne'] as $locale) {
    $labels = require $root . '/apps/Manufacturing/Resources/lang/' . $locale . '.php';
    $labels = is_array($labels) ? $labels : [];
    $check(trim((string)($labels['manufacturing.production_plan_access_denied'] ?? '')) !== '',
        $locale . ' locale defines the production plan access-denied message');
}

echo sprintf("ProductionPlans record admission: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
