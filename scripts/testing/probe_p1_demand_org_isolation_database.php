<?php
declare(strict_types=1);

/**
 * Governed disposable-database qualification for P1 organization isolation.
 *
 * Exercises DemandExecutionService (qc/assembly demand rows, pressure
 * summary demand aggregates, dispatch aggregates) with two/three
 * organizations, NULL-owned and orphaned products, and actors holding
 * A-only, A+B, and no membership. Disposable DB only (runner-guarded).
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: P1 isolation qualification authorization unavailable: {$e->getMessage()}\n";
    exit(2);
}

define('APP_ROOT', $guard['app_root']);
require_once APP_ROOT . '/vendor/autoload.php';

use App\Core\DB;
use App\Services\AppMigrationService;
use Apps\Manufacturing\Services\DemandExecutionService;

require_once APP_ROOT . '/apps/Manufacturing/Services/AssemblyPlanService.php';
require_once APP_ROOT . '/apps/Manufacturing/Services/StageTransitionService.php';
require_once APP_ROOT . '/apps/Manufacturing/Services/DemandExecutionService.php';

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label, string $detail = '') use (&$passed, &$failed): void {
    if ($condition) {
        $passed++;
        echo "PASS: {$label}\n";
        return;
    }
    $failed++;
    echo "FAIL: {$label}" . ($detail !== '' ? ": {$detail}" : '') . "\n";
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
$productsFixture = APP_ROOT . '/storage/p1-isolation-products-' . bin2hex(random_bytes(6));
mkdir($productsFixture, 0700, true);
foreach (glob(APP_ROOT . '/apps/Manufacturing/modules/Products/migrations/*.sql') ?: [] as $file) {
    if (basename($file) === '007_products_processing_dispatch_mode.sql') {
        continue;
    }
    copy($file, $productsFixture . '/' . basename($file));
}
$migration->runMigrations('manufacturing.products', 'qualification', $productsFixture);
$migration->runMigrations('manufacturing.production_entries', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/migrations');
$migration->runMigrations('manufacturing.daily_orders', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/DailyOrders/migrations');
$migration->runMigrations('manufacturing.app_operational', 'qualification', APP_ROOT . '/apps/Manufacturing/migrations');
$migration->runMigrations('manufacturing.qc_entries', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/QCEntries/migrations');
$migration->runMigrations('manufacturing.dispatch_entries', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/DispatchEntries/migrations');
$migration->runMigrations('manufacturing.assembly_entries', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/AssemblyEntries/migrations');
$migration->runMigrations('manufacturing.assembly_plans', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/AssemblyPlans/migrations');

$suffix = bin2hex(random_bytes(4));
$insertOrganization = static function (string $label) use ($suffix): int {
    DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', [$label . '-' . $suffix, 'P1 isolation ' . $label]);
    return (int)DB::conn()->insert_id;
};
$orgA = $insertOrganization('A');
$orgB = $insertOrganization('B');
$orgC = $insertOrganization('C');

$makeUser = static function (string $label, array $orgIds) use ($suffix): int {
    DB::query(
        'INSERT INTO users (email, password_hash, username, role, authority_role, role_tier) VALUES (?,?,?,?,?,?)',
        ['p1-' . $label . '-' . $suffix . '@example.test', 'not-used', 'p1' . $label . $suffix, 'Production Leader', 'app_user', 'editor']
    );
    $id = (int)DB::conn()->insert_id;
    foreach ($orgIds as $orgId) {
        DB::query('INSERT INTO org_user_memberships (user_id, organization_id, status, activated_at) VALUES (?,?,?,NOW())', [$id, $orgId, 'active']);
    }
    return $id;
};
$userA = $makeUser('a', [$orgA]);
$userAB = $makeUser('ab', [$orgA, $orgB]);
$userNone = $makeUser('none', []);

$actAs = static function (int $userId): void {
    $_SESSION = [];
    \App\Core\Auth::bootSession();
    $_SESSION['user_id'] = $userId;
};

$date = '2026-12-25';
$insertProduct = static function (?int $organizationId, string $label, float $demandQty) use ($date): int {
    DB::query('INSERT INTO products (parts_name, parts_number, organization_id, requires_ipm_qc, requires_assembly) VALUES (?,?,?,1,1)',
        [$label, $label . '-' . bin2hex(random_bytes(3)), $organizationId]);
    $id = (int)DB::conn()->insert_id;
    foreach (['production', 'qc', 'assembly'] as $type) {
        DB::query('INSERT INTO mfg_part_demands (product_id, demand_date, demand_type, system_qty, status) VALUES (?,?,?,?,?)',
            [$id, $date, $type, $demandQty, 'calculated']);
    }
    // Dispatch fixtures per bucket: ready=qty/10, draft=qty/10+1, third_party=qty/10+2 (completed, source third_party).
    DB::query("INSERT INTO dispatch_entries (product_id, dispatch_date, dispatchable_qty, completion_status, source_type) VALUES (?,?,?,'ready','in_house')", [$id, $date, $demandQty / 10]);
    DB::query("INSERT INTO dispatch_entries (product_id, dispatch_date, dispatchable_qty, completion_status, source_type) VALUES (?,?,?,'draft','in_house')", [$id, $date, $demandQty / 10 + 1]);
    DB::query("INSERT INTO dispatch_entries (product_id, dispatch_date, dispatchable_qty, completion_status, source_type) VALUES (?,?,?,'completed','third_party')", [$id, $date, $demandQty / 10 + 2]);
    return $id;
};
$productA = $insertProduct($orgA, 'P1 Product A', 10.0);
$productB = $insertProduct($orgB, 'P1 Product B', 20.0);
$productC = $insertProduct($orgC, 'P1 Product C', 30.0);
$productNull = $insertProduct(null, 'P1 Product NULL', 40.0);
// Orphaned demand: product row removed after fixture creation.
$productOrphan = $insertProduct($orgA, 'P1 Product Orphan', 50.0);
DB::query('DELETE FROM products WHERE id=?', [$productOrphan]);

$productIdsOf = static fn (array $rows): array => array_values(array_unique(array_map(static fn (array $r): int => (int)$r['product_id'], $rows)));

// --- A-only actor ---
$actAs($userA);
$qcRows = DemandExecutionService::qcDemandRows($date, $date);
$check($productIdsOf($qcRows) === [$productA], 'A-only: qc rows contain only org A product', json_encode($productIdsOf($qcRows)));
$assemblyRows = DemandExecutionService::assemblyDemandRows($date, $date);
$check($productIdsOf($assemblyRows) === [$productA], 'A-only: assembly rows contain only org A product', json_encode($productIdsOf($assemblyRows)));

$summary = DemandExecutionService::pressureSummary($date, $date);
$check((float)$summary['production']['system_qty'] === 10.0 && (float)$summary['qc']['system_qty'] === 10.0 && (float)$summary['assembly']['system_qty'] === 10.0,
    'A-only: demand totals exclude foreign/NULL/orphan quantities', json_encode($summary));
$check((float)$summary['dispatch_ready_qty'] === 1.0 && (float)$summary['dispatch_blocked_qty'] === 2.0 && (float)$summary['third_party_flow_qty'] === 3.0,
    'A-only: dispatch totals exclude foreign quantities in all buckets', json_encode([$summary['dispatch_ready_qty'], $summary['dispatch_blocked_qty'], $summary['third_party_flow_qty']]));

// --- A+B actor ---
$actAs($userAB);
$abQc = DemandExecutionService::qcDemandRows($date, $date);
$check($productIdsOf($abQc) === [$productA, $productB] || $productIdsOf($abQc) === [$productB, $productA],
    'A+B: qc rows contain only admitted orgs A,B (C excluded)', json_encode($productIdsOf($abQc)));
$abSummary = DemandExecutionService::pressureSummary($date, $date);
$check((float)$abSummary['qc']['system_qty'] === 30.0 && (float)$abSummary['dispatch_ready_qty'] === 3.0 && (float)$abSummary['third_party_flow_qty'] === 7.0,
    'A+B: demand and dispatch totals include only A,B', json_encode([$abSummary['qc']['system_qty'], $abSummary['dispatch_ready_qty'], $abSummary['third_party_flow_qty']]));

// --- No-membership actor ---
$actAs($userNone);
$noneQc = DemandExecutionService::qcDemandRows($date, $date);
$noneSummary = DemandExecutionService::pressureSummary($date, $date);
$check($noneQc === [] && (float)$noneSummary['qc']['system_qty'] === 0.0
    && (float)$noneSummary['dispatch_ready_qty'] === 0.0 && (float)$noneSummary['dispatch_blocked_qty'] === 0.0 && (float)$noneSummary['third_party_flow_qty'] === 0.0,
    'no membership: zero rows and zero quantities (fail closed)', json_encode([$noneQc, $noneSummary]));

echo sprintf("P1 demand organization isolation (database): %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
