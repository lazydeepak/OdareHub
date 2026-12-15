<?php
declare(strict_types=1);

/**
 * Database-free probe for OH-HOSP-RESERVATION-PREPARATION-01.
 *
 * Exercises the actual pure first-assignment eligibility decision, then
 * asserts the shared operation contract: room-first row locking
 * compatible with creation, reservation re-read under lock, existing
 * overlap predicate reuse, compare-and-set update on booked+unassigned,
 * strict identity handling on administrative and confined entry
 * points, advisory-only candidate evidence, and exact continuation.
 * No database is contacted; database-backed concurrency qualification
 * remains deferred, and no check-in prerequisite is introduced.
 */

$root = dirname(__DIR__, 3);
if (!defined('APP_ROOT')) {
    define('APP_ROOT', $root);
}
require_once $root . '/apps/Hospitality/Services/ReservationsService.php';

use Apps\Hospitality\Services\ReservationsService;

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
$expectThrow = static function (callable $call, string $code, string $label) use ($check): void {
    try {
        $call();
        $check(false, $label);
    } catch (\RuntimeException $e) {
        $check($e->getMessage() === $code, $label);
    }
};

// --- Pure eligibility decision (actual function) ---
$bookedUnassigned = ['reservation_status' => 'booked', 'room_id' => null];
$activeRoom = ['room_status' => 'active'];
$check(ReservationsService::assignmentEligibility($bookedUnassigned, $activeRoom, 7) === 'ok',
    'booked unassigned reservation with active room is eligible');
$check(ReservationsService::assignmentEligibility(
    ['reservation_status' => 'booked', 'room_id' => 7], $activeRoom, 7) === 'already_assigned_same_room',
    'repeated same-room submission reports already assigned without mutation');
$check(ReservationsService::assignmentEligibility(
    ['reservation_status' => 'checked_in', 'room_id' => 7], $activeRoom, 7) === 'already_assigned_same_room',
    'same-room repeat stays idempotent-reportable even after lifecycle moves on');
$expectThrow(
    static fn() => ReservationsService::assignmentEligibility(['reservation_status' => 'booked', 'room_id' => 8], $activeRoom, 7),
    'HOSPITALITY_RES_ALREADY_ASSIGNED',
    'competing submission to another room is rejected as already assigned, never a reassignment');
$expectThrow(
    static fn() => ReservationsService::assignmentEligibility(['reservation_status' => 'checked_in', 'room_id' => 0], $activeRoom, 7),
    'HOSPITALITY_RES_NOT_BOOKED',
    'checked-in reservations cannot receive first assignment');
$expectThrow(
    static fn() => ReservationsService::assignmentEligibility(['reservation_status' => 'cancelled', 'room_id' => 0], $activeRoom, 7),
    'HOSPITALITY_RES_NOT_BOOKED',
    'cancelled reservations cannot receive first assignment');
$expectThrow(
    static fn() => ReservationsService::assignmentEligibility($bookedUnassigned, ['room_status' => 'inactive'], 7),
    'HOSPITALITY_RES_ROOM_INACTIVE',
    'inactive rooms cannot be assigned');
$expectThrow(
    static fn() => ReservationsService::assignmentEligibility($bookedUnassigned, [], 7),
    'HOSPITALITY_RES_ROOM_INACTIVE',
    'missing room evidence never passes the active-room predicate');

// --- Shared operation contracts (source) ---
$service = (string)file_get_contents($root . '/apps/Hospitality/Services/ReservationsService.php');
$assignStart = strpos($service, 'function assignRoomToBookedReservation');
$assignSegment = $assignStart === false ? '' : substr($service, $assignStart, 4200);
$roomLockPos = strpos($assignSegment, 'FROM hosp_rooms WHERE id=? LIMIT 1 FOR UPDATE');
$reservationLockPos = strpos($assignSegment, 'FROM hosp_reservations WHERE id=? LIMIT 1 FOR UPDATE');
$check($roomLockPos !== false && $reservationLockPos !== false && $roomLockPos < $reservationLockPos,
    'assignment locks the room row before the reservation row (creation-compatible order)');
$check(str_contains($assignSegment, "reservation_status='booked' AND room_id IS NULL"),
    'assignment write is a compare-and-set on booked+unassigned');
$check(str_contains($assignSegment, 'self::assertNoOverlap($roomId, $checkIn, $checkOut)'),
    'assignment reuses the established overlap predicate with persisted dates');
$check(str_contains($assignSegment, 'affected_rows'),
    'assignment verifies exactly one row changed before committing');
$check(str_contains($service, 'function roomAssignmentCandidates')
    && str_contains($service, "reservation_status IN ('booked','checked_in')"),
    'candidate evidence reuses the established planned-overlap predicate');

$actions = (string)file_get_contents($root . '/apps/Hospitality/Controllers/OperatorActions.php');
$assignActionStart = strpos($actions, 'function frontDeskAssignRoom');
$assignActionSegment = $assignActionStart === false ? '' : substr($actions, $assignActionStart, 1800);
$check(str_contains($assignActionSegment, "AclPolicy::can('hospitality.manage'") && str_contains($assignActionSegment, 'requireCsrf'),
    'confined assignment re-checks manage authority and CSRF server-side');
$check(str_contains($assignActionSegment, 'assignRoomToBookedReservation(') && str_contains($assignActionSegment, 'continuationPath($username, $reservationId)'),
    'confined assignment delegates to the shared operation and preserves exact context');

$adminController = (string)file_get_contents($root . '/apps/Hospitality/Controllers/ReservationsController.php');
$check(str_contains($adminController, 'function assignRoom') && str_contains($adminController, 'assignRoomToBookedReservation('),
    'administrative assignment delegates to the same shared operation');
$check(str_contains($adminController, 'strictPositiveId($_POST[\'room_id\'] ?? null)'),
    'administrative assignment strictly validates room identity');

$shellRoutes = (string)file_get_contents($root . '/apps/Shell/routes.php');
$check(str_contains($shellRoutes, "/u/hospitality/reservations/assign-room'") && str_contains($shellRoutes, 'frontDeskAssignRoom($operatorRoute)'),
    'confined assign-room route is registered through the operator mechanism');

$hospitalityRoutes = (string)file_get_contents($root . '/apps/Hospitality/routes.php');
$check(str_contains($hospitalityRoutes, "/apps/hospitality/reservations/assign-room'"),
    'canonical administrative assign-room route is registered');

$view = (string)file_get_contents($root . '/apps/Hospitality/Views/operator/hospitality.php');
$check(str_contains($view, "continuity['assignment']['state'] === 'eligible'") || str_contains($view, "assignment']['state'] ?? '') === 'eligible'"),
    'lookup assignment form renders only for eligible reservations');
$check(str_contains($view, 'planned_conflict'),
    'candidate presentation distinguishes planned conflicts descriptively');

$keys = [
    'hospitality.operator.assignment.title', 'hospitality.operator.assignment.select',
    'hospitality.operator.assignment.submit', 'hospitality.operator.assignment.conflict',
    'hospitality.operator.assignment.none', 'hospitality.operator.assignment.unavailable',
    'hospitality.operator.assignment.truncated', 'hospitality.operator.flash.room_assigned',
    'hospitality.operator.flash.room_already_assigned',
];
foreach (['en', 'ja', 'ne'] as $locale) {
    $labels = require $root . '/apps/Hospitality/Resources/lang/' . $locale . '.php';
    $labels = is_array($labels) ? $labels : [];
    $missing = [];
    foreach ($keys as $key) {
        if (trim((string)($labels[$key] ?? '')) === '') {
            $missing[] = $key;
        }
    }
    $check($missing === [], $locale . ' assignment locale defines every label');
}

// --- NULL-assignment consistency (closeout) ---
$expectThrow(
    static fn() => ReservationsService::assignmentEligibility(['reservation_status' => 'booked', 'room_id' => 0], $activeRoom, 7),
    'HOSPITALITY_RES_ROOM_INCONSISTENT',
    'populated zero room identity is inconsistent evidence, not unassigned');
$expectThrow(
    static fn() => ReservationsService::assignmentEligibility(['reservation_status' => 'booked', 'room_id' => -3], $activeRoom, 7),
    'HOSPITALITY_RES_ROOM_INCONSISTENT',
    'negative populated room identity is inconsistent evidence');
$expectThrow(
    static fn() => ReservationsService::assignmentEligibility(['reservation_status' => 'booked', 'room_id' => 'abc'], $activeRoom, 7),
    'HOSPITALITY_RES_ROOM_INCONSISTENT',
    'malformed populated room identity is inconsistent evidence');
$check(ReservationsService::assignmentEligibility(['reservation_status' => 'booked', 'room_id' => null], $activeRoom, 7) === 'ok',
    'genuinely NULL room assignment remains eligible');
$check(str_contains($service, "(\$reservation['room_id'] ?? null) !== null"),
    'candidate eligibility requires a genuinely absent room assignment');
$check(str_contains($service, "'reason' => 'invalid_dates'"),
    'malformed persisted dates cannot produce candidate evidence');

echo sprintf("Room assignment: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
