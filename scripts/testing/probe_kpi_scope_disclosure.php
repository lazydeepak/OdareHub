<?php
declare(strict_types=1);

/**
 * Database-free structural regression for KPI scope disclosure (F28/KPI slice).
 * No database, session or application bootstrap: template/payload checks only.
 */

$root = dirname(__DIR__, 2);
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

$payload = (string)file_get_contents($root . '/apps/Manufacturing/Services/HostSurfaceContributionService.php');
foreach (['production', 'assembly', 'qc', 'dispatch'] as $scope) {
    $check(str_contains($payload, "'scope_note' => t('mfg.kpi_scope.{$scope}')"),
        $scope . ' dashboard payload carries a scope note');
}
$roleView = (string)file_get_contents($root . '/plugins/Base/Views/ops/role_dashboard.php');
$check(str_contains($roleView, "\$dashboard['scope_note']"),
    'role dashboard renders scope notes only when present');

$qcLeader = (string)file_get_contents($root . '/apps/Manufacturing/modules/QCEntries/Views/leader.php');
$check(str_contains($qcLeader, 'module.qc_entries.pending_scope_note'),
    'qc pending section discloses its scope');
$massistantLeader = (string)file_get_contents($root . '/apps/Manufacturing/modules/Machines/Views/leader.php');
$check(str_contains($massistantLeader, 'machines.delayed_scope_note'),
    'delayed section discloses its window scope');

foreach (['en', 'ja', 'ne'] as $locale) {
    $plansLang = (string)file_get_contents($root . "/apps/Manufacturing/modules/ProductionPlans/Resources/lang/{$locale}.php");
    $missing = [];
    foreach (['production', 'assembly', 'qc', 'dispatch'] as $scope) {
        if (!str_contains($plansLang, "'mfg.kpi_scope.{$scope}'")) {
            $missing[] = $scope;
        }
    }
    $check($missing === [], $locale . ' KPI scope keys complete', implode(',', $missing));
}

echo sprintf("KPI scope disclosure: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
