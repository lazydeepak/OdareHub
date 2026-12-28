<?php
declare(strict_types=1);

/**
 * Governed disposable-database qualification for SBAIO submission
 * contracts (Pass 207, Owner approval OWNER-DEC-20261228T095030Z-01).
 * Exercises the real Attendance/Leave submission services: explicit
 * active-staff identity, attendance upsert-as-correction, draft-only
 * leave creation, and denial paths leaving no partial rows.
 */

$repositoryRoot = trim((string)(getenv('OH_SBAIO_REPO') ?: dirname(__DIR__, 2)));
require_once $repositoryRoot . '/scripts/testing/DisposableDbTestEntryPointGuard.php';

try {
    $guard = DisposableDbTestEntryPointGuard::authorize('OH_SBAIO', $repositoryRoot);
} catch (Throwable $e) {
    echo "INCONCLUSIVE: SBAIO submission authorization unavailable: {$e->getMessage()}\n";
    exit(2);
}

define('APP_ROOT', $guard['app_root']);
require_once APP_ROOT . '/vendor/autoload.php';

$_SESSION = [];
\App\Core\Auth::bootSession();

use App\Core\DB;
use Plugins\Attendance\Services\AttendanceSubmissionService;
use Plugins\Leave\Services\LeaveSubmissionService;

require_once APP_ROOT . '/apps/Hr/modules/Attendance/Services/AttendanceSubmissionService.php';
require_once APP_ROOT . '/apps/Hr/modules/Leave/Services/LeaveSubmissionService.php';

$passed = 0;
$failed = 0;
$check = static function (bool $condition, string $label, string $detail = '') use (&$passed, &$failed): void {
    echo ($condition ? 'PASS ' : 'FAIL ') . $label . ($detail !== '' ? ": {$detail}" : '') . "\n";
    $condition ? $passed++ : $failed++;
};

// SBAIO-owned schemas (module installers are idempotent CREATEs).
require_once APP_ROOT . '/apps/Hr/modules/Staff/install.php';
require_once APP_ROOT . '/apps/Hr/modules/Attendance/install.php';
require_once APP_ROOT . '/apps/Hr/modules/Leave/install.php';
require_once APP_ROOT . '/apps/SBAIO/modules/Timecards/install.php';

DB::query("INSERT INTO sbaio_staff (id, full_name, employee_code, employment_status, status) VALUES (9101, 'Probe Active', 'PA-1', 'active', 'active')");
DB::query("INSERT INTO sbaio_staff (id, full_name, employee_code, employment_status, status) VALUES (9102, 'Probe Inactive', 'PI-1', 'inactive', 'inactive')");
DB::query("INSERT INTO sbaio_staff (id, full_name, employee_code, employment_status, status) VALUES (9103, 'Probe Legacy Blank', 'PL-1', '', 'active')");

$today = date('Y-m-d');

// Attendance create + upsert-as-correction.
$firstId = AttendanceSubmissionService::recordManualEntry([
    'staff_id' => 9101, 'attendance_date' => $today,
    'work_start_time' => '08:00', 'work_end_time' => '17:00',
    'day_marker' => 'present', 'correction_note' => 'probe create',
], null, null, true);
$row = DB::fetchOne('SELECT * FROM sbaio_attendance_daily WHERE id = ?', [$firstId]);
$check(is_array($row) && (int)$row['staff_id'] === 9101 && ($row['work_start_at'] ?? '') === $today . ' 08:00:00' && ($row['source_label'] ?? '') === 'manual', 'attendance create persists manual row for selected staff', json_encode($row));

$secondId = AttendanceSubmissionService::recordManualEntry([
    'staff_id' => 9101, 'attendance_date' => $today,
    'work_start_time' => '08:30', 'work_end_time' => '17:30',
    'day_marker' => 'late', 'correction_note' => 'probe correction',
], null, null, true);
$count = (int)(DB::fetchOne('SELECT COUNT(*) AS n FROM sbaio_attendance_daily WHERE staff_id = 9101 AND attendance_date = ?', [$today])['n'] ?? 0);
$row2 = DB::fetchOne('SELECT * FROM sbaio_attendance_daily WHERE id = ?', [$secondId]);
$check($secondId === $firstId && $count === 1 && ($row2['work_start_at'] ?? '') === $today . ' 08:30:00' && ($row2['day_marker'] ?? '') === 'late', 'same staff+date upserts as correction (single row)', json_encode($row2));

// Import insert (Pass 317): verbatim import semantics via HR owner —
// plain insert with import source label; unresolved staff imports null.
$importDate = date('Y-m-d', strtotime('+1 day'));
$importOk = \Apps\Hr\Services\AttendanceSubmissionService::insertImportedAttendance([
    'staff_id' => 9103, 'organization_id' => null, 'attendance_date' => $importDate,
    'work_start_at' => $importDate . ' 09:00:00', 'work_end_at' => $importDate . ' 17:00:00',
    'day_marker' => 'workday', 'correction_note' => 'employee_code=PL-1; probe import',
]);
$importRow = DB::fetchOne('SELECT * FROM sbaio_attendance_daily WHERE staff_id = 9103 AND attendance_date = ?', [$importDate]);
$check($importOk === true && is_array($importRow) && ($importRow['source_label'] ?? '') === 'import:data_exchange' && (int)($importRow['is_manual_correction'] ?? 0) === 1, 'imported attendance persists via HR verbatim import insert (Pass 317)', json_encode($importRow));
$importNullOk = \Apps\Hr\Services\AttendanceSubmissionService::insertImportedAttendance([
    'staff_id' => null, 'organization_id' => null, 'attendance_date' => $importDate,
    'work_start_at' => null, 'work_end_at' => null,
    'day_marker' => 'absent', 'correction_note' => 'employee_code=UNKNOWN; probe import',
]);
$importNullRow = DB::fetchOne('SELECT * FROM sbaio_attendance_daily WHERE staff_id IS NULL AND attendance_date = ? LIMIT 1', [$importDate]);
$check($importNullOk === true && is_array($importNullRow) && ($importNullRow['day_marker'] ?? '') === 'absent', 'unresolved-staff import row preserved with null staff (Pass 317)', json_encode($importNullRow));

// Timecard import insert (Pass 318): verbatim import defaults via SBAIO owner.
require_once APP_ROOT . '/apps/SBAIO/modules/Timecards/Services/TimecardService.php';
$timecardImportOk = \Plugins\Timecards\Services\TimecardService::insertImportedTimecardDaily([
    'staff_id' => 9101, 'legacy_name_ref' => 'PA-1', 'work_date' => $importDate,
    'actual_start_at' => $importDate . ' 09:00:00', 'actual_end_at' => $importDate . ' 17:00:00',
    'break_minutes' => 30, 'worked_minutes' => 450,
]);
$timecardImportRow = DB::fetchOne('SELECT * FROM sbaio_timecards_daily WHERE staff_id = 9101 AND work_date = ?', [$importDate]);
$check($timecardImportOk === true && is_array($timecardImportRow) && ($timecardImportRow['day_status'] ?? '') === 'workday' && ($timecardImportRow['attendance_marker'] ?? '') === 'import' && ($timecardImportRow['approval_status'] ?? '') === 'draft' && (int)($timecardImportRow['worked_minutes'] ?? 0) === 450, 'imported timecard persists via SBAIO verbatim import insert (Pass 318)', json_encode($timecardImportRow));

// Denials leave no rows.
$threw = false;
try {
    AttendanceSubmissionService::recordManualEntry(['staff_id' => 9102, 'attendance_date' => $today], null, null, true);
} catch (Throwable) {
    $threw = true;
}
$inactiveRows = (int)(DB::fetchOne('SELECT COUNT(*) AS n FROM sbaio_attendance_daily WHERE staff_id = 9102')['n'] ?? 0);
$check($threw && $inactiveRows === 0, 'inactive staff attendance denied with no row');

$threw = false;
try {
    AttendanceSubmissionService::recordManualEntry(['staff_id' => 999999, 'attendance_date' => $today], null, null, true);
} catch (Throwable) {
    $threw = true;
}
$check($threw, 'unknown staff denied (no identity fabrication)');

$threw = false;
try {
    AttendanceSubmissionService::recordManualEntry(['staff_id' => 9101, 'attendance_date' => 'not-a-date'], null, null, true);
} catch (Throwable) {
    $threw = true;
}
$check($threw, 'malformed attendance date denied');

// Blank-status legacy rows are not provably active: fail closed.
$threw = false;
try {
    AttendanceSubmissionService::recordManualEntry(['staff_id' => 9103, 'attendance_date' => $today, 'day_marker' => 'present'], null, null, true);
} catch (Throwable) {
    $threw = true;
}
$check($threw, 'blank employment_status staff denied fail-closed');

// Leave: draft-only creation.
$leaveId = LeaveSubmissionService::createRequest([
    'staff_id' => 9101, 'leave_type' => 'annual',
    'start_date' => $today, 'end_date' => date('Y-m-d', strtotime('+2 days')),
    'notes' => 'probe leave',
], null, null, true);
$leaveRow = DB::fetchOne('SELECT * FROM sbaio_leave_requests WHERE id = ?', [$leaveId]);
$check(is_array($leaveRow) && ($leaveRow['leave_status'] ?? '') === 'draft' && (int)$leaveRow['staff_id'] === 9101, 'leave request created in draft status only', json_encode($leaveRow));

$threw = false;
try {
    LeaveSubmissionService::createRequest([
        'staff_id' => 9101, 'leave_type' => 'annual',
        'start_date' => date('Y-m-d', strtotime('+2 days')), 'end_date' => $today, 'notes' => 'reversed',
    ], null, null, true);
} catch (Throwable) {
    $threw = true;
}
$check($threw, 'reversed leave date range denied');

$threw = false;
try {
    LeaveSubmissionService::createRequest([
        'staff_id' => 9102, 'leave_type' => 'sick',
        'start_date' => $today, 'end_date' => $today, 'notes' => 'inactive',
    ], null, null, true);
} catch (Throwable) {
    $threw = true;
}
$inactiveLeave = (int)(DB::fetchOne('SELECT COUNT(*) AS n FROM sbaio_leave_requests WHERE staff_id = 9102')['n'] ?? 0);
$check($threw && $inactiveLeave === 0, 'inactive staff leave denied with no row');

echo sprintf("RESULTS passed=%d failed=%d\n", $passed, $failed);
exit($failed === 0 ? 0 : 1);
