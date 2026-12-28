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
