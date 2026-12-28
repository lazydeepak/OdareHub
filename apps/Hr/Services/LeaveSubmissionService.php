<?php

declare(strict_types=1);

namespace Apps\Hr\Services;

use App\Core\DB;

require_once __DIR__ . '/AttendanceSubmissionService.php';


/**
 * HR-owned leave-request submission contract (Pass 207; ownership transferred to the HR App in Pass 226).
 *
 * Requests are created in `draft` status only: approval is a separate
 * governed lifecycle act in the Leave module, never a side effect of
 * submission. Staff identity is explicit (selected active staff row);
 * no login-user-to-staff inference is performed.
 */
class LeaveSubmissionService
{
    /**
     * @param array{staff_id:int,leave_type?:string,start_date:string,end_date:string,partial_day_unit?:string,notes?:string} $data
     * @return int Leave request id.
     * @throws \InvalidArgumentException on missing/inactive staff or malformed dates.
     */
    public static function createRequest(array $data, ?int $expectedOrganizationId = null, ?int $actorUserId = null, bool $actorIsPlatformAdmin = false): int
    {
        $staffId = (int)($data['staff_id'] ?? 0);
        AttendanceSubmissionService::assertActiveStaff($staffId);
        // Pass 240: validate/stamp organization (see AttendanceSubmissionService).
        $stampOrganizationId = \Apps\Hr\Services\StaffingAvailabilityReadService::resolveStaffOrganizationForWrite($staffId, $expectedOrganizationId);
        $stampOrganizationId = \Apps\Hr\Services\StaffingAvailabilityReadService::assertActorMayWriteForStaff($staffId, $actorUserId, $actorIsPlatformAdmin) ?? $stampOrganizationId;

        $startDate = trim((string)($data['start_date'] ?? ''));
        $endDate = trim((string)($data['end_date'] ?? ''));
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate) !== 1
            || preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate) !== 1
            || $endDate < $startDate) {
            throw new \InvalidArgumentException('A valid leave date range is required.');
        }

        $leaveType = trim((string)($data['leave_type'] ?? ''));
        if ($leaveType === '') {
            $leaveType = 'leave';
        }
        $notes = trim((string)($data['notes'] ?? ''));
        $partialDayUnit = trim((string)($data['partial_day_unit'] ?? ''));

        if (\Apps\Hr\Services\StaffingAvailabilityReadService::organizationStampingAvailable()) {
            DB::query(
                'INSERT INTO sbaio_leave_requests (staff_id, organization_id, leave_type, start_date, end_date, partial_day_unit, leave_status, notes)
                 VALUES (?,?,?,?,?,?,?,?)',
                [
                    $staffId,
                    $stampOrganizationId,
                    substr($leaveType, 0, 60),
                    $startDate,
                    $endDate,
                    $partialDayUnit !== '' ? substr($partialDayUnit, 0, 20) : null,
                    'draft',
                    $notes !== '' ? $notes : null,
                ]
            );
        } else {
            DB::query(
                'INSERT INTO sbaio_leave_requests (staff_id, leave_type, start_date, end_date, partial_day_unit, leave_status, notes)
                 VALUES (?,?,?,?,?,?,?)',
                [
                    $staffId,
                    substr($leaveType, 0, 60),
                    $startDate,
                    $endDate,
                    $partialDayUnit !== '' ? substr($partialDayUnit, 0, 20) : null,
                    'draft',
                    $notes !== '' ? $notes : null,
                ]
            );
        }

        return (int)DB::conn()->insert_id;
    }
}
