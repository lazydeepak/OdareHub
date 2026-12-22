<?php
declare(strict_types=1);

/**
 * Governed disposable-database qualification for IPM-044A machine evidence.
 *
 * Slice 1: machine and Product-Machine ownership migrations, organization
 * admission, legacy NULL exclusion and inactive/cross-organization rejection.
 * Compatibility and production-plan readiness are separate slices.
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: IPM-044A qualification authorization unavailable: {$e->getMessage()}\n";
    exit(2);
}

define('APP_ROOT', $guard['app_root']);
require_once APP_ROOT . '/vendor/autoload.php';

use App\Core\DB;
use App\Services\AppMigrationService;
use Plugins\Machines\Services\MachineEvidenceReadService;
use Plugins\PartMachineMap\Services\PartMachineEligibilityReadService;
use Plugins\Products\Services\ProductOrganizationScope;

require_once APP_ROOT . '/apps/Manufacturing/modules/Products/Services/ProductOrganizationScope.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/Machines/Services/MachineEvidenceReadService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/PartMachineMap/Services/PartMachineEligibilityReadService.php';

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
    id INT AUTO_INCREMENT PRIMARY KEY, email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL DEFAULT '', display_name VARCHAR(190) NULL,
    username VARCHAR(190) NULL, role VARCHAR(50) NOT NULL DEFAULT 'User',
    role_tier VARCHAR(50) NULL, authority_role VARCHAR(50) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$migration->runMigrations('platform.organization', 'qualification', APP_ROOT . '/apps/Platform/modules/Organization/migrations');
$migration->runMigrations('shared', 'qualification', APP_ROOT . '/apps/Shared/migrations');

$productsFixture = APP_ROOT . '/storage/ipm044a-products-' . bin2hex(random_bytes(6));
mkdir($productsFixture, 0700, true);
foreach (glob(APP_ROOT . '/apps/Manufacturing/modules/Products/migrations/*.sql') ?: [] as $file) {
    if (in_array(basename($file), ['007_products_processing_dispatch_mode.sql', '016_part_molds_organization_ownership.sql'], true)) {
        continue;
    }
    copy($file, $productsFixture . '/' . basename($file));
}
$migration->runMigrations('manufacturing.products', 'qualification', $productsFixture);

$machinesDir = APP_ROOT . '/apps/Manufacturing/modules/Machines/migrations';
$mapDir = APP_ROOT . '/apps/Manufacturing/modules/PartMachineMap/migrations';
$machinesApplied = $migration->runMigrations('manufacturing.machines', 'qualification', $machinesDir);
$mapApplied = $migration->runMigrations('manufacturing.part_machine_map', 'qualification', $mapDir);
$check(in_array('003_machine_organization_ownership.sql', $machinesApplied, true),
    'machine organization-ownership migration is applied');
$check(in_array('002_part_machine_map_organization_ownership.sql', $mapApplied, true),
    'Product-Machine ownership migration is applied');
$check($migration->runMigrations('manufacturing.machines', 'qualification', $machinesDir) === [],
    'machine migrations replay idempotently');
$check($migration->runMigrations('manufacturing.part_machine_map', 'qualification', $mapDir) === [],
    'Product-Machine migrations replay idempotently');

$column = static function (string $table, string $name): ?array {
    return DB::fetchOne(
        'SELECT COLUMN_TYPE AS column_type, IS_NULLABLE AS is_nullable
         FROM information_schema.columns
         WHERE table_schema=DATABASE() AND table_name=? AND column_name=? LIMIT 1',
        [$table, $name]
    );
};
$check(is_array($column('machines', 'organization_id')), 'machines carry an organization-ownership column');
$check(is_array($column('part_machine_map', 'organization_id')), 'part_machine_map carries an organization-ownership column');

$suffix = bin2hex(random_bytes(4));
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', ['044A-A-' . $suffix, 'IPM044A Org A']);
$orgA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', ['044A-B-' . $suffix, 'IPM044A Org B']);
$orgB = (int)DB::conn()->insert_id;
DB::query('INSERT INTO users (email, password_hash, role) VALUES (?,?,?)', ['ipm044a-' . $suffix . '@example.test', 'not-used', 'QC Leader']);
$userId = (int)DB::conn()->insert_id;
DB::query('INSERT INTO org_user_memberships (user_id, organization_id, status, activated_at) VALUES (?,?,?,NOW())', [$userId, $orgA, 'active']);
$user = static fn (): array => ['id' => $userId];
$membership = ProductOrganizationScope::resolve($orgA, $user);
$context = $membership['context'] ?? null;
$check($context instanceof \Apps\Platform\Services\OrganizationMembershipContext
    && ($membership['allowed'] ?? false) === true,
    'organization membership resolves the admitted IPM-044A context');

$product = static function (int $organizationId, string $label) use ($suffix): int {
    DB::query('INSERT INTO products (parts_name, parts_number, organization_id) VALUES (?,?,?)', [$label, $label . '-' . $suffix, $organizationId]);
    return (int)DB::conn()->insert_id;
};
$productA = $product($orgA, 'IPM044A Product A');
$productB = $product($orgB, 'IPM044A Product B');

$machine = static function (?int $organizationId, string $label, bool $active = true) use ($suffix): int {
    DB::query('INSERT INTO machines (machine_no, machine_name, organization_id, status, is_active) VALUES (?,?,?,?,?)',
        [$label . '-' . $suffix, $label, $organizationId, 'Available', $active ? 1 : 0]);
    return (int)DB::conn()->insert_id;
};
$machineA = $machine($orgA, 'Machine A');
$machineA2 = $machine($orgA, 'Machine A2');
$machineA3 = $machine($orgA, 'Machine A3');
$machineA4 = $machine($orgA, 'Machine A4');
$machineB = $machine($orgB, 'Machine B');
$machineLegacy = $machine(null, 'Machine Legacy');

DB::query('INSERT INTO part_machine_map (product_id, machine_id, organization_id, is_active) VALUES (?,?,?,1)', [$productA, $machineA, $orgA]);
DB::query('INSERT INTO part_machine_map (product_id, machine_id, organization_id, is_active) VALUES (?,?,?,0)', [$productA, $machineA2, $orgA]);
DB::query('INSERT INTO part_machine_map (product_id, machine_id, organization_id, is_active) VALUES (?,?,?,1)', [$productA, $machineB, $orgB]);
DB::query('INSERT INTO part_machine_map (product_id, machine_id, organization_id, is_active) VALUES (?,?,NULL,1)', [$productA, $machineA3]);
DB::query('INSERT INTO part_machine_map (product_id, machine_id, organization_id, is_active) VALUES (?,?,?,1)', [$productA, $machineA4, $orgB]);

// Machine evidence admission.
$check(MachineEvidenceReadService::findForOrganization($machineA, $context)['state'] === 'available',
    'an organization-owned machine is admitted');
$legacy = MachineEvidenceReadService::findForOrganization($machineLegacy, $context);
$check($legacy['state'] !== 'available' && $legacy['reason'] === 'machine_not_available_in_organization',
    'a legacy NULL-owned machine is excluded identically to missing evidence');
$crossMachine = MachineEvidenceReadService::findForOrganization($machineB, $context);
$check($crossMachine['state'] !== 'available' && $crossMachine['reason'] === 'machine_not_available_in_organization',
    'a cross-organization machine is excluded');
$check(MachineEvidenceReadService::findForOrganization($machineA, null)['reason'] === 'organization_context_unavailable',
    'machine evidence fails closed without an organization context');
$missingMachine = MachineEvidenceReadService::findForOrganization(99999999, $context);
$check($missingMachine['state'] !== 'available' && $missingMachine['reason'] === $legacy['reason'],
    'missing machine and legacy NULL-owned machine are indistinguishable');

// Product-Machine eligibility admission.
$check(PartMachineEligibilityReadService::forProductMachine($productA, $machineA, $context)['state'] === 'eligible',
    'an active same-organization Product-Machine map is eligible');
$inactive = PartMachineEligibilityReadService::forProductMachine($productA, $machineA2, $context);
$check($inactive['state'] === 'not_eligible' && $inactive['reason'] === 'no_active_eligibility_in_organization',
    'an inactive map is not eligible');
$crossMap = PartMachineEligibilityReadService::forProductMachine($productA, $machineB, $context);
$check($crossMap['state'] === 'not_eligible',
    'a cross-organization map is not eligible');
$productMismatch = PartMachineEligibilityReadService::forProductMachine($productB, $machineA, $context);
$check($productMismatch['state'] === 'not_eligible',
    'a Product from another organization does not match an in-organization machine');
$check(PartMachineEligibilityReadService::forProductMachine($productA, $machineA, null)['reason'] === 'organization_context_unavailable',
    'eligibility fails closed without an organization context');
$nullOwnedMap = PartMachineEligibilityReadService::forProductMachine($productA, $machineA3, $context);
$check($nullOwnedMap['state'] === 'not_eligible',
    'a NULL-owned eligibility map with valid endpoints is not eligible');
$foreignOwnedMap = PartMachineEligibilityReadService::forProductMachine($productA, $machineA4, $context);
$check($foreignOwnedMap['state'] === 'not_eligible',
    'a foreign-owned eligibility map with same-organization endpoints is not eligible');

echo sprintf("IPM-044A slice 1 qualification: %d passed, %d failed\n", $passed, $failed);
echo "DEFERRED: mold/revision compatibility and persisted readiness projection (slice 2)\n";
exit($failed === 0 ? 0 : 1);
