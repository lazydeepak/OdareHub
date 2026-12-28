<?php
declare(strict_types=1);

/**
 * Governed disposable-database qualification for governed dispatch
 * execution (Pass 217, Owner approval OWNER-DEC-20261228T101356Z-01
 * priority 5). Exercises DispatchExecutionService against disposable
 * tables: release-boundary enforcement, idempotent stock decrement,
 * transition/audit recording, and refusal paths with no writes.
 * No physical dispatch is performed on any persistent database.
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: dispatch execution authorization unavailable: {$e->getMessage()}\n";
    exit(2);
}

define('APP_ROOT', $guard['app_root']);
require_once APP_ROOT . '/vendor/autoload.php';

$_SESSION = [];
\App\Core\Auth::bootSession();

use App\Core\AuditLogService;
use App\Core\DB;
use App\Services\AppMigrationService;
use Plugins\DispatchEntries\Services\DispatchExecutionService;
use Plugins\DispatchEntries\Services\DispatchWorkflow;
use Plugins\Ledger\LedgerMaintenance;

require_once APP_ROOT . '/apps/Manufacturing/modules/DispatchEntries/Services/DispatchExecutionService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/Ledger/LedgerMaintenance.php';

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label, string $detail = '') use (&$passed, &$failed): void {
    echo ($condition ? 'PASS ' : 'FAIL ') . $label . ($detail !== '' ? ": {$detail}" : '') . "\n";
    $condition ? $passed++ : $failed++;
};

$migration = new AppMigrationService();
$migration->ensureCoreTables();
DB::query("CREATE TABLE IF NOT EXISTS users (id INT AUTO_INCREMENT PRIMARY KEY, email VARCHAR(190) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL DEFAULT '', display_name VARCHAR(190) NULL, username VARCHAR(190) NULL, role VARCHAR(50) NOT NULL DEFAULT 'User', authority_role VARCHAR(50) NULL, role_tier VARCHAR(50) NULL, account_status VARCHAR(30) NOT NULL DEFAULT 'active', twofa_enabled TINYINT(1) NOT NULL DEFAULT 0, twofa_secret VARCHAR(255) NULL, auth_session_version INT NOT NULL DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
foreach (['001_dispatch_entries.sql', '002_dispatch_workflow.sql', '003_workflow_governance.sql', '004_dispatch_execution_columns.sql'] as $migrationFile) {
    foreach (array_filter(array_map('trim', explode(';', (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/DispatchEntries/migrations/' . $migrationFile)))) as $statement) {
        DB::query($statement);
    }
}
DispatchWorkflow::ensureSchema();
AuditLogService::ensureSchema();
LedgerMaintenance::ensureSchema();
DB::query("CREATE TABLE IF NOT EXISTS products (id INT AUTO_INCREMENT PRIMARY KEY, parts_name VARCHAR(190) NOT NULL DEFAULT '', parts_number VARCHAR(190) NOT NULL DEFAULT '', organization_id INT NULL, is_active TINYINT(1) NOT NULL DEFAULT 1, supply_mode VARCHAR(40) NULL, fulfillment_mode VARCHAR(60) NULL, requires_ipm_qc TINYINT(1) NULL, stocked_at_ipm TINYINT(1) NULL)");

$suffix = bin2hex(random_bytes(4));
DB::query('INSERT INTO products (parts_name, parts_number, organization_id, is_active) VALUES (?,?,NULL,1)', ['Dispatch Part', 'DP-' . $suffix]);
$productId = (int)DB::conn()->insert_id;
DB::query(
    "INSERT INTO stock_ledger_entries (product_id, movement_type, qty_delta, balance_after, reference_no, source_module, source_id, notes) VALUES (?, 'IN', 100, 100, 'OPEN', 'Probe', 1, 'opening')",
    [$productId]
);
$actor = ['id' => 9911, 'email' => 'exec-probe-' . $suffix . '@example.test', 'username' => 'execprobe', 'display_name' => 'Exec Probe', 'role' => 'Dispatch Leader', 'authority_role' => 'app_user'];
$allow = static fn(array $entry, array $user, ?array $scope): array => ['allowed' => true, 'reason' => ''];
$deny = static fn(array $entry, array $user, ?array $scope): array => ['allowed' => false, 'reason' => 'explicit_grant_required'];

$makeEntry = static function (string $status, float $qty, bool $released) use ($productId, $suffix): int {
    $ref = 'DE-PROBE-' . $suffix . '-' . bin2hex(random_bytes(3));
    DB::query(
        "INSERT INTO dispatch_entries (dispatch_date, product_id, dispatchable_qty, destination, dispatch_status, approval_status, released_at) VALUES (?, ?, ?, 'Probe Yard', ?, 'Draft', ?)",
        [date('Y-m-d'), $productId, $qty, $status, $released ? date('Y-m-d H:i:s', strtotime('-1 hour')) : null]
    );
    $id = (int)DB::conn()->insert_id;
    if ($released) {
        AuditLogService::logEvent('dispatch_entry', $id, AuditLogService::EVENT_WORKFLOW, 'dispatch_release_authorized', null, [
            'app' => 'manufacturing', 'module' => 'dispatch', 'new_state' => 'Ready', 'note' => 'fixture release evidence',
        ]);
    }
    return $id;
};
$ledgerFor = static fn(int $entryId): array => DB::fetchAll(
    "SELECT * FROM stock_ledger_entries WHERE source_module = 'DispatchEntries' AND source_id = ? ORDER BY id ASC",
    [$entryId]
) ?: [];

// Draft entry: boundary not satisfied -> refused, no writes.
$draftId = $makeEntry('Draft', 10, false);
$threw = false;
try {
    DispatchExecutionService::execute($draftId, $actor, null, $allow);
} catch (Throwable) {
    $threw = true;
}
$check($threw && $ledgerFor($draftId) === [], 'Draft (unreleased) dispatch execution refused with no stock writes');

// Ready without release evidence: refused.
$unreleasedId = $makeEntry('Ready', 10, false);
$threw = false;
try {
    DispatchExecutionService::execute($unreleasedId, $actor, null, $allow);
} catch (Throwable) {
    $threw = true;
}
$check($threw && $ledgerFor($unreleasedId) === [], 'Ready without release evidence refused (boundary enforced)');

// Ready + boundary: executes once, stock decrements, transition + audit recorded.
$readyId = $makeEntry('Ready', 30, true);
$result = DispatchExecutionService::execute($readyId, $actor, null, $allow);
$entryAfter = DB::fetchOne('SELECT * FROM dispatch_entries WHERE id = ?', [$readyId]);
$ledger = $ledgerFor($readyId);
$transition = DB::fetchOne('SELECT * FROM dispatch_entry_transitions WHERE dispatch_entry_id = ? ORDER BY id DESC LIMIT 1', [$readyId]);
$check(($result['action'] ?? '') === 'executed' && ($entryAfter['dispatch_status'] ?? '') === 'Dispatched' && trim((string)($entryAfter['dispatched_at'] ?? '')) !== '', 'released Ready entry executes to Dispatched with dispatched_at', json_encode($entryAfter['dispatch_status'] ?? null));
$check(count($ledger) === 1 && abs((float)($ledger[0]['qty_delta'] ?? 0) + 30.0) < 0.001 && abs((float)($ledger[0]['balance_after'] ?? -1) - 70.0) < 0.001, 'stock decremented once via DISPATCH_OUT with converged balance', json_encode($ledger));
$check(is_array($transition) && ($transition['to_status'] ?? '') === 'Dispatched', 'execution transition recorded in dispatch_entry_transitions');

// Replay execution is refused (terminal) and never duplicates stock.
$threw = false;
try {
    DispatchExecutionService::execute($readyId, $actor, null, $allow);
} catch (Throwable) {
    $threw = true;
}
$check($threw && count($ledgerFor($readyId)) === 1, 'second execution refused without duplicate stock movement');

// Authority denial: no writes.
$deniedId = $makeEntry('Ready', 5, true);
$threw = false;
try {
    DispatchExecutionService::execute($deniedId, $actor, null, $deny);
} catch (Throwable) {
    $threw = true;
}
$deniedRow = DB::fetchOne('SELECT dispatch_status FROM dispatch_entries WHERE id = ?', [$deniedId]);
$check($threw && ($deniedRow['dispatch_status'] ?? '') === 'Ready' && $ledgerFor($deniedId) === [], 'denied authority leaves entry Ready with no stock writes');

// Generic save path cannot mark Dispatched (Pass 220 boundary closure).
$threw = false;
try {
    DispatchWorkflow::prepareForSave([
        'dispatch_date' => date('Y-m-d'), 'product_id' => $productId, 'dispatchable_qty' => 5,
        'dispatch_status' => 'Dispatched',
    ], ['id' => $readyId, 'dispatch_status' => 'Ready', 'product_id' => $productId], $actor);
} catch (Throwable $e) {
    $threw = str_contains($e->getMessage(), 'governed execution action');
}
$check($threw, 'generic prepareForSave refuses Dispatched targets (execution service only)');

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
