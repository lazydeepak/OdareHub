<?php
declare(strict_types=1);

$root = dirname(__DIR__, 5);
$module = dirname(__DIR__);
$controller = (string)file_get_contents($module . '/Controllers/ProductionEntriesController.php');
$view = (string)file_get_contents($module . '/Views/edit.php');
$style = (string)file_get_contents($module . '/styles.css');
$monitoring = (string)file_get_contents($module . '/Services/ProductionEntryMonitoringService.php');
$qcService = (string)file_get_contents($root . '/apps/Manufacturing/modules/QCEntries/Services/QcTraceabilityService.php');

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

$check(str_contains($controller, 'QcTraceabilityService'), 'ProductionEntries controller uses the supported QC seam');
$check(str_contains($controller, "require_once APP_ROOT . '/apps/Manufacturing/modules/QCEntries/Services/QcTraceabilityService.php'"), 'QC seam is explicitly available without a parallel service');
$check(str_contains($controller, "acl_can_any(['qc_entries.leader.view'])"), 'existing QC view authorization is checked independently');
$check(str_contains($controller, 'ProductOrganizationScope::resolve($organizationId)'), 'persisted organization is admitted through the existing context resolver');
$check(str_contains($controller, "'production_entry_id' => \$entryId"), 'QC read is filtered by the exact production entry identity');
$check(str_contains($controller, "'limit' => \$limit"), 'existing bounded read-model limit is preserved');
$check(str_contains($controller, "'unavailable_under_authorization'"), 'authorization failure has a non-disclosing state');
$check(str_contains($controller, "'unavailable_organization_context'"), 'organization failure has a non-disclosing state');
$check(str_contains($controller, "'read_model_unavailable'"), 'read-model failure has a non-disclosing state');
$check(str_contains($controller, "'no_exact_linked_evidence'"), 'absence is not presented as a failed inspection');
$check(!preg_match('/\b(?:SELECT|FROM|JOIN)\s+(?:qc_entries|qc_plans)\b/i', $controller), 'ProductionEntries controller contains no direct QC SQL');
$check(!preg_match('/\b(?:SELECT|FROM|JOIN)\s+(?:qc_entries|qc_plans)\b/i', $monitoring), 'ProductionEntries monitoring service contains no direct QC SQL');
$check(str_contains($qcService, 'q.production_entry_id IS NOT NULL'), 'read model requires an exact QC execution link');
$check(str_contains($qcService, 'q.product_id = pe.product_id'), 'read model preserves Product identity parity');
$check(str_contains($qcService, 'q.production_plan_id = pe.production_plan_id'), 'read model preserves plan identity parity');
$check(str_contains($qcService, 'pe.organization_id = ?'), 'read model applies organization admission');
$check(str_contains($qcService, "ORDER BY pe.production_date DESC, q.id DESC"), 'read model uses deterministic newest-first date and identity ordering');
$check(str_contains($qcService, "THEN \\'attributed\\'"), 'historical attribution remains snapshot-derived');
$check(str_contains($qcService, "ELSE \\'incomplete_snapshot_chain\\'"), 'incomplete historical attribution remains explicit');
$check(str_contains($qcService, 'production_quantity_incomplete'), 'production quantity completeness remains explicit');
$check(str_contains($qcService, "q.status = \\'Approved\\'") && str_contains($qcService, "ELSE \\'not_final\\'"), 'authoritative approved state remains distinct from non-final state');
$check(str_contains($view, 'quality_evidence_title'), 'detail view renders the read-only evidence panel');
$check(str_contains($view, 'quality_evidence_identity'), 'QC identity is displayed');
$check(str_contains($view, 'quality_evidence_type'), 'inspection type is displayed');
$check(str_contains($view, 'quality_evidence_lifecycle'), 'QC lifecycle is displayed');
$check(str_contains($view, 'quality_evidence_checked_qty'), 'checked quantity is displayed');
$check(str_contains($view, 'quality_evidence_pass_qty'), 'passed quantity is displayed');
$check(str_contains($view, 'quality_evidence_fail_qty'), 'failed quantity is displayed');
$check(str_contains($view, 'quality_evidence_history'), 'historical attribution is displayed');
$check(str_contains($view, 'quality_evidence_production_qty'), 'production quantity completeness is displayed');
$check(str_contains($view, 'qualityQuantity'), 'missing quantities are not coerced to zero');
$check(str_contains($view, 'quality_evidence_bounded'), 'bounded result presentation is disclosed');
preg_match_all('#/qc-entries[^\s"\']*#', $view, $qcLinks);
$check(array_reduce($qcLinks[0], static fn(bool $carry, string $link): bool => $carry
    && str_starts_with($link, '/qc-entries/add?production_entry_id='), true),
    'only the bounded exact-entry QC record link navigates to QC (OH-MFG-QC-EXACT-RECORDING-01)');
// The vocabulary/mutation assertions govern the quality evidence panel
// itself. A later approved feature (leader-authority dispositions) added a
// separate disposition card after this panel; scoping the scan to the panel
// region preserves the original intent without weakening it.
$qualityPanel = strstr($view, '<div class="card pe-quality-evidence">');
$qualityPanel = $qualityPanel === false ? '' : $qualityPanel;
$qualityPanelEnd = strpos($qualityPanel, '<div class="card pe-dispositions">');
$dispositionBlockPos = strpos($qualityPanel, '$dispositionRows =');
if ($dispositionBlockPos !== false && ($qualityPanelEnd === false || $dispositionBlockPos < $qualityPanelEnd)) {
    $qualityPanelEnd = $dispositionBlockPos;
}
if ($qualityPanelEnd === false) {
    $qualityPanelEnd = strpos($qualityPanel, '<div class="card"><form');
}
$qualityPanel = $qualityPanelEnd === false ? $qualityPanel : substr($qualityPanel, 0, $qualityPanelEnd);
$check($qualityPanel !== '' && !preg_match('/(?:yield|defect|scrap|rework|disposition|coverage|rate|certif)/i', $qualityPanel), 'quality evidence panel contains no derived quality metrics or certification claims');
$check(str_contains($style, '.pe-quality-evidence'), 'presentation uses module-owned scoped CSS');
$check($qualityPanel !== '' && !str_contains($qualityPanel, '<form'), 'quality evidence panel adds no mutation form');

$requiredKeys = [
    'production_entries.quality_evidence_title',
    'production_entries.quality_evidence_no_exact_link',
    'production_entries.quality_evidence_unavailable_authorization',
    'production_entries.quality_evidence_unavailable_organization',
    'production_entries.quality_evidence_unavailable_read_model',
    'production_entries.quality_evidence_missing_quantity',
    'production_entries.quality_evidence_bounded',
];
foreach (['en', 'ja', 'ne'] as $locale) {
    $catalog = (array)require $module . '/Resources/lang/' . $locale . '.php';
    foreach ($requiredKeys as $key) {
        $check(array_key_exists($key, $catalog), "{$locale} locale contains {$key}");
    }
}

echo "IPM-042 ProductionEntries quality traceability contract: {$passed} passed, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
