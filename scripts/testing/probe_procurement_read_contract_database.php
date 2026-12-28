<?php
declare(strict_types=1);

/**
 * Governed disposable-database qualification for the Manufacturing
 * procurement-demand read contract (Pass 201, ownership map F2).
 * Verifies the contract methods and Procurement's merged
 * latest-demands/intake behavior against disposable tables, including
 * unavailable-schema handling after the table is dropped.
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: procurement read contract authorization unavailable: {$e->getMessage()}\n";
    exit(2);
}

define('APP_ROOT', $guard['app_root']);
require_once APP_ROOT . '/vendor/autoload.php';

$_SESSION = [];
\App\Core\Auth::bootSession();

use App\Core\DB;
use App\Services\AppMigrationService;
use Apps\Manufacturing\Services\UpstreamSupplyGenerationService;
use Apps\Procurement\Services\ProcurementOverviewService;

require_once APP_ROOT . '/apps/Manufacturing/Services/UpstreamSupplyGenerationService.php';
require_once APP_ROOT . '/apps/Procurement/Services/ProcurementOverviewService.php';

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

DB::query("CREATE TABLE IF NOT EXISTS products (id INT AUTO_INCREMENT PRIMARY KEY, parts_name VARCHAR(190) NOT NULL DEFAULT '', parts_number VARCHAR(190) NOT NULL DEFAULT '', organization_id INT NULL, is_active TINYINT(1) NOT NULL DEFAULT 1)");
DB::query("CREATE TABLE IF NOT EXISTS procurement_requests (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    organization_id INT NULL,
    request_ref VARCHAR(60) NULL,
    product_id INT NULL,
    requested_qty DECIMAL(14,2) NOT NULL DEFAULT 0,
    needed_date DATE NULL,
    source_app VARCHAR(60) NULL,
    source_ref_type VARCHAR(80) NULL,
    source_ref_id VARCHAR(120) NULL,
    request_status VARCHAR(40) NOT NULL DEFAULT 'draft',
    note TEXT NULL,
    created_by VARCHAR(190) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)");

UpstreamSupplyGenerationService::ensureSchema();

$suffix = bin2hex(random_bytes(4));
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', ['PA-' . $suffix, 'Contract A']);
$orgA = (int)DB::conn()->insert_id;
DB::query('INSERT INTO products (parts_name, parts_number, organization_id, is_active) VALUES (?,?,?,1)', ['Contract Part', 'CP-' . $suffix, $orgA]);
$productA = (int)DB::conn()->insert_id;

DB::query(
    "INSERT INTO mfg_procurement_demands (product_id, required_qty, required_date, fulfillment_mode, route_family, execution_path_label, source_demand_reference, status) VALUES (?, 12.5, ?, 'direct_supplier', 'family-a', 'path-a', ?, 'draft')",
    [$productA, date('Y-m-d'), 'ref-a-' . $suffix]
);
$demandA = (int)DB::conn()->insert_id;
DB::query(
    "INSERT INTO mfg_procurement_demands (product_id, required_qty, required_date, fulfillment_mode, route_family, execution_path_label, source_demand_reference, status) VALUES (?, 3, ?, 'direct_supplier', 'family-b', 'path-b', ?, 'draft')",
    [$productA, date('Y-m-d'), 'ref-b-' . $suffix]
);
$demandB = (int)DB::conn()->insert_id;
DB::query(
    "INSERT INTO mfg_procurement_demands (product_id, required_qty, required_date, fulfillment_mode, route_family, execution_path_label, source_demand_reference, status) VALUES (?, 7, ?, 'direct_supplier', 'family-c', 'path-c', ?, 'cancelled')",
    [999999, date('Y-m-d'), 'ref-c-' . $suffix]
);
$demandOrphan = (int)DB::conn()->insert_id;

DB::query(
    "INSERT INTO procurement_requests (organization_id, request_ref, product_id, requested_qty, needed_date, source_app, source_ref_type, source_ref_id, request_status) VALUES (?, 'PR-1', ?, 12.5, ?, 'manufacturing', 'mfg_procurement_demands', ?, 'draft')",
    [$orgA, $productA, date('Y-m-d'), (string)$demandA]
);
DB::query(
    "INSERT INTO procurement_requests (organization_id, request_ref, product_id, requested_qty, needed_date, source_app, source_ref_type, source_ref_id, request_status) VALUES (?, 'PR-2', ?, 12.5, ?, 'manufacturing', 'mfg_procurement_demands', ?, 'draft')",
    [$orgA, $productA, date('Y-m-d'), (string)$demandA]
);

$check(UpstreamSupplyGenerationService::procurementDemandsAvailable() === true, 'contract reports available after ensureSchema');

$latest = UpstreamSupplyGenerationService::latestProcurementDemands(2);
$check(count($latest) === 2 && (int)$latest[0]['id'] === $demandOrphan && (int)$latest[1]['id'] === $demandB, 'contract latest returns bounded desc rows', json_encode(array_map(static fn ($r): int => (int)($r['id'] ?? 0), $latest)));

$byIds = UpstreamSupplyGenerationService::procurementDemandsByIds([$demandA, $demandOrphan]);
$check(isset($byIds[$demandA]) && (int)$byIds[$demandA]['product_organization_id'] === $orgA && !isset($byIds[$demandOrphan]), 'byIds map carries product organization and omits orphan-product demands');

$byId = UpstreamSupplyGenerationService::procurementDemandById($demandB);
$check(is_array($byId) && abs((float)($byId['required_qty'] ?? -1) - 3.0) < 0.001 && ($byId['route_family'] ?? '') === 'family-b', 'byId returns the single demand row');
$check(UpstreamSupplyGenerationService::procurementDemandById(999999) === null, 'byId returns null for missing demand');

$merged = ProcurementOverviewService::latestManufacturingDemands(10);
$mergedDemandA = array_values(array_filter($merged, static fn ($r): bool => (int)($r['id'] ?? 0) === $demandA));
$mergedDemandB = array_values(array_filter($merged, static fn ($r): bool => (int)($r['id'] ?? 0) === $demandB));
$check(count($mergedDemandA) === 2 && ($mergedDemandA[0]['linked_request_ref'] ?? '') === 'PR-1' && ($mergedDemandA[1]['linked_request_ref'] ?? '') === 'PR-2', 'Procurement merge expands linked requests per demand (legacy join semantics)', json_encode($mergedDemandA));
$check(count($mergedDemandB) === 1 && ($mergedDemandB[0]['linked_request_ref'] ?? null) === null, 'unlinked demand merges once with null linkage');

// Intake via contract-preserved behavior.
$intake = ProcurementOverviewService::intakeFromManufacturingDemand($demandB, 'probe-actor', $orgA);
$check(($intake['already_exists'] ?? null) === false && (int)($intake['request_id'] ?? 0) > 0, 'intake creates request from contract row', json_encode($intake));
$intakeAgain = ProcurementOverviewService::intakeFromManufacturingDemand($demandB, 'probe-actor', $orgA);
$check(($intakeAgain['already_exists'] ?? null) === true && (int)$intakeAgain['request_id'] === (int)$intake['request_id'], 'second intake replays existing request');

$threw = false;
try {
    ProcurementOverviewService::intakeFromManufacturingDemand($demandOrphan, 'probe-actor', $orgA);
} catch (Throwable) {
    $threw = true;
}
$check($threw, 'intake of cancelled demand refused');

// Unavailable schema behavior (last, destructive within disposable DB).
DB::query('DROP TABLE mfg_procurement_demands');
$check(UpstreamSupplyGenerationService::procurementDemandsAvailable() === false, 'contract reports unavailable after table drop');
$check(UpstreamSupplyGenerationService::latestProcurementDemands(5) === [] && UpstreamSupplyGenerationService::procurementDemandById($demandA) === null, 'contract reads degrade to empty/null when unavailable');
$check(ProcurementOverviewService::latestManufacturingDemands(5) === [], 'Procurement latest degrades to empty when contract unavailable');

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
