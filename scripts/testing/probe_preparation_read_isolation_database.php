<?php

declare(strict_types=1);

/**
 * Governed disposable-database qualification for Preparation/Dispatch
 * bundle read isolation (D2 preparation family; Planner assignment
 * dcc091e8):
 *
 *  P-L1 window header IDs admitted-existence only
 *  P-L2 mixed-bundle window aggregates ADMITTED-ONLY (Planner ruling;
 *       failure = preserved defect evidence, no in-round product fix)
 *  P-L3 destination/default selection: foreign-only headers excluded;
 *       mixed-header metadata OBSERVED (unresolved Owner policy)
 *  P-D1 exact-detail header: existing contract measured; shared
 *       metadata OBSERVED (unresolved Owner policy)
 *  P-D2 exact-detail lines/totals admitted-only
 *  P-R1 preparation ready rows inherit corrected Dispatch service
 *       organization+part scope (incl. out-of-part case)
 *  P-S1 window (membership-only) vs ready (part-scoped) difference
 *       characterized, not silently harmonized
 *
 * Worker mode: reflection-invoked OperatorSurfaceComposer private
 * builders with a seeded session (service-level evidence only — not
 * authenticated-route or browser acceptance). A FAIL is a measured
 * defect (evidence preserved, not fixture-tuned); OBSERVED lines
 * record as-found shared-header behavior without pass/fail.
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: preparation read isolation unavailable: {$e->getMessage()}\n";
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
        'Apps\\Shell\\Services\\' => '/apps/Shell/Services/',
        'Apps\\Shell\\Composers\\' => '/apps/Shell/Composers/',
        'Apps\\Manufacturing\\Services\\OperatorLayerAdapters\\' => '/apps/Manufacturing/Services/OperatorLayerAdapters/',
        'Apps\\Manufacturing\\Services\\' => '/apps/Manufacturing/Services/',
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

if (($argv[1] ?? '') === 'prepare') {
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

    $username = (string)($spec['username'] ?? 'operator');
    $ref = new \ReflectionClass(\Apps\Shell\Composers\OperatorSurfaceComposer::class);
    $makeComposer = static function (array $query) use ($ref, $username): object {
        $composer = $ref->newInstanceWithoutConstructor();
        $ref->getProperty('username')->setValue($composer, $username);
        $ref->getProperty('context')->setValue($composer, ['current_query' => $query, 'dashboard_type' => 'operator']);
        return $composer;
    };
    $invoke = static function (object $composer, string $method) use ($ref): array {
        $m = $ref->getMethod($method);
        $result = $m->invoke($composer);
        return is_array($result) ? $result : [];
    };

    $today = date('Y-m-d');
    $windowQuery = ['dispatch_date' => $today];
    if (!empty($spec['product_id'])) {
        $windowQuery['product_id'] = (int)$spec['product_id'];
    }
    $window = $invoke($makeComposer($windowQuery), 'buildDispatchFocusData');
    $windowRows = [];
    foreach ((array)($window['rows'] ?? []) as $row) {
        $windowRows[] = [
            'bundle_id' => (int)($row['bundle_id'] ?? 0),
            'qty' => (float)($row['dispatchable_qty'] ?? 0),
            'dispatch_date' => $row['dispatch_date'] ?? null,
            'part_name' => (string)($row['part_name'] ?? ''),
            'part_number' => (string)($row['part_number'] ?? ''),
            'dispatch_statuses' => (string)($row['dispatch_statuses'] ?? ''),
            'completion_statuses' => (string)($row['completion_statuses'] ?? ''),
            'destination' => (string)($row['destination'] ?? ''),
            'driver_name' => (string)($row['driver_name'] ?? ''),
        ];
    }

    $details = [];
    foreach ((array)($spec['bundle_ids'] ?? []) as $bundleId) {
        $detail = $invoke($makeComposer(['bundle_id' => (int)$bundleId]), 'buildDispatchDetailFocusData');
        $lines = [];
        foreach ((array)($detail['lines'] ?? []) as $line) {
            $lines[] = [
                'id' => (int)($line['id'] ?? 0),
                'product_id' => (int)($line['product_id'] ?? 0),
                'qty' => (float)($line['qty'] ?? 0),
            ];
        }
        $details[(int)$bundleId] = [
            'header' => $detail['header'] ?? null,
            'lines' => $lines,
            'admitted_total_qty' => (float)($detail['admitted_total_qty'] ?? 0),
        ];
    }

    $preparation = $invoke($makeComposer([]), 'buildPreparationFocusData');
    $readyRows = [];
    foreach ((array)($preparation['ready_rows'] ?? []) as $row) {
        $readyRows[] = [
            'destination' => (string)($row['destination'] ?? ''),
            'part_name' => (string)($row['part_name'] ?? ''),
            'ready_qty' => (float)($row['ready_qty'] ?? 0),
        ];
    }

    echo 'WORKER_PREP ' . json_encode([
        'window_rows' => $windowRows,
        'destinations' => array_values((array)($window['destinations'] ?? [])),
        'default_driver_name' => (string)($window['default_driver_name'] ?? ''),
        'details' => $details,
        'ready_rows' => $readyRows,
    ]) . "\n";
    exit(0);
}

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label, string $detail = '') use (&$passed, &$failed): void {
    echo ($condition ? 'PASS ' : 'FAIL ') . $label . ($detail !== '' ? ": {$detail}" : '') . "\n";
    $condition ? $passed++ : $failed++;
};
$observe = static function (string $label, string $detail = ''): void {
    echo 'OBSERVED ' . $label . ($detail !== '' ? ": {$detail}" : '') . "\n";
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
$productsFixture = APP_ROOT . '/storage/prepiso-products-' . bin2hex(random_bytes(6));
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
require_once APP_ROOT . '/apps/Manufacturing/Services/DispatchOpsService.php';
\Apps\Manufacturing\Services\DispatchOpsService::ensureSchema();

$suffix = bin2hex(random_bytes(4));
foreach (['A', 'B'] as $code) {
    DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', ['PREP-' . $code . '-' . $suffix, 'PrepIso org ' . $code]);
    ${'org' . $code} = (int)DB::conn()->insert_id;
}

$makeUser = static function (string $handle, array $orgIds) use ($suffix): int {
    DB::query(
        'INSERT INTO users (email, password_hash, username, role, authority_role, role_tier) VALUES (?,?,?,?,?,?)',
        [$handle . '-' . $suffix . '@example.test', 'not-used', $handle . $suffix, 'Dispatch Leader', 'app_user', 'editor']
    );
    $id = (int)DB::conn()->insert_id;
    foreach ($orgIds as $orgId) {
        DB::query('INSERT INTO org_user_memberships (user_id, organization_id, status, activated_at) VALUES (?,?,?,NOW())', [$id, $orgId, 'active']);
    }
    DB::query(
        "INSERT INTO user_dashboard_assignments (user_id, dashboard_type, authority_role, default_app, assigned_apps, permissions, operator_views, module_visibility, access_profiles) VALUES (?,?,?,?,?,?,?,?,?)",
        [$id, 'dispatch_leader', 'app_user', 'manufacturing', 'manufacturing', '', 'dispatch,preparation', 'dispatch,preparation', 'dispatch_operations']
    );
    return $id;
};
$actorA = $makeUser('prepa', [$orgA]);
$actorB = $makeUser('prepb', [$orgB]);
$actorAB = $makeUser('prepab', [$orgA, $orgB]);
$actorNone = $makeUser('prepnone', []);
$actorRestrictedAB = $makeUser('preprest', [$orgA, $orgB]);
$actorOutOfPart = $makeUser('prepout', [$orgA]);

$insertFiltered = static function (string $table, array $row): int {
    $cols = DB::fetchAll("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?", [$table]);
    $names = array_column($cols, 'COLUMN_NAME');
    $use = array_intersect_key($row, array_flip($names));
    $colNames = array_keys($use);
    $sql = 'INSERT INTO ' . $table . ' (' . implode(',', $colNames) . ') VALUES (' . implode(',', array_fill(0, count($colNames), '?')) . ')';
    DB::query($sql, array_values($use));
    return (int)DB::conn()->insert_id;
};

DB::query('INSERT INTO products (parts_name, parts_number, organization_id) VALUES (?,?,?)', ['PrepA-Prod', 'PPA-' . $suffix, $orgA]);
$productA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO products (parts_name, parts_number, organization_id) VALUES (?,?,?)', ['PrepB-Prod', 'PPB-' . $suffix, $orgB]);
$productB = (int)DB::conn()->insert_id;
DB::query('INSERT INTO products (parts_name, parts_number, organization_id) VALUES (?,?,NULL)', ['PrepNULL-Prod', 'PPN-' . $suffix]);
$productNull = (int)DB::conn()->insert_id;

$insertFiltered('user_operational_scopes', ['user_id' => $actorRestrictedAB, 'part_id' => $productA, 'is_active' => 1]);
$insertFiltered('user_operational_scopes', ['user_id' => $actorOutOfPart, 'part_id' => $productB, 'is_active' => 1]);

$makeOrder = static function (int $productId, float $qty, ?int $orgId) use ($insertFiltered): int {
    $row = [
        'order_date' => date('Y-m-d'), 'required_date' => date('Y-m-d', strtotime('+1 day')),
        'customer_name' => 'PrepIso', 'product_id' => $productId, 'qty' => $qty,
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

$today = date('Y-m-d');
$makeEntry = static function (int $productId, int $orderId, float $qty, string $destination, string $status = 'Ready', string $completion = 'draft') use ($insertFiltered, $today): int {
    return $insertFiltered('dispatch_entries', [
        'dispatch_date' => $today, 'daily_order_id' => $orderId, 'product_id' => $productId,
        'dispatchable_qty' => $qty, 'destination' => $destination, 'dispatch_status' => $status,
        'completion_status' => $completion,
    ]);
};
// Distinct foreign status tokens make status-aggregate leakage measurable.
$entryA = $makeEntry($productA, $orderA, 10, 'DEST-READY-A');
$entryB = $makeEntry($productB, $orderB, 20, 'DEST-READY-B', 'ForeignStatusB', 'completed');
$entryNull = $makeEntry($productNull, $orderNull, 60, 'DEST-READY-NULL');

$makeBundle = static function (string $token, string $updatedAt) use ($insertFiltered, $suffix, $today): int {
    return $insertFiltered('mfg_dispatch_bundle_headers', [
        'bundle_code' => 'BND-' . $token,
        'pallet_code' => 'PAL-' . $token . '-' . $suffix,
        'destination' => 'DEST-' . $token,
        'eta_load_at' => $today . ' 10:00:00',
        'driver_name' => 'DRV-' . $token,
        'truck_no' => 'TRK-' . $token,
        'carrier_name' => 'CAR-' . $token,
        'status' => 'loading',
        'notes' => 'NOTE-' . $token,
        'updated_at' => $updatedAt,
    ]);
};
$makeLine = static function (int $bundleId, int $productId, float $qty, ?int $entryId, ?string $date = null) use ($insertFiltered, $today): int {
    return $insertFiltered('mfg_dispatch_bundle_lines', [
        'bundle_id' => $bundleId, 'dispatch_entry_id' => $entryId,
        'daily_order_id' => null, 'product_id' => $productId,
        'dispatch_date' => $date ?? $today, 'qty' => $qty,
    ]);
};
// BA oldest, BMIX middle, BB newest (foreign-only latest for default test),
// BNULL oldest of all.
$bundleA = $makeBundle('AONLY', '2026-01-01 09:00:00');
$lineA1 = $makeLine($bundleA, $productA, 10, $entryA);
$lineA2 = $makeLine($bundleA, $productA, 2, null);
$bundleB = $makeBundle('BONLY-NEWEST', '2026-12-27 23:00:00');
$lineB1 = $makeLine($bundleB, $productB, 20, $entryB);
$bundleMix = $makeBundle('MIX', '2026-06-01 09:00:00');
$lineMixA = $makeLine($bundleMix, $productA, 7, $entryA);
$lineMixB = $makeLine($bundleMix, $productB, 70, $entryB);
$bundleNull = $makeBundle('NULL', '2025-01-01 09:00:00');
$lineNull = $makeLine($bundleNull, $productNull, 30, $entryNull);
// Boundary bundle (Planner assignment 07079c17 §2): admitted A line
// OUTSIDE the window (today-10), foreign B line INSIDE (today);
// eta NULL exercises ordering over a NULL admitted MIN(date).
$bundleEdge = $makeBundle('EDGE', '2026-03-01 09:00:00');
DB::query('UPDATE mfg_dispatch_bundle_headers SET eta_load_at = NULL WHERE id = ?', [$bundleEdge]);
$lineEdgeOutA = $makeLine($bundleEdge, $productA, 5, $entryA, date('Y-m-d', strtotime('-10 days')));
$lineEdgeInB = $makeLine($bundleEdge, $productB, 50, $entryB);
$allBundles = [$bundleA, $bundleB, $bundleMix, $bundleNull, $bundleEdge];

$runPrep = static function (?int $userId, string $username, int $productId = 0) use ($allBundles): array {
    $spec = base64_encode((string)json_encode([
        'user_id' => $userId,
        'username' => $username,
        'bundle_ids' => $allBundles,
        'product_id' => $productId,
    ]));
    $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__FILE__) . ' prepare ' . escapeshellarg($spec) . ' 2>&1';
    $out = (string)shell_exec($cmd);
    if (preg_match('/WORKER_PREP (\{.*\})/s', $out, $mm)) {
        return ['data' => json_decode($mm[1], true) ?: [], 'out' => trim($out)];
    }
    return ['data' => [], 'out' => trim($out)];
};
$windowIds = static function (array $data): array {
    $ids = array_map(static fn (array $r): int => (int)($r['bundle_id'] ?? 0), (array)($data['window_rows'] ?? []));
    sort($ids);
    return $ids;
};
$windowRow = static function (array $data, int $bundleId): ?array {
    foreach ((array)($data['window_rows'] ?? []) as $row) {
        if ((int)($row['bundle_id'] ?? 0) === $bundleId) {
            return $row;
        }
    }
    return null;
};
$expectWindow = static function (?int $userId, string $username, array $expectedIds, string $label) use ($runPrep, $check, $diag, $windowIds): array {
    $r = $runPrep($userId, $username);
    $diag($label . '_raw', $r['out']);
    $sorted = $expectedIds;
    sort($sorted);
    $check(
        $windowIds($r['data']) === $sorted,
        $label . ' (expected ' . json_encode($sorted) . ')',
        'actual ' . json_encode($windowIds($r['data']))
    );
    return $r['data'];
};

$dataA = $expectWindow($actorA, 'prepa' . $suffix, [$bundleA, $bundleMix, $bundleNull, $bundleEdge], 'P-L1-A window headers = A+MIX+NULL+EDGE');
$dataB = $expectWindow($actorB, 'prepb' . $suffix, [$bundleB, $bundleMix, $bundleNull, $bundleEdge], 'P-L1-B window headers = B+MIX+NULL+EDGE');
$dataAB = $expectWindow($actorAB, 'prepab' . $suffix, $allBundles, 'P-L1-AB window headers = all');
$expectWindow($actorNone, 'prepnone' . $suffix, [$bundleNull], 'P-L1-N no-membership window = NULL only');
$dataNull = $expectWindow(null, '', [], 'P-L1-NULL unresolved actor window empty');

// P-L2: admitted-only aggregates on the mixed bundle (Planner ruling).
$mixA = $windowRow($dataA, $bundleMix);
$check(
    is_array($mixA) && abs(((float)($mixA['qty'] ?? -1)) - 7.0) < 0.001
    && str_contains((string)($mixA['part_name'] ?? ''), 'PrepA-Prod')
    && !str_contains((string)($mixA['part_name'] ?? ''), 'PrepB-Prod'),
    'P-L2-A mixed window row admitted-only (qty 7, PrepA-Prod only)',
    json_encode($mixA)
);
$mixB = $windowRow($dataB, $bundleMix);
$check(
    is_array($mixB) && abs(((float)($mixB['qty'] ?? -1)) - 70.0) < 0.001
    && str_contains((string)($mixB['part_name'] ?? ''), 'PrepB-Prod')
    && !str_contains((string)($mixB['part_name'] ?? ''), 'PrepA-Prod'),
    'P-L2-B mixed window row admitted-only (qty 70, PrepB-Prod only)',
    json_encode($mixB)
);
$mixAB = $windowRow($dataAB, $bundleMix);
$check(
    is_array($mixAB) && abs(((float)($mixAB['qty'] ?? -1)) - 77.0) < 0.001
    && str_contains((string)($mixAB['part_name'] ?? ''), 'PrepA-Prod')
    && str_contains((string)($mixAB['part_name'] ?? ''), 'PrepB-Prod'),
    'P-L2-AB mixed window row qty 77 both admitted parts',
    json_encode($mixAB)
);
$check(
    is_array($mixA) && str_contains((string)($mixA['dispatch_statuses'] ?? ''), 'Ready')
    && !str_contains((string)($mixA['dispatch_statuses'] ?? ''), 'ForeignStatusB')
    && str_contains((string)($mixA['completion_statuses'] ?? ''), 'draft')
    && !str_contains((string)($mixA['completion_statuses'] ?? ''), 'completed'),
    'P-L2-S-A status aggregates exclude foreign entry statuses',
    json_encode($mixA)
);
$check(
    is_array($mixB) && str_contains((string)($mixB['dispatch_statuses'] ?? ''), 'ForeignStatusB')
    && !str_contains((string)($mixB['dispatch_statuses'] ?? ''), 'Ready'),
    'P-L2-S-B status aggregates include only admitted entry status',
    json_encode($mixB)
);

$rowA = $windowRow($dataA, $bundleA);
$check(
    is_array($rowA) && abs(((float)($rowA['qty'] ?? -1)) - 12.0) < 0.001,
    'P-L2-A2 A-only window row qty 12 (both admitted lines)',
    json_encode($rowA)
);

// P-L3: foreign-only header (newest) must not leak into destinations/defaults.
$check(
    !in_array('DEST-BONLY-NEWEST', (array)($dataA['destinations'] ?? []), true)
    && ($dataA['default_driver_name'] ?? '') !== 'DRV-BONLY-NEWEST',
    'P-L3-A foreign-only newest header excluded from destinations/defaults',
    json_encode(['destinations' => $dataA['destinations'] ?? null, 'default_driver' => $dataA['default_driver_name'] ?? null])
);
$defaultA = (string)($dataA['default_driver_name'] ?? '');
$observe(
    'P-L3-A default driver (mixed-header metadata, policy unresolved)',
    $defaultA === 'DRV-MIX' ? 'default derived from MIX header (newer than AONLY)' : 'default=' . $defaultA
);
$observe('P-L3-A destinations (mixed metadata as-found)', json_encode($dataA['destinations'] ?? null));
$check(
    ($dataB['default_driver_name'] ?? '') === 'DRV-BONLY-NEWEST',
    'P-L3-B own newest admitted header supplies default',
    (string)($dataB['default_driver_name'] ?? '')
);

// P-D1/P-D2: exact detail per bundle for actor A.
$detailMixA = $dataA['details'][$bundleMix] ?? [];
$headerMixA = is_array($detailMixA['header'] ?? null) ? $detailMixA['header'] : null;
$observe('P-D1-A mixed detail header fields visible (policy unresolved)', json_encode($headerMixA));
$check(is_array($headerMixA), 'P-D1-A mixed header present for single-line admission (existing contract)');
$detailLinesA = array_map(static fn (array $l): int => (int)($l['id'] ?? 0), (array)($detailMixA['lines'] ?? []));
sort($detailLinesA);
$check(
    $detailLinesA === [$lineMixA] && abs(((float)($detailMixA['admitted_total_qty'] ?? -1)) - 7.0) < 0.001,
    'P-D2-A mixed detail lines admitted-only + total 7',
    json_encode(['lines' => $detailMixA['lines'] ?? null, 'total' => $detailMixA['admitted_total_qty'] ?? null])
);
$check(
    ($dataA['details'][$bundleB]['header'] ?? null) === null,
    'P-D1-A2 foreign-only bundle detail header denied'
);
$detailBA = $dataA['details'][$bundleA] ?? [];
// Window/detail consistency for identical populations (all fixture lines
// are dated today, inside the window): window qty == detail total.
$check(
    is_array($mixA) && is_array($rowA)
    && abs(((float)($mixA['qty'] ?? -1)) - ((float)($detailMixA['admitted_total_qty'] ?? -2))) < 0.001
    && abs(((float)($rowA['qty'] ?? -1)) - ((float)($detailBA['admitted_total_qty'] ?? -2))) < 0.001,
    'P-L2-CONS window quantities equal detail admitted totals (same line populations)'
);
$check(
    abs(((float)($detailBA['admitted_total_qty'] ?? -1)) - 12.0) < 0.001,
    'P-D2-A2 A-only detail admitted total 12',
    json_encode($detailBA['admitted_total_qty'] ?? null)
);

// P-R1: preparation ready rows inherit corrected Dispatch service.
$readyDestA = array_map(static fn (array $r): string => (string)($r['destination'] ?? ''), (array)($dataA['ready_rows'] ?? []));
sort($readyDestA);
$check(
    $readyDestA === ['DEST-READY-A', 'DEST-READY-NULL'],
    'P-R1-A ready rows = A+NULL entries only',
    json_encode($readyDestA)
);
$dataRestricted = $expectWindow(
    $actorRestrictedAB,
    'preprest' . $suffix,
    $allBundles,
    'P-S1 window is membership-only (AB+part-A actor sees all headers)'
);
$readyDestRestricted = array_map(static fn (array $r): string => (string)($r['destination'] ?? ''), (array)($dataRestricted['ready_rows'] ?? []));
sort($readyDestRestricted);
$check(
    $readyDestRestricted === ['DEST-READY-A'],
    'P-R1-R ready rows part-scoped (org AB + part A)',
    json_encode($readyDestRestricted)
);
$dataOut = $expectWindow(
    $actorOutOfPart,
    'prepout' . $suffix,
    [$bundleA, $bundleMix, $bundleNull, $bundleEdge],
    'P-S2 window membership-only for out-of-part actor (orgA set)'
);
$readyDestOut = array_map(static fn (array $r): string => (string)($r['destination'] ?? ''), (array)($dataOut['ready_rows'] ?? []));
$check(
    $readyDestOut === [],
    'P-R1-O ready rows empty for orgA + foreign-part scope (conjunctive)',
    json_encode($readyDestOut)
);
$observe(
    'P-S scope difference recorded',
    'window/detail admission is membership-only; inherited ready-work is organization AND part scoped'
);

$check(
    ($dataNull['details'][$bundleA]['header'] ?? null) === null
    && ($dataNull['ready_rows'] ?? null) === []
    && ($dataNull['destinations'] ?? null) === [],
    'P-NULL unresolved actor: detail denied, ready rows and destinations empty'
);

// Boundary checks (Planner assignment 07079c17 §2): admitted line
// outside window, foreign-only lines inside; eta NULL ordering.
$edgeA = $windowRow($dataA, $bundleEdge);
$check(is_array($edgeA), 'P-B1-A edge header visible via admitted line outside window (EXISTS contract)', json_encode($edgeA));
$check(
    is_array($edgeA) && abs(((float)($edgeA['qty'] ?? -1)) - 0.0) < 0.001,
    'P-B2-A edge admitted in-window qty zero',
    json_encode($edgeA)
);
$check(
    is_array($edgeA) && ($edgeA['part_name'] ?? 'x') === '' && ($edgeA['part_number'] ?? 'x') === ''
    && ($edgeA['dispatch_statuses'] ?? 'x') === '' && ($edgeA['completion_statuses'] ?? 'x') === '',
    'P-B3-A edge foreign part/status aggregates absent (empty)',
    json_encode($edgeA)
);
$check(
    is_array($edgeA) && array_key_exists('dispatch_date', $edgeA) && $edgeA['dispatch_date'] === null,
    'P-B4-A edge aggregate dispatch_date NULL (no foreign date exposed; view casts null to empty string)',
    json_encode($edgeA['dispatch_date'] ?? 'missing-key')
);
$orderIdsA = array_map(static fn (array $r): int => (int)($r['bundle_id'] ?? 0), (array)($dataA['window_rows'] ?? []));
$check(
    $orderIdsA === [$bundleEdge, $bundleA, $bundleMix, $bundleNull],
    'P-B5-A deterministic ordering (NULL eta/min-date key first, then eta+destination+id)',
    json_encode($orderIdsA)
);
$edgeB = $windowRow($dataB, $bundleEdge);
$check(
    is_array($edgeB) && abs(((float)($edgeB['qty'] ?? -1)) - 50.0) < 0.001
    && ($edgeB['dispatch_date'] ?? null) === $today,
    'P-B1-B edge row for B aggregates admitted in-window line only (qty 50, today)',
    json_encode($edgeB)
);

// Product-filter branch: optional placeholder binding position.
$rProdA = $runPrep($actorA, 'prepa' . $suffix, $productA);
$diag('p_prod_a_raw', $rProdA['out']);
$prodAIds = $windowIds($rProdA['data']);
$check(
    $prodAIds === [$bundleA, $bundleMix],
    'P-B6-A product=PA window ids + binding order',
    json_encode($prodAIds)
);
$prodMixA = $windowRow($rProdA['data'], $bundleMix);
$check(
    is_array($prodMixA) && abs(((float)($prodMixA['qty'] ?? -1)) - 7.0) < 0.001,
    'P-B6-A2 product=PA mixed qty 7',
    json_encode($prodMixA)
);
$rProdB = $runPrep($actorA, 'prepa' . $suffix, $productB);
$diag('p_prod_b_raw', $rProdB['out']);
$prodBIds = $windowIds($rProdB['data']);
sort($prodBIds);
$check(
    $prodBIds === [$bundleMix, $bundleEdge],
    'P-B7-A product=PB window ids (foreign lines in scope, headers via EXISTS)',
    json_encode($prodBIds)
);
$prodMixB = $windowRow($rProdB['data'], $bundleMix);
$prodEdgeB = $windowRow($rProdB['data'], $bundleEdge);
$check(
    is_array($prodMixB) && abs(((float)($prodMixB['qty'] ?? -1)) - 0.0) < 0.001
    && ($prodMixB['part_name'] ?? 'x') === ''
    && is_array($prodEdgeB) && abs(((float)($prodEdgeB['qty'] ?? -1)) - 0.0) < 0.001,
    'P-B7-A2 product=PB aggregates still admitted-only zero (binding intact)',
    json_encode([$prodMixB, $prodEdgeB])
);

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed > 0 ? 1 : 0);
