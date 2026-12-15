<?php
declare(strict_types=1);

/**
 * Database-free probe for OH-HOSP-HOUSEKEEPING-CONTINUITY-01.
 *
 * Exercises the actual pure handoff-row interpretation (occupancy from
 * persisted checked-in evidence, contradictory multi-stay occupancy,
 * cleaning timing versus latest recorded departure, absent-record
 * distinction) and asserts the read-only projection contracts: exact
 * room joins without guest identity, no schema initialization on the
 * read path, assignee/note preservation on status-only updates, and
 * confined view integration. No database is contacted; stored
 * housekeeping state is descriptive evidence, never a derived
 * readiness authorization, and checkout gains no new prerequisite.
 */

$root = dirname(__DIR__, 3);
define('APP_ROOT', $root);
require_once $root . '/apps/Hospitality/Services/HousekeepingService.php';

use Apps\Hospitality\Services\HousekeepingService;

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

// --- Pure handoff interpretation (actual function) ---
$row = HousekeepingService::handoffRow([
    'room_id' => 7, 'room_number' => '101', 'room_status' => 'active',
    'housekeeping_id' => 5, 'hk_status' => 'clean', 'last_cleaned_at' => '2026-12-15 11:00:00',
    'updated_at' => '2026-12-15 11:05:00', 'checked_in_count' => 0,
    'latest_departure_at' => '2026-12-15 10:00:00',
]);
$check($row['occupancy'] === 'vacant' && $row['cleaning_timing'] === 'after_departure' && $row['hk_present'] === true,
    'cleaning recorded after latest departure is distinguished');
$row = HousekeepingService::handoffRow([
    'room_id' => 7, 'room_number' => '101', 'room_status' => 'active',
    'housekeeping_id' => 5, 'hk_status' => 'clean', 'last_cleaned_at' => '2026-12-14 09:00:00',
    'updated_at' => '2026-12-15 10:30:00', 'checked_in_count' => 0,
    'latest_departure_at' => '2026-12-15 10:00:00',
]);
$check($row['cleaning_timing'] === 'before_departure',
    'cleaning evidence predating departure is flagged, never presented as current readiness');
$row = HousekeepingService::handoffRow([
    'room_id' => 7, 'room_number' => '101', 'room_status' => 'active',
    'housekeeping_id' => 0, 'hk_status' => null, 'last_cleaned_at' => null,
    'updated_at' => null, 'checked_in_count' => 1, 'latest_departure_at' => '2026-12-10 10:00:00',
]);
$check($row['occupancy'] === 'occupied' && $row['cleaning_timing'] === 'absent' && $row['hk_present'] === false,
    'missing housekeeping record stays absent while occupancy derives from checked-in evidence');
$row = HousekeepingService::handoffRow([
    'room_id' => 8, 'room_number' => '102', 'room_status' => 'active',
    'housekeeping_id' => 6, 'hk_status' => 'dirty', 'last_cleaned_at' => null,
    'updated_at' => '2026-12-15 08:00:00', 'checked_in_count' => 2, 'latest_departure_at' => null,
]);
$check($row['occupancy'] === 'contradictory' && $row['cleaning_timing'] === 'no_departure',
    'multiple current stays are represented as contradictory occupancy, never silently resolved');
$row = HousekeepingService::handoffRow([
    'room_id' => 9, 'room_number' => '103', 'room_status' => 'inactive',
    'housekeeping_id' => 7, 'hk_status' => 'maintenance', 'last_cleaned_at' => null,
    'updated_at' => '2026-12-15 08:00:00', 'checked_in_count' => 0, 'latest_departure_at' => '2026-12-15 07:00:00',
]);
$check($row['cleaning_timing'] === 'not_recorded' && $row['hk_status'] === 'maintenance' && $row['room_status'] === 'inactive',
    'maintenance/inactive evidence is preserved descriptively, never replaced by an invented state');
$check(!array_key_exists('assigned_to', $row) && !array_key_exists('note', $row) && !array_key_exists('guest_label', $row),
    'handoff rows expose no assignee, note, or guest identity fields');

// --- Projection contracts (source) ---
$service = (string)file_get_contents($root . '/apps/Hospitality/Services/HousekeepingService.php');
$handoffStart = strpos($service, 'function handoffBoard');
$handoffSegment = $handoffStart === false ? '' : substr($service, $handoffStart, 2600);
$check(str_contains($handoffSegment, "reservation_status = 'checked_in'") && str_contains($handoffSegment, "reservation_status = 'checked_out'"),
    'occupancy and latest departure derive from persisted reservation evidence');
$check(!str_contains($handoffSegment, 'guest') && !str_contains($handoffSegment, 'assigned_to') && !str_contains($handoffSegment, 'hk.note'),
    'handoff projection selects no guest or personnel fields');
$check(str_contains($service, "array_key_exists('assigned_to', \$post)") && str_contains($service, "array_key_exists('note', \$post)"),
    'status-only updates preserve stored assignee and note instead of silently clearing them');

$adapter = (string)file_get_contents($root . '/apps/Hospitality/Services/OperatorLayerAdapters/HospitalityBoardAdapter.php');
$check(str_contains($adapter, 'HousekeepingService::handoffBoard()'),
    'operator summary consumes the handoff projection');

$view = (string)file_get_contents($root . '/apps/Hospitality/Views/operator/hospitality.php');
$check(str_contains($view, 'housekeeping_handoff') && str_contains($view, 'cleaning_timing'),
    'housekeeping board presents occupancy, departure, and cleaning evidence');
$check(!str_contains($view, 'ensureSchema'),
    'operator view performs no schema initialization');

$keys = [
    'hospitality.operator.hk.occupancy', 'hospitality.operator.hk.occupancy_occupied',
    'hospitality.operator.hk.occupancy_vacant', 'hospitality.operator.hk.occupancy_contradictory',
    'hospitality.operator.hk.latest_departure', 'hospitality.operator.hk.cleaning_evidence',
    'hospitality.operator.hk.cleaning_after_departure', 'hospitality.operator.hk.cleaning_before_departure',
    'hospitality.operator.hk.cleaning_not_recorded', 'hospitality.operator.hk.cleaning_no_departure',
    'hospitality.operator.hk.cleaning_absent', 'hospitality.operator.hk.cleaning_contemporaneous',
    'hospitality.operator.hk.truncated',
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
    $check($missing === [], $locale . ' housekeeping handoff locale defines every label');
}

// --- Closeout corrections ---
$equalRow = HousekeepingService::handoffRow([
    'room_id' => 11, 'room_number' => '105', 'room_status' => 'active',
    'housekeeping_id' => 9, 'hk_status' => 'clean', 'last_cleaned_at' => '2026-12-15 10:00:00',
    'updated_at' => '2026-12-15 10:00:00', 'checked_in_count' => 0,
    'latest_departure_at' => '2026-12-15 10:00:00',
]);
$check($equalRow['cleaning_timing'] === 'contemporaneous',
    'equal cleaning/departure timestamps are ambiguous, never conclusively after');
$check(str_contains($service, "ORDER BY (r.room_status = 'active') DESC"),
    'handoff preview orders active operational rooms before inactive records');
$check(str_contains($service, "'truncated' => \$truncated"),
    'handoff projection reports truncation instead of implying completeness');
$check(str_contains($service, "array_key_exists('assigned_to', \$post)") && str_contains($service, "'assigned_to=?'"),
    'omitted assignee/note keys leave stored values untouched on update');
$reservationsController = (string)file_get_contents($root . '/apps/Hospitality/Controllers/ReservationsController.php');
$check(str_contains($reservationsController, 'function strictPositiveId')
    && str_contains($reservationsController, '$reservationId = self::strictPositiveId($_POST[\'id\'] ?? null)'),
    'administrative transitions strictly validate reservation identity before dispatch');

echo sprintf("Housekeeping handoff: %d passed, %d failed\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
