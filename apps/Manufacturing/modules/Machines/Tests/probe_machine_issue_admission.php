<?php
declare(strict_types=1);

/**
 * Database-free probe for anchored machine-issue reporting (Pass 195).
 * Exercises the real MachineOperationalStateService admission seam with
 * injected resolvers, then asserts the Shell integration: machine-issue
 * reports require an admitted machine and persist via AuditLogService,
 * while the documented unanchored delay/SBAIO audit inserts remain
 * (owning contract requires a positive entity anchor).
 */

$root = dirname(__DIR__, 5);
define('APP_ROOT', $root);
require_once $root . '/apps/Platform/Services/OrganizationMembershipContext.php';
require_once $root . '/apps/Manufacturing/modules/Machines/Services/MachineOperationalStateService.php';

use Apps\Platform\Services\OrganizationMembershipContext;
use Plugins\Machines\Services\MachineOperationalStateService;

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label) use (&$passed, &$failed): void {
    echo ($condition ? 'PASS: ' : 'FAIL: ') . $label . "\n";
    $condition ? $passed++ : $failed++;
};

$user = ['id' => 5, 'authority_role' => 'app_user'];
$membership = new OrganizationMembershipContext(5, 10, 'fp');
$orgAllow = static fn(int $organizationId, array $actor): array => ['allowed' => true, 'context' => $membership];
$orgDeny = static fn(int $organizationId, array $actor): array => ['allowed' => false, 'context' => null];
$orgMismatch = static fn(int $organizationId, array $actor): array => ['allowed' => true, 'context' => new OrganizationMembershipContext(5, 11, 'fp')];

$owned = ['id' => 3, 'organization_id' => 10, 'is_active' => 1];
$legacy = ['id' => 4, 'organization_id' => 0, 'is_active' => 1];
$inactive = ['id' => 5, 'organization_id' => 10, 'is_active' => 0];
$scope = ['denied' => false, 'can_mutate' => true, 'machine_ids' => [3, 4, 5], 'part_ids' => []];
$deniedScope = ['denied' => true, 'can_mutate' => false, 'machine_ids' => [], 'part_ids' => []];
$foreignScope = ['denied' => false, 'can_mutate' => true, 'machine_ids' => [99], 'part_ids' => []];

$d = MachineOperationalStateService::authorizeMachineIssueReport($owned, $user, $scope, $orgAllow);
$check(($d['allowed'] ?? false) === true && (int)($d['organization_id'] ?? 0) === 10, 'owned machine with membership admitted', json_encode($d));

$d = MachineOperationalStateService::authorizeMachineIssueReport($owned, $user, $scope, $orgDeny);
$check(($d['allowed'] ?? false) === false && ($d['reason'] ?? '') === 'organization_scope_denied', 'owned machine without membership denied');

$d = MachineOperationalStateService::authorizeMachineIssueReport($owned, $user, $scope, $orgMismatch);
$check(($d['allowed'] ?? false) === false && ($d['reason'] ?? '') === 'organization_scope_denied', 'wrong-organization context denied');

$d = MachineOperationalStateService::authorizeMachineIssueReport($legacy, $user, $scope, $orgDeny);
$check(($d['allowed'] ?? false) === true && (int)($d['organization_id'] ?? -1) === 0, 'legacy machine admitted via assignment scope', json_encode($d));

$d = MachineOperationalStateService::authorizeMachineIssueReport($legacy, $user, $deniedScope, $orgAllow);
$check(($d['allowed'] ?? false) === false && ($d['reason'] ?? '') === 'assignment_scope_denied', 'denied assignment scope blocks legacy machine report');

$d = MachineOperationalStateService::authorizeMachineIssueReport($legacy, $user, $foreignScope, $orgAllow);
$check(($d['allowed'] ?? false) === false && ($d['reason'] ?? '') === 'assignment_scope_denied', 'machine outside assignment scope blocked');

$d = MachineOperationalStateService::authorizeMachineIssueReport(null, $user, $scope, $orgAllow);
$check(($d['allowed'] ?? false) === false && ($d['reason'] ?? '') === 'record_missing', 'missing machine denied');

$d = MachineOperationalStateService::authorizeMachineIssueReport($inactive, $user, $scope, $orgAllow);
$check(($d['allowed'] ?? false) === false && ($d['reason'] ?? '') === 'record_missing', 'inactive machine denied');

// --- Shell integration contracts ---
$composer = (string)file_get_contents($root . '/apps/Shell/Composers/WorkEntryComposer.php');
$pos = strpos($composer, 'function saveReportAudit');
$segment = $pos === false ? '' : substr($composer, $pos, 4200);
$check(str_contains($segment, 'authorizeMachineIssueReport'), 'machine-issue save delegates admission to the Machines-owned seam');
$check(str_contains($segment, 'AuditLogService::logEvent'), 'machine-issue save persists through AuditLogService');
$check(str_contains($segment, '\'machine_issue\', $machineId'), 'machine-issue report is anchored to the admitted machine');
$check(substr_count($composer, 'INSERT INTO audit_activity_log') === 0, 'no direct audit-log inserts remain in the composer (delay anchored in Pass 210; SBAIO delegated in Pass 207)');

// --- Delay anchoring (Pass 197) ---
$delayPos = strpos($composer, "entityType === 'delay_report'");
$delaySegment = $delayPos === false ? '' : substr($composer, $delayPos, 3000);
$check(str_contains($delaySegment, 'authorizeCreationScope'), 'anchored delay re-admits the plan machine/product pair through the owning authority');
$check(str_contains($delaySegment, 'logEvent(\'delay_report\', $planId'), 'anchored delay persists via AuditLogService anchored to the selected plan');
$check(str_contains($composer, 'function loadDelayPlans') && str_contains($composer, 'pp.organization_id'), 'delay plan loader is scoped and column-qualified');
$delayFormPos = strpos($composer, 'function fieldsReportDelay');
$delayForm = $delayFormPos === false ? '' : substr($composer, $delayFormPos, 1600);
$check(str_contains($delayForm, 'production_plan_id') && str_contains($delayForm, 'required'), 'delay form requires the production-plan anchor (Pass 210)');
$check(!str_contains($delayForm, 'No plan anchor'), 'delay form no longer offers the unanchored option');
$check(str_contains($delaySegment, 'delay_plan_denied'), 'plan-less delay submissions are refused with the localized denial');

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
