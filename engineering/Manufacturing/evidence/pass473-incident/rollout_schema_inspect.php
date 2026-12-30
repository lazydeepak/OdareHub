<?php
declare(strict_types=1);
// READ-ONLY schema inspection for Pass 475 incident evidence. SELECT/SHOW only.
define('APP_ROOT', '/Users/lazydeepak/dev/OdareHub');
require_once APP_ROOT . '/vendor/autoload.php';

use App\Core\DB;

$out = [];
$out['database'] = DB::fetchOne('SELECT DATABASE() AS db')['db'] ?? null;
$tables = ['stock_locations', 'stock_transfers', 'stock_counts', 'stock_count_lines', 'stock_transfer_reversals', 'stock_ledger_entries'];
$out['show_create'] = [];
foreach ($tables as $tbl) {
    $row = DB::fetchOne("SHOW CREATE TABLE `$tbl`");
    $out['show_create'][$tbl] = $row['Create Table'] ?? null;
}
$out['ledger_indexes'] = DB::fetchAll("SHOW INDEX FROM stock_ledger_entries WHERE Key_name IN ('uniq_source','idx_stock_ledger_product_location','idx_stock_ledger_product')") ?: [];
$out['ledger_records_now'] = DB::fetchAll("SELECT migration_name, status, version, applied_at FROM core_app_migrations WHERE app_key='manufacturing.ledger' ORDER BY migration_name ASC") ?: [];
$out['all_migration_record_count'] = (int)(DB::fetchOne('SELECT COUNT(*) AS c FROM core_app_migrations')['c'] ?? 0);
file_put_contents($argv[1] ?? 'php://stdout', json_encode($out, JSON_PRETTY_PRINT));
echo "SCHEMA_INSPECT_WRITTEN\n";
