<?php
declare(strict_types=1);

/**
 * Database-free probe for OH-MFG-DISPATCH-PREP-DRAFT-01.
 *
 * Exercises the real DispatchPreparationService admission decisions with
 * injected record readers and context resolvers. Database-backed creation,
 * locking and rollback remain deferred to authorized qualification.
 */

$root = dirname(__DIR__, 3);
define('APP_ROOT', $root);
require_once $root . '/app/Core/helpers.php';
require_once $root . '/apps/Platform/Services/OrganizationMembershipContext.php';
require_once $root . '/apps/Manufacturing/modules/DispatchEntries/Services/DispatchPreparationService.php';

use Apps\Platform\Services\OrganizationMembershipContext;
use Plugins\DispatchEntries\Services\DispatchPreparationService;

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label) use (&$passed, &$failed): void {
    echo ($condition ? 'PASS: ' : 'FAIL: ') . $label . "\n";
    $condition ? $passed++ : $failed++;
};

$actor = ['id' => 5, 'authority_role' => 'app_user'];
$entry = ['id' => 55, 'status' => 'Draft', 'organization_id' => 10, 'product_id' => 7, 'machine_id' => 5, 'production_plan_id' => 33, 'linked_plan_organization_id' => 10];
$entryReader = static fn(int $id): ?array => $id === 55 ? $entry : null;
$qcReader = static fn(int $id): ?array => match ($id) {
    101 => ['id' => 101, 'production_entry_id' => 55],
    102 => ['id' => 102, 'production_entry_id' => 56],
    default => null,
};
$orgAllow = static fn(int $id, array $user): array => ['allowed' => true, 'context' => new OrganizationMembershipContext(5, $id, 'fp')];
$orgDeny = static fn(int $id, array $user): array => ['allowed' => false, 'context' => null];
$aclAllow = static fn(string $capability, array $user): bool => true;
$aclDeny = static fn(string $capability, array $user): bool => false;
$ctxWith = static fn(array $permissions): callable => static fn(array $user): array => ['permissions' => $permissions, 'access_profiles' => []];
$scope = ['denied' => false, 'can_mutate' => true, 'machine_ids' => [5], 'part_ids' => [7]];

$qcAllow = static fn(array $user): bool => true;
$qcDeny = static fn(array $user): bool => false;
$run = static fn(array $input, ?array $operatorScope = null, ?callable $acl = null, ?callable $ctx = null, ?callable $org = null, ?callable $entryR = null, ?callable $qcR = null, ?callable $qcAuth = null, ?callable $scopeResolver = null): array => DispatchPreparationService::admitDraft(
    $input,
    $actor,
    $operatorScope,
    $entryR ?? $entryReader,
    $qcR ?? $qcReader,
    $org ?? $orgAllow,
    $acl ?? $aclAllow,
    $ctx ?? $ctxWith([DispatchPreparationService::CAP_DRAFT]),
    $qcAuth ?? $qcAllow,
    $scopeResolver ?? static fn(array $u): ?array => ['denied' => false, 'can_mutate' => true, 'machine_ids' => [], 'part_ids' => []]
);

$validInput = ['production_entry_id' => '55', 'dispatch_date' => '2026-12-17', 'dispatchable_qty' => 120];

// Identity and ownership.
$check($run([])['reason'] === 'production_entry_required', 'missing production entry is rejected');
$check($run(['production_entry_id' => 'abc'])['reason'] === 'production_entry_required', 'malformed production entry is rejected');
$check($run(['production_entry_id' => 56])['reason'] === 'production_entry_unavailable', 'unavailable production entry is rejected');
$check($run(['production_entry_id' => 55], null, null, null, null, static fn(int $id): ?array => array_merge($entry, ['status' => 'Cancelled']))['reason'] === 'production_entry_cancelled', 'cancelled production entry is rejected');
$check($run(['production_entry_id' => 55], null, null, null, null, static fn(int $id): ?array => array_merge($entry, ['organization_id' => 0]))['reason'] === 'record_ownership_unproven', 'unowned production entry is rejected');
$check($run(['production_entry_id' => 55], null, null, null, $orgDeny)['reason'] === 'organization_scope_denied', 'denied organization scope is rejected');
$check($run(['production_entry_id' => 55], null, null, null, null, static fn(int $id): ?array => array_merge($entry, ['linked_plan_organization_id' => 11]))['reason'] === 'linked_plan_organization_mismatch', 'linked plan organization mismatch is rejected');
$check($run(['production_entry_id' => 55], null, null, null, null, static fn(int $id): ?array => array_merge($entry, ['product_id' => 0]))['reason'] === 'product_identity_unproven', 'missing entry Product is rejected');

// Product identity: entry is authoritative, request cannot substitute.
$admitted = $run($validInput);
$check($admitted['allowed'] === true && $admitted['product_id'] === 7, 'admitted preparation derives Product from the exact entry');
$check($run(array_merge($validInput, ['product_id' => '7abc']))['reason'] === 'product_identity_invalid', 'malformed submitted Product is rejected');
$check($run(array_merge($validInput, ['product_id' => 8]))['reason'] === 'product_identity_mismatch', 'contradictory submitted Product is rejected');
$check($run(array_merge($validInput, ['product_id' => '7']))['allowed'] === true, 'matching submitted Product is admitted');

// Capability and explicit grant.
$check($run($validInput, null, $aclDeny)['reason'] === 'capability_denied', 'missing ACL approval is rejected');
$check($run($validInput, null, $aclAllow, $ctxWith([]))['reason'] === 'explicit_grant_required', 'ACL approval without explicit grant (inherited admin) is rejected');
$check($run($validInput, null, $aclAllow, static fn(array $u): array => ['permissions' => 'ops.my_work.view, ' . DispatchPreparationService::CAP_DRAFT, 'access_profiles' => []])['allowed'] === true, 'explicit CSV grant is admitted');

// Assignment scope.
foreach ([
    'machine outside scope' => array_merge($scope, ['machine_ids' => [6]]),
    'Product outside scope' => array_merge($scope, ['part_ids' => [8]]),
    'denied scope' => array_merge($scope, ['denied' => true]),
    'non-mutating scope' => array_merge($scope, ['can_mutate' => false]),
] as $label => $badScope) {
    $check($run($validInput, $badScope)['reason'] === 'assignment_scope_denied', $label . ' is rejected');
}
$check($run($validInput, $scope)['allowed'] === true, 'matching assignment scope is admitted');

// Pre-posting preparation.
$check($run($validInput, null, null, null, null, static fn(int $id): ?array => array_merge($entry, ['status' => 'Open']))['allowed'] === true, 'pre-posting (Open) entry is admitted for Draft preparation');
$check($run($validInput, null, null, null, null, static fn(int $id): ?array => array_merge($entry, ['status' => 'Posted']))['allowed'] === true, 'Posted entry identity is also admitted for Draft preparation');

// Optional references.
$check($run(array_merge($validInput, ['qc_entry_id' => '101']))['qc_entry_id'] === 101, 'QC entry linked to the exact production entry is admitted with QC authority');
$check($run(array_merge($validInput, ['qc_entry_id' => '101']), null, null, null, null, null, null, $qcDeny)['reason'] === 'qc_authorization_denied', 'exact QC linkage without independent QC authority is rejected');
$check($run(array_merge($validInput, ['qc_entry_id' => '102']))['reason'] === 'qc_identity_mismatch', 'QC entry from another production entry is rejected');
$check($run(array_merge($validInput, ['qc_entry_id' => '999']))['reason'] === 'qc_identity_mismatch', 'missing QC entry is rejected');
$check($run(array_merge($validInput, ['daily_order_id' => '44']))['reason'] === 'daily_order_authority_unavailable', 'DailyOrder reference is denied without an approved record authority');

// Update identity is preserved explicitly.
$check($run(array_merge($validInput, ['dispatch_entry_id' => '88']))['dispatch_entry_id'] === 88, 'explicit dispatch record identity is preserved for editing');
$check($run(array_merge($validInput, ['dispatch_entry_id' => 'abc']))['reason'] === 'dispatch_entry_identity_invalid', 'malformed dispatch record identity is rejected rather than treated as creation');

// Wiring and bypass closure (source evidence).
$view = (string)file_get_contents($root . '/apps/Manufacturing/Views/dispatch_ops/preparation.php');
$check(str_contains((string)file_get_contents($root . '/apps/Manufacturing/Views/dispatch_ops/_preparation_form.php'), 'production_entry_id'), 'preparation form submits an explicit production entry');
$ops = (string)file_get_contents($root . '/apps/Manufacturing/Services/DispatchOpsService.php');
$save = strpos($ops, 'public static function savePreparation');
$saveEnd = $save === false ? false : strpos($ops, 'public static function dispatchWorkflowHints', $save);
$saveSegment = ($save === false || $saveEnd === false) ? '' : substr($ops, $save, $saveEnd - $save);
$check(str_contains($saveSegment, 'DispatchPreparationService::prepareDraft'), 'administrative preparation delegates to the owner service');
$check(!str_contains($saveSegment, 'INSERT INTO dispatch_entries') && !str_contains($saveSegment, 'UPDATE dispatch_entries'), 'administrative preparation retains no parallel dispatch write');
$shellRoutes = (string)file_get_contents($root . '/apps/Shell/routes.php');
$shellRoute = strpos($shellRoutes, "\$router->post('/u/dispatch/create'");
$shellEnd = $shellRoute === false ? false : strpos($shellRoutes, '$router->', $shellRoute + 10);
$shellSegment = $shellRoute === false ? '' : substr($shellRoutes, $shellRoute, $shellEnd === false ? null : $shellEnd - $shellRoute);
$check(!str_contains($shellSegment, 'INSERT INTO dispatch_entries'), 'confined Shell create retains no direct dispatch write');
$manifest = (string)file_get_contents($root . '/apps/Manufacturing/manifest.json');
$check(str_contains($manifest, DispatchPreparationService::CAP_DRAFT), 'Draft preparation capability is declared in the Manufacturing manifest');
$serviceSource = (string)file_get_contents($root . '/apps/Manufacturing/modules/DispatchEntries/Services/DispatchPreparationService.php');
$check(str_contains($serviceSource, 'FOR UPDATE'), 'entry ownership is revalidated on a locked row');
$check(!str_contains($serviceSource, 'syncLedgerState') && !str_contains($serviceSource, 'validateRelease'), 'owner Draft service invokes no release validation or ledger sync');
$check(str_contains($ops, 'log_warning'), 'preparation-log failure cannot be reported as a failed Draft save');
$check(!str_contains($ops, 'if ($dailyOrderId <= 0 && !empty($orders))'), 'preparation form no longer auto-selects the latest order');
$check(!str_contains($ops, "\$selectedOrder['outstanding_qty']"), 'preparation form no longer derives quantities from outstanding demand');
$hooksSource = (string)file_get_contents($root . '/apps/Manufacturing/modules/DispatchEntries/DispatchEntryHooks.php');
$check(preg_match('/ledger|release|allocation|stock/i', $hooksSource) !== 1, 'DispatchEntry hooks contain no release, allocation, ledger or stock effect');
$check(str_contains($serviceSource, 'WorkflowPolicy::isLocked'), 'locked update revalidates governance locking');
$check(str_contains($ops, 'assignmentMachineIds') && str_contains($ops, 'assignmentPartIds'), 'preparation preselection applies assignment machine/part scope');
$check(str_contains((string)file_get_contents($root . '/apps/Manufacturing/Services/ProductionOperationService.php'), "\$entryRow['can_prepare_dispatch_draft']"), 'dispatch Draft action is annotated per admitted record');
$check(str_contains((string)file_get_contents($root . '/apps/Manufacturing/Views/operator/production.php'), "empty(\$prepEntry['can_prepare_dispatch_draft'])"), 'rendered action requires per-record admission');
$check(str_contains((string)file_get_contents($root . '/apps/Manufacturing/modules/DispatchEntries/Controllers/DispatchEntriesController.php'), 'preparation-owned'), 'lifecycle transition preserves preparation-owned fields');
$check(str_contains($ops, 'log_warning') && str_contains($ops, 'catch (\\Throwable)'), 'secondary preparation-log failure is reported after commit without denying the mutation');

// Atomicity: schema readiness is established before any Draft transaction.
$auditSource = (string)file_get_contents($root . '/app/Core/AuditLogService.php');
$check(str_contains($auditSource, 'if (self::$schemaEnsured)') && str_contains($auditSource, 'self::$schemaEnsured = true;'), 'audit schema readiness short-circuits after first use');
$dispatchWorkflowSource = (string)file_get_contents($root . '/apps/Manufacturing/modules/DispatchEntries/Services/DispatchWorkflow.php');
$check(str_contains($dispatchWorkflowSource, 'if (self::$schemaEnsured)') && str_contains($dispatchWorkflowSource, 'self::$schemaEnsured = true;'), 'dispatch workflow schema readiness short-circuits after first use');
$check(strpos($serviceSource, 'DispatchWorkflow::ensureSchema();') < strpos($serviceSource, 'begin_transaction()'), 'owner service establishes schema readiness before opening its transaction');
$check(strpos($ops, 'ensureSchema()') < strpos($ops, 'DispatchPreparationService::prepareDraft('), 'administrative preparation establishes readiness before delegation');
$adminControllerSource = (string)file_get_contents($root . '/apps/Manufacturing/modules/DispatchEntries/Controllers/DispatchEntriesController.php');
$check(strpos($adminControllerSource, 'ensureSchema()') < strpos($adminControllerSource, 'DispatchPreparationService::prepareDraft('), 'administrative Draft callers establish readiness before delegation');
$shellStart = strpos($shellRoutes, "\$router->post('/u/dispatch/create'");
$shellEnd = $shellStart === false ? false : strpos($shellRoutes, '$router->', $shellStart + 10);
$shellCreateSegment = $shellStart === false ? '' : substr($shellRoutes, $shellStart, $shellEnd === false ? null : $shellEnd - $shellStart);
$check(str_contains($shellCreateSegment, 'DispatchPreparationService::prepareDraft('), 'confined route delegates to the owner service');
$check(!str_contains($shellCreateSegment, 'begin_transaction'), 'confined first-use path opens no transaction before readiness');

// Lifecycle identity preservation and pure-transition route.
$check(str_contains($adminControllerSource, "'dispatch_type',") && str_contains($adminControllerSource, "'production_entry_id',"), 'lifecycle edits cover every preparation-owned field including dispatch type');
$check(str_contains($adminControllerSource, 'unset($updateData[$preparationField])'), 'lifecycle edits never write preparation fields from the unlocked snapshot');
$check(str_contains($adminControllerSource, '$preservePreparationFields')
    && str_contains($adminControllerSource, "\$requestedStatus !== DispatchWorkflow::STATUS_DRAFT"), 'preservation applies only to Draft-to-other transitions');
$moduleRoutes = (string)file_get_contents($root . '/apps/Manufacturing/modules/DispatchEntries/routes.php');
$transitionRoute = strpos($moduleRoutes, "/dispatch-entries/transition");
$check($transitionRoute !== false, 'pure lifecycle actions remain on the separately governed transition route');

// ── R. Postpublication correction evidence ──
$check($run($validInput, null, null, null, null, null, null, null, static fn(array $u): ?array => array_merge($scope, ['machine_ids' => [6]]))['reason'] === 'assignment_scope_denied', 'administrative caller resolves assignment machine restrictions');
$check($run($validInput, null, null, null, null, null, null, null, static fn(array $u): ?array => $scope)['allowed'] === true, 'administrative caller with matching assignment is admitted');
$check($run(array_merge($validInput, ['dispatch_entry_id' => '007']))['reason'] === 'dispatch_entry_identity_invalid', 'non-canonical dispatch identity is rejected');
$check($run(array_merge($validInput, ['qc_entry_id' => 'abc']))['reason'] === 'qc_identity_invalid', 'malformed QC identity is rejected');
$check($run(array_merge($validInput, ['product_id' => '7abc']))['reason'] === 'product_identity_invalid', 'malformed Product identity is rejected in admission');
$preparationServiceSource = (string)file_get_contents($root . '/apps/Manufacturing/modules/DispatchEntries/Services/DispatchPreparationService.php');
$performedAtNeedle = "'performed_at' => date('Y-m-d H:i:s')";
$check(str_contains($preparationServiceSource, $performedAtNeedle), 'transition payload includes the required performed_at');
$opsSource = (string)file_get_contents($root . '/apps/Manufacturing/Services/DispatchOpsService.php');
$check(!str_contains($opsSource, 'selectedOrder'), 'administrative preparation no longer depends on a DailyOrder selection');
$check(!str_contains($opsSource, 'ordersForPreparation'), 'order retrieval is removed from preparation');
$preparationView = (string)file_get_contents($root . '/apps/Manufacturing/Views/dispatch_ops/preparation.php');
$check(!str_contains($preparationView, 'selectedOrder') && !str_contains($preparationView, 'customer_name'), 'preparation view exposes no order or customer dependency');
$check(str_contains($opsSource, 'pe.machine_id'), 'entry selector projection includes machine identity');
$check(str_contains($opsSource, "\$products = \$authorizedProductIds === []"), 'empty admitted entry set yields no Products');

// ── S. Assignment scope boundary ──
$check((DispatchPreparationService::normalizeAssignmentScope(null)['denied'] ?? false) === true, 'missing assignment context is denied');
$check((DispatchPreparationService::normalizeAssignmentScope(['scope' => []])['denied'] ?? false) === true, 'partial scope without machine/Product arrays is denied');
$check((DispatchPreparationService::normalizeAssignmentScope(['scope' => ['machine_ids' => []]])['denied'] ?? false) === true, 'partial scope with one array is denied');
$check((DispatchPreparationService::normalizeAssignmentScope(['scope' => 'broken'])['denied'] ?? false) === true, 'non-array scope fails closed');
$unrestrictedScope = DispatchPreparationService::normalizeAssignmentScope(['scope' => ['machine_ids' => [], 'part_ids' => []]]);
$check($unrestrictedScope['denied'] === false && $unrestrictedScope['can_mutate'] === true && $unrestrictedScope['machine_ids'] === [] && $unrestrictedScope['part_ids'] === [], 'explicitly resolved unrestricted scope is admitted');
$normalizedScope = DispatchPreparationService::normalizeAssignmentScope(['scope' => ['machine_ids' => ['5'], 'part_ids' => [7]]]);
$check($normalizedScope['machine_ids'] === [5] && $normalizedScope['part_ids'] === [7] && $normalizedScope['denied'] === false, 'restricted scope is normalized');
$check((DispatchPreparationService::normalizeAssignmentScope(['scope' => ['machine_ids' => [-1], 'part_ids' => []]])['denied'] ?? false) === true, 'denied scope marker fails closed');
$check((DispatchPreparationService::normalizeAssignmentScope(['scope' => ['machine_ids' => ['abc'], 'part_ids' => []]])['denied'] ?? false) === true, 'malformed scope evidence fails closed');
$check((DispatchPreparationService::normalizeAssignmentScope(['scope' => ['machine_ids' => [], 'part_ids' => [0]]])['denied'] ?? false) === true, 'non-positive scope identity fails closed');
$check(DispatchPreparationService::normalizeAssignmentScope(['scope' => ['machine_ids' => [], 'part_ids' => []], 'access_profiles' => ['read_only']])['can_mutate'] === false, 'non-mutating actor keeps its restriction');
$check($run($validInput, null, null, null, null, null, null, null, static fn(array $u): ?array => null)['reason'] === 'assignment_context_unavailable', 'unavailable assignment context is rejected');
$check($run($validInput, null, null, null, null, null, null, null, static fn(array $u): ?array => ['denied' => false, 'can_mutate' => true, 'machine_ids' => [], 'part_ids' => []])['allowed'] === true, 'explicit unrestricted scope admits an organization-owned actor');
$check($run($validInput, null, null, null, null, null, null, null, static fn(array $u): ?array => ['denied' => false, 'can_mutate' => false, 'machine_ids' => [], 'part_ids' => []])['reason'] === 'assignment_scope_denied', 'non-mutating actor is denied');
$check($run($validInput, null, null, null, null, null, null, null, static fn(array $u): ?array => ['denied' => false, 'can_mutate' => true, 'machine_ids' => [5], 'part_ids' => [7]])['allowed'] === true, 'matching restricted assignment is admitted');
$check($run($validInput, null, null, null, null, null, null, null, static fn(array $u): ?array => ['denied' => false, 'can_mutate' => true, 'machine_ids' => [6], 'part_ids' => [7]])['reason'] === 'assignment_scope_denied', 'restricted scope containment is enforced');
$check(!str_contains($preparationServiceSource, 'operatorAssignmentScope'), 'owner boundary does not require production-module authority');

// ── T. Rendered preparation form payloads ──
require_once APP_ROOT . '/apps/Manufacturing/Services/DispatchOpsService.php';
$renderPreparationForm = static function (array $vars): string {
    extract($vars, EXTR_SKIP);
    ob_start();
    include APP_ROOT . '/apps/Manufacturing/Views/dispatch_ops/_preparation_form.php';
    return (string)ob_get_clean();
};
$hiddenValues = static function (string $html, string $name): array {
    preg_match_all('/name="' . preg_quote($name, '/') . '"[^>]*value="([^"]*)"/', $html, $matches);
    return $matches[1] ?? [];
};
$preparationEntries = [['id' => 55, 'production_date' => '2026-12-17', 'status' => 'Open', 'product_id' => 7, 'organization_id' => 10, 'machine_id' => 5]];

$creationHtml = $renderPreparationForm([
    'csrf' => 'probe-token',
    'form' => ['dispatch_entry_id' => 0, 'production_entry_id' => 0, 'dispatch_date' => '2026-12-17', 'dispatchable_qty' => 0],
    'entries' => $preparationEntries,
    'canSave' => true,
]);
$check($hiddenValues($creationHtml, 'dispatch_entry_id') === [], 'new-Draft form submits no dispatch entry identity');
$check(!preg_match('/<option value="[1-9][0-9]*" selected/', $creationHtml), 'new-Draft form preselects no production entry');
$creationPayload = ['production_entry_id' => '55', 'dispatch_date' => '2026-12-17', 'dispatchable_qty' => '120'];
$check($run($creationPayload)['allowed'] === true, 'extracted creation payload is admitted');
$check($run(array_merge($creationPayload, ['dispatch_entry_id' => '0']))['reason'] === 'dispatch_entry_identity_invalid', 'the former hidden zero identity is rejected');

$editHtml = $renderPreparationForm([
    'csrf' => 'probe-token',
    'form' => ['dispatch_entry_id' => 88, 'production_entry_id' => 55, 'dispatch_date' => '2026-12-17', 'dispatchable_qty' => 120],
    'entries' => $preparationEntries,
    'canSave' => true,
]);
$check($hiddenValues($editHtml, 'dispatch_entry_id') === ['88'], 'editing form submits a canonical dispatch entry identity');
$check(str_contains($editHtml, 'value="55" selected'), 'editing form preselects the persisted production entry');
$editPayload = ['production_entry_id' => '55', 'dispatch_entry_id' => ($hiddenValues($editHtml, 'dispatch_entry_id')[0] ?? ''), 'dispatch_date' => '2026-12-17', 'dispatchable_qty' => '120'];
$editAdmission = $run($editPayload);
$check($editAdmission['allowed'] === true && $editAdmission['dispatch_entry_id'] === 88, 'extracted edit payload preserves exact Draft identity');

$check($run($creationPayload, null, null, null, null, null, null, null, static fn(array $u): ?array => ['denied' => true, 'can_mutate' => false, 'machine_ids' => [], 'part_ids' => []])['reason'] === 'assignment_scope_denied', 'denied scope rejects the extracted creation payload');
$check(\Apps\Manufacturing\Services\DispatchOpsService::draftSelectionInvalid(88, null) === true, 'unresolved explicit Draft selection is invalid');
$check(\Apps\Manufacturing\Services\DispatchOpsService::draftSelectionInvalid(88, ['id' => 88]) === false, 'resolved explicit Draft selection is valid');
$check(\Apps\Manufacturing\Services\DispatchOpsService::draftSelectionInvalid(0, null) === false, 'absent selection remains a creation form');
$preparationViewSource = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/Views/dispatch_ops/preparation.php');
$check(str_contains($preparationViewSource, 'draftSelectionInvalid') && str_contains($preparationViewSource, 'selection_invalid'), 'view renders the invalid-selection error instead of a creation form');

$selectValue = static function (string $html, string $name): ?string {
    if (!preg_match('/<select[^>]*name="' . preg_quote($name, '/') . '"[^>]*>(.*?)<\/select>/s', $html, $matches)) {
        return null;
    }
    if (preg_match('/<option value="([^"]*)" selected/', $matches[1], $selected)) {
        return $selected[1];
    }
    return preg_match('/<option value="([^"]*)"/', $matches[1], $first) ? $first[1] : null;
};
$qcAllow = static fn(array $u): bool => true;
$qcDeny = static fn(array $u): bool => false;
$qcFormHtml = $renderPreparationForm([
    'csrf' => 'probe-token',
    'form' => ['dispatch_entry_id' => 88, 'production_entry_id' => 55, 'dispatch_date' => '2026-12-17', 'dispatchable_qty' => 120, 'qc_entry_id' => 101],
    'entries' => $preparationEntries,
    'canSave' => true,
    'can_view_qc' => true,
    'qc_options' => [
        ['id' => 101, 'qc_type' => 'Final', 'status' => 'Approved', 'pass_qty' => '120'],
        ['id' => 102, 'qc_type' => 'Final', 'status' => 'Approved', 'pass_qty' => '80'],
    ],
]);
$check($selectValue($qcFormHtml, 'qc_entry_id') === '101', 'rendered QC selector preserves the existing QC reference by default');
$check($run(array_merge($creationPayload, ['dispatch_entry_id' => '88', 'qc_entry_id' => '101']), null, null, null, null, null, null, $qcAllow)['allowed'] === true, 'rendered QC selection is admitted through the authority boundary');
$check($run(array_merge($creationPayload, ['qc_entry_id' => '102']), null, null, null, null, null, null, $qcAllow)['reason'] === 'qc_identity_mismatch', 'QC from another production entry is rejected');
$check($run(array_merge($creationPayload, ['qc_entry_id' => 'abc']), null, null, null, null, null, null, $qcAllow)['reason'] === 'qc_identity_invalid', 'malformed QC identity is rejected');
$check($run(array_merge($creationPayload, ['qc_entry_id' => '101']), null, null, null, null, null, null, $qcDeny)['reason'] === 'qc_authorization_denied', 'QC selection without independent authority is rejected');
$preservedQcHtml = $renderPreparationForm([
    'csrf' => 'probe-token',
    'form' => ['dispatch_entry_id' => 88, 'production_entry_id' => 55, 'dispatch_date' => '2026-12-17', 'dispatchable_qty' => 120, 'qc_entry_id' => 101],
    'entries' => $preparationEntries,
    'canSave' => true,
    'can_view_qc' => true,
    'qc_options' => [['id' => 102, 'qc_type' => 'Final', 'status' => 'Approved', 'pass_qty' => '80']],
]);
$check($hiddenValues($preservedQcHtml, 'qc_entry_id') === [] && !str_contains($preservedQcHtml, 'value="101"'), 'existing unadmitted QC reference is neither disclosed nor resubmitted');
$noQcHtml = $renderPreparationForm([
    'csrf' => 'probe-token',
    'form' => ['dispatch_entry_id' => 0, 'production_entry_id' => 0, 'dispatch_date' => '2026-12-17', 'dispatchable_qty' => 0],
    'entries' => $preparationEntries,
    'canSave' => true,
    'can_view_qc' => false,
    'qc_options' => [['id' => 101, 'qc_type' => 'Final', 'status' => 'Approved', 'pass_qty' => '120']],
]);
$check(!str_contains($noQcHtml, 'name="qc_entry_id"') && !str_contains($noQcHtml, 'value="101"'), 'QC evidence is not disclosed without QC authority');

echo "\nDispatch preparation Draft probe: {$passed} passed, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
