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
use Plugins\ProductionPlans\Services\RevisionAdmissionException;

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
$assertThrows(static fn() => InjectionMoldingPlanAdmissionService::admit(['organization_id' => 10, 'mold_id' => 3, 'product_id' => 7], $entityContext, $allowedScope, $readerFor($releasedRevision)), RevisionAdmissionException::class, 'Complete organization', 'incomplete identity is rejected');
$assertThrows(static fn() => InjectionMoldingPlanAdmissionService::admit($validData, EntityContext::anonymous(), $allowedScope, $readerFor($releasedRevision)), RuntimeException::class, 'Authenticated identity', 'unauthenticated admission is rejected');
$assertThrows(static fn() => InjectionMoldingPlanAdmissionService::admit($validData, $entityContext, $allowedScope, $readerFor(array_merge($releasedRevision, ['status' => 'draft']))), RuntimeException::class, 'genuinely released', 'unreleased revision is rejected');
$assertThrows(static fn() => InjectionMoldingPlanAdmissionService::admit($validData, $entityContext, $allowedScope, $readerFor(array_merge($releasedRevision, ['released_at' => '']))), RuntimeException::class, 'genuinely released', 'released revision without release date is rejected');
$assertThrows(static fn() => InjectionMoldingPlanAdmissionService::admit($validData, $entityContext, $allowedScope, $readerFor(array_merge($releasedRevision, ['released_by_user_id' => 0]))), RuntimeException::class, 'genuinely released', 'released revision without releasing identity is rejected');
$assertThrows(static fn() => InjectionMoldingPlanAdmissionService::admit($validData, $entityContext, $allowedScope, $readerFor(null)), RuntimeException::class, 'genuinely released', 'unreadable revision is rejected');
$assertThrows(static fn() => InjectionMoldingPlanAdmissionService::admit($validData, $entityContext, $allowedScope, $readerFor(array_merge($releasedRevision, ['product_id' => 8]))), RuntimeException::class, 'identities do not agree', 'Product identity mismatch is rejected');
$assertThrows(static fn() => InjectionMoldingPlanAdmissionService::admit($validData, $entityContext, $allowedScope, $readerFor(array_merge($releasedRevision, ['mold_id' => 4]))), RuntimeException::class, 'identities do not agree', 'mold identity mismatch is rejected');
$assertThrows(static fn() => InjectionMoldingPlanAdmissionService::admit($validData, $entityContext, $allowedScope, $readerFor(array_merge($releasedRevision, ['organization_id' => 11]))), RuntimeException::class, 'identities do not agree', 'organization identity mismatch is rejected');
$assertThrows(static fn() => InjectionMoldingPlanAdmissionService::admit(array_merge($validData, ['planned_qty' => -1]), $entityContext, $allowedScope, $readerFor($releasedRevision)), RevisionAdmissionException::class, 'calculation inputs are invalid', 'invalid calculation input is rejected');
$assertThrows(static fn() => InjectionMoldingPlanAdmissionService::admit(array_merge($validData, ['ipm_assumptions' => ['bogus' => 1]]), $entityContext, $allowedScope, $readerFor($releasedRevision)), RevisionAdmissionException::class, 'unsupported value', 'unsupported assumptions are rejected');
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
$matchingOld = ['plan_date' => '2026-12-05', 'machine_id' => 4, 'organization_id' => 10, 'mold_id' => 3, 'mold_revision_id' => 21, 'product_id' => 7];
$reconciled = $reconcile->invoke(null, $matchingOld, ['revision' => $releasedRevision, 'mismatch' => false]);
$assert(($reconciled['organization_id'] ?? 0) === 10 && ($reconciled['mold_revision_id'] ?? 0) === 21 && ($reconciled['product_id'] ?? 0) === 7, 'resolved context keeps the same-context session identities');
$assert(($reconciled['plan_date'] ?? '') === '2026-12-05' && ($reconciled['machine_id'] ?? 0) === 4, 'resolved context preserves manually entered planning values for the same context');
$staleOld = ['plan_date' => '2026-12-05', 'machine_id' => 4, 'organization_id' => 999, 'mold_id' => 888, 'mold_revision_id' => 777, 'product_id' => 666];
$staleReconciled = $reconcile->invoke(null, $staleOld, ['revision' => $releasedRevision, 'mismatch' => false]);
$assert(($staleReconciled['mold_revision_id'] ?? 0) === 21 && !isset($staleReconciled['plan_date'], $staleReconciled['machine_id']), 'cross-context session prefill is discarded while the new context is pinned');
$cleared = $reconcile->invoke(null, $matchingOld, ['revision' => null, 'mismatch' => true]);
$assert(!isset($cleared['organization_id'], $cleared['mold_id'], $cleared['mold_revision_id']), 'unresolved context removes stale session identities');
$assert(!isset($cleared['plan_date']), 'unresolved context clears prefill from a pinned context');
$ordinaryCleared = $reconcile->invoke(null, ['plan_date' => '2026-12-06', 'product_id' => 8], ['revision' => null, 'mismatch' => true]);
$assert(($ordinaryCleared['plan_date'] ?? '') === '2026-12-06', 'unresolved context preserves ordinary prefill');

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
    'module.production_plans.revision_validation_failed',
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

// ── I. Finding 1: validation retry preserves the pinned context ──
$assert(method_exists(ProductionPlansController::class, 'validationFailureUrl'), 'finding 1: a probeable retry decision exists');
if (method_exists(ProductionPlansController::class, 'validationFailureUrl')) {
    $validationUrl = new ReflectionMethod(ProductionPlansController::class, 'validationFailureUrl');
    $assert(
        $validationUrl->invoke(null, ['organization_id' => 10, 'mold_id' => 3, 'mold_revision_id' => 21, 'product_id' => 7])
            === '/apps/manufacturing/production-plans/add?organization_id=10&mold_id=3&mold_revision_id=21&product_id=7',
        'finding 1: pinned validation failure retries on the revision-aware form'
    );
    $assert(
        $validationUrl->invoke(null, ['plan_date' => '2026-12-01', 'machine_id' => 1, 'product_id' => 7])
            === '/apps/manufacturing/production-plans/add',
        'finding 1: ordinary validation failure keeps the ordinary form'
    );
}

// ── J. Finding 2: explicit malformed identity is not absent ──
$never = static function (): array {
    throw new RuntimeException('must not resolve');
};
$assert(($resolve->invoke(null, ['organization_id' => ''], $never, $never)['mismatch'] ?? false) === true, 'finding 2: explicit empty organization is malformed, not absent');
$assert(($resolve->invoke(null, ['mold_id' => ['3']], $never, $never)['mismatch'] ?? false) === true, 'finding 2: array identity is malformed');
$assert(($resolve->invoke(null, array_merge($query, ['product_id' => 'abc']), $allowedScope, $readerFor($releasedRevision))['mismatch'] ?? false) === true, 'finding 2: explicit malformed Product identity is rejected');
$warnings = [];
set_error_handler(static function (int $no, string $str) use (&$warnings): bool {
    $warnings[] = $str;
    return true;
});
$resolve->invoke(null, ['mold_id' => ['3']], $never, $never);
restore_error_handler();
$assert($warnings === [], 'finding 2: malformed identity produces no PHP warning');

// ── K. Finding 3: session prefill is context-bound ──
$oldFromA = ['plan_date' => '2026-12-05', 'machine_id' => 4, 'planned_qty' => 99, 'organization_id' => 10, 'mold_id' => 3, 'mold_revision_id' => 21, 'product_id' => 7];
$sameContext = $reconcile->invoke(null, $oldFromA, ['revision' => $releasedRevision, 'mismatch' => false]);
$assert(($sameContext['planned_qty'] ?? null) === 99, 'finding 3: same-context retry preserves planning values');
$crossContext = $reconcile->invoke(null, $oldFromA, ['revision' => array_merge($releasedRevision, ['revision_id' => 22]), 'mismatch' => false]);
$assert(!array_key_exists('planned_qty', $crossContext) && ($crossContext['mold_revision_id'] ?? 0) === 22, 'finding 3: cross-context retry clears incompatible prefill and pins the new revision');
$pinnedToOrdinary = $reconcile->invoke(null, $oldFromA, ['revision' => null, 'mismatch' => false]);
$assert(!array_key_exists('planned_qty', $pinnedToOrdinary) && !isset($pinnedToOrdinary['mold_revision_id']), 'finding 3: pinned prefill is cleared on ordinary creation');
$ordinaryOld = ['plan_date' => '2026-12-06', 'planned_qty' => 5, 'product_id' => 8];
$ordinaryAgain = $reconcile->invoke(null, $ordinaryOld, ['revision' => null, 'mismatch' => false]);
$assert(($ordinaryAgain['planned_qty'] ?? null) === 5 && ($ordinaryAgain['plan_date'] ?? '') === '2026-12-06', 'finding 3: ordinary retry keeps its own planning values');

// ── L. Finding 4: retry URL preserves raw identity intent ──
$url = new ReflectionMethod(ProductionPlansController::class, 'revisionAddUrl');
$malformedUrl = (string)$url->invoke(null, ['organization_id' => '10', 'mold_id' => '003', 'mold_revision_id' => 'abc', 'product_id' => '-5']);
parse_str((string)parse_url($malformedUrl, PHP_URL_QUERY), $retryQuery);
$assert(($retryQuery['mold_id'] ?? '') === '003', 'finding 4: retry URL does not normalize valid-looking identity text');
$assert(($retryQuery['mold_revision_id'] ?? '') === 'abc' && ($retryQuery['product_id'] ?? '') === '-5', 'finding 4: retry URL preserves malformed identities for explicit rejection');
$arrayUrl = (string)$url->invoke(null, ['mold_revision_id' => ['21']]);
parse_str((string)parse_url($arrayUrl, PHP_URL_QUERY), $arrayRetryQuery);
$assert(($arrayRetryQuery['mold_revision_id'] ?? '') === '0', 'finding 4: array identity becomes an explicit malformed marker');

// ── M. Finding 5: exact revision read identity ──
$assertThrows(
    static fn() => InjectionMoldingPlanAdmissionService::admit($validData, $entityContext, $allowedScope, $readerFor(array_merge($releasedRevision, ['revision_id' => 99]))),
    RuntimeException::class,
    'identities do not agree',
    'finding 5: reader returning a different revision is rejected'
);

// ── N. Finding 6: typed admission rejection ──
$typedClass = 'Plugins\\ProductionPlans\\Services\\RevisionAdmissionException';
$assert(class_exists($typedClass), 'finding 6: typed admission exception exists');
if (class_exists($typedClass)) {
    $typedRejection = false;
    try {
        InjectionMoldingPlanAdmissionService::admit($validData, $entityContext, $allowedScope, $readerFor(array_merge($releasedRevision, ['status' => 'draft'])));
    } catch (RevisionAdmissionException) {
        $typedRejection = true;
    }
    $assert($typedRejection, 'finding 6: business admission rejection uses the typed exception');
}
$operationalFailure = false;
try {
    InjectionMoldingPlanAdmissionService::admit($validData, $entityContext, $allowedScope, static function (): array {
        throw new PDOException('database unavailable');
    });
} catch (PDOException) {
    $operationalFailure = true;
} catch (Throwable) {
}
$assert($operationalFailure, 'finding 6: operational read failure is not reclassified as admission rejection');
if (class_exists($typedClass)) {
    $assert(!(new PDOException('persist')) instanceof RevisionAdmissionException, 'finding 6: persistence exception type is outside the admission rejection type');
}

// ── O. Raw identity integrity (final correction) ──
$rawPinnedInput = [
    'plan_date' => '2026-12-01',
    'machine_id' => 1,
    'product_id' => '7abc',
    'planned_qty' => 10,
    'runtime' => '',
    'organization_id' => '10',
    'mold_id' => '3',
    'mold_revision_id' => '21',
];
$rawPinned = $sanitize->invoke(null, $rawPinnedInput);
$assert(($rawPinned['product_id'] ?? null) === '7abc', 'raw pinned Product identity is preserved before admission');
$ordinaryRaw = $sanitize->invoke(null, ['plan_date' => '2026-12-01', 'machine_id' => 1, 'product_id' => '7abc', 'planned_qty' => 10, 'runtime' => '']);
$assert(($ordinaryRaw['product_id'] ?? null) === 7, 'ordinary Product identity keeps existing coercion');
$assertThrows(
    static fn() => InjectionMoldingPlanAdmissionService::admit($rawPinned, $entityContext, $allowedScope, $readerFor($releasedRevision)),
    RevisionAdmissionException::class,
    null,
    'sanitizer-to-admission path rejects malformed Product identity'
);
$assert(method_exists(ProductionPlansController::class, 'requiredPlanFieldsValid'), 'a probeable required-field decision exists for raw Product identity');
if (method_exists(ProductionPlansController::class, 'requiredPlanFieldsValid')) {
    $requiredValid = new ReflectionMethod(ProductionPlansController::class, 'requiredPlanFieldsValid');
    $baseRequired = ['plan_date' => '2026-12-01', 'machine_id' => 1, 'planned_qty' => 10];
    $assert($requiredValid->invoke(null, $baseRequired + ['product_id' => '7abc']) === false, 'malformed Product id fails required-field validation');
    $assert($requiredValid->invoke(null, $baseRequired + ['product_id' => '007']) === false, 'non-canonical Product id fails required-field validation');
    $assert($requiredValid->invoke(null, $baseRequired + ['product_id' => ' 7 ']) === false, 'whitespace-padded Product id fails required-field validation');
    $assert($requiredValid->invoke(null, $baseRequired + ['product_id' => ['7']]) === false, 'array Product id fails required-field validation');
    $assert($requiredValid->invoke(null, $baseRequired + ['product_id' => '7']) === true, 'canonical Product id passes required-field validation');
    $assert($requiredValid->invoke(null, $baseRequired + ['product_id' => 7]) === true, 'ordinary integer Product id passes required-field validation');
}

$paddedUrl = (string)$url->invoke(null, ['mold_revision_id' => ' 21 ']);
parse_str((string)parse_url($paddedUrl, PHP_URL_QUERY), $paddedQuery);
$assert(($paddedQuery['mold_revision_id'] ?? '') === ' 21 ', 'retry URL does not trim identity values into validity');
$assumptionUrl = (string)$url->invoke(null, ['ipm_assumptions' => ['yield_pct' => 90]]);
$assert(str_contains($assumptionUrl, 'revision_admission=1'), 'assumptions-only retry preserves pinned intent');
$assumptionResolved = $resolve->invoke(null, ['revision_admission' => '1'], $never, $never);
$assert(($assumptionResolved['mismatch'] ?? false) === true, 'assumptions-only retry is explicitly invalid, not an ordinary form');

$malformedOld = ['organization_id' => '10abc', 'mold_id' => '3', 'mold_revision_id' => '21', 'product_id' => '7', 'planned_qty' => 9];
$malformedReconciled = $reconcile->invoke(null, $malformedOld, ['revision' => $releasedRevision, 'mismatch' => false]);
$assert(!isset($malformedReconciled['planned_qty']), 'malformed old identities are not treated as an equivalent context');
$productMismatchOld = ['organization_id' => 10, 'mold_id' => 3, 'mold_revision_id' => 21, 'product_id' => 8, 'planned_qty' => 9];
$productReconciled = $reconcile->invoke(null, $productMismatchOld, ['revision' => $releasedRevision, 'mismatch' => false]);
$assert(!isset($productReconciled['planned_qty']) && ($productReconciled['product_id'] ?? 0) === 7, 'Product mismatch clears prefill and pins the revision Product');
$exactOld = ['organization_id' => '10', 'mold_id' => '3', 'mold_revision_id' => '21', 'product_id' => '7', 'planned_qty' => 9];
$exactReconciled = $reconcile->invoke(null, $exactOld, ['revision' => $releasedRevision, 'mismatch' => false]);
$assert(($exactReconciled['planned_qty'] ?? null) === 9, 'exact matching identity preserves prefill');
$partialOld = ['organization_id' => 10, 'planned_qty' => 9];
$partialReconciled = $reconcile->invoke(null, $partialOld, ['revision' => $releasedRevision, 'mismatch' => false]);
$assert(!isset($partialReconciled['planned_qty']), 'partial old identity is not treated as ordinary or equivalent');

// ── P. Assumptions-only retry intent through the real submission path ──
$assumptionsOnlyInput = [
    'plan_date' => '2026-12-01',
    'machine_id' => 2,
    'product_id' => '7',
    'planned_qty' => 11,
    'runtime' => '',
    'ipm_assumptions' => ['yield_pct' => 90],
];
$assumptionsOnlySanitized = $sanitize->invoke(null, $assumptionsOnlyInput);
$assumptionsOnlyUrl = (string)$url->invoke(null, $assumptionsOnlySanitized);
parse_str((string)parse_url($assumptionsOnlyUrl, PHP_URL_QUERY), $assumptionsOnlyQuery);
$assert(($assumptionsOnlyQuery['revision_admission'] ?? '') === '1', 'assumptions-only sanitized submission keeps revision intent in the retry URL');
$assumptionsOnlyResolved = $resolve->invoke(null, $assumptionsOnlyQuery, $never, $never);
$assert(($assumptionsOnlyResolved['mismatch'] ?? false) === true && ($assumptionsOnlyResolved['revision'] ?? null) === null, 'assumptions-only retry resolves as explicitly invalid, not ordinary');
$assumptionsOnlyReconciled = $reconcile->invoke(null, $assumptionsOnlySanitized, $assumptionsOnlyResolved);
$assert(!isset($assumptionsOnlyReconciled['planned_qty'], $assumptionsOnlyReconciled['product_id'], $assumptionsOnlyReconciled['ipm_assumptions']), 'assumptions-only prefill cannot carry into ordinary creation');
$ordinaryUnaffected = $reconcile->invoke(null, ['plan_date' => '2026-12-07', 'product_id' => 8, 'planned_qty' => 3], ['revision' => null, 'mismatch' => false]);
$assert(($ordinaryUnaffected['planned_qty'] ?? null) === 3 && ($ordinaryUnaffected['product_id'] ?? null) === 8, 'ordinary prefill remains compatible');

echo "\nPlan-revision admission behavioral probe: {$passed} passed, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
