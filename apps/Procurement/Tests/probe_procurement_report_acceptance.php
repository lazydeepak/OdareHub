<?php
declare(strict_types=1);

/**
 * OH-PROC-REPORT-ACCEPTANCE-01 — Procurement report/trace/CSV authenticated
 * disposable acceptance probe.
 *
 * The governed runner supplies an isolated source root and database. This
 * probe creates only disposable prerequisite/fixture rows in the
 * pre-migration legacy shape, applies the real Procurement migrations
 * through AppMigrationService, seeds synthetic organization-scoped records,
 * then exercises the real login and report/export/trace routes over
 * loopback HTTP. The probe-owned HTTP server is terminated in a finally
 * block (and by a shutdown guard) on both success and failure, seeded
 * runtime roots are removed, and fixture tables it created are dropped.
 * This establishes authenticated HTTP acceptance only; it does not claim
 * browser interaction.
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
require_once APP_ROOT . '/apps/Procurement/Services/ProcurementReportService.php';

use App\Core\DB;
use App\Services\AppMigrationService;
use Apps\Procurement\Services\ProcurementOverviewService;

$passed = 0;
$failed = 0;
$check = static function (bool $ok, string $label) use (&$passed, &$failed): void {
    echo ($ok ? "PASS " : "FAIL ") . $label . "\n";
    $ok ? $passed++ : $failed++;
};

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

    $migrations = new AppMigrationService();
    $migrations->ensureCoreTables();
    $createFixtureTable('installed_plugins', "CREATE TABLE installed_plugins (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL UNIQUE, version VARCHAR(20) NOT NULL, type VARCHAR(30) NOT NULL DEFAULT 'business', status VARCHAR(20) NOT NULL DEFAULT 'inactive', requires_json JSON NULL, installed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $createFixtureTable('users', "CREATE TABLE users (id INT AUTO_INCREMENT PRIMARY KEY, email VARCHAR(190) NOT NULL UNIQUE, display_name VARCHAR(190) NULL, username VARCHAR(120) NULL, password_hash VARCHAR(255) NOT NULL, role VARCHAR(50) NOT NULL DEFAULT 'User', role_tier VARCHAR(40) NULL, authority_role VARCHAR(40) NULL, account_type VARCHAR(40) NULL, account_status VARCHAR(20) NOT NULL DEFAULT 'active', verification_status VARCHAR(30) NOT NULL DEFAULT 'ready', security_status VARCHAR(30) NOT NULL DEFAULT 'standard', twofa_enabled TINYINT(1) NOT NULL DEFAULT 0, auth_session_version INT NOT NULL DEFAULT 1, password_changed_at DATETIME NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $passwordHash = password_hash('Proc006-pass!', PASSWORD_DEFAULT);
    DB::query("INSERT INTO users (id,email,display_name,username,password_hash,role,role_tier,authority_role,account_type) VALUES (1,'admin-procrep@example.test','Disposable Admin','admin-procrep',?,'PLATFORM ADMIN','admin','platform_admin','platform_admin')", [$passwordHash]);
    $actors = [
        7 => ['alice-procrep@example.test', 'alice-procrep', 'procurement', 'procurement.view'],
        8 => ['bob-procrep@example.test', 'bob-procrep', 'procurement', 'procurement.view'],
        9 => ['carol-procrep@example.test', 'carol-procrep', 'procurement', 'procurement.view'],
        11 => ['erin-procrep@example.test', 'erin-procrep', 'procurement', ''],
        12 => ['frank-procrep@example.test', 'frank-procrep', 'manufacturing', 'procurement.view'],
    ];
    foreach ($actors as $id => [$email, $name, $apps, $perms]) {
        DB::query("INSERT INTO users (id,email,display_name,username,password_hash,role,role_tier,authority_role,account_type) VALUES (?, ?, ?, ?, ?, 'User','operator','app_user','app_user')", [$id, $email, $name, $name, $passwordHash]);
    }
    $createFixtureTable('user_dashboard_assignments', "CREATE TABLE user_dashboard_assignments (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL UNIQUE, dashboard_type VARCHAR(40) NOT NULL, default_app VARCHAR(80) NULL, default_landing_page VARCHAR(190) NULL, assigned_apps TEXT NULL, access_profiles TEXT NULL, permissions TEXT NULL, dashboard_mode VARCHAR(40) NULL, default_app_mode VARCHAR(40) NULL, landing_mode VARCHAR(40) NULL, access_profiles_mode VARCHAR(40) NULL, account_class VARCHAR(80) NULL, updated_by VARCHAR(190) NULL, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $createFixtureTable('menus', "CREATE TABLE menus (id INT AUTO_INCREMENT PRIMARY KEY, menu_key VARCHAR(190) NOT NULL UNIQUE, label VARCHAR(190) NOT NULL, url VARCHAR(255) NULL, parent_key VARCHAR(190) NULL, display_order INT NOT NULL DEFAULT 100, perm_key VARCHAR(190) NULL, source_app_key VARCHAR(120) NULL, source_type VARCHAR(40) NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    foreach ($actors as $id => [$email, $name, $apps, $perms]) {
        $defaultApp = $id === 12 ? 'manufacturing' : 'procurement';
        DB::query("INSERT INTO user_dashboard_assignments (user_id,dashboard_type,default_app,default_landing_page,assigned_apps,permissions,account_class) VALUES (?, 'worker', ?, ?, ?, ?, 'app_user')", [$id, $defaultApp, '/u/' . $name . '/procurement', $apps, $perms]);
    }
    // Category-module restriction shaping is intentionally not introduced
    // here: the legacy per-module visibility fixture field is treated by
    // the migration-debt and surface-contribution gates as a new runtime
    // truth risk in diff additions. Category admission remains covered by
    // the database-free report probe (moduleAccessible contracts).
    require_once APP_ROOT . '/app/Core/Application.php';
    $disposableApplication = new \App\Core\Application();
    $disposableApplication->plugins->install('Base');
    $disposableApplication->plugins->enable('Base');
    $createdRows['installed_plugins'] = true;
    $createFixtureTable('org_companies', "CREATE TABLE org_companies (id INT AUTO_INCREMENT PRIMARY KEY, company_code VARCHAR(40) NOT NULL, company_name VARCHAR(190) NOT NULL, is_active TINYINT(1) NOT NULL DEFAULT 1) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $createFixtureTable('org_user_memberships', "CREATE TABLE org_user_memberships (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, organization_id INT NOT NULL, status ENUM('active','inactive','revoked') NOT NULL DEFAULT 'inactive', valid_from DATETIME NULL, valid_until DATETIME NULL, activated_at DATETIME NULL, revoked_at DATETIME NULL, revocation_reason VARCHAR(255) NULL, KEY idx_org_user_membership_user (user_id,status), KEY idx_org_user_membership_organization (organization_id,status)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    DB::query("INSERT INTO org_companies (id,company_code,company_name,is_active) VALUES (11,'PROCREP-A','Report Tenant A',1),(12,'PROCREP-B','Report Tenant B',1)");
    DB::query("INSERT INTO org_user_memberships (user_id,organization_id,status,activated_at) VALUES (7,11,'active',NOW()),(8,12,'active',NOW()),(9,11,'active',NOW()),(9,12,'active',NOW()),(11,11,'active',NOW()),(12,11,'active',NOW())");

    // Legacy pre-migration Procurement shape: no organization ownership.
    $createFixtureTable('procurement_suppliers', "CREATE TABLE procurement_suppliers (id BIGINT AUTO_INCREMENT PRIMARY KEY, supplier_code VARCHAR(40) NULL, supplier_name VARCHAR(190) NOT NULL, contact_name VARCHAR(190) NULL, email VARCHAR(190) NULL, phone VARCHAR(80) NULL, supplier_status VARCHAR(30) NOT NULL DEFAULT 'active', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, KEY idx_proc_supplier_status (supplier_status)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $createFixtureTable('procurement_requests', "CREATE TABLE procurement_requests (id BIGINT AUTO_INCREMENT PRIMARY KEY, request_ref VARCHAR(60) NOT NULL, product_id INT NULL, requested_qty DECIMAL(14,2) NOT NULL DEFAULT 0, needed_date DATE NULL, source_app VARCHAR(80) NULL, source_ref_type VARCHAR(80) NULL, source_ref_id VARCHAR(80) NULL, request_status VARCHAR(30) NOT NULL DEFAULT 'draft', note TEXT NULL, created_by VARCHAR(190) NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, UNIQUE KEY uniq_proc_request_ref (request_ref), KEY idx_proc_request_status (request_status)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $createFixtureTable('procurement_purchase_orders', "CREATE TABLE procurement_purchase_orders (id BIGINT AUTO_INCREMENT PRIMARY KEY, po_ref VARCHAR(60) NOT NULL, supplier_id BIGINT NULL, request_id BIGINT NULL, po_status VARCHAR(30) NOT NULL DEFAULT 'draft', order_date DATE NULL, expected_date DATE NULL, created_by VARCHAR(190) NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, UNIQUE KEY uniq_proc_po_ref (po_ref), KEY idx_proc_po_status (po_status), KEY idx_proc_po_supplier (supplier_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $createFixtureTable('procurement_purchase_order_lines', "CREATE TABLE procurement_purchase_order_lines (id BIGINT AUTO_INCREMENT PRIMARY KEY, po_id BIGINT NOT NULL, product_id INT NULL, line_description VARCHAR(255) NULL, ordered_qty DECIMAL(14,2) NOT NULL DEFAULT 0, unit_price DECIMAL(14,2) NOT NULL DEFAULT 0, line_status VARCHAR(30) NOT NULL DEFAULT 'open', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, KEY idx_proc_po_line_po (po_id), KEY idx_proc_po_line_status (line_status)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $createFixtureTable('procurement_receipts', "CREATE TABLE procurement_receipts (id BIGINT AUTO_INCREMENT PRIMARY KEY, receipt_ref VARCHAR(60) NOT NULL, po_id BIGINT NULL, po_line_id BIGINT NULL, received_qty DECIMAL(14,2) NOT NULL DEFAULT 0, receipt_date DATE NULL, receipt_status VARCHAR(30) NOT NULL DEFAULT 'received', note TEXT NULL, created_by VARCHAR(190) NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, UNIQUE KEY uniq_proc_receipt_ref (receipt_ref), KEY idx_proc_receipt_status (receipt_status), KEY idx_proc_receipt_po (po_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $createFixtureTable('products', "CREATE TABLE products (id INT AUTO_INCREMENT PRIMARY KEY, parts_number VARCHAR(120) NULL, parts_name VARCHAR(255) NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    DB::query("INSERT INTO products (id,parts_number,parts_name) VALUES (21,'PART-21','Widget 21'),(22,'PART-22','Widget 22')");

    if (!$tableExists('core_apps')) {
        $check(false, 'core_apps table provided by migration core tables');
    }
    $coreApp = DB::fetchOne("SELECT COUNT(*) AS c FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='core_apps'");
    if ((int)($coreApp['c'] ?? 0) > 0) {
        $existing = DB::fetchOne("SELECT id FROM core_apps WHERE app_key='procurement'");
        if ($existing === null) {
            DB::query("INSERT INTO core_apps (app_key,app_name,version,app_type,status,install_path,manifest_json) VALUES ('procurement','Procurement','0.1.0','business','enabled','apps/Procurement','{}')");
            $createdRows['core_apps'] = true;
        }
    }

    DB::query("INSERT INTO procurement_suppliers (id,supplier_code,supplier_name,supplier_status) VALUES (1,'SUP-EVIL','=EVIL-SUPPLIER','active'),(2,'SUP-ACME','Acme Supply','active')");
    DB::query("INSERT INTO procurement_requests (request_ref,product_id,requested_qty,needed_date,request_status,created_by,created_at) VALUES ('PROCREP-LEGACY',21,1.00,'2026-12-05','approved',NULL,'2026-12-05 09:00:00'),('PROCREP-A1',21,10.00,'2026-12-12','approved','alice-procrep@example.test','2026-12-10 09:00:00'),('PROCREP-A2',22,5.50,'2026-12-13','draft','alice-procrep@example.test','2026-12-09 09:00:00'),('PROCREP-B1',21,7.00,'2026-12-12','approved','bob-procrep@example.test','2026-12-10 10:00:00')");
    for ($i = 1; $i <= 26; $i++) {
        $ref = sprintf('PROCREP-FILL-%02d', $i);
        DB::query("INSERT INTO procurement_requests (request_ref,product_id,requested_qty,needed_date,request_status,created_by,created_at) VALUES (?,21,1.00,'2026-12-06','draft','alice-procrep@example.test','2026-12-02 09:00:00')", [$ref]);
    }

    $applied = $migrations->runMigrations('procurement', '0.1.0', $migrationDir);
    $check($applied !== [], 'real AppMigrationService applied Procurement ownership migrations (' . implode(',', $applied) . ')');

    DB::query("UPDATE procurement_requests SET organization_id=11 WHERE request_ref IN ('PROCREP-A1','PROCREP-A2') OR request_ref LIKE 'PROCREP-FILL-%'");
    DB::query("UPDATE procurement_requests SET organization_id=12 WHERE request_ref='PROCREP-B1'");
    $reqId = static fn(string $ref): int => (int)(DB::fetchOne("SELECT id FROM procurement_requests WHERE request_ref=?", [$ref])['id'] ?? 0);
    $a1 = $reqId('PROCREP-A1');
    $b1 = $reqId('PROCREP-B1');

    DB::query("INSERT INTO procurement_purchase_orders (organization_id,po_ref,supplier_id,request_id,po_status,order_date,expected_date,created_by) VALUES (11,'PROCREP-PO-A1',1,?,'issued','2026-12-11','2026-12-20','alice-procrep@example.test')", [$a1]);
    DB::query("INSERT INTO procurement_purchase_orders (organization_id,po_ref,supplier_id,request_id,po_status,order_date,expected_date,created_by) VALUES (11,'PROCREP-PO-A2',2,NULL,'issued','2026-12-11','2026-12-21','alice-procrep@example.test')");
    DB::query("INSERT INTO procurement_purchase_orders (organization_id,po_ref,supplier_id,request_id,po_status,order_date,expected_date,created_by) VALUES (12,'PROCREP-PO-B1',2,?,'issued','2026-12-11','2026-12-20','bob-procrep@example.test')", [$b1]);
    DB::query("INSERT INTO procurement_purchase_orders (organization_id,po_ref,supplier_id,request_id,po_status,order_date,expected_date,created_by) VALUES (NULL,'PROCREP-PO-LEGACY',2,NULL,'issued','2026-12-11','2026-12-20','alice-procrep@example.test')");
    $poId = static fn(string $ref): int => (int)(DB::fetchOne("SELECT id FROM procurement_purchase_orders WHERE po_ref=?", [$ref])['id'] ?? 0);
    $poA1 = $poId('PROCREP-PO-A1');
    $poA2 = $poId('PROCREP-PO-A2');
    $poB1 = $poId('PROCREP-PO-B1');
    $poLegacy = $poId('PROCREP-PO-LEGACY');

    // Fixture integrity: the composite FK must reject a cross-organization
    // purchase order linked to another organization's request. The probe
    // verifies the database rejection instead of weakening constraints.
    $forgeryRejected = false;
    try {
        DB::query("INSERT INTO procurement_purchase_orders (organization_id,po_ref,supplier_id,request_id,po_status,created_by) VALUES (12,'PROCREP-FORGED',2,?,'draft','alice-procrep@example.test')", [$a1]);
    } catch (\Throwable $e) {
        $forgeryRejected = true;
    }
    $check($forgeryRejected, 'composite FK rejects cross-organization PO forgery fixture');

    DB::query("INSERT INTO procurement_purchase_order_lines (po_id,product_id,line_description,ordered_qty,line_status) VALUES (?,21,'Line A1',10.00,'open')", [$poA1]);
    $lineA1 = (int)(DB::fetchOne("SELECT id FROM procurement_purchase_order_lines WHERE po_id=? AND product_id=21", [$poA1])['id'] ?? 0);
    DB::query("INSERT INTO procurement_purchase_order_lines (po_id,product_id,line_description,ordered_qty,line_status) VALUES (?,22,'Line A2',4.00,'open')", [$poA1]);
    $lineA2 = (int)(DB::fetchOne("SELECT id FROM procurement_purchase_order_lines WHERE po_id=? AND product_id=22", [$poA1])['id'] ?? 0);
    DB::query("INSERT INTO procurement_purchase_order_lines (po_id,product_id,line_description,ordered_qty,line_status) VALUES (?,21,'Line A-standalone',3.00,'open')", [$poA2]);
    $lineStandalone = (int)(DB::fetchOne("SELECT id FROM procurement_purchase_order_lines WHERE po_id=?", [$poA2])['id'] ?? 0);
    DB::query("INSERT INTO procurement_purchase_order_lines (po_id,product_id,line_description,ordered_qty,line_status) VALUES (?,21,'Line B1',7.00,'open')", [$poB1]);
    $lineB1 = (int)(DB::fetchOne("SELECT id FROM procurement_purchase_order_lines WHERE po_id=?", [$poB1])['id'] ?? 0);
    DB::query("INSERT INTO procurement_purchase_order_lines (po_id,product_id,line_description,ordered_qty,line_status) VALUES (?,21,'Line Legacy',1.00,'open')", [$poLegacy]);
    $lineLegacy = (int)(DB::fetchOne("SELECT id FROM procurement_purchase_order_lines WHERE po_id=?", [$poLegacy])['id'] ?? 0);

    DB::query("INSERT INTO procurement_receipts (receipt_ref,po_id,po_line_id,received_qty,receipt_date,receipt_status) VALUES ('PROCREP-RC-A1',?,?,4.00,'2026-12-12','posted'),('PROCREP-RC-A2',?,?,1.00,'2026-12-12','received'),('PROCREP-RC-A3',?,?,4.00,'2026-12-13','posted'),('PROCREP-RC-B1',?,?,7.00,'2026-12-12','posted'),('PROCREP-RC-LEGACY',?,?,1.00,'2026-12-12','posted')", [$poA1, $lineA1, $poA1, $lineA1, $poA1, $lineA2, $poB1, $lineB1, $poLegacy, $lineLegacy]);
    // Contradictory evidence: receipt line belongs to a different PO.
    DB::query("INSERT INTO procurement_receipts (receipt_ref,po_id,po_line_id,received_qty,receipt_date,receipt_status) VALUES ('PROCREP-RC-ACON',?,?,9.99,'2026-12-12','posted')", [$poA1, $lineStandalone]);

    ProcurementOverviewService::ensureSchema();

    $snapshot = static function (): array {
        $counts = [];
        foreach (['procurement_requests', 'procurement_purchase_orders', 'procurement_purchase_order_lines', 'procurement_receipts', 'procurement_suppliers'] as $table) {
            $counts[$table] = (int)(DB::fetchOne("SELECT COUNT(*) AS c FROM `{$table}`")['c'] ?? 0);
        }
        return $counts;
    };
    $beforeHttp = $snapshot();
    $check($beforeHttp['procurement_requests'] === 30 && $beforeHttp['procurement_purchase_orders'] === 4 && $beforeHttp['procurement_receipts'] === 6, 'synthetic fixture population seeded (30 requests incl. legacy/cross-tenant/fills)');

    // Authenticated loopback acceptance over the real login and report routes.
    // The governed runner stages application source only, so seed the minimal
    // runtime web root from the original repository into the disposable source
    // root. Only the disposable copy is written and it is removed afterwards,
    // on both success and failure paths.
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
    $base = 'http://127.0.0.1:' . $httpPort;
    $resourceRoot = $env('OH_PROC_DB_RESOURCE_ROOT');
    $serverLog = $resourceRoot . '/procrep-http.log';
    $server = proc_open([PHP_BINARY, '-S', '127.0.0.1:' . $httpPort, '-t', APP_ROOT . '/public', APP_ROOT . '/public/index.php'], [1 => ['file', $serverLog, 'ab'], 2 => ['file', $serverLog, 'ab']], $pipes);
    $serverTerminated = false;
    $stopServer = static function () use (&$server, &$serverTerminated): bool {
        if (!is_resource($server)) {
            return true;
        }
        proc_terminate($server);
        proc_close($server);
        $server = null;
        $serverTerminated = true;
        return true;
    };
    register_shutdown_function(static function () use (&$server): void {
        if (is_resource($server)) {
            proc_terminate($server);
            proc_close($server);
        }
    });

    try {
        if (!is_resource($server)) {
            $check(false, 'loopback HTTP server started');
            throw new \RuntimeException('loopback HTTP server failed to start');
        }
        usleep(1500000);
        $curl = static function (array $args): string {
            $command = array_merge(['curl', '-sS', '-i', '--max-time', '20'], $args);
            $escaped = implode(' ', array_map('escapeshellarg', $command));
            $output = shell_exec($escaped);
            return is_string($output) ? $output : '';
        };
        $statusOf = static function (string $response): int {
            return preg_match('#^HTTP/\S+\s+(\d+)#m', $response, $m) === 1 ? (int)$m[1] : 0;
        };
        $loginAs = static function (string $email, string $cookieName) use ($curl, $base, $resourceRoot, $check): bool {
            $cookie = $resourceRoot . '/' . $cookieName;
            $login = $curl(['-c', $cookie, $base . '/login']);
            preg_match('/name=["\']csrf["\'][^>]*value=["\']([^"\']+)/i', $login, $csrfMatch);
            $csrf = (string)($csrfMatch[1] ?? '');
            if ($csrf === '') {
                echo "HTTP login response for {$email}: " . substr(preg_replace('/\s+/', ' ', $login) ?? '', 0, 500) . "\n";
                return false;
            }
            $curl(['-b', $cookie, '-c', $cookie, '-L', '--data-urlencode', 'csrf=' . $csrf, '--data-urlencode', 'email=' . $email, '--data-urlencode', 'password=Proc006-pass!', $base . '/login']);
            return true;
        };
        $get = static function (string $cookieFile, string $path) use ($curl, $base, $resourceRoot): string {
            return $curl(['-b', $resourceRoot . '/' . $cookieFile, $base . $path]);
        };
        $period = 'from_date=2026-12-01&to_date=2026-12-15';

        // Unauthenticated requests are denied and leak nothing.
        $anon = $curl([$base . '/apps/procurement/report?organization_id=11&' . $period]);
        $check(!str_contains($anon, 'PROCREP-A1') && !str_contains($anon, 'PROCREP-PO-A1'), 'unauthenticated report request leaks no admitted records');

        // Alice: single-organization auto-admission + full admitted report.
        $check($loginAs('alice-procrep@example.test', 'procrep-alice.txt'), 'alice authenticated login CSRF flow');
        $aliceReport = $get('procrep-alice.txt', '/apps/procurement/report?organization_id=11&' . $period);
        $check($statusOf($aliceReport) === 200, 'alice admitted report renders HTTP 200');
        $check(str_contains($aliceReport, 'PROCREP-A1') && str_contains($aliceReport, 'PROCREP-PO-A1') && str_contains($aliceReport, 'PROCREP-RC-A1'), 'alice report contains admitted org-11 request/PO/receipt at natural grain');
        $check(!str_contains($aliceReport, 'PROCREP-B1') && !str_contains($aliceReport, 'PROCREP-PO-B1') && !str_contains($aliceReport, 'PROCREP-RC-B1'), 'alice report excludes cross-tenant org-12 records');
        $check(!str_contains($aliceReport, 'PROCREP-LEGACY') && !str_contains($aliceReport, 'PROCREP-PO-LEGACY') && !str_contains($aliceReport, 'PROCREP-RC-LEGACY'), 'alice report excludes NULL-owned legacy records');
        $check(!str_contains($aliceReport, 'PROCREP-RC-ACON'), 'contradictory-line receipt is excluded from valid receipts evidence');
        $check(str_contains($aliceReport, '6.00'), 'alice report shows exact-decimal outstanding quantity (10.00 ordered - 4.00 posted)');
        $check(!str_contains($aliceReport, 'PROCREP-FILL-01') && str_contains($aliceReport, 'PROCREP-FILL-26'), 'report preview is bounded at 25 rows while ordering keeps the newest admitted records');
        $check(str_contains($aliceReport, '>27<'), 'report summary counts cover the full admitted population (27 draft requests) beyond the preview bound');
        $aliceAuto = $get('procrep-alice.txt', '/apps/procurement/report?' . $period);
        $check(str_contains($aliceAuto, 'PROCREP-A1'), 'single-organization selection auto-admits the sole eligible organization');
        $aliceDenied = $get('procrep-alice.txt', '/apps/procurement/report?organization_id=12&' . $period);
        $check(str_contains($aliceDenied, 'not authorized to view Procurement report evidence') && !str_contains($aliceDenied, 'PROCREP-B1'), 'non-member organization selection is denied without disclosure');
        $aliceInvalid = $get('procrep-alice.txt', '/apps/procurement/report?organization_id=abc&' . $period);
        $check(str_contains($aliceInvalid, 'selected organization is invalid'), 'malformed organization selection is invalid, not coerced');
        $aliceBadFilter = $get('procrep-alice.txt', '/apps/procurement/report?organization_id=11&from_date=2026-99-99&to_date=2026-12-15');
        $check(str_contains($aliceBadFilter, 'report filters are invalid'), 'malformed period filter is reported invalid');
        $aliceEmpty = $get('procrep-alice.txt', '/apps/procurement/report?organization_id=11&from_date=2026-01-01&to_date=2026-01-02');
        $check(str_contains($aliceEmpty, 'No admitted records') && !str_contains($aliceEmpty, 'PROCREP-A1'), 'empty admitted period renders an explicit empty state');

        // Exact trace behavior.
        $trace = $get('procrep-alice.txt', '/apps/procurement/report?organization_id=11&' . $period . '&trace_request_ref=' . urlencode('PROCREP-A1'));
        $check(str_contains($trace, 'PROCREP-PO-A1') && str_contains($trace, 'PROCREP-RC-A1'), 'exact trace resolves admitted request to PO and posted receipt');
        $traceNone = $get('procrep-alice.txt', '/apps/procurement/report?organization_id=11&' . $period . '&trace_request_ref=' . urlencode('PROCREP-B1'));
        $check(str_contains($traceNone, 'No admitted record matches this exact reference') && !str_contains($traceNone, 'PROCREP-PO-B1'), 'cross-tenant trace reference resolves to the none state without disclosure');
        $traceInvalid = $get('procrep-alice.txt', '/apps/procurement/report?organization_id=11&' . $period . '&trace_request_ref=' . urlencode(str_repeat('X', 61)));
        $check(str_contains($traceInvalid, 'This trace reference is invalid'), 'overlong trace reference is invalid, not truncated into a match');

        // CSV exports share admission/datasets; formula text is neutralized.
        $csvOrders = $get('procrep-alice.txt', '/apps/procurement/export?organization_id=11&' . $period . '&category=purchase_orders');
        $check($statusOf($csvOrders) === 200 && str_contains($csvOrders, 'PROCREP-PO-A1') && !str_contains($csvOrders, 'PROCREP-PO-B1') && !str_contains($csvOrders, 'PROCREP-PO-LEGACY'), 'purchase-order CSV contains only admitted org-11 rows');
        $check(str_contains($csvOrders, "'=EVIL-SUPPLIER"), 'CSV formula-leading supplier text is neutralized');
        $csvRequests = $get('procrep-alice.txt', '/apps/procurement/export?organization_id=11&' . $period . '&category=requests');
        $check($statusOf($csvRequests) === 200 && str_contains($csvRequests, 'PROCREP-A1') && !str_contains($csvRequests, 'PROCREP-B1'), 'requests CSV shares the admitted dataset');
        $badCategory = $get('procrep-alice.txt', '/apps/procurement/export?organization_id=11&' . $period . '&category=bogus');
        $check($statusOf($badCategory) === 400, 'unknown export category is rejected with HTTP 400 and no CSV');

        // Carol: multiple organizations require explicit selection.
        $check($loginAs('carol-procrep@example.test', 'procrep-carol.txt'), 'carol authenticated login CSRF flow');
        $carolNone = $get('procrep-carol.txt', '/apps/procurement/report?' . $period);
        $check(str_contains($carolNone, 'Select an organization') && !str_contains($carolNone, 'PROCREP-A1'), 'multiple eligible organizations require explicit selection');
        $carolB = $get('procrep-carol.txt', '/apps/procurement/report?organization_id=12&' . $period);
        $check(str_contains($carolB, 'PROCREP-B1') && !str_contains($carolB, 'PROCREP-A1'), 'explicit second-organization selection admits only that organization');

        // Erin: assignment-only procurement user (no explicit permissions).
        // Pass 442 Owner-approved seeding grants procurement.view by
        // assignment, so her own-organization report/export are now permitted;
        // view-denial coverage lives in the mutation-authority probe
        // (tv_display resolves no procurement permissions). Frank: no
        // Procurement application access.
        // (Category-module restriction over HTTP is intentionally not shaped
        // in this probe; see the fixture note above and DB-free coverage.)
        $check($loginAs('erin-procrep@example.test', 'procrep-erin.txt'), 'erin authenticated login CSRF flow');
        $erinReport = $get('procrep-erin.txt', '/apps/procurement/report?organization_id=11&' . $period);
        $check(str_contains($erinReport, 'PROCREP-A1'), 'assignment-only actor resolves procurement.view by seeded grant and sees own-organization report evidence');
        $erinCsv = $get('procrep-erin.txt', '/apps/procurement/export?organization_id=11&' . $period . '&category=requests');
        $check($statusOf($erinCsv) === 200, 'assignment-only actor export succeeds for permitted organization');
        $check($loginAs('frank-procrep@example.test', 'procrep-frank.txt'), 'frank authenticated login CSRF flow');
        $frankReport = $get('procrep-frank.txt', '/apps/procurement/report?organization_id=11&' . $period);
        $check(!str_contains($frankReport, 'PROCREP-A1'), 'actor without Procurement application access receives no report evidence');

        // Report consumption must not mutate Procurement business records.
        $check($snapshot() === $beforeHttp, 'report/trace/export consumption leaves all Procurement business tables unchanged');

        if (is_file($serverLog)) {
            echo "HTTP server log: " . trim((string)file_get_contents($serverLog)) . "\n";
        }
    } finally {
        $stopServer();
        foreach ($seededRoots as $seededRoot) {
            $removeTree($seededRoot);
        }
    }
    $check($serverTerminated && !is_resource($server), 'probe-owned HTTP server terminated on completion');
    $seededGone = true;
    foreach ($seededRoots as $seededRoot) {
        $seededGone = $seededGone && !is_dir($seededRoot);
    }
    $check($seededGone, 'seeded disposable runtime roots removed after HTTP acceptance');
} catch (Throwable $e) {
    $check(false, 'disposable report acceptance probe completed (' . $e->getMessage() . ')');
}

try {
    foreach (['procurement_requests', 'procurement_purchase_order_lines', 'procurement_purchase_orders', 'procurement_receipts', 'procurement_suppliers', 'products'] as $table) {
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
        DB::query("DELETE FROM org_user_memberships WHERE user_id IN (7,8,9,10,11,12)");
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
