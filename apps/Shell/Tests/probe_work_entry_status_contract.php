<?php
declare(strict_types=1);

/**
 * Database-free probe for governed Work Entry status updates (Pass 192).
 * Exercises the real DailyOrderStatusAuthority (lifecycle matrix +
 * owned-or-legacy product admission) with injected resolvers, then
 * asserts the Shell integration: order status delegates to the owning
 * DailyOrderService after authority admission, dispatch status
 * delegates to DispatchReleaseExecutor, and Dispatched execution is
 * not offered or accepted anywhere in the composer paths.
 */

$root = dirname(__DIR__, 3);
define('APP_ROOT', $root);
require_once $root . '/apps/Platform/Services/OrganizationMembershipContext.php';
require_once $root . '/apps/Manufacturing/modules/DailyOrders/Services/DailyOrderStatusAuthority.php';

use Apps\Platform\Services\OrganizationMembershipContext;
use Plugins\DailyOrders\Services\DailyOrderStatusAuthority;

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

$order = static fn(string $status): array => ['id' => 31, 'status' => $status, 'product_id' => 7];
$ownedProduct = ['id' => 7, 'organization_id' => 10, 'is_active' => 1];
$legacyProduct = ['id' => 8, 'organization_id' => 0, 'is_active' => 1];
$scope = ['denied' => false, 'can_mutate' => true, 'machine_ids' => [5], 'part_ids' => [7, 8]];
$deniedScope = ['denied' => true, 'can_mutate' => false, 'machine_ids' => [], 'part_ids' => []];
$foreignScope = ['denied' => false, 'can_mutate' => true, 'machine_ids' => [5], 'part_ids' => [99]];

$d = DailyOrderStatusAuthority::authorizeStatusUpdate($order('Open'), $ownedProduct, 'InProgress', $user, $scope, $orgAllow);
$check(($d['allowed'] ?? false) === true && ($d['from_status'] ?? '') === 'Open' && ($d['to_status'] ?? '') === 'InProgress', 'Open -> InProgress admitted for member', json_encode($d));

$d = DailyOrderStatusAuthority::authorizeStatusUpdate($order('Open'), $ownedProduct, 'Fulfilled', $user, $scope, $orgAllow);
$check(($d['allowed'] ?? false) === false && ($d['reason'] ?? '') === 'transition_denied', 'Open -> Fulfilled denied by lifecycle matrix');

$d = DailyOrderStatusAuthority::authorizeStatusUpdate($order('InProgress'), $ownedProduct, 'Fulfilled', $user, $scope, $orgAllow);
$check(($d['allowed'] ?? false) === true, 'InProgress -> Fulfilled admitted');

$d = DailyOrderStatusAuthority::authorizeStatusUpdate($order('InProgress'), $ownedProduct, 'InProgress', $user, $scope, $orgAllow);
$check(($d['allowed'] ?? false) === false && ($d['reason'] ?? '') === 'transition_denied', 'same-status transition denied');

$d = DailyOrderStatusAuthority::authorizeStatusUpdate($order('Fulfilled'), $ownedProduct, 'Cancelled', $user, $scope, $orgAllow);
$check(($d['allowed'] ?? false) === false && ($d['reason'] ?? '') === 'record_terminal', 'Fulfilled is terminal');

$d = DailyOrderStatusAuthority::authorizeStatusUpdate($order('Cancelled'), $ownedProduct, 'InProgress', $user, $scope, $orgAllow);
$check(($d['allowed'] ?? false) === false && ($d['reason'] ?? '') === 'record_terminal', 'Cancelled is terminal');

$d = DailyOrderStatusAuthority::authorizeStatusUpdate($order('open'), $legacyProduct, 'Cancelled', $user, $scope, $orgDeny);
$check(($d['allowed'] ?? false) === true && ($d['from_status'] ?? '') === 'Open', 'legacy lowercase open normalizes; legacy product admitted via scope', json_encode($d));

$d = DailyOrderStatusAuthority::authorizeStatusUpdate($order('on_hold'), $legacyProduct, 'Cancelled', $user, $scope, $orgAllow);
$check(($d['allowed'] ?? false) === false && ($d['reason'] ?? '') === 'record_status_unproven', 'legacy on_hold status has no proven lifecycle meaning');

$d = DailyOrderStatusAuthority::authorizeStatusUpdate($order('Open'), $ownedProduct, 'InProgress', $user, $scope, $orgDeny);
$check(($d['allowed'] ?? false) === false && ($d['reason'] ?? '') === 'organization_scope_denied', 'owned product without membership denied');

$d = DailyOrderStatusAuthority::authorizeStatusUpdate($order('Open'), $ownedProduct, 'InProgress', $user, $scope, $orgMismatch);
$check(($d['allowed'] ?? false) === false && ($d['reason'] ?? '') === 'organization_scope_denied', 'wrong-organization context denied');

$d = DailyOrderStatusAuthority::authorizeStatusUpdate($order('Open'), $legacyProduct, 'InProgress', $user, $deniedScope, $orgAllow);
$check(($d['allowed'] ?? false) === false && ($d['reason'] ?? '') === 'assignment_scope_denied', 'denied assignment scope blocks legacy order');

$d = DailyOrderStatusAuthority::authorizeStatusUpdate($order('Open'), $legacyProduct, 'InProgress', $user, $foreignScope, $orgAllow);
$check(($d['allowed'] ?? false) === false && ($d['reason'] ?? '') === 'assignment_scope_denied', 'product outside assignment part scope blocked');

$d = DailyOrderStatusAuthority::authorizeStatusUpdate(null, $ownedProduct, 'InProgress', $user, $scope, $orgAllow);
$check(($d['allowed'] ?? false) === false && ($d['reason'] ?? '') === 'record_missing', 'missing order denied');

$d = DailyOrderStatusAuthority::authorizeStatusUpdate($order('Open'), null, 'InProgress', $user, $scope, $orgAllow);
$check(($d['allowed'] ?? false) === false && ($d['reason'] ?? '') === 'record_missing', 'missing product denied');

$d = DailyOrderStatusAuthority::authorizeStatusUpdate($order('Open'), $ownedProduct, 'Open', $user, $scope, $orgAllow);
$check(($d['allowed'] ?? false) === false && ($d['reason'] ?? '') === 'transition_denied', 'non-lifecycle target Open denied');

$d = DailyOrderStatusAuthority::authorizeStatusUpdate($order('Open'), $ownedProduct, 'closed', $user, $scope, $orgAllow);
$check(($d['allowed'] ?? false) === false && ($d['reason'] ?? '') === 'transition_denied', 'legacy Work Entry target closed denied (not a lifecycle state)');

// --- Shell integration contracts ---
$composer = (string)file_get_contents($root . '/apps/Shell/Composers/WorkEntryComposer.php');

$orderPos = strpos($composer, 'function updateOrderStatus');
$orderSegment = $orderPos === false ? '' : substr($composer, $orderPos, 3200);
$check(str_contains($orderSegment, 'DailyOrderStatusAuthority::authorizeStatusUpdate'), 'order update delegates admission to DailyOrderStatusAuthority');
$check(str_contains($orderSegment, 'DailyOrderService::update'), 'order update persists through owning DailyOrderService');
$check(!str_contains($orderSegment, 'UPDATE daily_orders'), 'order update no longer writes daily_orders directly');

$dispatchPos = strpos($composer, 'function updateDispatchStatus');
$dispatchSegment = $dispatchPos === false ? '' : substr($composer, $dispatchPos, 3200);
$check(str_contains($dispatchSegment, 'DispatchReleaseExecutor::execute'), 'dispatch update delegates to DispatchReleaseExecutor');
$check(str_contains($dispatchSegment, "['Ready', 'Hold', 'Cancelled']"), 'dispatch update accepts only Ready/Hold/Cancelled (Dispatched execution not offered)');
$check(!str_contains($dispatchSegment, 'UPDATE dispatch_entries'), 'dispatch update no longer writes dispatch_entries directly');

$dispatchFieldsPos = strpos($composer, 'function fieldsUpdateDispatchStatus');
$dispatchFields = $dispatchFieldsPos === false ? '' : substr($composer, $dispatchFieldsPos, 1400);
$check(!str_contains($dispatchFields, '>Dispatched<'), 'dispatch status form no longer offers Dispatched');

// --- Dispatch creation path removed (Pass 193) ---
$check(!str_contains($composer, 'function saveDispatchEntry') && !str_contains($composer, 'function fieldsAddDispatchEntry'), 'unanchored Work Entry dispatch creation methods removed');
$check(!str_contains($composer, "case 'add/dispatch_entry':"), 'no add/dispatch_entry POST or render case remains');
$roleSegmentStart = strpos($composer, 'ROLE_ACTION_TYPES');
$roleSegmentEnd = $roleSegmentStart === false ? false : strpos($composer, 'TYPE_OWNERSHIP', $roleSegmentStart);
$roleSegment = ($roleSegmentStart === false || $roleSegmentEnd === false) ? '' : substr($composer, $roleSegmentStart, $roleSegmentEnd - $roleSegmentStart);
$check(!str_contains($roleSegment, "'dispatch_entry'"), 'no role map offers dispatch_entry creation');
$routes = (string)file_get_contents($root . '/apps/Shell/routes.php');
$check(str_contains($routes, "/u/dispatch/create") && str_contains($routes, 'DispatchPreparationService::prepareDraft'), 'governed anchored creation remains at /u/dispatch/create');

// --- Generic dispatch approval removed (Pass 194) ---
$check(!str_contains($composer, 'function saveApproval') && !str_contains($composer, "case 'approval/dispatch_request':"), 'generic saveApproval path removed from Work Entry');
$check(!str_contains($composer, 'SET approval_status='), 'no direct approval_status writes remain in the composer');
$check(!str_contains($roleSegment, "'dispatch_request'"), 'no role map offers dispatch_request approval');
$controller = (string)file_get_contents($root . '/apps/Manufacturing/modules/DispatchEntries/Controllers/DispatchEntriesController.php');
$check(str_contains($controller, 'function approvalAction') && str_contains($controller, 'WorkflowTransitionEngine::transition'), 'governed approval workflow remains in the owning DispatchEntries controller');

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
