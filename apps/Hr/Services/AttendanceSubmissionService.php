<?php

declare(strict_types=1);

namespace Apps\Hr\Services;

use App\Core\DB;

/**
 * HR-owned manual attendance submission contract (Pass 207; ownership transferred to the HR App in Pass 226).
 *
 * The submitting actor explicitly selects an active staff member; there
 * is deliberately no login-user-to-staff identity inference (sbaio_staff
 * carries no user link and email is not a safe matching key). Recording
 * uses the module's established upsert-as-correction semantics keyed by
 * (staff_id, attendance_date). Timecards are generated from these daily
 * rows, so manual clock entries land here as attendance records.
 */
class AttendanceSubmissionService
{
    /**
     * @throws \InvalidArgumentException when staff is missing/inactive or
     *         the payload is malformed. No row is written in that case.
     */
    public static function assertActiveStaff(int $staffId): void
    {
        if ($staffId <= 0) {
            throw new \InvalidArgumentException('A staff member is required.');
        }
        $staff = DB::fetchOne(
            "SELECT id FROM sbaio_staff WHERE id = ? AND (employment_status = 'active' OR employment_status IS NULL) LIMIT 1",
            [$staffId]
        );
        if (!is_array($staff)) {
            throw new \InvalidArgumentException('Selected staff member is not available.');
        }
    }

    /**
     * Record one manual attendance row (create or correct same-day row).
     *
     * @param array{staff_id:int,attendance_date:string,work_start_time?:string,work_end_time?:string,break_start_time?:string,break_end_time?:string,day_marker?:string,correction_note?:string} $data
     * @return int Attendance row id.
     */
    public static function recordManualEntry(array $data, ?int $expectedOrganizationId = null, ?int $actorUserId = null, bool $actorIsPlatformAdmin = false): int
    {
        $staffId = (int)($data['staff_id'] ?? 0);
        self::assertActiveStaff($staffId);
        // Pass 240: validate/stamp organization when the column exists.
        // Expected-organization callers fail closed on foreign or
        // legacy NULL-org staff; otherwise the staff row's own
        // organization is stamped (null on legacy rows).
        $stampOrganizationId = \Apps\Hr\Services\StaffingAvailabilityReadService::resolveStaffOrganizationForWrite($staffId, $expectedOrganizationId);
        // Pass 241: actor authorization (fail-closed; no actor-less path).
        $stampOrganizationId = \Apps\Hr\Services\StaffingAvailabilityReadService::assertActorMayWriteForStaff($staffId, $actorUserId, $actorIsPlatformAdmin) ?? $stampOrganizationId;

        $date = trim((string)($data['attendance_date'] ?? ''));
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
            throw new \InvalidArgumentException('A valid attendance date is required.');
        }

        $note = trim((string)($data['correction_note'] ?? ''));
        $dayMarker = trim((string)($data['day_marker'] ?? ''));
        if ($dayMarker === '') {
            $dayMarker = 'workday';
        }

        $stampOrganization = \Apps\Hr\Services\StaffingAvailabilityReadService::organizationStampingAvailable();
        $existingRow = $stampOrganization ? DB::fetchOne(
            'SELECT organization_id FROM sbaio_attendance_daily WHERE staff_id = ? AND attendance_date = ? LIMIT 1',
            [$staffId, $date]
        ) : null;
        if ($expectedOrganizationId !== null && $expectedOrganizationId > 0 && is_array($existingRow)) {
            $existingOrganizationId = (int)($existingRow['organization_id'] ?? 0);
            if ($existingOrganizationId !== 0 && $existingOrganizationId !== $expectedOrganizationId) {
                throw new \InvalidArgumentException('Existing attendance record belongs to another organization.');
            }
        }
        $values = [
            $staffId,
            $date,
            self::combineDateTime($date, (string)($data['work_start_time'] ?? '')),
            self::combineDateTime($date, (string)($data['work_end_time'] ?? '')),
            self::combineDateTime($date, (string)($data['break_start_time'] ?? '')),
            self::combineDateTime($date, (string)($data['break_end_time'] ?? '')),
            substr($dayMarker, 0, 40),
            'manual',
            $note !== '' ? 1 : 0,
            $note !== '' ? $note : null,
        ];
        if ($stampOrganization) {
            DB::query(
                'INSERT INTO sbaio_attendance_daily (staff_id, organization_id, attendance_date, work_start_at, work_end_at, break_start_at, break_end_at, day_marker, source_label, is_manual_correction, correction_note)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?)
                 ON DUPLICATE KEY UPDATE work_start_at=VALUES(work_start_at), work_end_at=VALUES(work_end_at), break_start_at=VALUES(break_start_at), break_end_at=VALUES(break_end_at), day_marker=VALUES(day_marker), organization_id=VALUES(organization_id), source_label=VALUES(source_label), is_manual_correction=VALUES(is_manual_correction), correction_note=VALUES(correction_note)',
                array_merge([$staffId, $stampOrganizationId], array_slice($values, 1))
            );
        } else {
            DB::query(
                'INSERT INTO sbaio_attendance_daily (staff_id, attendance_date, work_start_at, work_end_at, break_start_at, break_end_at, day_marker, source_label, is_manual_correction, correction_note)
                 VALUES (?,?,?,?,?,?,?,?,?,?)
                 ON DUPLICATE KEY UPDATE work_start_at=VALUES(work_start_at), work_end_at=VALUES(work_end_at), break_start_at=VALUES(break_start_at), break_end_at=VALUES(break_end_at), day_marker=VALUES(day_marker), source_label=VALUES(source_label), is_manual_correction=VALUES(is_manual_correction), correction_note=VALUES(correction_note)',
                $values
            );
        }

        $row = DB::fetchOne(
            'SELECT id FROM sbaio_attendance_daily WHERE staff_id = ? AND attendance_date = ? LIMIT 1',
            [$staffId, $date]
        );
        return (int)($row['id'] ?? 0);
    }

    /**
     * Import insert for the Shell data-exchange `sbaio.attendance_daily`
     * definition (Pass 317; verbatim behavior from the former Shell-side
     * insert). Import semantics deliberately differ from
     * recordManualEntry: unresolved staff imports as a null staff_id row
     * and rows plain-insert (no upsert, no active-staff/actor gates —
     * import authorization happens at the Shell job/definition layer).
     *
     * @param array{staff_id:?int,organization_id:?int,attendance_date:string,work_start_at:?string,work_end_at:?string,day_marker:string,correction_note:?string} $fields
     */
    public static function insertImportedAttendance(array $fields): bool
    {
        if (\Apps\Hr\Services\StaffingAvailabilityReadService::organizationStampingAvailable()) {
            DB::query(
                'INSERT INTO sbaio_attendance_daily (staff_id, organization_id, attendance_date, work_start_at, work_end_at, day_marker, source_label, is_manual_correction, correction_note)
                 VALUES (?,?,?,?,?,?,?,?,?)',
                [$fields['staff_id'], $fields['organization_id'], $fields['attendance_date'], $fields['work_start_at'], $fields['work_end_at'], $fields['day_marker'], 'import:data_exchange', 1, $fields['correction_note']]
            );
        } else {
            DB::query(
                'INSERT INTO sbaio_attendance_daily (staff_id, attendance_date, work_start_at, work_end_at, day_marker, source_label, is_manual_correction, correction_note)
                 VALUES (?,?,?,?,?,?,?,?)',
                [$fields['staff_id'], $fields['attendance_date'], $fields['work_start_at'], $fields['work_end_at'], $fields['day_marker'], 'import:data_exchange', 1, $fields['correction_note']]
            );
        }
        return true;
    }

    /**
     * Combine a Y-m-d date with an HH:MM[:SS] time into a datetime string.
     *
     * Empty/malformed times return null (stored as an absent punch) rather
     * than inventing midnight; HH:MM is normalized by appending :00.
     * Clock-range validity is intentionally not revalidated here.
     */
    private static function combineDateTime(string $date, string $time): ?string
    {
        $time = trim($time);
        if ($time === '' || preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $time) !== 1) {
            return null;
        }
        return $date . ' ' . (strlen($time) === 5 ? $time . ':00' : $time);
    }
}
