<?php
declare(strict_types=1);

/**
 * Database-free IPM-034 material/BOM integration probe.
 */
$root = dirname(__DIR__, 5);
$calculatorPath = $root . '/apps/Manufacturing/modules/InjectionMolding/Services/MoldMaterialRequirementsCalculator.php';
$migrationPath = $root . '/apps/Manufacturing/modules/InjectionMolding/migrations/004_revision_material_configuration.sql';
$mutationPath = $root . '/apps/Manufacturing/modules/InjectionMolding/Services/MoldRevisionMutationService.php';
$materialReadPath = $root . '/apps/Manufacturing/modules/MaterialManagement/Services/MaterialMappingReadService.php';
$bomReadPath = $root . '/apps/Manufacturing/modules/Bom/BomReadService.php';
$contextPath = $root . '/apps/Manufacturing/modules/InjectionMolding/Services/MoldMaterialContextService.php';
$indexViewPath = $root . '/apps/Manufacturing/modules/InjectionMolding/Views/index.php';
$formViewPath = $root . '/apps/Manufacturing/modules/InjectionMolding/Views/form.php';
$controllerPath = $root . '/apps/Manufacturing/modules/InjectionMolding/Controllers/MoldRevisionController.php';
$calculator = (string)file_get_contents($calculatorPath);
$migration = (string)file_get_contents($migrationPath);
$mutation = (string)file_get_contents($mutationPath);
$materialRead = (string)file_get_contents($materialReadPath);
$bomRead = (string)file_get_contents($bomReadPath);
$context = (string)file_get_contents($contextPath);
$indexView = (string)file_get_contents($indexViewPath);
$formView = (string)file_get_contents($formViewPath);
$controller = (string)file_get_contents($controllerPath);
require_once $calculatorPath;

use Plugins\InjectionMolding\Services\MoldMaterialRequirementsCalculator;

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label) use (&$passed, &$failed): void {
    if ($condition) {
        $passed++;
        echo "PASS: {$label}\n";
    } else {
        $failed++;
        echo "FAIL: {$label}\n";
    }
};

$revision = [
    'material_mapping_id' => 10,
    'material_loss_mode' => 'combined',
    'material_rejection_pct' => null,
    'material_regrind_ratio_pct' => '20.0000',
    'effective_cavity_count' => 6,
    'expected_process_loss_pct' => '2.5000',
    'part_weight_g' => '20.0000',
    'runner_sprue_weight_g' => '8.0000',
];
$mapping = [
    'id' => 10,
    'qty_per_part' => '0.0200',
    'uom' => 'kg',
    'scrap_pct' => '1.50',
    'eligible' => true,
];

$check(
    str_contains($migration, 'material_mapping_id INT NULL')
        && str_contains($migration, "ENUM('combined','decomposed')")
        && str_contains($migration, 'material_rejection_pct DECIMAL(8,4)')
        && str_contains($migration, 'material_regrind_ratio_pct DECIMAL(8,4)'),
    'migration adds only the four revision-owned material fields'
);
$check(
    str_contains($migration, 'material_rejection_decomposed')
        && str_contains($migration, 'material_regrind_range')
        && !str_contains($migration, 'FOREIGN KEY'),
    'migration constrains mode/range semantics without a runtime-DDL foreign key'
);
$check(
    !str_contains($calculator, 'DB::')
        && !str_contains($calculator, 'material_ledger')
        && !str_contains($calculator, 'manufacturing_bom_line'),
    'calculator is pure and does not read inventory or BOM quantities'
);

$combined = MoldMaterialRequirementsCalculator::calculate($revision, $mapping, '1000');
$check(($combined['status'] ?? '') === 'calculated', 'combined mode calculates with explicit inputs');
$check(($combined['required_cycles'] ?? null) === 167, 'whole-cycle requirement rounds upward');
$check(($combined['planned_good_part_positions'] ?? null) === 1002, 'planned positions include explicit cycle overrun');
$check(($combined['cycle_overrun_parts'] ?? '') === '2.0000', 'cycle overrun is reported explicitly');
$check(($combined['net_material'] ?? '') === '20.0400', 'net material uses live mapping quantity and planned positions');
$check(($combined['process_loss_allowance'] ?? '') === '0.5010', 'combined mode applies the single inclusive process allowance');
$check(($combined['gross_material'] ?? '') === '20.5410', 'combined gross excludes separate runner, scrap, and rejection additions');
$check(($combined['regrind_material'] ?? '') === '4.1082', 'regrind is calculated as a split of gross');
$check(($combined['virgin_material'] ?? '') === '16.4328', 'remaining source requirement subtracts regrind from gross');
$check(
    in_array('mapping_scrap_not_applied', (array)$combined['excluded_components'], true)
        && in_array('runner_sprue_not_separately_added', (array)$combined['excluded_components'], true),
    'combined mode declares excluded components to prevent double counting'
);

$decomposedRevision = $revision;
$decomposedRevision['material_loss_mode'] = 'decomposed';
$decomposedRevision['material_rejection_pct'] = '1.0000';
$decomposed = MoldMaterialRequirementsCalculator::calculate($decomposedRevision, $mapping, '1000');
$check(($decomposed['status'] ?? '') === 'calculated', 'decomposed mode calculates distinct components');
$check(($decomposed['mapping_scrap_allowance'] ?? '') === '0.3006', 'decomposed mode applies live mapping scrap once');
$check(($decomposed['rejection_allowance'] ?? '') === '0.2004', 'decomposed mode applies additional rejection once');
$check(($decomposed['runner_sprue_material'] ?? '') === '1.3360', 'runner/sprue converts grams to mapping kilograms exactly');
$check(($decomposed['process_loss_allowance'] ?? '') === '0.5344', 'decomposed process loss uses net plus runner without compounding scrap');
$check(($decomposed['gross_material'] ?? '') === '22.4114', 'decomposed gross sums each distinct component once');
$check(($decomposed['regrind_material'] ?? '') === '4.4823', 'decomposed regrind remains a split rather than an addition');

$noSplit = $revision;
$noSplit['material_regrind_ratio_pct'] = null;
$noSplitResult = MoldMaterialRequirementsCalculator::calculate($noSplit, $mapping, '1000');
$check(
    ($noSplitResult['gross_material'] ?? '') === '20.5410'
        && $noSplitResult['regrind_material'] === null
        && $noSplitResult['virgin_material'] === null,
    'unknown regrind split remains unavailable without changing gross'
);
$check(
    MoldMaterialRequirementsCalculator::calculate($revision, $mapping, null)['status'] === 'awaiting_inputs',
    'missing target does not fabricate a requirement'
);
$check(
    MoldMaterialRequirementsCalculator::calculate($revision, $mapping, ['1000'])['status'] === 'invalid',
    'malformed target fails closed'
);
$invalidCombined = $revision;
$invalidCombined['material_rejection_pct'] = '1.0000';
$check(
    in_array(
        'material_rejection_not_allowed_in_combined_mode',
        MoldMaterialRequirementsCalculator::calculate($invalidCombined, $mapping, '1000')['invalid'] ?? [],
        true
    ),
    'combined mode rejects a separate rejection component'
);
$invalidUnit = $mapping;
$invalidUnit['uom'] = 'each';
$check(
    in_array(
        'runner_material_unit_incompatible',
        MoldMaterialRequirementsCalculator::calculate($decomposedRevision, $invalidUnit, '1000')['invalid'] ?? [],
        true
    ),
    'unsupported runner conversion unit fails closed'
);
$check(
    MoldMaterialRequirementsCalculator::summarize($revision, array_merge($mapping, ['eligible' => false]))['status'] === 'unavailable',
    'ineffective live mapping cannot produce a requirement'
);
$check(
    MoldMaterialRequirementsCalculator::summarize($revision, array_merge($mapping, ['id' => 11]))['status'] === 'invalid',
    'resolved mapping identity must match the revision reference'
);
$check(
    MoldMaterialRequirementsCalculator::calculate(
        $revision,
        array_merge($mapping, ['scrap_pct' => null]),
        '1000'
    )['gross_material'] === '20.5410',
    'combined mode does not require an excluded mapping scrap value'
);
$check(
    MoldMaterialRequirementsCalculator::summarize([], [])['status'] === 'unconfigured',
    'legacy revision without material configuration remains explicitly unconfigured'
);
$check(
    MoldMaterialRequirementsCalculator::summarize($revision, [])['status'] === 'unavailable',
    'configured revision with unavailable mapping is not misreported as unconfigured'
);

$bomContext = [
    'bom' => ['id' => 1, 'version' => '1.0', 'revision' => 1],
    'lines' => [['component_item_ref' => 22, 'quantity' => '0.0250', 'unit' => 'kg']],
];
$issues = MoldMaterialRequirementsCalculator::discrepancies($revision, $mapping, $bomContext);
$issueCodes = array_column($issues, 'code');
$check(in_array('mapping_scrap_excluded_in_combined_mode', $issueCodes, true), 'combined mapping scrap discrepancy is explicit');
$check(in_array('bom_material_identity_unverified', $issueCodes, true), 'BOM material identity remains explicitly unverified');
$check(in_array('bom_mapping_quantity_difference', $issueCodes, true), 'single-line BOM quantity difference is review evidence only');
$multiBom = $bomContext;
$multiBom['lines'][] = ['component_item_ref' => 23, 'quantity' => '1.0000', 'unit' => 'each'];
$check(
    in_array(
        'single_material_mapping_multi_line_bom',
        array_column(MoldMaterialRequirementsCalculator::discrepancies($revision, $mapping, $multiBom), 'code'),
        true
    ),
    'multi-line BOM versus one mapping is an explicit review state'
);

$check(
    str_contains($mutation, "'material_mapping_id'")
        && str_contains($mutation, "'material_loss_mode'")
        && str_contains($mutation, 'assertMaterialMapping')
        && str_contains($mutation, 'Material rejection requires decomposed loss mode.'),
    'mutation boundary validates persisted material configuration and mapping eligibility'
);
$check(
    !str_contains($materialRead, 'ensureSchema')
        && !str_contains($materialRead, 'material_ledger')
        && !preg_match('/\b(?:INSERT|UPDATE|DELETE)\b/i', $materialRead),
    'material read seam is non-mutating and never reads inventory'
);
$check(
    !str_contains($bomRead, 'ensureSchema')
        && !preg_match('/\b(?:INSERT|UPDATE|DELETE)\b/i', $bomRead),
    'BOM read seam is bounded and non-mutating'
);
$check(
    str_contains($context, 'inventory')
        && str_contains($context, 'material_master_organization_scope_unverified')
        && str_contains($indexView, 'inventory_unavailable'),
    'workspace reports inventory unavailable instead of exposing quantities'
);
$check(
    str_contains($context, 'optionsForRevision')
        && str_contains($controller, 'optionsForRevision')
        && str_contains($formView, 'material_mapping_ineffective_option'),
    'draft edit preserves and labels an existing ineffective mapping instead of silently unlinking it'
);
$check(
    str_contains($materialRead, 'p.organization_id=?')
        && str_contains($materialRead, 'pm.product_id=?')
        && str_contains($bomRead, 'p.organization_id=?'),
    'material and BOM reads are scoped through organization-owned Products'
);

$localeKeys = [];
foreach (['en', 'ja', 'ne'] as $locale) {
    $path = $root . '/apps/Manufacturing/modules/InjectionMolding/Resources/lang/' . $locale . '.php';
    $messages = require $path;
    $localeKeys[$locale] = array_keys($messages);
    $check(
        isset($messages['module.injection_molding.material_configuration_title'])
            && isset($messages['module.injection_molding.inventory_unavailable'])
            && isset($messages['module.injection_molding.material_discrepancy_bom_material_identity_unverified']),
        "{$locale} locale contains material/BOM workspace messages"
    );
}
$check(
    $localeKeys['en'] === $localeKeys['ja']
        && $localeKeys['en'] === $localeKeys['ne'],
    'EN/JA/NE material localization key parity is exact'
);

echo "IPM-034 material/BOM probe: {$passed}/" . ($passed + $failed) . " assertions passed\n";
exit($failed === 0 ? 0 : 1);
