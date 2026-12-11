<?php
declare(strict_types=1);

/**
 * OH-AUTO4-PROC-006 disposable migration and tenant projection probe.
 *
 * The governed runner supplies an isolated source root and database. This
 * probe creates only disposable prerequisite/fixture rows in the pre-migration
 * legacy shape, applies the real Procurement migrations through
 * AppMigrationService, verifies the request/purchase-order organization
 * ownership schema, verifies the owned request/purchase-order projections,
 * proves the compatibility ensureSchema() path converges with migration-owned
 * schema, and removes only the fixture tables/rows it created.
 */
// The staged source root intentionally excludes the repository's test harness.
// The governed runner passes the original repository path for these guards.
$env = static function (string $key): string {
    $value = getenv($key);
    return $value === false ? '' : trim((string)$value);
};
$repo = $env('OH_PROC_REPO');
$appRoot = $env('OH_PROC_APP_ROOT');
require_once $repo . '/scripts/testing/DisposableDbTestConfigurationGuard.php';
$configuration = DisposableDbTestConfigurationGuard::authorize([
    'repo' => $repo, 'app_root' => $appRoot, 'resource_root' => $env('OH_PROC_DB_RESOURCE_ROOT'),
    'host' => '127.0.0.1', 'port' => $env('OH_PROC_DB_PORT'), 'name' => $env('OH_PROC_DB_NAME'), 'user' => $env('OH_PROC_DB_USER'),
]);
require_once $repo . '/scripts/testing/DisposableDbExecutionAuthorizer.php';
$authorization = DisposableDbExecutionAuthorizer::authorize((int)$env('OH_PROC_DB_PID'), $env('OH_PROC_DB_SOCKET'), $env('OH_PROC_DB_DATADIR'), $env('OH_PROC_DB_RESOURCE_ROOT'), (int)$env('OH_PROC_DB_PORT'));
if (!$authorization['authorized']) {
    fwrite(STDERR, "Disposable database authorization failed.\n");
    exit(2);
}
DisposableDbTestConfigurationGuard::assertUnchanged($configuration);
define('APP_ROOT', $appRoot);
require_once APP_ROOT . '/vendor/autoload.php';
require_once APP_ROOT . '/apps/Procurement/Services/ProcurementOverviewService.php';
require_once APP_ROOT . '/apps/Procurement/Services/ProcurementOrganizationScope.php';

use App\Core\DB;
use App\Services\AppMigrationService;
use Apps\Procurement\Services\ProcurementOrganizationScope;
use Apps\Procurement\Services\ProcurementOverviewService;

$passed = 0;
$failed = 0;
$check = static function (bool $ok, string $label) use (&$passed, &$failed): void {
    echo ($ok ? "PASS " : "FAIL ") . $label . "\n";
    $ok ? $passed++ : $failed++;
};

$requestMigration = '20261031_000001_add_request_organization_ownership.sql';
$orderMigration = '20261031_000002_add_purchase_order_organization_ownership.sql';
$migrationDir = APP_ROOT . '/apps/Procurement/migrations';
$createdTables = [];
$createdRows = [];

try {
    $tableExists = static function (string $table): bool {
        $row = DB::fetchOne(
            'SELECT COUNT(*) AS c FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=?',
            [$table]
        );
        return (int)($row['c'] ?? 0) > 0;
    };
    $createFixtureTable = static function (string $table, string $sql) use ($tableExists, &$createdTables): void {
        if ($tableExists($table)) {
            return;
        }
        DB::query($sql);
        $createdTables[$table] = true;
    };
    $rowExists = static function (string $table, string $where, array $params) : bool {
        $row = DB::fetchOne('SELECT COUNT(*) AS c FROM ' . $table . ' WHERE ' . $where, $params);
        return (int)($row['c'] ?? 0) > 0;
    };

    $migrations = new AppMigrationService();
    $migrations->ensureCoreTables();
    $createFixtureTable('installed_plugins', "CREATE TABLE installed_plugins (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL UNIQUE, version VARCHAR(20) NOT NULL, type VARCHAR(30) NOT NULL DEFAULT 'business', status VARCHAR(20) NOT NULL DEFAULT 'inactive', requires_json JSON NULL, installed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $createFixtureTable('users', "CREATE TABLE users (id INT AUTO_INCREMENT PRIMARY KEY, email VARCHAR(190) NOT NULL UNIQUE, display_name VARCHAR(190) NULL, username VARCHAR(120) NULL, password_hash VARCHAR(255) NOT NULL, role VARCHAR(50) NOT NULL DEFAULT 'User', role_tier VARCHAR(40) NULL, authority_role VARCHAR(40) NULL, account_type VARCHAR(40) NULL, account_status VARCHAR(20) NOT NULL DEFAULT 'active', verification_status VARCHAR(30) NOT NULL DEFAULT 'ready', security_status VARCHAR(30) NOT NULL DEFAULT 'standard', twofa_enabled TINYINT(1) NOT NULL DEFAULT 0, auth_session_version INT NOT NULL DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $passwordHash = password_hash('Proc006-pass!', PASSWORD_DEFAULT);
    DB::query("INSERT INTO users (id,email,display_name,username,password_hash,role,role_tier,authority_role,account_type) VALUES (1,'admin-proc006@example.test','Disposable Admin','admin-proc006',?,'PLATFORM ADMIN','admin','platform_admin','platform_admin'),(7,'alice-proc006@example.test','Alice Procurement','alice-proc006',?,'User','operator','app_user','app_user'),(8,'bob-proc006@example.test','Bob Procurement','bob-proc006',?,'User','operator','app_user','app_user')", [$passwordHash, $passwordHash, $passwordHash]);
    $createFixtureTable('user_dashboard_assignments', "CREATE TABLE user_dashboard_assignments (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL UNIQUE, dashboard_type VARCHAR(40) NOT NULL, default_app VARCHAR(80) NULL, default_landing_page VARCHAR(190) NULL, assigned_apps TEXT NULL, access_profiles TEXT NULL, permissions TEXT NULL, dashboard_mode VARCHAR(40) NULL, default_app_mode VARCHAR(40) NULL, landing_mode VARCHAR(40) NULL, access_profiles_mode VARCHAR(40) NULL, module_visibility_mode VARCHAR(40) NULL, account_class VARCHAR(80) NULL, updated_by VARCHAR(190) NULL, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $createFixtureTable('menus', "CREATE TABLE menus (id INT AUTO_INCREMENT PRIMARY KEY, menu_key VARCHAR(190) NOT NULL UNIQUE, label VARCHAR(190) NOT NULL, url VARCHAR(255) NULL, parent_key VARCHAR(190) NULL, display_order INT NOT NULL DEFAULT 100, perm_key VARCHAR(190) NULL, source_app_key VARCHAR(120) NULL, source_type VARCHAR(40) NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    DB::query("INSERT INTO user_dashboard_assignments (user_id,dashboard_type,default_app,default_landing_page,assigned_apps,permissions,account_class) VALUES (7,'worker','procurement','/u/alice-proc006/procurement','procurement','procurement.view','app_user'),(8,'worker','procurement','/u/bob-proc006/procurement','procurement','procurement.view','app_user')");
    require_once APP_ROOT . '/app/Core/Application.php';
    $disposableApplication = new \App\Core\Application();
    $disposableApplication->plugins->install('Base');
    $disposableApplication->plugins->enable('Base');
    $createdRows['installed_plugins'] = true;
    $createFixtureTable('org_companies', "CREATE TABLE org_companies (id INT AUTO_INCREMENT PRIMARY KEY, company_code VARCHAR(40) NOT NULL, company_name VARCHAR(190) NOT NULL, is_active TINYINT(1) NOT NULL DEFAULT 1) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $createFixtureTable('org_user_memberships', "CREATE TABLE org_user_memberships (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, organization_id INT NOT NULL, status ENUM('active','inactive','revoked') NOT NULL DEFAULT 'inactive', valid_from DATETIME NULL, valid_until DATETIME NULL, activated_at DATETIME NULL, revoked_at DATETIME NULL, revocation_reason VARCHAR(255) NULL, KEY idx_org_user_membership_user (user_id,status), KEY idx_org_user_membership_organization (organization_id,status)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    DB::query("INSERT INTO org_companies (id,company_code,company_name,is_active) VALUES (11,'PROC006-A','Procurement Tenant A',1),(12,'PROC006-B','Procurement Tenant B',1)");
    DB::query("INSERT INTO org_user_memberships (user_id,organization_id,status,activated_at) VALUES (7,11,'active',NOW()),(8,12,'active',NOW())");

    // Legacy pre-migration Procurement shape: no organization ownership.
    $createFixtureTable('procurement_suppliers', "CREATE TABLE procurement_suppliers (id BIGINT AUTO_INCREMENT PRIMARY KEY, supplier_code VARCHAR(40) NULL, supplier_name VARCHAR(190) NOT NULL, contact_name VARCHAR(190) NULL, email VARCHAR(190) NULL, phone VARCHAR(80) NULL, supplier_status VARCHAR(30) NOT NULL DEFAULT 'active', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, KEY idx_proc_supplier_status (supplier_status)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $createFixtureTable('procurement_requests', "CREATE TABLE procurement_requests (id BIGINT AUTO_INCREMENT PRIMARY KEY, request_ref VARCHAR(60) NOT NULL, product_id INT NULL, requested_qty DECIMAL(14,2) NOT NULL DEFAULT 0, needed_date DATE NULL, source_app VARCHAR(80) NULL, source_ref_type VARCHAR(80) NULL, source_ref_id VARCHAR(80) NULL, request_status VARCHAR(30) NOT NULL DEFAULT 'draft', note TEXT NULL, created_by VARCHAR(190) NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, UNIQUE KEY uniq_proc_request_ref (request_ref), KEY idx_proc_request_status (request_status)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $createFixtureTable('procurement_purchase_orders', "CREATE TABLE procurement_purchase_orders (id BIGINT AUTO_INCREMENT PRIMARY KEY, po_ref VARCHAR(60) NOT NULL, supplier_id BIGINT NULL, request_id BIGINT NULL, po_status VARCHAR(30) NOT NULL DEFAULT 'draft', order_date DATE NULL, expected_date DATE NULL, created_by VARCHAR(190) NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, UNIQUE KEY uniq_proc_po_ref (po_ref), KEY idx_proc_po_status (po_status), KEY idx_proc_po_supplier (supplier_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $createFixtureTable('procurement_purchase_order_lines', "CREATE TABLE procurement_purchase_order_lines (id BIGINT AUTO_INCREMENT PRIMARY KEY, po_id BIGINT NOT NULL, product_id INT NULL, line_description VARCHAR(255) NULL, ordered_qty DECIMAL(14,2) NOT NULL DEFAULT 0, unit_price DECIMAL(14,2) NOT NULL DEFAULT 0, line_status VARCHAR(30) NOT NULL DEFAULT 'open', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, KEY idx_proc_po_line_po (po_id), KEY idx_proc_po_line_status (line_status)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $createFixtureTable('procurement_receipts', "CREATE TABLE procurement_receipts (id BIGINT AUTO_INCREMENT PRIMARY KEY, receipt_ref VARCHAR(60) NOT NULL, po_id BIGINT NULL, po_line_id BIGINT NULL, received_qty DECIMAL(14,2) NOT NULL DEFAULT 0, receipt_date DATE NULL, receipt_status VARCHAR(30) NOT NULL DEFAULT 'received', note TEXT NULL, created_by VARCHAR(190) NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, UNIQUE KEY uniq_proc_receipt_ref (receipt_ref), KEY idx_proc_receipt_status (receipt_status), KEY idx_proc_receipt_po (po_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    if (!$rowExists('core_apps', 'app_key=?', ['procurement'])) {
        DB::query("INSERT INTO core_apps (app_key,app_name,version,app_type,status,install_path,manifest_json) VALUES ('procurement','Procurement','0.1.0','business','enabled','apps/Procurement','{}')");
        $createdRows['core_apps'] = true;
    }
    DB::query("INSERT INTO procurement_requests (request_ref,requested_qty,request_status,created_by) VALUES ('PROC006-LEGACY',1.00,'approved',NULL),('PROC006-ALICE',2.00,'approved','alice-proc006@example.test'),('PROC006-BOB',3.00,'approved','bob-proc006@example.test')");

    $preMigrationOrders = DB::fetchOne("SELECT COUNT(*) AS c FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='procurement_purchase_orders' AND column_name='organization_id'");
    $preMigrationRequests = DB::fetchOne("SELECT COUNT(*) AS c FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='procurement_requests' AND column_name='organization_id'");
    $check((int)($preMigrationOrders['c'] ?? 0) === 0, 'legacy purchase orders start without organization_id');
    $check((int)($preMigrationRequests['c'] ?? 0) === 0, 'legacy requests start without organization_id');

    $requestSql = (string)file_get_contents($migrationDir . '/' . $requestMigration);
    $orderSql = (string)file_get_contents($migrationDir . '/' . $orderMigration);
    $check(str_contains($requestSql, 'organization_id INT NULL'), 'request migration is nullable for legacy rows');
    $check(!preg_match('/\bUPDATE\s+procurement_requests\b/i', $requestSql), 'request migration contains no ownership backfill');
    $check(str_contains($orderSql, 'organization_id INT NULL'), 'purchase-order migration is nullable for legacy rows');
    $check(!preg_match('/\bUPDATE\s+procurement_purchase_orders\b/i', $orderSql), 'purchase-order migration contains no ownership backfill');

    $applied = $migrations->runMigrations('procurement', '0.1.0', $migrationDir);
    $check(in_array($requestMigration, $applied, true), 'real AppMigrationService applied request ownership migration (' . implode(',', $applied) . ')');
    $check(in_array($orderMigration, $applied, true), 'real AppMigrationService applied purchase-order ownership migration (' . implode(',', $applied) . ')');
    $again = $migrations->runMigrations('procurement', '0.1.0', $migrationDir);
    $check($again === [], 'migration re-run is idempotent');

    $column = static function (string $table, string $name) : int {
        $row = DB::fetchOne("SELECT COUNT(*) AS c FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name=? AND column_name=?", [$table, $name]);
        return (int)($row['c'] ?? 0);
    };
    $index = static function (string $table, string $name) : int {
        $row = DB::fetchOne("SELECT COUNT(*) AS c FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name=? AND index_name=?", [$table, $name]);
        return (int)($row['c'] ?? 0);
    };
    $foreignKey = static function (string $table, string $name) : int {
        $row = DB::fetchOne("SELECT COUNT(*) AS c FROM information_schema.table_constraints WHERE table_schema=DATABASE() AND table_name=? AND constraint_name=? AND constraint_type='FOREIGN KEY'", [$table, $name]);
        return (int)($row['c'] ?? 0);
    };

    $check($column('procurement_requests', 'organization_id') === 1, 'request organization_id column exists');
    $check($index('procurement_requests', 'idx_procurement_requests_organization') > 0, 'request organization index exists');
    $check($index('procurement_requests', 'uq_procurement_request_organization') > 0, 'request (id, organization_id) unique key exists');
    $check($foreignKey('procurement_requests', 'fk_procurement_requests_organization') === 1, 'request organization foreign key exists');
    $check($column('procurement_purchase_orders', 'organization_id') === 1, 'purchase-order organization_id column exists');
    $check($index('procurement_purchase_orders', 'idx_procurement_purchase_orders_organization') > 0, 'purchase-order organization index exists');
    $check($foreignKey('procurement_purchase_orders', 'fk_procurement_purchase_orders_organization') === 1, 'purchase-order organization foreign key exists');
    $check($foreignKey('procurement_purchase_orders', 'fk_procurement_purchase_orders_request_organization') === 1, 'purchase-order request/organization composite foreign key exists');
    $requestLedger = DB::fetchOne("SELECT status,checksum FROM core_app_migrations WHERE app_key='procurement' AND migration_name=?", [$requestMigration]);
    $orderLedger = DB::fetchOne("SELECT status,checksum FROM core_app_migrations WHERE app_key='procurement' AND migration_name=?", [$orderMigration]);
    $check(($requestLedger['status'] ?? '') === 'applied' && hash_equals(hash('sha256', $requestSql), (string)($requestLedger['checksum'] ?? '')), 'request migration ledger records exact applied checksum');
    $check(($orderLedger['status'] ?? '') === 'applied' && hash_equals(hash('sha256', $orderSql), (string)($orderLedger['checksum'] ?? '')), 'purchase-order migration ledger records exact applied checksum');

    DB::query("UPDATE procurement_requests SET organization_id=11 WHERE request_ref='PROC006-ALICE'");
    DB::query("UPDATE procurement_requests SET organization_id=12 WHERE request_ref='PROC006-BOB'");
    $aliceRequestId = (int)(DB::fetchOne("SELECT id FROM procurement_requests WHERE request_ref='PROC006-ALICE'")['id'] ?? 0);
    $bobRequestId = (int)(DB::fetchOne("SELECT id FROM procurement_requests WHERE request_ref='PROC006-BOB'")['id'] ?? 0);
    $legacyRequestId = (int)(DB::fetchOne("SELECT id FROM procurement_requests WHERE request_ref='PROC006-LEGACY'")['id'] ?? 0);

    DB::query("INSERT INTO procurement_purchase_orders (organization_id,po_ref,request_id,po_status,order_date,created_by) VALUES (11,'PROC006-ALICE-PO',?,'issued','2026-12-01','alice-proc006@example.test')", [$aliceRequestId]);
    DB::query("INSERT INTO procurement_purchase_orders (organization_id,po_ref,request_id,po_status,order_date,created_by) VALUES (12,'PROC006-BOB-PO',?,'issued','2026-12-02','bob-proc006@example.test')", [$bobRequestId]);
    DB::query("INSERT INTO procurement_purchase_orders (organization_id,po_ref,request_id,po_status,order_date,created_by) VALUES (NULL,'PROC006-LEGACY-PO',NULL,'issued','2026-12-03','alice-proc006@example.test')");

    // The composite foreign key must reject a purchase order whose organization
    // does not match the request's organization.
    $forgeryRejected = false;
    try {
        DB::query("INSERT INTO procurement_purchase_orders (organization_id,po_ref,request_id,po_status,created_by) VALUES (12,'PROC006-FORGED',?,'draft','alice-proc006@example.test')", [$aliceRequestId]);
    } catch (\Throwable $e) {
        $forgeryRejected = true;
    }
    $check($forgeryRejected, 'cross-tenant purchase-order forgery is rejected by the composite foreign key');

    ProcurementOverviewService::ensureSchema();

    $alice = ProcurementOverviewService::ownedOperatorRequests('alice-proc006@example.test', 40, [], 11);
    $bob = ProcurementOverviewService::ownedOperatorRequests('bob-proc006@example.test', 40, [], 12);
    $aliceRefs = array_values(array_map(static fn(array $row): string => (string)$row['request_ref'], $alice['rows']));
    $bobRefs = array_values(array_map(static fn(array $row): string => (string)$row['request_ref'], $bob['rows']));
    $check($aliceRefs === ['PROC006-ALICE'], 'same-tenant Alice request projection is isolated');
    $check($bobRefs === ['PROC006-BOB'], 'same-tenant Bob request projection is isolated');
    $cross = ProcurementOverviewService::ownedOperatorRequests('alice-proc006@example.test', 40, [], 12);
    $check($cross['rows'] === [], 'cross-tenant request projection is empty');
    $legacy = ProcurementOverviewService::ownedOperatorRequests('alice-proc006@example.test', 40, [], null);
    $check($legacy['available'] === false && $legacy['rows'] === [], 'missing organization context fails closed');

    $aliceOrders = ProcurementOverviewService::ownedPurchaseOrders('alice-proc006@example.test', 11);
    $aliceOrderRefs = array_values(array_map(static fn(array $row): string => (string)$row['po_ref'], $aliceOrders));
    $bobOrders = ProcurementOverviewService::ownedPurchaseOrders('bob-proc006@example.test', 12);
    $bobOrderRefs = array_values(array_map(static fn(array $row): string => (string)$row['po_ref'], $bobOrders));
    $check($aliceOrderRefs === ['PROC006-ALICE-PO'], 'same-tenant Alice purchase-order projection is isolated');
    $check($bobOrderRefs === ['PROC006-BOB-PO'], 'same-tenant Bob purchase-order projection is isolated');
    $check(ProcurementOverviewService::ownedPurchaseOrders('alice-proc006@example.test', 12) === [], 'cross-tenant purchase-order projection is empty');
    $check(ProcurementOverviewService::ownedPurchaseOrders('alice-proc006@example.test', 0) === [], 'missing organization fails the purchase-order projection closed');
    $check(ProcurementOverviewService::ownedPurchaseOrders('', 11) === [], 'missing authenticated identity fails the purchase-order projection closed');
    $check(!in_array('PROC006-LEGACY-PO', $aliceOrderRefs, true), 'NULL-owned legacy purchase orders are excluded from the projection');

    $scope = ProcurementOrganizationScope::resolve(11, static fn(): array => ['id' => 7]);
    $check(($scope['allowed'] ?? false) === true, 'authenticated active membership resolves');
    $revoked = ProcurementOrganizationScope::resolve(11, static fn(): array => ['id' => 8]);
    $check(($revoked['allowed'] ?? true) === false, 'non-member organization is denied');

    // Authenticated loopback acceptance over the real login and operator route.
    // The governed runner stages application source only, so seed the minimal
    // runtime web root from the original repository into the disposable source
    // root. Only the disposable copy is written and it is removed afterwards.
    $seedTree = static function (string $source, string $target) use (&$seedTree): void {
        if (!is_dir($target) && !mkdir($target, 0700, true) && !is_dir($target)) {
            throw new \RuntimeException('seeded runtime directory could not be created');
        }
        foreach (scandir($source) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $from = $source . '/' . $entry;
            $to = $target . '/' . $entry;
            if (is_link($from)) {
                continue;
            }
            if (is_dir($from)) {
                $seedTree($from, $to);
                continue;
            }
            if (is_file($from)) {
                copy($from, $to);
            }
        }
    };
    $removeTree = static function (string $path) use (&$removeTree): void {
        if (!is_dir($path)) {
            return;
        }
        foreach (scandir($path) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $child = $path . '/' . $entry;
            if (is_dir($child) && !is_link($child)) {
                $removeTree($child);
                continue;
            }
            @unlink($child);
        }
        @rmdir($path);
    };
    $seededRoots = [];
    foreach (['public', 'resources', 'scripts/assets'] as $relative) {
        $source = $repo . '/' . $relative;
        if (!is_dir($source) || is_dir(APP_ROOT . '/' . $relative)) {
            continue;
        }
        $seedTree($source, APP_ROOT . '/' . $relative);
        $seededRoots[] = APP_ROOT . '/' . $relative;
    }
    $httpPort = random_int(20000, 60000);
    $serverLog = $env('OH_PROC_DB_RESOURCE_ROOT') . '/proc006-http.log';
    $server = proc_open([PHP_BINARY, '-S', '127.0.0.1:' . $httpPort, '-t', APP_ROOT . '/public', APP_ROOT . '/public/index.php'], [1 => ['file', $serverLog, 'ab'], 2 => ['file', $serverLog, 'ab']], $pipes);
    if (is_resource($server)) {
        usleep(1500000);
        $cookie = $env('OH_PROC_DB_RESOURCE_ROOT') . '/proc006-cookie.txt';
        $curl = static function (array $args): string {
            $command = array_merge(['curl', '-sS', '-i'], $args);
            $escaped = implode(' ', array_map('escapeshellarg', $command));
            $output = shell_exec($escaped);
            return is_string($output) ? $output : '';
        };
        $login = $curl(['-c', $cookie, 'http://127.0.0.1:' . $httpPort . '/login']);
        preg_match('/name=["\']csrf["\'][^>]*value=["\']([^"\']+)/i', $login, $csrfMatch);
        $csrf = (string)($csrfMatch[1] ?? '');
        if ($csrf === '') {
            echo "HTTP login response: " . substr(preg_replace('/\s+/', ' ', $login) ?? '', 0, 500) . "\n";
        }
        $check($csrf !== '', 'authenticated HTTP login form provides CSRF');
        $loggedIn = $curl(['-b', $cookie, '-c', $cookie, '-L', '--data-urlencode', 'csrf=' . $csrf, '--data-urlencode', 'email=alice-proc006@example.test', '--data-urlencode', 'password=Proc006-pass!', '--data-urlencode', 'redirect=/u/alice-proc006/procurement', 'http://127.0.0.1:' . $httpPort . '/login']);
        $queue = $curl(['-b', $cookie, 'http://127.0.0.1:' . $httpPort . '/u/alice-proc006/procurement?organization_id=11']);
        if (is_file($serverLog)) {
            echo "HTTP server log: " . trim((string)file_get_contents($serverLog)) . "\n";
        }
        $check($loggedIn !== '' && str_contains($queue, 'PROC006-ALICE'), 'authenticated same-tenant operator request is rendered');
        $check(!str_contains($queue, 'PROC006-BOB') && !str_contains($queue, 'PROC006-LEGACY'), 'authenticated operator response excludes cross-tenant and legacy requests');
        $check(str_contains($queue, 'PROC006-ALICE-PO'), 'authenticated same-tenant operator purchase order is rendered');
        $check(!str_contains($queue, 'PROC006-BOB-PO') && !str_contains($queue, 'PROC006-LEGACY-PO'), 'authenticated operator response excludes cross-tenant and legacy purchase orders');
        proc_terminate($server);
        proc_close($server);
    } else {
        $check(false, 'loopback HTTP server started');
    }
    foreach ($seededRoots as $seededRoot) {
        $removeTree($seededRoot);
    }

    // Compatibility path convergence: a schema created by ensureSchema() must
    // accept the migration files without error and reach the same shape.
    DB::query("DELETE FROM core_app_migrations WHERE app_key='procurement'");
    DB::query("DROP TABLE IF EXISTS procurement_receipts, procurement_purchase_order_lines");
    DB::query("DROP TABLE IF EXISTS procurement_purchase_orders");
    DB::query("DROP TABLE IF EXISTS procurement_requests");
    ProcurementOverviewService::ensureSchema();
    $runtimeUnique = $index('procurement_requests', 'uq_procurement_request_organization') > 0;
    $runtimeOrderFks = $foreignKey('procurement_purchase_orders', 'fk_procurement_purchase_orders_organization') === 1
        && $foreignKey('procurement_purchase_orders', 'fk_procurement_purchase_orders_request_organization') === 1;
    $check($runtimeUnique && $runtimeOrderFks, 'ensureSchema() creates the migration-owned ownership constraints');
    $replayed = [];
    try {
        $replayed = $migrations->runMigrations('procurement', '0.1.0', $migrationDir);
    } catch (\Throwable $e) {
        $check(false, 'migrations replay over ensureSchema() schema (' . $e->getMessage() . ')');
    }
    $check(in_array($requestMigration, $replayed, true) && in_array($orderMigration, $replayed, true), 'migrations replay over ensureSchema() schema');
    $check($index('procurement_requests', 'uq_procurement_request_organization') > 0, 'request unique key survives migration replay');
    $check($foreignKey('procurement_purchase_orders', 'fk_procurement_purchase_orders_request_organization') === 1, 'composite purchase-order foreign key survives migration replay');
    ProcurementOverviewService::ensureSchema();
    $check(
        $column('procurement_purchase_orders', 'organization_id') === 1
        && $foreignKey('procurement_purchase_orders', 'fk_procurement_purchase_orders_organization') === 1
        && $foreignKey('procurement_purchase_orders', 'fk_procurement_purchase_orders_request_organization') === 1
        && $index('procurement_requests', 'uq_procurement_request_organization') > 0,
        'ensureSchema() after migration replay preserves the converged ownership shape'
    );
} catch (Throwable $e) {
    $check(false, 'disposable migration/runtime probe completed (' . $e->getMessage() . ')');
}

try {
    foreach (['procurement_requests', 'procurement_purchase_order_lines', 'procurement_purchase_orders', 'procurement_receipts', 'procurement_suppliers'] as $table) {
        DB::query("DROP TABLE IF EXISTS `{$table}`");
    }
    DB::query("DELETE FROM core_app_migrations WHERE app_key='procurement'");
    if (($createdRows['core_apps'] ?? false) === true) {
        DB::query("DELETE FROM core_apps WHERE app_key='procurement'");
    }
    if (($createdTables['installed_plugins'] ?? false) === true) {
        DB::query("DELETE FROM installed_plugins WHERE name='Base'");
    }
    if (($createdTables['org_user_memberships'] ?? false) === true) {
        DB::query("DELETE FROM org_user_memberships WHERE user_id IN (7,8)");
    }
    if (($createdTables['org_companies'] ?? false) === true) {
        DB::query("DELETE FROM org_companies WHERE id IN (11,12)");
    }
    foreach (['menus', 'user_dashboard_assignments', 'org_user_memberships', 'org_companies', 'users'] as $table) {
        if (($createdTables[$table] ?? false) === true) {
            DB::query("DROP TABLE IF EXISTS `{$table}`");
        }
    }
    $check(true, 'runner fixture cleanup completed');
} catch (Throwable $e) {
    $check(false, 'runner fixture cleanup completed (' . $e->getMessage() . ')');
}

echo "RESULT: {$passed}/" . ($passed + $failed) . " assertions passed\n";
exit($failed === 0 ? 0 : 1);
