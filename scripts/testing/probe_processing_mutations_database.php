<?php
declare(strict_types=1);

/**
 * Governed disposable-database qualification for confined processing
 * mutations delegation (Pass 199). Exercises the owning-service
 * methods the Shell routes now call — approveAssemblyDemandPlan,
 * saveAssemblyDemandPlan, createQcPlan, transitionQcPlanStatus —
 * against disposable tables: DemandEngine lifecycle semantics
 * (approve defaults, approved-status preservation on adjust), QC plan
 * lifecycle pairs, leader/organization denial, and rollback-free
 * denial (no partial writes).
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: processing mutations authorization unavailable: {$e->getMessage()}\n";
    exit(2);
}

define('APP_ROOT', $guard['app_root']);
require_once APP_ROOT . '/vendor/autoload.php';

$_SESSION = [];
\App\Core\Auth::bootSession();

// --- Controlled platform contract stubs (assignment evidence) ---
$GLOBALS['probe_context'] = [];
final class ProbeUserContextContract
{
    public function resolveUserContext(?array $user): array
    {
        return $GLOBALS['probe_context'] ?? [];
    }
}
final class ProbeAccessPolicyContract
{
    public function isAppEnabled(string $app): bool
    {
        return strtolower($app) === 'manufacturing';
    }
    public function canAccessModule(?array $user, string $key): bool
    {
        return true;
    }
}
function platform_user_context_contract(): object
{
    return new ProbeUserContextContract();
}
function platform_user_access_policy_contract(): object
{
    return new ProbeAccessPolicyContract();
}

use App\Core\DB;
use App\Services\AppMigrationService;
use Apps\Manufacturing\Services\ProcessingOperationService;

require_once APP_ROOT . '/apps/Manufacturing/Services/ProcessingOperationService.php';

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label, string $detail = '') use (&$passed, &$failed): void {
    echo ($condition ? 'PASS ' : 'FAIL ') . $label . ($detail !== '' ? ": {$detail}" : '') . "\n";
    $condition ? $passed++ : $failed++;
};

$migration = new AppMigrationService();
$migration->ensureCoreTables();
DB::query("CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL DEFAULT '',
    display_name VARCHAR(190) NULL,
    username VARCHAR(190) NULL,
    role VARCHAR(50) NOT NULL DEFAULT 'User',
    authority_role VARCHAR(50) NULL,
    role_tier VARCHAR(50) NULL,
    account_status VARCHAR(30) NOT NULL DEFAULT 'active',
    twofa_enabled TINYINT(1) NOT NULL DEFAULT 0,
    twofa_secret VARCHAR(255) NULL,
    auth_session_version INT NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$migration->runMigrations('platform.organization', 'qualification', APP_ROOT . '/apps/Platform/modules/Organization/migrations');
$migration->runMigrations('shared', 'qualification', APP_ROOT . '/apps/Shared/migrations');
// qc_plans migrations applied in filename order (001_assigned_to must
// follow 001_qc_plans; the migration runner's version handling can skip it).
foreach (['001_qc_plans.sql', '001_assigned_to.sql', '002_audit_names.sql'] as $qcMigrationFile) {
    foreach (array_filter(array_map('trim', explode(';', (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/QCPlans/migrations/' . $qcMigrationFile)))) as $statement) {
        DB::query($statement);
    }
}

DB::query("CREATE TABLE IF NOT EXISTS products (id INT AUTO_INCREMENT PRIMARY KEY, parts_name VARCHAR(190) NOT NULL DEFAULT '', parts_number VARCHAR(190) NOT NULL DEFAULT '', organization_id INT NULL, is_active TINYINT(1) NOT NULL DEFAULT 1)");

$suffix = bin2hex(random_bytes(4));
$insertOrganization = static function (string $label) use ($suffix): int {
    DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', [$label . '-' . $suffix, 'Processing ' . $label]);
    return (int)DB::conn()->insert_id;
};
$orgA = $insertOrganization('A');
$orgB = $insertOrganization('B');

$insertUser = static function (string $label, string $role = 'Production Leader') use ($suffix): array {
    DB::query(
        'INSERT INTO users (email, password_hash, username, display_name, role, authority_role, role_tier) VALUES (?,?,?,?,?,?,?)',
        ['proc-' . $label . '-' . $suffix . '@example.test', 'not-used', 'proc' . $label . $suffix, 'User ' . $label, $role, 'app_user', 'editor']
    );
    $id = (int)DB::conn()->insert_id;
    return ['id' => $id, 'email' => 'proc-' . $label . '-' . $suffix . '@example.test', 'username' => 'proc' . $label . $suffix, 'display_name' => 'User ' . $label, 'role' => $role, 'authority_role' => 'app_user'];
};
$actorA = $insertUser('a', 'QC Leader');
$actorB = $insertUser('b');
DB::query('INSERT INTO org_user_memberships (user_id, organization_id, status, activated_at) VALUES (?,?,?,NOW())', [$actorA['id'], $orgA, 'active']);
DB::query('INSERT INTO org_user_memberships (user_id, organization_id, status, activated_at) VALUES (?,?,?,NOW())', [$actorB['id'], $orgB, 'active']);

DB::query('INSERT INTO products (parts_name, parts_number, organization_id, is_active) VALUES (?,?,?,1)', ['Processing A1', 'PA1-' . $suffix, $orgA]);
$productA = (int)DB::conn()->insert_id;

$setLeaderContext = static function (int $productId): void {
    $GLOBALS['probe_context'] = [
        'active_assigned_apps' => ['manufacturing'],
        'access_profiles' => ['production_operations', 'qc_coordination'],
        'app_roles' => ['qc_leader'],
        'duty_codes' => [],
        'authority_role' => 'app_user',
        'account_class' => 'app_user',
        'dashboard_type' => 'qc_leader',
        'scope' => ['part_ids' => [$productId]],
    ];
};
$setContext = static function (array $context): void {
    $GLOBALS['probe_context'] = $context;
};
$setLeaderContext($productA);

// 1) Assembly demand create via owning service.
ProcessingOperationService::saveAssemblyDemandPlan(date('Y-m-d'), $productA, 15.0, 'probe create', $actorA);
$demand = DB::fetchOne("SELECT * FROM mfg_part_demands WHERE product_id = ? AND demand_type = 'assembly' LIMIT 1", [$productA]);
$check(is_array($demand) && ($demand['status'] ?? '') === 'adjusted' && abs((float)($demand['system_qty'] ?? -1) - 15.0) < 0.001 && abs((float)($demand['adjusted_qty'] ?? -1) - 15.0) < 0.001, 'assembly demand created adjusted via DemandEngine', json_encode($demand));
$demandId = (int)$demand['id'];

// 2) Re-save adjusts quantity (not a duplicate row).
ProcessingOperationService::saveAssemblyDemandPlan(date('Y-m-d'), $productA, 20.0, 'probe adjust', $actorA);
$demand2 = DB::fetchOne('SELECT * FROM mfg_part_demands WHERE id = ?', [$demandId]);
$count = (int)(DB::fetchOne("SELECT COUNT(*) AS n FROM mfg_part_demands WHERE product_id = ? AND demand_type = 'assembly'", [$productA])['n'] ?? 0);
$check($count === 1 && abs((float)($demand2['adjusted_qty'] ?? -1) - 20.0) < 0.001 && ($demand2['status'] ?? '') === 'adjusted', 're-save adjusts the single demand row', json_encode($demand2));

// 3) Approve through owning lifecycle: approved_qty falls back to adjusted, actor stamped.
ProcessingOperationService::approveAssemblyDemandPlan($demandId, $actorA);
$approved = DB::fetchOne('SELECT * FROM mfg_part_demands WHERE id = ?', [$demandId]);
$check(($approved['status'] ?? '') === 'approved' && abs((float)($approved['approved_qty'] ?? -1) - 20.0) < 0.001 && trim((string)($approved['approved_by'] ?? '')) !== '', 'approve sets approved_qty fallback and actor', json_encode([$approved['status'] ?? null, $approved['approved_qty'] ?? null, $approved['approved_by'] ?? null]));

// 4) Adjust after approval preserves approved lifecycle (old route reset it to adjusted).
ProcessingOperationService::saveAssemblyDemandPlan(date('Y-m-d'), $productA, 25.0, 'post-approve adjust', $actorA);
$afterAdjust = DB::fetchOne('SELECT * FROM mfg_part_demands WHERE id = ?', [$demandId]);
$check(($afterAdjust['status'] ?? '') === 'approved' && abs((float)($afterAdjust['adjusted_qty'] ?? -1) - 25.0) < 0.001 && abs((float)($afterAdjust['approved_qty'] ?? -1) - 20.0) < 0.001, 'adjust after approval preserves approved status and quantity', json_encode([$afterAdjust['status'] ?? null, $afterAdjust['adjusted_qty'] ?? null, $afterAdjust['approved_qty'] ?? null]));

// 5) Foreign actor (org B member, same stubbed scope) denied on approve + create; no writes.
$setLeaderContext($productA);
$threw = false;
try {
    ProcessingOperationService::approveAssemblyDemandPlan($demandId, $actorB);
} catch (Throwable) {
    $threw = true;
}
$check($threw, 'foreign-organization actor denied assembly approval');
$threw = false;
try {
    ProcessingOperationService::saveAssemblyDemandPlan(date('Y-m-d', strtotime('+1 day')), $productA, 5.0, 'foreign', $actorB);
} catch (Throwable) {
    $threw = true;
}
$foreignRow = DB::fetchOne("SELECT id FROM mfg_part_demands WHERE product_id = ? AND demand_date = ?", [$productA, date('Y-m-d', strtotime('+1 day'))]);
$check($threw && !is_array($foreignRow), 'foreign-organization actor denied assembly create, no row written');

// 6) QC plan create + lifecycle transitions by leader actor.
ProcessingOperationService::createQcPlan(date('Y-m-d'), $productA, 30.0, 'Normal', 'probe qc', $actorA);
$qcPlan = DB::fetchOne('SELECT * FROM qc_plans WHERE product_id = ? ORDER BY id DESC LIMIT 1', [$productA]);
$check(is_array($qcPlan) && ($qcPlan['status'] ?? '') === 'System Generated', 'QC plan created in System Generated state', json_encode($qcPlan['status'] ?? null));
$qcPlanId = (int)$qcPlan['id'];

ProcessingOperationService::transitionQcPlanStatus($qcPlanId, 'verified by qc', $actorA);
$qcAfterVerify = DB::fetchOne('SELECT status FROM qc_plans WHERE id = ?', [$qcPlanId]);
$check(($qcAfterVerify['status'] ?? '') === 'verified by qc', 'QC plan System Generated -> verified by qc');

ProcessingOperationService::transitionQcPlanStatus($qcPlanId, 'approved by authority', $actorA);
$qcAfterApprove = DB::fetchOne('SELECT status FROM qc_plans WHERE id = ?', [$qcPlanId]);
$check(($qcAfterApprove['status'] ?? '') === 'approved by authority', 'QC plan verified -> approved by authority');

// Invalid pair (approved -> verified) denied, status unchanged.
$threw = false;
try {
    ProcessingOperationService::transitionQcPlanStatus($qcPlanId, 'verified by qc', $actorA);
} catch (Throwable) {
    $threw = true;
}
$qcFinal = DB::fetchOne('SELECT status FROM qc_plans WHERE id = ?', [$qcPlanId]);
$check($threw && ($qcFinal['status'] ?? '') === 'approved by authority', 'invalid QC transition denied with no write');

// 7) Non-leader context denied on QC transition (fresh plan).
ProcessingOperationService::createQcPlan(date('Y-m-d'), $productA, 10.0, 'Normal', 'probe qc 2', $actorA);
$qcPlan2 = DB::fetchOne('SELECT * FROM qc_plans WHERE product_id = ? ORDER BY id DESC LIMIT 1', [$productA]);
$setContext([
    'active_assigned_apps' => ['manufacturing'],
    'access_profiles' => ['production_operations'],
    'app_roles' => [],
    'duty_codes' => [],
    'authority_role' => 'app_user',
    'account_class' => 'app_user',
    'scope' => ['part_ids' => [$productA]],
]);
$threw = false;
try {
    ProcessingOperationService::transitionQcPlanStatus((int)$qcPlan2['id'], 'verified by qc', $actorA);
} catch (Throwable) {
    $threw = true;
}
$qc2After = DB::fetchOne('SELECT status FROM qc_plans WHERE id = ?', [(int)$qcPlan2['id']]);
$check($threw && ($qc2After['status'] ?? '') === 'System Generated', 'non-leader context denied QC transition, status unchanged');

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
