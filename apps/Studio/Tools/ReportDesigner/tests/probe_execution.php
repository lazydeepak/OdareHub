<?php

declare(strict_types=1);

/**
 * Database-free probe for OH-STUDIO-UNIVERSAL-REPORT-DESIGNER-01.
 *
 * Exercises the executable boundary that can run without a database:
 * early denial before any lookup, CSV formula neutralization, the IPM
 * provider's non-engineering field catalog and organization-required
 * failure. Source assertions pin re-authorization on every execution,
 * field/sort allowlists, the bounded row cap and the shared authorization
 * path for preview and export. Authorized row production, cross-organization
 * isolation and changed permissions need the live database and are qualified
 * as unverified.
 */

$root = dirname(__DIR__, 5);
define('APP_ROOT', $root);
require_once $root . '/apps/Studio/Services/ReportRuntimeService.php';
require_once $root . '/apps/Manufacturing/modules/ProductionPlans/Services/ProductionPlanReportDesignerProvider.php';
require_once $root . '/apps/Manufacturing/modules/ProductionEntries/Services/ProductionEntryReportDesignerProvider.php';
require_once $root . '/apps/Manufacturing/modules/QCEntries/Services/QcReportDesignerProvider.php';
require_once $root . '/apps/Studio/Tools/ReportDesigner/Services/ReportDesignerSourceCatalogService.php';
require_once $root . '/app/Core/helpers.php';
require_once $root . '/platform/Reports/ReportDefinitionValidator.php';

use Apps\Studio\Services\ReportRuntimeService;
use Apps\Studio\Tools\ReportDesigner\Services\ReportDesignerSourceCatalogService;
use Platform\Reports\ReportDefinitionValidator;
use Plugins\ProductionEntries\Services\ProductionEntryReportDesignerProvider;
use Plugins\QCEntries\Services\QcReportDesignerProvider;
use Plugins\ProductionPlans\Services\ProductionPlanReportDesignerProvider;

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

// --- Early denial before any source lookup ---
$empty = ReportRuntimeService::execute([], ['id' => 1]);
$check(
    ($empty['ok'] ?? true) === false && ($empty['errors'][0] ?? '') === 'A report source is required.',
    'empty definition is denied before lookup'
);
$multiSource = ReportRuntimeService::execute(['selected_sources' => ['manufacturing.production_plans.next_two_weeks', 'manufacturing.qcentries.overview']], ['id' => 1]);
$check(
    ($multiSource['ok'] ?? true) === false && str_contains((string)($multiSource['errors'][0] ?? ''), 'exactly one source'),
    'multiple sources are rejected at execution instead of silently running the first source (E1)'
);
$noUser = ReportRuntimeService::execute(['selected_sources' => ['some.report']], null);
$check(
    ($noUser['ok'] ?? true) === false && ($noUser['errors'][0] ?? '') === 'An authenticated report user is required.',
    'missing user is denied before source lookup'
);

// --- CSV safety (actual function) ---
$check(ReportRuntimeService::csvSafeText('=SUM(A1)') === "'=SUM(A1)", 'formula text is neutralized');
$check(ReportRuntimeService::csvSafeText('-2+3') === "'-2+3", 'signed formula text is neutralized');
$check(ReportRuntimeService::csvSafeText('Normal part') === 'Normal part', 'ordinary text is unchanged');
$check(ReportRuntimeService::csvSafeText('  @cmd') === "'  @cmd", 'space-prefixed trigger is neutralized');

// --- IPM pilot provider (actual function) ---
$fields = ProductionPlanReportDesignerProvider::fields();
$check(
    isset($fields['plan_id'], $fields['plan_date'], $fields['machine_no'], $fields['parts_number'], $fields['planned_qty'], $fields['status']),
    'IPM provider exposes the schedule report fields'
);
$check(
    !isset($fields['organization_id']) && !isset($fields['machine_id']) && !isset($fields['product_id']) && !isset($fields['added_by']),
    'IPM provider excludes engineering and identity fields'
);
$noOrg = ProductionPlanReportDesignerProvider::provide(['organization_id' => 0]);
$check(
    ($noOrg['ok'] ?? true) === false && $noOrg['rows'] === [],
    'IPM provider fails closed without an organization'
);
$noFilters = ProductionPlanReportDesignerProvider::provide(['organization_id' => 0, 'filters' => ['machine_id' => 3]]);
$check(($noFilters['ok'] ?? true) === false, 'IPM provider rejects invalid context without querying');

// --- Production Entries pilot provider (actual function) ---
$peFields = ProductionEntryReportDesignerProvider::fields();
$check(
    isset($peFields['production_plan_id'], $peFields['plan_date'], $peFields['planned_qty'], $peFields['status'],
        $peFields['machine_id'], $peFields['product_id'], $peFields['parts_number'], $peFields['posted_good_qty'],
        $peFields['posted_rejected_qty'], $peFields['posted_entry_count'], $peFields['incomplete_entry_count']),
    'Production Entries provider exposes plan actuals and references'
);
$check(
    !isset($peFields['organization_id']) && !isset($peFields['created_by']) && !isset($peFields['produced_qty']),
    'Production Entries provider omits organization and raw entry identity fields'
);
foreach ([
    [['from' => '2026-13-01'], 'nonexistent calendar date'],
    [['from' => '2026-12-10', 'to' => '2026-12-01'], 'reversed period'],
    [['from' => '2020-01-01', 'to' => '2026-12-21'], 'oversized period'],
    [['from' => '2026/12/01'], 'non-canonical date'],
] as [$badFilters, $label]) {
    $bad = ProductionEntryReportDesignerProvider::provide(['organization_id' => 1, 'filters' => $badFilters]);
    $check(
        ($bad['ok'] ?? true) === false && ($bad['errors'][0] ?? '') === 'Invalid production date filter.',
        'Production Entries rejects ' . $label
    );
}
$peNoUser = ProductionEntryReportDesignerProvider::provide(['organization_id' => 1, 'filters' => ['from' => '2026-12-01', 'to' => '2026-12-21']]);
$check(
    ($peNoUser['ok'] ?? true) === false && ($peNoUser['errors'][0] ?? '') === 'An authenticated user is required.',
    'Production Entries requires an authenticated user before membership work'
);
$peManifest = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionEntries/plugin.json');
$check(
    str_contains($peManifest, 'ProductionEntryReportDesignerProvider'),
    'Production Entries report declares its module-owned designer provider'
);

// --- Executed scoping cases through the injected boundary seams ---
$fixtureFields = [
    'plan_id' => ['label' => 'Plan ID', 'type' => 'int'],
    'plan_date' => ['label' => 'Plan date', 'type' => 'date'],
    'machine_name' => ['label' => 'Machine', 'type' => 'text'],
];
$fixtureRows = [
    ['plan_id' => 2, 'plan_date' => '2026-12-02', 'machine_name' => 'B', 'secret' => 'hidden'],
    ['plan_id' => 1, 'plan_date' => '2026-12-01', 'machine_name' => 'A', 'secret' => 'hidden'],
];
$fixtureDefinition = [
    'selected_sources' => ['manufacturing.production_plans.next_two_weeks'],
    'selected_fields' => [['key' => 'plan_id'], ['key' => 'plan_date']],
    'context_inputs' => ['organization_id' => 5],
    'presentation_configuration' => ['sort_key' => 'plan_id'],
];
$fixtureReport = [
    'report_key' => 'manufacturing.production_plans.next_two_weeks',
    'module' => 'ProductionPlans',
    'permission' => 'workflow.production_plan.approve',
    'provider' => 'Plugins\\ProductionPlans\\Services\\ProductionPlanReportDesignerProvider::provide',
];
$providerCalls = 0;
$fixtureSeams = static function (bool $authorized, bool $member = true, int $contextOrg = 5, array $rows = []) use (&$providerCalls, $fixtureReport, $fixtureFields, $fixtureRows): array {
    return [
        'report' => $fixtureReport,
        'module_active' => static fn (string $module): bool => true,
        'authorize' => static fn (string $permission, ?array $actor): bool => $authorized,
        'membership' => static fn (int $org, array $actor): array => ['allowed' => $member, 'organization_id' => $member ? $contextOrg : 0],
        'provider' => static function (string $class, string $method, array $context) use (&$providerCalls, $fixtureFields, $fixtureRows, $rows): array {
            $providerCalls++;
            return ['ok' => true, 'errors' => [], 'fields' => $fixtureFields, 'rows' => $rows !== [] ? $rows : $fixtureRows, 'meta' => []];
        },
    ];
};
$fixtureUser = ['id' => 7, 'role' => 'qc_leader'];

$allowed = ReportRuntimeService::execute($fixtureDefinition, $fixtureUser, [], $fixtureSeams(true));
$check($allowed['ok'] === true && count($allowed['rows']) === 2, 'permitted access produces rows');
$check(array_keys($allowed['rows'][0]) === ['plan_id', 'plan_date'], 'only permitted fields are projected');
$check(array_column($allowed['rows'], 'plan_id') === [1, 2], 'permitted sorting is applied');

$providerCalls = 0;
$denied = ReportRuntimeService::execute($fixtureDefinition, $fixtureUser, [], $fixtureSeams(false));
$check($denied['ok'] === false && $denied['rows'] === [], 'denied report permission produces no rows');
$check($providerCalls === 0, 'denied access never invokes the module provider');

$crossOrg = ReportRuntimeService::execute($fixtureDefinition, $fixtureUser, [], $fixtureSeams(true, true, 6));
$check($crossOrg['ok'] === false, 'cross-organization membership is rejected');
$unresolved = ReportRuntimeService::execute($fixtureDefinition, $fixtureUser, [], $fixtureSeams(true, false));
$check($unresolved['ok'] === false, 'unresolved membership is rejected');

$restricted = $fixtureDefinition;
$restricted['selected_fields'][] = ['key' => 'secret'];
$check(
    ReportRuntimeService::execute($restricted, $fixtureUser, [], $fixtureSeams(true))['ok'] === false,
    'restricted field is rejected even when the provider returns it'
);

$before = ReportRuntimeService::execute($fixtureDefinition, $fixtureUser, [], $fixtureSeams(true));
$after = ReportRuntimeService::execute($fixtureDefinition, $fixtureUser, [], $fixtureSeams(false));
$check(
    $before['ok'] === true && $after['ok'] === false,
    'the same saved definition is re-evaluated after a permission change'
);

$manyRows = array_fill(0, 600, ['plan_id' => 1, 'plan_date' => '2026-12-01', 'machine_name' => 'A']);
$bounded = ReportRuntimeService::execute($fixtureDefinition, $fixtureUser, [], $fixtureSeams(true, true, 5, $manyRows));
$check(
    count($bounded['rows']) === ReportRuntimeService::MAX_ROWS && $bounded['meta']['truncated'] === true,
    'results are bounded and truncation is disclosed'
);

$invalid = ReportRuntimeService::execute($fixtureDefinition, $fixtureUser, [], [
    'report' => $fixtureReport,
    'module_active' => static fn (string $module): bool => true,
    'authorize' => static fn (string $permission, ?array $actor): bool => true,
    'membership' => static fn (int $org, array $actor): array => ['allowed' => true, 'organization_id' => 5],
    'provider' => static fn (string $class, string $method, array $context): array => ['ok' => false, 'errors' => ['Invalid machine filter.'], 'fields' => [], 'rows' => []],
]);
$check(
    $invalid['ok'] === false && str_contains((string)($invalid['errors'][0] ?? ''), 'Invalid machine filter'),
    'invalid filters fail through the provider contract'
);

$preview = ReportRuntimeService::execute($fixtureDefinition, $fixtureUser, [], $fixtureSeams(true));
$export = ReportRuntimeService::execute($fixtureDefinition, $fixtureUser, [], $fixtureSeams(true));
$check(
    $preview['rows'] === $export['rows'] && $preview['fields'] === $export['fields'],
    'preview and export share identical authorized results'
);

$disabledSeams = $fixtureSeams(true);
$disabledSeams['module_active'] = static fn (string $module): bool => false;
$disabled = ReportRuntimeService::execute($fixtureDefinition, $fixtureUser, [], $disabledSeams);
$check(
    $disabled['ok'] === false && str_contains((string)($disabled['errors'][0] ?? ''), 'inactive'),
    'a disabled module is rejected at execution time'
);

$badSort = $fixtureDefinition;
$badSort['presentation_configuration'] = ['sort_key' => 'secret'];
$check(
    ReportRuntimeService::execute($badSort, $fixtureUser, [], $fixtureSeams(true))['ok'] === false,
    'a sort field outside the allowlist is rejected'
);

// --- Production Entries source through the authorizing runtime ---
$peReport = [
    'report_key' => ProductionEntryReportDesignerProvider::REPORT_KEY,
    'module' => 'ProductionEntries',
    'permission' => 'app.manufacturing.access',
    'provider' => 'Plugins\\ProductionEntries\\Services\\ProductionEntryReportDesignerProvider::provide',
];
$peDefinition = $fixtureDefinition;
$peDefinition['selected_sources'] = [ProductionEntryReportDesignerProvider::REPORT_KEY];
$peSeams = static function (bool $authorized, bool $member = true, bool $moduleActive = true) use ($peReport, $fixtureFields, $fixtureRows): array {
    return [
        'report' => $peReport,
        'module_active' => static fn (string $module): bool => $moduleActive,
        'authorize' => static fn (string $permission, ?array $actor): bool => $authorized,
        'membership' => static fn (int $org, array $actor): array => ['allowed' => $member, 'organization_id' => $member ? 5 : 0],
        'provider' => static fn (string $class, string $method, array $context): array => [
            'ok' => true, 'errors' => [], 'fields' => $fixtureFields, 'rows' => $fixtureRows, 'meta' => [],
        ],
    ];
};
$check(
    ReportRuntimeService::execute($peDefinition, $fixtureUser, [], $peSeams(true))['ok'] === true,
    'Production Entries source is permitted for an authorized in-scope user'
);
$check(
    ReportRuntimeService::execute($peDefinition, $fixtureUser, [], $peSeams(true, false))['ok'] === false,
    'Production Entries source is denied cross-organization'
);
$check(
    ReportRuntimeService::execute($peDefinition, $fixtureUser, [], $peSeams(false))['ok'] === false,
    'Production Entries source is denied after permission revocation'
);
$check(
    ReportRuntimeService::execute($peDefinition, $fixtureUser, [], $peSeams(true, true, false))['ok'] === false,
    'Production Entries source is denied when the module is disabled'
);
$peRestricted = $peDefinition;
$peRestricted['selected_fields'][] = ['key' => 'created_by'];
$check(
    ReportRuntimeService::execute($peRestricted, $fixtureUser, [], $peSeams(true))['ok'] === false,
    'Production Entries source rejects restricted fields'
);

// --- QC Entries pilot provider (actual function) ---
$qcFields = QcReportDesignerProvider::fields();
$check(
    isset($qcFields['inspection_at'], $qcFields['quality_state'], $qcFields['checked_qty'],
        $qcFields['pass_qty'], $qcFields['fail_qty'], $qcFields['unclassified_qty'],
        $qcFields['parts_number'], $qcFields['qc_type'], $qcFields['approval_status']),
    'QC provider exposes inspection evidence fields'
);
$check(
    !isset($qcFields['organization_id']) && !isset($qcFields['created_by']),
    'QC provider omits organization and actor identity fields'
);
foreach ([
    [['from_date' => '2026-13-01'], 'nonexistent calendar date'],
    [['from_date' => '2026-12-10', 'to_date' => '2026-12-01'], 'reversed period'],
    [['from_date' => '2020-01-01', 'to_date' => '2026-12-21'], 'oversized period'],
] as [$badFilters, $label]) {
    $bad = QcReportDesignerProvider::provide(['organization_id' => 1, 'user' => ['id' => 1], 'filters' => $badFilters]);
    $check(
        ($bad['ok'] ?? true) === false && ($bad['errors'][0] ?? '') === 'Invalid QC report filter.',
        'QC provider rejects ' . $label
    );
}
$check(
    (QcReportDesignerProvider::provide(['organization_id' => 0])['ok'] ?? true) === false,
    'QC provider requires an organization'
);
$check(
    (QcReportDesignerProvider::provide(['organization_id' => 1, 'filters' => []])['errors'][0] ?? '') === 'An authenticated user is required.',
    'QC provider requires an authenticated user'
);
$qcManifest = (string)file_get_contents($root . '/apps/Manufacturing/modules/QCEntries/plugin.json');
$check(
    str_contains($qcManifest, 'QcReportDesignerProvider'),
    'QC Entries report declares its module-owned designer provider'
);
$qcProviderSource = (string)file_get_contents($root . '/apps/Manufacturing/modules/QCEntries/Services/QcReportDesignerProvider.php');
$check(
    str_contains($qcProviderSource, "canAny(['qc_entries.leader.view']")
    && str_contains($qcProviderSource, 'qcModuleAccessible(')
    && str_contains($qcProviderSource, 'assignmentScopeForUser(')
    && str_contains($qcProviderSource, 'exportDataset($membershipContext, $normalized, $assignmentScope'),
    'QC provider keeps QC authority, module access, assignment scope and admitted dataset'
);

// --- QC Entries source through the authorizing runtime ---
$qcReport = [
    'report_key' => QcReportDesignerProvider::REPORT_KEY,
    'module' => 'QCEntries',
    'permission' => 'app.manufacturing.access',
    'provider' => 'Plugins\\QCEntries\\Services\\QcReportDesignerProvider::provide',
];
$qcDefinition = $fixtureDefinition;
$qcDefinition['selected_sources'] = [QcReportDesignerProvider::REPORT_KEY];
$qcSeams = static function (bool $authorized, bool $member = true, bool $moduleActive = true) use ($qcReport, $fixtureFields, $fixtureRows): array {
    return [
        'report' => $qcReport,
        'module_active' => static fn (string $module): bool => $moduleActive,
        'authorize' => static fn (string $permission, ?array $actor): bool => $authorized,
        'membership' => static fn (int $org, array $actor): array => ['allowed' => $member, 'organization_id' => $member ? 5 : 0],
        'provider' => static fn (string $class, string $method, array $context): array => [
            'ok' => true, 'errors' => [], 'fields' => $fixtureFields, 'rows' => $fixtureRows, 'meta' => [],
        ],
    ];
};
$check(
    ReportRuntimeService::execute($qcDefinition, $fixtureUser, [], $qcSeams(true))['ok'] === true,
    'QC source is permitted for an authorized in-scope user'
);
$check(
    ReportRuntimeService::execute($qcDefinition, $fixtureUser, [], $qcSeams(true, false))['ok'] === false,
    'QC source is denied cross-organization'
);
$check(
    ReportRuntimeService::execute($qcDefinition, $fixtureUser, [], $qcSeams(false))['ok'] === false,
    'QC source is denied after permission revocation'
);
$check(
    ReportRuntimeService::execute($qcDefinition, $fixtureUser, [], $qcSeams(true, true, false))['ok'] === false,
    'QC source is denied when the module is disabled'
);
$qcRestricted = $qcDefinition;
$qcRestricted['selected_fields'][] = ['key' => 'created_by'];
$check(
    ReportRuntimeService::execute($qcRestricted, $fixtureUser, [], $qcSeams(true))['ok'] === false,
    'QC source rejects restricted fields'
);
$qcLibrary = ReportRuntimeService::library($fixtureUser, [
    'definitions' => [['report_key' => 'qc-report', 'report_name' => 'QC Report', 'suite' => 'manufacturing', 'selected_sources' => [QcReportDesignerProvider::REPORT_KEY]]],
    'report' => $qcReport,
    'module_active' => static fn (string $module): bool => true,
    'authorize' => static fn (string $permission, ?array $actor): bool => true,
]);
$check(
    count($qcLibrary) === 1 && $qcLibrary[0]['source_key'] === QcReportDesignerProvider::REPORT_KEY,
    'QC definition appears in the authorized library'
);

// --- Saved presentation options ---
$reordered = $fixtureDefinition;
$reordered['selected_fields'] = [['key' => 'plan_date'], ['key' => 'plan_id']];
$reordered['presentation_configuration'] = ['orientation' => 'landscape'];
$reorderedResult = ReportRuntimeService::execute($reordered, $fixtureUser, [], $fixtureSeams(true));
$check(
    $reorderedResult['ok'] === true && array_keys($reorderedResult['fields']) === ['plan_date', 'plan_id'],
    'saved column order is preserved for IPM Production Plans'
);
$check(
    array_keys($reorderedResult['rows'][0]) === ['plan_date', 'plan_id'],
    'projected rows keep the saved column order'
);
$check(
    ReportRuntimeService::csvLines($reorderedResult['fields'], $reorderedResult['rows'])[0] === ['plan_date', 'plan_id'],
    'CSV headers keep the saved column order'
);
$check(
    ($reorderedResult['presentation']['orientation'] ?? '') === 'landscape',
    'saved landscape orientation is applied to print'
);

$legacy = $fixtureDefinition;
unset($legacy['presentation_configuration']);
$legacyResult = ReportRuntimeService::execute($legacy, $fixtureUser, [], $fixtureSeams(true));
$check(
    ($legacyResult['presentation']['orientation'] ?? '') === 'portrait',
    'old definitions without presentation options default to portrait'
);

$invalidPresentation = $fixtureDefinition;
$invalidPresentation['presentation_configuration'] = ['orientation' => 'diagonal'];
$check(
    ReportRuntimeService::execute($invalidPresentation, $fixtureUser, [], $fixtureSeams(true))['ok'] === false,
    'invalid print orientation is rejected'
);

$peReordered = $peDefinition;
$peReordered['selected_fields'] = [['key' => 'machine_name'], ['key' => 'plan_id']];
$peReordered['presentation_configuration'] = ['orientation' => 'landscape'];
$peReorderedResult = ReportRuntimeService::execute($peReordered, $fixtureUser, [], $peSeams(true));
$check(
    $peReorderedResult['ok'] === true
    && array_keys($peReorderedResult['fields']) === ['machine_name', 'plan_id']
    && ($peReorderedResult['presentation']['orientation'] ?? '') === 'landscape',
    'Production Entries source honors saved column order and orientation'
);

// --- Authorized report library ---
$libraryDefinitions = [
    ['report_key' => 'allowed-report', 'report_name' => 'Allowed Report', 'suite' => 'manufacturing', 'selected_sources' => ['manufacturing.production_plans.next_two_weeks']],
    ['report_key' => 'no-source', 'report_name' => 'No Source', 'suite' => 'manufacturing', 'selected_sources' => []],
];
$librarySeams = [
    'definitions' => $libraryDefinitions,
    'report' => $fixtureReport,
    'module_active' => static fn (string $module): bool => true,
    'authorize' => static fn (string $permission, ?array $actor): bool => true,
];
$library = ReportRuntimeService::library($fixtureUser, $librarySeams);
$check(
    count($library) === 1 && $library[0]['report_key'] === 'allowed-report',
    'only authorized saved definitions appear in the library'
);
$check(
    !isset($library[0]['rows']) && !isset($library[0]['fields']) && isset($library[0]['source_key']),
    'the library exposes authorized metadata only'
);
$check(
    ReportRuntimeService::library($fixtureUser, ['authorize' => static fn (): bool => false] + $librarySeams) === [],
    'definitions without current permission are omitted'
);
$check(
    ReportRuntimeService::library(null, $librarySeams) === [],
    'anonymous users receive no library entries'
);
$check(
    ReportRuntimeService::library($fixtureUser, ['module_active' => static fn (): bool => false] + $librarySeams) === [],
    'definitions from disabled modules are omitted'
);

$peLibraryDefinitions = [[
    'report_key' => 'pe-report', 'report_name' => 'PE Report', 'suite' => 'manufacturing',
    'selected_sources' => [ProductionEntryReportDesignerProvider::REPORT_KEY],
]];
$peLibrary = ReportRuntimeService::library($fixtureUser, [
    'definitions' => $peLibraryDefinitions,
    'report' => $peReport,
    'module_active' => static fn (string $module): bool => true,
    'authorize' => static fn (string $permission, ?array $actor): bool => true,
]);
$check(
    count($peLibrary) === 1 && $peLibrary[0]['source_key'] === ProductionEntryReportDesignerProvider::REPORT_KEY,
    'Production Entries definition appears in the authorized library'
);

// --- CSV shaping and formula injection (actual functions) ---
$check(ReportRuntimeService::csvSafeText("\t=SUM(A1)") === "'\t=SUM(A1)", 'tab-prefixed formula is neutralized');
$check(ReportRuntimeService::csvSafeText("\r\n@cmd") === "'\r\n@cmd", 'CRLF-prefixed trigger is neutralized');
$check(ReportRuntimeService::csvSafeText("\x01=SUM(A1)") === "'\x01=SUM(A1)", 'control-prefixed formula is neutralized');
$csvLines = ReportRuntimeService::csvLines(['a' => 'A'], [['a' => '=1+1'], ['a' => 'plain']]);
$check($csvLines === [['a'], ["'=1+1"], ['plain']], 'every exported CSV row is neutralized');

// --- Output escaping in the delivered run view (actual render) ---
$renderRunView = static function (array $model): string {
    $reportRunModel = $model;
    ob_start();
    require APP_ROOT . '/apps/Studio/Views/report-run.php';
    return (string)ob_get_clean();
};
$maliciousModel = [
    'definitions' => [],
    'definition' => ['report_key' => 'x'],
    'result' => [
        'ok' => true,
        'errors' => [],
        'fields' => ['plan_id' => '<b>Plan</b>'],
        'rows' => [['plan_id' => '<script>alert(1)</script>']],
        'meta' => ['organization_id' => 5, 'total_rows' => 1],
    ],
    'report_key' => 'x',
    'organization_id' => 5,
    'filters' => [],
    'sort' => '',
    'csrf' => 'token',
];
$rendered = $renderRunView($maliciousModel);
$check(
    !str_contains($rendered, '<script>alert(1)</script>') && str_contains($rendered, '&lt;script&gt;alert(1)&lt;/script&gt;'),
    'run view escapes untrusted row values'
);
$check(
    !str_contains($rendered, '<b>Plan</b>') && str_contains($rendered, '&lt;b&gt;Plan&lt;/b&gt;'),
    'run view escapes provider field labels'
);

// --- Safe definition persistence (actual validator) ---
$validDefinition = [
    'schema_version' => ReportDefinitionValidator::SCHEMA_VERSION,
    'report_key' => 'ipm-schedule',
    'report_name' => 'IPM Schedule',
    'suite' => 'manufacturing',
    'selected_sources' => ['manufacturing.production_plans.next_two_weeks'],
    'selected_fields' => [['key' => 'plan_id']],
    'context_inputs' => [],
    'layout_configuration' => [],
    'presentation_configuration' => [],
    'preview_defaults' => [],
];
$check(
    ReportDefinitionValidator::validate($validDefinition)['valid'] === true,
    'a design-only definition validates'
);
$queryDefinition = $validDefinition;
$queryDefinition['sql'] = 'runtime query section';
$check(
    ReportDefinitionValidator::validate($queryDefinition)['valid'] === false,
    'runtime/query sections are rejected from saved definitions'
);
$traversalDefinition = $validDefinition;
$traversalDefinition['report_key'] = '../production_plans';
$check(
    ReportDefinitionValidator::validate($traversalDefinition)['valid'] === false,
    'unsafe report keys are rejected before file persistence'
);
$multiDefinition = $validDefinition;
$multiDefinition['selected_sources'] = ['manufacturing.production_plans.next_two_weeks', 'manufacturing.qcentries.overview'];
$multiValidation = ReportDefinitionValidator::validate($multiDefinition);
$check(
    $multiValidation['valid'] === false && str_contains(implode(' ', $multiValidation['errors'] ?? []), 'exactly one source'),
    'multiple sources are rejected at validation before save (E1)'
);

// --- Approved catalog is module-report based ---
$catalogSource = (string)file_get_contents($root . '/apps/Studio/Tools/ReportDesigner/Services/ReportDesignerApprovedReportCatalogService.php');
$check(
    str_contains($catalogSource, "report_designer_provider")
    && str_contains($catalogSource, 'fields()'),
    'catalog builds sources from approved module report declarations and provider fields'
);
$check(
    !str_contains($catalogSource, 'App\\Core\\DB'),
    'approved report catalog performs no database access'
);
$rawSuites = ['manufacturing' => ['key' => 'manufacturing', 'label' => 'Manufacturing', 'sources' => [
    'daily_orders' => ['key' => 'daily_orders', 'origin' => 'db_table'],
]]];
$approvedSuites = ['manufacturing' => ['key' => 'manufacturing', 'label' => 'Manufacturing', 'sources' => [
    'manufacturing.production_plans.next_two_weeks' => ['key' => 'manufacturing.production_plans.next_two_weeks', 'origin' => 'module_report'],
]]];
$viewSuites = ReportDesignerSourceCatalogService::viewModelSuites($rawSuites, $approvedSuites);
$check(
    $viewSuites === $approvedSuites && !isset($viewSuites['manufacturing']['sources']['daily_orders']),
    'designer view model contains only approved module reports'
);
$manifest = (string)file_get_contents($root . '/apps/Manufacturing/modules/ProductionPlans/plugin.json');
$check(
    str_contains($manifest, 'report_designer_provider')
    && str_contains($manifest, 'ProductionPlanReportDesignerProvider'),
    'IPM report declares its module-owned designer provider'
);
$check(
    str_contains($manifest, 'report_designer_provider_file')
    && str_contains($catalogSource, 'report_designer_provider_file')
    && str_contains($catalogSource, 'require_once $providerPath'),
    'the declared provider file is loaded before class resolution'
);

// --- Execution contract ---
$execution = (string)file_get_contents($root . '/apps/Studio/Services/ReportRuntimeService.php');
$check(
    str_contains($execution, '$authorize($permission, $user)')
    && str_contains($execution, 'AclPolicy::can($permission, $user)'),
    'execution enforces the report permission for the current user'
);
$check(
    str_contains($execution, 'ProductOrganizationScope::resolve(')
    && str_contains($execution, 'OrganizationMembershipContext'),
    'execution enforces organization membership'
);
$check(
    str_contains($execution, 'array_diff($selected, array_keys($fields))'),
    'requested fields are restricted to the provider allowlist'
);
$check(
    str_contains($execution, 'if (!isset($fields[$sort]))'),
    'sorting is restricted to the provider allowlist'
);
$check(
    str_contains($execution, 'array_slice($rows, 0, self::MAX_ROWS)'),
    'result rows are bounded'
);
$check(
    str_contains($execution, 'Saved definitions never grant access'),
    'saved definitions are re-authorized on every execution'
);
$check(
    str_contains($execution, "FROM installed_plugins WHERE name=?"),
    'module activation is enforced at execution time'
);

// --- Preview and export share the authorized path ---
$controller = (string)file_get_contents($root . '/apps/Studio/Controllers/StudioController.php');
$runStart = strpos($controller, 'public static function reportDesignerRun');
$exportStart = strpos($controller, 'public static function reportDesignerExportCsv');
$run = substr($controller, (int)$runStart, (int)$exportStart - (int)$runStart);
$exportEnd = strpos($controller, 'private static function reportDesignerOverrides', (int)$exportStart);
$export = substr($controller, (int)$exportStart, (int)$exportEnd - (int)$exportStart);
$check(
    str_contains($run, 'ReportRuntimeService::execute(')
    && str_contains($export, 'ReportRuntimeService::execute('),
    'preview and export both call the same authorized execution service'
);
$check(
    str_contains($run, 'guardReportConsumer') && str_contains($export, 'guardReportConsumer'),
    'consumer routes use the authenticated business-user guard'
);
$check(str_contains($export, 'Auth::requireCsrf('),
    'CSV export requires CSRF');
$routes = (string)file_get_contents($root . '/apps/Studio/routes.php');
$check(str_contains($routes, "/apps/studio/reports/run")
    && str_contains($routes, "post('/apps/studio/reports/export'"),
    'run and export routes are registered behind the tool policy');
$runView = (string)file_get_contents($root . '/apps/Studio/Views/report-run.php');
$check(str_contains($runView, 'window.print()')
    && str_contains($runView, '/apps/studio/reports/export')
    && str_contains($runView, 'name="csrf"'),
    'run view offers print and CSRF-protected CSV export');

echo sprintf("Report designer execution: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
