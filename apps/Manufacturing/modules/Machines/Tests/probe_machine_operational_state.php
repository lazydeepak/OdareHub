<?php
declare(strict_types=1);

/**
 * Database-free probe for the leader-authority machine operational state.
 *
 * Exercises the pure vocabulary and summary, then asserts the schema and
 * service boundaries. It never boots the application database or mutates.
 */

$root = dirname(__DIR__, 5);
define('APP_ROOT', $root);
require_once $root . '/apps/Platform/Services/OrganizationMembershipContext.php';
require_once $root . '/apps/Manufacturing/modules/Machines/Services/MachineOperationalStateService.php';

use Plugins\Machines\Services\MachineOperationalStateService;

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label) use (&$passed, &$failed): void {
    if ($condition) {
        $passed++;
        echo "PASS: {$label}\n";
        return;
    }
    $failed++;
    echo "FAIL: {$label}\n";
};

// --- Controlled vocabulary ---
$check(MachineOperationalStateService::normalizeState(' Down ') === 'down', 'known state is normalized');
$check(MachineOperationalStateService::normalizeState('available') === null, 'availability is not an operational state');
$check(MachineOperationalStateService::normalizeState('running') === 'running', 'running is a recorded state, not an inferred one');
$check(MachineOperationalStateService::normalizeState(42) === null, 'non-string state is rejected');

$check(MachineOperationalStateService::normalizeReason('breakdown') === 'breakdown', 'known reason is accepted');
$check(MachineOperationalStateService::normalizeReason('because') === null, 'free-text reason is rejected');
$check(in_array('planned_maintenance', MachineOperationalStateService::REASONS, true), 'planned maintenance is an explicit reason');

// --- Pure summary ---
$summary = MachineOperationalStateService::summarize(
    [
        'id' => 12,
        'machine_no' => 'M-012',
        'machine_name' => 'Press 12',
        'section' => 'Molding',
        'operational_state' => 'down',
        'operational_state_updated_at' => '2026-12-12 08:00:00',
    ],
    [
        'id' => 4,
        'reason_code' => 'breakdown',
        'opened_at' => '2026-12-12 07:55:00',
        'opened_by_user_id' => 7,
    ]
);
$check($summary['operational_state'] === 'down', 'summary preserves the recorded state');
$check($summary['availability_state'] === 'unavailable', 'summary never claims availability');
$check($summary['semantics'] === 'descriptive_operational_evidence_only', 'summary is labelled descriptive');
$check($summary['open_intervention']['reason_code'] === 'breakdown', 'open intervention is reported');

$unknown = MachineOperationalStateService::summarize(['id' => 13, 'operational_state' => 'made_up'], null);
$check($unknown['operational_state'] === 'unknown', 'unknown state fails closed');
$check($unknown['open_intervention'] === null, 'no intervention is invented');
$check(!array_key_exists('available', $unknown), 'no availability key is produced');

// --- Schema contract ---
$migration = (string)file_get_contents($root . '/apps/Manufacturing/modules/Machines/migrations/004_machine_operational_state.sql');
$check(str_contains($migration, "operational_state VARCHAR(20) NOT NULL DEFAULT 'unknown'"), 'machines gain a controlled state defaulting to unknown');
$check(!preg_match('/^\s*UPDATE\b/mi', $migration), 'no existing machine state is backfilled');
$check(str_contains($migration, 'CREATE TABLE IF NOT EXISTS machine_interventions')
    && str_contains($migration, 'organization_id INT NULL')
    && str_contains($migration, 'prior_operational_state VARCHAR(20) NULL')
    && str_contains($migration, 'fk_machine_interventions_organization'),
    'interventions are organization-owned append-only evidence with a prior state');
$check(!str_contains($migration, 'DELETE FROM'), 'the migration never deletes intervention evidence');

// --- Service contract ---
$service = (string)file_get_contents($root . '/apps/Manufacturing/modules/Machines/Services/MachineOperationalStateService.php');
$check(str_contains($service, 'm.organization_id=?') && str_contains($service, 'mi.organization_id=?'), 'reads require persisted organization ownership');
$check(!str_contains($service, 'IS NULL') && !str_contains($service, 'is_active=1'), 'no NULL-owned fallback and no is_active inference');
$check(str_contains($service, 'FOR UPDATE') && str_contains($service, "intervention_state='open'"), 'opening is serialized and single-open');
$check(str_contains($service, 'begin(') && str_contains($service, 'commit(') && str_contains($service, 'rollback('), 'mutations are transactional');
$check(!preg_match('/\b(?:schedule|reserve|allocate|release)\w*\s*\(/i', $service), 'no scheduling, reservation, allocation, or release authority');
$check(str_contains($service, "'availability_state' => 'unavailable'"), 'availability is explicitly unavailable');

// --- Recording surface contract ---
$routes = (string)file_get_contents($root . '/apps/Manufacturing/modules/Machines/routes.php');
$controller = (string)file_get_contents($root . '/apps/Manufacturing/modules/Machines/Controllers/MachinesController.php');
$detailView = (string)file_get_contents($root . '/apps/Manufacturing/modules/Machines/Views/detail.php');
$manifest = (string)file_get_contents($root . '/apps/Manufacturing/manifest.json');

$check(str_contains($routes, '/machines/operational-state/open')
    && str_contains($routes, '/machines/operational-state/close'),
    'recording routes exist for open and close');
$check(str_contains($routes, "AclPolicy::can('manufacturing.machine.manage'"),
    'recording routes require the explicit machine permission');
$check(str_contains($manifest, '"manufacturing.machine.manage"'), 'the permission is owner-declared in the app manifest');
$check(substr_count($routes, 'requireCsrf') >= 3, 'recording routes keep CSRF enforcement');
$check(str_contains($controller, 'openIntervention(') && str_contains($controller, 'closeIntervention(')
    && str_contains($controller, 'organizationContextForMachine('),
    'controller resolves organization context before recording');
$check(str_contains($controller, 'ProductOrganizationScope::resolve'), 'controller uses the existing membership scope');
$check(str_contains($detailView, '/machines/operational-state/open')
    && str_contains($detailView, '/machines/operational-state/close')
    && str_contains($detailView, "t('module.machines.intervention.title')"),
    'detail view renders the intervention surface');
$check(str_contains($service, 'WHERE machine_id=? AND organization_id=?'),
    'intervention history is organization-scoped');
foreach (['en', 'ja', 'ne'] as $locale) {
    $labels = require $root . '/apps/Manufacturing/Resources/lang/' . $locale . '.php';
    $check(isset($labels['module.machines.intervention.title'])
        && isset($labels['module.machines.intervention.reason.breakdown'])
        && trim((string)($labels['module.machines.intervention.availability_note'] ?? '')) !== '',
        $locale . ' intervention labels are owner-scoped and populated');
}

echo sprintf("Machine operational state: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
