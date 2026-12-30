<?php
declare(strict_types=1);
// Pass 477 disposable rehearsal (copy DB only). Usage: php rehearsal_477.php <APP_ROOT> <print|runner|rollback>
define('APP_ROOT', rtrim((string)($argv[1] ?? ''), '/'));
require_once APP_ROOT . '/vendor/autoload.php';

use App\Core\DB;
use App\Services\AppMigrationService;

$phase = (string)($argv[2] ?? 'print');
$out = ['phase' => $phase, 'database' => DB::fetchOne('SELECT DATABASE() AS db')['db'] ?? null];

$sums = DB::fetchAll('SELECT product_id, COALESCE(SUM(qty_delta),0) AS s FROM stock_ledger_entries GROUP BY product_id ORDER BY product_id ASC') ?: [];
$out['ledger_rows'] = (int)(DB::fetchOne('SELECT COUNT(*) AS c FROM stock_ledger_entries')['c'] ?? -1);
$out['null_location_rows'] = (int)(DB::fetchOne('SELECT COUNT(*) AS c FROM stock_ledger_entries WHERE location_id IS NULL')['c'] ?? -1);
$out['per_product_sums_sha256'] = hash('sha256', json_encode($sums));
$out['products'] = (int)(DB::fetchOne('SELECT COUNT(*) AS c FROM products')['c'] ?? -1);
$out['tables'] = (int)(DB::fetchOne("SELECT COUNT(*) AS c FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_TYPE='BASE TABLE'")['c'] ?? -1);
$out['ledger_records'] = DB::fetchAll("SELECT migration_name, status, version, checksum, applied_at FROM core_app_migrations WHERE app_key='manufacturing.ledger' ORDER BY migration_name ASC") ?: [];

if ($phase === 'runner') {
    $migration = new AppMigrationService();
    $applied = $migration->runMigrations('manufacturing.ledger', '1.0.0', APP_ROOT . '/apps/Manufacturing/modules/Ledger/migrations');
    $out['runner_applied'] = $applied;
} elseif ($phase === 'rollback') {
    $names = ['001_stock_ledger_entries.sql','002_ledger_unique_source.sql','003_stock_locations.sql','004_stock_transfers.sql','005_stock_counts.sql','007_stock_transfer_reversals.sql'];
    foreach ($names as $n) {
        DB::query('DELETE FROM core_app_migrations WHERE app_key=? AND migration_name=?', ['manufacturing.ledger', $n]);
    }
    $out['after_delete_records'] = DB::fetchAll("SELECT migration_name FROM core_app_migrations WHERE app_key='manufacturing.ledger' ORDER BY migration_name ASC") ?: [];
}

echo json_encode($out, JSON_PRETTY_PRINT) . "\n";
