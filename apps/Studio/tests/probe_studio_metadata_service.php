<?php
declare(strict_types=1);

/**
 * Database-free characterization probe for the 3C-01 Studio metadata
 * extraction. Compares the retained GuiStudioService facade with the
 * extracted StudioMetadataService and covers normal, missing and malformed
 * template inputs.
 */

$root = dirname(__DIR__, 3);
define('APP_ROOT', $root);
require_once $root . '/apps/Studio/Services/StudioMetadataService.php';
require_once $root . '/apps/Studio/Services/GuiStudioService.php';

use Apps\Studio\Services\GuiStudioService;
use Apps\Studio\Services\StudioMetadataService;

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label) use (&$passed, &$failed): void {
    echo ($condition ? 'PASS: ' : 'FAIL: ') . $label . "\n";
    $condition ? $passed++ : $failed++;
};

// ── Normal templates ──
$templates = StudioMetadataService::loadTemplates();
$check(count($templates) === 6, 'six templates are loaded');
$check($templates['app_manifest'] === (string)file_get_contents(APP_ROOT . '/apps/Studio/Templates/app_manifest.placeholder.json'), 'template content matches the canonical file');
$check($templates['studio_project'] !== '', 'studio project template is non-empty');
$check($templates === GuiStudioService::loadTemplates(), 'facade parity: loadTemplates');

$check(StudioMetadataService::studioProjectModel() === GuiStudioService::studioProjectModel(), 'facade parity: studioProjectModel');
$projectModel = StudioMetadataService::studioProjectModel();
$check(is_array($projectModel['project']) && $projectModel['storage'] === 'session_only' && $projectModel['writes_enabled'] === false, 'project model stays session-only and non-writing');

$check(StudioMetadataService::templateLibrary() === GuiStudioService::templateLibrary(), 'facade parity: templateLibrary');
$check(StudioMetadataService::templateLibrary() !== [], 'template registry yields at least one template');

$check(StudioMetadataService::draftLifecycle() === GuiStudioService::draftLifecycle(), 'facade parity: draftLifecycle');
$check(count(StudioMetadataService::draftLifecycle()) === 9, 'draft lifecycle exposes nine states');

// ── Missing files ──
$fixture = sys_get_temp_dir() . '/studio-meta-' . bin2hex(random_bytes(4));
mkdir($fixture . '/Templates', 0775, true);
$check(StudioMetadataService::readTemplateFile($fixture, '/Templates/', 'missing.json') === '', 'missing template file yields the empty-string fallback');

// ── Malformed JSON ──
$check(StudioMetadataService::decodeTemplateObject('{not-json') === [], 'malformed JSON yields the empty-array fallback');
$check(StudioMetadataService::decodeTemplateObject('') === [], 'empty content yields the empty-array fallback');
$check(StudioMetadataService::decodeTemplateObject('{"templates":[{"id":1}]}') !== [], 'valid JSON object is decoded');

file_put_contents($fixture . '/Templates/bad.json', '{not-json');
$rawBad = StudioMetadataService::readTemplateFile($fixture, '/Templates/', 'bad.json');
$check($rawBad === '{not-json' && StudioMetadataService::decodeTemplateObject($rawBad) === [], 'malformed template file falls back safely');

// Cleanup
unlink($fixture . '/Templates/bad.json');
rmdir($fixture . '/Templates');
rmdir($fixture);

// ── Project identity and template inference (3C-02) ──
$facadeHelper = static function (string $method, array $args): mixed {
    return (new ReflectionMethod(GuiStudioService::class, $method))->invoke(null, ...$args);
};
$explicitDraft = ['app_manifest' => ['audit' => ['draft_id' => ' D-1 ']]];
$check(StudioMetadataService::studioProjectId($explicitDraft, 'app', 'mod') === 'D-1', 'explicit draft id is trimmed and reused as project id');
$deterministicProject = StudioMetadataService::studioProjectId([], 'app', 'mod');
$check($deterministicProject === 'studio_project:' . substr(sha1('app:mod'), 0, 12), 'missing draft id yields a deterministic project id');
$check(StudioMetadataService::studioProjectId([], '', '') === 'studio_project:' . substr(sha1('draft_app:draft_module'), 0, 12), 'empty keys fall back to draft app/module');
$check(StudioMetadataService::studioDraftId([], 'studio_project:abc') === 'studio_draft:' . substr(sha1('studio_project:abc:draft'), 0, 12), 'missing draft id yields a deterministic draft id');
$check(StudioMetadataService::studioDraftId($explicitDraft, 'studio_project:abc') === 'D-1', 'explicit draft id wins for draft id');
$check(StudioMetadataService::inferAppTemplate(['app_manifest' => ['app' => ['app_taxonomy' => ' SYSTEM_APP ']]]) === 'system_app', 'system taxonomy infers the system app template');
$check(StudioMetadataService::inferAppTemplate(['app_manifest' => ['app' => ['app_taxonomy' => 'business_app']]]) === 'business_app', 'business taxonomy infers the business app template');
$check(StudioMetadataService::inferAppTemplate([]) === 'business_app', 'missing taxonomy defaults to business app');
$check($facadeHelper('inferAppTemplate', [[]]) === 'business_app', 'facade parity: inferAppTemplate');

foreach ([
    ['dashboard', 'dashboard_module'],
    [' QUEUE ', 'queue_workflow_module'],
    ['workflow', 'queue_workflow_module'],
    ['queue_workflow', 'queue_workflow_module'],
    ['crud', 'crud_module'],
    ['', 'crud_module'],
] as [$moduleType, $expectedTemplate]) {
    $check(StudioMetadataService::inferModuleTemplate(['module_manifest' => ['module' => ['module_type' => $moduleType]]]) === $expectedTemplate, "module type '{$moduleType}' infers {$expectedTemplate}");
}
$check($facadeHelper('inferModuleTemplate', [['module_manifest' => ['module' => ['module_type' => 'dashboard']]]]) === 'dashboard_module', 'facade parity: inferModuleTemplate');

foreach ([
    [['view_definition' => ['view' => ['view_kind' => 'FORM']]], 'form_view'],
    [['view_definition' => ['view' => ['view_kind' => 'detail']]], 'detail_view'],
    [['view_definition' => ['layout' => ['kind' => 'detail']]], 'detail_view'],
    [['view_definition' => ['view' => ['view_kind' => 'grid']]], 'table_view'],
    [[], 'table_view'],
] as [$viewPayload, $expectedView]) {
    $check(StudioMetadataService::inferViewTemplate($viewPayload) === $expectedView, "view kind infers {$expectedView}");
}
$check($facadeHelper('inferViewTemplate', [[]]) === 'table_view', 'facade parity: inferViewTemplate');

// ── Shared metadata helpers and artifact-type constant (3C-03a) ──
$helperCases = [
    'studly:abc-def_ghi' => ['studlyPathSegment', ['abc-def_ghi']],
    'studly:draft' => ['studlyPathSegment', ['DraftApp']],
    'studly:empty' => ['studlyPathSegment', ['']],
    'studly:numeric' => ['studlyPathSegment', ['123 xyz']],
    'artifact:full' => ['artifactId', ['view', 'app', 'mod', 'apps/App/View.php']],
    'artifact:none' => ['artifactId', ['view', '', '', '']],
    'artifact:no-module' => ['artifactId', ['app', 'App', '', 'apps/App/manifest.json']],
    'zone:view' => ['customizationZone', ['view', true, true]],
    'zone:permission' => ['customizationZone', ['permission', true, true]],
    'zone:app' => ['customizationZone', ['app', true, true]],
    'zone:unsafe' => ['customizationZone', ['view', false, true]],
    'zone:unsupported' => ['customizationZone', ['view', true, false]],
    'drift:clean' => ['interpretDrift', ['clean']],
    'drift:modified' => ['interpretDrift', ['modified']],
    'drift:external' => ['interpretDrift', ['external']],
    'drift:unmanaged' => ['interpretDrift', ['unmanaged']],
    'drift:conflict' => ['interpretDrift', ['conflict']],
    'drift:unknown' => ['interpretDrift', ['weird']],
    'scope:app' => ['targetOwnedByScope', ['apps/Manufacturing/X.php', 'Manufacturing', '']],
    'scope:module-match' => ['targetOwnedByScope', ['apps/Manufacturing/modules/ProductionEntries/a.php', 'Manufacturing', 'ProductionEntries']],
    'scope:module-other' => ['targetOwnedByScope', ['apps/Manufacturing/modules/Other/a.php', 'Manufacturing', 'ProductionEntries']],
    'scope:package' => ['targetOwnedByScope', ['packages/dry-run/x', 'Anything', '']],
    'scope:outside' => ['targetOwnedByScope', ['other/x', 'App', '']],
];
$throughFacade = [];
$throughService = [];
foreach ($helperCases as $helperLabel => [$helperMethod, $helperArgs]) {
    $throughFacade[$helperLabel] = method_exists(GuiStudioService::class, $helperMethod)
        ? $facadeHelper($helperMethod, $helperArgs)
        : StudioMetadataService::$helperMethod(...$helperArgs);
    $throughService[$helperLabel] = StudioMetadataService::$helperMethod(...$helperArgs);
}
$check(hash('sha256', json_encode($throughFacade)) === 'aafdf6514002446ba7a934af613a6023e8e0565a8fb6c33a13c0157a90d48726', 'facade helper outputs match the pinned pre-extraction characterization');
$check($throughFacade === $throughService, 'facade and service helper outputs are identical');
$check(GuiStudioService::artifactTypes() === StudioMetadataService::ARTIFACT_TYPES && count(StudioMetadataService::ARTIFACT_TYPES) === 13, 'artifact type constant and public accessor remain identical');
$check(hash('sha256', json_encode(GuiStudioService::artifactTypes())) === '8040db13848cf16908a75f00502fcbb23c573b208621bf6b825bc9d891056d55', 'artifact type payload matches the pinned pre-extraction hash');

// ── Compile-plan extraction (3C-03b) ──
require_once APP_ROOT . '/apps/Studio/Services/StudioCompilePlanService.php';
$compileFixtures = [
    'empty' => [],
    'complete' => [
        'app_manifest' => ['app' => ['app_key' => 'Manufacturing', 'app_taxonomy' => 'business_app']],
        'module_manifest' => ['module' => ['module_key' => 'ProductionEntries', 'module_type' => 'workflow']],
        'view_definition' => ['view' => ['route_path' => '/apps/manufacturing/production-entries', 'view_key' => 'add', 'view_kind' => 'form']],
        'navigation_definition' => ['navigation' => ['url' => '/u/lazydeepak/production', 'key' => 'production_nav']],
    ],
    'missing_target' => [
        'app_manifest' => ['app' => ['app_key' => 'NoSuchApp', 'app_taxonomy' => 'weird']],
        'module_manifest' => ['module' => ['module_key' => 'GhostModule', 'module_type' => 'weird']],
        'view_definition' => ['view' => ['view_key' => 'ghost', 'view_kind' => 'weird']],
    ],
    'system_dashboard' => [
        'app_manifest' => ['app' => ['app_key' => 'Platform', 'app_taxonomy' => ' SYSTEM_APP ']],
        'module_manifest' => ['module' => ['module_key' => 'Organization', 'module_type' => 'dashboard']],
        'view_definition' => ['layout' => ['kind' => 'detail']],
    ],
];
$facadePlans = [];
$servicePlans = [];
foreach ($compileFixtures as $compileLabel => $compileDecoded) {
    $facadePlans[$compileLabel] = GuiStudioService::buildCompilePlan($compileDecoded);
    $servicePlans[$compileLabel] = \Apps\Studio\Services\StudioCompilePlanService::buildCompilePlan($compileDecoded);
}
$check($facadePlans === $servicePlans, 'facade and compile service outputs are identical for every fixture');
$check(hash('sha256', json_encode($facadePlans)) === '0fc055e2bd0b4f427563e42b4d34752956955382bee0b7ac6fd08b23da1d5947', 'compile plan output matches the pinned pre-extraction characterization');
$check($facadePlans === array_map(static fn(array $d): array => GuiStudioService::buildCompilePlan($d), $compileFixtures), 'compile plan output is deterministic across repeated runs');
$check(count($facadePlans['empty']) === 15 && count($facadePlans['complete']) === 15, 'every fixture keeps the 15-key plan contract');

// ── Diff view-model projection (3C-04) ──
require_once APP_ROOT . '/apps/Studio/Services/StudioDiffViewModelService.php';
$viewModelInputs = [];
foreach ($compileFixtures as $compileLabel => $compileDecoded) {
    $viewModelInputs[$compileLabel] = GuiStudioService::buildCompilePlan($compileDecoded);
}
$viewModelInputs['malformed_artifacts'] = ['artifacts' => 'not-an-array'];
$viewModelInputs['mixed_artifacts'] = ['artifacts' => [
    null,
    'x',
    ['artifact_type' => 'view', 'target_path' => 'apps/X/Views/a.php', 'risk_level' => 'high', 'change_type' => 'update', 'drift_status' => 'modified', 'ownership_scope' => 'unmanaged'],
    ['artifact_id' => 'artifact:route', 'artifact_type' => 'route', 'target_path' => '', 'risk_level' => 'blocked', 'change_type' => 'conflict', 'drift_status' => 'external', 'ownership_scope' => 'external', 'risk_meta' => ['risk_score' => 42, 'dominant_reason' => 'x'], 'drift_interpretation' => ['origin' => 'runtime', 'control' => 'unmanaged', 'state' => 'diverged']],
]];
$facadeViewModels = [];
$serviceViewModels = [];
foreach ($viewModelInputs as $viewModelLabel => $viewModelPlan) {
    $facadeViewModels[$viewModelLabel] = GuiStudioService::buildDiffViewModel($viewModelPlan);
    $serviceViewModels[$viewModelLabel] = \Apps\Studio\Services\StudioDiffViewModelService::buildDiffViewModel($viewModelPlan);
}
$check($facadeViewModels === $serviceViewModels, 'diff view-model facade and service outputs are identical');
$check(hash('sha256', json_encode($facadeViewModels)) === '9a220298fc45ac67cfafeebab224ba4d158df807818d8a8b245406f30ca70cc5', 'diff view model matches the pinned pre-extraction characterization');
$check($facadeViewModels === array_map(static fn(array $p): array => GuiStudioService::buildDiffViewModel($p), $viewModelInputs), 'diff view model is deterministic across repeated runs');
$ownershipFilters = (array)($facadeViewModels['mixed_artifacts']['filters']['ownership'] ?? []);
$check(in_array('EXTERNAL', $ownershipFilters, true), 'ownership filtering presents external artifacts');
$check(count((array)($facadeViewModels['empty']['groups'] ?? [])) > 0 && ($facadeViewModels['malformed_artifacts']['summary']['total_artifacts'] ?? -1) === 0, 'empty and malformed inputs produce stable fallbacks without notices');

$displayCases = ['', 'draft_app', 'Manufacturing App', 'abc-def_ghi', '123 xyz'];
$displayValues = [];
foreach ($displayCases as $displayKey) {
    $displayValues[$displayKey] = StudioMetadataService::displayName($displayKey);
}
$check(hash('sha256', json_encode($displayValues)) === '033c1c6f27b301c7263133300ffb14240bcaeb9485b238cac867bd6d45b7f1ca', 'shared displayName matches the pinned pre-extraction characterization');
foreach ($displayCases as $displayKey) {
    $check($facadeHelper('displayName', [$displayKey]) === $displayValues[$displayKey], 'displayName facade parity for ' . ($displayKey === '' ? '(empty)' : $displayKey));
}

// ── Next-action computation (3C-05) ──
require_once APP_ROOT . '/apps/Studio/Services/StudioNextActionService.php';
$nextTask = static fn(array $overrides): array => array_merge(['id' => 1, 'status' => 'draft', 'is_overdue' => false, 'is_delayed' => false, 'title' => 'T'], $overrides);
$nextFixtures = [
    'qc_mixed' => ['qc', [$nextTask(['id' => 1, 'status' => 'in_progress', 'is_overdue' => true]), $nextTask(['id' => 2, 'status' => 'completed']), $nextTask(['id' => 3, 'status' => 'approved']), $nextTask(['id' => 4])]],
    'operator_mixed' => ['operator', [$nextTask(['id' => 5, 'status' => 'in_progress']), $nextTask(['id' => 6, 'status' => 'completed']), $nextTask(['id' => 7, 'status' => 'approved'])]],
    'blocked_chain' => ['qc', [$nextTask(['id' => 10, 'status' => 'in_progress']), $nextTask(['id' => 11, 'status' => 'completed']), $nextTask(['id' => 12, 'status' => 'approved']), $nextTask(['id' => 13])]],
    'empty' => ['operator', []],
    'unknown_role' => ['weird', [$nextTask(['id' => 1, 'status' => 'in_progress']), $nextTask(['id' => 2, 'status' => 'completed'])]],
    'minimal_entries' => ['qc', [['is_overdue' => false, 'is_delayed' => false], ['is_overdue' => false, 'is_delayed' => false, 'status' => 'completed']]],
    'two_task_pair' => ['qc', [$nextTask(['id' => 20, 'status' => 'in_progress']), $nextTask(['id' => 21, 'status' => 'completed'])]],
];
$facadeNext = [];
$serviceNext = [];
foreach ($nextFixtures as $nextLabel => [$nextRole, $nextTasks]) {
    $facadeNext[$nextLabel] = GuiStudioService::computeNextBestAction($nextRole, $nextTasks);
    $serviceNext[$nextLabel] = \Apps\Studio\Services\StudioNextActionService::computeNextBestAction($nextRole, $nextTasks);
}
$check($facadeNext === $serviceNext, 'next-action facade and service outputs are identical');
$check(hash('sha256', json_encode($facadeNext)) === '56df4ae40255efe0f52e2e5e812829f9809b72661df891ef1f1a4ebf1e046ccf', 'next-action output matches the pinned pre-extraction characterization');
$check($facadeNext === array_map(static fn(array $fixture): array => GuiStudioService::computeNextBestAction($fixture[0], $fixture[1]), $nextFixtures), 'next-action output is deterministic across repeated runs');
$check(($facadeNext['blocked_chain']['blocked_downstream_count'] ?? 0) > 0, 'downstream blocking chains are counted');
$check(($facadeNext['empty']['reason'] ?? '') === 'no_tasks' && ($facadeNext['empty']['blocked_downstream_count'] ?? -1) === 0, 'empty input returns the stable no-task fallback');

// ── Validation extraction and generated identity (3C-06) ──
require_once APP_ROOT . '/apps/Studio/Services/StudioValidationService.php';
$validationBase = [
    'app_manifest' => ['app' => ['app_key' => 'DemoApp', 'app_taxonomy' => 'business_app']],
    'module_manifest' => ['module' => ['module_key' => 'DemoModule', 'module_type' => 'crud']],
    'view_definition' => ['view' => ['view_key' => 'list', 'view_kind' => 'table'], 'layout' => ['kind' => 'table']],
    'navigation_definition' => ['navigation' => ['key' => 'demo_nav', 'url' => '/apps/demo']],
];
$validationVariants = [
    'empty' => [],
    'valid' => $validationBase,
    'missing_app' => ['module_manifest' => $validationBase['module_manifest'], 'view_definition' => $validationBase['view_definition']],
    'contradictory' => array_merge($validationBase, ['app_manifest' => ['app' => ['app_key' => 'A', 'app_taxonomy' => 'weird']], 'module_manifest' => ['module' => ['module_key' => 'B', 'module_type' => 'weird']]]),
    'unsupported_view' => array_merge($validationBase, ['view_definition' => ['view' => ['view_kind' => 'weird']]]),
    'unsafe_nav' => array_merge($validationBase, ['navigation_definition' => ['navigation' => ['url' => '//evil.example/x']]]),
    'layout_fallback' => ['view_definition' => ['layout' => ['kind' => 'form']]],
    'null_entries' => ['view_definition' => ['view' => null], 'navigation_definition' => ['navigation' => null]],
];
$validationWarnings = 0;
set_error_handler(static function (int $no, string $str) use (&$validationWarnings): bool {
    $validationWarnings++;
    return true;
});
$validationFacade = [];
foreach ($validationVariants as $validationLabel => $validationBundle) {
    $validationFacade[$validationLabel] = GuiStudioService::validateBundle($validationBundle);
}
restore_error_handler();
set_error_handler(static fn(): bool => true);
$validationService = [];
foreach ($validationVariants as $validationLabel => $validationBundle) {
    $validationService[$validationLabel] = \Apps\Studio\Services\StudioValidationService::validateBundle($validationBundle);
}
restore_error_handler();
$check($validationFacade === $validationService, 'validation facade and service outputs are identical');
$check(hash('sha256', json_encode($validationFacade)) === 'c0be75b42d9dc37c5f5a405bc2046c50e6e215c4274547906e1e0fd90be25346', 'validation output matches the pinned pre-extraction characterization');
$check($validationWarnings > 0, 'pre-existing array-to-string warning is preserved rather than silently altered');
$generatedKeyValues = [];
foreach ([['DemoApp', 'DemoModule'], ['', ''], ['weird/../path', 'x y'], ['123', '456']] as $generatedPair) {
    $generatedKeyValues[] = StudioMetadataService::generatedKey($generatedPair[0]);
}
$check(hash('sha256', json_encode($generatedKeyValues)) === 'd8387dbecdad38da3d42bac89b6bcde98d3cc3fcb8d664e847b606106d10c534', 'shared generated identity matches the pinned pre-extraction characterization');
$check($facadeHelper('generatedKey', ['DemoApp']) === 'demoapp', 'generatedKey facade delegate remains compatible with existing callers');

echo "\nStudio metadata characterization: {$passed} passed, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
