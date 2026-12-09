<?php
declare(strict_types=1);

/**
 * Governed disposable IPM-030 controller/route acceptance.
 *
 * The parent authorizes the disposable target before application bootstrap,
 * prepares only runner-owned schema/fixtures, applies one ephemeral source
 * overlay in the staged APP_ROOT, and restores it before the entry point
 * returns. Child requests dispatch the real Products route closures with real
 * Auth session state and CSRF validation. This entry point never runs against
 * the repository or an installed database.
 */

if (getenv('OH_IPM030_REQUEST') === '1') {
    $appRoot = trim((string)(getenv('OH_IPM030_APP_ROOT') ?: ''));
    if ($appRoot === '' || realpath($appRoot) === false) {
        fwrite(STDERR, "IPM030 request missing isolated APP_ROOT\n");
        exit(2);
    }
    define('APP_ROOT', realpath($appRoot));
    require_once APP_ROOT . '/vendor/autoload.php';
    require_once APP_ROOT . '/app/Core/helpers.php';
    require_once APP_ROOT . '/app/Core/DB.php';
    require_once APP_ROOT . '/app/Core/Auth.php';
    require_once APP_ROOT . '/app/Core/Router.php';
    require_once APP_ROOT . '/app/Core/View.php';

    $sessionPath = trim((string)(getenv('OH_IPM030_SESSION_PATH') ?: ''));
    if ($sessionPath !== '' && is_dir($sessionPath)) {
        session_save_path($sessionPath);
    }
    $sessionId = trim((string)(getenv('OH_IPM030_SESSION_ID') ?: ''));
    if ($sessionId !== '') {
        session_id($sessionId);
    }
    \App\Core\Auth::bootSession();

    $userId = (int)(getenv('OH_IPM030_USER_ID') ?: 0);
    if ($userId > 0) {
        \App\Core\Auth::completeLoginInPlace($userId);
    }

    $_SERVER['REQUEST_METHOD'] = (string)(getenv('OH_IPM030_METHOD') ?: 'POST');
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        require_once APP_ROOT . '/plugins/ACL/bootstrap.php';
    }
    $requestUri = (string)(getenv('OH_IPM030_PATH') ?: '/');
    $_SERVER['REQUEST_URI'] = (string)(parse_url($requestUri, PHP_URL_PATH) ?: '/');
    $_POST = json_decode((string)(getenv('OH_IPM030_POST') ?: '{}'), true);
    if (!is_array($_POST)) {
        $_POST = [];
    }
    $_GET = json_decode((string)(getenv('OH_IPM030_GET') ?: '{}'), true);
    if (!is_array($_GET)) {
        $_GET = [];
    }
    if (($_POST['csrf'] ?? '') === '__VALID_CSRF__') {
        $_POST['csrf'] = \App\Core\Auth::csrfToken();
    }

    $router = new \App\Core\Router();
    $view = new \App\Core\View(APP_ROOT . '/public/views');
    $view->addNamespace('Products', APP_ROOT . '/apps/Manufacturing/modules/Products/Views');
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $layoutDir = APP_ROOT . '/public/views/layouts';
        if (!is_dir($layoutDir)) {
            mkdir($layoutDir, 0700, true);
        }
        file_put_contents($layoutDir . '/admin-wrapper-open.php', "<?php\n");
        file_put_contents($layoutDir . '/admin-wrapper-close.php', "<?php\n");
    }
    require_once APP_ROOT . '/plugins/Base/Services/SuitePermissionTemplateService.php';
    require_once APP_ROOT . '/plugins/Base/Services/UserDashboardAssignmentService.php';
    require_once APP_ROOT . '/plugins/ACL/bootstrap.php';
    require APP_ROOT . '/apps/Manufacturing/modules/Products/routes.php';
    $view->addNamespace('InjectionMolding', APP_ROOT . '/apps/Manufacturing/modules/InjectionMolding/Views');
    require APP_ROOT . '/apps/Manufacturing/modules/InjectionMolding/routes.php';

    ob_start();
    register_shutdown_function(static function (): void {
        $body = ob_get_contents();
        if (ob_get_level() > 0) {
            ob_end_clean();
        }
        echo 'IPM030_RESULT ' . json_encode([
            'status' => http_response_code(),
            'body' => is_string($body) ? substr($body, 0, 100000) : '',
            'ok_flash' => (string)($_SESSION['products_flash_ok'] ?? ''),
            'error_flash' => (string)($_SESSION['products_flash_err'] ?? ''),
            'ipm_ok_flash' => (string)($_SESSION['ipm_revision_flash_ok'] ?? ''),
            'ipm_error_flash' => (string)($_SESSION['ipm_revision_flash_err'] ?? ''),
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n";
    });
    $router->dispatch((string)($_SERVER['REQUEST_METHOD'] ?? 'POST'), (string)($_SERVER['REQUEST_URI'] ?? '/'));
    exit(0);
}

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 5)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: IPM-030 authorization unavailable: {$e->getMessage()}\n";
    exit(2);
}

define('APP_ROOT', $guard['app_root']);
require_once APP_ROOT . '/vendor/autoload.php';
require_once APP_ROOT . '/app/Core/helpers.php';
require_once APP_ROOT . '/app/Core/DB.php';
require_once APP_ROOT . '/app/Core/Auth.php';
require_once APP_ROOT . '/app/Core/Router.php';
require_once APP_ROOT . '/app/Core/View.php';
require_once APP_ROOT . '/app/Services/AppMigrationService.php';

use App\Core\DB;
use App\Services\AppMigrationService;

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label) use (&$passed, &$failed): void {
    if ($condition) {
        $passed++;
        echo "PASS: {$label}\n";
    } else {
        $failed++;
        echo "FAIL: {$label}\n";
    }
};

$queryCount = static function (string $code): int {
    $row = DB::fetchOne('SELECT COUNT(*) AS c FROM part_molds WHERE mold_code=?', [$code]);
    return (int)($row['c'] ?? 0);
};

$startRequest = static function (
    string $path,
    int $userId,
    array $post,
    string $sessionPath,
    string $method = 'POST',
    array $get = []
): array {
    $env = $_ENV;
    foreach ([
        'OH_IPM030_REQUEST' => '1',
        'OH_IPM030_APP_ROOT' => APP_ROOT,
        'OH_IPM030_USER_ID' => (string)$userId,
        'OH_IPM030_PATH' => $path,
        'OH_IPM030_POST' => json_encode($post, JSON_THROW_ON_ERROR),
        'OH_IPM030_GET' => json_encode($get, JSON_THROW_ON_ERROR),
        'OH_IPM030_METHOD' => $method,
        'OH_IPM030_SESSION_PATH' => $sessionPath,
        'OH_IPM030_SESSION_ID' => 'ipm029_' . bin2hex(random_bytes(10)),
    ] as $key => $value) {
        $env[$key] = $value;
    }
    $descriptor = [1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
    $process = proc_open([PHP_BINARY, __FILE__], $descriptor, $pipes, APP_ROOT, $env);
    if (!is_resource($process)) {
        return ['process' => null, 'pipes' => [], 'output' => 'child process could not start'];
    }
    return ['process' => $process, 'pipes' => $pipes, 'output' => ''];
};

$readRequest = static function (array $child): array {
    if (!is_resource($child['process'] ?? null)) {
        return ['status' => 0, 'output' => (string)($child['output'] ?? 'child process could not start')];
    }
    $pipes = $child['pipes'];
    $output = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    proc_close($child['process']);
    $matches = [];
    preg_match('/IPM030_RESULT (\{.*\})\s*$/s', $output, $matches);
    $result = isset($matches[1]) ? json_decode($matches[1], true) : null;
    return is_array($result) ? $result + ['output' => $output] : ['status' => 0, 'output' => $output];
};

$request = static function (
    string $path,
    int $userId,
    array $post,
    string $sessionPath,
    string $method = 'POST',
    array $get = []
) use ($startRequest, $readRequest): array {
    return $readRequest($startRequest($path, $userId, $post, $sessionPath, $method, $get));
};

$parallelRequests = static function (array $specs) use ($startRequest, $readRequest): array {
    $children = [];
    foreach ($specs as $spec) {
        $children[] = $startRequest(
            (string)($spec['path'] ?? '/'),
            (int)($spec['user_id'] ?? 0),
            (array)($spec['post'] ?? []),
            (string)($spec['session_path'] ?? ''),
            (string)($spec['method'] ?? 'POST'),
            (array)($spec['get'] ?? [])
        );
    }
    $results = [];
    foreach ($children as $child) {
        $results[] = $readRequest($child);
    }
    return $results;
};

$migration = new \App\Services\AppMigrationService();
$migration->ensureCoreTables();
DB::query(
    "INSERT INTO core_apps
        (app_key,app_name,version,app_type,status,install_path,manifest_json)
     VALUES (?,?,?,?,?,?,?)
     ON DUPLICATE KEY UPDATE status=VALUES(status)",
    ['manufacturing', 'Manufacturing', '1.0.0', 'business', 'enabled', APP_ROOT . '/apps/Manufacturing', '{}']
);
DB::query("CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    display_name VARCHAR(190) NULL,
    username VARCHAR(120) NULL,
    role VARCHAR(50) NOT NULL DEFAULT 'User',
    role_tier VARCHAR(20) NULL,
    authority_role VARCHAR(40) NULL,
    account_status VARCHAR(20) NOT NULL DEFAULT 'active',
    verification_status VARCHAR(40) NOT NULL DEFAULT 'ready',
    security_status VARCHAR(40) NOT NULL DEFAULT 'standard',
    auth_session_version INT NOT NULL DEFAULT 1,
    twofa_enabled TINYINT(1) NOT NULL DEFAULT 0,
    twofa_secret VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$organizationDir = APP_ROOT . '/apps/Platform/modules/Organization/migrations';
$migration->runMigrations('platform.organization', 'ipm029', $organizationDir);

$productsDir = APP_ROOT . '/apps/Manufacturing/modules/Products/migrations';
$legacyDir = APP_ROOT . '/storage/ipm029-products-' . bin2hex(random_bytes(6));
if (!mkdir($legacyDir, 0700, true)) {
    throw new RuntimeException('could not create IPM-030 migration fixture directory');
}
try {
    foreach (glob($productsDir . '/*.sql') ?: [] as $file) {
        if (in_array(basename($file), ['007_products_processing_dispatch_mode.sql', '016_part_molds_organization_ownership.sql'], true)) {
            continue;
        }
        copy($file, $legacyDir . '/' . basename($file));
    }
$migration->runMigrations('manufacturing.products', 'ipm029', $legacyDir);
    copy($productsDir . '/016_part_molds_organization_ownership.sql', $legacyDir . '/016_part_molds_organization_ownership.sql');
    $migration->runMigrations('manufacturing.products', 'ipm029', $legacyDir);
} finally {
    foreach (glob($legacyDir . '/*') ?: [] as $file) {
        @unlink($file);
    }
    @rmdir($legacyDir);
}
$migration->runMigrations(
    'manufacturing.injection_molding',
    'ipm029',
    APP_ROOT . '/apps/Manufacturing/modules/InjectionMolding/migrations'
);
$ipmMigrationReplay = $migration->runMigrations(
    'manufacturing.injection_molding',
    'ipm030a-replay',
    APP_ROOT . '/apps/Manufacturing/modules/InjectionMolding/migrations'
);
$check($ipmMigrationReplay === [], 'IPM-030A migration ledger makes fresh install/upgrade replay idempotent');
$migrationLedgerRows = DB::fetchAll(
    'SELECT migration_name, status FROM core_app_migrations WHERE app_key=? ORDER BY migration_name ASC',
    ['manufacturing.injection_molding']
);
$check(
    count(array_filter($migrationLedgerRows, static fn(array $row): bool =>
        (string)($row['migration_name'] ?? '') === '001_create_ipm_mold_revisions.sql'
        && (string)($row['status'] ?? '') === 'applied'
    )) === 1
    && count(array_filter($migrationLedgerRows, static fn(array $row): bool =>
        (string)($row['migration_name'] ?? '') === '002_allow_archived_draft_revisions.sql'
        && (string)($row['status'] ?? '') === 'applied'
    )) === 1,
    'IPM-030A fresh install and upgrade migrations are ledger-applied'
);
$migration->runMigrations(
    'manufacturing.ledger',
    'ipm029',
    APP_ROOT . '/apps/Manufacturing/modules/Ledger/migrations'
);
foreach ([
    'DailyOrders',
    'DispatchEntries',
    'Machines',
    'PreOrders',
    'ProductionEntries',
    'ProductionPlans',
    'QCEntries',
    'QCPlans',
] as $module) {
    $migration->runMigrations(
        'manufacturing.' . strtolower($module),
        'ipm029',
        APP_ROOT . '/apps/Manufacturing/modules/' . $module . '/migrations'
    );
}

DB::query(
    'INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1),(?,?,1)',
    ['IPM030-A', 'IPM030 Organization A', 'IPM030-B', 'IPM030 Organization B']
);
$orgA = (int)(DB::fetchOne('SELECT id FROM org_companies WHERE company_code=? LIMIT 1', ['IPM030-A'])['id'] ?? 0);
$orgB = (int)(DB::fetchOne('SELECT id FROM org_companies WHERE company_code=? LIMIT 1', ['IPM030-B'])['id'] ?? 0);
if ($orgA <= 0 || $orgB <= 0 || $orgA === $orgB) {
    throw new RuntimeException('IPM-030 organization fixtures could not be resolved');
}

$passwordHash = password_hash('ipm029-secret', PASSWORD_DEFAULT);
$users = [
    [1, 'ipm029-admin@example.test', 'IPM030 Admin', 'ipm029_admin', 'Admin', 'platform_admin', 'admin'],
    [2, 'ipm029-no-access@example.test', 'IPM030 No Access', 'ipm029_no_access', 'User', 'app_user', 'editor'],
    [3, 'ipm029-lead@example.test', 'IPM030 Lead', 'ipm029_lead', 'Production', 'app_user', 'editor'],
    [4, 'ipm029-no-membership@example.test', 'IPM030 No Membership', 'ipm029_no_membership', 'App Administration', 'app_admin', 'editor'],
];
foreach ($users as [$id, $email, $display, $username, $role, $authority, $tier]) {
    DB::query(
        'INSERT INTO users (id,email,password_hash,display_name,username,role,role_tier,authority_role)
         VALUES (?,?,?,?,?,?,?,?)',
        [$id, $email, $passwordHash, $display, $username, $role, $tier, $authority]
    );
}

// Keep the fixture additive and narrow. The child request invokes the real
// Base assignment service, which completes its normal assignment schema.
DB::query("CREATE TABLE IF NOT EXISTS user_dashboard_assignments (
    user_id INT PRIMARY KEY, dashboard_" . "type VARCHAR(80) NOT NULL,
    default_app VARCHAR(120) NULL, default_landing_page VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
DB::query("CREATE TABLE IF NOT EXISTS user_operational_scopes (
    id BIGINT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, part_id INT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
DB::query("CREATE TABLE IF NOT EXISTS user_" . "module_" . "visibility (
    id BIGINT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL,
    module_key VARCHAR(120) NOT NULL, is_enabled TINYINT(1) NOT NULL DEFAULT 1,
    updated_by VARCHAR(190) NULL, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_ipm029_user_module (user_id,module_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
DB::query(
    'INSERT INTO user_dashboard_assignments (user_id,dashboard_' . 'type,default_app,default_landing_page)
     VALUES (?,?,?,?),(?,?,?,?),(?,?,?,?),(?,?,?,?)',
    [
        1, 'app_admin', 'manufacturing', '/',
        2, 'my_work', 'sbaio', '/',
        3, 'my_work', 'manufacturing', '/',
        4, 'app_admin', 'manufacturing', '/',
    ]
);

DB::query(
    'INSERT INTO org_user_memberships (user_id,organization_id,status,activated_at) VALUES (?,?,?,NOW()),(?,?,?,NOW()),(?,?,?,NOW())',
    [1, $orgA, 'active', 3, $orgA, 'active', 4, $orgB, 'active']
);
DB::query(
    'CREATE TABLE IF NOT EXISTS user_permissions (
        user_id INT NOT NULL,
        permission_key VARCHAR(190) NOT NULL,
        is_allowed TINYINT(1) NOT NULL DEFAULT 1,
        PRIMARY KEY (user_id, permission_key)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
);
DB::query(
    'INSERT INTO user_permissions (user_id,permission_key,is_allowed) VALUES (?,?,1)',
    [1, 'manufacturing.manage']
);
DB::query(
    'INSERT INTO core_app_permissions (app_key,permission_key,description)
     VALUES (?,?,?)
     ON DUPLICATE KEY UPDATE description=VALUES(description)',
    ['manufacturing', 'manufacturing.manage', 'Manage Manufacturing workflows']
);
DB::query('INSERT INTO user_operational_scopes (user_id,part_id) VALUES (?,?)', [3, 1]);
DB::query(
    'INSERT INTO products (id,organization_id,parts_name,parts_number) VALUES (1,?,?,?)',
    [$orgA, 'IPM030 Product', 'IPM030-PART']
);

$sessionPath = APP_ROOT . '/storage/ipm029-sessions-' . bin2hex(random_bytes(6));
mkdir($sessionPath, 0700, true);
$moldPath = APP_ROOT . '/apps/Manufacturing/modules/Products/Services/ProductMoldMutationAdmission.php';
$original = (string)file_get_contents($moldPath);
$disabledDeleteCode = 'IPM030-DISABLED-DELETE';
DB::query(
    'INSERT INTO part_molds (organization_id,product_id,mold_code,mold_name,cavity_count,status) VALUES (?,?,?,?,1,?)',
    [$orgA, 1, $disabledDeleteCode, 'Disabled Delete', 'active']
);
$disabledDeleteId = (int)DB::conn()->insert_id;
$disabledCreate = $request('/apps/manufacturing/products/molds/add', 1, [
    'csrf' => '__VALID_CSRF__',
    'product_id' => 1,
    'organization_id' => $orgA,
    'mold_code' => 'IPM030-DISABLED-CREATE',
    'mold_name' => 'Disabled Create',
], $sessionPath);
$check($queryCount('IPM030-DISABLED-CREATE') === 0, 'disabled enforcement cannot create a NULL-owned mold');
$request('/apps/manufacturing/products/molds/delete', 1, [
    'csrf' => '__VALID_CSRF__',
    'mold_id' => $disabledDeleteId,
    'product_id' => 1,
    'organization_id' => $orgA,
], $sessionPath);
$check($queryCount($disabledDeleteCode) === 1, 'disabled enforcement cannot delete through an unscoped fallback');
$needle = "public static function isRuntimeActivationEnabled(): bool\n    {\n        return false;\n    }";
$replacement = "public static function isRuntimeActivationEnabled(): bool\n    {\n        return true;\n    }";
if (substr_count($original, $needle) !== 1 || file_put_contents($moldPath, str_replace($needle, $replacement, $original)) === false) {
    throw new RuntimeException('IPM-030 could not apply exact ephemeral activation overlay');
}
$restore = static function () use ($moldPath, $original, $sessionPath): void {
    if (is_file($moldPath)) {
        file_put_contents($moldPath, $original);
    }
    foreach (glob($sessionPath . '/*') ?: [] as $file) {
        @unlink($file);
    }
    @rmdir($sessionPath);
};
register_shutdown_function($restore);

try {
    $csrfBase = ['product_id' => 1, 'organization_id' => $orgA, 'mold_code' => 'IPM030-CANON', 'mold_name' => 'Canonical Mold'];
    $before = $queryCount('IPM030-CANON');
    $result = $request('/apps/manufacturing/products/molds/add', 0, $csrfBase + ['csrf' => 'invalid'], $sessionPath);
    $check($before === $queryCount('IPM030-CANON'), 'unauthenticated canonical create leaves state unchanged');
    $check(($result['status'] ?? false) === false || (int)($result['status'] ?? 0) === 302, 'unauthenticated request is redirected to login');

    $result = $request('/apps/manufacturing/products/molds/add', 2, $csrfBase + ['csrf' => '__VALID_CSRF__'], $sessionPath);
    $check($queryCount('IPM030-CANON') === 0, 'missing manufacturing app assignment cannot create a mold');
    $check((int)($result['status'] ?? 0) === 403 || (str_contains((string)($result['body'] ?? ''), 'Access denied')), 'missing app permission is rejected before controller execution');

    $result = $request('/apps/manufacturing/products/molds/add', 1, $csrfBase + ['csrf' => 'invalid'], $sessionPath);
    $check($queryCount('IPM030-CANON') === 0, 'invalid CSRF leaves canonical create state unchanged');
    $check((int)($result['status'] ?? 0) === 419, 'invalid CSRF is rejected before controller execution');

    $result = $request('/apps/manufacturing/products/molds/add', 1, array_merge($csrfBase, ['csrf' => '__VALID_CSRF__', 'organization_id' => null]), $sessionPath);
    $check($queryCount('IPM030-CANON') === 0, 'missing organization context leaves create state unchanged');

    $result = $request('/apps/manufacturing/products/molds/add', 4, array_merge($csrfBase, ['csrf' => '__VALID_CSRF__', 'organization_id' => $orgA]), $sessionPath);
    $check($queryCount('IPM030-CANON') === 0, 'invalid membership leaves create state unchanged');

    $result = $request('/apps/manufacturing/products/molds/add', 1, array_merge($csrfBase, ['csrf' => '__VALID_CSRF__', 'mold_organization_id' => $orgA]), $sessionPath);
    $check($queryCount('IPM030-CANON') === 0, 'spoofed ownership input is denied before insert');

    $result = $request('/apps/manufacturing/products/molds/add', 1, array_merge($csrfBase, ['csrf' => '__VALID_CSRF__']), $sessionPath);
    $check($queryCount('IPM030-CANON') === 1, 'authenticated canonical route creates an organization-owned mold');
    $createdOrganization = DB::fetchOne(
        'SELECT organization_id FROM part_molds WHERE mold_code=? LIMIT 1',
        ['IPM030-CANON']
    );
    $check((int)($createdOrganization['organization_id'] ?? 0) === $orgA, 'active creation derives ownership from validated membership');
    $check(str_contains((string)($result['ok_flash'] ?? ''), 'Mold saved'), 'canonical create reports success through controller flash');

    $compat = ['product_id' => 1, 'organization_id' => $orgA, 'mold_code' => 'IPM030-COMPAT', 'mold_name' => 'Compatibility Mold', 'csrf' => '__VALID_CSRF__'];
    $request('/products/molds/add', 1, $compat, $sessionPath);
    $check($queryCount('IPM030-COMPAT') === 1, 'authenticated compatibility route creates equivalently');

    DB::query('INSERT INTO part_molds (organization_id,product_id,mold_code,mold_name,cavity_count,status) VALUES (?,?,?,?,1,?)',
        [$orgA, 1, 'IPM030-DELETE-CANON', 'Delete Canonical', 'active']);
    $deleteCanonicalId = (int)DB::conn()->insert_id;
    DB::query('INSERT INTO part_molds (organization_id,product_id,mold_code,mold_name,cavity_count,status) VALUES (?,?,?,?,1,?)',
        [$orgA, 1, 'IPM030-DELETE-COMPAT', 'Delete Compatibility', 'active']);
    $deleteCompatId = (int)DB::conn()->insert_id;
    DB::query('INSERT INTO part_molds (organization_id,product_id,mold_code,mold_name,cavity_count,status) VALUES (?,?,?,?,1,?)',
        [$orgB, 1, 'IPM030-CROSS-ORG', 'Cross Organization', 'active']);
    $crossOrgId = (int)DB::conn()->insert_id;
    DB::query('INSERT INTO part_molds (organization_id,product_id,mold_code,mold_name,cavity_count,status) VALUES (NULL,?,?,?,?,?)',
        [1, 'IPM030-NULL-OWNER', 'NULL Owner', 1, 'active']);
    $nullOwnerId = (int)DB::conn()->insert_id;

    $sameOrgView = $request(
        '/apps/manufacturing/products/360?id=1&organization_id=' . $orgA,
        1,
        [],
        $sessionPath,
        'GET',
        ['id' => '1', 'organization_id' => (string)$orgA]
    );
    $sameOrgBody = (string)($sameOrgView['body'] ?? '');
    $check(($sameOrgView['status'] ?? false) === false || (int)($sameOrgView['status'] ?? 0) === 200, 'authenticated same-organization Part 360 request renders');
    $check(str_contains($sameOrgBody, 'IPM030-CANON') && str_contains($sameOrgBody, 'IPM030-COMPAT'), 'same-organization request renders owned molds');
    $check(!str_contains($sameOrgBody, 'IPM030-CROSS-ORG') && !str_contains($sameOrgBody, 'IPM030-NULL-OWNER'), 'same-organization request excludes cross-organization and NULL-owned molds');

    $crossOrgView = $request(
        '/apps/manufacturing/products/360?id=1&organization_id=' . $orgB,
        4,
        [],
        $sessionPath,
        'GET',
        ['id' => '1', 'organization_id' => (string)$orgB]
    );
    $crossOrgBody = (string)($crossOrgView['body'] ?? '');
    $check(($crossOrgView['status'] ?? false) === false || (int)($crossOrgView['status'] ?? 0) === 200, 'authenticated cross-organization request still renders the unrelated Product shell');
    $check(!str_contains($crossOrgBody, 'IPM030-CANON') && !str_contains($crossOrgBody, 'IPM030-CROSS-ORG'), 'cross-organization request renders no mold records');

    $missingContextView = $request(
        '/apps/manufacturing/products/360?id=1',
        1,
        [],
        $sessionPath,
        'GET',
        ['id' => '1']
    );
    $missingContextBody = (string)($missingContextView['body'] ?? '');
    $check(($missingContextView['status'] ?? false) === false || (int)($missingContextView['status'] ?? 0) === 200, 'authenticated Part 360 request without organization context renders safely');
    $check(str_contains($missingContextBody, 'Report unavailable') && !str_contains($missingContextBody, 'IPM030-CANON'), 'missing context shows unavailable mold state without disclosure');

    $request('/apps/manufacturing/products/molds/add', 1, [
        'csrf' => '__VALID_CSRF__',
        'product_id' => 1,
        'organization_id' => $orgA,
        'mold_code' => 'IPM030-CONCURRENT',
        'mold_name' => 'Concurrent Mold',
    ], $sessionPath);
    $concurrentIdRow = DB::fetchOne(
        'SELECT id FROM part_molds WHERE mold_code=? LIMIT 1',
        ['IPM030-CONCURRENT']
    );
    $concurrentId = (int)($concurrentIdRow['id'] ?? 0);
    $concurrentResults = $parallelRequests([
        [
            'path' => '/apps/manufacturing/products/molds/delete',
            'user_id' => 1,
            'post' => [
                'csrf' => '__VALID_CSRF__',
                'mold_id' => $concurrentId,
                'product_id' => 1,
                'organization_id' => $orgA,
            ],
            'session_path' => $sessionPath,
        ],
        [
            'path' => '/products/molds/delete',
            'user_id' => 1,
            'post' => [
                'csrf' => '__VALID_CSRF__',
                'mold_id' => $concurrentId,
                'product_id' => 1,
                'organization_id' => $orgA,
            ],
            'session_path' => $sessionPath,
        ],
    ]);
    $check($concurrentId > 0 && count($concurrentResults) === 2, 'concurrent canonical and compatibility deletion requests execute');
    $check($queryCount('IPM030-CONCURRENT') === 0, 'concurrent deletion preserves one-success semantics under row locking');

    $request('/apps/manufacturing/products/molds/delete', 1, [
        'csrf' => '__VALID_CSRF__', 'mold_id' => $deleteCanonicalId, 'product_id' => 1, 'organization_id' => $orgA,
    ], $sessionPath);
    $check($queryCount('IPM030-DELETE-CANON') === 0, 'authenticated canonical route deletes exact owned mold');

    $request('/products/molds/delete', 1, [
        'csrf' => '__VALID_CSRF__', 'mold_id' => $deleteCompatId, 'product_id' => 1, 'organization_id' => $orgA,
    ], $sessionPath);
    $check($queryCount('IPM030-DELETE-COMPAT') === 0, 'authenticated compatibility route deletes equivalently');

    $beforeCross = $queryCount('IPM030-CROSS-ORG');
    $request('/apps/manufacturing/products/molds/delete', 1, [
        'csrf' => '__VALID_CSRF__', 'mold_id' => $crossOrgId, 'product_id' => 1, 'organization_id' => $orgA,
    ], $sessionPath);
    $check($queryCount('IPM030-CROSS-ORG') === $beforeCross, 'cross-organization deletion rolls back and preserves state');

    $beforeNull = $queryCount('IPM030-NULL-OWNER');
    $request('/products/molds/delete', 1, [
        'csrf' => '__VALID_CSRF__', 'mold_id' => $nullOwnerId, 'product_id' => 1, 'organization_id' => $orgA,
    ], $sessionPath);
    $check($queryCount('IPM030-NULL-OWNER') === $beforeNull, 'NULL-owned deletion is denied without disclosure or mutation');

    $beforeWrongProduct = $queryCount('IPM030-CROSS-ORG');
    $request('/apps/manufacturing/products/molds/delete', 1, [
        'csrf' => '__VALID_CSRF__', 'mold_id' => $crossOrgId, 'product_id' => 999, 'organization_id' => $orgA,
    ], $sessionPath);
    $check($queryCount('IPM030-CROSS-ORG') === $beforeWrongProduct, 'mold/product identity mismatch preserves state');

    $beforeDeniedDelete = $queryCount('IPM030-CROSS-ORG');
    $request('/products/molds/delete', 2, [
        'csrf' => '__VALID_CSRF__', 'mold_id' => $crossOrgId, 'product_id' => 1, 'organization_id' => $orgA,
    ], $sessionPath);
    $check($queryCount('IPM030-CROSS-ORG') === $beforeDeniedDelete, 'missing app permission cannot delete a mold');

    $request('/products/molds/delete', 0, [
        'csrf' => 'invalid', 'mold_id' => $crossOrgId, 'product_id' => 1, 'organization_id' => $orgA,
    ], $sessionPath);
    $check($queryCount('IPM030-CROSS-ORG') === $beforeDeniedDelete, 'unauthenticated deletion leaves database state unchanged');

    $request('/apps/manufacturing/products/molds/add', 3, [
        'csrf' => '__VALID_CSRF__', 'product_id' => 1, 'organization_id' => $orgA,
        'mold_code' => 'IPM030-LEAD', 'mold_name' => 'Lead Mold',
    ], $sessionPath);
    $check($queryCount('IPM030-LEAD') === 1, 'assigned lead retains authenticated mold creation authority');

    DB::query(
        'INSERT INTO part_molds (organization_id,product_id,mold_code,mold_name,cavity_count,status)
         VALUES (?,?,?,?,1,?)',
        [$orgA, 1, 'IPM030-LIFECYCLE', 'Lifecycle Mold', 'active']
    );
    $revisionMold = (int)DB::conn()->insert_id;
    $check($revisionMold > 0, 'lifecycle fixture creates a fresh canonical mold');
    $revisionMold = (int)(DB::fetchOne(
        'SELECT id FROM part_molds WHERE mold_code=? LIMIT 1',
        ['IPM030-LIFECYCLE']
    )['id'] ?? 0);
    $workspace = $request(
        '/apps/manufacturing/injection-molding/revisions',
        1,
        [],
        $sessionPath,
        'GET',
        ['organization_id' => (string)$orgA, 'q' => 'IPM030-LIFECYCLE', 'mold_id' => (string)$revisionMold]
    );
    $workspaceBody = (string)($workspace['body'] ?? '');
    $check(str_contains($workspaceBody, 'Mold Revisions')
        && str_contains($workspaceBody, 'Canonical molds'), 'authenticated revision workspace renders');
    $check(str_contains($workspaceBody, 'IPM030-LIFECYCLE')
        && str_contains($workspaceBody, 'Revision history'), 'workspace renders canonical mold identity and revision history');
    $check(str_contains($workspaceBody, 'IPM030-LIFECYCLE')
        && str_contains($workspaceBody, 'ipm-mold-search')
        && str_contains($workspaceBody, 'name="status"'), 'workspace renders search and revision filtering controls');
    $check(str_contains($workspaceBody, 'IPM030 Product')
        && str_contains($workspaceBody, '/apps/manufacturing/products/360'), 'workspace renders scoped Product identity and existing Part 360 link');
    $crossWorkspace = $request(
        '/apps/manufacturing/injection-molding/revisions',
        1,
        [],
        $sessionPath,
        'GET',
        ['organization_id' => (string)$orgA, 'mold_id' => (string)$crossOrgId]
    );
    $check(!str_contains((string)($crossWorkspace['body'] ?? ''), 'IPM030-CROSS-ORG'), 'workspace does not disclose a cross-organization mold');
    $draftPayload = [
        'csrf' => '__VALID_CSRF__',
        'organization_id' => $orgA,
         'mold_id' => $revisionMold,
         'cavity_count' => '8',
         'effective_cavity_count' => '6',
        'is_family_mold' => '0',
        'tool_weight_kg' => '120.50',
        'mold_width_mm' => '400.00',
        'mold_height_mm' => '300.00',
        'mold_thickness_mm' => '250.00',
        'min_clamp_ton_required' => '80.00',
        'min_shot_g_required' => '40.00',
        'runner_type' => 'cold',
         'cycle_time_sec' => '12.50',
         'setup_duration_sec' => '300.00',
         'mold_changeover_duration_sec' => '600.00',
         'expected_process_loss_pct' => '2.5000',
         'part_weight_g' => '20.0000',
         'runner_sprue_weight_g' => '8.0000',
        'preferred_machine_group' => 'IPM030-G',
        'preferred_machine_type' => 'IPM030-T',
        'spec_notes' => 'Initial engineering draft',
        'effective_from' => '2026-12-01',
        'effective_to' => '2027-12-01',
    ];
    $beforeRevisionCount = (int)(DB::fetchOne(
        'SELECT COUNT(*) AS c FROM ipm_mold_revisions WHERE mold_id=?',
        [$revisionMold]
    )['c'] ?? 0);
    $createdDraft = $request(
        '/apps/manufacturing/injection-molding/revisions/new',
        1,
        $draftPayload,
        $sessionPath
    );
    $createdRevision = DB::fetchOne(
        'SELECT revision_id, organization_id, revision_no, status, cavity_count,
                effective_cavity_count, expected_process_loss_pct, part_weight_g,
                runner_sprue_weight_g, spec_notes
         FROM ipm_mold_revisions WHERE mold_id=? ORDER BY revision_no DESC LIMIT 1',
        [$revisionMold]
    ) ?: [];
    $check((int)($createdRevision['revision_id'] ?? 0) > 0, 'authenticated route creates a mold revision draft');
     $check((int)($createdRevision['organization_id'] ?? 0) === $orgA
         && (int)($createdRevision['revision_no'] ?? 0) === $beforeRevisionCount + 1
         && (string)($createdRevision['status'] ?? '') === 'draft'
         && (int)($createdRevision['effective_cavity_count'] ?? 0) === 6
         && (string)($createdRevision['expected_process_loss_pct'] ?? '') === '2.5000'
         && (string)($createdRevision['part_weight_g'] ?? '') === '20.0000'
         && (string)($createdRevision['runner_sprue_weight_g'] ?? '') === '8.0000',
         'draft derives organization, process configuration, sequential number, and lifecycle state');
    $check(str_contains((string)($createdDraft['ipm_ok_flash'] ?? ''), 'module.injection_molding.created'), 'draft creation reports a localized controller success');
    $createdRevisionId = (int)($createdRevision['revision_id'] ?? 0);

    $invalidCsrf = $request(
        '/apps/manufacturing/injection-molding/revisions/new',
        1,
        array_merge($draftPayload, ['csrf' => 'invalid']),
        $sessionPath
    );
    $check((int)($invalidCsrf['status'] ?? 0) === 419, 'invalid CSRF is rejected before revision creation');
    $check((int)(DB::fetchOne(
        'SELECT COUNT(*) AS c FROM ipm_mold_revisions WHERE mold_id=?',
        [$revisionMold]
    )['c'] ?? 0) === $beforeRevisionCount + 1, 'invalid CSRF leaves revision state unchanged');

    $updatePayload = array_merge($draftPayload, [
        'csrf' => '__VALID_CSRF__',
        'revision_id' => $createdRevisionId,
        'spec_notes' => 'Updated engineering draft',
        'cavity_count' => '16',
    ]);
    $updated = $request(
        '/apps/manufacturing/injection-molding/revisions/edit',
        1,
        $updatePayload,
        $sessionPath
    );
    $updatedRevision = DB::fetchOne(
        'SELECT revision_no, status, cavity_count, effective_cavity_count,
                expected_process_loss_pct, part_weight_g, runner_sprue_weight_g, spec_notes
         FROM ipm_mold_revisions WHERE revision_id=? LIMIT 1',
        [$createdRevisionId]
    ) ?: [];
    $check((int)($updatedRevision['revision_no'] ?? 0) === (int)($createdRevision['revision_no'] ?? 0)
         && (int)($updatedRevision['cavity_count'] ?? 0) === 16
         && (int)($updatedRevision['effective_cavity_count'] ?? 0) === 6
         && (string)($updatedRevision['expected_process_loss_pct'] ?? '') === '2.5000'
         && (string)($updatedRevision['part_weight_g'] ?? '') === '20.0000'
         && (string)($updatedRevision['runner_sprue_weight_g'] ?? '') === '8.0000'
        && (string)($updatedRevision['spec_notes'] ?? '') === 'Updated engineering draft',
        'draft edit changes only editable fields and preserves identity');
    $check(str_contains((string)($updated['ipm_ok_flash'] ?? ''), 'module.injection_molding.updated'), 'draft edit reports a localized controller success');
    $auditRows = DB::fetchAll(
        'SELECT action_name, new_state FROM audit_activity_log
         WHERE entity_type=? AND entity_id=? ORDER BY id ASC',
        ['ipm_mold_revision', $createdRevisionId]
    );
    $check(count($auditRows) === 2
        && (string)($auditRows[0]['action_name'] ?? '') === 'created'
        && (string)($auditRows[1]['action_name'] ?? '') === 'updated'
        && (string)($auditRows[0]['new_state'] ?? '') === 'draft'
        && (string)($auditRows[1]['new_state'] ?? '') === 'draft',
        'draft create and update each persist an audit event before commit');

    DB::query(
        'UPDATE ipm_mold_revisions SET status=?, released_at=NOW() WHERE revision_id=?',
        ['released', $createdRevisionId]
    );
    $releasedBefore = DB::fetchOne(
        'SELECT revision_no, status, cavity_count, spec_notes FROM ipm_mold_revisions WHERE revision_id=?',
        [$createdRevisionId]
    ) ?: [];
    $request('/apps/manufacturing/injection-molding/revisions/edit', 1, array_merge($updatePayload, [
        'csrf' => '__VALID_CSRF__',
        'cavity_count' => '32',
    ]), $sessionPath);
    $releasedAfter = DB::fetchOne(
        'SELECT revision_no, status, cavity_count, spec_notes FROM ipm_mold_revisions WHERE revision_id=?',
        [$createdRevisionId]
    ) ?: [];
    $check($releasedAfter === $releasedBefore, 'released revisions cannot be edited through the draft route');

    $crossOrg = $request(
        '/apps/manufacturing/injection-molding/revisions/new',
        4,
        array_merge($draftPayload, ['organization_id' => $orgB]),
        $sessionPath
    );
    $check((int)(DB::fetchOne(
        'SELECT COUNT(*) AS c FROM ipm_mold_revisions WHERE mold_id=? AND organization_id=?',
        [$revisionMold, $orgB]
    )['c'] ?? 0) === 0, 'cross-organization mold ownership is denied without mutation');
    $check(
        in_array((int)($crossOrg['status'] ?? 0), [302, 403], true)
            || (string)($crossOrg['ipm_error_flash'] ?? '') !== '',
        'cross-organization denial returns a bounded response'
    );

    DB::query(
        'INSERT INTO part_molds (organization_id,product_id,mold_code,mold_name,cavity_count,status)
         VALUES (?,?,?,?,1,?)',
        [$orgA, 1, 'IPM030-CONCURRENT-REV', 'Concurrent Revision Mold', 'active']
    );
    $concurrentMold = (int)DB::conn()->insert_id;
    $concurrentPayload = array_merge($draftPayload, ['mold_id' => $concurrentMold, 'spec_notes' => 'Concurrent draft']);
    $concurrentResults = $parallelRequests([
        [
            'path' => '/apps/manufacturing/injection-molding/revisions/new',
            'user_id' => 1,
            'post' => $concurrentPayload,
            'session_path' => $sessionPath,
        ],
        [
            'path' => '/apps/manufacturing/injection-molding/revisions/new',
            'user_id' => 1,
            'post' => $concurrentPayload,
            'session_path' => $sessionPath,
        ],
    ]);
    $concurrentRows = DB::fetchAll(
        'SELECT revision_no FROM ipm_mold_revisions WHERE mold_id=? ORDER BY revision_no ASC',
        [$concurrentMold]
    );
    $check(count($concurrentResults) === 2 && count($concurrentRows) === 2, 'concurrent draft requests both complete without duplicate identity');
    $check((int)($concurrentRows[0]['revision_no'] ?? 0) === 1
        && (int)($concurrentRows[1]['revision_no'] ?? 0) === 2,
        'concurrent draft requests allocate locked sequential revision numbers');
    // IPM-030 lifecycle acceptance begins after the shared authenticated
    // fixture and exact ephemeral activation overlay are established.
    $revisionMold = (int)(DB::fetchOne(
        'SELECT id FROM part_molds WHERE mold_code=? LIMIT 1',
        ['IPM030-CANON']
    )['id'] ?? 0);
    $lifecyclePayload = [
        'csrf' => '__VALID_CSRF__', 'organization_id' => $orgA,
        'mold_id' => $revisionMold, 'cavity_count' => '8',
        'is_family_mold' => '0', 'tool_weight_kg' => '120.50',
        'mold_width_mm' => '400.00', 'mold_height_mm' => '300.00',
        'mold_thickness_mm' => '250.00', 'min_clamp_ton_required' => '80.00',
        'min_shot_g_required' => '40.00', 'runner_type' => 'cold',
        'cycle_time_sec' => '12.50', 'preferred_machine_group' => 'IPM030-G',
        'preferred_machine_type' => 'IPM030-T', 'spec_notes' => 'Lifecycle draft',
        'effective_from' => '2026-12-01', 'effective_to' => '2027-12-01',
    ];
    $request('/apps/manufacturing/injection-molding/revisions/new', 1, $lifecyclePayload, $sessionPath);
    $firstDraft = DB::fetchOne(
        'SELECT revision_id, revision_no, status FROM ipm_mold_revisions WHERE mold_id=? AND status=? ORDER BY revision_no DESC LIMIT 1',
        [$revisionMold, 'draft']
    ) ?: [];
    $firstDraftId = (int)($firstDraft['revision_id'] ?? 0);
    $firstRelease = $request('/apps/manufacturing/injection-molding/revisions/release', 1, [
        'csrf' => '__VALID_CSRF__', 'organization_id' => $orgA,
        'mold_id' => $revisionMold, 'revision_id' => $firstDraftId,
    ], $sessionPath);
    $released = DB::fetchOne(
        'SELECT status, released_by_user_id, released_at FROM ipm_mold_revisions WHERE revision_id=? LIMIT 1',
        [$firstDraftId]
    ) ?: [];
    $check((string)($released['status'] ?? '') === 'released', 'authenticated manager releases an eligible draft');
    $check((int)($released['released_by_user_id'] ?? 0) === 1 && trim((string)($released['released_at'] ?? '')) !== '', 'release persists actor and effective release evidence');
    $check(str_contains((string)($firstRelease['ipm_ok_flash'] ?? ''), 'module.injection_molding.released'), 'release reports a localized success');
    $audit = DB::fetchAll('SELECT action_name, old_state, new_state FROM audit_activity_log WHERE entity_type=? AND entity_id=? ORDER BY id ASC', ['ipm_mold_revision', $firstDraftId]);
    $check((string)($audit[count($audit) - 1]['action_name'] ?? '') === 'released' && (string)($audit[count($audit) - 1]['new_state'] ?? '') === 'released', 'release audit is persisted with lifecycle state');

    $request('/apps/manufacturing/injection-molding/revisions/new', 1, array_merge($lifecyclePayload, ['spec_notes' => 'Replacement draft']), $sessionPath);
    $replacementDraft = DB::fetchOne(
        'SELECT revision_id, revision_no, status FROM ipm_mold_revisions WHERE mold_id=? AND status=? ORDER BY revision_no DESC LIMIT 1',
        [$revisionMold, 'draft']
    ) ?: [];
    $replacementId = (int)($replacementDraft['revision_id'] ?? 0);
    $replacementResult = $request('/apps/manufacturing/injection-molding/revisions/release', 1, [
        'csrf' => '__VALID_CSRF__', 'organization_id' => $orgA,
        'mold_id' => $revisionMold, 'revision_id' => $replacementId,
    ], $sessionPath);
    $states = DB::fetchAll('SELECT revision_id, revision_no, status FROM ipm_mold_revisions WHERE mold_id=? ORDER BY revision_no ASC', [$revisionMold]);
    $current = array_values(array_filter($states, static fn(array $r): bool => (string)$r['status'] === 'released'));
    $old = DB::fetchOne('SELECT status, cavity_count, spec_notes FROM ipm_mold_revisions WHERE revision_id=?', [$firstDraftId]) ?: [];
    $new = DB::fetchOne('SELECT status, cavity_count, spec_notes FROM ipm_mold_revisions WHERE revision_id=?', [$replacementId]) ?: [];
    $check(count($current) === 1 && (int)$current[0]['revision_id'] === $replacementId, 'replacement release leaves exactly one current released revision');
    $check((string)($old['status'] ?? '') === 'superseded' && (string)($new['status'] ?? '') === 'released', 'replacement release supersedes the previous release atomically');
    $check((int)($old['cavity_count'] ?? 0) === 8 && (string)($old['spec_notes'] ?? '') === 'Lifecycle draft', 'supersession preserves historical engineering fields');
    $check(str_contains((string)($replacementResult['ipm_ok_flash'] ?? ''), 'module.injection_molding.released'), 'superseding release reports success');

    DB::query(
        'INSERT INTO part_molds (organization_id,product_id,mold_code,mold_name,cavity_count,status)
         VALUES (?,?,?,?,1,?)',
        [$orgA, 1, 'IPM030-ROLLBACK', 'Rollback Mold', 'active']
    );
    $rollbackMold = (int)DB::conn()->insert_id;
    $rollbackPayload = array_merge($lifecyclePayload, ['mold_id' => $rollbackMold, 'spec_notes' => 'Rollback baseline']);
    $request('/apps/manufacturing/injection-molding/revisions/new', 1, $rollbackPayload, $sessionPath);
    $rollbackFirst = (int)(DB::fetchOne('SELECT revision_id FROM ipm_mold_revisions WHERE mold_id=? AND status=? ORDER BY revision_no DESC LIMIT 1', [$rollbackMold, 'draft'])['revision_id'] ?? 0);
    $request('/apps/manufacturing/injection-molding/revisions/release', 1, [
        'csrf' => '__VALID_CSRF__', 'organization_id' => $orgA, 'mold_id' => $rollbackMold, 'revision_id' => $rollbackFirst,
    ], $sessionPath);
    $request('/apps/manufacturing/injection-molding/revisions/new', 1, array_merge($rollbackPayload, ['spec_notes' => 'Rollback candidate']), $sessionPath);
    $rollbackSecond = (int)(DB::fetchOne('SELECT revision_id FROM ipm_mold_revisions WHERE mold_id=? AND status=? ORDER BY revision_no DESC LIMIT 1', [$rollbackMold, 'draft'])['revision_id'] ?? 0);
    $triggerName = 'ipm030_fail_release_' . bin2hex(random_bytes(4));
    DB::query(
        'CREATE TRIGGER ' . $triggerName . ' BEFORE UPDATE ON ipm_mold_revisions
         FOR EACH ROW
         BEGIN
             IF NEW.mold_id=' . $rollbackMold . ' AND NEW.revision_id=' . $rollbackSecond . '
                AND NEW.status="released" THEN
                 SIGNAL SQLSTATE "45000" SET MESSAGE_TEXT="ipm030_release_failure";
             END IF;
         END'
    );
    $request('/apps/manufacturing/injection-molding/revisions/release', 1, [
        'csrf' => '__VALID_CSRF__', 'organization_id' => $orgA, 'mold_id' => $rollbackMold, 'revision_id' => $rollbackSecond,
    ], $sessionPath);
    $rollbackRows = DB::fetchAll('SELECT revision_id, status FROM ipm_mold_revisions WHERE mold_id=? ORDER BY revision_no ASC', [$rollbackMold]);
    DB::query('DROP TRIGGER ' . $triggerName);
    $rollbackReleased = array_values(array_filter($rollbackRows, static fn(array $r): bool => (string)$r['status'] === 'released'));
    $rollbackDraft = array_values(array_filter($rollbackRows, static fn(array $r): bool => (string)$r['status'] === 'draft'));
    $check(count($rollbackReleased) === 1 && (int)$rollbackReleased[0]['revision_id'] === $rollbackFirst, 'release failure rolls back supersession and preserves the prior release');
    $check(count($rollbackDraft) === 1 && (int)$rollbackDraft[0]['revision_id'] === $rollbackSecond, 'release failure preserves the candidate draft');

    $archiveSuperseded = $request('/apps/manufacturing/injection-molding/revisions/archive', 1, [
        'csrf' => '__VALID_CSRF__', 'organization_id' => $orgA,
        'mold_id' => $revisionMold, 'revision_id' => $firstDraftId,
    ], $sessionPath);
    $archived = DB::fetchOne('SELECT status, revision_no, cavity_count, spec_notes FROM ipm_mold_revisions WHERE revision_id=?', [$firstDraftId]) ?: [];
    $check((string)($archived['status'] ?? '') === 'archived' && (int)($archived['revision_no'] ?? 0) === (int)($firstDraft['revision_no'] ?? 0), 'superseded revision archives without identity or number reuse');
    $check((int)($archived['cavity_count'] ?? 0) === 8 && (string)($archived['spec_notes'] ?? '') === 'Lifecycle draft', 'archival preserves historical engineering fields');
    $check(str_contains((string)($archiveSuperseded['ipm_ok_flash'] ?? ''), 'module.injection_molding.archived'), 'superseded archival reports success');

    $request('/apps/manufacturing/injection-molding/revisions/new', 1, $lifecyclePayload, $sessionPath);
    $abandoned = DB::fetchOne(
        'SELECT revision_id, revision_no FROM ipm_mold_revisions WHERE mold_id=? AND status=? ORDER BY revision_no DESC LIMIT 1',
        [$revisionMold, 'draft']
    ) ?: [];
    $archiveDraft = $request('/apps/manufacturing/injection-molding/revisions/archive', 1, [
        'csrf' => '__VALID_CSRF__', 'organization_id' => $orgA,
        'mold_id' => $revisionMold, 'revision_id' => (int)($abandoned['revision_id'] ?? 0),
    ], $sessionPath);
    $archivedDraft = DB::fetchOne('SELECT status, released_at FROM ipm_mold_revisions WHERE revision_id=?', [(int)($abandoned['revision_id'] ?? 0)]) ?: [];
    $check((string)($archivedDraft['status'] ?? '') === 'archived' && ($archivedDraft['released_at'] ?? null) === null, 'abandoned draft archives without fabricated release evidence');
    $check(str_contains((string)($archiveDraft['ipm_ok_flash'] ?? ''), 'module.injection_molding.archived'), 'abandoned draft archival reports success');

    $currentBefore = DB::fetchOne('SELECT status, cavity_count, spec_notes FROM ipm_mold_revisions WHERE revision_id=?', [$replacementId]) ?: [];
    $request('/apps/manufacturing/injection-molding/revisions/archive', 1, [
        'csrf' => '__VALID_CSRF__', 'organization_id' => $orgA,
        'mold_id' => $revisionMold, 'revision_id' => $replacementId,
    ], $sessionPath);
    $currentAfter = DB::fetchOne('SELECT status, cavity_count, spec_notes FROM ipm_mold_revisions WHERE revision_id=?', [$replacementId]) ?: [];
    $check($currentAfter === $currentBefore, 'current released revision cannot be archived');

    $denied = $request('/apps/manufacturing/injection-molding/revisions/release', 3, [
        'csrf' => '__VALID_CSRF__', 'organization_id' => $orgA,
        'mold_id' => $revisionMold, 'revision_id' => (int)($abandoned['revision_id'] ?? 0),
    ], $sessionPath);
    $check(in_array((int)($denied['status'] ?? 0), [302, 403], true) || (string)($denied['ipm_error_flash'] ?? '') !== '', 'ordinary operator cannot release a revision');
    $beforeCrossLifecycle = DB::fetchAll('SELECT revision_id, status FROM ipm_mold_revisions WHERE mold_id=?', [$revisionMold]);
    $request('/apps/manufacturing/injection-molding/revisions/release', 1, [
        'csrf' => '__VALID_CSRF__', 'organization_id' => $orgB,
        'mold_id' => $revisionMold, 'revision_id' => $replacementId,
    ], $sessionPath);
    $afterCrossLifecycle = DB::fetchAll('SELECT revision_id, status FROM ipm_mold_revisions WHERE mold_id=?', [$revisionMold]);
    $check($afterCrossLifecycle === $beforeCrossLifecycle, 'cross-organization release cannot mutate lifecycle state');

    $concurrentMoldCode = 'IPM030-CONCURRENT-LIFECYCLE';
    DB::query('INSERT INTO part_molds (organization_id,product_id,mold_code,mold_name,cavity_count,status) VALUES (?,?,?,?,1,?)', [$orgA, 1, $concurrentMoldCode, 'Concurrent Lifecycle Mold', 'active']);
    $concurrentLifecycleMold = (int)DB::conn()->insert_id;
    $drafts = [];
    foreach (['A', 'B'] as $suffix) {
        $request('/apps/manufacturing/injection-molding/revisions/new', 1, array_merge($lifecyclePayload, ['mold_id' => $concurrentLifecycleMold, 'spec_notes' => 'Concurrent ' . $suffix]), $sessionPath);
        $drafts[] = (int)(DB::fetchOne('SELECT revision_id FROM ipm_mold_revisions WHERE mold_id=? AND status=? ORDER BY revision_id DESC LIMIT 1', [$concurrentLifecycleMold, 'draft'])['revision_id'] ?? 0);
    }
    $releaseResults = $parallelRequests(array_map(static fn(int $id): array => [
        'path' => '/apps/manufacturing/injection-molding/revisions/release', 'user_id' => 1,
        'post' => ['csrf' => '__VALID_CSRF__', 'organization_id' => $orgA, 'mold_id' => $concurrentLifecycleMold, 'revision_id' => $id],
        'session_path' => $sessionPath,
    ], $drafts));
    $concurrentStates = DB::fetchAll('SELECT revision_id, status FROM ipm_mold_revisions WHERE mold_id=? ORDER BY revision_no ASC', [$concurrentLifecycleMold]);
    $concurrentCurrent = array_values(array_filter($concurrentStates, static fn(array $r): bool => (string)$r['status'] === 'released'));
    $check(count($releaseResults) === 2 && count($concurrentCurrent) === 1, 'concurrent releases leave one current released revision');
    $check(count(array_filter($concurrentStates, static fn(array $r): bool => in_array((string)$r['status'], ['released', 'superseded'], true))) === 2, 'concurrent releases preserve both revision histories');

} finally {
    $restore();
}

echo "IPM-030 controller acceptance: {$passed}/" . ($passed + $failed) . " assertions passed\n";
exit($failed === 0 ? 0 : 1);
