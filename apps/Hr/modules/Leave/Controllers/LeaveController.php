<?php

declare(strict_types=1);

namespace Plugins\Leave\Controllers;

use App\Core\Auth;
use App\Core\DB;

require_once APP_ROOT . '/apps/Hr/Services/StaffingAvailabilityReadService.php';

/**
 * Responsibility: Leave administration entry: lists leave balances and records leave and holiday entries.
 * Layer: Plugins\Leave\Controllers
 * Dependencies: App\Core\Auth, App\Core\DB
 * Key Side Effects: Uses App\Core\DB for reads and/or persistence. Emits HTTP responses and reads request input.
 */

final class LeaveController
{
    public static function index($view): void
    {
        $visibleOrganizationIds = self::visibleOrganizationIds();
        if ($visibleOrganizationIds === null) {
            $leaveRows = DB::fetchAll(
                'SELECT l.start_date, l.end_date, s.full_name, l.legacy_name_ref, l.leave_code, l.leave_type, l.partial_day_unit, l.leave_status, l.approved_at
                 FROM sbaio_leave_requests l
                 LEFT JOIN sbaio_staff s ON s.id = l.staff_id
                 ORDER BY l.start_date DESC, l.id DESC
                 LIMIT 20'
            );
        } elseif ($visibleOrganizationIds === []) {
            $leaveRows = [];
        } else {
            $placeholders = implode(',', array_fill(0, count($visibleOrganizationIds), '?'));
            $leaveRows = DB::fetchAll(
                "SELECT l.start_date, l.end_date, s.full_name, l.legacy_name_ref, l.leave_code, l.leave_type, l.partial_day_unit, l.leave_status, l.approved_at
                 FROM sbaio_leave_requests l
                 LEFT JOIN sbaio_staff s ON s.id = l.staff_id
                 WHERE s.organization_id IN ({$placeholders})
                 ORDER BY l.start_date DESC, l.id DESC
                 LIMIT 20",
                $visibleOrganizationIds
            );
        }
        $holidayRows = DB::fetchAll('SELECT holiday_date, holiday_name, holiday_type, holiday_code, is_closed_day, notes, is_active FROM sbaio_holiday_calendar ORDER BY holiday_date DESC, id DESC LIMIT 20');
        $staffRows = $visibleOrganizationIds === null
            ? DB::fetchAll("SELECT id, full_name, employee_code FROM sbaio_staff WHERE employment_status='active' OR employment_status IS NULL ORDER BY full_name ASC")
            : ($visibleOrganizationIds === []
                ? []
                : \Apps\Hr\Services\StaffingAvailabilityReadService::activeStaffOptionsForOrganizations($visibleOrganizationIds));

        $view->render('Leave::index.php', [
            'pageTitle' => t('sbaio.leave.title'),
            'moduleTitle' => t('sbaio.leave.title'),
            'moduleDescription' => t('sbaio.leave.description'),
            'leaveRows' => $leaveRows,
            'holidayRows' => $holidayRows,
            'staffRows' => $staffRows,
            'message' => (string)($_GET['ok'] ?? ''),
            'error' => (string)($_GET['err'] ?? ''),
        ]);
    }

    public static function createLeave(): void
    {
        Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
        $staffId = (int)($_POST['staff_id'] ?? 0);
        $startDate = (string)($_POST['start_date'] ?? '');
        $endDate = (string)($_POST['end_date'] ?? '');
        if ($staffId <= 0 || $startDate === '' || $endDate === '') {
            self::redirect('err', t('sbaio.leave.required'));
        }

        // Pass 240: re-validate staff organization against the viewer
        // before writing; stamp it when the column exists.
        $visibleOrganizationIds = self::visibleOrganizationIds();
        $stampOrganizationId = null;
        if ($visibleOrganizationIds !== null) {
            try {
                $staffOrganizationId = \Apps\Hr\Services\StaffingAvailabilityReadService::resolveStaffOrganizationForWrite($staffId);
            } catch (\Throwable) {
                self::redirect('err', t('sbaio.leave.required'));
            }
            if ($staffOrganizationId === null || !in_array($staffOrganizationId, $visibleOrganizationIds, true)) {
                self::redirect('err', t('sbaio.leave.required'));
            }
            $stampOrganizationId = $staffOrganizationId;
        } elseif (\Apps\Hr\Services\StaffingAvailabilityReadService::organizationStampingAvailable()) {
            try {
                $stampOrganizationId = \Apps\Hr\Services\StaffingAvailabilityReadService::resolveStaffOrganizationForWrite($staffId);
            } catch (\Throwable) {
                $stampOrganizationId = null;
            }
        }
        // Pass 241: ordinary actors fail closed pre-migration and on
        // foreign/legacy staff (admins keep historical access).
        $actorUser = \App\Core\Auth::user();
        $actorIsPlatformAdmin = \Apps\Hr\Services\StaffingAvailabilityReadService::isPlatformAdminUser(is_array($actorUser) ? $actorUser : null);
        if (!$actorIsPlatformAdmin) {
            try {
                $stampOrganizationId = \Apps\Hr\Services\StaffingAvailabilityReadService::assertActorMayWriteForStaff(
                    $staffId,
                    is_array($actorUser) ? (int)($actorUser['id'] ?? 0) : 0
                );
            } catch (\Throwable) {
                self::redirect('err', t('sbaio.leave.required'));
            }
        }
        $leaveValues = [
                self::nullIfBlank((string)($_POST['legacy_name_ref'] ?? '')),
                self::nullIfBlank((string)($_POST['leave_code'] ?? '')),
                trim((string)($_POST['leave_type'] ?? '')) ?: 'leave',
                $startDate,
                $endDate,
                self::nullIfBlank((string)($_POST['partial_day_unit'] ?? '')),
                trim((string)($_POST['leave_status'] ?? '')) ?: 'approved',
                self::nullIfBlank((string)($_POST['notes'] ?? '')),
                trim((string)($_POST['leave_status'] ?? '')) === 'approved' ? 'system' : null,
                trim((string)($_POST['leave_status'] ?? '')) === 'approved' ? date('Y-m-d H:i:s') : null,
            ];
        if (\Apps\Hr\Services\StaffingAvailabilityReadService::organizationStampingAvailable()) {
            DB::query(
                'INSERT INTO sbaio_leave_requests (staff_id, organization_id, legacy_name_ref, leave_code, leave_type, start_date, end_date, partial_day_unit, leave_status, notes, approved_by, approved_at)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?)',
                array_merge([$staffId, $stampOrganizationId], array_slice($leaveValues, 1))
            );
        } else {
            DB::query(
                'INSERT INTO sbaio_leave_requests (staff_id, legacy_name_ref, leave_code, leave_type, start_date, end_date, partial_day_unit, leave_status, notes, approved_by, approved_at)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?)',
                $leaveValues
            );
        }

        self::redirect('ok', t('sbaio.leave.saved'));
    }

    public static function createHoliday(): void
    {
        Auth::requireCsrf((string)($_POST['csrf'] ?? ''));
        $holidayDate = (string)($_POST['holiday_date'] ?? '');
        $holidayName = trim((string)($_POST['holiday_name'] ?? ''));
        if ($holidayDate === '' || $holidayName === '') {
            self::redirect('err', t('sbaio.leave.holiday_required'));
        }

        DB::query(
            'INSERT INTO sbaio_holiday_calendar (holiday_date, holiday_name, holiday_type, holiday_code, is_closed_day, notes, is_active)
             VALUES (?,?,?,?,?,?,?)
             ON DUPLICATE KEY UPDATE holiday_name=VALUES(holiday_name), holiday_type=VALUES(holiday_type), holiday_code=VALUES(holiday_code), is_closed_day=VALUES(is_closed_day), notes=VALUES(notes), is_active=VALUES(is_active)',
            [
                $holidayDate,
                $holidayName,
                trim((string)($_POST['holiday_type'] ?? '')) ?: 'public_holiday',
                self::nullIfBlank((string)($_POST['holiday_code'] ?? '')),
                isset($_POST['is_closed_day']) ? 1 : 0,
                self::nullIfBlank((string)($_POST['notes'] ?? '')),
                isset($_POST['is_active']) ? 1 : 0,
            ]
        );

        self::redirect('ok', t('sbaio.leave.holiday_saved'));
    }

    private static function nullIfBlank(string $value): ?string
    {
        $value = trim($value);
        return $value === '' ? null : $value;
    }

    private static function redirect(string $key, string $message): void
    {
        header('Location: /apps/hr/leave?' . $key . '=' . rawurlencode($message));
        exit;
    }

    /**
     * Organization ids the current user may see staff records for
     * (Pass 239): null = unscoped (platform admin or pre-migration
     * schema), otherwise the user's active memberships (possibly
     * empty = see nothing).
     *
     * @return array<int,int>|null
     */
    private static function visibleOrganizationIds(): ?array
    {
        $user = \App\Core\Auth::user();
        if (!is_array($user)) {
            return [];
        }
        if (strtolower(trim((string)($user['authority_role'] ?? ''))) === 'platform_admin') {
            return null;
        }
        $roleSlug = str_replace([' ', '_', '-'], '', strtolower(trim((string)($user['role'] ?? ''))));
        if (in_array($roleSlug, ['admin', 'itadmin', 'itadministrator', 'sysadmin', 'systemadmin', 'systemadministrator'], true)) {
            return null;
        }
        if (!\Apps\Hr\Services\StaffingAvailabilityReadService::staffOrganizationColumnAvailable()) {
            // Pass 241: pre-migration ordinary users fail closed
            // (isolation cannot be enforced); admins returned above.
            return [];
        }
        return \Apps\Hr\Services\StaffingAvailabilityReadService::userOrganizationIds((int)($user['id'] ?? 0));
    }

    /**
     * @param array<int,int> $organizationIds
     */
    private static function organizationFilterSql(string $alias = '', array $organizationIds = []): string
    {
        if ($organizationIds === []) {
            return '1=0';
        }
        $column = ($alias !== '' ? $alias . '.' : '') . 'organization_id IN ('
            . implode(',', array_fill(0, count($organizationIds), '?')) . ')';
        return $column;
    }

    /**
     * Organizations selectable on the create form (id + display name).
     *
     * @return array<int,array{organization_id:int,company_name:string}>
     */
    private static function visibleOrganizations(): array
    {
        $organizationIds = self::visibleOrganizationIds();
        if ($organizationIds === null) {
            try {
                $rows = DB::fetchAll('SELECT id, company_name FROM org_companies WHERE is_active = 1 ORDER BY company_name ASC LIMIT 100') ?: [];
            } catch (\Throwable) {
                return [];
            }
            $organizations = [];
            foreach ($rows as $row) {
                if (is_array($row) && isset($row['id'])) {
                    $organizations[] = ['organization_id' => (int)$row['id'], 'company_name' => (string)($row['company_name'] ?? ('Organization #' . (int)$row['id']))];
                }
            }
            return $organizations;
        }
        $organizations = [];
        foreach ($organizationIds as $organizationId) {
            $organizations[] = ['organization_id' => $organizationId, 'company_name' => 'Organization #' . $organizationId];
        }
        return $organizations;
    }
}
