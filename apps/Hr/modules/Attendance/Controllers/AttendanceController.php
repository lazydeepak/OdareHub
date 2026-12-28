<?php

declare(strict_types=1);

namespace Plugins\Attendance\Controllers;

use App\Core\Auth;
use App\Core\DB;

require_once APP_ROOT . '/apps/Hr/Services/StaffingAvailabilityReadService.php';
require_once APP_ROOT . '/apps/Hr/Services/AttendanceSubmissionService.php';

/**
 * Responsibility: Attendance HTTP entry: lists attendance records and saves daily entries.
 * Layer: Plugins\Attendance\Controllers
 * Dependencies: App\Core\Auth, App\Core\DB
 * Key Side Effects: Uses App\Core\DB for reads and/or persistence. Emits HTTP responses and reads request input.
 */

final class AttendanceController
{
    public static function index($view): void
    {
        $visibleOrganizationIds = self::visibleOrganizationIds();
        if ($visibleOrganizationIds === null) {
            $rows = DB::fetchAll(
                'SELECT a.attendance_date, s.full_name, s.employee_code, a.work_start_at, a.work_end_at, a.break_start_at, a.break_end_at, a.day_marker, a.source_label, a.correction_note
                 FROM sbaio_attendance_daily a
                 LEFT JOIN sbaio_staff s ON s.id = a.staff_id
                 ORDER BY a.attendance_date DESC, a.id DESC
                 LIMIT 31'
            );
        } elseif ($visibleOrganizationIds === []) {
            $rows = [];
        } else {
            $placeholders = implode(',', array_fill(0, count($visibleOrganizationIds), '?'));
            $rows = DB::fetchAll(
                "SELECT a.attendance_date, s.full_name, s.employee_code, a.work_start_at, a.work_end_at, a.break_start_at, a.break_end_at, a.day_marker, a.source_label, a.correction_note
                 FROM sbaio_attendance_daily a
                 LEFT JOIN sbaio_staff s ON s.id = a.staff_id
                 WHERE s.organization_id IN ({$placeholders})
                 ORDER BY a.attendance_date DESC, a.id DESC
                 LIMIT 31",
                $visibleOrganizationIds
            );
        }
        $staffRows = $visibleOrganizationIds === null
            ? DB::fetchAll("SELECT id, full_name, employee_code FROM sbaio_staff WHERE employment_status='active' OR employment_status IS NULL ORDER BY full_name ASC")
            : ($visibleOrganizationIds === []
                ? []
                : \Apps\Hr\Services\StaffingAvailabilityReadService::activeStaffOptionsForOrganizations($visibleOrganizationIds));

        $view->render('Attendance::index.php', [
            'pageTitle' => t('sbaio.attendance.title'),
            'moduleTitle' => t('sbaio.attendance.title'),
            'moduleDescription' => t('sbaio.attendance.description'),
            'rows' => $rows,
            'staffRows' => $staffRows,
            'message' => (string)($_GET['ok'] ?? ''),
            'error' => (string)($_GET['err'] ?? ''),
        ]);
    }

    public static function saveEntry(): void
    {
        Auth::requireCsrf((string)($_POST['csrf'] ?? ''));

        $staffId = (int)($_POST['staff_id'] ?? 0);
        $date = (string)($_POST['attendance_date'] ?? '');
        if ($staffId <= 0 || $date === '') {
            self::redirect('err', t('sbaio.attendance.error_required'));
        }

        // Pass 240: re-validate the POSTed staff member against the
        // viewer's organizations before writing (never trust the
        // dropdown alone), then record through the HR submission
        // service which stamps the staff organization.
        $visibleOrganizationIds = self::visibleOrganizationIds();
        $expectedOrganizationId = null;
        if ($visibleOrganizationIds !== null) {
            try {
                $staffOrganizationId = \Apps\Hr\Services\StaffingAvailabilityReadService::resolveStaffOrganizationForWrite($staffId);
            } catch (\Throwable) {
                self::redirect('err', t('sbaio.attendance.error_required'));
            }
            if ($staffOrganizationId === null || !in_array($staffOrganizationId, $visibleOrganizationIds, true)) {
                self::redirect('err', t('sbaio.attendance.error_required'));
            }
            $expectedOrganizationId = $staffOrganizationId;
        }

        $actorUser = \App\Core\Auth::user();
        $actorUserId = is_array($actorUser) ? (int)($actorUser['id'] ?? 0) : 0;
        $actorIsPlatformAdmin = \Apps\Hr\Services\StaffingAvailabilityReadService::isPlatformAdminUser(is_array($actorUser) ? $actorUser : null);
        try {
            \Apps\Hr\Services\AttendanceSubmissionService::recordManualEntry([
                'staff_id' => $staffId,
                'attendance_date' => $date,
                'work_start_time' => (string)($_POST['work_start_time'] ?? ''),
                'work_end_time' => (string)($_POST['work_end_time'] ?? ''),
                'break_start_time' => (string)($_POST['break_start_time'] ?? ''),
                'break_end_time' => (string)($_POST['break_end_time'] ?? ''),
                'day_marker' => (string)($_POST['day_marker'] ?? ''),
                'correction_note' => (string)($_POST['correction_note'] ?? ''),
            ], $expectedOrganizationId, $actorUserId, $actorIsPlatformAdmin);
        } catch (\Throwable $e) {
            self::redirect('err', (string)t('sbaio.attendance.error_required'));
        }

        self::redirect('ok', t('sbaio.attendance.saved'));
    }

    private static function combineDateTime(string $date, string $time): ?string
    {
        $date = trim($date);
        $time = trim($time);
        if ($date === '' || $time === '') {
            return null;
        }
        return $date . ' ' . $time . ':00';
    }

    private static function nullIfBlank(string $value): ?string
    {
        $value = trim($value);
        return $value === '' ? null : $value;
    }

    private static function redirect(string $key, string $message): void
    {
        header('Location: /apps/hr/attendance?' . $key . '=' . rawurlencode($message));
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
