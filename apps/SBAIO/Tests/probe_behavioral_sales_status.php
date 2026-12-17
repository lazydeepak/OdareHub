<?php
declare(strict_types=1);

/**
 * SBAIO Sales — sale_status vocabulary enforcement (DB-backed behavioral).
 */
$repositoryRoot = trim((string)(getenv('OH_SBAIO_REPO') ?: dirname(__DIR__, 3)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';
$ohTestContext = DisposableDbTestEntryPointGuard::authorize('OH_SBAIO', $repositoryRoot);
define('APP_ROOT', $ohTestContext['app_root']);
require_once APP_ROOT . '/vendor/autoload.php';
// Base bootstrap seeds the menu registry; provide its fixture table in the disposable DB.
\App\Core\DB::query("CREATE TABLE IF NOT EXISTS menus (id INT AUTO_INCREMENT PRIMARY KEY, menu_key VARCHAR(190) NOT NULL, label VARCHAR(190) NOT NULL, url VARCHAR(255) NULL, parent_key VARCHAR(190) NULL, display_order INT NOT NULL DEFAULT 100, perm_key VARCHAR(190) NULL, UNIQUE KEY uniq_menus_menu_key (menu_key)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
require_once APP_ROOT . '/plugins/Base/bootstrap.php';
require_once APP_ROOT . '/app/Core/DB.php';
require_once APP_ROOT . '/apps/SBAIO/modules/Sales/Services/SalesService.php';

use Plugins\Sales\Services\SalesService;
use App\Core\DB;

$passed = 0;
$failed = 0;
$actor = 'test-sales-status';

$pass = static function (string $l) use (&$passed): void { $passed++; echo "  PASS [$l]\n"; };
$fail = static function (string $l, string $d = '') use (&$failed): void { $failed++; echo "  FAIL [$l]" . ($d !== '' ? ": $d" : '') . "\n"; };

DB::query("CREATE TABLE IF NOT EXISTS sbaio_sales (id INT AUTO_INCREMENT PRIMARY KEY, sale_ref VARCHAR(80), customer_name VARCHAR(190), amount DECIMAL(12,2), sale_status VARCHAR(40), sale_date DATE, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

echo "== SBAIO Sales Status Vocabulary Enforcement ==\n";

$unique = date('YmdHis') . '-' . bin2hex(random_bytes(3));

// Case A: recognized 'open' is accepted and persisted through SalesService::create().
$refA = 'VALID-OPEN-' . $unique;
try {
    $idA = SalesService::create(['sale_ref' => $refA, 'customer_name' => 'Test Customer', 'amount' => '150.00', 'sale_status' => 'open', 'sale_date' => date('Y-m-d')]);
    $afterA = DB::fetchOne('SELECT sale_status FROM sbaio_sales WHERE id = ?', [$idA]);
    if ($idA > 0 && is_array($afterA) && strtolower(trim((string)($afterA['sale_status'] ?? ''))) === 'open') {
        $pass("Case A: recognized 'open' accepted and persisted");
    } else {
        $fail("Case A: status not 'open'", (string)($afterA['sale_status'] ?? 'none'));
    }
} catch (\Throwable $e) {
    $fail("Case A: recognized 'open' rejected unexpectedly", $e->getMessage());
}

// Case B: blank status defaults to 'open' through SalesService::create().
$refB = 'VALID-BLANK-' . $unique;
try {
    $idB = SalesService::create(['sale_ref' => $refB, 'customer_name' => 'Test B', 'amount' => '200.00', 'sale_status' => '', 'sale_date' => date('Y-m-d')]);
    $afterB = DB::fetchOne('SELECT sale_status FROM sbaio_sales WHERE id = ?', [$idB]);
    if ($idB > 0 && is_array($afterB) && strtolower(trim((string)($afterB['sale_status'] ?? ''))) === 'open') {
        $pass("Case B: blank status defaults to 'open'");
    } else {
        $fail("Case B: default not 'open'", (string)($afterB['sale_status'] ?? 'none'));
    }
} catch (\Throwable $e) {
    $fail("Case B: blank status rejected unexpectedly", $e->getMessage());
}

// Case C: Unknown 'fake_status' rejected before persistence.
$rejectRef = 'REJECT-UNKNOWN-' . $unique;
try {
    SalesService::create(['sale_ref' => $rejectRef, 'customer_name' => 'X', 'amount' => '10', 'sale_status' => 'fake_status', 'sale_date' => date('Y-m-d')]);
    $fail("Case C: unknown status did NOT throw");
} catch (\InvalidArgumentException $e) {
    $afterC = DB::fetchOne('SELECT id FROM sbaio_sales WHERE sale_ref = ?', [$rejectRef]);
    if (!is_array($afterC) || (int)($afterC['id'] ?? 0) <= 0) {
        $pass("Case C: unknown status rejected; no row persisted");
    } else {
        $fail("Case C: unknown status persisted unexpectedly");
    }
} catch (\Throwable $e) {
    $fail("Case C: unexpected exception", $e->getMessage());
}

// Case D: SalesService performs no cross-domain mutation.
$serviceSource = (string)file_get_contents(APP_ROOT . '/apps/SBAIO/modules/Sales/Services/SalesService.php');
$crossDomainMutation = (bool)preg_match('/(?:INSERT INTO|UPDATE|DELETE FROM)\s+`?(?:manufacturing|production|material|inventory|procurement)/i', $serviceSource);
if ($crossDomainMutation) {
    $fail('Case D: SalesService mutates a Manufacturing/material/receipt domain');
} else {
    $pass('Case D: no Manufacturing/material/receipt mutation in SalesService');
}

echo "\nDB-Backed Sales Status Vocabulary: $passed passed, $failed failed.\n";
exit($failed > 0 ? 1 : 0);
