<?php
declare(strict_types=1);

/**
 * Governed disposable-database qualification for material consumption
 * transactional consistency (Pass 169):
 *
 *  1. Sequential over-consumption is rejected by the owning
 *     MaterialManagementService guard and rolls back completely
 *     (no partial ledger row, balance unchanged).
 *  2. Two concurrent consumers race for the last stock: the per-material
 *     row lock serializes them — exactly one succeeds, the other is
 *     rejected below-zero, and the final balance is never negative.
 *  3. The Work Entry material submission token is single-use
 *     (double-submit protection) and purpose-scoped.
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: material consumption authorization unavailable: {$e->getMessage()}\n";
    exit(2);
}

define('APP_ROOT', $guard['app_root']);
require_once APP_ROOT . '/vendor/autoload.php';

spl_autoload_register(static function (string $class): void {
    $map = [
        'Plugins\\MaterialManagement\\' => '/apps/Manufacturing/modules/MaterialManagement/',
        'Plugins\\QCEntries\\' => '/apps/Manufacturing/modules/QCEntries/',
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

require_once APP_ROOT . '/apps/Platform/bootstrap.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/MaterialManagement/Services/MaterialSchemaService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/MaterialManagement/Services/MaterialManagementService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/QCEntries/Services/QcSubmissionTokenService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/MaterialManagement/Services/MaterialManagementService.php';

$mode = (string)($argv[1] ?? 'parent');

if ($mode === 'consume') {
    $materialId = (int)($argv[2] ?? 0);
    $qty = (float)($argv[3] ?? 0);
    $userId = (int)($argv[4] ?? 0);
    try {
        \Plugins\MaterialManagement\Services\MaterialManagementService::postLedgerAdjustment([
            'material_id' => $materialId,
            'movement_type' => 'issue_to_production',
            'qty_delta' => -$qty,
            'notes' => 'concurrency probe',
            'reference_type' => 'work_entry_consume',
        ], $userId);
        echo "CHILD_OK\n";
    } catch (Throwable $e) {
        echo 'CHILD_ERR ' . $e->getMessage() . "\n";
    }
    exit(0);
}

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label, string $detail = '') use (&$passed, &$failed): void {
    echo ($condition ? 'PASS ' : 'FAIL ') . $label . ($detail !== '' ? ": {$detail}" : '') . "\n";
    $condition ? $passed++ : $failed++;
};

\Plugins\MaterialManagement\Services\MaterialSchemaService::ensureSchema();
$suffix = bin2hex(random_bytes(4));
\Plugins\MaterialManagement\Services\MaterialManagementService::createMaterial([
    'material_number' => 'MC-' . $suffix,
    'material_name' => 'Concurrency Probe Material ' . $suffix,
    'uom' => 'kg',
]);
$materialId = (int)(DB::fetchOne('SELECT id FROM materials WHERE material_number = ?', ['MC-' . $suffix])['id'] ?? 0);
$check($materialId > 0, 'seed: material created', (string)$materialId);

$balance = static fn (): float => (float)(DB::fetchOne('SELECT COALESCE(SUM(qty_delta), 0) AS b FROM material_ledger WHERE material_id = ?', [$materialId])['b'] ?? 0);
$ledgerRows = static fn (): int => (int)(DB::fetchOne('SELECT COUNT(*) AS c FROM material_ledger WHERE material_id = ?', [$materialId])['c'] ?? 0);
$consume = static function (float $qty) use ($materialId): void {
    \Plugins\MaterialManagement\Services\MaterialManagementService::postLedgerAdjustment([
        'material_id' => $materialId,
        'movement_type' => 'issue_to_production',
        'qty_delta' => -$qty,
        'notes' => 'sequential probe',
        'reference_type' => 'work_entry_consume',
    ], 1);
};

\Plugins\MaterialManagement\Services\MaterialManagementService::postLedgerAdjustment([
    'material_id' => $materialId,
    'movement_type' => 'opening',
    'qty_delta' => 10,
    'notes' => 'opening stock',
    'reference_type' => 'probe_opening',
], 1);
$check(abs($balance() - 10.0) < 0.001, 'seed: opening balance 10', (string)$balance());

$rowsBefore = $ledgerRows();
$rejected = '';
try {
    $consume(100.0);
} catch (Throwable $e) {
    $rejected = $e->getMessage();
}
$check(str_contains($rejected, 'below zero'), 'sequential over-consumption rejected', $rejected);
$check(abs($balance() - 10.0) < 0.001 && $ledgerRows() === $rowsBefore, 'rollback: balance and row count unchanged after rejection', $balance() . '/' . $ledgerRows());

$spawn = static function (array $args): array {
    $envAll = [];
    foreach (array_merge(getenv() ?: [], $_ENV) as $k => $v) {
        if (is_scalar($v)) {
            $envAll[(string)$k] = (string)$v;
        }
    }
    $pipes = [];
    $process = proc_open(array_merge([PHP_BINARY, __FILE__], $args), [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, $envAll);
    if (!is_resource($process)) {
        return ['exit' => -1, 'out' => '', 'err' => 'spawn failed'];
    }
    return ['process' => $process, 'pipes' => $pipes];
};
$finish = static function (array $worker): array {
    $out = (string)stream_get_contents($worker['pipes'][1]);
    $err = (string)stream_get_contents($worker['pipes'][2]);
    fclose($worker['pipes'][1]);
    fclose($worker['pipes'][2]);
    return ['exit' => proc_close($worker['process']), 'out' => $out, 'err' => $err];
};

$w1 = $spawn(['consume', (string)$materialId, '8', '1']);
$w2 = $spawn(['consume', (string)$materialId, '8', '1']);
$r1 = $finish($w1);
$r2 = $finish($w2);
$outputs = [$r1['out'], $r2['out']];
$okCount = count(array_filter($outputs, static fn (string $o): bool => str_contains($o, 'CHILD_OK')));
$errCount = count(array_filter($outputs, static fn (string $o): bool => str_contains($o, 'CHILD_ERR')));
$check($okCount === 1 && $errCount === 1, 'concurrent consumers: exactly one succeeds, one rejected', json_encode($outputs));
$check(abs($balance() - 2.0) < 0.001, 'concurrent consumers: final balance 2.00 (never negative)', (string)$balance());

$_SESSION = [];
\App\Core\Auth::bootSession();
$token = \Plugins\QCEntries\Services\QcSubmissionTokenService::issue(
    purpose: \Plugins\QCEntries\Services\QcSubmissionTokenService::PURPOSE_WORK_ENTRY_MATERIAL
);
$first = \Plugins\QCEntries\Services\QcSubmissionTokenService::consume(
    $token,
    purpose: \Plugins\QCEntries\Services\QcSubmissionTokenService::PURPOSE_WORK_ENTRY_MATERIAL
);
$second = \Plugins\QCEntries\Services\QcSubmissionTokenService::consume(
    $token,
    purpose: \Plugins\QCEntries\Services\QcSubmissionTokenService::PURPOSE_WORK_ENTRY_MATERIAL
);
$check($first === true && $second === false, 'material token: first consume succeeds, replay rejected');

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
