<?php

declare(strict_types=1);

/**
 * Governed disposable-database qualification for DispatchAdapter
 * organization/part-scope isolation (D2 family (g) dispatch part):
 * ready/blocked/partial/aging/backlog/release-candidate datasets must
 * exclude foreign-organization and out-of-scope records for admitted
 * actors, include multi-org actors' full authorized scope, enforce
 * organization AND part scope conjunctively, keep NULL-owned legacy
 * visibility, keep platform administrators membership-bound (no global
 * bypass — sibling-surface precedent), and fail closed for unresolved
 * actors at both adapter and service level. Distinct quantities per org.
 *
 * Expanded 2026-12-27 for the DispatchLeaderDashboardService org-
 * admission correction candidate; original 4/6 failure evidence is
 * preserved in the umbrella brief and remains the pre-correction record.
 *
 * Worker mode: service-level DispatchAdapter::getData(actor) dump plus
 * direct DispatchLeaderDashboardService::build dumps (backlog, null).
 * A FAIL is a measured defect (evidence preserved, not fixture-tuned).
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: dispatch adapter qualification unavailable: {$e->getMessage()}\n";
    exit(2);
}

define('APP_ROOT', $guard['app_root']);
require_once APP_ROOT . '/vendor/autoload.php';

spl_autoload_register(static function (string $class): void {
    $map = [
        'Plugins\\ProductionPlans\\' => '/apps/Manufacturing/modules/ProductionPlans/',
        'Plugins\\DispatchEntries\\' => '/apps/Manufacturing/modules/DispatchEntries/',
        'Plugins\\QCEntries\\' => '/apps/Manufacturing/modules/QCEntries/',
        'Plugins\\Workflow\\' => '/apps/Manufacturing/modules/Workflow/',
        'Plugins\\Coverage\\' => '/apps/Manufacturing/modules/Coverage/',
        'Plugins\\Base\\Services\\' => '/plugins/Base/Services/',
        'Plugins\\' => '/plugins/',
    ];
    foreach ($map as $prefix => $base) {
        if (str_starts_with($class, $prefix)) {
            $file = APP_ROOT . $base . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
            if (is_file($file)) {
                require_once $file;
            }
            return;
        }
    }
});

use App\Core\DB;
use App\Services\AppMigrationService;

if (($argv[1] ?? '') === 'dispatch') {
    $spec = json_decode((string)base64_decode((string)($argv[2] ?? ''), true), true);
    $_SESSION = [];
    \App\Core\Auth::bootSession();
    if (!empty($spec['user_id'])) {
        $_SESSION['user_id'] = (int)$spec['user_id'];
    }
    $router = new \App\Core\Router();
    $view = null;
    require_once APP_ROOT . '/apps/Platform/bootstrap.php';
    require APP_ROOT . '/apps/Shell/routes.php';
    $user = \App\Core\Auth::user();
    $data = \Apps\Manufacturing\Services\OperatorLayerAdapters\DispatchAdapter::getData(is_array($user) ? $user : null);
    $service = \Plugins\DispatchEntries\Services\DispatchLeaderDashboardService::build(['date' => date('Y-m-d')], is_array($user) ? $user : null);
    $directNull = \Plugins\DispatchEntries\Services\DispatchLeaderDashboardService::build(['date' => date('Y-m-d')], null);
    $pick = static function (array $rows, string $qtyKey): array {
        $out = [];
        foreach ($rows as $row) {
            $out[] = ['id' => (int)($row['id'] ?? $row['qc_entry_id'] ?? $row['daily_order_id'] ?? 0), 'qty' => $row[$qtyKey] ?? null];
        }
        return $out;
    };
    echo 'WORKER_DISPATCH ' . json_encode([
        'kpi' => $data['kpi'] ?? [],
        'error' => $data['error'] ?? '',
        'ready' => $pick((array)($data['ready_now'] ?? []), 'dispatchable_qty'),
        'blocked' => $pick((array)($data['blocked_hold'] ?? []), 'dispatchable_qty'),
        'partial' => $pick((array)($data['partial_queue'] ?? []), 'balance_qty'),
        'aging' => $pick((array)($data['aging_overdue'] ?? []), 'dispatchable_qty'),
        'candidates' => $pick((array)($data['release_candidates'] ?? []), 'releasable_qty'),
        'backlog' => array_map(static fn (array $r): array => [
            'bucket' => (string)($r['due_bucket'] ?? ''),
            'orders' => (int)($r['orders'] ?? 0),
            'qty' => (float)($r['outstanding_qty'] ?? 0),
        ], (array)($service['backlog_by_due'] ?? [])),
        'service_kpi' => $service['kpi'] ?? [],
        'direct_null_kpi' => $directNull['kpi'] ?? [],
    ]) . "\n";
    exit(0);
}

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label, string $detail = '') use (&$passed, &$failed): void {
    echo ($condition ? 'PASS ' : 'FAIL ') . $label . ($detail !== '' ? ": {$detail}" : '') . "\n";
    $condition ? $passed++ : $failed++;
};
$diag = static function (string $name, mixed $value): void {
    echo 'DIAG ' . $name . '=' . json_encode($value) . "\n";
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
$productsFixture = APP_ROOT . '/storage/dispiso-products-' . bin2hex(random_bytes(6));
mkdir($productsFixture, 0700, true);
foreach (glob(APP_ROOT . '/apps/Manufacturing/modules/Products/migrations/*.sql') ?: [] as $file) {
    if (basename($file) === '007_products_processing_dispatch_mode.sql') {
        continue;
    }
    copy($file, $productsFixture . '/' . basename($file));
}
$migration->runMigrations('manufacturing.products', 'qualification', $productsFixture);
$migration->runMigrations('manufacturing.machines', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/Machines/migrations');
$migration->runMigrations('manufacturing.production_plans', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/migrations');
$migration->runMigrations('manufacturing.daily_orders', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/DailyOrders/migrations');
$migration->runMigrations('manufacturing.qc_entries', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/QCEntries/migrations');
$migration->runMigrations('manufacturing.dispatch_entries', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/DispatchEntries/migrations');
$migration->runMigrations('manufacturing.workflow', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/Workflow/migrations');
$migration->runMigrations('manufacturing.coverage', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/Coverage/migrations');
$migration->runMigrations('manufacturing.ledger', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/Ledger/migrations');
$migration->runMigrations('manufacturing.app_operational', 'qualification', APP_ROOT . '/apps/Manufacturing/migrations');
foreach (array_filter(array_map('trim', explode(';', (string)file_get_contents(APP_ROOT . '/plugins/Base/migrations/009_user_surface_overrides.sql')))) as $stmt) {
    DB::query($stmt);
}
foreach (['003_handoff_tracking.sql', '005_handoff_tracking_runtime_columns.sql'] as $handoffMigration) {
    foreach (array_filter(array_map('trim', explode(';', (string)file_get_contents(APP_ROOT . '/plugins/Base/migrations/' . $handoffMigration)))) as $stmt) {
        try {
            DB::query($stmt);
        } catch (\Throwable) {
        }
    }
}
if (class_exists('Plugins\\Base\\Services\\UserDashboardAssignmentService')) {
    \Plugins\Base\Services\UserDashboardAssignmentService::ensureSchema();
} else {
    require_once APP_ROOT . '/plugins/Base/Services/UserDashboardAssignmentService.php';
    \Plugins\Base\Services\UserDashboardAssignmentService::ensureSchema();
}

$suffix = bin2hex(random_bytes(4));
foreach (['A', 'B'] as $code) {
    DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', ['DISP-' . $code . '-' . $suffix, 'DispIso org ' . $code]);
    ${'org' . $code} = (int)DB::conn()->insert_id;
}

$makeUser = static function (string $handle, array $orgIds, string $dashboardType = 'dispatch_leader', string $accessProfiles = 'dispatch_operations', string $authorityRole = 'app_user', string $role = 'Dispatch Leader', string $tier = 'editor') use ($suffix): int {
    DB::query(
        'INSERT INTO users (email, password_hash, username, role, authority_role, role_tier) VALUES (?,?,?,?,?,?)',
        [$handle . '-' . $suffix . '@example.test', 'not-used', $handle . $suffix, $role, $authorityRole, $tier]
    );
    $id = (int)DB::conn()->insert_id;
    foreach ($orgIds as $orgId) {
        DB::query('INSERT INTO org_user_memberships (user_id, organization_id, status, activated_at) VALUES (?,?,?,NOW())', [$id, $orgId, 'active']);
    }
    DB::query(
        "INSERT INTO user_dashboard_assignments (user_id, dashboard_type, authority_role, default_app, assigned_apps, permissions, operator_views, module_visibility, access_profiles) VALUES (?,?,?,?,?,?,?,?,?)",
        [$id, $dashboardType, $authorityRole, 'manufacturing', 'manufacturing', '', 'dispatch,production', 'dispatch,production', $accessProfiles]
    );
    return $id;
};
$actorA = $makeUser('dispa', [$orgA]);
$actorB = $makeUser('dispb', [$orgB]);
$actorAB = $makeUser('dispab', [$orgA, $orgB]);
$actorNone = $makeUser('dispnone', []);
$actorAdmin = $makeUser('dispadmin', [$orgA], 'dispatch_leader', 'dispatch_operations', 'platform_admin', 'Platform Admin', 'admin');

$insertFiltered = static function (string $table, array $row): int {
    $cols = DB::fetchAll("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?", [$table]);
    $names = array_column($cols, 'COLUMN_NAME');
    $use = array_intersect_key($row, array_flip($names));
    $colNames = array_keys($use);
    $sql = 'INSERT INTO ' . $table . ' (' . implode(',', $colNames) . ') VALUES (' . implode(',', array_fill(0, count($colNames), '?')) . ')';
    DB::query($sql, array_values($use));
    return (int)DB::conn()->insert_id;
};
DB::query('INSERT INTO products (parts_name, parts_number, organization_id) VALUES (?,?,?)', ['DispIso A', 'DIA-' . $suffix, $orgA]);
$productA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO products (parts_name, parts_number, organization_id) VALUES (?,?,?)', ['DispIso B', 'DIB-' . $suffix, $orgB]);
$productB = (int)DB::conn()->insert_id;
DB::query('INSERT INTO products (parts_name, parts_number, organization_id) VALUES (?,?,NULL)', ['DispIso NULL', 'DIN-' . $suffix]);
$productNull = (int)DB::conn()->insert_id;

// Restricted part-scope actors (scope rows read by the platform context):
// multi-org member scoped to product A only; org-A member scoped to the
// foreign product B only (conjunctive org+part denial must yield empty).
$actorRestrictedAB = $makeUser('disprest', [$orgA, $orgB]);
$actorOutOfPart = $makeUser('dispout', [$orgA]);

$insertFiltered('user_operational_scopes', ['user_id' => $actorRestrictedAB, 'part_id' => $productA, 'is_active' => 1]);
$insertFiltered('user_operational_scopes', ['user_id' => $actorOutOfPart, 'part_id' => $productB, 'is_active' => 1]);

$makeOrder = static function (int $productId, float $qty, ?int $orgId) use ($insertFiltered): int {
    $row = [
        'order_date' => date('Y-m-d'), 'required_date' => date('Y-m-d', strtotime('+1 day')),
        'customer_name' => 'DispIso', 'product_id' => $productId, 'qty' => $qty,
        'coverage_pct' => 100, 'shortage_qty' => 0, 'status' => 'Open',
    ];
    if ($orgId !== null) {
        $row['organization_id'] = $orgId;
    }
    return $insertFiltered('daily_orders', $row);
};
$orderA = $makeOrder($productA, 100, $orgA);
$orderB = $makeOrder($productB, 200, $orgB);
$orderNull = $makeOrder($productNull, 300, null);

$makeEntry = static function (int $productId, ?int $orderId, float $qty, string $status, string $date) use ($insertFiltered): int {
    return $insertFiltered('dispatch_entries', [
        'dispatch_date' => $date, 'daily_order_id' => $orderId, 'product_id' => $productId,
        'dispatchable_qty' => $qty, 'destination' => 'Dest', 'dispatch_status' => $status,
        'completion_status' => 'draft',
    ]);
};
$today = date('Y-m-d');
$yesterday = date('Y-m-d', strtotime('-1 day'));
$readyA = $makeEntry($productA, $orderA, 10, 'Ready', $today);
$readyB = $makeEntry($productB, $orderB, 20, 'Ready', $today);
$blockedA = $makeEntry($productA, $orderA, 30, 'Blocked', $today);
$blockedB = $makeEntry($productB, $orderB, 40, 'Blocked', $today);
$partialA = $makeEntry($productA, $orderA, 30, 'Partial', $today);
$agingA = $makeEntry($productA, $orderA, 5, 'Ready', $yesterday);
$readyNull = $makeEntry($productNull, $orderNull, 60, 'Ready', $today);
$partialNull = $makeEntry($productNull, $orderNull, 40, 'Partial', $today);

$makeQc = static function (int $productId, float $pass) use ($insertFiltered, $today): int {
    // Explicit midday stamps keep DATE(created_at) aligned with the PHP
    // app date when DB/PHP timezones diverge (Pass 330 fixture fix).
    return $insertFiltered('qc_entries', [
        'product_id' => $productId, 'qc_type' => 'Final',
        'checked_qty' => $pass, 'pass_qty' => $pass, 'fail_qty' => 0,
        'status' => 'Open', 'approval_status' => 'Draft',
        'created_at' => $today . ' 12:00:00', 'updated_at' => $today . ' 12:00:00',
    ]);
};
$candidateA = $makeQc($productA, 15);
$candidateB = $makeQc($productB, 25);
$candidateNull = $makeQc($productNull, 70);

$runDispatch = static function (?int $userId): array {
    $spec = base64_encode((string)json_encode(['user_id' => $userId]));
    $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__) . ' dispatch ' . escapeshellarg($spec) . ' 2>&1';
    $out = (string)shell_exec($cmd);
    if (preg_match('/WORKER_DISPATCH (\{.*\})/s', $out, $mm)) {
        return ['data' => json_decode($mm[1], true) ?: [], 'out' => trim($out)];
    }
    return ['data' => [], 'out' => trim($out)];
};
$idsOf = static function (array $rows): array {
    $ids = array_map(static fn (array $r): int => (int)($r['id'] ?? 0), $rows);
    sort($ids);
    return $ids;
};

$expect = static function (?int $userId, array $expected, string $label) use ($runDispatch, $check, $diag, $idsOf): void {
    $r = $runDispatch($userId);
    $diag($label . '_raw', $r['out']);
    $d = $r['data'];
    $ok = true;
    foreach ($expected as $dataset => $expectedIds) {
        if ($dataset === 'backlog') {
            $actualBacklog = [];
            foreach ((array)($d['backlog'] ?? []) as $row) {
                $actualBacklog[(string)($row['bucket'] ?? '')] = [(int)($row['orders'] ?? 0), (float)($row['qty'] ?? 0)];
            }
            $ok = $ok && $actualBacklog === $expectedIds;
            continue;
        }
        $sorted = $expectedIds;
        sort($sorted);
        $ok = $ok && $idsOf((array)($d[$dataset] ?? [])) === $sorted;
    }
    $check($ok, $label, json_encode($d));
};

$orgAExpectation = [
    'ready' => [$readyA, $agingA, $readyNull],
    'blocked' => [$blockedA],
    'partial' => [$orderA, $orderNull],
    'aging' => [$agingA],
    'candidates' => [$candidateA, $candidateNull],
    'backlog' => ['Next 48h' => [2, 330.0]],
];

$expect($actorA, $orgAExpectation, 'D-A orgA actor datasets scoped to A+NULL legacy');

$expect($actorB, [
    'ready' => [$readyB, $readyNull],
    'blocked' => [$blockedB],
    'partial' => [$orderNull],
    'aging' => [],
    'candidates' => [$candidateB, $candidateNull],
    'backlog' => ['Next 48h' => [2, 460.0]],
], 'D-B orgB actor datasets scoped to B+NULL legacy');

$expect($actorAB, [
    'ready' => [$readyA, $readyB, $agingA, $readyNull],
    'blocked' => [$blockedA, $blockedB],
    'partial' => [$orderA, $orderNull],
    'aging' => [$agingA],
    'candidates' => [$candidateA, $candidateB, $candidateNull],
    'backlog' => ['Next 48h' => [3, 530.0]],
], 'D-AB multi-org actor sees both scopes+NULL');

$expect($actorNone, [
    'ready' => [$readyNull],
    'blocked' => [],
    'partial' => [$orderNull],
    'aging' => [],
    'candidates' => [$candidateNull],
    'backlog' => ['Next 48h' => [1, 260.0]],
], 'D-N no-membership actor sees NULL-owned legacy only');

$expect($actorRestrictedAB, [
    'ready' => [$readyA, $agingA],
    'blocked' => [$blockedA],
    'partial' => [$orderA],
    'aging' => [$agingA],
    'candidates' => [$candidateA],
    'backlog' => ['Next 48h' => [1, 70.0]],
], 'D-R multi-org actor with part-A scope: org AND part enforced');

$expect($actorOutOfPart, [
    'ready' => [],
    'blocked' => [],
    'partial' => [],
    'aging' => [],
    'candidates' => [],
    'backlog' => [],
], 'D-O orgA actor scoped to foreign product B: conjunctive denial empty');

$expect($actorAdmin, $orgAExpectation, 'D-ADM platform_admin membership-bound to orgA+NULL (no global bypass)');

// Quantity spot-checks on the A actor view (authoritative service values).
$rA = $runDispatch($actorA);
$partialRow = null;
foreach ((array)($rA['data']['partial'] ?? []) as $row) {
    if ((int)($row['id'] ?? 0) === $orderA) {
        $partialRow = $row;
    }
}
$check(
    is_array($partialRow) && abs(((float)($partialRow['qty'] ?? -1)) - 70.0) < 0.001,
    'D-Q1 partial outstanding = demand 100 - dispatched 30 = 70',
    json_encode($partialRow)
);
$candidateRow = null;
foreach ((array)($rA['data']['candidates'] ?? []) as $row) {
    if ((int)($row['id'] ?? 0) === $candidateA) {
        $candidateRow = $row;
    }
}
$check(
    is_array($candidateRow) && abs(((float)($candidateRow['qty'] ?? -1)) - 15.0) < 0.001,
    'D-Q2 candidate releasable = recorded pass 15 (not approval)',
    json_encode($candidateRow)
);

$rNull = $runDispatch(null);
$diag('d_null_raw', $rNull['out']);
$check(
    ($rNull['data']['ready'] ?? null) === [] && ($rNull['data']['error'] ?? '') !== '',
    'D-NULL unresolved actor fails closed at adapter (no datasets)'
);
$nullKpi = (array)($rNull['data']['direct_null_kpi'] ?? []);
$check(
    ($nullKpi['ready_now'] ?? null) === 0 && ($nullKpi['blocked_hold'] ?? null) === 0
    && ($nullKpi['partial_queue'] ?? null) === 0 && ($nullKpi['aging_overdue'] ?? null) === 0
    && ($nullKpi['release_candidates'] ?? null) === 0 && ($nullKpi['urgent'] ?? null) === 0,
    'D-NULL2 direct service build(null actor) returns zero-KPI empty payload',
    json_encode($nullKpi)
);

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed > 0 ? 1 : 0);
