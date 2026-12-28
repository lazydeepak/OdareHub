<?php
declare(strict_types=1);

/**
 * Governed disposable-database qualification for mold setup recording
 * (Pass 221). Exercises the real MachineOperationalStateService:
 * mold_change interventions open into the `setup` operational state,
 * duplicate opens are refused, close restores the prior state, and
 * breakdown behavior is unchanged. Structural assertions pin the
 * confined operator routes and view panel.
 */

$repositoryRoot = trim((string)(getenv('OH_IPM_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_IPM', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: machine setup recording authorization unavailable: {$e->getMessage()}\n";
    exit(2);
}

define('APP_ROOT', $guard['app_root']);
require_once APP_ROOT . '/vendor/autoload.php';

$_SESSION = [];
\App\Core\Auth::bootSession();

use App\Core\DB;
use Apps\Platform\Services\OrganizationMembershipContext;
use Plugins\Machines\Services\MachineOperationalStateService;

require_once APP_ROOT . '/apps/Manufacturing/modules/Machines/Services/MachineOperationalStateService.php';

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label, string $detail = '') use (&$passed, &$failed): void {
    echo ($condition ? 'PASS ' : 'FAIL ') . $label . ($detail !== '' ? ": {$detail}" : '') . "\n";
    $condition ? $passed++ : $failed++;
};

DB::query("CREATE TABLE IF NOT EXISTS machines (id INT AUTO_INCREMENT PRIMARY KEY, machine_no VARCHAR(90) NOT NULL DEFAULT '', machine_name VARCHAR(190) NOT NULL DEFAULT '', organization_id INT NULL, is_active TINYINT(1) NOT NULL DEFAULT 1, operational_state VARCHAR(40) NULL, operational_state_updated_at DATETIME NULL, operational_state_updated_by INT NULL)");
DB::query("CREATE TABLE IF NOT EXISTS machine_interventions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    machine_id INT NOT NULL,
    organization_id INT NOT NULL,
    reason_code VARCHAR(40) NOT NULL,
    intervention_state ENUM('open','closed') NOT NULL DEFAULT 'open',
    prior_operational_state VARCHAR(40) NULL,
    note VARCHAR(255) NULL,
    opened_at DATETIME NOT NULL,
    opened_by_user_id INT NOT NULL,
    closed_at DATETIME NULL,
    closed_by_user_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)");

DB::query("INSERT INTO machines (machine_no, machine_name, organization_id, is_active, operational_state) VALUES ('SM-1', 'Setup Machine', 77, 1, 'idle')");
$machineId = (int)DB::conn()->insert_id;
$context = new OrganizationMembershipContext(9911, 77, 'fp');
$actorId = 9911;

$opened = MachineOperationalStateService::openIntervention($machineId, 'mold_change', 'probe setup', $actorId, $context);
$machineAfterOpen = DB::fetchOne('SELECT operational_state FROM machines WHERE id = ?', [$machineId]);
$check(($opened['state'] ?? '') === 'recorded' && ($opened['operational_state'] ?? '') === 'setup' && ($machineAfterOpen['operational_state'] ?? '') === 'setup', 'mold_change opens into setup state (not down)', json_encode($opened));

$dup = MachineOperationalStateService::openIntervention($machineId, 'mold_change', 'again', $actorId, $context);
$check(($dup['state'] ?? '') === 'rejected', 'second open intervention refused while one is open', json_encode($dup));

$closed = MachineOperationalStateService::closeIntervention((int)$opened['intervention_id'], $actorId, $context);
$machineAfterClose = DB::fetchOne('SELECT operational_state FROM machines WHERE id = ?', [$machineId]);
$check(($closed['state'] ?? '') === 'recorded' && ($closed['operational_state'] ?? '') === 'idle' && ($machineAfterClose['operational_state'] ?? '') === 'idle', 'close restores prior operational state', json_encode($closed));

$breakdown = MachineOperationalStateService::openIntervention($machineId, 'breakdown', 'probe breakdown', $actorId, $context);
$check(($breakdown['state'] ?? '') === 'recorded' && ($breakdown['operational_state'] ?? '') === 'down', 'breakdown still maps to down (mapping regression-free)', json_encode($breakdown));
MachineOperationalStateService::closeIntervention((int)$breakdown['intervention_id'], $actorId, $context);

$foreignContext = new OrganizationMembershipContext(9911, 78, 'fp');
$foreign = MachineOperationalStateService::openIntervention($machineId, 'mold_change', 'foreign', $actorId, $foreignContext);
$check(($foreign['state'] ?? '') === 'rejected', 'foreign-organization context refused');

// Structural: confined routes + view panel + evidence id.
$routes = (string)file_get_contents(APP_ROOT . '/apps/Shell/routes.php');
$check(str_contains($routes, "/u/machines/setup/open") && str_contains($routes, "/u/machines/setup/close"), 'confined setup routes exist');
$check(str_contains($routes, "MachineOperationalStateService::openIntervention"), 'open route delegates to the owning service');
$view = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/Views/operator/machines.php');
$check(str_contains($view, 'machines/setup/open') && str_contains($view, 'machines/setup/close'), 'operator machines view renders setup actions');
$availability = (string)file_get_contents(APP_ROOT . '/apps/Manufacturing/modules/Machines/Services/MachineAvailabilityReadService.php');
$check(str_contains($availability, "'id' => (int)"), 'availability evidence carries the open intervention id for close actions');

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
