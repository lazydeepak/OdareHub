<?php
declare(strict_types=1);

/**
 * Database-free probe for Work Entry production-entry creation admission
 * (Pass 186). Exercises the real ProductionEntryAuthority creation-scope
 * helper with injected organization resolvers and loaded machine/product rows, then asserts the
 * Shell Work Entry integration delegates instead of inserting directly
 * and scopes its option loaders. No database is contacted; authenticated
 * browser mutation qualification remains deferred (no authorized
 * mutate-capable test account).
 */

$root = dirname(__DIR__, 3);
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
$orgAllow = static fn(int $organizationId, array $actor): array => ['allowed' => true, 'context' => $membership];
$orgDeny = static fn(int $organizationId, array $actor): array => ['allowed' => false, 'context' => null];
$orgMismatch = static fn(int $organizationId, array $actor): array => ['allowed' => true, 'context' => new OrganizationMembershipContext(5, 11, 'fp')];

$row = static fn(int $id, int $organizationId, int $active = 1): array => ['id' => $id, 'organization_id' => $organizationId, 'is_active' => $active];
$machineOwned = $row(5, 10);
$productOwned = $row(7, 10);
$machineLegacy = $row(6, 0);
$productLegacy = $row(8, 0);
$productForeign = $row(9, 11);
$machineInactive = $row(7, 10, 0);

$scope = ['denied' => false, 'can_mutate' => true, 'machine_ids' => [5, 6, 7], 'part_ids' => [7, 8, 9]];
$deniedScope = ['denied' => true, 'can_mutate' => false, 'machine_ids' => [], 'part_ids' => []];
$foreignScope = ['denied' => false, 'can_mutate' => true, 'machine_ids' => [99], 'part_ids' => [7, 8, 9]];

$owned = ProductionEntryAuthority::authorizeCreationScope($machineOwned, $productOwned, $user, $scope, $orgAllow);
$check(($owned['allowed'] ?? false) === true && (int)($owned['organization_id'] ?? 0) === 10, 'owned pair with membership admitted and organization stamped', json_encode($owned));

$ownedNoScope = ProductionEntryAuthority::authorizeCreationScope($machineOwned, $productOwned, $user, null, $orgAllow);
$check(($ownedNoScope['allowed'] ?? false) === true, 'owned pair without assignment scope still requires and passes membership');

$ownedDenied = ProductionEntryAuthority::authorizeCreationScope($machineOwned, $productOwned, $user, $scope, $orgDeny);
$check(($ownedDenied['allowed'] ?? false) === false && ($ownedDenied['reason'] ?? '') === 'organization_scope_denied', 'owned pair without membership denied');

$ownedMismatch = ProductionEntryAuthority::authorizeCreationScope($machineOwned, $productOwned, $user, $scope, $orgMismatch);
$check(($ownedMismatch['allowed'] ?? false) === false && ($ownedMismatch['reason'] ?? '') === 'organization_scope_denied', 'owned pair with wrong-organization context denied');

$legacy = ProductionEntryAuthority::authorizeCreationScope($machineLegacy, $productLegacy, $user, $scope, $orgDeny);
$check(($legacy['allowed'] ?? false) === true && (int)($legacy['organization_id'] ?? -1) === 0, 'legacy NULL-org pair admitted via assignment scope with organization 0', json_encode($legacy));

$legacyDenied = ProductionEntryAuthority::authorizeCreationScope($machineLegacy, $productLegacy, $user, $deniedScope, $orgAllow);
$check(($legacyDenied['allowed'] ?? false) === false && ($legacyDenied['reason'] ?? '') === 'assignment_scope_denied', 'denied assignment scope blocks legacy creation');

$legacyForeign = ProductionEntryAuthority::authorizeCreationScope($machineLegacy, $productLegacy, $user, $foreignScope, $orgAllow);
$check(($legacyForeign['allowed'] ?? false) === false && ($legacyForeign['reason'] ?? '') === 'assignment_scope_denied', 'machine outside assignment scope blocked');

$mixed = ProductionEntryAuthority::authorizeCreationScope($machineOwned, $productLegacy, $user, $scope, $orgAllow);
$check(($mixed['allowed'] ?? false) === false && ($mixed['reason'] ?? '') === 'organization_mismatch', 'mixed owned/legacy pair denied');

$cross = ProductionEntryAuthority::authorizeCreationScope($machineOwned, $productForeign, $user, $scope, $orgAllow);
$check(($cross['allowed'] ?? false) === false && ($cross['reason'] ?? '') === 'organization_mismatch', 'cross-organization pair denied');

$missing = ProductionEntryAuthority::authorizeCreationScope(null, $productOwned, $user, $scope, $orgAllow);
$check(($missing['allowed'] ?? false) === false && ($missing['reason'] ?? '') === 'record_missing', 'missing machine/product denied');

$inactive = ProductionEntryAuthority::authorizeCreationScope($machineInactive, $productOwned, $user, $scope, $orgAllow);
$check(($inactive['allowed'] ?? false) === false && ($inactive['reason'] ?? '') === 'record_missing', 'inactive machine denied');

$zero = ProductionEntryAuthority::authorizeCreationScope($row(0, 10), $productOwned, $user, $scope, $orgAllow);
$check(($zero['allowed'] ?? false) === false && ($zero['reason'] ?? '') === 'record_identity_missing', 'zero identity denied');

// --- Shell integration contracts ---
$composer = (string)file_get_contents($root . '/apps/Shell/Composers/WorkEntryComposer.php');
$savePos = strpos($composer, 'function saveProductionEntry');
$saveSegment = $savePos === false ? '' : substr($composer, $savePos, 3600);
$helperPos = strpos($composer, 'function authorizeProductionPair');
$helperSegment = $helperPos === false ? '' : substr($composer, $helperPos, 1800);
$check(str_contains($helperSegment, 'authorizeCreationScope'), 'shared pair helper delegates admission to ProductionEntryAuthority');
$check(str_contains($saveSegment, 'authorizeProductionPair'), 'saveProductionEntry delegates admission via the shared pair helper');
$createSegPos = strpos($composer, 'function createProductionEntry');
$createSegment = $createSegPos === false ? '' : substr($composer, $createSegPos, 4200);
$check(str_contains($createSegment, '\'organization_id\' => $organizationId > 0 ? $organizationId : null'), 'production entry creation stamps organization_id');
$catalogRead = (string)file_get_contents($root . '/apps/Catalog/Services/ProductReadService.php');
$kpiRead = (string)file_get_contents($root . '/apps/Manufacturing/Services/ProductionKpiReadService.php');
$check(str_contains($composer, 'optionsForScope') && str_contains($catalogRead, 'FROM products WHERE ') && !str_contains($catalogRead, 'FROM products ORDER BY'), 'product loader is scoped via Catalog optionsForScope (no global unscoped list)');
$check(str_contains($composer, 'machineOptionsForScope') && str_contains($kpiRead, 'FROM machines WHERE ') && !str_contains($kpiRead, 'FROM machines ORDER BY'), 'machine loader is scoped via Manufacturing machineOptionsForScope (no global unscoped list)');
$check(str_contains($composer, 'eligibleMembershipsForCurrentUser') && str_contains($composer, 'entryOptionScope'), 'loaders use owned-or-legacy membership predicate helper');

$wastePos = strpos($composer, 'function saveReportWaste');
$wasteSegment = $wastePos === false ? '' : substr($composer, $wastePos, 2200);
$check(str_contains($wasteSegment, "\$p['machine_id']") && str_contains($wasteSegment, 'authorizeProductionPair'), 'waste save requires a machine and delegates pair admission');
$check(str_contains($wasteSegment, 'createProductionEntry') && str_contains($wasteSegment, 'organizationId'), 'waste rows are Draft production entries with organization stamped (via shared create helper)');
$check(!str_contains($wasteSegment, 'VALUES (?,?,0,') && !str_contains($wasteSegment, "'Waste',"), 'waste save no longer writes machine_id=0 / off-lifecycle Waste rows');
$wasteFormPos = strpos($composer, 'function fieldsReportWaste');
$wasteFormSegment = $wasteFormPos === false ? '' : substr($composer, $wasteFormPos, 1400);
$check(str_contains($wasteFormSegment, 'machine_id'), 'waste form offers the scoped machine select');

// --- Persistence delegation + replay tokens (Pass 196) ---
$createPos = strpos($composer, 'function createProductionEntry');
$createSegment = $createPos === false ? '' : substr($composer, $createPos, 4200);
$check(str_contains($createSegment, 'ProductionEntryService::create'), 'production/waste persistence delegates create to ProductionEntryService');
$check(str_contains($createSegment, 'syncLedgerForEntry'), 'creation syncs ledger through the recording service boundary');
$check(!str_contains($composer, 'INSERT INTO production_entries'), 'no direct production_entries inserts remain in the composer');
$check(str_contains($composer, 'PURPOSE_WORK_ENTRY_PRODUCTION') && str_contains($composer, 'production_submission_token'), 'production form carries a single-use token');
$check(str_contains($composer, 'PURPOSE_WORK_ENTRY_WASTE') && str_contains($composer, 'waste_submission_token'), 'waste form carries a single-use token');
$prodCasePos = strpos($composer, "case 'add/production_entry':");
$prodConsumePos = $prodCasePos === false ? false : strpos($composer, 'PURPOSE_WORK_ENTRY_PRODUCTION', $prodCasePos);
$prodSavePos = $prodCasePos === false ? false : strpos($composer, 'saveProductionEntry($post', $prodCasePos);
$check($prodConsumePos !== false && $prodSavePos !== false && $prodConsumePos < $prodSavePos, 'production token is consumed before save');
$wasteCasePos = strpos($composer, "case 'report/waste':");
$wasteConsumePos = $wasteCasePos === false ? false : strpos($composer, 'PURPOSE_WORK_ENTRY_WASTE', $wasteCasePos);
$wasteSavePos = $wasteCasePos === false ? false : strpos($composer, 'saveReportWaste($post', $wasteCasePos);
$check($wasteConsumePos !== false && $wasteSavePos !== false && $wasteConsumePos < $wasteSavePos, 'waste token is consumed before save');

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
