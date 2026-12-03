<?php
declare(strict_types=1);

/**
 * Database-free contract probe for the governed IPM-040 qualification entry.
 *
 * This inspects source only. It must not load application bootstrap, credentials,
 * a database driver, or a disposable process.
 */
$root = dirname(__DIR__, 5);
$runner = (string)file_get_contents($root . '/scripts/testing/run_business_integrity_regression.sh');
$sourceRunner = (string)file_get_contents($root . '/scripts/testing/IsolatedSourceRootTestRunner.php');
$probe = (string)file_get_contents(__DIR__ . '/probe_ipm040_database_qualification.php');
$migration = (string)file_get_contents(__DIR__ . '/../migrations/003_ipm040_execution_linkage.sql');
$service = (string)file_get_contents(__DIR__ . '/../Services/QcTraceabilityService.php');
$focusedStart = strpos($runner, "    ipm040-qc-traceability)");
$focusedEnd = $focusedStart === false
    ? false
    : strpos($runner, "        ;;", $focusedStart);
$focusedBranch = $focusedStart === false || $focusedEnd === false
    ? ''
    : substr($runner, $focusedStart, $focusedEnd - $focusedStart);
$defaultStart = strpos($runner, "    '')");
$defaultEnd = $defaultStart === false
    ? false
    : strpos($runner, "    manufacturing-transaction)", $defaultStart);
$defaultBranch = $defaultStart === false || $defaultEnd === false
    ? ''
    : substr($runner, $defaultStart, $defaultEnd - $defaultStart);
$guardPosition = strpos($probe, "DisposableDbTestEntryPointGuard::authorize");
$definePosition = strpos($probe, "define('APP_ROOT'");
$autoloadPosition = strpos($probe, "vendor/autoload.php");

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

$check(
    str_contains($runner, 'ipm040-qc-traceability')
        && str_contains($runner, 'probe_ipm040_database_qualification.php'),
    'governed runner exposes one IPM-040 qualification dispatch'
);
$check(
    substr_count($focusedBranch, 'run_disposable_probe') === 1
        && str_contains($focusedBranch, 'probe_ipm040_database_qualification.php')
        && !str_contains($defaultBranch, 'ipm040-qc-traceability'),
    'focused selector dispatches only IPM-040 and default dispatch does not include it'
);
$check(
    str_contains($sourceRunner, 'apps/Manufacturing/modules/QCEntries/Tests/probe_ipm040_database_qualification.php'),
    'isolated source-root manifest includes the IPM-040 qualification entry point'
);
$check(
    str_contains($probe, "DisposableDbTestEntryPointGuard::authorize('OH_IPM'")
        && str_contains($probe, 'runMigrations')
        && str_contains($probe, '003_ipm040_execution_linkage.sql'),
    'IPM-040 entry point uses the existing guard and migration authority'
);
$check(
    $guardPosition !== false
        && $definePosition !== false
        && $autoloadPosition !== false
        && $guardPosition < $definePosition
        && $guardPosition < $autoloadPosition,
    'missing attestation is checked before isolated bootstrap and application autoload'
);
$check(
    str_contains($probe, 'QcTraceabilityService::admitProductionEntry')
        && str_contains($probe, 'OrganizationMembershipContext'),
    'qualification exercises exact linked admission with organization context'
);
$check(
    str_contains($probe, 'assertImmutableLink')
        && str_contains($probe, 'production_entry_id'),
    'qualification exercises immutable linkage and exact persisted identity'
);
$check(
    str_contains($probe, 'historical_ipm_state')
        && str_contains($probe, 'production_quantity_incomplete'),
    'qualification exercises historical and quantity disclosure states'
);
$check(
    str_contains($probe, 'begin_transaction')
        && str_contains($probe, 'rollback'),
    'qualification exercises rollback preservation'
);
$check(
    str_contains($migration, 'production_entry_id INT NULL')
        && !preg_match('/\b(UPDATE|DELETE)\b/i', $migration),
    'IPM-040 migration remains additive and non-backfilling'
);
$check(
    str_contains($service, 'pe.id = q.production_entry_id')
        && str_contains($service, 'historical_ipm_state'),
    'qualification contract remains bound to the exact read-model join'
);

echo "IPM-040 qualification contract: {$passed} passed, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
