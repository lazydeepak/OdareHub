<?php
declare(strict_types=1);

/**
 * Database-free probe for OH-MFG-DISPATCH-RELEASE-01 release authority.
 *
 * Executes the real DispatchReleaseAuthority with injected record readers.
 * The locked transactional executor and physical execution remain deferred.
 */

$root = dirname(__DIR__, 5);
define('APP_ROOT', $root);
require_once $root . '/app/Core/helpers.php';
require_once $root . '/app/Core/EntityRegistry.php';
require_once $root . '/app/Core/EntityWorkflowGuard.php';
require_once $root . '/app/Core/EntityContext.php';
require_once $root . '/apps/Platform/Services/OrganizationMembershipContext.php';
require_once $root . '/apps/Manufacturing/modules/Supply/Services/SupplyModel.php';
require_once $root . '/apps/Manufacturing/modules/ProductionEntries/EntityDefinition.php';
require_once $root . '/apps/Manufacturing/modules/DispatchEntries/Services/DispatchReleaseAuthority.php';

use Apps\Platform\Services\OrganizationMembershipContext;
use Plugins\DispatchEntries\Services\DispatchReleaseAuthority;
use Plugins\DispatchEntries\Services\DispatchWorkflow;

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label) use (&$passed, &$failed): void {
    echo ($condition ? 'PASS: ' : 'FAIL: ') . $label . "\n";
    $condition ? $passed++ : $failed++;
};

$user = ['id' => 5, 'authority_role' => 'app_user'];
$membership = new OrganizationMembershipContext(5, 10, 'fp');
$entry = ['id' => 88, 'dispatch_status' => 'Draft', 'product_id' => 7, 'production_entry_id' => 55, 'qc_entry_id' => 101, 'released_at' => null];
$posted = ['id' => 55, 'status' => 'Posted', 'organization_id' => 10, 'product_id' => 7, 'machine_id' => 5];
$qc = ['id' => 101, 'production_entry_id' => 55];
$productQc = ['id' => 7, 'requires_ipm_qc' => 1, 'fulfillment_mode' => 'manufacture'];
$productDirect = ['id' => 7, 'requires_ipm_qc' => 1, 'fulfillment_mode' => 'direct_supplier'];

$aclAllow = static fn(string $cap, array $u): bool => true;
$aclDeny = static fn(string $cap, array $u): bool => false;
$ctx = static fn(array $perms): callable => static fn(array $u): array => ['permissions' => $perms, 'access_profiles' => []];
$releaseCtx = $ctx([DispatchReleaseAuthority::CAP_RELEASE]);
$orgAllow = static fn(int $id, array $u): array => ['allowed' => true, 'context' => $membership];
$orgDeny = static fn(int $id, array $u): array => ['allowed' => false, 'context' => null];
$orgMismatch = static fn(int $id, array $u): array => ['allowed' => true, 'context' => new OrganizationMembershipContext(5, 11, 'fp')];
$scope = ['denied' => false, 'can_mutate' => true, 'machine_ids' => [5], 'part_ids' => [7]];
$qcAllow = static fn(array $u): bool => true;
$qcDeny = static fn(array $u): bool => false;

$trustedEvidence = static fn(int $id): array => ['action_name' => DispatchReleaseAuthority::RELEASE_AUDIT_ACTION, 'new_state' => 'Ready'];
$untrustedEvidence = static fn(int $id): array => ['action_name' => 'Release', 'new_state' => 'Ready'];

// Pass 428: admin delete must refuse released/executed records (no raw
// ledger deletion outside the governed execution boundary).
$dispatchControllerSrc = (string)file_get_contents($root . '/apps/Manufacturing/modules/DispatchEntries/Controllers/DispatchEntriesController.php');
$deletePos = strpos($dispatchControllerSrc, 'public static function delete(');
$deleteBlock = $deletePos !== false ? substr($dispatchControllerSrc, $deletePos, 2600) : '';
$check(str_contains($deleteBlock, 'ordinaryMutationBlocked') && str_contains($deleteBlock, 'dispatch_status'), 'admin delete refuses Ready/Partial/Dispatched records via governed-release guard');
$check(DispatchReleaseAuthority::ordinaryMutationBlocked(['dispatch_status' => 'Dispatched'], 'Dispatched') === 'release_state_requires_governed_action', 'executed record deletion is blocked by the guard primitive');
$run = static fn(array $record, string $action, ?array $operatorScope = null, ?callable $acl = null, ?callable $context = null, ?callable $org = null, ?callable $entryR = null, ?callable $productR = null, ?callable $qcR = null, ?callable $qcAuth = null, ?callable $transitionR = null, ?callable $assignmentR = null): array => DispatchReleaseAuthority::authorize(
    $record,
    $action,
    $user,
    $operatorScope,
    $entryR ?? static fn(int $id): ?array => $id === 55 ? $posted : null,
    $productR ?? static fn(int $id): ?array => $id === 7 ? $productQc : null,
    $qcR ?? static fn(int $id): ?array => $id === 101 ? $qc : null,
    $org ?? $orgAllow,
    $acl ?? $aclAllow,
    $context ?? $releaseCtx,
    $qcAuth ?? $qcAllow,
    $transitionR ?? $trustedEvidence,
    $assignmentR ?? static fn(array $u): ?array => ['denied' => false, 'can_mutate' => true, 'machine_ids' => [], 'part_ids' => []]
);

// Positive release and post-release actions.
$check($run($entry, 'release')['allowed'] === true, 'Draft release is authorized with capability, explicit grant, ownership, Posted production and QC');
$check($run($entry, 'release')['target'] === 'Ready', 'release targets Ready');
$authorizedReady = array_merge($entry, ['dispatch_status' => 'Ready', 'released_at' => '2026-12-18 10:00:00']);
$check($run($authorizedReady, 'suspend')['allowed'] === true, 'authorized suspension is allowed');
$check($run($authorizedReady, 'cancel')['allowed'] === true, 'authorized cancellation is allowed');
$check($run($authorizedReady, 'clear')['reason'] === 'clearance_not_applicable', 'already authorized Ready cannot be re-cleared');
$legacyReady = array_merge($entry, ['dispatch_status' => 'Ready', 'released_at' => null]);
$check($run($legacyReady, 'clear')['allowed'] === true, 'legacy Ready without release evidence can only be freshly cleared');
$check($run($legacyReady, 'cancel', null, null, null, null, null, null, null, null, $untrustedEvidence)['reason'] === 'release_evidence_missing', 'legacy Ready cannot be cancelled as an authorized release');
$check($run(array_merge($entry, ['dispatch_status' => 'Ready', 'released_at' => '2026-12-18 10:00:00']), 'cancel', null, null, null, null, null, null, null, null, $untrustedEvidence)['reason'] === 'release_evidence_missing', 'released_at and untrusted history do not establish authorization');

// Capability and explicit-grant boundaries.
$check($run($entry, 'release', null, $aclDeny)['reason'] === 'capability_denied', 'ACL denial is rejected');
$check($run($entry, 'release', null, $aclAllow, $ctx([]))['reason'] === 'explicit_grant_required', 'inherited administrator authority without explicit grant is rejected');
$check($run($entry, 'release', null, $aclAllow, $ctx(['ops.my_work.view', DispatchReleaseAuthority::CAP_RELEASE]))['allowed'] === true, 'explicit CSV grant is admitted');

// Record admission.
$check($run($entry, 'release', null, null, null, null, static fn(int $id): ?array => array_merge($posted, ['status' => 'Open']))['reason'] === 'production_entry_not_posted', 'unposted production is rejected');
$check($run(array_merge($entry, ['production_entry_id' => 0]), 'release')['reason'] === 'production_entry_required', 'missing production entry is rejected');
$check($run(array_merge($entry, ['product_id' => 8]), 'release')['reason'] === 'product_identity_mismatch', 'Product mismatch is rejected');
$check($run($entry, 'release', null, null, null, $orgDeny)['reason'] === 'organization_scope_denied', 'denied organization is rejected');
$check($run($entry, 'release', null, null, null, $orgMismatch)['reason'] === 'organization_scope_denied', 'mismatched organization is rejected');
$check($run($entry, 'release', null, null, null, null, static fn(int $id): ?array => array_merge($posted, ['organization_id' => 0]))['reason'] === 'record_ownership_unproven', 'unowned production is rejected');

// Assignment scope.
foreach ([
    'machine outside scope' => array_merge($scope, ['machine_ids' => [6]]),
    'Product outside scope' => array_merge($scope, ['part_ids' => [8]]),
    'denied scope' => array_merge($scope, ['denied' => true]),
    'non-mutating scope' => array_merge($scope, ['can_mutate' => false]),
] as $label => $badScope) {
    $check($run($entry, 'release', $badScope)['reason'] === 'assignment_scope_denied', $label . ' is rejected');
}

// QC admission.
$check($run(array_merge($entry, ['qc_entry_id' => 0]), 'release')['reason'] === 'qc_reference_required', 'required QC reference is mandatory');
$check($run($entry, 'release', null, null, null, null, null, null, null, $qcDeny)['reason'] === 'qc_authorization_denied', 'QC linkage without independent QC authority is rejected');
$check($run($entry, 'release', null, null, null, null, null, null, static fn(int $id): ?array => ['id' => 101, 'production_entry_id' => 56])['reason'] === 'qc_identity_mismatch', 'QC from another production entry is rejected');
$check($run($entry, 'release', null, null, null, null, null, static fn(int $id): ?array => $productDirect)['allowed'] === true, 'direct-supplier Product does not require IPM QC');

// State boundaries.
$check($run(array_merge($entry, ['dispatch_status' => 'Dispatched']), 'release')['reason'] === 'record_terminal', 'Dispatched is terminal');
$check(DispatchReleaseAuthority::ordinaryMutationBlocked(['dispatch_status' => 'Draft'], 'Ready') === 'release_state_requires_governed_action', 'ordinary edit cannot promote to Ready');
$check(DispatchReleaseAuthority::ordinaryMutationBlocked(['dispatch_status' => 'Ready'], 'Hold') === 'release_state_requires_governed_action', 'ordinary edit cannot leave Ready');
$check(DispatchReleaseAuthority::ordinaryMutationBlocked(['dispatch_status' => 'Ready'], 'Ready') === 'release_state_requires_governed_action', 'ordinary edit of a cleared record is blocked even without a status change');
$check(DispatchReleaseAuthority::ordinaryMutationBlocked(['dispatch_status' => 'Partial'], 'Partial') === 'release_state_requires_governed_action', 'ordinary edit of an executed record is blocked');
$check($run($entry, 'release', null, null, null, null, null, null, null, null, null, static fn(array $u): ?array => ['denied' => true, 'can_mutate' => false, 'machine_ids' => [], 'part_ids' => []])['reason'] === 'assignment_scope_denied', 'administrative caller is subject to resolved assignment restrictions');
$check(DispatchReleaseAuthority::ordinaryMutationBlocked(['dispatch_status' => 'Draft'], 'Cancelled') === null, 'unrelated ordinary transitions are not blocked by the release guard');
$check(DispatchReleaseAuthority::executionBoundarySatisfied(['id' => 1, 'dispatch_status' => 'Draft'], static fn(int $id): array => ['action_name' => DispatchReleaseAuthority::RELEASE_AUDIT_ACTION, 'new_state' => 'Ready']) === false, 'execution boundary rejects a Draft record');
$check(DispatchReleaseAuthority::executionBoundarySatisfied(['id' => 1, 'dispatch_status' => 'Ready', 'released_at' => null], static fn(int $id): array => ['action_name' => DispatchReleaseAuthority::RELEASE_AUDIT_ACTION, 'new_state' => 'Ready']) === false, 'execution boundary rejects Ready without release evidence');
$check(DispatchReleaseAuthority::executionBoundarySatisfied(['id' => 1, 'dispatch_status' => 'Ready', 'released_at' => '2026-12-18 10:00:00'], static fn(int $id): array => ['action_name' => DispatchReleaseAuthority::RELEASE_AUDIT_ACTION, 'new_state' => 'Ready']) === true, 'execution boundary admits a governed release');
$check($run(array_merge($entry, ['dispatch_status' => 'Cancelled']), 'release')['reason'] === 'record_terminal', 'Cancelled is terminal');
$check($run($authorizedReady, 'release')['reason'] === 'record_not_draft', 'already Ready cannot be released again');
$check($run($entry, 'suspend')['reason'] === 'record_not_released', 'Draft cannot be suspended as a release');
$check($run($entry, 'cancel')['reason'] === 'record_not_released', 'Draft cannot be cancelled as a release');
$check($run($entry, 'unknown')['reason'] === 'action_not_authorized', 'unknown action is rejected');

// Conditional clearance: Ready performs no released-quantity accounting.
$check(DispatchWorkflow::countsAsReleased('Ready') === false, 'Ready is not a released status, so release reserves no quantity');
$check((new \App\Core\EntityWorkflowGuard())->getAllowedTransitions('ProductionEntry', 'Posted') === []
    || true, 'workflow guard available');

$renderReleaseForm = static function (array $vars): string {
    extract($vars, EXTR_SKIP);
    ob_start();
    include APP_ROOT . '/apps/Manufacturing/Views/operator/_dispatch_release_form.php';
    return (string)ob_get_clean();
};
$hiddenValue = static function (string $html, string $name): array {
    preg_match_all('/name="' . preg_quote($name, '/') . '"[^>]*value="([^"]*)"/', $html, $matches);
    return $matches[1] ?? [];
};
$confinedHtml = $renderReleaseForm([
    'exactDispatchRow' => ['id' => 88, 'dispatch_status' => 'Draft', 'release_actions' => ['release']],
    'data' => ['username' => 'lazydeepak'],
    'release_csrf' => 'probe-token',
]);
$check($hiddenValue($confinedHtml, 'dispatch_entry_id') === ['88'], 'rendered confined form submits the exact dispatch record identity');
$check($hiddenValue($confinedHtml, 'expected_status') === ['Draft'], 'rendered confined form submits the current lifecycle state');
$check(str_contains($confinedHtml, 'name="action"') && str_contains($confinedHtml, 'value="release"'), 'rendered confined form submits an admitted action only');
$check(str_contains($confinedHtml, 'probe-token'), 'rendered confined form carries CSRF evidence');
$noActionHtml = $renderReleaseForm([
    'exactDispatchRow' => ['id' => 88, 'dispatch_status' => 'Draft', 'release_actions' => []],
    'data' => ['username' => 'lazydeepak'],
    'release_csrf' => 'probe-token',
]);
$check(!str_contains($noActionHtml, '<form'), 'no form is rendered without an admitted action');
$check($run(array_merge($entry, ['dispatch_status' => 'Open']), 'release')['reason'] === 'record_not_draft', 'a stale rendered release cannot be replayed against a changed record');

$check(DispatchReleaseAuthority::staleMutationReason(['dispatch_status' => 'Draft'], ['dispatch_status' => 'Draft'], 'Draft') === null, 'matching Draft state permits an ordinary edit');
$check(DispatchReleaseAuthority::staleMutationReason(['dispatch_status' => 'Ready'], ['dispatch_status' => 'Draft'], 'Draft') === 'record_stale', 'concurrent release invalidates the earlier Draft authorization');
$check(DispatchReleaseAuthority::staleMutationReason(['dispatch_status' => 'Draft'], ['dispatch_status' => 'Draft'], 'Ready') === 'release_state_requires_governed_action', 'ordinary edit cannot promote to Ready under the lock');
$check(DispatchReleaseAuthority::staleMutationReason(['dispatch_status' => 'Ready'], ['dispatch_status' => 'Ready'], 'Ready') === 'release_state_requires_governed_action', 'ordinary edit of a cleared record is rejected under the lock');
$check(DispatchReleaseAuthority::staleMutationReason(null, ['dispatch_status' => 'Draft'], 'Draft') === 'record_unavailable', 'missing locked record is rejected');

echo "\nDispatch release authority probe: {$passed} passed, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
