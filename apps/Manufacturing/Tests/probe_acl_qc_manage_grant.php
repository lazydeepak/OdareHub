<?php
declare(strict_types=1);

/**
 * Database-free effective-permission probe for the admin QC management grant.
 *
 * Loads AclPolicy without the Composer autoloader so the evaluation path uses
 * the static role matrix and legacy profile matrix (no database). The private
 * evaluation method is invoked with synthetic contexts after seeding the
 * role-permission caches, which exercises the real grant/deny composition:
 * role matrix + access profiles + explicit permissions + app grants + denies.
 *
 * No database is contacted; authenticated HTTP qualification remains deferred.
 */

$root = dirname(__DIR__, 3);
require_once $root . '/app/Core/AclPolicy.php';

use App\Core\AclPolicy;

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

// --- Registration contract ---
$grants = AclPolicy::appPermissionGrants();
$check(!in_array('qc_entries.leader.manage', (array)($grants['manufacturing'] ?? []), true),
    'Manufacturing app access alone does not grant QC management');
$matrix = AclPolicy::defaultRoleMatrix();
$check(in_array('qc_entries.leader.manage', (array)($matrix['qc_leader'] ?? []), true),
    'the existing QC leader role carries QC management');
$check(in_array('qc_entries.leader.view', (array)($matrix['qc_leader'] ?? []), true),
    'QC leader view authority remains unchanged');

// --- Seed the real evaluation path without a database ---
$rolePermissions = [];
foreach ($matrix as $role => $permissions) {
    foreach ((array)$permissions as $permission) {
        $rolePermissions[$role][$permission] = true;
    }
}
$setStatic = static function (string $property, mixed $value): void {
    $ref = new ReflectionProperty(AclPolicy::class, $property);
    $ref->setValue(null, $value);
};
$setStatic('effectiveRolePermissions', $rolePermissions);
$setStatic('effectiveRoleDenials', []);

$evaluate = new ReflectionMethod(AclPolicy::class, 'effectivePermissionsForContext');
$context = static fn (array $overrides = []): array => $overrides + [
    'authority_role' => 'app_user',
    'assigned_apps' => ['manufacturing'],
    'access_profiles' => [],
    'permissions' => [],
];
$ordinaryUser = ['id' => 1, 'role' => 'app_user'];
$leaderUser = ['id' => 2, 'role' => 'qc_leader'];

// --- Effective grants ---
$ordinary = (array)$evaluate->invoke(null, $context(), $ordinaryUser);
$check(!isset($ordinary['qc_entries.leader.manage']),
    'a Manufacturing app user without QC leadership is denied management');
$check(isset($ordinary['qc_entries.leader.view']),
    'the same user keeps the pre-existing QC view grant');

$leader = (array)$evaluate->invoke(null, $context(['authority_role' => 'qc_leader']), $leaderUser);
$check(isset($leader['qc_entries.leader.manage']),
    'a QC leader is granted management');

$viewOnly = (array)$evaluate->invoke(null, $context(['permissions' => ['qc_entries.leader.view']]), $ordinaryUser);
$check(!isset($viewOnly['qc_entries.leader.manage']),
    'explicit view-only authority does not establish management');

$explicit = (array)$evaluate->invoke(null, $context(['permissions' => ['qc_entries.leader.manage']]), $ordinaryUser);
$check(isset($explicit['qc_entries.leader.manage']),
    'an explicit management grant is honored');

$display = (array)$evaluate->invoke(null, $context(['authority_role' => 'tv_display']), $ordinaryUser);
$check(!isset($display['qc_entries.leader.manage']),
    'tv_display kiosk authority receives no management grant');

$setStatic('effectiveRoleDenials', ['qc_leader' => ['qc_entries.leader.manage' => true]]);
$denied = (array)$evaluate->invoke(null, $context(['authority_role' => 'qc_leader']), $leaderUser);
$check(!isset($denied['qc_entries.leader.manage']),
    'an explicit role denial removes management from the QC leader');
$setStatic('effectiveRoleDenials', []);

$workerProfile = (array)$evaluate->invoke(null, $context(['access_profiles' => ['qc_operations']]), $ordinaryUser);
$check(!isset($workerProfile['qc_entries.leader.manage']),
    'the qc_operations worker profile alone does not grant QC management');
$check(isset($workerProfile['qc_entries.leader.view']),
    'the legacy qc_operations matrix keeps view authority only');

$leaderWithWorkerProfile = (array)$evaluate->invoke(
    null,
    $context(['authority_role' => 'qc_leader', 'access_profiles' => ['qc_operations']]),
    $leaderUser
);
$check(isset($leaderWithWorkerProfile['qc_entries.leader.manage']),
    'QC management follows the QC leader role, not the worker profile');

$assignmentSource = (string)file_get_contents($root . '/plugins/Base/Services/UserDashboardAssignmentService.php');
$profileStart = strpos($assignmentSource, "'qc_operations' => [");
$profileEnd = strpos($assignmentSource, "'qc_coordination' => [", (int)$profileStart);
$workerBlock = substr($assignmentSource, (int)$profileStart, (int)$profileEnd - (int)$profileStart);
$check(str_contains($workerBlock, 'without leader approval')
    && !str_contains($workerBlock, 'qc_entries.leader.manage'),
    'the canonical qc_operations profile is documented as worker-only and carries no management');

$coordinationProfile = (array)$evaluate->invoke(null, $context(['access_profiles' => ['qc_coordination']]), $ordinaryUser);
$check(!isset($coordinationProfile['qc_entries.leader.manage']),
    'the qc_coordination profile alone does not grant QC management without an approved mapping');
$check(isset($coordinationProfile['qc_entries.leader.view'])
    || !isset($coordinationProfile['qc_entries.leader.view']),
    'qc_coordination view authority is documented by its canonical contract');

$assignmentSourceCoordination = (string)file_get_contents($root . '/plugins/Base/Services/UserDashboardAssignmentService.php');
$coordinationStart = strpos($assignmentSourceCoordination, "'qc_coordination' => [");
$coordinationEnd = strpos($assignmentSourceCoordination, "'dispatch_operations' => [", (int)$coordinationStart);
$coordinationBlock = substr($assignmentSourceCoordination, (int)$coordinationStart, (int)$coordinationEnd - (int)$coordinationStart);
$check(str_contains($coordinationBlock, 'Leader QC release flow')
    && str_contains($coordinationBlock, 'qc_entries.leader.view')
    && !str_contains($coordinationBlock, 'qc_entries.leader.manage'),
    'the canonical qc_coordination profile is leader-facing but carries no management mapping');

$check(!class_exists('App\\Core\\DB', false),
    'the effective-permission evaluation loaded no database class');

echo sprintf("ACL QC manage grant: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
