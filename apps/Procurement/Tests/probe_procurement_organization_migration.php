<?php
declare(strict_types=1);

/**
 * OH-AUTO4-PROC-004 disposable migration and tenant projection probe.
 *
 * The governed runner supplies an isolated source root and database. This
 * probe creates only disposable prerequisite/fixture rows, applies the real
 * Procurement migration through AppMigrationService, and removes its rows
 * and tables before returning.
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

$migrationName = '20261031_000001_add_request_organization_ownership.sql';
$migrationDir = APP_ROOT . '/apps/Procurement/migrations';
$tables = ['procurement_requests', 'procurement_suppliers', 'procurement_purchase_orders', 'procurement_purchase_order_lines', 'procurement_receipts', 'org_user_memberships', 'org_companies'];

try {
    $migrations = new AppMigrationService();
    $migrations->ensureCoreTables();
    DB::query("CREATE TABLE installed_plugins (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL UNIQUE, version VARCHAR(20) NOT NULL, type VARCHAR(30) NOT NULL DEFAULT 'business', status VARCHAR(20) NOT NULL DEFAULT 'inactive', requires_json JSON NULL, installed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    DB::query("CREATE TABLE IF NOT EXISTS users (id INT AUTO_INCREMENT PRIMARY KEY, email VARCHAR(190) NOT NULL UNIQUE, display_name VARCHAR(190) NULL, username VARCHAR(120) NULL, password_hash VARCHAR(255) NOT NULL, role VARCHAR(50) NOT NULL DEFAULT 'User', role_tier VARCHAR(40) NULL, authority_role VARCHAR(40) NULL, account_type VARCHAR(40) NULL, account_status VARCHAR(20) NOT NULL DEFAULT 'active', verification_status VARCHAR(30) NOT NULL DEFAULT 'ready', security_status VARCHAR(30) NOT NULL DEFAULT 'standard', twofa_enabled TINYINT(1) NOT NULL DEFAULT 0, auth_session_version INT NOT NULL DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $passwordHash = password_hash('Proc004-pass!', PASSWORD_DEFAULT);
    DB::query("INSERT INTO users (id,email,display_name,username,password_hash,role,role_tier,authority_role,account_type) VALUES (1,'admin-proc004@example.test','Disposable Admin','admin-proc004',?,'PLATFORM ADMIN','admin','platform_admin','platform_admin'),(7,'alice-proc004@example.test','Alice Procurement','alice-proc004',?,'User','operator','app_user','app_user'),(8,'bob-proc004@example.test','Bob Procurement','bob-proc004',?,'User','operator','app_user','app_user')", [$passwordHash, $passwordHash, $passwordHash]);
    DB::query("CREATE TABLE user_dashboard_assignments (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL UNIQUE, dashboard_type VARCHAR(40) NOT NULL, default_app VARCHAR(80) NULL, default_landing_page VARCHAR(190) NULL, assigned_apps TEXT NULL, access_profiles TEXT NULL, permissions TEXT NULL, dashboard_mode VARCHAR(40) NULL, default_app_mode VARCHAR(40) NULL, landing_mode VARCHAR(40) NULL, access_profiles_mode VARCHAR(40) NULL, module_visibility_mode VARCHAR(40) NULL, account_class VARCHAR(80) NULL, updated_by VARCHAR(190) NULL, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    DB::query("CREATE TABLE menus (id INT AUTO_INCREMENT PRIMARY KEY, menu_key VARCHAR(190) NOT NULL UNIQUE, label VARCHAR(190) NOT NULL, url VARCHAR(255) NULL, parent_key VARCHAR(190) NULL, display_order INT NOT NULL DEFAULT 100, perm_key VARCHAR(190) NULL, source_app_key VARCHAR(120) NULL, source_type VARCHAR(40) NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    DB::query("INSERT INTO user_dashboard_assignments (user_id,dashboard_type,default_app,default_landing_page,assigned_apps,permissions,account_class) VALUES (7,'worker','procurement','/u/alice-proc004/procurement','procurement','procurement.view','app_user'),(8,'worker','procurement','/u/bob-proc004/procurement','procurement','procurement.view','app_user')");
    require_once APP_ROOT . '/app/Core/Application.php';
    $disposableApplication = new \App\Core\Application();
    $disposableApplication->plugins->install('Base');
    $disposableApplication->plugins->enable('Base');
    DB::query("CREATE TABLE org_companies (id INT AUTO_INCREMENT PRIMARY KEY, company_code VARCHAR(40) NOT NULL, company_name VARCHAR(190) NOT NULL, is_active TINYINT(1) NOT NULL DEFAULT 1) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    DB::query("CREATE TABLE org_user_memberships (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, organization_id INT NOT NULL, status ENUM('active','inactive','revoked') NOT NULL DEFAULT 'inactive', valid_from DATETIME NULL, valid_until DATETIME NULL, activated_at DATETIME NULL, revoked_at DATETIME NULL, revocation_reason VARCHAR(255) NULL, KEY idx_org_user_membership_user (user_id,status), KEY idx_org_user_membership_organization (organization_id,status)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    DB::query("INSERT INTO org_companies (id,company_code,company_name,is_active) VALUES (11,'PROC004-A','Procurement Tenant A',1),(12,'PROC004-B','Procurement Tenant B',1)");
    DB::query("INSERT INTO org_user_memberships (user_id,organization_id,status,activated_at) VALUES (7,11,'active',NOW()),(8,12,'active',NOW())");
    DB::query("CREATE TABLE procurement_requests (id BIGINT AUTO_INCREMENT PRIMARY KEY, request_ref VARCHAR(60) NOT NULL, product_id INT NULL, requested_qty DECIMAL(14,2) NOT NULL DEFAULT 0, needed_date DATE NULL, source_app VARCHAR(80) NULL, source_ref_type VARCHAR(80) NULL, source_ref_id VARCHAR(80) NULL, request_status VARCHAR(30) NOT NULL DEFAULT 'draft', note TEXT NULL, created_by VARCHAR(190) NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, UNIQUE KEY uniq_proc_request_ref (request_ref), KEY idx_proc_request_status (request_status)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    DB::query("INSERT INTO core_apps (app_key,app_name,version,app_type,status,install_path,manifest_json) VALUES ('procurement','Procurement','0.1.0','business','enabled','apps/Procurement','{}')");
    DB::query("INSERT INTO procurement_requests (request_ref,requested_qty,request_status,created_by) VALUES ('PROC004-LEGACY',1.00,'approved',NULL),('PROC004-ALICE',2.00,'approved','alice-proc004@example.test'),('PROC004-BOB',3.00,'approved','bob-proc004@example.test')");

    $sql = (string)file_get_contents($migrationDir . '/' . $migrationName);
    $check(str_contains($sql, 'organization_id INT NULL'), 'migration is nullable for legacy rows');
    $check(!preg_match('/\bUPDATE\s+procurement_requests\b/i', $sql), 'migration contains no ownership backfill');
    $applied = $migrations->runMigrations('procurement', '0.1.0', $migrationDir);
    $check(in_array($migrationName, $applied, true), 'real AppMigrationService applied Procurement migration (' . implode(',', $applied) . ')');
    $again = $migrations->runMigrations('procurement', '0.1.0', $migrationDir);
    $check($again === [], 'migration re-run is idempotent');
    $column = DB::fetchOne("SELECT COUNT(*) AS c FROM information_schema.columns WHERE table_schema=DATABASE() AND table_name='procurement_requests' AND column_name='organization_id'");
    $index = DB::fetchOne("SELECT COUNT(*) AS c FROM information_schema.statistics WHERE table_schema=DATABASE() AND table_name='procurement_requests' AND index_name='idx_procurement_requests_organization'");
    $fk = DB::fetchOne("SELECT COUNT(*) AS c FROM information_schema.table_constraints WHERE table_schema=DATABASE() AND table_name='procurement_requests' AND constraint_name='fk_procurement_requests_organization'");
    $check((int)($column['c'] ?? 0) === 1, 'organization_id column exists');
    $check((int)($index['c'] ?? 0) > 0, 'organization index exists');
    $check((int)($fk['c'] ?? 0) === 1, 'organization foreign key exists');
    $ledger = DB::fetchOne("SELECT status,checksum FROM core_app_migrations WHERE app_key='procurement' AND migration_name=?", [$migrationName]);
    $check(($ledger['status'] ?? '') === 'applied' && hash_equals(hash('sha256', $sql), (string)($ledger['checksum'] ?? '')), 'migration ledger records exact applied checksum');

    DB::query("UPDATE procurement_requests SET organization_id=11 WHERE request_ref='PROC004-ALICE'");
    DB::query("UPDATE procurement_requests SET organization_id=12 WHERE request_ref='PROC004-BOB'");
    ProcurementOverviewService::ensureSchema();
    $alice = ProcurementOverviewService::ownedOperatorRequests('alice-proc004@example.test', 40, [], 11);
    $bob = ProcurementOverviewService::ownedOperatorRequests('bob-proc004@example.test', 40, [], 12);
    $aliceRefs = array_values(array_map(static fn(array $row): string => (string)$row['request_ref'], $alice['rows']));
    $bobRefs = array_values(array_map(static fn(array $row): string => (string)$row['request_ref'], $bob['rows']));
    $check($aliceRefs === ['PROC004-ALICE'], 'same-tenant Alice projection is isolated');
    $check($bobRefs === ['PROC004-BOB'], 'same-tenant Bob projection is isolated');
    $cross = ProcurementOverviewService::ownedOperatorRequests('alice-proc004@example.test', 40, [], 12);
    $check($cross['rows'] === [], 'cross-tenant projection is empty');
    $legacy = ProcurementOverviewService::ownedOperatorRequests('alice-proc004@example.test', 40, [], null);
    $check($legacy['available'] === false && $legacy['rows'] === [], 'missing organization context fails closed');
    $scope = ProcurementOrganizationScope::resolve(11, static fn(): array => ['id' => 7]);
    $check(($scope['allowed'] ?? false) === true, 'authenticated active membership resolves');
    $revoked = ProcurementOrganizationScope::resolve(11, static fn(): array => ['id' => 8]);
    $check(($revoked['allowed'] ?? true) === false, 'non-member organization is denied');

    // Authenticated loopback acceptance over the real login and operator route.
    $httpPort = random_int(20000, 60000);
    $serverLog = $env('OH_PROC_DB_RESOURCE_ROOT') . '/proc004-http.log';
    $server = proc_open([PHP_BINARY, '-S', '127.0.0.1:' . $httpPort, '-t', APP_ROOT . '/public', APP_ROOT . '/public/index.php'], [1 => ['file', $serverLog, 'ab'], 2 => ['file', $serverLog, 'ab']], $pipes);
    if (is_resource($server)) {
        usleep(1500000);
        $cookie = $env('OH_PROC_DB_RESOURCE_ROOT') . '/proc004-cookie.txt';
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
        $loggedIn = $curl(['-b', $cookie, '-c', $cookie, '-L', '--data-urlencode', 'csrf=' . $csrf, '--data-urlencode', 'email=alice-proc004@example.test', '--data-urlencode', 'password=Proc004-pass!', '--data-urlencode', 'redirect=/u/alice-proc004/procurement', 'http://127.0.0.1:' . $httpPort . '/login']);
        $queue = $curl(['-b', $cookie, 'http://127.0.0.1:' . $httpPort . '/u/alice-proc004/procurement?organization_id=11']);
        if (is_file($serverLog)) {
            echo "HTTP server log: " . trim((string)file_get_contents($serverLog)) . "\n";
        }
        $check($loggedIn !== '' && str_contains($queue, 'PROC004-ALICE'), 'authenticated same-tenant operator request is rendered');
        $check(!str_contains($queue, 'PROC004-BOB') && !str_contains($queue, 'PROC004-LEGACY'), 'authenticated operator response excludes cross-tenant and legacy rows');
        proc_terminate($server);
        proc_close($server);
    } else {
        $check(false, 'loopback HTTP server started');
    }
} catch (Throwable $e) {
    $check(false, 'disposable migration/runtime probe completed (' . $e->getMessage() . ')');
}

try {
    foreach (['procurement_requests','procurement_purchase_order_lines','procurement_purchase_orders','procurement_receipts','procurement_suppliers'] as $table) {
        DB::query("DROP TABLE IF EXISTS `{$table}`");
    }
    DB::query("DELETE FROM core_app_migrations WHERE app_key='procurement'");
    DB::query("DELETE FROM core_apps WHERE app_key='procurement'");
    DB::query("DELETE FROM installed_plugins WHERE name='Base'");
    DB::query("DELETE FROM org_user_memberships WHERE user_id IN (7,8)");
    DB::query("DELETE FROM org_companies WHERE id IN (11,12)");
    DB::query("DROP TABLE IF EXISTS menus, user_dashboard_assignments, org_user_memberships, org_companies, users");
    $check(true, 'runner fixture cleanup completed');
} catch (Throwable $e) {
    $check(false, 'runner fixture cleanup completed (' . $e->getMessage() . ')');
}

echo "RESULT: {$passed}/" . ($passed + $failed) . " assertions passed\n";
exit($failed === 0 ? 0 : 1);
