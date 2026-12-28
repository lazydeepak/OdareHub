<?php

declare(strict_types=1);

namespace Plugins\Staff\Controllers;

use App\Core\Auth;
use App\Core\DB;

require_once APP_ROOT . '/apps/Hr/Services/StaffingAvailabilityReadService.php';

/**
 * Responsibility: Staff administration entry: lists staff and creates staff records.
 * Layer: Plugins\Staff\Controllers
 * Dependencies: App\Core\Auth, App\Core\DB
 * Key Side Effects: Uses App\Core\DB for reads and/or persistence. Emits HTTP responses and reads request input.
 */

final class StaffController
{
    public static function index($view): void
    {
        $visibleOrganizationIds = self::visibleOrganizationIds();
        if ($visibleOrganizationIds === null) {
            $rows = DB::fetchAll('SELECT id, legacy_sn, employee_code, full_name, name_ref, email, staff_type, salary_type, salary_rate, employment_status, department_name, join_date, exit_date, legacy_job_details FROM sbaio_staff ORDER BY id DESC LIMIT 25');
        } elseif ($visibleOrganizationIds === []) {
            $rows = [];
        } else {
            $placeholders = implode(',', array_fill(0, count($visibleOrganizationIds), '?'));
            $rows = DB::fetchAll(
                "SELECT id, legacy_sn, employee_code, full_name, name_ref, email, staff_type, salary_type, salary_rate, employment_status, department_name, join_date, exit_date, legacy_job_details FROM sbaio_staff WHERE organization_id IN ({$placeholders}) ORDER BY id DESC LIMIT 25",
                $visibleOrganizationIds
            );
        }
        $view->render('Staff::index.php', [
            'pageTitle' => t('sbaio.staff.title'),
            'moduleTitle' => t('sbaio.staff.title'),
            'moduleDescription' => t('sbaio.staff.description'),
            'rows' => $rows,
            'columns' => ['Code', 'Name', 'Email', 'Type', 'Salary Type', 'Rate', 'Employment', 'Department'],
            'organizations' => self::visibleOrganizations(),
            'message' => (string)($_GET['ok'] ?? ''),
            'error' => (string)($_GET['err'] ?? ''),
        ]);
    }

    public static function create(): void
    {
        Auth::requireCsrf((string)($_POST['csrf'] ?? ''));

        $fullName = trim((string)($_POST['full_name'] ?? ''));
        if ($fullName === '') {
            self::redirect('err', t('sbaio.staff.full_name_required'));
        }

        $organizationId = self::validatedOrganizationId((int)($_POST['organization_id'] ?? 0));
        $stampOrganization = \Apps\Hr\Services\StaffingAvailabilityReadService::staffOrganizationColumnAvailable();
        $values = [
                self::nullIfBlank((string)($_POST['legacy_sn'] ?? '')),
                self::nullIfBlank((string)($_POST['employee_code'] ?? '')),
                $fullName,
                self::nullIfBlank((string)($_POST['name_ref'] ?? '')),
                self::nullIfBlank((string)($_POST['email'] ?? '')),
                self::nullIfBlank((string)($_POST['role_label'] ?? '')),
                self::nullIfBlank((string)($_POST['staff_type'] ?? '')),
                self::nullIfBlank((string)($_POST['salary_type'] ?? '')),
                self::decimalOrNull((string)($_POST['salary_rate'] ?? '')),
                self::nullIfBlank((string)($_POST['helper_classification'] ?? '')),
                self::nullIfBlank((string)($_POST['nationality'] ?? '')),
                self::nullIfBlank((string)($_POST['gender'] ?? '')),
                self::nullIfBlank((string)($_POST['date_of_birth'] ?? '')),
                self::nullIfBlank((string)($_POST['employment_status'] ?? '')) ?? 'active',
                self::nullIfBlank((string)($_POST['department_name'] ?? '')),
                self::nullIfBlank((string)($_POST['branch_name'] ?? '')),
                self::nullIfBlank((string)($_POST['hire_date'] ?? '')),
                self::nullIfBlank((string)($_POST['join_date'] ?? '')),
                self::nullIfBlank((string)($_POST['exit_date'] ?? '')),
                self::nullIfBlank((string)($_POST['legacy_job_details'] ?? '')),
                self::nullIfBlank((string)($_POST['residence_card_front'] ?? '')),
                self::nullIfBlank((string)($_POST['residence_card_back'] ?? '')),
                'active',
        ];
        if ($stampOrganization) {
            DB::query(
                'INSERT INTO sbaio_staff (
                    organization_id, legacy_sn, employee_code, full_name, name_ref, email, role_label, staff_type, salary_type, salary_rate,
                    helper_classification, nationality, gender, date_of_birth, employment_status, department_name, branch_name,
                    hire_date, join_date, exit_date, legacy_job_details, residence_card_front, residence_card_back, status
                 ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                array_merge([$organizationId], $values)
            );
        } else {
            DB::query(
                'INSERT INTO sbaio_staff (
                    legacy_sn, employee_code, full_name, name_ref, email, role_label, staff_type, salary_type, salary_rate,
                    helper_classification, nationality, gender, date_of_birth, employment_status, department_name, branch_name,
                    hire_date, join_date, exit_date, legacy_job_details, residence_card_front, residence_card_back, status
                 ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                $values
            );
        }

        self::redirect('ok', t('sbaio.staff.created'));
    }

    private static function validatedOrganizationId(int $organizationId): ?int
    {
        if ($organizationId <= 0) {
            return null;
        }
        $visibleOrganizationIds = self::visibleOrganizationIds();
        if ($visibleOrganizationIds !== null && !in_array($organizationId, $visibleOrganizationIds, true)) {
            return null;
        }
        try {
            $row = DB::fetchOne('SELECT id FROM org_companies WHERE id = ? LIMIT 1', [$organizationId]);
        } catch (\Throwable) {
            return null;
        }
        return is_array($row) ? $organizationId : null;
    }

    private static function decimalOrNull(string $value): ?float
    {
        $value = trim($value);
        if ($value === '' || !is_numeric($value)) {
            return null;
        }
        return (float)$value;
    }

    private static function nullIfBlank(string $value): ?string
    {
        $value = trim($value);
        return $value === '' ? null : $value;
    }

    private static function redirect(string $key, string $message): void
    {
        header('Location: /apps/hr/staff?' . $key . '=' . rawurlencode($message));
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
