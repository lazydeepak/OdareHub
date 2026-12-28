<?php
declare(strict_types=1);

/**
 * Governed disposable-database qualification for inventory schema
 * normalization (OH-MFG-INVENTORY-MUTATION-01 Decision B, authorized
 * 2026-12-28 OWNER-DEC-20261228T062941Z-02, disposable only under
 * OWNER-DEC-20261225T124536Z-01 conditions).
 *
 * Covers the packet matrix for 002_ledger_unique_source.sql:
 * migration-first upgrade (001-only then full dir), ensureSchema-first
 * upgrade with 1061 absorption, double-run idempotence, duplicate-seeded
 * refusal with table unchanged + retryable success after remediation,
 * manual NULL-source preservation, post-key uniqueness enforcement,
 * reassignment identity stability, and transaction rollback. Writer
 * locking / chains / rebuild convergence remain covered by the existing
 * ledger-writer-locking and ledger-schema-variants suites.
 * Disposable DB only; no persistent schema is touched.
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: inventory normalization authorization unavailable: {$e->getMessage()}\n";
    exit(2);
}

define('APP_ROOT', $guard['app_root']);
require_once APP_ROOT . '/vendor/autoload.php';

spl_autoload_register(static function (string $class): void {
    $map = [
        'Plugins\\Ledger\\' => '/apps/Manufacturing/modules/Ledger/',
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

require_once APP_ROOT . '/apps/Manufacturing/modules/Ledger/LedgerMaintenance.php';

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label, string $detail = '') use (&$passed, &$failed): void {
    echo ($condition ? 'PASS ' : 'FAIL ') . $label . ($detail !== '' ? ": {$detail}" : '') . "\n";
    $condition ? $passed++ : $failed++;
};

$migration = new AppMigrationService();
$migration->ensureCoreTables();

$ledgerDir = APP_ROOT . '/apps/Manufacturing/modules/Ledger/migrations';
$fixture001 = APP_ROOT . '/storage/invnorm-001only-' . bin2hex(random_bytes(6));
mkdir($fixture001, 0700, true);
copy($ledgerDir . '/001_stock_ledger_entries.sql', $fixture001 . '/001_stock_ledger_entries.sql');

$uniqRows = static function (): array {
    $rows = DB::fetchAll('SHOW INDEX FROM stock_ledger_entries') ?: [];
    return array_values(array_filter($rows, static fn (array $r): bool => ($r['Key_name'] ?? '') === 'uniq_source'));
};
$hasKey = static function () use ($uniqRows): bool {
    $rows = $uniqRows();
    return $rows !== [] && (int)($rows[0]['Non_unique'] ?? 1) === 0
        && array_map(static fn (array $r): string => (string)($r['Column_name'] ?? ''), $rows) === ['source_module', 'source_id', 'movement_type'];
};
$clearLedgerState = static function () use ($migration): void {
    DB::query('DROP TABLE IF EXISTS stock_ledger_entries');
    DB::query("DELETE FROM core_app_migrations WHERE app_key='manufacturing.ledger'");
};
$resetEnsured = static function (): void {
    $prop = new ReflectionProperty(\Plugins\Ledger\LedgerMaintenance::class, 'schemaEnsured');
    $prop->setValue(null, false);
};
$migrationStatus = static function (string $name): string {
    $row = DB::fetchOne('SELECT status FROM core_app_migrations WHERE app_key=? AND migration_name=? LIMIT 1', ['manufacturing.ledger', $name]);
    return (string)($row['status'] ?? 'none');
};
$seedRow = static function (int $productId, string $module, ?int $sourceId, string $movement) use ($check): void {
    DB::query(
        "INSERT INTO stock_ledger_entries (product_id, movement_type, qty_delta, balance_after, reference_no, source_module, source_id, notes) VALUES (?, ?, 1, 0, 'INVNORM', ?, ?, 'norm probe')",
        [$productId, $movement, $module, $sourceId]
    );
};
$rowCount = static function (string $where): int {
    $row = DB::fetchOne("SELECT COUNT(*) AS c FROM stock_ledger_entries WHERE {$where}");
    return (int)($row['c'] ?? -1);
};

// --- Arm 1: migration-first upgrade (001-only, then full dir with 002) ---
$clearLedgerState();
$applied = $migration->runMigrations('manufacturing.ledger', 'qualification', $fixture001);
$check($applied === ['001_stock_ledger_entries.sql'], 'arm1: 001-only applies first', json_encode($applied));
$check(!$hasKey(), 'arm1: no uniq_source before 002');
$seedRow(11, 'ProductionEntries', 101, 'PRODUCTION_IN');
$seedRow(11, 'Ledger', null, 'ADJUST');
$seedRow(11, 'Ledger', null, 'ADJUST');
$applied = $migration->runMigrations('manufacturing.ledger', 'qualification', $ledgerDir);
$check($applied === ['002_ledger_unique_source.sql'], 'arm1: full dir applies only 002', json_encode($applied));
$check($hasKey(), 'arm1: uniq_source present UNIQUE with canonical column order after 002');
$check($rowCount("source_module='ProductionEntries' AND source_id=101") === 1, 'arm1: synced row preserved across migration');
$check($rowCount("source_module='Ledger' AND source_id IS NULL") === 2, 'arm1: manual NULL rows preserved across migration');

// --- Arm 2: double-run idempotence ---
$appliedAgain = [];
$doubleError = null;
try {
    $appliedAgain = $migration->runMigrations('manufacturing.ledger', 'qualification', $ledgerDir);
} catch (Throwable $e) {
    $doubleError = $e->getMessage();
}
$check($doubleError === null && $appliedAgain === [], 'arm2: double-run is a no-op (no reapply, no error)', (string)$doubleError);
$check(count($uniqRows()) === 3, 'arm2: exactly one uniq_source key (3 index rows) after double-run');

// --- Arm 3: ensureSchema-first upgrade absorbs 1061 via runner ---
$clearLedgerState();
\Plugins\Ledger\LedgerMaintenance::ensureSchema();
$check($hasKey(), 'arm3: ensureSchema creates table WITH uniq_source');
$applied3 = $migration->runMigrations('manufacturing.ledger', 'qualification', $ledgerDir);
$check($applied3 === ['001_stock_ledger_entries.sql', '002_ledger_unique_source.sql'], 'arm3: runner records both migrations on ensureSchema-first DB', json_encode($applied3));
$check($migrationStatus('002_ledger_unique_source.sql') === 'applied' && $hasKey(), 'arm3: 002 recorded applied with key intact (1061 absorbed)');

// --- Arm 4: duplicate-seeded refusal, table unchanged, retryable ---
$clearLedgerState();
$migration->runMigrations('manufacturing.ledger', 'qualification', $fixture001);
$seedRow(21, 'ProductionEntries', 202, 'PRODUCTION_IN');
$seedRow(21, 'ProductionEntries', 202, 'PRODUCTION_IN');
$seedRow(21, 'Ledger', null, 'ADJUST');
$refusalError = null;
try {
    $migration->runMigrations('manufacturing.ledger', 'qualification', $ledgerDir);
} catch (Throwable $e) {
    $refusalError = $e->getMessage();
}
// Runner limitation (measured): the additive runner classifies the 1062
// duplicate-data error as ignorable (message match), so 002 records
// "applied" without creating the key. The module boundary must therefore
// fail honestly instead of trusting the migration record.
$check($migrationStatus('002_ledger_unique_source.sql') === 'applied' && !$hasKey(), 'arm4: runner records 002 applied without key when duplicates exist (1062 swallowed; documented limitation)', (string)$refusalError);
$check($rowCount("source_module='ProductionEntries' AND source_id=202") === 2, 'arm4: duplicate rows intact after migration attempt');
$resetEnsured();
$ensureError = null;
try {
    \Plugins\Ledger\LedgerMaintenance::ensureSchema();
} catch (Throwable $e) {
    $ensureError = $e->getMessage();
}
$check($ensureError !== null && $ensureError !== '' && !$hasKey(), 'arm4: ensureSchema ALTER fails loudly on duplicates (honest failure, key absent)', (string)$ensureError);
DB::query("DELETE FROM stock_ledger_entries WHERE source_module='ProductionEntries' AND source_id=202 LIMIT 1");
$resetEnsured();
\Plugins\Ledger\LedgerMaintenance::ensureSchema();
$check($hasKey(), 'arm4: after remediation ensureSchema applies uniq_source');
$check($rowCount("source_module='Ledger' AND source_id IS NULL") === 1, 'arm4: manual NULL row preserved through refusal + remediation');

// --- Arm 5: enforcement, NULL dupes allowed, reassignment stability ---
$dupError = null;
try {
    $seedRow(99, 'ProductionEntries', 202, 'PRODUCTION_IN');
} catch (Throwable $e) {
    $dupError = $e->getMessage();
}
$check($dupError !== null && str_contains($dupError, 'Duplicate'), 'arm5: post-key duplicate identity insert rejected', (string)$dupError);
$seedRow(21, 'Ledger', null, 'ADJUST');
$check($rowCount("source_module='Ledger' AND source_id IS NULL") === 2, 'arm5: second manual NULL row allowed post-key');
DB::query("UPDATE stock_ledger_entries SET product_id=22 WHERE source_module='ProductionEntries' AND source_id=202 LIMIT 1");
$afterReassign = DB::fetchOne("SELECT product_id, source_module, source_id, movement_type FROM stock_ledger_entries WHERE source_module='ProductionEntries' AND source_id=202 LIMIT 1") ?: [];
$check((int)($afterReassign['product_id'] ?? 0) === 22 && ($afterReassign['movement_type'] ?? '') === 'PRODUCTION_IN', 'arm5: reassignment update succeeds, identity unchanged', json_encode($afterReassign));

// --- Arm 6: transaction rollback leaves no row ---
$conn = DB::conn();
$conn->begin_transaction();
$seedRow(31, 'ProductionEntries', 303, 'PRODUCTION_IN');
$conn->rollback();
$check($rowCount("source_module='ProductionEntries' AND source_id=303") === 0, 'arm6: rolled-back insert leaves no row');

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
