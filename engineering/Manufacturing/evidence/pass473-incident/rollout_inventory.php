<?php
declare(strict_types=1);
// Read-only inventory of odarehub_demo for Pass 473 rollout. Usage: php rollout_inventory.php <output.json>
define('APP_ROOT', '/Users/lazydeepak/dev/OdareHub');
require_once APP_ROOT . '/vendor/autoload.php';

use App\Core\DB;

$out = [];
$out['database'] = DB::fetchOne('SELECT DATABASE() AS db, VERSION() AS v')['db'] ?? null;
$out['server_version'] = DB::fetchOne('SELECT VERSION() AS v')['v'] ?? null;

$migTable = DB::fetchOne("SELECT COUNT(*) AS c FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='core_app_migrations'");
$out['core_app_migrations_exists'] = (int)($migTable['c'] ?? 0) === 1;
$out['ledger_migration_records'] = [];
if ($out['core_app_migrations_exists']) {
    $out['ledger_migration_records'] = DB::fetchAll(
        "SELECT migration_name, version, status, checksum, applied_at FROM core_app_migrations WHERE app_key='manufacturing.ledger' ORDER BY migration_name ASC"
    ) ?: [];
}
$out['core_apps_ledger_rows'] = [];
$appsTable = DB::fetchOne("SELECT COUNT(*) AS c FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='core_apps'");
if ((int)($appsTable['c'] ?? 0) === 1) {
    $out['core_apps_ledger_rows'] = DB::fetchAll(
        "SELECT app_key, version FROM core_apps WHERE app_key LIKE '%ledger%' OR app_key LIKE 'manufacturing%' ORDER BY app_key ASC LIMIT 20"
    ) ?: [];
}

$tables = [];
foreach (['stock_ledger_entries','stock_locations','stock_transfers','stock_transfer_reversals','stock_counts','stock_count_lines','products','org_companies'] as $tbl) {
    $row = DB::fetchOne("SELECT COUNT(*) AS c FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?", [$tbl]);
    $tables[$tbl] = (int)($row['c'] ?? 0) === 1;
}
$out['tables_present'] = $tables;

$col = static function (string $table, string $column): ?array {
    return DB::fetchOne(
        "SELECT COLUMN_NAME, IS_NULLABLE, COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?",
        [$table, $column]
    );
};
$out['ledger_location_id_column'] = $col('stock_ledger_entries', 'location_id');
$out['transfers_to_location_column'] = $col('stock_transfers', 'to_location_id');
$out['uniq_source_index'] = [];
if ($tables['stock_ledger_entries']) {
    $out['uniq_source_index'] = DB::fetchAll("SHOW INDEX FROM stock_ledger_entries WHERE Key_name='uniq_source'") ?: [];
}
$out['row_counts'] = [];
foreach (['stock_ledger_entries','stock_locations','stock_transfers','stock_transfer_reversals','stock_counts','stock_count_lines','products','org_companies'] as $tbl) {
    $out['row_counts'][$tbl] = $tables[$tbl]
        ? (int)(DB::fetchOne("SELECT COUNT(*) AS c FROM `$tbl`")['c'] ?? 0)
        : null;
}
$out['ledger_null_location_rows'] = $tables['stock_ledger_entries'] && $out['ledger_location_id_column'] !== null
    ? (int)(DB::fetchOne('SELECT COUNT(*) AS c FROM stock_ledger_entries WHERE location_id IS NULL')['c'] ?? 0)
    : null;
$sums = [];
if ($tables['stock_ledger_entries']) {
    $sums = DB::fetchAll('SELECT product_id, COALESCE(SUM(qty_delta),0) AS s FROM stock_ledger_entries GROUP BY product_id ORDER BY product_id ASC') ?: [];
}
$out['per_product_sums'] = $sums;
$out['per_product_sums_sha256'] = hash('sha256', json_encode($sums));

file_put_contents($argv[1] ?? 'php://stdout', json_encode($out, JSON_PRETTY_PRINT));
echo "INVENTORY_WRITTEN\n";
