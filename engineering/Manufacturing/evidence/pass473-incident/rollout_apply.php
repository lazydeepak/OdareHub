<?php
declare(strict_types=1);
// Pass 473 scoped apply: ONLY the four Owner-authorized Ledger migrations,
// each through the governed additive checker (AppSchemaSyncService), with
// runner-identical ledger recording. Blanket runMigrations() is NOT used
// because 001/002 are unrecorded on the target and outside the authorized set.
define('APP_ROOT', '/Users/lazydeepak/dev/OdareHub');
require_once APP_ROOT . '/vendor/autoload.php';

use App\Core\DB;
use App\Services\AppSchemaSyncService;

$dir = APP_ROOT . '/apps/Manufacturing/modules/Ledger/migrations';
$authorized = [
    '003_stock_locations.sql',
    '004_stock_transfers.sql',
    '005_stock_counts.sql',
    '007_stock_transfer_reversals.sql',
];
$appKey = 'manufacturing.ledger';
$version = '1.0.0';

$results = [];
foreach ($authorized as $name) {
    $existing = DB::fetchOne(
        'SELECT id, status, checksum FROM core_app_migrations WHERE app_key=? AND migration_name=? LIMIT 1',
        [$appKey, $name]
    );
    if (is_array($existing) && ($existing['status'] ?? '') === 'applied') {
        $results[] = ['migration' => $name, 'state' => 'already_applied'];
        continue;
    }
    if (is_array($existing)) {
        $results[] = ['migration' => $name, 'state' => 'blocked_existing_record', 'status' => $existing['status'] ?? null];
        continue;
    }
    $sql = (string)file_get_contents($dir . '/' . $name);
    $checksum = hash('sha256', $sql);
    try {
        AppSchemaSyncService::runMigrationSql($appKey, $name, $sql);
        DB::query(
            'INSERT INTO core_app_migrations (app_key, version, migration_name, checksum, status) VALUES (?,?,?,?,?)',
            [$appKey, $version, $name, $checksum, 'applied']
        );
        $results[] = ['migration' => $name, 'state' => 'applied', 'checksum' => $checksum];
    } catch (\Throwable $e) {
        try {
            DB::query(
                'INSERT INTO core_app_migrations (app_key, version, migration_name, checksum, status, error_text) VALUES (?,?,?,?,?,?)',
                [$appKey, $version, $name, $checksum, 'failed', $e->getMessage()]
            );
        } catch (\Throwable) {
        }
        $results[] = ['migration' => $name, 'state' => 'failed', 'error' => $e->getMessage()];
        break;
    }
}
echo json_encode($results, JSON_PRETTY_PRINT) . "\n";
