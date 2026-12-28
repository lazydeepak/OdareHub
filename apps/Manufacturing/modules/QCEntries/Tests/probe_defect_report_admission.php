<?php
declare(strict_types=1);

/**
 * Database-free probe for Work Entry defect-report product admission
 * (Pass 190). Exercises the real QcTraceabilityService seam with
 * injected organization resolvers, then asserts the Shell integration
 * delegates and rejects checked<fail instead of coercing quantities.
 * Exact-linked inspection recording is covered by its own probes.
 */

$root = dirname(__DIR__, 5);
define('APP_ROOT', $root);
require_once $root . '/apps/Platform/Services/OrganizationMembershipContext.php';
require_once $root . '/apps/Manufacturing/modules/QCEntries/Services/QcTraceabilityService.php';

use Apps\Platform\Services\OrganizationMembershipContext;
use Plugins\QCEntries\Services\QcTraceabilityService;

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

$owned = ['id' => 7, 'organization_id' => 10, 'is_active' => 1];
$legacy = ['id' => 8, 'organization_id' => 0, 'is_active' => 1];
$inactive = ['id' => 9, 'organization_id' => 10, 'is_active' => 0];
$scope = ['denied' => false, 'can_mutate' => true, 'machine_ids' => [5], 'part_ids' => [7, 8]];
$deniedScope = ['denied' => true, 'can_mutate' => false, 'machine_ids' => [], 'part_ids' => []];
$foreignScope = ['denied' => false, 'can_mutate' => true, 'machine_ids' => [5], 'part_ids' => [99]];

$d = QcTraceabilityService::authorizeDefectReportProduct($owned, $user, $scope, $orgAllow);
$check(($d['allowed'] ?? false) === true && (int)($d['organization_id'] ?? 0) === 10, 'owned product with membership admitted', json_encode($d));

$d = QcTraceabilityService::authorizeDefectReportProduct($owned, $user, $scope, $orgDeny);
$check(($d['allowed'] ?? false) === false && ($d['reason'] ?? '') === 'organization_scope_denied', 'owned product without membership denied');

$d = QcTraceabilityService::authorizeDefectReportProduct($owned, $user, $scope, $orgMismatch);
$check(($d['allowed'] ?? false) === false && ($d['reason'] ?? '') === 'organization_scope_denied', 'owned product with wrong-organization context denied');

$d = QcTraceabilityService::authorizeDefectReportProduct($legacy, $user, $scope, $orgDeny);
$check(($d['allowed'] ?? false) === true && (int)($d['organization_id'] ?? -1) === 0, 'legacy product admitted via assignment scope', json_encode($d));

$d = QcTraceabilityService::authorizeDefectReportProduct($legacy, $user, $deniedScope, $orgAllow);
$check(($d['allowed'] ?? false) === false && ($d['reason'] ?? '') === 'assignment_scope_denied', 'denied assignment scope blocks legacy defect report');

$d = QcTraceabilityService::authorizeDefectReportProduct($legacy, $user, $foreignScope, $orgAllow);
$check(($d['allowed'] ?? false) === false && ($d['reason'] ?? '') === 'assignment_scope_denied', 'product outside assignment part scope blocked');

$d = QcTraceabilityService::authorizeDefectReportProduct(null, $user, $scope, $orgAllow);
$check(($d['allowed'] ?? false) === false && ($d['reason'] ?? '') === 'record_missing', 'missing product denied');

$d = QcTraceabilityService::authorizeDefectReportProduct($inactive, $user, $scope, $orgAllow);
$check(($d['allowed'] ?? false) === false && ($d['reason'] ?? '') === 'record_missing', 'inactive product denied');

$d = QcTraceabilityService::authorizeDefectReportProduct(['id' => 0, 'organization_id' => 10, 'is_active' => 1], $user, $scope, $orgAllow);
$check(($d['allowed'] ?? false) === false && ($d['reason'] ?? '') === 'record_identity_missing', 'zero product identity denied');

// --- Shell integration contracts ---
$composer = (string)file_get_contents($root . '/apps/Shell/Composers/WorkEntryComposer.php');
$pos = strpos($composer, 'function saveReportDefect');
$segment = $pos === false ? '' : substr($composer, $pos, 3000);
$check(str_contains($segment, 'authorizeDefectReportProduct'), 'defect save delegates product admission to the QC traceability seam');
$check(str_contains($segment, 'defect_quantities_invalid'), 'checked<fail is rejected with a localized error');
$check(!str_contains($segment, 'max($failQty,'), 'checked quantity is no longer silently coerced up to fail quantity');
$defectFieldsPos = strpos($composer, 'function fieldsReportDefect');
$defectFieldsSegment = $defectFieldsPos === false ? '' : substr($composer, $defectFieldsPos, 1400);
$check(str_contains($defectFieldsSegment, 'PURPOSE_WORK_ENTRY_DEFECT') && str_contains($defectFieldsSegment, 'submission_token'), 'defect form issues its single-use token in the field renderer');
$check(!str_contains($composer, "\$currentAction === 'report/defect'"), 'dead composite-action token condition removed (token was never issued)');

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
