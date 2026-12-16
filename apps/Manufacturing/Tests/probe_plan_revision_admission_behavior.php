<?php
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__, 3));
require_once APP_ROOT . '/app/Core/helpers.php';
require_once APP_ROOT . '/app/Core/EntityContext.php';
require_once APP_ROOT . '/apps/Platform/Services/OrganizationMembershipContext.php';
require_once APP_ROOT . '/apps/Manufacturing/Controllers/ProductionPlansController.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/Services/InjectionMoldingPlanAdmissionService.php';

use App\Core\EntityContext;
use Apps\Manufacturing\Controllers\ProductionPlansController;
use Apps\Platform\Services\OrganizationMembershipContext;
use Plugins\ProductionPlans\ProductionPlanService;
use Plugins\ProductionPlans\Services\InjectionMoldingPlanAdmissionService;

$passed = 0;
$failed = 0;
$assert = static function (bool $condition, string $message) use (&$passed, &$failed): void {
    echo ($condition ? 'PASS ' : 'FAIL ') . $message . "\n";
    $condition ? $passed++ : $failed++;
};
$assertThrows = static function (callable $fn, string $expectedClass, ?string $expectedFragment, string $message) use ($assert): void {
    try {
        $fn();
        $assert(false, $message . ' (no exception)');
    } catch (Throwable $e) {
        $ok = $e instanceof $expectedClass
            && ($expectedFragment === null || str_contains($e->getMessage(), $expectedFragment));
        $assert($ok, $message . ($ok ? '' : ' (got ' . get_class($e) . ': ' . $e->getMessage() . ')'));
    }
};

// ── Fixtures ──
$user = ['id' => 5, 'name' => 'Ada'];
$membership = new OrganizationMembershipContext(5, 10, 'evidence-fingerprint');
$entityContext = new EntityContext(5, ['app_user']);
$releasedRevision = [
    'revision_id' => 21,
    'mold_id' => 3,
    'organization_id' => 10,
    'product_id' => 7,
    'revision_no' => 2,
    'status' => 'released',
    'released_at' => '2026-12-01 10:00:00',
    'released_by_user_id' => 4,
    'effective_cavity_count' => 2,
    'cycle_time_sec' => 30,
    'setup_duration_sec' => 60,
    'mold_changeover_duration_sec' => 120,
    'expected_process_loss_pct' => 0,
    'is_family_mold' => 0,
];
$validData = [
    'organization_id' => 10,
    'mold_id' => 3,
    'mold_revision_id' => 21,
    'product_id' => 7,
    'planned_qty' => 100,
];
$allowedScope = static fn(int $orgId): array => ['allowed' => true, 'context' => $membership];
$deniedScope = static fn(int $orgId): array => ['allowed' => false, 'context' => null];
$readerFor = static fn(?array $revision): callable => static fn(int $rev, int $mold, OrganizationMembershipContext $ctx): ?array => $revision;

// ── A. Admission: admitted path and immutable snapshot ──
$pinned = InjectionMoldingPlanAdmissionService::admit($validData, $entityContext, $allowedScope, $readerFor($releasedRevision));
$assert(($pinned['organization_id'] ?? 0) === 10 && ($pinned['mold_id'] ?? 0) === 3, 'admitted revision preserves exact organization and mold identity');
$assert(($pinned['mold_revision_id'] ?? 0) === 21 && ($pinned['mold_revision_no'] ?? 0) === 2, 'admitted revision preserves exact revision identity');
$assert(($pinned['ipm_revision_released_by_user_id'] ?? 0) === 4 && ($pinned['ipm_revision_released_at'] ?? '') === '2026-12-01 10:00:00', 'admitted revision preserves release evidence');
$assert(($pinned['ipm_contract_version'] ?? '') === InjectionMoldingPlanAdmissionService::CONTRACT_VERSION, 'admitted revision records the admission contract version');
$engineering = json_decode((string)$pinned['ipm_engineering_snapshot'], true);
$assert(is_array($engineering) && ($engineering['identity']['product_id'] ?? 0) === 7 && ($engineering['identity']['mold_revision_id'] ?? 0) === 21, 'engineering snapshot pins exact Product and revision identity');
$assert(($engineering['identity']['organization_id'] ?? 0) === 10 && ($engineering['release']['released_by_user_id'] ?? 0) === 4, 'engineering snapshot pins organization and release evidence');
$calculation = json_decode((string)$pinned['ipm_calculation_snapshot'], true);
$assert(($calculation['contract_version'] ?? '') === InjectionMoldingPlanAdmissionService::CONTRACT_VERSION, 'calculation snapshot records the contract version');
$assert(($calculation['material_requirement']['status'] ?? '') === 'unresolved', 'calculation snapshot keeps material requirement explicitly unresolved');
$assert(($pinned['ipm_assumptions_snapshot'] ?? '') === '[]', 'empty assumptions serialize deterministically');

// ── B. Admission: denied, mismatched, invalid, unreleased ──
$assertThrows(static fn() => InjectionMoldingPlanAdmissionService::admit($validData, $entityContext, $deniedScope, $readerFor($releasedRevision)), RuntimeException::class, 'Organization membership', 'denied organization context is rejected');
$assertThrows(static fn() => InjectionMoldingPlanAdmissionService::admit($validData, $entityContext, static fn(int $o): array => ['allowed' => true, 'context' => new OrganizationMembershipContext(6, 10, 'fp')], $readerFor($releasedRevision)), RuntimeException::class, 'does not match the authenticated identity', 'membership identity mismatch is rejected');
$assertThrows(static fn() => InjectionMoldingPlanAdmissionService::admit($validData, $entityContext, static fn(int $o): array => ['allowed' => true, 'context' => new OrganizationMembershipContext(5, 11, 'fp')], $readerFor($releasedRevision)), RuntimeException::class, 'does not match the authenticated identity', 'membership organization mismatch is rejected');
$assertThrows(static fn() => InjectionMoldingPlanAdmissionService::admit(['organization_id' => 10, 'mold_id' => 3, 'product_id' => 7], $entityContext, $allowedScope, $readerFor($releasedRevision)), InvalidArgumentException::class, 'Complete organization', 'incomplete identity is rejected');
$assertThrows(static fn() => InjectionMoldingPlanAdmissionService::admit($validData, EntityContext::anonymous(), $allowedScope, $readerFor($releasedRevision)), RuntimeException::class, 'Authenticated identity', 'unauthenticated admission is rejected');
$assertThrows(static fn() => InjectionMoldingPlanAdmissionService::admit($validData, $entityContext, $allowedScope, $readerFor(array_merge($releasedRevision, ['status' => 'draft']))), RuntimeException::class, 'genuinely released', 'unreleased revision is rejected');
$assertThrows(static fn() => InjectionMoldingPlanAdmissionService::admit($validData, $entityContext, $allowedScope, $readerFor(array_merge($releasedRevision, ['released_at' => '']))), RuntimeException::class, 'genuinely released', 'released revision without release date is rejected');
$assertThrows(static fn() => InjectionMoldingPlanAdmissionService::admit($validData, $entityContext, $allowedScope, $readerFor(array_merge($releasedRevision, ['released_by_user_id' => 0]))), RuntimeException::class, 'genuinely released', 'released revision without releasing identity is rejected');
$assertThrows(static fn() => InjectionMoldingPlanAdmissionService::admit($validData, $entityContext, $allowedScope, $readerFor(null)), RuntimeException::class, 'genuinely released', 'unreadable revision is rejected');
$assertThrows(static fn() => InjectionMoldingPlanAdmissionService::admit($validData, $entityContext, $allowedScope, $readerFor(array_merge($releasedRevision, ['product_id' => 8]))), RuntimeException::class, 'identities do not agree', 'Product identity mismatch is rejected');
$assertThrows(static fn() => InjectionMoldingPlanAdmissionService::admit($validData, $entityContext, $allowedScope, $readerFor(array_merge($releasedRevision, ['mold_id' => 4]))), RuntimeException::class, 'identities do not agree', 'mold identity mismatch is rejected');
$assertThrows(static fn() => InjectionMoldingPlanAdmissionService::admit($validData, $entityContext, $allowedScope, $readerFor(array_merge($releasedRevision, ['organization_id' => 11]))), RuntimeException::class, 'identities do not agree', 'organization identity mismatch is rejected');
$assertThrows(static fn() => InjectionMoldingPlanAdmissionService::admit(array_merge($validData, ['planned_qty' => -1]), $entityContext, $allowedScope, $readerFor($releasedRevision)), InvalidArgumentException::class, 'calculation inputs are invalid', 'invalid calculation input is rejected');
$assertThrows(static fn() => InjectionMoldingPlanAdmissionService::admit(array_merge($validData, ['ipm_assumptions' => ['bogus' => 1]]), $entityContext, $allowedScope, $readerFor($releasedRevision)), InvalidArgumentException::class, 'unsupported value', 'unsupported assumptions are rejected');
$assertThrows(static fn() => InjectionMoldingPlanAdmissionService::admit($validData, $entityContext, $allowedScope, $readerFor(array_merge($releasedRevision, ['spec_notes' => "\xB1\x31"]))), RuntimeException::class, 'serialization failed', 'unserializable revision evidence is rejected without leaking raw data');

// ── C. Immutable pinned fields (existing contract) ──
$immutable = $pinned + ['planned_qty' => 100, 'product_id' => 7];
$assert(ProductionPlanService::pinnedFieldViolation($immutable, $immutable) === null, 'unchanged pinned fields pass the immutability contract');
$assert(ProductionPlanService::pinnedFieldViolation($immutable, ['mold_revision_id' => 22]) === 'mold_revision_id', 'changed revision identity is rejected as immutable');
$assert(ProductionPlanService::pinnedFieldViolation($immutable, ['product_id' => 8]) === 'product_id', 'changed Product identity is rejected as immutable');
$assert(ProductionPlanService::pinnedFieldViolation($immutable, ['ipm_engineering_snapshot' => 'tampered']) === 'ipm_engineering_snapshot', 'changed engineering snapshot is rejected as immutable');
$assert(ProductionPlanService::pinnedFieldViolation(['mold_revision_id' => 0], ['product_id' => 9]) === null, 'ordinary unpinned plans remain outside the immutability contract');

// ── D. Controller revision-context resolver ──
$resolve = new ReflectionMethod(ProductionPlansController::class, 'resolveRevisionContext');
$query = ['organization_id' => '10', 'mold_id' => '3', 'mold_revision_id' => '21', 'product_id' => '7'];
$valid = $resolve->invoke(null, $query, $allowedScope, $readerFor($releasedRevision));
$assert(($valid['mismatch'] ?? true) === false && ($valid['revision']['revision_id'] ?? 0) === 21, 'resolver accepts an authorized released revision');
$noContext = $resolve->invoke(null, [], static function (): array { throw new RuntimeException('must not resolve'); }, static function (): ?array { throw new RuntimeException('must not read'); });
$assert($noContext === ['revision' => null, 'mismatch' => false], 'resolver treats absent identity parameters as an ordinary form');
$partial = $resolve->invoke(null, ['organization_id' => '10'], static function (): array { throw new RuntimeException('must not resolve'); }, static function (): ?array { throw new RuntimeException('must not read'); });
$assert(($partial['mismatch'] ?? false) === true && ($partial['revision'] ?? null) === null, 'resolver rejects a partial identity without degrading to unpinned');
$assert(($resolve->invoke(null, $query, $deniedScope, $readerFor($releasedRevision))['mismatch'] ?? false) === true, 'resolver rejects a denied organization context');
$assert(($resolve->invoke(null, $query, static fn(int $o): array => ['allowed' => true, 'context' => new OrganizationMembershipContext(5, 11, 'fp')], $readerFor($releasedRevision))['mismatch'] ?? false) === true, 'resolver rejects a membership organization mismatch');
$assert(($resolve->invoke(null, $query, $allowedScope, $readerFor(array_merge($releasedRevision, ['status' => 'draft'])))['mismatch'] ?? false) === true, 'resolver rejects an unreleased revision');
$assert(($resolve->invoke(null, $query, $allowedScope, $readerFor(null))['mismatch'] ?? false) === true, 'resolver rejects an unreadable revision');
$assert(($resolve->invoke(null, array_merge($query, ['product_id' => '8']), $allowedScope, $readerFor($releasedRevision))['mismatch'] ?? false) === true, 'resolver rejects a Product identity mismatch');

// ── E. Session-context integrity ──
$reconcile = new ReflectionMethod(ProductionPlansController::class, 'reconcileRevisionOldValues');
$staleOld = ['plan_date' => '2026-12-05', 'machine_id' => 4, 'organization_id' => 999, 'mold_id' => 888, 'mold_revision_id' => 777, 'product_id' => 666];
$reconciled = $reconcile->invoke(null, $staleOld, ['revision' => $releasedRevision, 'mismatch' => false]);
$assert(($reconciled['organization_id'] ?? 0) === 10 && ($reconciled['mold_revision_id'] ?? 0) === 21 && ($reconciled['product_id'] ?? 0) === 7, 'resolved context replaces stale session identities');
$assert(($reconciled['plan_date'] ?? '') === '2026-12-05' && ($reconciled['machine_id'] ?? 0) === 4, 'resolved context preserves manually entered planning values');
$cleared = $reconcile->invoke(null, $staleOld, ['revision' => null, 'mismatch' => true]);
$assert(!isset($cleared['organization_id'], $cleared['mold_id'], $cleared['mold_revision_id']), 'unresolved context removes stale session identities');
$assert(($cleared['plan_date'] ?? '') === '2026-12-05', 'unresolved context preserves unrelated planning values');

// ── F. Rendered form identity fields ──
$renderIdentity = static function (array $vars): string {
    extract($vars, EXTR_SKIP);
    ob_start();
    include APP_ROOT . '/apps/Manufacturing/Views/production_plans/_plan_identity.php';
    return (string)ob_get_clean();
};
$products = [
    ['id' => 7, 'parts_name' => 'Widget', 'parts_number' => 'W-1'],
    ['id' => 8, 'parts_name' => 'Gadget', 'parts_number' => 'G-2'],
];
$pinnedHtml = $renderIdentity(['source_revision' => $releasedRevision, 'source_revision_mismatch' => false, 'old' => [], 'products' => $products]);
$assert(substr_count($pinnedHtml, 'name="product_id"') === 1, 'pinned form submits exactly one Product field');
$assert(str_contains($pinnedHtml, '<input type="hidden" name="product_id" value="7">'), 'pinned form submits the revision Product as a hidden authority');
$assert(str_contains($pinnedHtml, '<input type="hidden" name="organization_id" value="10">'), 'pinned form submits the exact organization identity');
$assert(str_contains($pinnedHtml, '<input type="hidden" name="mold_id" value="3">'), 'pinned form submits the exact mold identity');
$assert(str_contains($pinnedHtml, '<input type="hidden" name="mold_revision_id" value="21">'), 'pinned form submits the exact revision identity');
$assert(!str_contains($pinnedHtml, '<select'), 'pinned form renders no competing Product select');
$assert(str_contains($pinnedHtml, 'Widget (W-1)'), 'pinned form displays the resolved Product reference');

$ordinaryHtml = $renderIdentity(['source_revision' => null, 'source_revision_mismatch' => false, 'old' => ['product_id' => 8], 'products' => $products]);
$assert(substr_count($ordinaryHtml, 'name="product_id"') === 1 && str_contains($ordinaryHtml, '<select'), 'ordinary form keeps exactly one Product select');
$assert(!str_contains($ordinaryHtml, 'name="organization_id"') && !str_contains($ordinaryHtml, 'name="mold_revision_id"'), 'ordinary form submits no revision identities');
$assert(str_contains($ordinaryHtml, 'value="8" selected'), 'ordinary form preserves the selected Product');

$mismatchHtml = $renderIdentity(['source_revision' => null, 'source_revision_mismatch' => true, 'old' => [], 'products' => $products]);
$assert(str_contains($mismatchHtml, 'dsp-flash-err'), 'mismatch form renders an explicit error');
$assert(substr_count($mismatchHtml, 'name="product_id"') === 0, 'mismatch form submits no Product identity');
$assert(!str_contains($mismatchHtml, 'name="mold_revision_id"'), 'mismatch form submits no revision identity');

// ── G. Ordinary unpinned creation remains unaffected ──
$hasRevisionInput = new ReflectionMethod(ProductionPlanService::class, 'hasRevisionAdmissionInput');
$ordinary = ['plan_date' => '2026-12-01', 'machine_id' => 1, 'product_id' => 7, 'planned_qty' => 10];
$assert($hasRevisionInput->invoke(null, $ordinary) === false, 'ordinary plan data does not enter admission');
foreach (['organization_id' => 10, 'mold_id' => 3, 'mold_revision_id' => 21, 'ipm_assumptions' => []] as $key => $value) {
    $assert($hasRevisionInput->invoke(null, [$key => $value]) === true, "presence of {$key} enters admission");
}
$sanitize = new ReflectionMethod(ProductionPlansController::class, 'sanitize');
$sanitizedOrdinary = $sanitize->invoke(null, $ordinary + ['runtime' => '']);
$assert(!array_key_exists('organization_id', $sanitizedOrdinary) && !array_key_exists('mold_revision_id', $sanitizedOrdinary), 'sanitize does not synthesize revision keys for ordinary plans');
$sanitizedPinned = $sanitize->invoke(null, $ordinary + ['runtime' => '', 'organization_id' => '10', 'mold_id' => '3', 'mold_revision_id' => '21']);
$assert(($sanitizedPinned['organization_id'] ?? '') === '10' && ($sanitizedPinned['mold_revision_id'] ?? '') === '21', 'sanitize preserves explicitly submitted revision identities');

// ── H. Localization parity ──
$en = require APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/Resources/lang/en.php';
$ja = require APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/Resources/lang/ja.php';
$ne = require APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/Resources/lang/ne.php';
$newKeys = [
    'module.production_plans.source_revision_title',
    'module.production_plans.source_revision_note',
    'module.production_plans.source_revision_no',
    'module.production_plans.source_mold',
    'module.production_plans.source_revision_status',
    'module.production_plans.source_revision_released_at',
    'module.production_plans.source_revision_unavailable',
    'module.production_plans.revision_admission_failed',
];
foreach ($newKeys as $key) {
    $assert(isset($en[$key]) && $en[$key] !== '' && isset($ja[$key]) && $ja[$key] !== '' && isset($ne[$key]) && $ne[$key] !== '',
        "locale parity for {$key}");
}
$assert($ja['module.production_plans.source_revision_title'] !== $en['module.production_plans.source_revision_title'], 'Japanese catalog contains an actual translation, not English scaffolding');
$assert($ne['module.production_plans.source_revision_title'] !== $en['module.production_plans.source_revision_title'], 'Nepali catalog contains an actual translation, not English scaffolding');
$imEn = require APP_ROOT . '/apps/Manufacturing/modules/InjectionMolding/Resources/lang/en.php';
$imJa = require APP_ROOT . '/apps/Manufacturing/modules/InjectionMolding/Resources/lang/ja.php';
$imNe = require APP_ROOT . '/apps/Manufacturing/modules/InjectionMolding/Resources/lang/ne.php';
$entryKey = 'module.injection_molding.create_production_plan';
$assert(isset($imEn[$entryKey], $imJa[$entryKey], $imNe[$entryKey]) && $imEn[$entryKey] !== '' && $imJa[$entryKey] !== '' && $imNe[$entryKey] !== '', 'revision workspace entry label exists in en/ja/ne');
$assert($imJa[$entryKey] !== $imEn[$entryKey] && $imNe[$entryKey] !== $imEn[$entryKey], 'revision workspace entry label is actually translated');

echo "\nPlan-revision admission behavioral probe: {$passed} passed, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
