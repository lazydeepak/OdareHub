<?php
declare(strict_types=1);

/**
 * Governed disposable phase-timing qualification for the stock-ledger
 * global rebuild. The runner invokes this probe twice (argv[1] = a|b),
 * each in its own disposable instance:
 *
 *  - Variant A: migration-first table (no uniq_source index).
 *  - Variant B: ensureSchema-first table (UNIQUE uniq_source).
 *
 * Timing instrumentation is patched ONLY into the isolated source copy
 * of LedgerMaintenance.php inside the disposable workspace (tracked
 * application files are never modified): phase marks around product-lock
 * acquisition, synchronized DELETE, each source loop, balance
 * recalculation and commit, plus aggregate exists-check / INSERT
 * counters. Aggregates are emitted as one bounded DIAG summary.
 * Timings are measurements, not SLA assertions.
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: phase-timing authorization unavailable: {$e->getMessage()}\n";
    exit(2);
}

define('APP_ROOT', $guard['app_root']);
require_once APP_ROOT . '/vendor/autoload.php';

spl_autoload_register(static function (string $class): void {
    $map = [
        'Plugins\\Ledger\\' => '/apps/Manufacturing/modules/Ledger/',
        'Plugins\\ProductionEntries\\' => '/apps/Manufacturing/modules/ProductionEntries/',
        'Plugins\\QCEntries\\' => '/apps/Manufacturing/modules/QCEntries/',
        'Plugins\\DispatchEntries\\' => '/apps/Manufacturing/modules/DispatchEntries/',
        'Plugins\\ProductionPlans\\' => '/apps/Manufacturing/modules/ProductionPlans/',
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

require_once APP_ROOT . '/apps/Platform/bootstrap.php';

$variant = (string)($argv[1] ?? 'a');
if (!in_array($variant, ['a', 'b'], true)) {
    echo "INCONCLUSIVE: variant arg must be a or b\n";
    exit(2);
}

// --- Patch ONLY the disposable source copy of LedgerMaintenance.php ---
$ledgerCopy = APP_ROOT . '/apps/Manufacturing/modules/Ledger/LedgerMaintenance.php';
$ledgerOriginal = (string)file_get_contents($ledgerCopy);
$patched = $ledgerOriginal;
$applied = 0;
$replaceOnce = static function (string $anchor, string $replacement) use (&$patched, &$applied): void {
    if (str_contains($patched, $anchor)) {
        $patched = str_replace($anchor, $replacement, $patched);
        $applied++;
    }
};
// Instrumentation state on the class (copy only).
$replaceOnce(
    "final class LedgerMaintenance\n{",
    "final class LedgerMaintenance\n{\n    public static array \$phaseTimes = [];\n    public static int \$phaseExistsCount = 0;\n    public static int \$phaseExistsNs = 0;\n    public static int \$phaseInsertCount = 0;\n    public static int \$phaseInsertNs = 0;\n"
);
// Phase clock start at transactional block entry.
$replaceOnce(
    "            if (\$transactional) {\n                // Serialize synchronized writers",
    "            \$__t0 = hrtime(true); \$__tPrev = \$__t0;\n            if (\$transactional) {\n                // Serialize synchronized writers"
);
// Phase marks (sequential, non-overlapping).
$replaceOnce(
    "\$lockedRows = DB::fetchAll('SELECT id FROM products ORDER BY id ASC FOR UPDATE') ?: [];",
    "\$lockedRows = DB::fetchAll('SELECT id FROM products ORDER BY id ASC FOR UPDATE') ?: [];\n                self::\$phaseTimes['lock_lock'] = (hrtime(true) - \$__tPrev) / 1e9; \$__tPrev = hrtime(true);"
);
$replaceOnce(
    "\$counts['deleted'] = (int)DB::conn()->affected_rows;",
    "\$counts['deleted'] = (int)DB::conn()->affected_rows;\n                    self::\$phaseTimes['delete'] = (hrtime(true) - \$__tPrev) / 1e9; \$__tPrev = hrtime(true);"
);
$replaceOnce(
    "if (DB::fetchOne(\"SHOW TABLES LIKE 'dispatch_entries'\") !== null) {",
    "self::\$phaseTimes['production_loop'] = (hrtime(true) - \$__tPrev) / 1e9; \$__tPrev = hrtime(true);\n            if (DB::fetchOne(\"SHOW TABLES LIKE 'dispatch_entries'\") !== null) {"
);
$replaceOnce(
    "if (DB::fetchOne(\"SHOW TABLES LIKE 'qr_stock_updates'\") !== null) {",
    "self::\$phaseTimes['dispatch_loop'] = (hrtime(true) - \$__tPrev) / 1e9; \$__tPrev = hrtime(true);\n            if (DB::fetchOne(\"SHOW TABLES LIKE 'qr_stock_updates'\") !== null) {"
);
$replaceOnce(
    "if (DB::fetchOne(\"SHOW TABLES LIKE 'qc_entries'\") !== null) {",
    "self::\$phaseTimes['qr_loop'] = (hrtime(true) - \$__tPrev) / 1e9; \$__tPrev = hrtime(true);\n            if (DB::fetchOne(\"SHOW TABLES LIKE 'qc_entries'\") !== null) {"
);
$replaceOnce(
    "self::recalculateBalancesInternal();\n                if (!\$conn->commit()) {",
    "self::\$phaseTimes['qc_loop'] = (hrtime(true) - \$__tPrev) / 1e9; \$__tPrev = hrtime(true);\n                self::recalculateBalancesInternal();\n                self::\$phaseTimes['recalc'] = (hrtime(true) - \$__tPrev) / 1e9; \$__tPrev = hrtime(true);\n                if (!\$conn->commit()) {"
);
// The commit-close anchor above cannot capture post-commit duration
// inside the try; approximate commit duration at the return point by
// recording end-of-try time in the counts return path is complex, so
// commit is measured as residual wall minus summed phases (reported).
// Exists-check + INSERT aggregate timers (4 loops each).
$existsAnchors = [
    "['ProductionEntries', \$entryId, 'PRODUCTION_IN']",
    "['DispatchEntries', \$entryId, 'DISPATCH_OUT']",
    "['QRCode', \$entryId, \$movementType]",
    "['QCEntries', \$entryId, 'PRODUCTION_OUT']",
];
foreach ($existsAnchors as $anchorSuffix) {
    $full = substr($existsAnchors === [] ? '' : '', 0);
    unset($full);
    // Wrap the assignment statement containing this suffix.
    $needle = "\$exists = DB::fetchOne('SELECT id FROM stock_ledger_entries WHERE source_module=? AND source_id=? AND movement_type=? LIMIT 1 FOR UPDATE', " . $anchorSuffix . ");";
    $replaceOnce($needle, "\$__et = hrtime(true); " . $needle . " self::\$phaseExistsNs += hrtime(true) - \$__et; self::\$phaseExistsCount++;");
}
$insertAnchors = [
    "[\$productId, 'PRODUCTION_IN', \$goodQty, 0, 'PE-' . \$entryId, 'ProductionEntries', \$entryId, (string)(\$entry['notes'] ?? '')]",
    "[\$productId, 'DISPATCH_OUT', -abs(\$dispatchQty), 0, 'DE-' . \$entryId, 'DispatchEntries', \$entryId, (string)(\$entry['remarks'] ?? '')]",
    "[\$productId, \$movementType, \$delta, 0, (string)(\$entry['reference_no'] ?? ''), 'QRCode', \$entryId, (string)(\$entry['notes'] ?? '')]",
    "[\$productId, 'PRODUCTION_OUT', -abs(\$failQty), 0, 'QC-' . \$entryId, 'QCEntries', \$entryId, (string)(\$entry['remarks'] ?? '')]",
];
foreach ($insertAnchors as $valuesAnchor) {
    // Time from the DB::query( immediately preceding this values array
    // to the closing ");" of that statement: wrap by inserting the
    // start before the query via its unique values line context.
    $stmtEnd = $valuesAnchor . "\n                    );";
    $replaceOnce($stmtEnd, $valuesAnchor . "\n                    ); self::\$phaseInsertNs += hrtime(true) - \$__it; self::\$phaseInsertCount++;");
    // Insert the start marker before the DB::query( call that owns
    // this values array: locate by replacing the query opener that
    // precedes it - handled by prefixing the values line's statement
    // via a marker on the query line is ambiguous, so instead record
    // start at the preceding exists-close is wrong. Use a simpler
    // robust approach: set $__it at each loop iteration start anchor
    // (the $exists assignment line already timed) is also wrong.
    // Fallback marker: set $__it right before this specific INSERT
    // statement by anchoring on its opening line + first values line.
    $openNeedle = "DB::query(\n                        'INSERT INTO stock_ledger_entries (product_id, movement_type, qty_delta, balance_after, reference_no, source_module, source_id, notes) VALUES (?,?,?,?,?,?,?,?)',\n                        " . $valuesAnchor;
    $replaceOnce($openNeedle, "\$__it = hrtime(true); DB::query(\n                        'INSERT INTO stock_ledger_entries (product_id, movement_type, qty_delta, balance_after, reference_no, source_module, source_id, notes) VALUES (?,?,?,?,?,?,?,?)',\n                        " . $valuesAnchor);
}
file_put_contents($ledgerCopy, $patched);
$expectedAnchors = 2 + 6 + 4 + 8; // state+clock, phase marks, exists, insert(open+close)
echo 'DIAG variant=' . $variant . ' patch_applied=' . $applied . ' expected=' . $expectedAnchors . ' copy=' . $ledgerCopy . "\n";
// Tracked-file untouched evidence: repo original must not contain markers.
$trackedLedger = (string)file_get_contents($repositoryRoot . '/apps/Manufacturing/modules/Ledger/LedgerMaintenance.php');

require_once APP_ROOT . '/apps/Manufacturing/modules/Ledger/LedgerMaintenance.php';

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label, string $detail = '') use (&$passed, &$failed): void {
    echo ($condition ? 'PASS ' : 'FAIL ') . $label . ($detail !== '' ? ": {$detail}" : '') . "\n";
    $condition ? $passed++ : $failed++;
};
$diag = static function (string $label, mixed $value): void {
    echo 'DIAG ' . $label . '=' . (is_string($value) ? $value : json_encode($value)) . "\n";
};

$check($applied === $expectedAnchors, 'instrumentation anchors applied in disposable copy only', $applied . '/' . $expectedAnchors);
$check(!str_contains($trackedLedger, 'phaseTimes'), 'tracked LedgerMaintenance.php untouched (no phase markers)');

$migration = new AppMigrationService();
$migration->ensureCoreTables();
DB::query("CREATE TABLE IF NOT EXISTS users (id INT AUTO_INCREMENT PRIMARY KEY, email VARCHAR(190) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL DEFAULT '', display_name VARCHAR(190) NULL, username VARCHAR(190) NULL, role VARCHAR(50) NOT NULL DEFAULT 'User', authority_role VARCHAR(50) NULL, role_tier VARCHAR(50) NULL, account_status VARCHAR(30) NOT NULL DEFAULT 'active', twofa_enabled TINYINT(1) NOT NULL DEFAULT 0, twofa_secret VARCHAR(255) NULL, auth_session_version INT NOT NULL DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$migration->runMigrations('platform.organization', 'qualification', APP_ROOT . '/apps/Platform/modules/Organization/migrations');
$migration->runMigrations('shared', 'qualification', APP_ROOT . '/apps/Shared/migrations');
$productsFixture = APP_ROOT . '/storage/phasetiming-products-' . bin2hex(random_bytes(6));
mkdir($productsFixture, 0700, true);
foreach (glob(APP_ROOT . '/apps/Manufacturing/modules/Products/migrations/*.sql') ?: [] as $file) {
    if (basename($file) === '007_products_processing_dispatch_mode.sql') {
        continue;
    }
    copy($file, $productsFixture . '/' . basename($file));
}
$migration->runMigrations('manufacturing.products', 'qualification', $productsFixture);
$migration->runMigrations('manufacturing.production_entries', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/migrations');
$migration->runMigrations('manufacturing.dispatch_entries', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/DispatchEntries/migrations');
$migration->runMigrations('manufacturing.qc_entries', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/QCEntries/migrations');
if ($variant === 'a') {
    $migration->runMigrations('manufacturing.ledger', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/Ledger/migrations');
} else {
    \Plugins\Ledger\LedgerMaintenance::ensureSchema();
}
\App\Core\AuditLogService::ensureSchema();

echo 'DIAG php=' . PHP_VERSION . ' mysql=' . json_encode(DB::fetchOne('SELECT VERSION() AS v, @@transaction_isolation AS iso, @@innodb_lock_wait_timeout AS lwt')) . "\n";
$indexRows = DB::fetchAll('SHOW INDEX FROM stock_ledger_entries') ?: [];
$hasUniq = array_filter($indexRows, static fn (array $r): bool => ($r['Key_name'] ?? '') === 'uniq_source') !== [];
$check($variant === 'b' ? $hasUniq : !$hasUniq, 'variant ' . $variant . ' provenance (' . ($hasUniq ? 'uniq_source present' : 'no uniq_source') . ')');

// Identical seed to schema-variants probe: 10 products x (200+100+100).
$productIds = [];
for ($p = 0; $p < 10; $p++) {
    DB::query('INSERT INTO products (parts_name, parts_number) VALUES (?,?)', ['Phase Part ' . ($p + 1), 'PT-' . $variant . '-' . ($p + 1)]);
    $productIds[] = (int)DB::conn()->insert_id;
}
$bulkInsert = static function (string $sqlPrefix, array $rowSqlList): void {
    foreach (array_chunk($rowSqlList, 1000) as $chunk) {
        DB::query($sqlPrefix . implode(',', $chunk));
    }
};
$today = date('Y-m-d');
foreach ($productIds as $productId) {
    $rows = [];
    for ($i = 0; $i < 200; $i++) {
        $rows[] = "('{$today}','Day',1,{$productId},2,0,2,'Posted')";
    }
    $bulkInsert("INSERT INTO production_entries (production_date, shift, machine_id, product_id, produced_qty, rejected_qty, good_qty, status) VALUES ", $rows);
    $rows = [];
    for ($i = 0; $i < 100; $i++) {
        $rows[] = "({$productId},'{$today}',1,'completed','in_house')";
    }
    $bulkInsert("INSERT INTO dispatch_entries (product_id, dispatch_date, dispatchable_qty, completion_status, source_type) VALUES ", $rows);
    $rows = [];
    for ($i = 0; $i < 100; $i++) {
        $rows[] = "({$productId},1,0,1)";
    }
    $bulkInsert("INSERT INTO qc_entries (product_id, checked_qty, pass_qty, fail_qty) VALUES ", $rows);
}

$t0 = microtime(true);
$counts = \Plugins\Ledger\LedgerMaintenance::rebuildFromSources(true);
$wall = microtime(true) - $t0;
$diag('wall_seconds', number_format($wall, 3));
$check(($counts['production'] ?? 0) === 2000 && ($counts['dispatch'] ?? 0) === 1000 && ($counts['qc'] ?? 0) === 1000,
    'rebuild inserts seeded 4000 synced rows', json_encode($counts));

$phaseTimes = \Plugins\Ledger\LedgerMaintenance::$phaseTimes;
$existsCount = \Plugins\Ledger\LedgerMaintenance::$phaseExistsCount;
$existsSeconds = \Plugins\Ledger\LedgerMaintenance::$phaseExistsNs / 1e9;
$insertCount = \Plugins\Ledger\LedgerMaintenance::$phaseInsertCount;
$insertSeconds = \Plugins\Ledger\LedgerMaintenance::$phaseInsertNs / 1e9;
$phaseSum = 0.0;
foreach (['lock_lock', 'delete', 'production_loop', 'dispatch_loop', 'qr_loop', 'qc_loop', 'recalc'] as $phaseName) {
    $secs = (float)($phaseTimes[$phaseName] ?? -1.0);
    $phaseSum += max(0.0, $secs);
    $diag('phase_' . $phaseName . '_seconds', number_format($secs, 3));
    $diag('phase_' . $phaseName . '_pct_wall', $wall > 0 ? number_format(100.0 * $secs / $wall, 1) : '0');
}
$diag('exists_count', (string)$existsCount);
$diag('exists_seconds', number_format($existsSeconds, 3));
$diag('insert_count', (string)$insertCount);
$diag('insert_seconds', number_format($insertSeconds, 3));
$diag('phase_sum_seconds', number_format($phaseSum, 3));
$diag('unaccounted_seconds', number_format(max(0.0, $wall - $phaseSum), 3));
$diag('instrumentation_overhead_note', 'hrtime pairs per statement; exists/insert sub-timers are nested inside loop phases and are not added to phase sums');

$check($existsCount === 0, 'exists-check skipped for all locked-product sources (0)', (string)$existsCount);
$check($insertCount === 4000, 'ledger INSERT executed once per seeded source (4000)', (string)$insertCount);
$check(isset($phaseTimes['lock_lock'], $phaseTimes['delete'], $phaseTimes['production_loop'], $phaseTimes['dispatch_loop'], $phaseTimes['qr_loop'], $phaseTimes['qc_loop'], $phaseTimes['recalc']),
    'all phase marks recorded');
$check($phaseSum > 0.0 && $phaseSum <= $wall * 1.15, 'phase sum reconciles within wall time (15% tolerance)', json_encode([$phaseSum, $wall]));

$synced = (int)(DB::fetchOne("SELECT COUNT(*) AS c FROM stock_ledger_entries WHERE source_module IN ('ProductionEntries','DispatchEntries','QCEntries','QRCode')")['c'] ?? -1);
$check($synced === 4000, 'final synced count 4000', (string)$synced);
$dups = DB::fetchAll("SELECT source_module, source_id, movement_type, COUNT(*) AS c FROM stock_ledger_entries WHERE source_module IN ('ProductionEntries','DispatchEntries','QCEntries','QRCode') GROUP BY source_module, source_id, movement_type HAVING c > 1 LIMIT 5") ?: [];
$check($dups === [], 'no duplicate synced sources', json_encode($dups));
$chainsOk = true;
foreach ($productIds as $productId) {
    $rows = DB::fetchAll('SELECT qty_delta, balance_after FROM stock_ledger_entries WHERE product_id=? ORDER BY created_at ASC, id ASC', [$productId]) ?: [];
    $balance = 0.0;
    foreach ($rows as $r) {
        $balance += (float)$r['qty_delta'];
        if (abs(((float)$r['balance_after']) - $balance) > 0.001) {
            $chainsOk = false;
            $diag('chain_broken_product', (string)$productId);
            break 2;
        }
    }
}
$check($chainsOk, 'all product balance chains consistent');

// Restore the disposable copy byte-for-byte so the runner's staged
// source manifest verification passes (instrumentation was copy-local
// and temporary by design; tracked files were never touched).
file_put_contents($ledgerCopy, $ledgerOriginal);
$diag('copy_restored', hash('sha256', (string)file_get_contents($ledgerCopy)) === hash('sha256', $ledgerOriginal) ? 'yes' : 'no');

echo sprintf("RESULTS variant=%s passed=%d failed=%d\n", $variant, $passed, $failed);
exit($failed === 0 ? 0 : 1);
