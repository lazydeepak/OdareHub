<?php
declare(strict_types=1);

/**
 * Governed disposable-database independence qualification (Pass 231).
 * With no products table (Manufacturing absent at the data layer),
 * the Catalog read contract degrades to empty/null. After the
 * Catalog-owned migration creates the master, org-scoped labels
 * exclude foreign organizations, admin-utility reads work, and the
 * Manufacturing class is a compatibility shim over the Catalog seam.
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: catalog independence authorization unavailable: {$e->getMessage()}\n";
    exit(2);
}

define('APP_ROOT', $guard['app_root']);
require_once APP_ROOT . '/vendor/autoload.php';

$_SESSION = [];
\App\Core\Auth::bootSession();

use App\Core\DB;
use App\Services\AppMigrationService;

require_once APP_ROOT . '/apps/Catalog/Services/ProductReadService.php';
require_once APP_ROOT . '/apps/Catalog/Services/ProductWriteService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/Products/Services/ProductReadService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/Products/Services/ProductCreationService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/Products/Services/ProductOrganizationScope.php';

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label, string $detail = '') use (&$passed, &$failed): void {
    echo ($condition ? 'PASS ' : 'FAIL ') . $label . ($detail !== '' ? ": {$detail}" : '') . "\n";
    $condition ? $passed++ : $failed++;
};

$migration = new AppMigrationService();
$migration->ensureCoreTables();
DB::query("CREATE TABLE IF NOT EXISTS users (id INT AUTO_INCREMENT PRIMARY KEY, email VARCHAR(190) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL DEFAULT '', display_name VARCHAR(190) NULL, username VARCHAR(190) NULL, role VARCHAR(50) NOT NULL DEFAULT 'User', authority_role VARCHAR(50) NULL, role_tier VARCHAR(50) NULL, account_status VARCHAR(30) NOT NULL DEFAULT 'active', twofa_enabled TINYINT(1) NOT NULL DEFAULT 0, twofa_secret VARCHAR(255) NULL, auth_session_version INT NOT NULL DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$migration->runMigrations('platform.organization', 'qualification', APP_ROOT . '/apps/Platform/modules/Organization/migrations');

// products table intentionally absent (Manufacturing-absent simulation).
$check(\Apps\Catalog\Services\ProductReadService::activeProductOptions() === [], 'catalog options degrade to [] without products table');
$check(\Apps\Catalog\Services\ProductReadService::labelsByIds([1], 1) === [], 'catalog labels degrade to [] without products table');
$check(\Apps\Catalog\Services\ProductReadService::findAnyById(1) === null, 'catalog findAnyById null without products table');
$check(\Apps\Catalog\Services\ProductReadService::countActiveProducts() === null, 'catalog count null without products table');

// Catalog-owned schema creation.
$migrationSql = (string)file_get_contents(APP_ROOT . '/apps/Catalog/migrations/001_products_master.sql');
$migrationSql = trim((string)preg_replace('/^--.*$/m', '', $migrationSql));
foreach (array_filter(array_map('trim', explode(';', $migrationSql))) as $statement) {
    if ($statement !== '') {
        DB::query($statement);
    }
}

$suffix = bin2hex(random_bytes(4));
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', ['CATA-' . $suffix, 'Catalog A']);
$orgA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', ['CATB-' . $suffix, 'Catalog B']);
$orgB = (int)DB::conn()->insert_id;

DB::query('INSERT INTO products (organization_id, parts_name, parts_number, is_active) VALUES (?,?,?,1)', [$orgA, 'Catalog Part A', 'CPA-' . $suffix]);
$productA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO products (organization_id, parts_name, parts_number, is_active) VALUES (?,?,?,1)', [$orgB, 'Catalog Part B', 'CPB-' . $suffix]);
$productB = (int)DB::conn()->insert_id;
DB::query('INSERT INTO products (organization_id, parts_name, parts_number, is_active) VALUES (NULL,?,?,1)', ['Legacy Part', 'CPL-' . $suffix]);
$productLegacy = (int)DB::conn()->insert_id;

$labelsA = \Apps\Catalog\Services\ProductReadService::labelsByIds([$productA, $productB, $productLegacy], $orgA);
$check(isset($labelsA[$productA]) && !isset($labelsA[$productB]) && isset($labelsA[$productLegacy]), 'org-scoped labels include own + legacy, exclude foreign org', json_encode(array_keys($labelsA)));
$check(\Apps\Catalog\Services\ProductReadService::findAnyById($productB) !== null, 'admin-utility findAnyById resolves any-org product');
$check(count(\Apps\Catalog\Services\ProductReadService::activeProductOptions()) === 3, 'active options list serves all catalog products');
$check(\Apps\Catalog\Services\ProductReadService::countActiveProducts() === 3, 'active count served by catalog contract');
$check(is_subclass_of('Plugins\\Products\\Services\\ProductReadService', 'Apps\\Catalog\\Services\\ProductReadService'), 'Manufacturing ProductReadService is a Catalog shim');

// Write service (Pass 232): context-based create, org-guarded update/
// delete, lifecycle toggle. Contexts are constructed directly here to
// exercise the service boundary (resolver-issued shape).
$contextA = new \Apps\Platform\Services\OrganizationMembershipContext($orgA, $orgA, 'probe-a');
$contextB = new \Apps\Platform\Services\OrganizationMembershipContext($orgB, $orgB, 'probe-b');
$createdId = \Apps\Catalog\Services\ProductWriteService::create(['parts_name' => 'Written Part', 'parts_number' => 'CPW-' . $suffix, 'is_active' => 1], $contextA);
$check($createdId > 0, 'catalog write service creates product with verified owner');
$check(\Apps\Catalog\Services\ProductWriteService::updateById($createdId, ['parts_name' => 'Written Part Renamed'], $contextA), 'write service updates own-org product');
$foreignDenied = false;
try {
    \Apps\Catalog\Services\ProductWriteService::updateById($createdId, ['parts_name' => 'Foreign Rename'], $contextB);
} catch (\Throwable) {
    $foreignDenied = true;
}
$check($foreignDenied, 'write service denies foreign-organization update');
$check(\Apps\Catalog\Services\ProductWriteService::setActiveStateById($createdId, false, $contextA), 'write service toggles lifecycle state');
$check(\Apps\Catalog\Services\ProductWriteService::setActiveMachineById($createdId, null), 'write service clears machine designation');
$foreignDeleteDenied = false;
try {
    \Apps\Catalog\Services\ProductWriteService::deleteById($createdId, $contextB);
} catch (\Throwable) {
    $foreignDeleteDenied = true;
}
$check($foreignDeleteDenied, 'write service denies foreign-organization delete');
$check(\Apps\Catalog\Services\ProductWriteService::deleteById($createdId, $contextA), 'write service deletes own-org product');
$check(is_subclass_of('Plugins\Products\\Services\\ProductCreationService', 'Apps\Catalog\\Services\\ProductWriteService'), 'Manufacturing ProductCreationService is a Catalog write shim');
$check(is_subclass_of('Plugins\Products\\Services\\ProductOrganizationScope', 'Apps\Catalog\\Services\\ProductOrganizationScope'), 'Manufacturing ProductOrganizationScope is a Catalog shim');

// Structural: external consumers no longer query the master directly.
foreach ([
    '/apps/Platform/modules/QRCode/Controllers/QRCodeController.php',
    '/apps/Procurement/Services/ProcurementReportService.php',
] as $consumerPath) {
    $source = (string)file_get_contents(APP_ROOT . $consumerPath);
    $check(!str_contains($source, 'FROM products') && !str_contains($source, 'JOIN products'), 'no direct products-master queries in ' . basename($consumerPath));
}
$catalogManifest = \App\Services\AppManifestService::loadFromFile(APP_ROOT . '/apps/Catalog/manifest.json');
$check(($catalogManifest['id'] ?? '') === 'catalog' && ($catalogManifest['dependencies'] ?? null) === [], 'catalog manifest validates as independent app', json_encode([$catalogManifest['id'] ?? null, $catalogManifest['dependencies'] ?? null]));

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
