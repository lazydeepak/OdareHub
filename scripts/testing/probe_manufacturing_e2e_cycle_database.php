<?php

declare(strict_types=1);

/**
 * Governed disposable-database end-to-end qualification (Pass 215,
 * Owner approval OWNER-DEC-20261228T101356Z-01 priority 1): an
 * isolated environment with planner, operator, QC, assembly, and
 * shift-leader actors exercising the full injection-molding cycle
 * through owning services — planning -> material consumption ->
 * production recording -> QC inspection -> assembly progress ->
 * shift handover — with organization isolation and downstream
 * visibility assertions at each boundary.
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: e2e cycle authorization unavailable: {$e->getMessage()}\n";
    exit(2);
}

define('APP_ROOT', $guard['app_root']);
require_once APP_ROOT . '/vendor/autoload.php';

$_SESSION = [];
\App\Core\Auth::bootSession();

// Per-actor assignment-context stubs (platform contracts).
$GLOBALS['probe_contexts'] = [];
final class E2EProbeContext
{
    public function resolveUserContext(?array $user): array
    {
        $id = (int)($user['id'] ?? 0);
        return $GLOBALS['probe_contexts'][$id] ?? [];
    }
}
final class E2EProbePolicy
{
    public function isAppEnabled(string $app): bool
    {
        return strtolower($app) === 'manufacturing';
    }
    public function canAccessModule(?array $user, string $key): bool
    {
        return true;
    }
}
function platform_user_context_contract(): object
{
    return new E2EProbeContext();
}
function platform_user_access_policy_contract(): object
{
    return new E2EProbePolicy();
}

use App\Core\DB;
use App\Services\AppMigrationService;
use Apps\Manufacturing\Services\ProcessingOperationService;
use Apps\Manufacturing\Services\ProductionOperationService;
use Apps\Shell\Services\ShiftHandoffService;
use Plugins\MaterialManagement\Services\MaterialManagementService;
use Plugins\MaterialManagement\Services\MaterialSchemaService;
use Plugins\ProductionEntries\Services\ProductionEntryRecordingService;

require_once APP_ROOT . '/apps/Manufacturing/Services/ProductionOperationService.php';
require_once APP_ROOT . '/apps/Manufacturing/Services/ProcessingOperationService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/MaterialManagement/Services/MaterialSchemaService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/MaterialManagement/Services/MaterialManagementService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/EntityDefinition.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/ProductionEntryHooks.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/ProductionEntryPolicies.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/ProductionEntryService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/Services/ProductionEntryRecordingService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/QCEntries/EntityDefinition.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/QCEntries/QCEntryHooks.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/QCEntries/QCEntryPolicies.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/QCEntries/QCEntryService.php';
\Plugins\QCEntries\register_qc_entry_entity();
require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/EntityDefinition.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/ProductionPlanHooks.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/ProductionPlanPolicies.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/ProductionPlanService.php';
\Plugins\ProductionPlans\register_production_plan_entity();
require_once APP_ROOT . '/apps/Shell/Services/ShiftHandoffService.php';

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label, string $detail = '') use (&$passed, &$failed): void {
    echo ($condition ? 'PASS ' : 'FAIL ') . $label . ($detail !== '' ? ": {$detail}" : '') . "\n";
    $condition ? $passed++ : $failed++;
};

$migration = new AppMigrationService();
$migration->ensureCoreTables();
DB::query("CREATE TABLE IF NOT EXISTS users (id INT AUTO_INCREMENT PRIMARY KEY, email VARCHAR(190) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL DEFAULT '', display_name VARCHAR(190) NULL, username VARCHAR(190) NULL, role VARCHAR(50) NOT NULL DEFAULT 'User', authority_role VARCHAR(50) NULL, role_tier VARCHAR(50) NULL, account_status VARCHAR(30) NOT NULL DEFAULT 'active', twofa_enabled TINYINT(1) NOT NULL DEFAULT 0, twofa_secret VARCHAR(255) NULL, auth_session_version INT NOT NULL DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$migration->runMigrations('platform.organization', 'qualification', APP_ROOT . '/apps/Platform/modules/Organization/migrations');
$migration->runMigrations('manufacturing.production_plans', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/ProductionPlans/migrations');
$entriesFixture = APP_ROOT . '/storage/e2e-entries-' . bin2hex(random_bytes(6));
mkdir($entriesFixture, 0700, true);
foreach (['001_production_entries.sql', '002_ipm037_plan_references_and_actuals.sql', '003_ipm038_submission_identity.sql'] as $file) {
    copy(APP_ROOT . '/apps/Manufacturing/modules/ProductionEntries/migrations/' . $file, $entriesFixture . '/' . $file);
}
$migration->runMigrations('manufacturing.production_entries', 'qualification', $entriesFixture);
$migration->runMigrations('manufacturing.qc_entries', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/QCEntries/migrations');
$migration->runMigrations('manufacturing.dispatch_entries', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/DispatchEntries/migrations');
DB::query("CREATE TABLE IF NOT EXISTS daily_orders (id INT AUTO_INCREMENT PRIMARY KEY, organization_id INT NULL, product_id INT NOT NULL, qty DECIMAL(14,2) NOT NULL DEFAULT 0, coverage_pct DECIMAL(8,2) NULL, coverage_status VARCHAR(40) NULL, usable_stock_qty DECIMAL(14,2) NULL, shortage_qty DECIMAL(14,2) NULL, planned_supply_qty DECIMAL(14,2) NULL, status VARCHAR(40) NULL, order_date DATE NULL, required_date DATE NULL, customer_name VARCHAR(190) NULL, dispatch_deadline DATETIME NULL, notes TEXT NULL)");
DB::query("CREATE TABLE IF NOT EXISTS part_molds (id INT AUTO_INCREMENT PRIMARY KEY, product_id INT NOT NULL, mold_code VARCHAR(90) NOT NULL DEFAULT '', mold_name VARCHAR(190) NOT NULL DEFAULT '', organization_id INT NULL)");
$migration->runMigrations('manufacturing.injection_molding', 'qualification', APP_ROOT . '/apps/Manufacturing/modules/InjectionMolding/migrations');
MaterialSchemaService::ensureSchema();

DB::query("CREATE TABLE IF NOT EXISTS products (id INT AUTO_INCREMENT PRIMARY KEY, parts_name VARCHAR(190) NOT NULL DEFAULT '', parts_number VARCHAR(190) NOT NULL DEFAULT '', organization_id INT NULL, is_active TINYINT(1) NOT NULL DEFAULT 1, item_ref VARCHAR(120) NULL)");
DB::query("ALTER TABLE products ADD COLUMN supply_mode VARCHAR(40) NULL");
DB::query("ALTER TABLE products ADD COLUMN requires_ipm_qc TINYINT(1) NOT NULL DEFAULT 1");
DB::query("ALTER TABLE products ADD COLUMN requires_assembly TINYINT(1) NOT NULL DEFAULT 0");
DB::query("ALTER TABLE products ADD COLUMN dispatch_as_is TINYINT(1) NOT NULL DEFAULT 0");
DB::query("ALTER TABLE products ADD COLUMN fulfillment_mode VARCHAR(40) NULL");
DB::query("ALTER TABLE products ADD COLUMN activity_type VARCHAR(40) NULL");
DB::query("CREATE TABLE IF NOT EXISTS machines (id INT AUTO_INCREMENT PRIMARY KEY, machine_no VARCHAR(90) NOT NULL DEFAULT '', machine_name VARCHAR(190) NOT NULL DEFAULT '', organization_id INT NULL, is_active TINYINT(1) NOT NULL DEFAULT 1, status VARCHAR(50) NULL, operational_state VARCHAR(40) NULL, operational_state_updated_at DATETIME NULL, operational_state_updated_by INT NULL)");

$suffix = bin2hex(random_bytes(4));
DB::query('INSERT INTO org_companies (company_code, company_name, is_active) VALUES (?,?,1)', ['E2E-' . $suffix, 'E2E Org']);
$orgId = (int)DB::conn()->insert_id;

$makeActor = static function (string $label, string $role, string $profile) use ($suffix, $orgId): array {
    DB::query('INSERT INTO users (email, password_hash, username, display_name, role, authority_role, role_tier) VALUES (?,?,?,?,?,?,?)', ['e2e-' . $label . '-' . $suffix . '@example.test', 'not-used', 'e2e' . $label . $suffix, 'E2E ' . $label, $role, 'app_user', 'editor']);
    $id = (int)DB::conn()->insert_id;
    DB::query('INSERT INTO org_user_memberships (user_id, organization_id, status, activated_at) VALUES (?,?,?,NOW())', [$id, $orgId, 'active']);
    $actor = ['id' => $id, 'email' => 'e2e-' . $label . '-' . $suffix . '@example.test', 'username' => 'e2e' . $label . $suffix, 'display_name' => 'E2E ' . $label, 'role' => $role, 'authority_role' => 'app_user'];
    $GLOBALS['probe_contexts'][$id] = [
        'active_assigned_apps' => ['manufacturing'],
        'access_profiles' => [$profile],
        'app_roles' => [strtolower(str_replace(' ', '_', $role))],
        'duty_codes' => [],
        'authority_role' => 'app_user',
        'account_class' => 'app_user',
        'dashboard_type' => strtolower(str_replace(' ', '_', $role)),
        'scope' => ['machine_ids' => [], 'part_ids' => []],
    ];
    return $actor;
};
$planner = $makeActor('planner', 'Production Leader', 'manufacturing_planning');
$operator = $makeActor('operator', 'Operator', 'production_operations');
$qcLeader = $makeActor('qc', 'QC Leader', 'qc_coordination');
$assemblyLeader = $makeActor('assembly', 'Assembly Leader', 'assembly_operations');
$shiftLeader = $makeActor('shift', 'Production Leader', 'production_coordination');

DB::query('INSERT INTO products (parts_name, parts_number, organization_id, is_active) VALUES (?,?,?,1)', ['E2E Part', 'E2EP-' . $suffix, $orgId]);
$productId = (int)DB::conn()->insert_id;
foreach ([$planner, $operator, $qcLeader, $assemblyLeader, $shiftLeader] as $actor) {
    $GLOBALS['probe_contexts'][(int)$actor['id']]['scope']['part_ids'] = [$productId];
}
DB::query('INSERT INTO machines (machine_no, machine_name, organization_id, is_active, status) VALUES (?,?,?,1,?)', ['E2EM-' . $suffix, 'E2E Machine', $orgId, 'Available']);
$machineId = (int)DB::conn()->insert_id;
foreach ([$planner, $operator, $qcLeader, $assemblyLeader, $shiftLeader] as $actor) {
    $GLOBALS['probe_contexts'][(int)$actor['id']]['scope']['machine_ids'] = [$machineId];
}

// Material master + opening stock through the owning service.
DB::query("INSERT INTO materials (material_number, material_name, material_code, uom, unit, is_active) VALUES (?, 'E2E Resin', ?, 'kg', 'kg', 1)", ['E2EMAT-' . $suffix, 'E2EMC-' . $suffix]);
$materialId = (int)DB::conn()->insert_id;
MaterialManagementService::postLedgerAdjustment([
    'material_id' => $materialId, 'movement_type' => 'receipt', 'qty_delta' => 100.0,
    'notes' => 'e2e opening receipt', 'reference_type' => 'receipt', 'ledger_reference' => 'E2E-OPEN-' . $suffix,
], (int)$operator['id']);
$stockAfterReceipt = (float)(DB::fetchOne('SELECT COALESCE(SUM(qty_delta),0) AS q FROM material_ledger WHERE material_id = ?', [$materialId])['q'] ?? 0);
$check(abs($stockAfterReceipt - 100.0) < 0.001, 'material receipt credits stock through owning service', (string)$stockAfterReceipt);

// Released mold revision fixture for the pinned-plan path.
DB::query('INSERT INTO part_molds (product_id, mold_code, mold_name, organization_id) VALUES (?,?,?,?)', [$productId, 'E2EMOLD-' . $suffix, 'E2E Mold', $orgId]);
$moldId = (int)DB::conn()->insert_id;
DB::query(
    "INSERT INTO ipm_mold_revisions (mold_id, organization_id, revision_no, status, cavity_count, cycle_time_sec, runner_type, released_at, released_by_user_id) VALUES (?, ?, 1, 'released', 2, 30, 'cold', NOW(), ?)",
    [$moldId, $orgId, (int)$planner['id']]
);
$moldRevisionId = (int)DB::conn()->insert_id;

// 1) Planner creates the production plan (pinned revision stamps organization).
$_SESSION['user_id'] = (int)$planner['id'];
$planId = ProductionOperationService::createOperatorPlan([
    'machine_id' => $machineId, 'product_id' => $productId,
    'plan_date' => date('Y-m-d'), 'planned_qty' => 40,
    'mold_id' => $moldId, 'mold_revision_id' => $moldRevisionId,
], $planner);
$planRow = DB::fetchOne('SELECT * FROM production_plans WHERE id = ?', [$planId]);
$check(is_array($planRow) && (int)$planRow['organization_id'] === $orgId && ($planRow['status'] ?? '') === 'Planned', 'planner plan created Planned with derived organization', json_encode([$planRow['status'] ?? null, $planRow['organization_id'] ?? null]));

// 2) Operator consumes material (the delegated Work Entry path).
MaterialManagementService::postLedgerAdjustment([
    'material_id' => $materialId, 'movement_type' => 'issue_to_production', 'qty_delta' => -8.0,
    'notes' => 'e2e consumption', 'reference_type' => 'work_entry_consume',
], (int)$operator['id']);
$stockAfterIssue = (float)(DB::fetchOne('SELECT COALESCE(SUM(qty_delta),0) AS q FROM material_ledger WHERE material_id = ?', [$materialId])['q'] ?? 0);
$check(abs($stockAfterIssue - 92.0) < 0.001, 'material consumption debits stock via owning service', (string)$stockAfterIssue);

// 2a) Setup gate: pinned plan cannot start while mold setup is open.
DB::query("CREATE TABLE IF NOT EXISTS machine_interventions (id INT AUTO_INCREMENT PRIMARY KEY, machine_id INT NOT NULL, organization_id INT NOT NULL, reason_code VARCHAR(40) NOT NULL, intervention_state ENUM('open','closed') NOT NULL DEFAULT 'open', prior_operational_state VARCHAR(40) NULL, note VARCHAR(255) NULL, opened_at DATETIME NOT NULL, opened_by_user_id INT NOT NULL, closed_at DATETIME NULL, closed_by_user_id INT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP)");
require_once APP_ROOT . '/apps/Manufacturing/modules/Machines/Services/MachineOperationalStateService.php';
$setupContext = new \Apps\Platform\Services\OrganizationMembershipContext((int)$operator['id'], $orgId, 'fp');
$setup = \Plugins\Machines\Services\MachineOperationalStateService::openIntervention($machineId, 'mold_change', 'e2e setup', (int)$operator['id'], $setupContext);
$check(($setup['state'] ?? '') === 'recorded' && ($setup['operational_state'] ?? '') === 'setup', 'setup intervention opened into setup state', json_encode($setup));
$gateThrew = false;
try {
    ProductionOperationService::applyOperatorMutation($planId, 'InProgress', $operator);
} catch (Throwable $e) {
    $gateThrew = str_contains($e->getMessage(), 'setup_in_progress');
}
$planStatusAfterGate = DB::fetchOne('SELECT status FROM production_plans WHERE id = ?', [$planId]);
$check($gateThrew && ($planStatusAfterGate['status'] ?? '') === 'Planned', 'pinned plan start refused while setup open', json_encode($planStatusAfterGate));
$focusDuringSetup = ProductionOperationService::operatorFocus(date('Y-m-d'), $operator);
$setupFlagDuring = null;
foreach ((array)($focusDuringSetup['queue_rows'] ?? []) as $focusRow) {
    if ((int)($focusRow['id'] ?? 0) === $planId) {
        $setupFlagDuring = $focusRow['setup_in_progress'] ?? null;
    }
}
$check($setupFlagDuring === true, 'production focus flags pinned plan setup blocked before start attempt (Pass 281)', json_encode($setupFlagDuring));
if (!class_exists('Plugins\\Machines\\Services\\MachineAvailabilityReadService', false)) {
    require_once APP_ROOT . '/apps/Manufacturing/modules/Machines/Services/MachineAvailabilityReadService.php';
}
$availabilityMethod = new ReflectionMethod(\Apps\Manufacturing\Services\OperatorLayerAdapters\MachinesAdapter::class, 'machineAvailabilityForRows');
$availabilityDuring = $availabilityMethod->invoke(null, ['next_queue' => [['id' => $planId, 'machine_id' => $machineId, 'machine_organization_id' => $orgId]]], $operator);
$nextPinnedDuring = $availabilityDuring[$machineId]['next_pinned_plan'] ?? null;
$check(is_array($nextPinnedDuring) && (int)($nextPinnedDuring['id'] ?? 0) === $planId, 'machines adapter surfaces next pinned plan for setup context (Pass 283)', json_encode($nextPinnedDuring));
$closed = \Plugins\Machines\Services\MachineOperationalStateService::closeIntervention((int)$setup['intervention_id'], (int)$operator['id'], $setupContext);
$check(($closed['state'] ?? '') === 'recorded', 'setup intervention closed (changeover complete)', json_encode($closed));

// 2b) Operator starts the plan (governed status transition).
$_SESSION['user_id'] = (int)$operator['id'];
ProductionOperationService::applyOperatorMutation($planId, 'InProgress', $operator);
$startedRow = DB::fetchOne('SELECT status FROM production_plans WHERE id = ?', [$planId]);
$check(($startedRow['status'] ?? '') === 'InProgress', 'operator starts plan via governed mutation', json_encode($startedRow));
$focusAfterClose = ProductionOperationService::operatorFocus(date('Y-m-d'), $operator);
$setupFlagAfter = null;
foreach ((array)($focusAfterClose['queue_rows'] ?? []) as $focusRow) {
    if ((int)($focusRow['id'] ?? 0) === $planId) {
        $setupFlagAfter = $focusRow['setup_in_progress'] ?? null;
    }
}
$check($setupFlagAfter === false, 'production focus clears setup flag after setup closes (Pass 281)', json_encode($setupFlagAfter));
$availabilityAfter = $availabilityMethod->invoke(null, ['next_queue' => [['id' => $planId, 'machine_id' => $machineId, 'machine_organization_id' => $orgId]]], $operator);
$check(($availabilityAfter[$machineId]['next_pinned_plan'] ?? null) === null, 'machines adapter clears next pinned plan after start (Pass 283)', json_encode($availabilityAfter[$machineId]['next_pinned_plan'] ?? null));

// 2c) Handoff date scope: past-date notes are readable + counted per selected date.
\Apps\Shell\Services\ShiftHandoffService::getForDate((int)$operator['id']);
$handoffYesterday = date('Y-m-d', strtotime('-1 day'));
DB::query(
    'INSERT INTO operator_shift_handoff (author_user_id, author_display, note_text, shift_date, shift_label, created_at) VALUES (?,?,?,?,?,?)',
    [(int)$assemblyLeader['id'], 'Assembly Leader', 'Overnight handoff probe note', $handoffYesterday, 'night', $handoffYesterday . ' 20:00:00']
);
$handoffPast = \Apps\Shell\Services\ShiftHandoffService::getForDate((int)$operator['id'], $handoffYesterday);
$check(($handoffPast['shift_date'] ?? '') === $handoffYesterday && count((array)($handoffPast['notes'] ?? [])) === 1 && ($handoffPast['unacked_count'] ?? null) === 1, 'handoff past-date read scopes notes + unacked to selected date (Pass 284)', json_encode([$handoffPast['shift_date'] ?? null, count((array)($handoffPast['notes'] ?? [])), $handoffPast['unacked_count'] ?? null]));
$handoffToday = \Apps\Shell\Services\ShiftHandoffService::getForDate((int)$operator['id']);
$check(($handoffToday['shift_date'] ?? '') === date('Y-m-d') && count((array)($handoffToday['notes'] ?? [])) === 0, 'handoff today read excludes past-date note (Pass 284)', json_encode([$handoffToday['shift_date'] ?? null, count((array)($handoffToday['notes'] ?? []))]));

require_once APP_ROOT . '/apps/Manufacturing/modules/Ledger/LedgerMaintenance.php';
\Plugins\Ledger\LedgerMaintenance::ensureSchema();

// 3) Operator records linked production through the confined recording path.
$_SESSION['user_id'] = (int)$operator['id'];
$outcome = ProductionOperationService::recordOperatorProductionEntry([
    'production_plan_id' => $planId, 'production_date' => date('Y-m-d'), 'shift' => 'Day',
    'produced_qty' => '35', 'rejected_qty' => '1', 'notes' => 'e2e production',
    'submission_identity' => 'e2e-submission-' . $suffix,
], $operator);
$entryId = (int)($outcome['entry_id'] ?? 0);
$entryRow = $entryId > 0 ? DB::fetchOne('SELECT * FROM production_entries WHERE id = ?', [$entryId]) : null;
$ledgerRow = $entryId > 0 ? DB::fetchOne("SELECT * FROM stock_ledger_entries WHERE source_module = 'ProductionEntries' AND source_id = ? LIMIT 1", [$entryId]) : null;
$check(is_array($entryRow) && (int)$entryRow['production_plan_id'] === $planId && abs((float)$entryRow['good_qty'] - 34.0) < 0.001, 'linked production recorded against plan', json_encode($entryRow));
$check(($outcome['ledger_posted'] ?? false) === true && is_array($ledgerRow), 'production ledger sync posted at recording boundary', json_encode($outcome));

// Submission replay: same identity + payload replays without a duplicate.
$replayOutcome = ProductionOperationService::recordOperatorProductionEntry([
    'production_plan_id' => $planId, 'production_date' => date('Y-m-d'), 'shift' => 'Day',
    'produced_qty' => '35', 'rejected_qty' => '1', 'notes' => 'e2e production',
    'submission_identity' => 'e2e-submission-' . $suffix,
], $operator);
$entryCount = (int)(DB::fetchOne('SELECT COUNT(*) AS n FROM production_entries WHERE production_plan_id = ?', [$planId])['n'] ?? 0);
$check(($replayOutcome['state'] ?? '') === 'replayed' && $entryCount === 1, 'submission identity replay creates no duplicate entry', json_encode($replayOutcome));

$GLOBALS['probe_contexts'][(int)$qcLeader['id']]['access_profiles'][] = 'production_operations';

// 4) QC leader records inspection against the entry.
$_SESSION['user_id'] = (int)$qcLeader['id'];
$qcResult = ProcessingOperationService::recordOperatorQcInspection([
    'production_entry_id' => $entryId, 'checked_qty' => 34, 'pass_qty' => 33, 'fail_qty' => 1, 'qc_type' => 'Final',
], $qcLeader);
$qcEntryId = (int)($qcResult['qc_entry_id'] ?? $qcResult['id'] ?? 0);
$qcRow = $qcEntryId > 0 ? DB::fetchOne('SELECT * FROM qc_entries WHERE id = ?', [$qcEntryId]) : DB::fetchOne('SELECT * FROM qc_entries WHERE production_entry_id = ? ORDER BY id DESC LIMIT 1', [$entryId]);
$check(is_array($qcRow) && abs((float)$qcRow['checked_qty'] - 34.0) < 0.001 && abs((float)$qcRow['fail_qty'] - 1.0) < 0.001, 'QC inspection recorded against production entry', json_encode($qcRow));

// 4b) First-piece QC passes; production focus surfaces the verdict.
$firstPiece = ProcessingOperationService::recordOperatorQcInspection([
    'production_entry_id' => $entryId, 'checked_qty' => 1, 'pass_qty' => 1, 'fail_qty' => 0, 'qc_type' => 'FirstPiece',
], $qcLeader);
$focusAfterFirstPiece = ProductionOperationService::operatorFocus(date('Y-m-d'), $operator);
$firstPieceVerdict = null;
foreach ((array)($focusAfterFirstPiece['queue_rows'] ?? []) as $focusRow) {
    if ((int)($focusRow['id'] ?? 0) === $planId) {
        $firstPieceVerdict = (string)($focusRow['first_piece'] ?? '');
    }
}
$check($firstPieceVerdict === 'pass', 'first-piece verdict pass surfaced on production focus queue row', (string)$firstPieceVerdict);
require_once APP_ROOT . '/apps/Manufacturing/modules/QCEntries/Services/QcLeaderDashboardService.php';
$fetchFailedQueue = new ReflectionMethod(\Plugins\QCEntries\Services\QcLeaderDashboardService::class, 'fetchFailedQueue');
$failedRows = $fetchFailedQueue->invoke(null, date('Y-m-d'), [$productId], $qcLeader);
$failedMachineLabel = null;
foreach ((array)$failedRows as $failedQcRow) {
    if ((int)($failedQcRow['production_plan_id'] ?? 0) === $planId) {
        $failedMachineLabel = (string)($failedQcRow['machine_label'] ?? '');
        break;
    }
}
$check($failedMachineLabel !== null && str_contains($failedMachineLabel, 'E2E Machine'), 'QC failed queue rows carry machine context (Pass 288)', (string)$failedMachineLabel);
$failedRowsFiltered = $fetchFailedQueue->invoke(null, date('Y-m-d'), [$productId], $qcLeader, $planId);
$failedFilterOk = $failedRowsFiltered !== [];
foreach ((array)$failedRowsFiltered as $failedFilteredRow) {
    if ((int)($failedFilteredRow['production_plan_id'] ?? 0) !== $planId) {
        $failedFilterOk = false;
        break;
    }
}
$check($failedFilterOk, 'QC failed queue exact-plan filter returns only the selected plan (Pass 307)', json_encode(array_map(static fn (array $r): int => (int)($r['production_plan_id'] ?? 0), (array)$failedRowsFiltered)));
require_once APP_ROOT . '/apps/Manufacturing/modules/DailyOrders/DailyOrderService.php';
$importedOrderOk = \Plugins\DailyOrders\DailyOrderService::insertImportedDailyOrder([
    'order_date' => date('Y-m-d'),
    'required_date' => null,
    'customer_name' => 'E2E Import Customer',
    'product_id' => $productId,
    'qty' => 7,
    'dispatch_deadline' => null,
    'status' => 'Open',
    'notes' => 'e2e-import',
]);
$importedOrderRow = DB::fetchOne("SELECT qty, coverage_pct, coverage_status, shortage_qty, planned_supply_qty, status FROM daily_orders WHERE customer_name = 'E2E Import Customer' LIMIT 1");
$check($importedOrderOk === true && (float)($importedOrderRow['qty'] ?? 0) === 7.0 && (float)($importedOrderRow['coverage_pct'] ?? -1) === 0.0 && ($importedOrderRow['coverage_status'] ?? '') === 'Low' && (float)($importedOrderRow['shortage_qty'] ?? -1) === 0.0 && ($importedOrderRow['status'] ?? '') === 'Open', 'daily-order import insert delegates to owning service with import defaults (Pass 315)', json_encode($importedOrderRow));
require_once APP_ROOT . '/apps/Shell/Services/DataExchangeService.php';
$applyProductionImport = new ReflectionMethod(\Apps\Shell\Services\DataExchangeService::class, 'applyMfgProductionImport');
$productionImportResult = $applyProductionImport->invoke(null, [[
    'production_date' => date('Y-m-d'),
    'machine_no' => 'E2EM-' . $suffix,
    'part_number' => 'E2EP-' . $suffix,
    'shift' => 'Day',
    'produced_qty' => '10',
    'rejected_qty' => '2',
]]);
$importedEntryRow = DB::fetchOne("SELECT produced_qty, rejected_qty, good_qty, status, notes FROM production_entries WHERE notes = 'import:data_exchange' ORDER BY id DESC LIMIT 1");
$check(($productionImportResult['inserted_rows'] ?? 0) === 1 && (float)($importedEntryRow['good_qty'] ?? -1) === 8.0 && ($importedEntryRow['status'] ?? '') === 'Draft', 'production-daily import delegates to owning entry service (Pass 316)', json_encode([$productionImportResult, $importedEntryRow]));

$dispatchManifestPath = APP_ROOT . '/storage/e2e-dispatch-manifest-' . $suffix . '.csv';
file_put_contents($dispatchManifestPath, "dispatch_date,route_code,part_number,dispatch_qty,truck_no,driver_name,status\n" . date('Y-m-d') . ",R1,E2EP-" . $suffix . ",5,T1,Driver One,Dispatched\n");
$dispatchImportResult = \Apps\Shell\Services\DataExchangeService::executeImportFromFile([
    'key' => 'mfg.dispatch_manifest', 'app_key' => 'manufacturing', 'module_key' => 'dispatch',
    'supports_import' => true, 'governance_mode' => 'audited',
], $dispatchManifestPath);
$dispatchImportRows = (int)(DB::fetchOne('SELECT COUNT(*) AS n FROM dispatch_entries WHERE product_id = ?', [$productId])['n'] ?? 0);
$check(($dispatchImportResult['ok'] ?? true) === false && ($dispatchImportResult['error'] ?? '') === 'import_disabled' && $dispatchImportRows === 0, 'dispatch-manifest import disabled at executor even for legacy definition (Pass 319)', json_encode([$dispatchImportResult, $dispatchImportRows]));
@unlink($dispatchManifestPath);

// 5) Assembly leader records linked assembly progress.
\Apps\Manufacturing\Services\DemandEngineService::ensureSchema();
DB::query("INSERT INTO mfg_part_demands (product_id, demand_date, demand_type, system_qty, adjusted_qty, status) VALUES (?, ?, 'assembly', 34, 34, 'calculated')", [$productId, date('Y-m-d')]);
$demandId = (int)DB::conn()->insert_id;
ProcessingOperationService::updateAssemblyProgress([
    'assembly_plan_id' => $demandId, 'completed_qty' => 30, 'production_plan_id' => $planId, 'note' => 'e2e assembly',
], $assemblyLeader);
$assemblyRow = DB::fetchOne("SELECT * FROM mfg_assembly_entries WHERE assembly_plan_id = ? AND source_type = 'processing_operation' ORDER BY id DESC LIMIT 1", [$demandId]);
$check(is_array($assemblyRow) && (int)($assemblyRow['production_plan_id'] ?? 0) === $planId && abs((float)$assemblyRow['completed_qty'] - 30.0) < 0.001 && ($assemblyRow['status'] ?? '') === 'in_progress', 'assembly progress recorded with explicit plan link', json_encode($assemblyRow));
$assemblyPlansMethod = new ReflectionMethod(ProcessingOperationService::class, 'assemblyPlans');
$assemblyFocusRows = $assemblyPlansMethod->invoke(null, date('Y-m-d'), [$productId], null);
$assemblyFocusLink = null;
foreach ((array)$assemblyFocusRows as $assemblyFocusRow) {
    if ((int)($assemblyFocusRow['id'] ?? 0) === $demandId) {
        $assemblyFocusLink = (int)($assemblyFocusRow['production_plan_id'] ?? 0);
        break;
    }
}
$check($assemblyFocusLink === $planId, 'processing focus payload carries current assembly production-plan link (Pass 349)', (string)$assemblyFocusLink);

// 6) Operator writes handover; shift leader acknowledges (same-org visibility).
$note = ShiftHandoffService::createNote([
    'author_user_id' => (int)$operator['id'], 'author_display' => 'E2E operator',
    'note_text' => 'e2e handover: run continuing', 'shift_date' => date('Y-m-d'), 'shift_label' => 'Day',
]);
$check(($note['ok'] ?? false) === true, 'operator handover note created', json_encode($note));
$ack = ShiftHandoffService::acknowledgeNote((int)$note['id'], (int)$shiftLeader['id']);
$check(($ack['ok'] ?? false) === true, 'shift leader acknowledges handover', json_encode($ack));
$visible = ShiftHandoffService::getForDate((int)$shiftLeader['id'], date('Y-m-d'));
$foundAcked = false;
foreach ((array)($visible['notes'] ?? []) as $visibleRow) {
    if ((int)($visibleRow['id'] ?? 0) === (int)$note['id'] && ($visibleRow['acked'] ?? false) === true) {
        $foundAcked = true;
    }
}
$check($foundAcked, 'handover visible to shift leader with ack flag after acknowledgement');

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
