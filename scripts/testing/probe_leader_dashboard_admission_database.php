<?php

declare(strict_types=1);

/**
 * Governed disposable-database qualification for leader dashboard
 * organization admission on the DailyOrders operator surface (Pass 39).
 *
 * Seeds two organizations plus a legacy NULL-owned product and exercises
 * the real DailyOrdersAdapter explicit-actor admission
 * (eligibleMembershipsForUserId + indexOrganizationPredicate): an actor
 * admitted to organization A sees A-owned and legacy orders but never
 * B-owned orders; a null actor keeps the legacy unfiltered behavior; a
 * malformed actor fails closed with no rows. The Demand snapshot
 * (PartsMasterSnapshotService) receives the same two-organization
 * assertions, the QC leader dashboard RunNow dataset (session actor), and
 * the Machine leader dashboard machine/plan datasets (session actor), and
 * the Assembly operator adapter dataset, and the Processing operator
 * projection (products, assembly rows, QC rows), and the Dispatch leader
 * dashboard ready queue (published explicit-actor contract), and the
 * Coverage operator adapter (pre-existing explicit-actor pattern), and
 * the Materials operator adapter (mapping-derived visibility), and the
 * ProductionOperationService queue/status-filter datasets, and urgent
 * parts evidence, production focus queue, leave-impact alerts, and the
 * leader print pack, creation-briefing slot/comparison evidence, and
 * exact-plan recorded-entry admission, exact-plan planning readiness
 * states, briefing material estimates, and briefing runtime-overflow
 * evidence, free-machine slot evidence, and selected-machine
 * availability/capacity/roster evidence, and exact-plan QC evidence
 * withholding without a leader-view grant (incl. handoff/disposition),
 * and production-focus today-aggregate organization filtering
 * (incl. overstock tile, incl. no-membership legacy-only branch),
 * print-pack roster evidence, exact-plan status summaries, and
 * lifecycle gating, dispatch-draft eligibility fail-closed checks, and
 * queue setup-evidence reasons (incl. pinned positive path and
 * identity-mismatch/missing-snapshot negatives, malformed/incomplete/
 * unsupported-contract reasons), assignment-scoped focus datasets, and
 * denied-scope fail-closed behavior, malformed plan-filter handling,
 * status-filter normalization edges (incl. alias/case canonicalization
 * positive InProgress selection, positive Draft selection, and
 * terminal-status queue exclusion, incl. exact-plan terminal
 * reachability, cancelled-terminal exclusion/reachability, and
 * past-due/future queue-branch visibility incl. branch variants,
 * past-due Draft routing, future InProgress routing, and per-branch
 * LIMIT truncation incl. earliest-date ordering, past-due window
 * included, upcoming window included, same-date tie-breaks included
 * for past-due, draft, and upcoming branches, and denied-scope
 * briefing behavior (both part- and machine-dimension sentinels), and
 * denied-scope urgent-parts behavior, denied-scope leave/print
 * behavior, denied-scope exact-plan fail-closed behavior, and
 * scoped-out exact-plan denial (product- and machine-dimension,
 * incl. admitted-plan machine-scope downgrade, and admitted-plan
 * product-scope denial, and legacy-plan machine/product scope
 * denial, and malformed-scope null-scope fail-closed).
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: leader dashboard admission authorization unavailable: {$e->getMessage()}\n";
    exit(2);
}

define('APP_ROOT', $guard['app_root']);
require_once APP_ROOT . '/vendor/autoload.php';

// QC admission resolves memberships for the ambient session actor; start
// the session before any output so bootSession stays silent.
$_SESSION = [];
\App\Core\Auth::bootSession();

use App\Core\DB;
use App\Services\AppMigrationService;
use Apps\Manufacturing\Services\OperatorLayerAdapters\DailyOrdersAdapter;
use Plugins\Products\Services\PartsMasterSnapshotService;
use Plugins\QCEntries\Services\QcLeaderDashboardService;
use Plugins\Machines\Services\MachineLeaderDashboardService;
use Apps\Manufacturing\Services\OperatorLayerAdapters\AssemblyAdapter;
use Apps\Manufacturing\Services\ProcessingOperationService;
use Plugins\DispatchEntries\Services\DispatchLeaderDashboardService;
use Apps\Manufacturing\Services\OperatorLayerAdapters\CoverageAdapter;
use Apps\Manufacturing\Services\OperatorLayerAdapters\MaterialsAdapter;
use Apps\Manufacturing\Services\ProductionOperationService;

require_once APP_ROOT . '/apps/Manufacturing/Services/OperatorLayerAdapters/DailyOrdersAdapter.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/Products/Services/PartsMasterSnapshotService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/QCEntries/Services/QcLeaderDashboardService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/Machines/Services/MachineLeaderDashboardService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/InjectionMolding/Services/MoldRevisionReadService.php';
require_once APP_ROOT . '/apps/Catalog/Services/ProductOrganizationScope.php';
require_once APP_ROOT . '/apps/Manufacturing/Services/OperatorLayerAdapters/AssemblyAdapter.php';
require_once APP_ROOT . '/apps/Manufacturing/Services/ProcessingOperationService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/DispatchEntries/Services/DispatchLeaderDashboardService.php';
require_once APP_ROOT . '/apps/Manufacturing/Services/OperatorLayerAdapters/CoverageAdapter.php';
require_once APP_ROOT . '/apps/Manufacturing/Services/OperatorLayerAdapters/MaterialsAdapter.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/MaterialManagement/Services/MaterialSchemaService.php';

// QC dashboard assignment scope comes from the platform user-context
// contract; stub only that shape (everyone unrestricted assignment) so the
// membership-admission layer under test is the deciding boundary.
$GLOBALS['dashboardAdmissionContext'] = ['scope' => ['machine_ids' => [], 'part_ids' => [], 'task_types' => []]];
if (!function_exists('platform_user_access_policy_contract')) {
    function platform_user_access_policy_contract(): object
    {
        return new class () {
            public function isAppEnabled(string $app): bool
            {
                return $app === 'manufacturing';
            }

            public function canAccessModule(?array $user, string $module): bool
            {
                return in_array(strtolower($module), ['assembly', 'qc', 'production'], true);
            }
        };
    }
}
if (!function_exists('platform_user_context_contract')) {
    function platform_user_context_contract(): object
    {
        return new class () {
            public function resolveUserContext(?array $user): array
            {
                return $GLOBALS['dashboardAdmissionContext'];
            }
        };
    }
}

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

$productsFixture = APP_ROOT . '/storage/dashboard-admission-products-' . bin2hex(random_bytes(6));
mkdir($productsFixture, 0700, true);
foreach (glob(APP_ROOT . '/apps/Manufacturing/modules/Products/migrations/*.sql') ?: [] as $file) {
    if (basename($file) === '007_products_processing_dispatch_mode.sql') {
        continue;
    }
    copy($file, $productsFixture . '/' . basename($file));
}
$migration->runMigrations('manufacturing.products', 'qualification', $productsFixture);
$migration->runMigrations('manufacturing.daily_orders', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/DailyOrders/migrations');
$migration->runMigrations('manufacturing.production_plans', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/migrations');
$migration->runMigrations('manufacturing.production_entries', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/migrations');
$migration->runMigrations('manufacturing.qc_plans', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/QCPlans/migrations');
$migration->runMigrations('manufacturing.qc_entries', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/QCEntries/migrations');
$migration->runMigrations('manufacturing.dispatch_entries', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/DispatchEntries/migrations');
$migration->runMigrations('manufacturing.machines', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/Machines/migrations');
$migration->runMigrations('manufacturing.assembly_entries', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/AssemblyEntries/migrations');
$migration->runMigrations('manufacturing.assembly_plans', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/AssemblyPlans/migrations');
$migration->runMigrations('manufacturing.injection_molding', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/InjectionMolding/migrations');
$migration->runMigrations('manufacturing.bom', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/Bom/migrations');
$migration->runMigrations('manufacturing.ledger', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/Ledger/migrations');

// user_operational_scopes has no migration (created inline by existing
// probes); the snapshot assignment lookup needs the minimal shape.
DB::query("CREATE TABLE IF NOT EXISTS user_operational_scopes (
    id BIGINT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, machine_id INT NULL,
    part_id INT NULL, is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$suffix = bin2hex(random_bytes(4));
$insertOrganization = static function (string $label) use ($suffix): int {
    DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', [$label . '-' . $suffix, 'Dashboard admission ' . $label]);
    return (int)DB::conn()->insert_id;
};
$orgA = $insertOrganization('A');
$orgB = $insertOrganization('B');
$check($orgA > 0 && $orgB > 0 && $orgA !== $orgB, 'two organizations seeded');

DB::query(
    'INSERT INTO users (email, password_hash, username, role, authority_role, role_tier) VALUES (?,?,?,?,?,?)',
    ['dashboard-admission-' . $suffix . '@example.test', 'not-used', 'dashadm' . $suffix, 'Production Leader', 'app_user', 'editor']
);
$actorAId = (int)DB::conn()->insert_id;
DB::query(
    'INSERT INTO org_user_memberships (user_id, organization_id, status, activated_at) VALUES (?,?,?,NOW())',
    [$actorAId, $orgA, 'active']
);
$check($actorAId > 0, 'organization-A actor seeded');

$insertProduct = static function (?int $organizationId, string $label): int {
    DB::query(
        'INSERT INTO products (parts_name, parts_number, organization_id) VALUES (?,?,?)',
        [$label, $label . '-' . bin2hex(random_bytes(3)), $organizationId]
    );
    return (int)DB::conn()->insert_id;
};
$productA = $insertProduct($orgA, 'Admission A part');
$productB = $insertProduct($orgB, 'Admission B part');
$productLegacy = $insertProduct(null, 'Admission legacy part');

$insertOrder = static function (int $productId, string $label) use ($suffix): int {
    // PHP date (not CURDATE()) so seeded rows fall inside the adapter's
    // week window even when disposable MySQL timezone differs from PHP.
    DB::query(
        'INSERT INTO daily_orders (order_date, required_date, customer_name, product_id, qty, coverage_pct, coverage_status, shortage_qty, status)
         VALUES (?, ?, ?, ?, 10, 50, ?, 5, ?)',
        [date('Y-m-d'), date('Y-m-d'), 'Admission customer ' . $label . '-' . $suffix, $productId, 'Low', 'Open']
    );
    return (int)DB::conn()->insert_id;
};
$orderA = $insertOrder($productA, 'A');
$orderB = $insertOrder($productB, 'B');
$orderLegacy = $insertOrder($productLegacy, 'legacy');
$check($orderA > 0 && $orderB > 0 && $orderLegacy > 0, 'daily orders seeded for A, B and legacy products');

$rowProductIds = static function (array $result): array {
    $ids = [];
    foreach ((array)($result['rows'] ?? []) as $row) {
        if (is_array($row) && isset($row['product_id'])) {
            $ids[] = (int)$row['product_id'];
        }
    }
    return $ids;
};


// Actor admitted to A only: sees A + legacy, never B.
$forA = DailyOrdersAdapter::getData([], ['id' => $actorAId]);
$forAIds = $rowProductIds($forA);
$check(in_array($productA, $forAIds, true), 'organization-A actor sees own-organization orders', json_encode($forAIds));
$check(!in_array($productB, $forAIds, true), 'organization-A actor never sees foreign-organization orders', json_encode($forAIds));
$check(in_array($productLegacy, $forAIds, true), 'organization-A actor keeps legacy NULL-owned visibility', json_encode($forAIds));
$check(($forA['error'] ?? '') === '', 'organization-A actor read has no error', (string)($forA['error'] ?? ''));

// Null actor (legacy/non-operator callers): previous unfiltered behavior.
$forNull = DailyOrdersAdapter::getData([], null);
$forNullIds = $rowProductIds($forNull);
$check(
    in_array($productA, $forNullIds, true) && in_array($productB, $forNullIds, true) && in_array($productLegacy, $forNullIds, true),
    'null actor keeps legacy unfiltered behavior',
    json_encode($forNullIds)
);

// Malformed actor: fails closed with no rows.
$forMalformed = DailyOrdersAdapter::getData([], ['username' => 'no-id']);
$check(($forMalformed['rows'] ?? []) === [], 'malformed actor fails closed with no rows');
$check(($forMalformed['error'] ?? '') !== '', 'malformed actor surfaces an error state');

// Demand snapshot (PartsMasterSnapshotService, Pass 23 admission):
// identified actor sees own + legacy parts, never foreign; userId 0 legacy.
$snapshotPartIds = static function (array $snapshot): array {
    $ids = [];
    foreach ((array)($snapshot['rows'] ?? []) as $row) {
        if (is_array($row) && isset($row['part_id'])) {
            $ids[] = (int)$row['part_id'];
        }
    }
    return $ids;
};
$snapshotForA = PartsMasterSnapshotService::build('', '1', date('Y-m-d'), $actorAId, 'all', 'coverage_balance_qty', 'asc');
$snapshotForAIds = $snapshotPartIds($snapshotForA);
$check(in_array($productA, $snapshotForAIds, true), 'demand snapshot: organization-A actor sees own-organization parts', json_encode($snapshotForAIds));
$check(!in_array($productB, $snapshotForAIds, true), 'demand snapshot: organization-A actor never sees foreign-organization parts', json_encode($snapshotForAIds));
$check(in_array($productLegacy, $snapshotForAIds, true), 'demand snapshot: organization-A actor keeps legacy NULL-owned visibility', json_encode($snapshotForAIds));

$snapshotForAnon = PartsMasterSnapshotService::build('', '1', date('Y-m-d'), 0, 'all', 'coverage_balance_qty', 'asc');
$snapshotForAnonIds = $snapshotPartIds($snapshotForAnon);
$check(
    in_array($productA, $snapshotForAnonIds, true) && in_array($productB, $snapshotForAnonIds, true) && in_array($productLegacy, $snapshotForAnonIds, true),
    'demand snapshot: unidentified actor keeps legacy unfiltered behavior',
    json_encode($snapshotForAnonIds)
);

// QC leader dashboard (Pass 18 admission): session actor A sees A + legacy
// RunNow rows, never B; null user keeps previous unfiltered behavior.
$insertQcPlan = static function (int $productId): int {
    DB::query(
        'INSERT INTO qc_plans (plan_date, required_date, product_id, planned_qty, priority, status) VALUES (?, ?, ?, 10, ?, ?)',
        [date('Y-m-d'), date('Y-m-d'), $productId, 'Normal', 'Open']
    );
    return (int)DB::conn()->insert_id;
};
$qcPlanA = $insertQcPlan($productA);
$qcPlanB = $insertQcPlan($productB);
$qcPlanLegacy = $insertQcPlan($productLegacy);
$check($qcPlanA > 0 && $qcPlanB > 0 && $qcPlanLegacy > 0, 'qc plans seeded for A, B and legacy products');

$_SESSION['user_id'] = $actorAId;
$qcForA = QcLeaderDashboardService::build(['date' => date('Y-m-d')], ['id' => $actorAId]);
$qcForAIds = [];
foreach ((array)($qcForA['run_now'] ?? []) as $qcRow) {
    if (is_array($qcRow) && isset($qcRow['product_id'])) {
        $qcForAIds[] = (int)$qcRow['product_id'];
    }
}
$check(in_array($productA, $qcForAIds, true), 'qc dashboard: organization-A actor sees own-organization RunNow rows', json_encode($qcForAIds));
$check(!in_array($productB, $qcForAIds, true), 'qc dashboard: organization-A actor never sees foreign-organization RunNow rows', json_encode($qcForAIds));
$check(in_array($productLegacy, $qcForAIds, true), 'qc dashboard: organization-A actor keeps legacy NULL-owned visibility', json_encode($qcForAIds));

$qcForNull = QcLeaderDashboardService::build(['date' => date('Y-m-d')], null);
$qcForNullIds = [];
foreach ((array)($qcForNull['run_now'] ?? []) as $qcRow) {
    if (is_array($qcRow) && isset($qcRow['product_id'])) {
        $qcForNullIds[] = (int)$qcRow['product_id'];
    }
}
$check(
    in_array($productA, $qcForNullIds, true) && in_array($productB, $qcForNullIds, true) && in_array($productLegacy, $qcForNullIds, true),
    'qc dashboard: null actor keeps legacy unfiltered behavior',
    json_encode($qcForNullIds)
);

// Machine leader dashboard (Pass 19 admission): actor A sees A-owned and
// legacy machines/plans, never B-owned; null user keeps previous behavior.
$insertMachine = static function (?int $organizationId, string $label) use ($suffix): int {
    DB::query(
        'INSERT INTO machines (machine_no, machine_name, organization_id, status, is_active) VALUES (?,?,?,?,1)',
        [$label . '-' . $suffix . '-' . bin2hex(random_bytes(3)), $label, $organizationId, 'Available']
    );
    return (int)DB::conn()->insert_id;
};
$machineA = $insertMachine($orgA, 'Admission machine A');
$machineB = $insertMachine($orgB, 'Admission machine B');
$machineLegacy = $insertMachine(null, 'Admission machine legacy');
$insertPlan = static function (?int $organizationId, int $machineId, int $productId): int {
    DB::query(
        'INSERT INTO production_plans (plan_date, machine_id, product_id, planned_qty, sequence_no, status, organization_id) VALUES (?, ?, ?, 10, 1, ?, ?)',
        [date('Y-m-d'), $machineId, $productId, 'Planned', $organizationId]
    );
    return (int)DB::conn()->insert_id;
};
$planA = $insertPlan($orgA, $machineA, $productA);
$planB = $insertPlan($orgB, $machineB, $productB);
$planLegacy = $insertPlan(null, $machineLegacy, $productLegacy);
$check($machineA > 0 && $machineB > 0 && $machineLegacy > 0 && $planA > 0 && $planB > 0 && $planLegacy > 0, 'machines and production plans seeded for A, B and legacy');

$_SESSION['user_id'] = $actorAId;
$machineForA = MachineLeaderDashboardService::build(['date' => date('Y-m-d')], ['id' => $actorAId]);
$machineIdsOf = static function (array $rows): array {
    $ids = [];
    foreach ($rows as $row) {
        if (is_array($row) && isset($row['id'])) {
            $ids[] = (int)$row['id'];
        }
    }
    return $ids;
};
$assignedForA = $machineIdsOf((array)($machineForA['assigned_machines'] ?? []));
$check(in_array($machineA, $assignedForA, true), 'machine dashboard: organization-A actor sees own-organization machines', json_encode($assignedForA));
$check(!in_array($machineB, $assignedForA, true), 'machine dashboard: organization-A actor never sees foreign-organization machines', json_encode($assignedForA));
$check(in_array($machineLegacy, $assignedForA, true), 'machine dashboard: organization-A actor keeps legacy NULL-owned machinery visibility', json_encode($assignedForA));
$filterForA = $machineIdsOf((array)($machineForA['filters']['machines'] ?? []));
$check(!in_array($machineB, $filterForA, true) && in_array($machineA, $filterForA, true), 'machine dashboard: A actor filter list excludes foreign machine', json_encode($filterForA));
$runNowMachineIds = [];
foreach ((array)($machineForA['run_now'] ?? []) as $machineRow) {
    if (is_array($machineRow) && isset($machineRow['machine_id'])) {
        $runNowMachineIds[] = (int)$machineRow['machine_id'];
    }
}
$check(in_array($machineA, $runNowMachineIds, true) && !in_array($machineB, $runNowMachineIds, true), 'machine dashboard: A actor RunNow plans exclude foreign machine plans', json_encode($runNowMachineIds));

$machineForNull = MachineLeaderDashboardService::build(['date' => date('Y-m-d')], null);
$assignedForNull = $machineIdsOf((array)($machineForNull['assigned_machines'] ?? []));
$check(
    in_array($machineA, $assignedForNull, true) && in_array($machineB, $assignedForNull, true) && in_array($machineLegacy, $assignedForNull, true),
    'machine dashboard: null actor keeps legacy unfiltered behavior',
    json_encode($assignedForNull)
);

// Assembly adapter (Pass 20 admission): Processing read scope via stubbed
// assignment context; membership predicate decides organization visibility.
$GLOBALS['dashboardAdmissionContext'] = [
    'active_assigned_apps' => ['manufacturing'],
    'assigned_apps' => ['manufacturing'],
    'scope' => ['machine_ids' => [], 'part_ids' => [], 'task_types' => []],
    'access_profiles' => ['assembly_operations'],
    'duty_codes' => '',
    'app_roles' => [],
];
$insertAssemblyEntry = static function (int $productId): int {
    DB::query(
        'INSERT INTO mfg_assembly_entries (product_id, assembly_date, planned_qty, completed_qty, rejected_qty, status) VALUES (?, ?, 10, 4, 0, ?)',
        [$productId, date('Y-m-d'), 'in_progress']
    );
    return (int)DB::conn()->insert_id;
};
$assemblyA = $insertAssemblyEntry($productA);
$assemblyB = $insertAssemblyEntry($productB);
$assemblyLegacy = $insertAssemblyEntry($productLegacy);
$check($assemblyA > 0 && $assemblyB > 0 && $assemblyLegacy > 0, 'assembly entries seeded for A, B and legacy products');

$_SESSION['user_id'] = $actorAId;
$assemblyForA = AssemblyAdapter::getData(0, ['id' => $actorAId]);
$assemblyNamesForA = [];
foreach ((array)($assemblyForA['today_entries'] ?? []) as $assemblyRow) {
    if (is_array($assemblyRow) && isset($assemblyRow['product_name'])) {
        $assemblyNamesForA[] = (string)$assemblyRow['product_name'];
    }
}
$check(in_array('Admission A part', $assemblyNamesForA, true), 'assembly adapter: organization-A actor sees own-organization entries', json_encode($assemblyNamesForA));
$check(!in_array('Admission B part', $assemblyNamesForA, true), 'assembly adapter: organization-A actor never sees foreign-organization entries', json_encode($assemblyNamesForA));
$check(in_array('Admission legacy part', $assemblyNamesForA, true), 'assembly adapter: organization-A actor keeps legacy NULL-owned visibility', json_encode($assemblyNamesForA));
$check((int)($assemblyForA['kpi']['today_total'] ?? 0) === 2, 'assembly adapter: A actor KPI counts only admitted entries', (string)($assemblyForA['kpi']['today_total'] ?? 'none'));

$assemblyForNull = AssemblyAdapter::getData(0, null);
$check((int)($assemblyForNull['kpi']['today_total'] ?? 0) === 3, 'assembly adapter: null actor keeps legacy unfiltered behavior', (string)($assemblyForNull['kpi']['today_total'] ?? 'none'));

// Processing operator projection (Pass 20 admission): products selector,
// assembly demand rows and QC plan rows all exclude foreign-organization
// products for an A-only session actor; null user fails closed entirely.
$GLOBALS['dashboardAdmissionContext']['access_profiles'] = ['assembly_operations', 'qc_operations'];
$insertDemand = static function (int $productId): int {
    DB::query(
        'INSERT INTO mfg_part_demands (product_id, demand_date, demand_type, system_qty, status) VALUES (?, ?, ?, 10, ?)',
        [$productId, date('Y-m-d'), 'assembly', 'adjusted']
    );
    return (int)DB::conn()->insert_id;
};
$demandA = $insertDemand($productA);
$demandB = $insertDemand($productB);
$demandLegacy = $insertDemand($productLegacy);
$check($demandA > 0 && $demandB > 0 && $demandLegacy > 0, 'assembly demands seeded for A, B and legacy products');

$_SESSION['user_id'] = $actorAId;
$processingForA = ProcessingOperationService::operatorFocus(date('Y-m-d'), ['id' => $actorAId], 0, 'operator');
$check(($processingForA['authorized'] ?? false) === true, 'processing projection: organization-A actor authorized');
$processingIdsOf = static function (array $rows, string $key = 'product_id'): array {
    $ids = [];
    foreach ($rows as $row) {
        if (is_array($row) && isset($row[$key])) {
            $ids[] = (int)$row[$key];
        }
    }
    return $ids;
};
$processingProductIds = $processingIdsOf((array)($processingForA['products'] ?? []), 'id');
$check(
    in_array($productA, $processingProductIds, true) && !in_array($productB, $processingProductIds, true) && in_array($productLegacy, $processingProductIds, true),
    'processing projection: product selector excludes foreign organization',
    json_encode($processingProductIds)
);
$processingAssemblyIds = $processingIdsOf((array)($processingForA['assembly_rows'] ?? []));
$check(
    in_array($productA, $processingAssemblyIds, true) && !in_array($productB, $processingAssemblyIds, true) && in_array($productLegacy, $processingAssemblyIds, true),
    'processing projection: assembly rows exclude foreign organization',
    json_encode($processingAssemblyIds)
);
$processingQcIds = $processingIdsOf((array)($processingForA['qc_rows'] ?? []));
$check(
    in_array($productA, $processingQcIds, true) && !in_array($productB, $processingQcIds, true) && in_array($productLegacy, $processingQcIds, true),
    'processing projection: QC rows exclude foreign organization',
    json_encode($processingQcIds)
);

$processingForNull = ProcessingOperationService::operatorFocus(date('Y-m-d'), null, 0, 'operator');
$check(($processingForNull['authorized'] ?? true) === false, 'processing projection: null actor fails closed unauthorized');

// Dispatch leader dashboard (published 3e3a5108 contract): explicit actor
// memberships via the shared index predicate; unresolved actor fails
// closed to the empty payload (no legacy passthrough).
$insertDispatch = static function (int $productId): int {
    DB::query(
        'INSERT INTO dispatch_entries (dispatch_date, product_id, dispatchable_qty, dispatch_status) VALUES (?, ?, 5, ?)',
        [date('Y-m-d'), $productId, 'Ready']
    );
    return (int)DB::conn()->insert_id;
};
$dispatchA = $insertDispatch($productA);
$dispatchB = $insertDispatch($productB);
$dispatchLegacy = $insertDispatch($productLegacy);
$check($dispatchA > 0 && $dispatchB > 0 && $dispatchLegacy > 0, 'dispatch entries seeded for A, B and legacy products');

$dispatchForA = DispatchLeaderDashboardService::build(['date' => date('Y-m-d')], ['id' => $actorAId]);
$dispatchReadyIds = [];
foreach ((array)($dispatchForA['ready_now'] ?? []) as $dispatchRow) {
    if (is_array($dispatchRow) && isset($dispatchRow['product_id'])) {
        $dispatchReadyIds[] = (int)$dispatchRow['product_id'];
    }
}
$check(in_array($productA, $dispatchReadyIds, true), 'dispatch dashboard: organization-A actor sees own-organization ready rows', json_encode($dispatchReadyIds));
$check(!in_array($productB, $dispatchReadyIds, true), 'dispatch dashboard: organization-A actor never sees foreign-organization ready rows', json_encode($dispatchReadyIds));
$check(in_array($productLegacy, $dispatchReadyIds, true), 'dispatch dashboard: organization-A actor keeps legacy NULL-owned visibility', json_encode($dispatchReadyIds));

$dispatchForNull = DispatchLeaderDashboardService::build(['date' => date('Y-m-d')], null);
$check(
    ($dispatchForNull['ready_now'] ?? null) === [] && (int)($dispatchForNull['kpi']['ready_now'] ?? -1) === 0,
    'dispatch dashboard: unresolved actor fails closed to empty payload'
);

// Coverage adapter (pre-existing explicit-actor admission): A actor sees
// A + legacy demand only; unresolved actor fails closed with error state.
$coverageForA = CoverageAdapter::getData(['id' => $actorAId]);
$check((int)($coverageForA['summary']['open_orders'] ?? -1) === 2, 'coverage adapter: organization-A actor counts own + legacy orders only', (string)($coverageForA['summary']['open_orders'] ?? 'none'));
$check(
    (float)($coverageForA['summary']['demand_qty'] ?? -1) === 20.0 && (float)($coverageForA['summary']['shortage_qty'] ?? -1) === 10.0,
    'coverage adapter: A actor demand/shortage exclude foreign organization'
);
$coverageCriticalIds = [];
foreach ((array)($coverageForA['critical_orders'] ?? []) as $coverageRow) {
    if (is_array($coverageRow) && isset($coverageRow['product_id'])) {
        $coverageCriticalIds[] = (int)$coverageRow['product_id'];
    }
}
$check(
    in_array($productA, $coverageCriticalIds, true) && !in_array($productB, $coverageCriticalIds, true) && in_array($productLegacy, $coverageCriticalIds, true),
    'coverage adapter: critical orders exclude foreign organization',
    json_encode($coverageCriticalIds)
);

$coverageForNull = CoverageAdapter::getData(null);
$check(
    ($coverageForNull['error'] ?? '') !== '' && (int)($coverageForNull['summary']['open_orders'] ?? -1) === 0,
    'coverage adapter: unresolved actor fails closed'
);

// Materials adapter (pre-existing explicit-actor admission): visibility
// derives through active part_material_map rows; unmapped materials stay
// global/visible, foreign-only mapped materials are excluded.
\Plugins\MaterialManagement\Services\MaterialSchemaService::ensureSchema();
$insertMaterial = static function (string $label) use ($suffix): int {
    DB::query(
        'INSERT INTO materials (material_number, material_name, reorder_point_qty) VALUES (?, ?, 5)',
        [$label . '-' . $suffix . '-' . bin2hex(random_bytes(3)), $label]
    );
    return (int)DB::conn()->insert_id;
};
$materialA = $insertMaterial('Admission material A');
$materialB = $insertMaterial('Admission material B');
$materialLegacy = $insertMaterial('Admission material legacy');
$materialGlobal = $insertMaterial('Admission material global');
$insertMap = static function (int $productId, int $materialId): void {
    DB::query('INSERT INTO part_material_map (product_id, material_id, is_active) VALUES (?, ?, 1)', [$productId, $materialId]);
};
$insertMap($productA, $materialA);
$insertMap($productB, $materialB);
$insertMap($productLegacy, $materialLegacy);
$check($materialA > 0 && $materialB > 0 && $materialLegacy > 0 && $materialGlobal > 0, 'materials seeded for A, B, legacy and global');

$materialsForA = MaterialsAdapter::getData(['id' => $actorAId]);
$check(
    (int)($materialsForA['kpi']['total_materials'] ?? -1) === 3,
    'materials adapter: organization-A actor sees own + legacy + unmapped materials only',
    (string)($materialsForA['kpi']['total_materials'] ?? 'none')
);
$materialsLowIds = [];
foreach ((array)($materialsForA['low_stock'] ?? []) as $materialRow) {
    if (is_array($materialRow) && isset($materialRow['id'])) {
        $materialsLowIds[] = (int)$materialRow['id'];
    }
}
$check(
    in_array($materialA, $materialsLowIds, true) && !in_array($materialB, $materialsLowIds, true) && in_array($materialLegacy, $materialsLowIds, true) && in_array($materialGlobal, $materialsLowIds, true),
    'materials adapter: low-stock rows exclude foreign-mapped material',
    json_encode($materialsLowIds)
);

$materialsForNull = MaterialsAdapter::getData(null);
$check(
    ($materialsForNull['error'] ?? '') !== '' && (int)($materialsForNull['kpi']['total_materials'] ?? -1) === 0,
    'materials adapter: unresolved actor fails closed'
);

// Production focus queue (operatorFocus): queue rows are organization
// filtered (legacy NULL always, owned by membership); the Pass 57 status
// filter narrows queue branches only.
$GLOBALS['dashboardAdmissionContext']['access_profiles'] = ['production_operations'];
$_SESSION['user_id'] = $actorAId;
$focusForA = ProductionOperationService::operatorFocus(date('Y-m-d'), ['id' => $actorAId]);
$check(($focusForA['authorized'] ?? false) === true, 'production focus: organization-A actor authorized');
$focusPlanIds = [];
foreach ((array)($focusForA['queue_rows'] ?? []) as $focusRow) {
    if (is_array($focusRow) && isset($focusRow['id'])) {
        $focusPlanIds[] = (int)$focusRow['id'];
    }
}
$check(in_array($planA, $focusPlanIds, true), 'production focus: A actor queue contains own-organization plan', json_encode($focusPlanIds));
$check(!in_array($planB, $focusPlanIds, true), 'production focus: A actor queue never contains foreign-organization plan', json_encode($focusPlanIds));
$check(in_array($planLegacy, $focusPlanIds, true), 'production focus: A actor queue keeps legacy NULL-owned plan', json_encode($focusPlanIds));
$focusProductIds = [];
foreach ((array)($focusForA['products'] ?? []) as $focusProduct) {
    if (is_array($focusProduct) && isset($focusProduct['id'])) {
        $focusProductIds[] = (int)$focusProduct['id'];
    }
}
$check(!in_array($productB, $focusProductIds, true) && in_array($productA, $focusProductIds, true), 'production focus: product selector excludes foreign organization', json_encode($focusProductIds));

$focusDraft = ProductionOperationService::operatorFocus(date('Y-m-d'), ['id' => $actorAId], 0, false, 'draft');
$check(($focusDraft['queue_rows'] ?? null) === [] && ($focusDraft['plan_status_filter'] ?? '') === 'draft', 'production focus: draft status filter yields empty queue for planned seeds');
$focusPlanned = ProductionOperationService::operatorFocus(date('Y-m-d'), ['id' => $actorAId], 0, false, 'planned');
$focusPlannedIds = [];
foreach ((array)($focusPlanned['queue_rows'] ?? []) as $focusRow) {
    if (is_array($focusRow) && isset($focusRow['id'])) {
        $focusPlannedIds[] = (int)$focusRow['id'];
    }
}
$check(in_array($planA, $focusPlannedIds, true) && !in_array($planB, $focusPlannedIds, true), 'production focus: planned status filter keeps admitted plans only', json_encode($focusPlannedIds));

$focusForNull = ProductionOperationService::operatorFocus(date('Y-m-d'), null);
$check(($focusForNull['authorized'] ?? true) === false, 'production focus: null actor fails closed unauthorized');

// Urgent parts (leaderUrgentParts): shortage demand with no planned supply
// surfaces for admitted organizations only; foreign products never appear.
$productUrgent = $insertProduct($orgA, 'Admission urgent part');
$orderUrgent = $insertOrder($productUrgent, 'urgent');
$check($productUrgent > 0 && $orderUrgent > 0, 'urgent-part product and order seeded without a plan');

$_SESSION['user_id'] = $actorAId;
$urgentForA = ProductionOperationService::leaderUrgentParts(['id' => $actorAId]);
$urgentIds = [];
foreach ($urgentForA as $urgentRow) {
    if (is_array($urgentRow) && isset($urgentRow['product_id'])) {
        $urgentIds[] = (int)$urgentRow['product_id'];
    }
}
$check(in_array($productUrgent, $urgentIds, true), 'urgent parts: unplanned shortage product surfaces for organization-A actor', json_encode($urgentIds));
$check(!in_array($productB, $urgentIds, true), 'urgent parts: foreign-organization product never surfaces', json_encode($urgentIds));
$check(!in_array($productA, $urgentIds, true), 'urgent parts: planned product does not surface as urgent', json_encode($urgentIds));

// Leave-impact alerts (leaderLeaveAlerts): approved leave covering the
// plan date with scheduled staff short of machines in use must alert for
// admitted queue rows; null actor yields no alerts.
// Minimal SBAIO staffing fixtures (no SQL migrations exist for SBAIO;
// established inline-create pattern from other probes).
DB::query("CREATE TABLE IF NOT EXISTS sbaio_staff (id INT AUTO_INCREMENT PRIMARY KEY, full_name VARCHAR(190) NOT NULL, employment_status VARCHAR(40) NOT NULL DEFAULT 'active') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
DB::query("CREATE TABLE IF NOT EXISTS sbaio_schedule_templates (id INT AUTO_INCREMENT PRIMARY KEY, shift_code VARCHAR(40) NULL, job_label VARCHAR(120) NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
DB::query("CREATE TABLE IF NOT EXISTS sbaio_schedule_assignments (id INT AUTO_INCREMENT PRIMARY KEY, staff_id INT NULL, schedule_date DATE NOT NULL, template_id INT NULL, expected_start_time TIME NULL, expected_end_time TIME NULL, job_label VARCHAR(120) NULL, assignment_status VARCHAR(40) NOT NULL DEFAULT 'planned', UNIQUE KEY uniq_adm_schedule_staff_date (staff_id, schedule_date)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
DB::query("CREATE TABLE IF NOT EXISTS sbaio_leave_requests (id INT AUTO_INCREMENT PRIMARY KEY, staff_id INT NULL, legacy_name_ref VARCHAR(220) NULL, leave_type VARCHAR(60) NOT NULL DEFAULT 'leave', start_date DATE NOT NULL, end_date DATE NOT NULL, leave_status VARCHAR(40) NOT NULL DEFAULT 'draft') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
DB::query('INSERT INTO sbaio_staff (full_name, employment_status) VALUES (?, ?)', ['Admission Staff ' . $suffix, 'Active']);
$staffId = (int)DB::conn()->insert_id;
DB::query(
    'INSERT INTO sbaio_schedule_assignments (staff_id, schedule_date, expected_start_time, expected_end_time, job_label, assignment_status) VALUES (?, ?, ?, ?, ?, ?)',
    [$staffId, date('Y-m-d'), '08:00:00', '17:00:00', 'Operator', 'planned']
);
DB::query(
    'INSERT INTO sbaio_leave_requests (staff_id, leave_type, start_date, end_date, leave_status) VALUES (?, ?, ?, ?, ?)',
    [$staffId, 'sick', date('Y-m-d'), date('Y-m-d'), 'approved']
);
$check($staffId > 0, 'staff, schedule and approved leave seeded for today');

$alertsForA = ProductionOperationService::leaderLeaveAlerts(['id' => $actorAId], (array)($focusForA['queue_rows'] ?? []));
$alertPlanIds = [];
$alertLeaveNames = [];
foreach ($alertsForA as $alertRow) {
    if (is_array($alertRow)) {
        $alertPlanIds[] = (int)($alertRow['plan_id'] ?? 0);
        foreach ((array)($alertRow['leave_names'] ?? []) as $alertName) {
            $alertLeaveNames[] = (string)$alertName;
        }
    }
}
$check(in_array($planA, $alertPlanIds, true), 'leave alerts: admitted plan alerts when scheduled staff are on leave', json_encode($alertPlanIds));
$check(in_array('Admission Staff ' . $suffix, $alertLeaveNames, true), 'leave alerts: on-leave staff name surfaces', json_encode($alertLeaveNames));
$alertsForNull = ProductionOperationService::leaderLeaveAlerts(null, (array)($focusForA['queue_rows'] ?? []));
$check($alertsForNull === [], 'leave alerts: null actor yields no alerts');

// Leader print pack (leaderPrintPack): date-scoped plans/assignments ride
// the admitted focus queue; roster comes from SBAIO scheduled staff
// (leave-filtered); null actor yields the unavailable state.
$_SESSION['user_id'] = $actorAId;
$printPackForA = ProductionOperationService::leaderPrintPack(date('Y-m-d'), ['id' => $actorAId]);
$check(($printPackForA['state'] ?? '') === 'available', 'print pack: organization-A actor gets available pack');
$printPlanIds = [];
foreach ((array)($printPackForA['plans'] ?? []) as $printPlan) {
    if (is_array($printPlan) && isset($printPlan['id'])) {
        $printPlanIds[] = (int)$printPlan['id'];
    }
}
$check(
    in_array($planA, $printPlanIds, true) && !in_array($planB, $printPlanIds, true) && in_array($planLegacy, $printPlanIds, true),
    'print pack: plans exclude foreign organization, keep legacy',
    json_encode($printPlanIds)
);
$printAssignmentMachines = [];
foreach ((array)($printPackForA['assignments'] ?? []) as $printAssignment) {
    if (is_array($printAssignment)) {
        $printAssignmentMachines[] = (string)($printAssignment['machine'] ?? '');
    }
}
$check(
    $printAssignmentMachines !== [] && !in_array('Admission machine B', array_map(static fn (string $name): string => trim((string)preg_replace('/\s*\d+$/', '', $name)), $printAssignmentMachines), true) || !in_array($machineB, array_map(static fn (array $row): int => (int)($row['machine_id'] ?? 0), (array)($printPackForA['plans'] ?? [])), true),
    'print pack: assignments/plans exclude foreign machine'
);
$printPackForNull = ProductionOperationService::leaderPrintPack(date('Y-m-d'), null);
$check(
    ($printPackForNull['state'] ?? '') === 'unavailable' && ($printPackForNull['plans'] ?? null) === [],
    'print pack: null actor yields unavailable empty pack'
);
$check(
    ($printPackForA['roster']['state'] ?? '') === 'recorded' && (int)($printPackForA['roster']['day_count'] ?? -1) === 0,
    'print pack: roster recorded and leave-filtered (seeded staff on leave)',
    json_encode($printPackForA['roster']['day_count'] ?? null)
);

// Creation briefing (leaderCreateBriefing): comparison evidence is
// membership-filtered; auto slot evidence reports the next free sequence
// for the seeded machine/date; explicit occupied sequence stays occupied.
$_SESSION['user_id'] = $actorAId;
$briefingA = ProductionOperationService::leaderCreateBriefing(date('Y-m-d'), $productA, $machineA, ['id' => $actorAId]);
$check(
    ($briefingA['slot_state'] ?? '') === 'free' && (int)($briefingA['next_free_sequence'] ?? 0) === 2,
    'briefing: auto slot free at next sequence for seeded machine/date',
    (string)($briefingA['slot_state'] ?? '') . '/' . (string)($briefingA['next_free_sequence'] ?? 'none')
);
$check(
    (int)(($briefingA['comparison_row']['product_id'] ?? 0)) === $productA,
    'briefing: comparison evidence resolves for admitted product'
);
$briefingOccupied = ProductionOperationService::leaderCreateBriefing(date('Y-m-d'), $productA, $machineA, ['id' => $actorAId], 1);
$check(($briefingOccupied['slot_state'] ?? '') === 'occupied', 'briefing: explicit seeded sequence reports occupied');
$briefingB = ProductionOperationService::leaderCreateBriefing(date('Y-m-d'), $productB, $machineB, ['id' => $actorAId]);
$check(($briefingB['comparison_row'] ?? null) === [], 'briefing: foreign product comparison evidence is withheld');
$briefingNull = ProductionOperationService::leaderCreateBriefing(date('Y-m-d'), $productA, $machineA, null);
$check($briefingNull === [], 'briefing: null actor yields empty briefing');

// Exact-plan recorded entries (operatorFocus selected-plan boundary):
// admitted plan shows its entries; foreign plan denies without disclosure.
$insertEntry = static function (?int $organizationId, int $machineId, int $productId, int $planId): int {
    DB::query(
        'INSERT INTO production_entries (production_date, machine_id, product_id, produced_qty, rejected_qty, good_qty, status, production_plan_id, organization_id, planned_machine_id)
         VALUES (?, ?, ?, 10, 2, 8, ?, ?, ?, ?)',
        [date('Y-m-d'), $machineId, $productId, 'Posted', $planId, $organizationId, $machineId]
    );
    return (int)DB::conn()->insert_id;
};
$entryA = $insertEntry($orgA, $machineA, $productA, $planA);
$entryB = $insertEntry($orgB, $machineB, $productB, $planB);
$check($entryA > 0 && $entryB > 0, 'production entries seeded for A and B plans');

$_SESSION['user_id'] = $actorAId;
$focusExactA = ProductionOperationService::operatorFocus(date('Y-m-d'), ['id' => $actorAId], $planA);
$check(($focusExactA['recorded_entries_state'] ?? '') === 'ready', 'exact plan: admitted plan recorded state ready', (string)($focusExactA['recorded_entries_state'] ?? 'none'));
$exactEntryIds = [];
foreach ((array)($focusExactA['recorded_entries'] ?? []) as $exactEntry) {
    if (is_array($exactEntry) && isset($exactEntry['id'])) {
        $exactEntryIds[] = (int)$exactEntry['id'];
    }
}
$check(in_array($entryA, $exactEntryIds, true) && !in_array($entryB, $exactEntryIds, true), 'exact plan: admitted entries visible, foreign entries absent', json_encode($exactEntryIds));

$focusExactB = ProductionOperationService::operatorFocus(date('Y-m-d'), ['id' => $actorAId], $planB);
$check(
    ($focusExactB['recorded_entries_state'] ?? '') === 'denied' && ($focusExactB['recorded_entries'] ?? null) === [],
    'exact plan: foreign plan denies recorded entries without disclosure'
);

// Exact-plan planning readiness states (Pass 25): admitted plan stamps
// admitted, foreign plan stamps membership_required, legacy plan stamps
// legacy_plan — demand comparison stays available in the latter two.
$check(
    ($focusExactA['planning']['readiness_state'] ?? '') === 'admitted',
    'exact plan planning: admitted plan readiness_state is admitted',
    (string)($focusExactA['planning']['readiness_state'] ?? 'none')
);
$check(
    ($focusExactB['planning']['readiness_state'] ?? '') === 'membership_required',
    'exact plan planning: foreign plan readiness_state is membership_required',
    (string)($focusExactB['planning']['readiness_state'] ?? 'none')
);
$focusExactLegacy = ProductionOperationService::operatorFocus(date('Y-m-d'), ['id' => $actorAId], $planLegacy);
$check(
    ($focusExactLegacy['planning']['readiness_state'] ?? '') === 'legacy_plan',
    'exact plan planning: legacy plan readiness_state is legacy_plan',
    (string)($focusExactLegacy['planning']['readiness_state'] ?? 'none')
);

// Briefing material estimate (pinned mold/revision): admitted org mold
// with combined-mode config yields gross material when demand exceeds
// planned supply; foreign mold/revision yields no estimate.
$orderAExtra = $insertOrder($productA, 'extra');
DB::query('UPDATE part_material_map SET qty_per_part = 2, uom = ? WHERE product_id = ? AND material_id = ?', ['kg', $productA, $materialA]);
$mapARow = DB::fetchOne('SELECT id FROM part_material_map WHERE product_id = ? AND material_id = ? LIMIT 1', [$productA, $materialA]);
$insertMoldRow = static function (int $productId, int $organizationId, string $code): int {
    DB::query(
        'INSERT INTO part_molds (organization_id, product_id, mold_code, mold_name, cavity_count, status) VALUES (?,?,?,?,2,?)',
        [$organizationId, $productId, $code, 'Admission mold ' . $code, 'active']
    );
    return (int)DB::conn()->insert_id;
};
$insertRevisionRow = static function (int $moldId, int $organizationId, int $mappingId) use ($actorAId): int {
    DB::query(
        'INSERT INTO ipm_mold_revisions (mold_id, organization_id, revision_no, status, released_at, released_by_user_id, effective_cavity_count, material_mapping_id, material_loss_mode, expected_process_loss_pct)
         VALUES (?, ?, 1, ?, ?, ?, 2, ?, ?, 5)',
        [$moldId, $organizationId, 'released', '2026-12-01 10:00:00', $actorAId, $mappingId, 'combined']
    );
    return (int)DB::conn()->insert_id;
};
$moldA = $insertMoldRow($productA, $orgA, 'ADM-MOLD-A');
$revisionA = $insertRevisionRow($moldA, $orgA, (int)($mapARow['id'] ?? 0));
$moldForeign = $insertMoldRow($productB, $orgB, 'ADM-MOLD-B');
$mapBRow = DB::fetchOne('SELECT id FROM part_material_map WHERE product_id = ? AND material_id = ? LIMIT 1', [$productB, $materialB]);
$revisionForeign = $insertRevisionRow($moldForeign, $orgB, (int)($mapBRow['id'] ?? 0));
$check($orderAExtra > 0 && $moldA > 0 && $revisionA > 0 && $moldForeign > 0 && $revisionForeign > 0, 'mold/revision fixtures seeded for admitted and foreign products');

$_SESSION['user_id'] = $actorAId;
$briefingEstimate = ProductionOperationService::leaderCreateBriefing(date('Y-m-d'), $productA, $machineA, ['id' => $actorAId], 0, $moldA, $revisionA);
$check(
    is_numeric($briefingEstimate['material_estimate']['gross_material'] ?? null) && (float)$briefingEstimate['material_estimate']['gross_material'] > 0,
    'briefing estimate: admitted pinned mold yields positive gross material',
    json_encode($briefingEstimate['material_estimate'] ?? null)
);
$briefingForeignEstimate = ProductionOperationService::leaderCreateBriefing(date('Y-m-d'), $productA, $machineA, ['id' => $actorAId], 0, $moldForeign, $revisionForeign);
$check(
    ($briefingForeignEstimate['material_estimate'] ?? null) === [] || !isset($briefingForeignEstimate['material_estimate']['gross_material']),
    'briefing estimate: foreign mold/revision yields no estimate'
);

// Briefing runtime overflow (Pass 28 evidence family): seeded plan runtime
// 23h leaves one hour; a 2h runtime request must flag day overflow.
DB::query('UPDATE production_plans SET runtime = 23 WHERE id = ?', [$planA]);
$_SESSION['user_id'] = $actorAId;
$briefingOverflow = ProductionOperationService::leaderCreateBriefing(date('Y-m-d'), $productA, $machineA, ['id' => $actorAId], 0, 0, 0, 2.0);
$check(
    ($briefingOverflow['runtime_overflow'] ?? null) === true && is_numeric($briefingOverflow['day_runtime_total'] ?? null) && (float)$briefingOverflow['day_runtime_total'] === 23.0,
    'briefing: runtime request beyond remaining day capacity flags overflow',
    json_encode([$briefingOverflow['runtime_overflow'] ?? null, $briefingOverflow['day_runtime_total'] ?? null])
);
$briefingFits = ProductionOperationService::leaderCreateBriefing(date('Y-m-d'), $productA, $machineA, ['id' => $actorAId], 0, 0, 0, 0.5);
$check(($briefingFits['runtime_overflow'] ?? null) === false, 'briefing: runtime within remaining day capacity does not flag overflow');

// Briefing free-machine evidence: explicit occupied sequence lists no
// free machines among seeded machines (all booked at sequence 1); the
// next sequence lists the admitted machine as available.
DB::query('UPDATE machines SET operational_state = ?, operational_state_updated_at = ? WHERE id = ?', ['idle', date('Y-m-d H:i:s'), $machineA]);
$_SESSION['user_id'] = $actorAId;
$briefingSeq1 = ProductionOperationService::leaderCreateBriefing(date('Y-m-d'), $productA, $machineA, ['id' => $actorAId], 1);
$freeSeq1Ids = [];
foreach ((array)($briefingSeq1['free_machines'] ?? []) as $freeRow) {
    if (is_array($freeRow) && isset($freeRow['id'])) {
        $freeSeq1Ids[] = (int)$freeRow['id'];
    }
}
$check(
    !in_array($machineA, $freeSeq1Ids, true) && !in_array($machineLegacy, $freeSeq1Ids, true),
    'briefing free machines: occupied sequence excludes booked machines',
    json_encode($freeSeq1Ids)
);
$briefingSeq2 = ProductionOperationService::leaderCreateBriefing(date('Y-m-d'), $productA, $machineA, ['id' => $actorAId], 2);
$freeSeq2ById = [];
foreach ((array)($briefingSeq2['free_machines'] ?? []) as $freeRow) {
    if (is_array($freeRow) && isset($freeRow['id'])) {
        $freeSeq2ById[(int)$freeRow['id']] = (string)($freeRow['state'] ?? '');
    }
}
$check(
    ($freeSeq2ById[$machineA] ?? '') === 'available',
    'briefing free machines: admitted machine available at next sequence',
    json_encode($freeSeq2ById)
);

// Briefing selected-machine evidence: availability resolves available for
// the freshly observed admitted machine, catalog capacity surfaces, and
// roster/on-leave reflect the seeded SBAIO fixtures (leave-filtered).
DB::query('UPDATE machines SET capacity_per_hour = 12.5 WHERE id = ?', [$machineA]);
$_SESSION['user_id'] = $actorAId;
$briefingEvidence = ProductionOperationService::leaderCreateBriefing(date('Y-m-d'), $productA, $machineA, ['id' => $actorAId], 2);
$check(
    ($briefingEvidence['machine_availability']['state'] ?? '') === 'available',
    'briefing evidence: admitted machine availability resolves available',
    (string)($briefingEvidence['machine_availability']['state'] ?? 'none')
);
$check(
    is_numeric($briefingEvidence['machine_catalog_capacity'] ?? null) && (float)$briefingEvidence['machine_catalog_capacity'] === 12.5,
    'briefing evidence: catalog capacity surfaces for admitted machine'
);
$check(
    (int)($briefingEvidence['roster']['day_count'] ?? -1) === 0 && (int)($briefingEvidence['on_leave']['count'] ?? -1) === 1,
    'briefing evidence: roster is leave-filtered with one on-leave staff',
    json_encode([$briefingEvidence['roster']['day_count'] ?? null, $briefingEvidence['on_leave']['count'] ?? null])
);

// Exact-plan QC evidence: seeded linked inspection must not surface
// without the QC leader-view permission, even on the admitted plan.
DB::query(
    'INSERT INTO qc_entries (qc_plan_id, production_plan_id, production_entry_id, product_id, qc_type, checked_qty, pass_qty, fail_qty, status)
     VALUES (?, ?, ?, ?, ?, 8, 8, 0, ?)',
    [$qcPlanA, $planA, $entryA, $productA, 'Final', 'Open']
);
$qcEntryId = (int)DB::conn()->insert_id;
$check($qcEntryId > 0, 'qc entry seeded for admitted production entry');
$_SESSION['user_id'] = $actorAId;
$focusQc = ProductionOperationService::operatorFocus(date('Y-m-d'), ['id' => $actorAId], $planA);
$qcStateForEntry = null;
$qcRowCountForEntry = -1;
$handoffStateForEntry = null;
$dispositionKeysPresent = false;
foreach ((array)($focusQc['recorded_entries'] ?? []) as $qcFocusEntry) {
    if (is_array($qcFocusEntry) && (int)($qcFocusEntry['id'] ?? 0) === $entryA) {
        $qcStateForEntry = (string)(($qcFocusEntry['qc_evidence'] ?? [])['state'] ?? 'none');
        $qcRowCountForEntry = count((array)(($qcFocusEntry['qc_evidence'] ?? [])['rows'] ?? []));
        $handoffStateForEntry = (string)(($qcFocusEntry['handoff'] ?? [])['state'] ?? 'none');
        $dispositionKeysPresent = isset($qcFocusEntry['disposition_summary']) || isset($qcFocusEntry['disposition_preview']);
        break;
    }
}
// The disposable seeds no QC leader-view ACL grant, so the honest
// observable contract is fail-closed withholding (not empty evidence).
$check(
    $qcStateForEntry === 'unavailable_under_authorization' && $qcRowCountForEntry === 0,
    'qc evidence: admitted exact plan without leader-view grant withholds rows fail-closed',
    (string)$qcStateForEntry . '/' . $qcRowCountForEntry
);
$check(
    $handoffStateForEntry === 'unavailable_under_authorization',
    'handoff evidence: admitted exact plan without handoff-view grant withholds tracking fail-closed',
    (string)$handoffStateForEntry
);
$check(
    $dispositionKeysPresent === false,
    'disposition evidence: keys absent behind the QC authorization gate on exact plan'
);

// Production-focus today aggregates (Pass 85): KPI summary tiles and
// coverage-risk rows are membership-filtered like every other focus
// dataset (previously assignment-scoped only, leaking foreign counts).
$_SESSION['user_id'] = $actorAId;
$focusSummary = ProductionOperationService::operatorFocus(date('Y-m-d'), ['id' => $actorAId]);
$check(
    (int)($focusSummary['summary']['low_coverage'] ?? -1) === 4 && (int)($focusSummary['summary']['shortage_parts'] ?? -1) === 4 && (int)($focusSummary['summary']['at_risk_today'] ?? -1) === 4,
    'production focus summary: today tiles exclude foreign-organization orders',
    json_encode($focusSummary['summary'] ?? null)
);
$focusCoverageIds = [];
foreach ((array)($focusSummary['coverage_rows'] ?? []) as $focusCoverageRow) {
    if (is_array($focusCoverageRow) && isset($focusCoverageRow['part_id'])) {
        $focusCoverageIds[] = (int)$focusCoverageRow['part_id'];
    }
}
$check(
    in_array($productA, $focusCoverageIds, true) && !in_array($productB, $focusCoverageIds, true) && in_array($productLegacy, $focusCoverageIds, true) && in_array($productUrgent, $focusCoverageIds, true),
    'production focus coverage: foreign product rows excluded, admitted rows present',
    json_encode($focusCoverageIds)
);

// Overstock tile filtering (Pass 85 sibling query): foreign overstock
// must not count; admitted overstock must.
DB::query('UPDATE daily_orders SET usable_stock_qty = 999 WHERE product_id = ?', [$productB]);
$_SESSION['user_id'] = $actorAId;
$focusOverstockForeign = ProductionOperationService::operatorFocus(date('Y-m-d'), ['id' => $actorAId]);
$check(
    (int)($focusOverstockForeign['summary']['overstock_parts'] ?? -1) === 0,
    'production focus overstock: foreign overstock excluded from tile count',
    (string)($focusOverstockForeign['summary']['overstock_parts'] ?? 'none')
);
DB::query('UPDATE daily_orders SET usable_stock_qty = 999 WHERE product_id = ?', [$productA]);
$focusOverstockOwn = ProductionOperationService::operatorFocus(date('Y-m-d'), ['id' => $actorAId]);
$check(
    (int)($focusOverstockOwn['summary']['overstock_parts'] ?? -1) === 1,
    'production focus overstock: admitted overstock counted',
    (string)($focusOverstockOwn['summary']['overstock_parts'] ?? 'none')
);

// No-membership actor (Pass 85 predicate empty-evidence branch): today
// aggregates and queue collapse to legacy NULL-owned rows only.
DB::query(
    'INSERT INTO users (email, password_hash, username, role, authority_role, role_tier) VALUES (?,?,?,?,?,?)',
    ['dashboard-nomember-' . $suffix . '@example.test', 'not-used', 'dashnomem' . $suffix, 'Production Leader', 'app_user', 'editor']
);
$userCId = (int)DB::conn()->insert_id;
$check($userCId > 0, 'no-membership actor seeded');
$_SESSION['user_id'] = $userCId;
$focusNoMember = ProductionOperationService::operatorFocus(date('Y-m-d'), ['id' => $userCId]);
$check(
    (int)($focusNoMember['summary']['low_coverage'] ?? -1) === 1 && (int)($focusNoMember['summary']['shortage_parts'] ?? -1) === 1,
    'production focus summary: no-membership actor sees legacy-only today counts',
    json_encode($focusNoMember['summary'] ?? null)
);
$noMemberCoverageIds = [];
foreach ((array)($focusNoMember['coverage_rows'] ?? []) as $noMemberCoverageRow) {
    if (is_array($noMemberCoverageRow) && isset($noMemberCoverageRow['part_id'])) {
        $noMemberCoverageIds[] = (int)$noMemberCoverageRow['part_id'];
    }
}
$check(
    $noMemberCoverageIds === [$productLegacy],
    'production focus coverage: no-membership actor sees legacy rows only',
    json_encode($noMemberCoverageIds)
);
$noMemberPlanIds = [];
foreach ((array)($focusNoMember['queue_rows'] ?? []) as $noMemberPlanRow) {
    if (is_array($noMemberPlanRow) && isset($noMemberPlanRow['id'])) {
        $noMemberPlanIds[] = (int)$noMemberPlanRow['id'];
    }
}
$check(
    in_array($planLegacy, $noMemberPlanIds, true) && !in_array($planA, $noMemberPlanIds, true) && !in_array($planB, $noMemberPlanIds, true),
    'production focus queue: no-membership actor sees legacy plan only',
    json_encode($noMemberPlanIds)
);

// Exact-plan status summary + lifecycle gating: admitted entry summary
// counts the seeded Posted entry; lifecycle/QC-record capabilities stay
// absent without QC leader-view authorization.
$exactPostedSummary = null;
foreach ((array)($focusExactA['recorded_status_summary'] ?? []) as $summaryRow) {
    if (is_array($summaryRow) && ($summaryRow['status'] ?? '') === 'Posted') {
        $exactPostedSummary = $summaryRow;
        break;
    }
}
$check(
    $exactPostedSummary !== null && (int)($exactPostedSummary['n'] ?? 0) === 1 && (float)($exactPostedSummary['posted_good_qty'] ?? 0) === 8.0 && empty($exactPostedSummary['incomplete_posted']),
    'exact plan summary: seeded Posted entry counted with posted good qty',
    json_encode($exactPostedSummary)
);
$qcGateEntry = null;
foreach ((array)($focusQc['recorded_entries'] ?? []) as $qcGateCandidate) {
    if (is_array($qcGateCandidate) && (int)($qcGateCandidate['id'] ?? 0) === $entryA) {
        $qcGateEntry = $qcGateCandidate;
        break;
    }
}
$check(
    $qcGateEntry !== null && !isset($qcGateEntry['lifecycle_actions']) && !isset($qcGateEntry['can_record_qc']) && !isset($qcGateEntry['can_disposition']),
    'exact plan lifecycle: QC-gated capabilities absent without leader-view grant'
);

// Dispatch-draft eligibility (Pass 79 wiring): without the disposition
// record grant seeded in the disposable, both the focus-level capability
// and the per-entry flag must fail closed.
$check(
    ($focusExactA['can_prepare_dispatch_draft'] ?? null) === false,
    'dispatch draft: focus capability fails closed without disposition-record grant'
);
$draftEntryFlag = null;
foreach ((array)($focusExactA['recorded_entries'] ?? []) as $draftCandidate) {
    if (is_array($draftCandidate) && (int)($draftCandidate['id'] ?? 0) === $entryA) {
        $draftEntryFlag = $draftCandidate['can_prepare_dispatch_draft'] ?? null;
        break;
    }
}
$check($draftEntryFlag === false, 'dispatch draft: per-entry eligibility fails closed without grant', json_encode($draftEntryFlag));

// Queue setup-evidence reasons: membership-proven unpinned plan reports
// unlinked; legacy row (no organization to prove) stays unauthorized.
$setupReasonByPlan = [];
foreach ((array)($focusForA['queue_rows'] ?? []) as $setupRow) {
    if (is_array($setupRow) && isset($setupRow['id'])) {
        $setupReasonByPlan[(int)$setupRow['id']] = (string)($setupRow['setup_evidence_reason'] ?? 'none');
    }
}
$check(
    ($setupReasonByPlan[$planA] ?? '') === 'unlinked',
    'queue setup evidence: admitted unpinned plan reports unlinked',
    json_encode($setupReasonByPlan)
);
$check(
    ($setupReasonByPlan[$planLegacy] ?? '') === 'unauthorized',
    'queue setup evidence: legacy plan reports unauthorized (no org to prove)',
    json_encode($setupReasonByPlan)
);

// Setup evidence positive path: pinned mold/revision + matching snapshot
// identity resolves available evidence for the admitted queue row.
$setupSnapshot = json_encode([
    'contract_version' => 'ipm-036-v1',
    'identity' => [
        'mold_revision_id' => $revisionA,
        'mold_id' => $moldA,
        'product_id' => $productA,
        'organization_id' => $orgA,
        'revision_no' => 1,
    ],
    'revision' => ['revision_no' => 1, 'cavity_count' => 2],
]);
DB::query(
    'UPDATE production_plans SET mold_id = ?, mold_revision_id = ?, ipm_contract_version = ?, ipm_engineering_snapshot = ? WHERE id = ?',
    [$moldA, $revisionA, 'ipm-036-v1', $setupSnapshot, $planA]
);
$_SESSION['user_id'] = $actorAId;
$focusPinned = ProductionOperationService::operatorFocus(date('Y-m-d'), ['id' => $actorAId]);
$pinnedSetupEvidence = null;
$pinnedSetupReason = null;
foreach ((array)($focusPinned['queue_rows'] ?? []) as $pinnedRow) {
    if (is_array($pinnedRow) && (int)($pinnedRow['id'] ?? 0) === $planA) {
        $pinnedSetupReason = (string)($pinnedRow['setup_evidence_reason'] ?? 'none');
        $pinnedSetupEvidence = $pinnedRow['setup_evidence'] ?? null;
        break;
    }
}
$check(
    $pinnedSetupReason === 'ok' && is_array($pinnedSetupEvidence) && ($pinnedSetupEvidence['available'] ?? false) === true && (int)($pinnedSetupEvidence['revision_id'] ?? 0) === $revisionA,
    'queue setup evidence: pinned admitted plan resolves ok evidence',
    json_encode($pinnedSetupEvidence)
);

// Setup-evidence negative paths: snapshot identity org mismatch and
// missing snapshot on the pinned admitted plan fail honestly.
$mismatchSnapshot = json_encode([
    'contract_version' => 'ipm-036-v1',
    'identity' => [
        'mold_revision_id' => $revisionA,
        'mold_id' => $moldA,
        'product_id' => $productA,
        'organization_id' => $orgB,
        'revision_no' => 1,
    ],
    'revision' => ['revision_no' => 1, 'cavity_count' => 2],
]);
DB::query('UPDATE production_plans SET ipm_engineering_snapshot = ? WHERE id = ?', [$mismatchSnapshot, $planA]);
$_SESSION['user_id'] = $actorAId;
$focusMismatch = ProductionOperationService::operatorFocus(date('Y-m-d'), ['id' => $actorAId]);
$mismatchReason = null;
foreach ((array)($focusMismatch['queue_rows'] ?? []) as $mismatchRow) {
    if (is_array($mismatchRow) && (int)($mismatchRow['id'] ?? 0) === $planA) {
        $mismatchReason = (string)($mismatchRow['setup_evidence_reason'] ?? 'none');
        break;
    }
}
$check($mismatchReason === 'identity_mismatch', 'queue setup evidence: snapshot org mismatch reports identity_mismatch', (string)$mismatchReason);

DB::query('UPDATE production_plans SET ipm_engineering_snapshot = ? WHERE id = ?', ['', $planA]);
$focusMissingSnapshot = ProductionOperationService::operatorFocus(date('Y-m-d'), ['id' => $actorAId]);
$missingReason = null;
foreach ((array)($focusMissingSnapshot['queue_rows'] ?? []) as $missingRow) {
    if (is_array($missingRow) && (int)($missingRow['id'] ?? 0) === $planA) {
        $missingReason = (string)($missingRow['setup_evidence_reason'] ?? 'none');
        break;
    }
}
$check($missingReason === 'missing_snapshot', 'queue setup evidence: pinned plan without snapshot reports missing_snapshot', (string)$missingReason);

// Setup-evidence remaining failure reasons: malformed JSON, incomplete
// snapshot payload, and unsupported contract version.
$setupReasonForSnapshot = static function (string $snapshot) use ($planA, $actorAId): string {
    DB::query('UPDATE production_plans SET ipm_engineering_snapshot = ? WHERE id = ?', [$snapshot, $planA]);
    $_SESSION['user_id'] = $actorAId;
    $focusSnapshot = ProductionOperationService::operatorFocus(date('Y-m-d'), ['id' => $actorAId]);
    foreach ((array)($focusSnapshot['queue_rows'] ?? []) as $snapshotRow) {
        if (is_array($snapshotRow) && (int)($snapshotRow['id'] ?? 0) === $planA) {
            return (string)($snapshotRow['setup_evidence_reason'] ?? 'none');
        }
    }
    return 'none';
};
$check($setupReasonForSnapshot('not-{json') === 'malformed_snapshot', 'queue setup evidence: invalid JSON snapshot reports malformed_snapshot');
$check($setupReasonForSnapshot((string)json_encode(['contract_version' => 'ipm-036-v1'])) === 'incomplete_snapshot', 'queue setup evidence: snapshot without identity/revision reports incomplete_snapshot');
$check($setupReasonForSnapshot((string)json_encode([
    'contract_version' => 'bogus-v99',
    'identity' => ['mold_revision_id' => $revisionA, 'mold_id' => $moldA, 'product_id' => $productA, 'organization_id' => $orgA, 'revision_no' => 1],
    'revision' => ['revision_no' => 1, 'cavity_count' => 2],
])) === 'unsupported_contract', 'queue setup evidence: unsupported contract version reports unsupported_contract');

// Assignment-scoped focus: part/machine scope restricts queue, summary
// and coverage rows to the assigned product/machine only.
$GLOBALS['dashboardAdmissionContext']['scope'] = ['machine_ids' => [$machineA], 'part_ids' => [$productA], 'task_types' => []];
$_SESSION['user_id'] = $actorAId;
$focusScoped = ProductionOperationService::operatorFocus(date('Y-m-d'), ['id' => $actorAId]);
$scopedPlanIds = [];
foreach ((array)($focusScoped['queue_rows'] ?? []) as $scopedRow) {
    if (is_array($scopedRow) && isset($scopedRow['id'])) {
        $scopedPlanIds[] = (int)$scopedRow['id'];
    }
}
$check($scopedPlanIds === [$planA], 'scoped focus: queue contains only the assigned machine/product plan', json_encode($scopedPlanIds));
$check(
    (int)($focusScoped['summary']['low_coverage'] ?? -1) === 2 && (int)($focusScoped['summary']['shortage_parts'] ?? -1) === 2,
    'scoped focus: summary counts only assigned-product orders',
    json_encode($focusScoped['summary'] ?? null)
);
$scopedCoverageIds = [];
foreach ((array)($focusScoped['coverage_rows'] ?? []) as $scopedCoverageRow) {
    if (is_array($scopedCoverageRow) && isset($scopedCoverageRow['part_id'])) {
        $scopedCoverageIds[] = (int)$scopedCoverageRow['part_id'];
    }
}
$check($scopedCoverageIds === [$productA], 'scoped focus: coverage rows contain only assigned product', json_encode($scopedCoverageIds));
$GLOBALS['dashboardAdmissionContext']['scope'] = ['machine_ids' => [], 'part_ids' => [], 'task_types' => []];

// Denied assignment scope: the established -1 sentinel on either scoped
// dimension fails the whole focus closed (empty authorized shape).
$_SESSION['user_id'] = $actorAId;
$GLOBALS['dashboardAdmissionContext']['scope'] = ['machine_ids' => [], 'part_ids' => [-1], 'task_types' => []];
$focusDeniedParts = ProductionOperationService::operatorFocus(date('Y-m-d'), ['id' => $actorAId]);
$check(
    ($focusDeniedParts['authorized'] ?? true) === false && ($focusDeniedParts['queue_rows'] ?? null) === [],
    'scoped focus: part_ids -1 sentinel denies the whole focus'
);
$GLOBALS['dashboardAdmissionContext']['scope'] = ['machine_ids' => [-1], 'part_ids' => [], 'task_types' => []];
$focusDeniedMachines = ProductionOperationService::operatorFocus(date('Y-m-d'), ['id' => $actorAId]);
$check(
    ($focusDeniedMachines['authorized'] ?? true) === false && ($focusDeniedMachines['queue_rows'] ?? null) === [],
    'scoped focus: machine_ids -1 sentinel denies the whole focus'
);
$GLOBALS['dashboardAdmissionContext']['scope'] = ['machine_ids' => [], 'part_ids' => [], 'task_types' => []];

// Malformed exact-plan filter: authorized focus with empty queue and the
// invalid flag set (never an unrestricted listing), default status filter.
$_SESSION['user_id'] = $actorAId;
$focusInvalidPlan = ProductionOperationService::operatorFocus(date('Y-m-d'), ['id' => $actorAId], 0, true);
$check(
    ($focusInvalidPlan['authorized'] ?? false) === true && ($focusInvalidPlan['plan_filter_invalid'] ?? false) === true && ($focusInvalidPlan['queue_rows'] ?? null) === [] && ($focusInvalidPlan['plan_status_filter'] ?? null) === '',
    'malformed plan filter: authorized focus empties queue with invalid flag'
);

// Status-filter normalization edges: unknown values mean no filter;
// exact-plan mode ignores the filter by design (explicit navigation wins).
$_SESSION['user_id'] = $actorAId;
$focusBogusFilter = ProductionOperationService::operatorFocus(date('Y-m-d'), ['id' => $actorAId], 0, false, 'bogus');
$bogusPlanIds = [];
foreach ((array)($focusBogusFilter['queue_rows'] ?? []) as $bogusRow) {
    if (is_array($bogusRow) && isset($bogusRow['id'])) {
        $bogusPlanIds[] = (int)$bogusRow['id'];
    }
}
$check(
    ($focusBogusFilter['plan_status_filter'] ?? null) === '' && in_array($planA, $bogusPlanIds, true) && in_array($planLegacy, $bogusPlanIds, true),
    'status filter: unknown value normalizes to unfiltered queue',
    json_encode([$focusBogusFilter['plan_status_filter'] ?? null, $bogusPlanIds])
);
$focusExactFiltered = ProductionOperationService::operatorFocus(date('Y-m-d'), ['id' => $actorAId], $planA, false, 'draft');
$exactFilteredIds = [];
foreach ((array)($focusExactFiltered['queue_rows'] ?? []) as $exactFilteredRow) {
    if (is_array($exactFilteredRow) && isset($exactFilteredRow['id'])) {
        $exactFilteredIds[] = (int)$exactFilteredRow['id'];
    }
}
$check(
    $exactFilteredIds === [$planA] && ($focusExactFiltered['plan_status_filter'] ?? '') === 'draft',
    'status filter: exact-plan mode ignores filter and shows the selected plan',
    json_encode($exactFilteredIds)
);

// Status-filter alias/case normalization: spaced and upper-case forms
// canonicalize to the same allowlist values (queue has no such rows).
$_SESSION['user_id'] = $actorAId;
$focusSpacedFilter = ProductionOperationService::operatorFocus(date('Y-m-d'), ['id' => $actorAId], 0, false, 'in progress');
$check(
    ($focusSpacedFilter['plan_status_filter'] ?? '') === 'inprogress' && ($focusSpacedFilter['queue_rows'] ?? null) === [],
    'status filter: spaced in-progress alias canonicalizes to inprogress'
);
$focusUpperFilter = ProductionOperationService::operatorFocus(date('Y-m-d'), ['id' => $actorAId], 0, false, 'DRAFT');
$check(
    ($focusUpperFilter['plan_status_filter'] ?? '') === 'draft' && ($focusUpperFilter['queue_rows'] ?? null) === [],
    'status filter: upper-case draft canonicalizes to draft'
);

// Status filter positive InProgress path: after transitioning the seeded
// admitted plan, inprogress (and its spaced alias) select it while the
// planned filter no longer does.
DB::query('UPDATE production_plans SET status = ? WHERE id = ?', ['InProgress', $planA]);
$_SESSION['user_id'] = $actorAId;
$focusInProgress = ProductionOperationService::operatorFocus(date('Y-m-d'), ['id' => $actorAId], 0, false, 'inprogress');
$inProgressIds = [];
foreach ((array)($focusInProgress['queue_rows'] ?? []) as $inProgressRow) {
    if (is_array($inProgressRow) && isset($inProgressRow['id'])) {
        $inProgressIds[] = (int)$inProgressRow['id'];
    }
}
$check(
    in_array($planA, $inProgressIds, true) && !in_array($planLegacy, $inProgressIds, true),
    'status filter: inprogress selects the transitioned admitted plan only',
    json_encode($inProgressIds)
);
$focusSpacedPositive = ProductionOperationService::operatorFocus(date('Y-m-d'), ['id' => $actorAId], 0, false, 'in progress');
$spacedPositiveIds = [];
foreach ((array)($focusSpacedPositive['queue_rows'] ?? []) as $spacedRow) {
    if (is_array($spacedRow) && isset($spacedRow['id'])) {
        $spacedPositiveIds[] = (int)$spacedRow['id'];
    }
}
$check(in_array($planA, $spacedPositiveIds, true), 'status filter: spaced alias selects the transitioned plan too', json_encode($spacedPositiveIds));
$focusPlannedAfter = ProductionOperationService::operatorFocus(date('Y-m-d'), ['id' => $actorAId], 0, false, 'planned');
$plannedAfterIds = [];
foreach ((array)($focusPlannedAfter['queue_rows'] ?? []) as $plannedAfterRow) {
    if (is_array($plannedAfterRow) && isset($plannedAfterRow['id'])) {
        $plannedAfterIds[] = (int)$plannedAfterRow['id'];
    }
}
$check(!in_array($planA, $plannedAfterIds, true), 'status filter: planned no longer selects the transitioned plan', json_encode($plannedAfterIds));

// Status filter positive Draft path: after transitioning the seeded
// legacy plan to Draft, the draft filter selects it while planned does not.
DB::query('UPDATE production_plans SET status = ? WHERE id = ?', ['Draft', $planLegacy]);
$_SESSION['user_id'] = $actorAId;
$focusDraftPositive = ProductionOperationService::operatorFocus(date('Y-m-d'), ['id' => $actorAId], 0, false, 'draft');
$draftPositiveIds = [];
foreach ((array)($focusDraftPositive['queue_rows'] ?? []) as $draftPositiveRow) {
    if (is_array($draftPositiveRow) && isset($draftPositiveRow['id'])) {
        $draftPositiveIds[] = (int)$draftPositiveRow['id'];
    }
}
$check(
    in_array($planLegacy, $draftPositiveIds, true) && !in_array($planA, $draftPositiveIds, true),
    'status filter: draft selects the transitioned legacy plan only',
    json_encode($draftPositiveIds)
);
$focusPlannedAfterDraft = ProductionOperationService::operatorFocus(date('Y-m-d'), ['id' => $actorAId], 0, false, 'planned');
$plannedAfterDraftIds = [];
foreach ((array)($focusPlannedAfterDraft['queue_rows'] ?? []) as $plannedAfterDraftRow) {
    if (is_array($plannedAfterDraftRow) && isset($plannedAfterDraftRow['id'])) {
        $plannedAfterDraftIds[] = (int)$plannedAfterDraftRow['id'];
    }
}
$check(
    !in_array($planLegacy, $plannedAfterDraftIds, true),
    'status filter: planned no longer selects the draft legacy plan',
    json_encode($plannedAfterDraftIds)
);

// Terminal exclusion: completing the seeded admitted plan removes it
// from every browse queue (branches exclude terminal statuses), while
// the unknown 'completed' filter value normalizes to unfiltered.
DB::query('UPDATE production_plans SET status = ? WHERE id = ?', ['Completed', $planA]);
$_SESSION['user_id'] = $actorAId;
$focusCompletedExcluded = ProductionOperationService::operatorFocus(date('Y-m-d'), ['id' => $actorAId]);
$completedQueueIds = [];
foreach ((array)($focusCompletedExcluded['queue_rows'] ?? []) as $completedRow) {
    if (is_array($completedRow) && isset($completedRow['id'])) {
        $completedQueueIds[] = (int)$completedRow['id'];
    }
}
$check(
    !in_array($planA, $completedQueueIds, true) && in_array($planLegacy, $completedQueueIds, true),
    'queue branches: completed plan excluded from unfiltered queue, draft legacy remains',
    json_encode($completedQueueIds)
);
$focusCompletedFilter = ProductionOperationService::operatorFocus(date('Y-m-d'), ['id' => $actorAId], 0, false, 'completed');
$check(
    ($focusCompletedFilter['plan_status_filter'] ?? null) === '' && !in_array($planA, array_map(static fn (array $row): int => (int)($row['id'] ?? 0), (array)($focusCompletedFilter['queue_rows'] ?? [])), true),
    'status filter: completed is not an allowlisted value and normalizes to unfiltered'
);

// Exact-plan reachability for terminal plans: browse branches exclude
// Completed, but explicit exact-plan navigation still loads its queue row
// and recorded entries (history remains inspectable by id).
$_SESSION['user_id'] = $actorAId;
$focusExactCompleted = ProductionOperationService::operatorFocus(date('Y-m-d'), ['id' => $actorAId], $planA);
$exactCompletedQueueIds = [];
foreach ((array)($focusExactCompleted['queue_rows'] ?? []) as $exactCompletedRow) {
    if (is_array($exactCompletedRow) && isset($exactCompletedRow['id'])) {
        $exactCompletedQueueIds[] = (int)$exactCompletedRow['id'];
    }
}
$check(
    in_array($planA, $exactCompletedQueueIds, true) && ($focusExactCompleted['recorded_entries_state'] ?? '') === 'ready',
    'exact plan: completed plan remains reachable by id with ready recorded state',
    json_encode([$exactCompletedQueueIds, $focusExactCompleted['recorded_entries_state'] ?? null])
);

// Cancelled terminal handling: browse queues exclude cancelled plans on
// every branch, while exact-plan navigation still reaches the record.
DB::query('UPDATE production_plans SET status = ? WHERE id = ?', ['Cancelled', $planLegacy]);
$_SESSION['user_id'] = $actorAId;
$focusCancelledBrowse = ProductionOperationService::operatorFocus(date('Y-m-d'), ['id' => $actorAId]);
$cancelledBrowseIds = [];
foreach ((array)($focusCancelledBrowse['queue_rows'] ?? []) as $cancelledBrowseRow) {
    if (is_array($cancelledBrowseRow) && isset($cancelledBrowseRow['id'])) {
        $cancelledBrowseIds[] = (int)$cancelledBrowseRow['id'];
    }
}
$check(
    !in_array($planLegacy, $cancelledBrowseIds, true),
    'queue branches: cancelled legacy plan excluded from unfiltered queue',
    json_encode($cancelledBrowseIds)
);
$focusCancelledExact = ProductionOperationService::operatorFocus(date('Y-m-d'), ['id' => $actorAId], $planLegacy);
$cancelledExactIds = [];
foreach ((array)($focusCancelledExact['queue_rows'] ?? []) as $cancelledExactRow) {
    if (is_array($cancelledExactRow) && isset($cancelledExactRow['id'])) {
        $cancelledExactIds[] = (int)$cancelledExactRow['id'];
    }
}
$check(
    in_array($planLegacy, $cancelledExactIds, true),
    'exact plan: cancelled legacy plan remains reachable by id',
    json_encode($cancelledExactIds)
);

// Queue date branches: past-due Planned and future Planned admitted
// plans both surface in the unfiltered queue (branch partitioning).
$insertDatedPlan = static function (string $date): int {
    global $machineA, $productA, $orgA;
    DB::query(
        'INSERT INTO production_plans (plan_date, machine_id, product_id, planned_qty, sequence_no, status, organization_id) VALUES (?, ?, ?, 10, 7, ?, ?)',
        [$date, $machineA, $productA, 'Planned', $orgA]
    );
    return (int)DB::conn()->insert_id;
};
$planPastDue = $insertDatedPlan(date('Y-m-d', strtotime('-1 day')));
$planFuture = $insertDatedPlan(date('Y-m-d', strtotime('+1 day')));
$check($planPastDue > 0 && $planFuture > 0, 'dated plans seeded (past-due and future)');
$_SESSION['user_id'] = $actorAId;
$focusDated = ProductionOperationService::operatorFocus(date('Y-m-d'), ['id' => $actorAId]);
$datedQueueIds = [];
foreach ((array)($focusDated['queue_rows'] ?? []) as $datedRow) {
    if (is_array($datedRow) && isset($datedRow['id'])) {
        $datedQueueIds[] = (int)$datedRow['id'];
    }
}
$check(
    in_array($planPastDue, $datedQueueIds, true) && in_array($planFuture, $datedQueueIds, true),
    'queue branches: past-due and future admitted plans both surface',
    json_encode($datedQueueIds)
);

// Queue branch variants: past-due InProgress stays in the past-due branch
// and a future Draft stays in the any-date Draft branch.
DB::query('UPDATE production_plans SET status = ? WHERE id = ?', ['InProgress', $planPastDue]);
DB::query('UPDATE production_plans SET status = ? WHERE id = ?', ['Draft', $planFuture]);
$_SESSION['user_id'] = $actorAId;
$focusBranchVariants = ProductionOperationService::operatorFocus(date('Y-m-d'), ['id' => $actorAId]);
$branchVariantIds = [];
foreach ((array)($focusBranchVariants['queue_rows'] ?? []) as $branchVariantRow) {
    if (is_array($branchVariantRow) && isset($branchVariantRow['id'])) {
        $branchVariantIds[] = (int)$branchVariantRow['id'];
    }
}
$check(in_array($planPastDue, $branchVariantIds, true), 'queue branches: past-due InProgress plan surfaces', json_encode($branchVariantIds));
$check(in_array($planFuture, $branchVariantIds, true), 'queue branches: future Draft plan surfaces via draft branch', json_encode($branchVariantIds));

// Past-due Draft variant: the any-date Draft branch catches dated drafts
// that the past-due Planned/InProgress branch would otherwise miss.
DB::query('UPDATE production_plans SET status = ? WHERE id = ?', ['Draft', $planPastDue]);
$_SESSION['user_id'] = $actorAId;
$focusPastDueDraft = ProductionOperationService::operatorFocus(date('Y-m-d'), ['id' => $actorAId]);
$pastDueDraftIds = [];
foreach ((array)($focusPastDueDraft['queue_rows'] ?? []) as $pastDueDraftRow) {
    if (is_array($pastDueDraftRow) && isset($pastDueDraftRow['id'])) {
        $pastDueDraftIds[] = (int)$pastDueDraftRow['id'];
    }
}
$check(
    in_array($planPastDue, $pastDueDraftIds, true),
    'queue branches: past-due Draft surfaces via any-date draft branch',
    json_encode($pastDueDraftIds)
);

// Future InProgress variant: the upcoming branch admits future
// non-terminal non-Draft plans, so a future InProgress plan surfaces.
DB::query('UPDATE production_plans SET status = ? WHERE id = ?', ['InProgress', $planFuture]);
$_SESSION['user_id'] = $actorAId;
$focusFutureInProgress = ProductionOperationService::operatorFocus(date('Y-m-d'), ['id' => $actorAId]);
$futureInProgressIds = [];
foreach ((array)($focusFutureInProgress['queue_rows'] ?? []) as $futureInProgressRow) {
    if (is_array($futureInProgressRow) && isset($futureInProgressRow['id'])) {
        $futureInProgressIds[] = (int)$futureInProgressRow['id'];
    }
}
$check(
    in_array($planFuture, $futureInProgressIds, true),
    'queue branches: future InProgress plan surfaces via upcoming branch',
    json_encode($futureInProgressIds)
);

// Queue branch limits: 25 seeded future drafts must truncate to the
// per-branch LIMIT 20 in the unfiltered queue (bounded rendering intent).
for ($draftOffset = 2; $draftOffset <= 26; $draftOffset++) {
    DB::query(
        'INSERT INTO production_plans (plan_date, machine_id, product_id, planned_qty, sequence_no, status, organization_id) VALUES (?, ?, ?, 1, ?, ?, ?)',
        [date('Y-m-d', strtotime('+' . $draftOffset . ' day')), $machineA, $productA, $draftOffset, 'Draft', $orgA]
    );
}
$_SESSION['user_id'] = $actorAId;
$focusBranchLimit = ProductionOperationService::operatorFocus(date('Y-m-d'), ['id' => $actorAId]);
$branchLimitDraftCount = 0;
foreach ((array)($focusBranchLimit['queue_rows'] ?? []) as $branchLimitRow) {
    if (is_array($branchLimitRow) && strtolower(trim((string)($branchLimitRow['status'] ?? ''))) === 'draft') {
        $branchLimitDraftCount++;
    }
}
$check(
    $branchLimitDraftCount === 20 && count((array)($focusBranchLimit['queue_rows'] ?? [])) <= 60,
    'queue branches: draft branch truncates at LIMIT 20 under seeded 25 drafts',
    (string)$branchLimitDraftCount . '/' . count((array)($focusBranchLimit['queue_rows'] ?? []))
);

// Draft-branch ordering: earliest dates win the LIMIT 20 window (past-due
// draft first, then future drafts ascending); the latest seeded draft is
// truncated out.
$_SESSION['user_id'] = $actorAId;
$focusDraftOrder = ProductionOperationService::operatorFocus(date('Y-m-d'), ['id' => $actorAId]);
$draftDatesShown = [];
foreach ((array)($focusDraftOrder['queue_rows'] ?? []) as $draftOrderRow) {
    if (is_array($draftOrderRow) && strtolower(trim((string)($draftOrderRow['status'] ?? ''))) === 'draft') {
        $draftDatesShown[] = (string)($draftOrderRow['plan_date'] ?? '');
    }
}
sort($draftDatesShown);
$expectedLatestDraft = date('Y-m-d', strtotime('+20 day'));
$check(
    count($draftDatesShown) === 20 && ($draftDatesShown[19] ?? '') === $expectedLatestDraft,
    'queue branches: draft LIMIT window keeps earliest dates (latest shown is +20d)',
    json_encode([$draftDatesShown[0] ?? null, $draftDatesShown[19] ?? null, $expectedLatestDraft])
);

// Past-due branch LIMIT ordering: 25 seeded past-due Planned plans plus
// the earlier past-due InProgress plan truncate to the earliest 20 dates.
for ($pastOffset = 2; $pastOffset <= 26; $pastOffset++) {
    DB::query(
        'INSERT INTO production_plans (plan_date, machine_id, product_id, planned_qty, sequence_no, status, organization_id) VALUES (?, ?, ?, 1, ?, ?, ?)',
        [date('Y-m-d', strtotime('-' . $pastOffset . ' day')), $machineA, $productA, $pastOffset, 'Planned', $orgA]
    );
}
$_SESSION['user_id'] = $actorAId;
$focusPastWindow = ProductionOperationService::operatorFocus(date('Y-m-d'), ['id' => $actorAId]);
$pastWindowDates = [];
$pastWindowHasDatedInProgress = false;
foreach ((array)($focusPastWindow['queue_rows'] ?? []) as $pastWindowRow) {
    if (!is_array($pastWindowRow)) {
        continue;
    }
    $pastWindowDate = (string)($pastWindowRow['plan_date'] ?? '');
    $pastWindowStatus = strtolower(trim((string)($pastWindowRow['status'] ?? '')));
    if ($pastWindowDate !== '' && $pastWindowDate < date('Y-m-d') && in_array($pastWindowStatus, ['planned', 'inprogress', 'in progress'], true)) {
        $pastWindowDates[] = $pastWindowDate;
    }
    if ((int)($pastWindowRow['id'] ?? 0) === $planPastDue) {
        $pastWindowHasDatedInProgress = true;
    }
}
sort($pastWindowDates);
$check(
    count($pastWindowDates) === 20 && ($pastWindowDates[0] ?? '') === date('Y-m-d', strtotime('-26 day')) && ($pastWindowDates[19] ?? '') === date('Y-m-d', strtotime('-7 day')),
    'queue branches: past-due LIMIT window keeps earliest dates and truncates the rest',
    json_encode($pastWindowDates)
);

// Upcoming-branch LIMIT ordering: the future InProgress plan plus 25
// seeded future Planned plans truncate to the earliest 20 dates.
for ($futureOffset = 30; $futureOffset <= 54; $futureOffset++) {
    DB::query(
        'INSERT INTO production_plans (plan_date, machine_id, product_id, planned_qty, sequence_no, status, organization_id) VALUES (?, ?, ?, 1, ?, ?, ?)',
        [date('Y-m-d', strtotime('+' . $futureOffset . ' day')), $machineA, $productA, $futureOffset, 'Planned', $orgA]
    );
}
$_SESSION['user_id'] = $actorAId;
$focusUpcomingWindow = ProductionOperationService::operatorFocus(date('Y-m-d'), ['id' => $actorAId]);
$upcomingWindowDates = [];
foreach ((array)($focusUpcomingWindow['queue_rows'] ?? []) as $upcomingWindowRow) {
    if (!is_array($upcomingWindowRow)) {
        continue;
    }
    $upcomingWindowDate = (string)($upcomingWindowRow['plan_date'] ?? '');
    $upcomingWindowStatus = strtolower(trim((string)($upcomingWindowRow['status'] ?? '')));
    if ($upcomingWindowDate >= date('Y-m-d') && in_array($upcomingWindowStatus, ['planned', 'inprogress', 'in progress'], true)) {
        $upcomingWindowDates[] = $upcomingWindowDate;
    }
}
sort($upcomingWindowDates);
$check(
    count($upcomingWindowDates) === 20 && ($upcomingWindowDates[0] ?? '') === date('Y-m-d', strtotime('+1 day')) && ($upcomingWindowDates[19] ?? '') === date('Y-m-d', strtotime('+48 day')),
    'queue branches: upcoming LIMIT window keeps earliest dates (latest shown is +48d)',
    json_encode($upcomingWindowDates)
);

// Past-due same-date tie-break: 25 plans on one past date fill the
// remaining window slots newest-id first (ORDER BY plan_date ASC, id DESC).
$tieDate = date('Y-m-d', strtotime('-10 day'));
$tieIds = [];
for ($tieSeq = 1; $tieSeq <= 25; $tieSeq++) {
    DB::query(
        'INSERT INTO production_plans (plan_date, machine_id, product_id, planned_qty, sequence_no, status, organization_id) VALUES (?, ?, ?, 1, ?, ?, ?)',
        [$tieDate, $machineA, $productA, $tieSeq, 'Planned', $orgA]
    );
    $tieIds[] = (int)DB::conn()->insert_id;
}
$_SESSION['user_id'] = $actorAId;
$focusTieBreak = ProductionOperationService::operatorFocus(date('Y-m-d'), ['id' => $actorAId]);
$tieShownIds = [];
foreach ((array)($focusTieBreak['queue_rows'] ?? []) as $tieRow) {
    if (is_array($tieRow) && (string)($tieRow['plan_date'] ?? '') === $tieDate && strtolower(trim((string)($tieRow['status'] ?? ''))) === 'planned') {
        $tieShownIds[] = (int)$tieRow['id'];
    }
}
// 16 earlier past-due dates precede the tie date in the window, leaving
// 4 slots filled newest-id first.
$expectedTieIds = array_slice(array_reverse($tieIds), 0, 4);
$check(
    $tieShownIds === $expectedTieIds,
    'queue branches: same-date tie-break keeps newest ids in past-due window',
    json_encode([$tieShownIds, $expectedTieIds])
);

// Draft-branch same-date tie-break: 25 drafts on the latest window date
// compete for the final slot; newest id wins (plan_date ASC, id DESC).
$tieDraftDate = date('Y-m-d', strtotime('+20 day'));
$tieDraftIds = [];
for ($tieDraftSeq = 100; $tieDraftSeq <= 124; $tieDraftSeq++) {
    DB::query(
        'INSERT INTO production_plans (plan_date, machine_id, product_id, planned_qty, sequence_no, status, organization_id) VALUES (?, ?, ?, 1, ?, ?, ?)',
        [$tieDraftDate, $machineA, $productA, $tieDraftSeq, 'Draft', $orgA]
    );
    $tieDraftIds[] = (int)DB::conn()->insert_id;
}
$_SESSION['user_id'] = $actorAId;
$focusDraftTie = ProductionOperationService::operatorFocus(date('Y-m-d'), ['id' => $actorAId]);
$draftTieShownIds = [];
foreach ((array)($focusDraftTie['queue_rows'] ?? []) as $draftTieRow) {
    if (is_array($draftTieRow) && (string)($draftTieRow['plan_date'] ?? '') === $tieDraftDate && strtolower(trim((string)($draftTieRow['status'] ?? ''))) === 'draft') {
        $draftTieShownIds[] = (int)$draftTieRow['id'];
    }
}
$check(
    $draftTieShownIds === [$tieDraftIds[24]],
    'queue branches: draft same-date tie-break keeps newest id in final window slot',
    json_encode([$draftTieShownIds, $tieDraftIds[24] ?? null])
);

// Upcoming-branch same-date tie-break: 25 plans on the latest window
// date compete for the final slot; newest id wins.
$tieUpcomingDate = date('Y-m-d', strtotime('+48 day'));
$tieUpcomingIds = [];
for ($tieUpcomingSeq = 200; $tieUpcomingSeq <= 224; $tieUpcomingSeq++) {
    DB::query(
        'INSERT INTO production_plans (plan_date, machine_id, product_id, planned_qty, sequence_no, status, organization_id) VALUES (?, ?, ?, 1, ?, ?, ?)',
        [$tieUpcomingDate, $machineA, $productA, $tieUpcomingSeq, 'Planned', $orgA]
    );
    $tieUpcomingIds[] = (int)DB::conn()->insert_id;
}
$_SESSION['user_id'] = $actorAId;
$focusUpcomingTie = ProductionOperationService::operatorFocus(date('Y-m-d'), ['id' => $actorAId]);
$upcomingTieShownIds = [];
foreach ((array)($focusUpcomingTie['queue_rows'] ?? []) as $upcomingTieRow) {
    if (is_array($upcomingTieRow) && (string)($upcomingTieRow['plan_date'] ?? '') === $tieUpcomingDate && strtolower(trim((string)($upcomingTieRow['status'] ?? ''))) === 'planned') {
        $upcomingTieShownIds[] = (int)$upcomingTieRow['id'];
    }
}
$check(
    $upcomingTieShownIds === [$tieUpcomingIds[24]],
    'queue branches: upcoming same-date tie-break keeps newest id in final window slot',
    json_encode([$upcomingTieShownIds, $tieUpcomingIds[24] ?? null])
);

// Denied-scope briefing: -1 sentinel scope yields the empty briefing.
$GLOBALS['dashboardAdmissionContext']['scope'] = ['machine_ids' => [], 'part_ids' => [-1], 'task_types' => []];
$_SESSION['user_id'] = $actorAId;
$briefingDenied = ProductionOperationService::leaderCreateBriefing(date('Y-m-d'), $productA, $machineA, ['id' => $actorAId]);
$check($briefingDenied === [], 'briefing: denied part scope yields empty briefing');
$GLOBALS['dashboardAdmissionContext']['scope'] = ['machine_ids' => [], 'part_ids' => [], 'task_types' => []];

// Denied machine scope: -1 machine sentinel also yields empty briefing.
$GLOBALS['dashboardAdmissionContext']['scope'] = ['machine_ids' => [-1], 'part_ids' => [], 'task_types' => []];
$_SESSION['user_id'] = $actorAId;
$briefingDeniedMachine = ProductionOperationService::leaderCreateBriefing(date('Y-m-d'), $productA, $machineA, ['id' => $actorAId]);
$check($briefingDeniedMachine === [], 'briefing: denied machine scope yields empty briefing');
$GLOBALS['dashboardAdmissionContext']['scope'] = ['machine_ids' => [], 'part_ids' => [], 'task_types' => []];

// Denied-scope urgent parts: -1 part sentinel yields no urgent rows.
$GLOBALS['dashboardAdmissionContext']['scope'] = ['machine_ids' => [], 'part_ids' => [-1], 'task_types' => []];
$_SESSION['user_id'] = $actorAId;
$urgentDenied = ProductionOperationService::leaderUrgentParts(['id' => $actorAId]);
$check($urgentDenied === [], 'urgent parts: denied part scope yields no rows');
$GLOBALS['dashboardAdmissionContext']['scope'] = ['machine_ids' => [], 'part_ids' => [], 'task_types' => []];

// Denied-scope leave alerts + print pack: -1 sentinel yields no alerts
// and the unavailable pack (same fail-closed scope gate as focus).
$GLOBALS['dashboardAdmissionContext']['scope'] = ['machine_ids' => [], 'part_ids' => [-1], 'task_types' => []];
$_SESSION['user_id'] = $actorAId;
$alertsDenied = ProductionOperationService::leaderLeaveAlerts(['id' => $actorAId], (array)($focusForA['queue_rows'] ?? []));
$check($alertsDenied === [], 'leave alerts: denied part scope yields no alerts');
$printDenied = ProductionOperationService::leaderPrintPack(date('Y-m-d'), ['id' => $actorAId]);
$check(
    ($printDenied['state'] ?? '') === 'unavailable' && ($printDenied['plans'] ?? null) === [],
    'print pack: denied part scope yields unavailable empty pack'
);
$GLOBALS['dashboardAdmissionContext']['scope'] = ['machine_ids' => [], 'part_ids' => [], 'task_types' => []];

// Denied-scope exact plan: -1 sentinel with an explicit plan id still
// fails closed unauthorized with the not-selected recorded state.
$GLOBALS['dashboardAdmissionContext']['scope'] = ['machine_ids' => [], 'part_ids' => [-1], 'task_types' => []];
$_SESSION['user_id'] = $actorAId;
$focusDeniedExact = ProductionOperationService::operatorFocus(date('Y-m-d'), ['id' => $actorAId], $planA);
$check(
    ($focusDeniedExact['authorized'] ?? true) === false && ($focusDeniedExact['recorded_entries_state'] ?? '') === 'not_selected' && ($focusDeniedExact['queue_rows'] ?? null) === [],
    'scoped focus: denied scope with exact plan id fails closed unauthorized'
);
$GLOBALS['dashboardAdmissionContext']['scope'] = ['machine_ids' => [], 'part_ids' => [], 'task_types' => []];

// Scoped-out exact plan: assignment scope restricted to another product
// denies recorded entries and leaves planning empty for the foreign plan.
$GLOBALS['dashboardAdmissionContext']['scope'] = ['machine_ids' => [], 'part_ids' => [$productA], 'task_types' => []];
$_SESSION['user_id'] = $actorAId;
$focusScopedOutExact = ProductionOperationService::operatorFocus(date('Y-m-d'), ['id' => $actorAId], $planB);
$check(
    ($focusScopedOutExact['recorded_entries_state'] ?? '') === 'denied' && ($focusScopedOutExact['planning'] ?? null) === [],
    'exact plan: product outside assignment scope denies entries and planning'
);
$GLOBALS['dashboardAdmissionContext']['scope'] = ['machine_ids' => [], 'part_ids' => [], 'task_types' => []];

// Machine-scoped-out exact plan: machine outside assignment scope denies
// recorded entries while comparison planning still stamps membership.
$GLOBALS['dashboardAdmissionContext']['scope'] = ['machine_ids' => [$machineA], 'part_ids' => [], 'task_types' => []];
$_SESSION['user_id'] = $actorAId;
$focusMachineOutExact = ProductionOperationService::operatorFocus(date('Y-m-d'), ['id' => $actorAId], $planB);
$check(
    ($focusMachineOutExact['recorded_entries_state'] ?? '') === 'denied',
    'exact plan: machine outside assignment scope denies recorded entries'
);
$check(
    ($focusMachineOutExact['planning']['readiness_state'] ?? '') === 'membership_required',
    'exact plan: machine-scoped-out foreign plan stamps membership_required planning',
    (string)($focusMachineOutExact['planning']['readiness_state'] ?? 'none')
);
$GLOBALS['dashboardAdmissionContext']['scope'] = ['machine_ids' => [], 'part_ids' => [], 'task_types' => []];

// Admitted plan scoped out by machine: recorded entries deny and the
// planning readiness state stays membership_required (admitted block
// requires machine scope) even though the organization is admitted.
$GLOBALS['dashboardAdmissionContext']['scope'] = ['machine_ids' => [$machineB], 'part_ids' => [], 'task_types' => []];
$_SESSION['user_id'] = $actorAId;
$focusMachineScopedOutAdmitted = ProductionOperationService::operatorFocus(date('Y-m-d'), ['id' => $actorAId], $planA);
$check(
    ($focusMachineScopedOutAdmitted['recorded_entries_state'] ?? '') === 'denied',
    'exact plan: admitted plan outside machine scope denies recorded entries'
);
$check(
    ($focusMachineScopedOutAdmitted['planning']['readiness_state'] ?? '') === 'membership_required',
    'exact plan: machine-scoped-out admitted plan stamps membership_required planning',
    (string)($focusMachineScopedOutAdmitted['planning']['readiness_state'] ?? 'none')
);
$GLOBALS['dashboardAdmissionContext']['scope'] = ['machine_ids' => [], 'part_ids' => [], 'task_types' => []];

// Admitted plan scoped out by product: recorded entries deny and
// planning stays empty (comparison block requires product scope) even
// though the organization is admitted via membership.
$GLOBALS['dashboardAdmissionContext']['scope'] = ['machine_ids' => [], 'part_ids' => [$productB], 'task_types' => []];
$_SESSION['user_id'] = $actorAId;
$focusProductScopedOutAdmitted = ProductionOperationService::operatorFocus(date('Y-m-d'), ['id' => $actorAId], $planA);
$check(
    ($focusProductScopedOutAdmitted['recorded_entries_state'] ?? '') === 'denied' && ($focusProductScopedOutAdmitted['planning'] ?? null) === [],
    'exact plan: admitted plan outside product scope denies entries and planning'
);
$GLOBALS['dashboardAdmissionContext']['scope'] = ['machine_ids' => [], 'part_ids' => [], 'task_types' => []];

// Legacy plan scoped out by machine: entries deny (null organization
// never enters the admitted block) while demand comparison still
// stamps legacy_plan readiness (product in scope).
$GLOBALS['dashboardAdmissionContext']['scope'] = ['machine_ids' => [$machineA], 'part_ids' => [], 'task_types' => []];
$_SESSION['user_id'] = $actorAId;
$focusLegacyMachineOut = ProductionOperationService::operatorFocus(date('Y-m-d'), ['id' => $actorAId], $planLegacy);
$check(
    ($focusLegacyMachineOut['recorded_entries_state'] ?? '') === 'denied' && ($focusLegacyMachineOut['planning']['readiness_state'] ?? '') === 'legacy_plan',
    'exact plan: legacy plan outside machine scope denies entries and stamps legacy_plan planning',
    (string)($focusLegacyMachineOut['planning']['readiness_state'] ?? 'none')
);
$GLOBALS['dashboardAdmissionContext']['scope'] = ['machine_ids' => [], 'part_ids' => [], 'task_types' => []];

// Legacy plan scoped out by product: entries deny and planning stays
// empty (comparison block requires product scope), completing the
// legacy scope matrix.
$GLOBALS['dashboardAdmissionContext']['scope'] = ['machine_ids' => [], 'part_ids' => [$productA], 'task_types' => []];
$_SESSION['user_id'] = $actorAId;
$focusLegacyProductOut = ProductionOperationService::operatorFocus(date('Y-m-d'), ['id' => $actorAId], $planLegacy);
$check(
    ($focusLegacyProductOut['recorded_entries_state'] ?? '') === 'denied' && ($focusLegacyProductOut['planning'] ?? null) === [],
    'exact plan: legacy plan outside product scope denies entries and planning'
);
$GLOBALS['dashboardAdmissionContext']['scope'] = ['machine_ids' => [], 'part_ids' => [], 'task_types' => []];

// Malformed assignment scope: mixed denied sentinel, invalid ids, and
// a missing scope dimension all resolve to a null scope, so the focus
// fails closed unauthorized with no queue/coverage disclosure.
$malformedScopes = [
    'mixed part sentinel' => ['machine_ids' => [], 'part_ids' => [-1, $productA], 'task_types' => []],
    'mixed machine sentinel' => ['machine_ids' => [$machineA, -1], 'part_ids' => [], 'task_types' => []],
    'zero part id' => ['machine_ids' => [], 'part_ids' => [0], 'task_types' => []],
    'non-numeric part id' => ['machine_ids' => [], 'part_ids' => ['abc'], 'task_types' => []],
    'missing part dimension' => ['machine_ids' => [], 'task_types' => []],
];
foreach ($malformedScopes as $malformedLabel => $malformedScope) {
    $GLOBALS['dashboardAdmissionContext']['scope'] = $malformedScope;
    $_SESSION['user_id'] = $actorAId;
    $focusMalformed = ProductionOperationService::operatorFocus(date('Y-m-d'), ['id' => $actorAId]);
    $check(($focusMalformed['authorized'] ?? true) === false && ($focusMalformed['queue_rows'] ?? null) === [] && ($focusMalformed['coverage_rows'] ?? null) === [] && ($focusMalformed['recorded_entries_state'] ?? '') === 'not_selected',
        'scoped focus: malformed scope (' . $malformedLabel . ') fails closed unauthorized',
        json_encode($focusMalformed['authorized'] ?? null));
}
$GLOBALS['dashboardAdmissionContext']['scope'] = ['machine_ids' => [], 'part_ids' => [], 'task_types' => []];

echo "Leader dashboard admission qualification: {$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
