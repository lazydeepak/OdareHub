<?php
declare(strict_types=1);

/**
 * Database-free IPM-030 lifecycle contract probe.
 *
 * Active execution is intentionally excluded here. Disposable acceptance
 * overlays the existing literal activation gate only inside staged source.
 */
$root = dirname(__DIR__, 5);
$ipm = $root . '/apps/Manufacturing/modules/InjectionMolding';
$service = (string)file_get_contents($ipm . '/Services/MoldRevisionMutationService.php');
$controller = (string)file_get_contents($ipm . '/Controllers/MoldRevisionController.php');
$routes = (string)file_get_contents($ipm . '/routes.php');
$view = (string)file_get_contents($ipm . '/Views/index.php');
$migrationFile = $ipm . '/migrations/002_allow_archived_draft_revisions.sql';
$migration = (string)file_get_contents($migrationFile);
$admission = (string)file_get_contents($root . '/apps/Manufacturing/modules/Products/Services/ProductMoldMutationAdmission.php');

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

$check(
    str_contains($service, 'public static function releaseDraft(')
        && str_contains($service, 'public static function archiveRevision('),
    'lifecycle service exposes bounded release and archival operations'
);
$check(
    str_contains($service, 'self::lockMold($moldId, $context)')
        && str_contains($service, 'self::lockAllRevisions($moldId, $context)')
        && str_contains($service, 'FOR UPDATE'),
    'release locks the canonical mold before associated revisions'
);
$check(
    str_contains($service, "'released'")
        && str_contains($service, "'superseded'")
        && str_contains($service, "count(\$current) > 1"),
    'release rejects inconsistent multiple-current-release state and supersedes atomically'
);
$check(
    str_contains($service, 'self::assertAffectedRows(1')
        && substr_count($service, 'self::rollback($conn, $transactionOpen)') >= 4
        && substr_count($service, 'self::commit($conn, $transactionOpen)') >= 4,
    'lifecycle mutations enforce affected-row checks and rollback/commit paths'
);
$check(
    str_contains($service, 'released_at=CURRENT_TIMESTAMP')
        && str_contains($service, 'released_by_user_id'),
    'release persists established release evidence columns'
);
$check(
    str_contains($service, "in_array(\$status, ['draft', 'superseded'], true)")
        && str_contains($service, "Only abandoned drafts or superseded revisions can be archived."),
    'archival accepts abandoned drafts and superseded revisions'
);
$check(
    str_contains($service, 'Revision identity and lifecycle fields are not editable.')
        && str_contains($service, 'Only draft revisions can be edited.'),
    'released, superseded, and archived engineering fields remain immutable'
);
$check(
    str_contains($service, "AclPolicy::can('manufacturing.manage'")
        && str_contains($service, "['app_user', 'tv_display']"),
    'service rechecks management authority and denies ordinary operator roles'
);
$check(
    substr_count($routes, "acl_require('manufacturing.manage'") >= 4
        && substr_count($routes, 'Auth::requireCsrf') >= 4
        && str_contains($routes, "/revisions/release")
        && str_contains($routes, "/revisions/archive"),
    'release and archive routes require app access, manage permission, and CSRF'
);
$check(
    str_contains($controller, 'MoldRevisionMutationService::releaseDraft')
        && str_contains($controller, 'MoldRevisionMutationService::archiveRevision'),
    'controllers delegate lifecycle mutations to the module service'
);
$check(
    str_contains($view, 'release_confirm')
        && str_contains($view, 'archive_confirm')
        && str_contains($view, "=== 'superseded'")
        && str_contains($view, "=== 'archived'"),
    'UI exposes confirmed lifecycle actions and historical states'
);
$check(
    is_file($migrationFile)
        && str_contains($migration, 'DROP CHECK chk_ipm_revision_release_evidence')
        && str_contains($migration, "status NOT IN ('released', 'superseded')"),
    'forward migration permits archived drafts without weakening release evidence'
);
$check(
    preg_match('/public static function isRuntimeActivationEnabled\(\): bool\s*\{\s*return false;\s*\}/s', $admission) === 1
        && str_contains($service, 'if (!self::isRuntimeMutationEnabled())'),
    'committed lifecycle execution remains behind the literal disabled gate'
);
$check(
    !str_contains($service, 'DELETE FROM ipm_mold_revisions')
        && !str_contains($service, 'production_order')
        && !str_contains($service, 'Part360'),
    'hard deletion, production integration, and Part 360 remain outside scope'
);

echo "IPM-030 mold revision lifecycle contract probe: {$passed}/" . ($passed + $failed) . " assertions passed\n";
exit($failed === 0 ? 0 : 1);
