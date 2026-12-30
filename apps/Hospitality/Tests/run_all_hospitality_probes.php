<?php

declare(strict_types=1);

/**
 * Aggregate runner for Hospitality foundation + operator probes.
 *
 * Foundation group covers app/module/route/domain slices; operator group covers the
 * confined /u/{username}/hospitality contribution and action slices. Operator probes
 * are included so contributed operator behavior keeps regression coverage.
 *
 * Usage: php apps/Hospitality/Tests/run_all_hospitality_probes.php
 */

$root = dirname(__DIR__, 3);
require_once $root . '/scripts/testing/DisposableDbTestEntryPointGuard.php';
try {
    $ohTestContext = DisposableDbTestEntryPointGuard::authorize('OH_HOSP', trim((string)(getenv('OH_HOSP_REPO') ?: $root)));
} catch (Throwable $e) {
    fwrite(STDERR, "SKIP: Hospitality DB probe suite is blocked before child bootstrap: {$e->getMessage()}\n");
    exit(2);
}

// Disposable provisioning (Pass 424): hospitality probes assume core +
// Base tables exist (they were authored against a provisioned DB).
// Ensure them idempotently in the disposable database only, so the
// aggregate suite is self-sufficient under the regression runner.
if (!defined('APP_ROOT')) {
    define('APP_ROOT', $ohTestContext['app_root']);
}
require_once APP_ROOT . '/vendor/autoload.php';
(new \App\Services\AppMigrationService())->ensureCoreTables();
\App\Core\DB::query("CREATE TABLE IF NOT EXISTS installed_plugins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    version VARCHAR(20) NOT NULL,
    type ENUM('engine','business') DEFAULT 'business',
    status ENUM('active','inactive') DEFAULT 'active',
    requires_json JSON NULL,
    installed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
(new \App\Services\AppLocalDiscoveryService())->syncLocalApps();
$probeRegistry = new \App\Services\AppRegistryService();
$probeRegistry->setStatus('shell', \App\Services\AppRegistryService::STATUS_ENABLED);
$probeRegistry->setStatus('hospitality', \App\Services\AppRegistryService::STATUS_ENABLED);
$baseTablesSql = (string)file_get_contents(APP_ROOT . '/plugins/Base/migrations/001_base_tables.sql');
if ($baseTablesSql !== '') {
    $probeConn = \App\Core\DB::conn();
    if (!$probeConn->multi_query($baseTablesSql)) {
        throw new \RuntimeException('Base tables provisioning failed: ' . $probeConn->error);
    }
    do {
        $probeConn->store_result();
    } while ($probeConn->more_results() && $probeConn->next_result());
}
$probes = [
    'slice1 registration' => 'apps/Hospitality/Tests/probe_slice1_registration.php',
    'slice2 migrations' => 'apps/Hospitality/Tests/probe_slice2_migrations.php',
    'slice3 modules' => 'apps/Hospitality/Tests/probe_slice3_modules.php',
    'slice4 routes/navigation' => 'apps/Hospitality/Tests/probe_slice4_routes_navigation.php',
    'slice5 rooms/guests CRUD' => 'apps/Hospitality/Tests/probe_slice5_rooms_guests_crud.php',
    'slice6 reservations lifecycle' => 'apps/Hospitality/Tests/probe_slice6_reservations_lifecycle.php',
    'slice7 front desk/folio' => 'apps/Hospitality/Tests/probe_slice7_frontdesk_folio.php',
    'slice8 housekeeping board' => 'apps/Hospitality/Tests/probe_slice8_housekeeping_board.php',
    'operator slice2 contribution' => 'apps/Hospitality/Tests/probe_operator_slice2_contribution.php',
    'operator slice3 view/route' => 'apps/Hospitality/Tests/probe_operator_slice3_view_route.php',
    'operator slice4 housekeeping action' => 'apps/Hospitality/Tests/probe_operator_slice4_housekeeping_action.php',
    'operator slice5 front desk check-in' => 'apps/Hospitality/Tests/probe_operator_slice5_frontdesk_checkin.php',
    'operator slice6 front desk check-out' => 'apps/Hospitality/Tests/probe_operator_slice6_frontdesk_checkout.php',
    'operator slice7 add charge' => 'apps/Hospitality/Tests/probe_operator_slice7_add_charge.php',
    'operator slice8 cancel' => 'apps/Hospitality/Tests/probe_operator_slice8_cancel.php',
    'operator slice9 no-show' => 'apps/Hospitality/Tests/probe_operator_slice9_no_show.php',
    'operator behavioral dispatch' => 'apps/Hospitality/Tests/probe_operator_behavioral.php',
    'operator input identity' => 'apps/Hospitality/Tests/probe_operator_input_identity.php',
    'operator reservation lookup' => 'apps/Hospitality/Tests/probe_operator_reservation_lookup.php',
    'operator reservation search validation' => 'apps/Hospitality/Tests/probe_operator_reservation_search_validation.php',
    'operator reservation search' => 'apps/Hospitality/Tests/probe_operator_reservation_search.php',
    'frontdesk void readiness' => 'apps/Hospitality/Tests/probe_frontdesk_void_readiness.php',
    'install admin lifecycle' => 'apps/Hospitality/Tests/probe_install_admin_lifecycle.php',
    'operator created reservation continuation' => 'apps/Hospitality/Tests/probe_operator_created_reservation_continuation.php',
    'operator housekeeping handoff' => 'apps/Hospitality/Tests/probe_operator_housekeeping_handoff.php',
    'operator reservation continuity' => 'apps/Hospitality/Tests/probe_operator_reservation_continuity.php',
    'operator room assignment' => 'apps/Hospitality/Tests/probe_operator_room_assignment.php',
    'reservation create concurrency' => 'apps/Hospitality/Tests/probe_reservation_create_concurrency.php',
    'reservation identity continuity' => 'apps/Hospitality/Tests/probe_reservation_identity_continuity.php',
    'reservation modification integrity' => 'apps/Hospitality/Tests/probe_reservation_modification_integrity.php',
    'reservation transition authorization' => 'apps/Hospitality/Tests/probe_reservation_transition_authorization.php',
    'reservation transition concurrency' => 'apps/Hospitality/Tests/probe_reservation_transition_concurrency.php',
];

$passed = 0;
echo "== Hospitality Foundation + Operator Probe Suite ==\n";
foreach ($probes as $label => $relativePath) {
    $path = $root . '/' . $relativePath;
    if (!is_file($path)) {
        echo "\nFAIL: {$label} missing at {$relativePath}\n";
        exit(1);
    }

    echo "\n-- {$label} --\n";
    $command = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($path);
    passthru($command, $code);
    if ($code !== 0) {
        echo "\nFAIL: {$label} exited with {$code}\n";
        echo "Result: {$passed}/" . count($probes) . " probe groups passed\n";
        exit($code);
    }
    $passed++;
}

echo "\nResult: {$passed}/" . count($probes) . " probe groups passed\n";
