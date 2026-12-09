<?php
declare(strict_types=1);

/**
 * Database-free regression probe for the narrowly authorized IPM-030A
 * migration-policy exception. It invokes only the policy predicate; no SQL,
 * bootstrap, connection, or migration execution occurs.
 */

require_once dirname(__DIR__, 2) . '/Services/AppSchemaSyncService.php';

use App\Services\AppSchemaSyncService;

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

$migrationPath = dirname(__DIR__, 3)
    . '/apps/Manufacturing/modules/InjectionMolding/migrations/002_allow_archived_draft_revisions.sql';
$sql = (string)file_get_contents($migrationPath);
$method = new ReflectionMethod(AppSchemaSyncService::class, 'isApprovedIpmArchiveConstraintReplacement');
$decide = static function (string $appKey, string $migrationName, string $content) use ($method): bool {
    return (bool)$method->invoke(null, $appKey, $migrationName, $content);
};

$check(
    $decide('manufacturing.injection_molding', '002_allow_archived_draft_revisions.sql', $sql),
    'approved IPM-030A identity and exact content are authorized'
);
$check(
    !$decide('manufacturing.other_module', '002_allow_archived_draft_revisions.sql', $sql),
    'different module cannot inherit the exception'
);
$check(
    !$decide('manufacturing.injection_molding', '003_allow_archived_draft_revisions.sql', $sql),
    'different migration identity cannot inherit the exception'
);
$check(
    !$decide(
        'manufacturing.injection_molding',
        '002_allow_archived_draft_revisions.sql',
        $sql . "\nALTER TABLE unrelated_table ADD COLUMN unrelated_flag TINYINT"
    ),
    'appended SQL invalidates exact content authorization'
);
$check(
    !$decide(
        'manufacturing.injection_molding',
        '002_allow_archived_draft_revisions.sql',
        str_replace('ipm_mold_revisions', 'other_table', $sql)
    ),
    'different target table is rejected'
);
$check(
    !$decide(
        'manufacturing.injection_molding',
        '002_allow_archived_draft_revisions.sql',
        str_replace('chk_ipm_revision_release_evidence', 'other_constraint', $sql)
    ),
    'different constraint identity is rejected'
);
$check(
    !$decide(
        'manufacturing.injection_molding',
        '002_allow_archived_draft_revisions.sql',
        str_replace("status NOT IN ('released', 'superseded')", "status NOT IN ('released')", $sql)
    ),
    'weakened replacement definition is rejected'
);
$check(
    !$decide(
        'manufacturing.injection_molding',
        '002_allow_archived_draft_revisions.sql',
        "ALTER TABLE ipm_mold_revisions DROP CHECK other_constraint;"
    ),
    'unrelated DROP CHECK remains outside the exception'
);
$check(
    !$decide(
        'manufacturing.injection_molding',
        '002_allow_archived_draft_revisions.sql',
        'DROP TABLE ipm_mold_revisions;'
    ),
    'DROP TABLE remains outside the exception'
);
$check(
    !$decide(
        'manufacturing.injection_molding',
        '002_allow_archived_draft_revisions.sql',
        'ALTER TABLE ipm_mold_revisions DROP COLUMN released_at;'
    ),
    'DROP COLUMN remains outside the exception'
);
$check(
    !$decide(
        'manufacturing.injection_molding',
        '002_allow_archived_draft_revisions.sql',
        'ALTER TABLE ipm_mold_revisions MODIFY status VARCHAR(32);'
    ),
    'unrelated destructive ALTER remains outside the exception'
);
$check(
    !str_contains((string)file_get_contents(dirname(__DIR__) . '/AppMigrationService.php'), 'runAdditiveSql($sql)'),
    'application migration path delegates through the reviewed policy entry point'
);
$check(
    str_contains((string)file_get_contents(dirname(__DIR__) . '/AppMigrationService.php'), 'runMigrationSql($appKey, $migrationName, $sql)'),
    'migration identity is supplied by the trusted application migration service'
);

echo "Results: {$passed} passed, {$failed} failed\n";
exit($failed === 0 ? 0 : 1);
