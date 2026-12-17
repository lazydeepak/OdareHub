<?php
declare(strict_types=1);

/**
 * Database-free probe for OH-MFG-POSTING-AUTHORITY-01.
 *
 * Exercises the real authority helper and the registered workflow guard,
 * with injected ACL / assignment-context / organization-scope resolvers.
 * The locked transactional executor is database-bound and remains covered
 * by its existing lifecycle probe plus source contracts.
 */

$root = dirname(__DIR__, 5);
define('APP_ROOT', $root);
require_once $root . '/app/Core/EntityRegistry.php';
require_once $root . '/app/Core/EntityWorkflowGuard.php';
require_once $root . '/app/Core/EntityContext.php';
require_once $root . '/app/Core/helpers.php';
require_once $root . '/apps/Platform/Services/OrganizationMembershipContext.php';
require_once $root . '/apps/Manufacturing/modules/ProductionEntries/EntityDefinition.php';
require_once $root . '/apps/Manufacturing/modules/ProductionEntries/ProductionEntryPolicies.php';
require_once $root . '/apps/Manufacturing/modules/ProductionEntries/Services/ProductionEntryAuthority.php';

use Apps\Platform\Services\OrganizationMembershipContext;
use Plugins\ProductionEntries\Services\ProductionEntryAuthority;

\Plugins\ProductionEntries\register_production_entry_entity();

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label) use (&$passed, &$failed): void {
    echo ($condition ? 'PASS: ' : 'FAIL: ') . $label . "\n";
    $condition ? $passed++ : $failed++;
};

$user = ['id' => 5, 'authority_role' => 'app_user'];
$membership = new OrganizationMembershipContext(5, 10, 'fp');
$draft = ['id' => 1, 'status' => 'Draft', 'machine_id' => 5, 'product_id' => 7, 'organization_id' => 10];
$open = ['id' => 2, 'status' => 'Open', 'machine_id' => 5, 'product_id' => 7, 'organization_id' => 10];
$posted = ['id' => 3, 'status' => 'Posted', 'machine_id' => 5, 'product_id' => 7, 'organization_id' => 10];

$aclAllow = static fn(string $capability, array $actor): bool => true;
$aclFor = static fn(string $only): callable => static fn(string $capability, array $actor): bool => $capability === $only;
$aclDeny = static fn(string $capability, array $actor): bool => false;
$context = static fn(array $permissions, array $profiles = []): callable => static fn(array $actor): array => ['permissions' => $permissions, 'access_profiles' => $profiles];
$orgAllow = static fn(int $organizationId, array $actor): array => ['allowed' => true, 'context' => $membership];
$orgDeny = static fn(int $organizationId, array $actor): array => ['allowed' => false, 'context' => null];
$orgMismatch = static fn(int $organizationId, array $actor): array => ['allowed' => true, 'context' => new OrganizationMembershipContext(5, 11, 'fp')];
$scope = ['denied' => false, 'can_mutate' => true, 'machine_ids' => [5], 'part_ids' => [7]];
$reviewCtx = $context([ProductionEntryAuthority::CAP_REVIEW]);
$postCtx = $context([ProductionEntryAuthority::CAP_POST]);

// ── Capability mapping ──
$check(ProductionEntryAuthority::capabilityForTransition('Draft', 'Open') === ProductionEntryAuthority::CAP_REVIEW, 'Draft -> Open maps to review');
$check(ProductionEntryAuthority::capabilityForTransition('Draft', 'Cancelled') === ProductionEntryAuthority::CAP_REVIEW, 'Draft -> Cancelled maps to review');
$check(ProductionEntryAuthority::capabilityForTransition('Open', 'Posted') === ProductionEntryAuthority::CAP_POST, 'Open -> Posted maps to post');
$check(ProductionEntryAuthority::capabilityForTransition('Open', 'Cancelled') === ProductionEntryAuthority::CAP_POST, 'Open -> Cancelled maps to post');
$check(ProductionEntryAuthority::capabilityForTransition('Draft', 'Posted') === null, 'Draft -> Posted is not an authorized review/posting path');
$check(ProductionEntryAuthority::capabilityForTransition('Posted', 'Open') === null, 'Posted is terminal for authority purposes');

// ── Explicit grants ──
$check(ProductionEntryAuthority::explicitlyGranted(['permissions' => [ProductionEntryAuthority::CAP_REVIEW]], ProductionEntryAuthority::CAP_REVIEW) === true, 'explicit permission array grants the capability');
$check(ProductionEntryAuthority::explicitlyGranted(['permissions' => 'ops.my_work.view, ' . ProductionEntryAuthority::CAP_POST], ProductionEntryAuthority::CAP_POST) === true, 'explicit CSV permission grants the capability');
$check(ProductionEntryAuthority::explicitlyGranted(['permissions' => []], ProductionEntryAuthority::CAP_REVIEW) === false, 'empty explicit permissions grant nothing');
$check(ProductionEntryAuthority::explicitlyGranted(null, ProductionEntryAuthority::CAP_REVIEW) === false, 'missing assignment context grants nothing');

// ── Authorize: positive ──
$review = ProductionEntryAuthority::authorizeTransition($draft, 'Open', $user, null, $aclAllow, $reviewCtx, $orgAllow);
$check($review['allowed'] === true && $review['capability'] === ProductionEntryAuthority::CAP_REVIEW, 'reviewer opens a Draft entry');
$post = ProductionEntryAuthority::authorizeTransition($open, 'Posted', $user, null, $aclAllow, $postCtx, $orgAllow);
$check($post['allowed'] === true && $post['capability'] === ProductionEntryAuthority::CAP_POST, 'poster posts an Open entry');
$check(ProductionEntryAuthority::authorizeTransition($open, 'Cancelled', $user, null, $aclAllow, $postCtx, $orgAllow)['allowed'] === true, 'poster cancels an Open entry');
$check(ProductionEntryAuthority::authorizeTransition($draft, 'Cancelled', $user, null, $aclAllow, $reviewCtx, $orgAllow)['allowed'] === true, 'reviewer cancels a Draft entry');
$both = $context([ProductionEntryAuthority::CAP_REVIEW, ProductionEntryAuthority::CAP_POST]);
$check(ProductionEntryAuthority::authorizeTransition($draft, 'Open', $user, null, $aclAllow, $both, $orgAllow)['allowed'] === true
    && ProductionEntryAuthority::authorizeTransition($open, 'Posted', $user, null, $aclAllow, $both, $orgAllow)['allowed'] === true, 'one person may hold both capabilities');
$check(ProductionEntryAuthority::authorizeTransition($draft, 'Open', $user, $scope, $aclAllow, $reviewCtx, $orgAllow)['allowed'] === true, 'matching assignment scope is admitted');
$check(ProductionEntryAuthority::authorizeTransition(array_merge($draft, ['organization_id' => 0]), 'Open', $user, null, $aclAllow, $reviewCtx, $orgAllow)['reason'] === 'record_ownership_unproven', 'entry without proven organization ownership is denied despite capability and explicit grant');
$check(ProductionEntryAuthority::authorizeTransition(array_merge($draft, ['organization_id' => 0]), 'Open', $user, $scope, $aclAllow, $reviewCtx, $orgAllow)['reason'] === 'record_ownership_unproven', 'confined path denies unowned entries identically');
foreach (['ambiguous string organization' => 'abc', 'empty organization' => '', 'negative organization' => -5] as $label => $orgValue) {
    $check(ProductionEntryAuthority::authorizeTransition(array_merge($draft, ['organization_id' => $orgValue]), 'Open', $user, null, $aclAllow, $reviewCtx, $orgAllow)['reason'] === 'record_ownership_unproven', $label . ' is unproven ownership and denied');
}
$check(ProductionEntryAuthority::authorizeTransition($draft, 'Open', $user, null, $aclAllow, $reviewCtx, $orgAllow)['allowed'] === true, 'proven organization ownership with capability, explicit grant and ACL is admitted');
$check(ProductionEntryAuthority::authorizeTransition($draft, 'Open', $user, $scope, $aclAllow, $reviewCtx, $orgAllow)['allowed'] === true, 'confined path admits the same proven context with valid assignment scope');
$check(\Plugins\ProductionEntries\ProductionEntryPolicies::canEdit(['status' => 'Posted'], \App\Core\EntityContext::fromUser($user)) === false, 'ordinary editing cannot modify Posted records');
$authoritySource = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionEntries/Services/ProductionEntryAuthority.php');
$check(!str_contains($authoritySource, 'DB::') && !preg_match('/\b(UPDATE|INSERT|DELETE)\b/', $authoritySource), 'authority performs no database or ledger mutation');

// ── Authorize: negative ──
$check(ProductionEntryAuthority::authorizeTransition($draft, 'Open', $user, null, $aclAllow, $context([]), $orgAllow)['reason'] === 'explicit_grant_required', 'automatic/admin-only ACL without explicit grant is denied');
$check(ProductionEntryAuthority::authorizeTransition($draft, 'Open', $user, null, $aclAllow, $reviewCtx, $orgAllow)['allowed'] === true, 'explicit grant with ACL approval is admitted');
$check(ProductionEntryAuthority::authorizeTransition($draft, 'Open', $user, null, $aclDeny, $reviewCtx, $orgAllow)['reason'] === 'capability_denied', 'explicit grant without ACL approval is denied');
$check(ProductionEntryAuthority::authorizeTransition($open, 'Posted', $user, null, $aclFor(ProductionEntryAuthority::CAP_REVIEW), $both, $orgAllow)['reason'] === 'capability_denied', 'review capability cannot post');
$check(ProductionEntryAuthority::authorizeTransition($draft, 'Open', $user, null, $aclAllow, $reviewCtx, $orgDeny)['reason'] === 'organization_scope_denied', 'denied organization scope is rejected');
$check(ProductionEntryAuthority::authorizeTransition($draft, 'Open', $user, null, $aclAllow, $reviewCtx, $orgMismatch)['reason'] === 'organization_scope_denied', 'mismatched organization context is rejected');
foreach ([
    'machine outside assignment scope' => array_merge($scope, ['machine_ids' => [6]]),
    'Product outside assignment scope' => array_merge($scope, ['part_ids' => [8]]),
    'denied assignment scope' => array_merge($scope, ['denied' => true]),
    'non-mutating assignment scope' => array_merge($scope, ['can_mutate' => false]),
] as $label => $badScope) {
    $check(ProductionEntryAuthority::authorizeTransition($draft, 'Open', $user, $badScope, $aclAllow, $reviewCtx, $orgAllow)['reason'] === 'assignment_scope_denied', $label . ' is rejected');
}
$check(ProductionEntryAuthority::authorizeTransition($posted, 'Open', $user, null, $aclAllow, $both, $orgAllow)['reason'] === 'transition_not_authorized', 'terminal Posted entry cannot transition');
$check(ProductionEntryAuthority::authorizeTransition($open, 'Open', $user, null, $aclAllow, $both, $orgAllow)['reason'] === 'transition_not_authorized', 'no-op transition is not authorized');
$check(ProductionEntryAuthority::authorizeTransition($draft, 'Posted', $user, null, $aclAllow, $both, $orgAllow)['reason'] === 'transition_not_authorized', 'skipping review is not authorized');

// ── Creation keeps recording authority ──
$check(ProductionEntryAuthority::creationStatus() === 'Draft', 'creation is always Draft');

// ── Bypass closures (source contracts for DB-bound surfaces) ──
$controller = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionEntries/Controllers/ProductionEntriesController.php');
$check(str_contains($controller, "ProductionEntryAuthority::authorizeTransition(\$existing, \$targetStatus"), 'lifecycle executor enforces the authority on the locked row');
$check(str_contains($controller, "ProductionEntryAuthority::authorizeTransition(\$existing, (string)\$data['status']"), 'ordinary edit enforces the authority on a status change');
$check(str_contains($controller, 'ProductionEntryAuthority::creationStatus()'), 'creation uses the Draft-only authority');
$workEntry = (string)file_get_contents($root . '/apps/Shell/Composers/WorkEntryComposer.php');
$check(!str_contains($workEntry, "UPDATE production_entries SET status="), 'legacy Shell status write is removed');

// ── O. New-record ownership, linked-plan ownership, rendered selector ──
$orgScope = static fn(int $orgId): array => ['allowed' => true, 'context' => new OrganizationMembershipContext(5, $orgId, 'fp')];
$orgScopeDenied = static fn(int $orgId): array => ['allowed' => false, 'context' => null];
$productFor = static fn(int $productId, int $orgId): callable => static fn(int $requestedProductId, OrganizationMembershipContext $membership): ?array => ($requestedProductId === $productId && $membership->organizationId() === $orgId)
    ? ['id' => $productId, 'organization_id' => $orgId]
    : null;
$check(ProductionEntryAuthority::unlinkedCreationOwnership(null, 7, $orgScope, $productFor(7, 10))['reason'] === 'organization_selection_required', 'unlinked creation without organization is rejected');
$check(ProductionEntryAuthority::unlinkedCreationOwnership('abc', 7, $orgScope, $productFor(7, 10))['reason'] === 'organization_selection_required', 'malformed organization selection is rejected');
$check(ProductionEntryAuthority::unlinkedCreationOwnership(['10'], 7, $orgScope, $productFor(7, 10))['reason'] === 'organization_selection_required', 'array organization selection is rejected');
$check(ProductionEntryAuthority::unlinkedCreationOwnership('10', 7, $orgScopeDenied, $productFor(7, 10))['reason'] === 'organization_scope_denied', 'unauthorized organization is rejected');
$check(ProductionEntryAuthority::unlinkedCreationOwnership('10', 7, $orgScope, $productFor(7, 11))['reason'] === 'product_organization_mismatch', 'cross-organization Product is rejected');
$ownership = ProductionEntryAuthority::unlinkedCreationOwnership('10', 7, $orgScope, $productFor(7, 10));
$check($ownership['allowed'] === true && $ownership['organization_id'] === 10, 'admitted organization and Product establish new-record ownership');
$check(ProductionEntryAuthority::linkedOrganizationValid(10, 0) === false, 'linked plan with missing organization is invalid');
$check(ProductionEntryAuthority::linkedOrganizationValid(10, 11) === false, 'linked plan with mismatched organization is invalid');
$check(ProductionEntryAuthority::linkedOrganizationValid(10, 10) === true, 'linked plan with matching organization is valid');
$check(ProductionEntryAuthority::linkedOrganizationValid(0, 0) === false, 'linked plan without any organization is invalid');

$renderFilter = static function (array $vars): string {
    extract($vars, EXTR_SKIP);
    ob_start();
    include APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/Views/_organization_filter.php';
    return (string)ob_get_clean();
};
$filterHtml = $renderFilter(['organization_eligible_ids' => [10, 11], 'organization_requested_id' => 11, 'redirect' => '']);
$check(substr_count($filterHtml, '<option value="1') === 2 && str_contains($filterHtml, 'value="11" selected'), 'rendered selector exposes only admitted organizations and preserves the selection');
$ineligibleHtml = $renderFilter(['organization_eligible_ids' => [10, 11], 'organization_requested_id' => 12, 'redirect' => '']);
$check(!str_contains($ineligibleHtml, 'value="12"'), 'rendered selector does not expose an ineligible organization');

$entryEn = require APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/Resources/lang/en.php';
$entryJa = require APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/Resources/lang/ja.php';
$entryNe = require APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/Resources/lang/ne.php';
foreach (['creation_organization_required', 'creation_organization_denied', 'creation_product_mismatch'] as $messageKey) {
    $fullKey = 'production_entries.' . $messageKey;
    $check(isset($entryEn[$fullKey], $entryJa[$fullKey], $entryNe[$fullKey])
        && $entryEn[$fullKey] !== '' && $entryJa[$fullKey] !== '' && $entryNe[$fullKey] !== '', 'locale parity for ' . $fullKey);
}

// ── P. Corrective closeout: edit scope, creation status, retrieval ordering, legacy mutation ──
$editEntry = ['id' => 1, 'status' => 'Draft', 'machine_id' => 5, 'product_id' => 7, 'organization_id' => 10];
$sameIdentity = ['product_id' => 7, 'machine_id' => 5];
$check(ProductionEntryAuthority::authorizeEditScope($editEntry, $sameIdentity, $user, null, $orgAllow, $productFor(7, 10))['allowed'] === true, 'same-identity edit admitted with organization membership');
$check(ProductionEntryAuthority::authorizeEditScope($editEntry, $sameIdentity, $user, null, $orgDeny, $productFor(7, 10))['reason'] === 'organization_scope_denied', 'same-status edit denied without organization admission');
$check(ProductionEntryAuthority::authorizeEditScope($editEntry, ['product_id' => 8, 'machine_id' => 5], $user, null, $orgAllow, $productFor(8, 11))['reason'] === 'product_organization_mismatch', 'cross-organization Product substitution denied');
$check(ProductionEntryAuthority::authorizeEditScope($editEntry, ['product_id' => 8, 'machine_id' => 5], $user, null, $orgAllow, $productFor(8, 10))['allowed'] === true, 'same-organization Product substitution admitted');
$check(ProductionEntryAuthority::authorizeEditScope($editEntry, ['product_id' => 7, 'machine_id' => 6], $user, ['machine_ids' => [5], 'part_ids' => [], 'denied' => false, 'can_mutate' => true], $orgAllow, $productFor(7, 10))['reason'] === 'assignment_scope_denied', 'machine substitution outside assignment scope denied');
$check(ProductionEntryAuthority::authorizeEditScope(['organization_id' => 0, 'product_id' => 7, 'machine_id' => 5], ['product_id' => 8, 'machine_id' => 5], $user, null, $orgAllow, $productFor(8, 10))['reason'] === 'record_ownership_unproven', 'unowned entry identity substitution denied');
$check(ProductionEntryAuthority::authorizeEditScope(['organization_id' => 0, 'product_id' => 7, 'machine_id' => 5], $sameIdentity, $user, null, $orgAllow, $productFor(7, 10))['allowed'] === true, 'unowned entry non-identity edit keeps existing behavior');

$check(ProductionEntryAuthority::creationStatus() === 'Draft', 'creation status remains Draft');
$controllerSource = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionEntries/Controllers/ProductionEntriesController.php');
$check(strpos($controllerSource, 'resolveMonitoringContext($organizationRequestedId)') !== false
    && strpos($controllerSource, 'resolveMonitoringContext($organizationRequestedId)') < strpos($controllerSource, 'productsByOrganization('), 'organization admission precedes Product retrieval');
$recordingSource = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionEntries/Services/ProductionEntryRecordingService.php');
$check(str_contains($recordingSource, "\$data['status'] = 'Draft';"), 'linked recording forces Draft independently of submitted status');
$workEntrySource = (string)file_get_contents($root . '/apps/Shell/Composers/WorkEntryComposer.php');
$check(str_contains($workEntrySource, "if (\$field !== 'notes')"), 'legacy work-entry mutation rejects unsupported status requests');
$check(str_contains($workEntrySource, "FROM production_entries WHERE id=? LIMIT 1 FOR UPDATE"), 'legacy notes mutation locks the exact entry row');
$check(strpos($workEntrySource, 'authorizeLegacyNotesMutation') < strpos($workEntrySource, "UPDATE production_entries SET notes="), 'legacy notes mutation authorizes before writing');

// ── Q. Legacy notes mutation authority ──
$notesEntry = ['id' => 1, 'status' => 'Draft', 'machine_id' => 5, 'product_id' => 7, 'organization_id' => 10];
$check(ProductionEntryAuthority::authorizeLegacyNotesMutation($notesEntry, $user, null, $orgAllow)['allowed'] === true, 'authorized Draft notes mutation is allowed');
$check(ProductionEntryAuthority::authorizeLegacyNotesMutation(array_merge($notesEntry, ['status' => 'Open']), $user, null, $orgAllow)['allowed'] === true, 'authorized Open notes mutation is allowed');
$check(ProductionEntryAuthority::authorizeLegacyNotesMutation(array_merge($notesEntry, ['status' => 'Posted']), $user, null, $orgAllow)['reason'] === 'entry_terminal', 'Posted entry notes mutation is denied');
$check(ProductionEntryAuthority::authorizeLegacyNotesMutation(array_merge($notesEntry, ['status' => 'Cancelled']), $user, null, $orgAllow)['reason'] === 'entry_terminal', 'Cancelled entry notes mutation is denied');
$check(ProductionEntryAuthority::authorizeLegacyNotesMutation($notesEntry, $user, null, $orgDeny)['reason'] === 'organization_scope_denied', 'notes mutation denied without organization membership');
$check(ProductionEntryAuthority::authorizeLegacyNotesMutation(array_merge($notesEntry, ['organization_id' => 0]), $user, null, $orgAllow)['reason'] === 'record_ownership_unproven', 'unowned entry notes mutation is denied');
$check(ProductionEntryAuthority::authorizeLegacyNotesMutation($notesEntry, $user, ['machine_ids' => [6], 'part_ids' => [], 'denied' => false, 'can_mutate' => true], $orgAllow)['reason'] === 'assignment_scope_denied', 'machine outside assignment scope is denied');
$check(ProductionEntryAuthority::authorizeLegacyNotesMutation($notesEntry, $user, ['machine_ids' => [], 'part_ids' => [8], 'denied' => false, 'can_mutate' => true], $orgAllow)['reason'] === 'assignment_scope_denied', 'Product outside assignment scope is denied');
$check(ProductionEntryAuthority::authorizeLegacyNotesMutation($notesEntry, $user, ['machine_ids' => [], 'part_ids' => [], 'denied' => true, 'can_mutate' => true], $orgAllow)['reason'] === 'assignment_scope_denied', 'denied assignment scope is rejected');
$check(ProductionEntryAuthority::authorizeLegacyNotesMutation($notesEntry, $user, ['machine_ids' => [5], 'part_ids' => [7], 'denied' => false, 'can_mutate' => true], $orgAllow)['allowed'] === true, 'matching assignment scope is allowed');

echo "\nPosting authority probe: {$passed} passed, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
