<?php
declare(strict_types=1);

/**
 * Governed disposable-database qualification for DailyOrders CSV import
 * product-resolution isolation: buildProductLookupMaps/resolveProductId
 * must only resolve products in positively admitted organizations.
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: import isolation authorization unavailable: {$e->getMessage()}\n";
    exit(2);
}

define('APP_ROOT', $guard['app_root']);
require_once APP_ROOT . '/vendor/autoload.php';

spl_autoload_register(static function (string $class): void {
    $map = [
        'Plugins\\DailyOrders\\' => '/apps/Manufacturing/modules/DailyOrders/',
        'Plugins\\PreOrders\\' => '/apps/Manufacturing/modules/PreOrders/',
        'Plugins\\ProductionPlans\\' => '/apps/Manufacturing/modules/ProductionPlans/',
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

require_once APP_ROOT . '/apps/Platform/bootstrap.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/PreOrders/Controllers/PreOrdersController.php';

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label, string $detail = '') use (&$passed, &$failed): void {
    echo ($condition ? 'PASS ' : 'FAIL ') . $label . ($detail !== '' ? ": {$detail}" : '') . "\n";
    $condition ? $passed++ : $failed++;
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
$productsFixture = APP_ROOT . '/storage/preimp-products-' . bin2hex(random_bytes(6));
mkdir($productsFixture, 0700, true);
foreach (glob(APP_ROOT . '/apps/Manufacturing/modules/Products/migrations/*.sql') ?: [] as $file) {
    if (basename($file) === '007_products_processing_dispatch_mode.sql') {
        continue;
    }
    copy($file, $productsFixture . '/' . basename($file));
}
$migration->runMigrations('manufacturing.products', 'qualification', $productsFixture);
$migration->runMigrations('manufacturing.daily_orders', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/DailyOrders/migrations');
$migration->runMigrations('manufacturing.pre_orders', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/PreOrders/migrations');

$suffix = bin2hex(random_bytes(4));
$insertOrganization = static function (string $label) use ($suffix): int {
    DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', [$label . '-' . $suffix, 'ImportIso ' . $label]);
    return (int)DB::conn()->insert_id;
};
$orgA = $insertOrganization('A');
$orgB = $insertOrganization('B');
$makeUser = static function (string $label, array $orgIds) use ($suffix): int {
    DB::query(
        'INSERT INTO users (email, password_hash, username, role, authority_role, role_tier) VALUES (?,?,?,?,?,?)',
        ['preimp-' . $label . '-' . $suffix . '@example.test', 'not-used', 'impiso' . $label . $suffix, 'Production Leader', 'app_user', 'editor']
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

$insertProduct = static function (?int $organizationId, string $name, string $number) use ($suffix): int {
    DB::query('INSERT INTO products (parts_name, parts_number, organization_id) VALUES (?,?,?)', [$name, $number . '-' . $suffix, $organizationId]);
    return (int)DB::conn()->insert_id;
};
$pA1 = $insertProduct($orgA, 'Import Alpha One', 'N1');
$pA2 = $insertProduct($orgA, 'Import Alpha One', 'N2'); // duplicate NAME within A (numbers are DB-unique)
$pB1 = $insertProduct($orgB, 'Import Alpha One', 'NB1'); // same name across orgs
$pB2 = $insertProduct($orgB, 'Import Beta Only', 'NB');
$pNull = $insertProduct(null, 'Import Legacy Part', 'NL');

$callMaps = static function (): array {
    $ref = new ReflectionMethod(\Plugins\PreOrders\Controllers\PreOrdersController::class, 'buildProductLookupMaps');
    $maps = $ref->invoke(null);
    return is_array($maps) ? $maps : [];
};
$resolve = static function (array $maps, array $row): int {
    $ref = new ReflectionMethod(\Plugins\PreOrders\Controllers\PreOrdersController::class, 'resolveProductId');
    $headerMap = ['product_id' => 0, 'parts_number' => 1, 'parts_name' => 2];
    return (int)$ref->invoke(null, $row, $headerMap, $maps);
};
$rowFor = static function (int $productId, string $number, string $name): array {
    return [(string)$productId, $number, $name];
};

$ordersBefore = (int)(DB::fetchOne('SELECT COUNT(*) AS c FROM pre_orders')['c'] ?? 0);

$actAs($userA);
$mapsA = $callMaps();
$check(isset($mapsA['id'][(string)$pA1]) && isset($mapsA['id'][(string)$pA2]) && !isset($mapsA['id'][(string)$pB1]) && !isset($mapsA['id'][(string)$pNull]),
    'A user: id map contains only admitted-org products');
$check($resolve($mapsA, $rowFor($pA1, '', '')) === $pA1, 'admitted product ID resolves');
$check($resolve($mapsA, $rowFor(0, 'NB-' . $suffix, '')) === 0, 'foreign product number does not resolve');
$check($resolve($mapsA, $rowFor(0, '', 'Import Beta Only')) === 0, 'foreign product name does not resolve');
$check($resolve($mapsA, $rowFor($pB2, '', '')) === 0, 'explicit foreign product ID cannot bypass scoped maps');
$check($resolve($mapsA, $rowFor($pNull, '', '')) === 0, 'NULL-owned product ID denied in import resolution');
$check($resolve($mapsA, $rowFor(999999, '', '')) === 0, 'nonexistent product ID denied identically (indistinguishable)');
$check($resolve($mapsA, $rowFor(0, 'N1-' . $suffix, '')) === $pA1, 'admitted product number resolves (DB-unique)');
$check($resolve($mapsA, $rowFor(0, '', 'Import Alpha One')) === 0, 'ambiguous name within admitted orgs never guesses');
$check($resolve($mapsA, $rowFor(0, '', 'Import Beta Only')) === 0, 'foreign product name denied');

$actAs($userAB);
$mapsAB = $callMaps();
$check($resolve($mapsAB, $rowFor(0, '', 'Import Alpha One')) === 0, 'cross-org duplicate name remains ambiguous (never foreign-picked)');
$check($resolve($mapsAB, $rowFor($pB2, '', '')) === $pB2, 'A+B user resolves admitted B product by ID');
$check($resolve($mapsAB, $rowFor($pNull, '', '')) === 0, 'NULL-owned still denied for A+B user');

$actAs($userNone);
$mapsNone = $callMaps();
$check(($mapsNone['id'] ?? []) === [] && ($mapsNone['number'] ?? []) === [] && ($mapsNone['name'] ?? []) === [],
    'no membership: maps fail closed (empty)');
$check($resolve($mapsNone, $rowFor($pA1, '', '')) === 0, 'no membership: nothing resolves');

$ordersAfter = (int)(DB::fetchOne('SELECT COUNT(*) AS c FROM pre_orders')['c'] ?? 0);
$check($ordersBefore === $ordersAfter && $ordersAfter === 0, 'resolution-only probe creates no DailyOrders records', json_encode([$ordersBefore, $ordersAfter]));

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
