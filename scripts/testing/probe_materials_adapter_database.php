<?php
declare(strict_types=1);

/**
 * Governed disposable-database qualification for MaterialsAdapter
 * organization isolation (D2 family (g) materials part):
 * master-level mapped-product predicate, inactive/unmapped semantics,
 * KPI consistency, and projected requirements derived only from
 * admitted production plans.
 *
 * Worker mode: service-level MaterialsAdapter::getData(actor) dump.
 * Expectations derive from the published predicate contracts; a FAIL
 * is a measured defect (evidence preserved, not fixture-tuned).
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: materials adapter qualification unavailable: {$e->getMessage()}\n";
    exit(2);
}

define('APP_ROOT', $guard['app_root']);
require_once APP_ROOT . '/vendor/autoload.php';

spl_autoload_register(static function (string $class): void {
    $map = [
        'Plugins\\ProductionPlans\\' => '/apps/Manufacturing/modules/ProductionPlans/',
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

if (($argv[1] ?? '') === 'materials') {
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
    $data = \Apps\Manufacturing\Services\OperatorLayerAdapters\MaterialsAdapter::getData(is_array($user) ? $user : null);
    $ids = [];
    $projected = [];
    foreach ((array)($data['low_stock'] ?? []) as $row) {
        $ids[] = (int)($row['id'] ?? 0);
        $projected[(int)($row['id'] ?? 0)] = $row['projected_requirement'] ?? null;
    }
    sort($ids);
    echo 'WORKER_MATERIALS ' . json_encode([
        'ids' => $ids,
        'projected' => $projected,
        'kpi' => $data['kpi'] ?? [],
        'error' => $data['error'] ?? '',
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
$productsFixture = APP_ROOT . '/storage/matiso-products-' . bin2hex(random_bytes(6));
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
$migration->runMigrations('manufacturing.materials', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/MaterialManagement/migrations');
$migration->runMigrations('manufacturing.material_schema', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/MaterialManagement/Services');
foreach (array_filter(array_map('trim', explode(';', (string)file_get_contents(APP_ROOT . '/plugins/Base/migrations/009_user_surface_overrides.sql')))) as $stmt) {
    DB::query($stmt);
}
if (class_exists('Plugins\\Base\\Services\\UserDashboardAssignmentService')) {
    \Plugins\Base\Services\UserDashboardAssignmentService::ensureSchema();
} else {
    require_once APP_ROOT . '/plugins/Base/Services/UserDashboardAssignmentService.php';
    \Plugins\Base\Services\UserDashboardAssignmentService::ensureSchema();
}
// Canonical material tables via the owning schema service.
require_once APP_ROOT . '/apps/Manufacturing/modules/MaterialManagement/Services/MaterialSchemaService.php';
\Plugins\MaterialManagement\Services\MaterialSchemaService::ensureSchema();

$suffix = bin2hex(random_bytes(4));
foreach (['A', 'B'] as $code) {
    DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', ['MAT-' . $code . '-' . $suffix, 'MatIso org ' . $code]);
    ${'org' . $code} = (int)DB::conn()->insert_id;
}

$makeUser = static function (string $handle, array $orgIds) use ($suffix): int {
    DB::query(
        'INSERT INTO users (email, password_hash, username, role, authority_role, role_tier) VALUES (?,?,?,?,?,?)',
        [$handle . '-' . $suffix . '@example.test', 'not-used', $handle . $suffix, 'Materials Leader', 'app_user', 'editor']
    );
    $id = (int)DB::conn()->insert_id;
    foreach ($orgIds as $orgId) {
        DB::query('INSERT INTO org_user_memberships (user_id, organization_id, status, activated_at) VALUES (?,?,?,NOW())', [$id, $orgId, 'active']);
    }
    DB::query(
        "INSERT INTO user_dashboard_assignments (user_id, dashboard_type, authority_role, default_app, assigned_apps, permissions, operator_views, module_visibility, access_profiles) VALUES (?,?,?,?,?,?,?,?,?)",
        [$id, 'my_work', 'app_user', 'manufacturing', 'manufacturing', '', 'materials', 'materials', 'materials_readonly']
    );
    return $id;
};
$actorA = $makeUser('mata', [$orgA]);
$actorB = $makeUser('matb', [$orgB]);
$actorAB = $makeUser('matab', [$orgA, $orgB]);
$actorNone = $makeUser('matnone', []);

$insertFiltered = static function (string $table, array $row): int {
    $cols = DB::fetchAll("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?", [$table]);
    $names = array_column($cols, 'COLUMN_NAME');
    $use = array_intersect_key($row, array_flip($names));
    $colNames = array_keys($use);
    $sql = 'INSERT INTO ' . $table . ' (' . implode(',', $colNames) . ') VALUES (' . implode(',', array_fill(0, count($colNames), '?')) . ')';
    DB::query($sql, array_values($use));
    return (int)DB::conn()->insert_id;
};
$makeProduct = static function (string $name, string $code, ?int $orgId) use ($suffix): int {
    if ($orgId === null) {
        DB::query('INSERT INTO products (parts_name, parts_number, organization_id) VALUES (?,?,NULL)', [$name, $code . '-' . $suffix]);
    } else {
        DB::query('INSERT INTO products (parts_name, parts_number, organization_id) VALUES (?,?,?)', [$name, $code . '-' . $suffix, $orgId]);
    }
    return (int)DB::conn()->insert_id;
};
$productA = $makeProduct('MatIso A', 'MIA', $orgA);
$productB = $makeProduct('MatIso B', 'MIB', $orgB);
$productNull = $makeProduct('MatIso NULL', 'MIN', null);

$makeMaterial = static function (string $code) use ($insertFiltered, $suffix): int {
    return $insertFiltered('materials', [
        'material_number' => $code . '-' . $suffix,
        'material_code' => $code . '-' . $suffix,
        'material_name' => 'MatIso ' . $code,
        'unit' => 'kg',
        'reorder_point_qty' => 100,
        'is_active' => 1,
    ]);
};
$matAonly = $makeMaterial('MAONLY');
$matBonly = $makeMaterial('MBONLY');
$matShared = $makeMaterial('MSHARED');
$matNull = $makeMaterial('MNULL');
$matInactive = $makeMaterial('MINACT');
$matUnmapped = $makeMaterial('MUNMAP');

$makeMapping = static function (int $productId, int $materialId, float $qtyPerPart, float $scrap, int $active = 1, int $sequence = 1, int $primary = 1) use ($insertFiltered): int {
    return $insertFiltered('part_material_map', [
        'product_id' => $productId, 'material_id' => $materialId,
        'qty_per_part' => $qtyPerPart, 'usage_qty' => $qtyPerPart,
        'scrap_pct' => $scrap, 'is_active' => $active, 'is_primary' => $primary, 'sequence_no' => $sequence,
    ]);
};
$makeMapping($productA, $matAonly, 2, 10);
$makeMapping($productB, $matBonly, 3, 0);
$makeMapping($productA, $matShared, 1, 0);
$makeMapping($productB, $matShared, 1, 0);
$makeMapping($productNull, $matNull, 1, 0);
$makeMapping($productA, $matInactive, 5, 0, 0);
// Reorder semantics (Pass 344): reorder=0 with zero safety/minimum is
// unconfigured (never low-stock); reorder=0 with safety=50 falls back
// to the effective safety threshold and flags at zero on-hand.
$matZeroChain = $insertFiltered('materials', [
    'material_number' => 'MZERO-' . $suffix, 'material_code' => 'MZERO-' . $suffix,
    'material_name' => 'MatIso ZeroChain', 'unit' => 'kg',
    'reorder_point_qty' => 0, 'safety_stock_qty' => 0, 'minimum_stock_qty' => 0, 'is_active' => 1,
]);
$makeMapping($productA, $matZeroChain, 1, 0);
$matSafetyFallback = $insertFiltered('materials', [
    'material_number' => 'MSAFE-' . $suffix, 'material_code' => 'MSAFE-' . $suffix,
    'material_name' => 'MatIso SafetyFallback', 'unit' => 'kg',
    'reorder_point_qty' => 0, 'safety_stock_qty' => 50, 'minimum_stock_qty' => 0, 'is_active' => 1,
]);
$makeMapping($productA, $matSafetyFallback, 1, 0);
// Overlapping same-(product, material) mappings cannot be fixtured:
// schema enforces UNIQUE(product_id, material_id)
// (uniq_product_material_pair) — a duplicate insert fails with
// "Duplicate entry ... for key" (measured 2026-12-27). Requirements
// therefore cannot multiply via same-pair overlap; the corrected
// per-(plan, material) LIMIT 1 pick additionally returns at most one
// mapping row per pair by construction. Expectations below (220/600/
// 100/200/300) already prove per-material attribution across the two
// materials mapped to each product.

DB::query('INSERT INTO machines (machine_no, machine_name, organization_id, status, is_active) VALUES (?,?,?,?,1)', ['MATISO-M-' . $suffix, 'MatIso Machine', $orgA, 'Available']);
$machineId = (int)DB::conn()->insert_id;
$makePlan = static function (int $productId, ?int $orgId, float $qty) use ($insertFiltered, $machineId): int {
    return $insertFiltered('production_plans', [
        'plan_date' => date('Y-m-d', strtotime('+1 day')), 'machine_id' => $machineId, 'product_id' => $productId,
        'organization_id' => $orgId, 'planned_qty' => $qty, 'sequence_no' => 1,
        'status' => 'Planned', 'approval_status' => 'Approved', 'plan_type' => 'Manual',
        'coverage_pct' => 0, 'shortage_qty' => 0, 'auto_created' => 0,
    ]);
};
$makePlan($productA, $orgA, 100);
$makePlan($productB, $orgB, 200);
$makePlan($productNull, null, 50);

$runMaterials = static function (?int $userId): array {
    $spec = base64_encode((string)json_encode(['user_id' => $userId]));
    $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__) . ' materials ' . escapeshellarg($spec) . ' 2>&1';
    $out = (string)shell_exec($cmd);
    if (preg_match('/WORKER_MATERIALS (\{.*\})/s', $out, $mm)) {
        return ['data' => json_decode($mm[1], true) ?: [], 'out' => trim($out)];
    }
    return ['data' => [], 'out' => trim($out)];
};

$expectMaterials = static function (?int $userId, array $expectedIds, array $expectedProjected, string $label) use ($runMaterials, $check, $diag): void {
    $r = $runMaterials($userId);
    $diag($label . '_raw', $r['out']);
    $ids = $r['data']['ids'] ?? [];
    sort($expectedIds);
    $ok = $ids === $expectedIds;
    foreach ($expectedProjected as $matId => $expectedQty) {
        $actual = $r['data']['projected'][$matId] ?? null;
        $ok = $ok && $actual !== null && abs(((float)$actual) - $expectedQty) < 0.001;
    }
    $check($ok, $label . ' (expected ids ' . json_encode($expectedIds) . ')',
        'actual ids ' . json_encode($ids) . ' projected ' . json_encode($r['data']['projected'] ?? null) . ' kpi ' . json_encode($r['data']['kpi'] ?? null));
};

$expectMaterials($actorA, [$matAonly, $matShared, $matNull, $matInactive, $matUnmapped, $matSafetyFallback],
    [$matAonly => 220.0, $matShared => 100.0, $matNull => 50.0, $matSafetyFallback => 100.0], 'M-A orgA actor');
$expectMaterials($actorB, [$matBonly, $matShared, $matNull, $matInactive, $matUnmapped],
    [$matBonly => 600.0, $matShared => 200.0, $matNull => 50.0], 'M-B orgB actor');
$expectMaterials($actorAB, [$matAonly, $matBonly, $matShared, $matNull, $matInactive, $matUnmapped, $matSafetyFallback],
    [$matAonly => 220.0, $matBonly => 600.0, $matShared => 300.0, $matSafetyFallback => 100.0], 'M-AB multi-org actor');
$expectMaterials($actorNone, [$matNull, $matInactive, $matUnmapped],
    [$matNull => 50.0], 'M-N no-membership actor (legacy NULL + unowned only)');

$rNull = $runMaterials(null);
$diag('m_null_raw', $rNull['out']);
$check(($rNull['data']['ids'] ?? null) === [] && (int)($rNull['data']['kpi']['total_materials'] ?? -1) === 0,
    'M-NULL unresolved actor fails closed (no materials, zero KPI)');

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed > 0 ? 1 : 0);
