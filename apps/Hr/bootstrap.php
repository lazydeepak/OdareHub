<?php

declare(strict_types=1);

use App\Core\Auth;

/**
 * HR screen admission (Passes 229-230).
 *
 * Levels:
 * - view:   module index/report screens (read-only).
 * - manage: module mutations (create staff, save attendance, leave
 *           create/holiday, schedule templates/assignments).
 * - export: report export screens and CSV downloads (includes staff
 *           salary fields; deliberately stricter than view).
 *
 * Grants, in order:
 * - Unauthenticated users redirect to login; TV/display accounts are
 *   jailed out (parity with Auth::requireAppAccess).
 * - Platform admins and admin-like roles pass (parity with
 *   Auth::requireAppAccess).
 * - Explicit ACL permissions: hr.{module}.view / hr.view / hr.access
 *   for view; hr.{module}.manage / hr.manage for manage;
 *   hr.{module}.export / hr.manage for export.
 * - HR app assignment: view + manage (app-grant parity); export still
 *   requires an export/manage permission above.
 * - Legacy SBAIO assignment (transition only): view level ONLY.
 *   Before the migration these SBAIO-assigned users held SBAIO app
 *   access but the personnel screens were fail-closed by the SBAIO
 *   registry, so view-only legacy access cannot exceed their prior
 *   authorization, while mutations and exports stay closed until an
 *   HR assignment or explicit permission is granted.
 */
if (!function_exists('hr_require_access')) {
    function hr_require_access(string $level = 'view', string $module = ''): void
    {
        Auth::bootSession();
        $user = Auth::user();
        if ($user === null) {
            header('Location: /login');
            exit;
        }
        $authorityRole = strtolower(trim((string)($user['authority_role'] ?? '')));
        if ($authorityRole === 'tv_display') {
            http_response_code(403);
            echo 'Access denied.';
            exit;
        }
        if ($authorityRole === 'platform_admin') {
            return;
        }
        $roleSlug = strtolower(trim((string)($user['role'] ?? '')));
        $roleSlug = str_replace([' ', '_', '-'], '', $roleSlug);
        if (in_array($roleSlug, ['admin', 'itadmin', 'itadministrator', 'sysadmin', 'systemadmin', 'systemadministrator'], true)) {
            return;
        }

        $module = strtolower(trim($module));
        $permissionKeys = match ($level) {
            'manage' => array_filter([$module !== '' ? 'hr.' . $module . '.manage' : null, 'hr.manage']),
            'export' => array_filter([$module !== '' ? 'hr.' . $module . '.export' : null, 'hr.manage', 'hr.export']),
            default => array_filter([$module !== '' ? 'hr.' . $module . '.view' : null, 'hr.view', 'hr.access']),
        };
        if ($permissionKeys !== [] && \App\Core\AclPolicy::canAny(array_values($permissionKeys), $user)) {
            return;
        }

        $assigned = [];
        if (class_exists('\\Plugins\\Base\\Services\\UserDashboardAssignmentService')) {
            $ctx = \Plugins\Base\Services\UserDashboardAssignmentService::resolveUserContext($user);
            $assigned = array_values((array)($ctx['assigned_apps'] ?? $ctx['active_assigned_apps'] ?? []));
        }
        if (function_exists('platform_user_context_contract')) {
            $ctx = platform_user_context_contract()->resolveUserContext($user);
            $assigned = array_merge($assigned, array_values((array)($ctx['active_assigned_apps'] ?? [])));
        }
        $assigned = array_map(static fn ($app): string => strtolower(trim((string)$app)), $assigned);

        if (in_array('hr', $assigned, true) && $level !== 'export') {
            return;
        }
        if ($level === 'view' && in_array('sbaio', $assigned, true)) {
            return;
        }
        http_response_code(403);
        echo 'Access denied.';
        exit;
    }
}
