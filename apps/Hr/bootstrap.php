<?php

declare(strict_types=1);

use App\Core\Auth;

/**
 * HR screen admission (Pass 229). Platform admins pass; otherwise the
 * user must hold the HR app assignment — or, during the ownership
 * transition, the legacy SBAIO assignment (existing SBAIO users keep
 * access to the screens that used to live under SBAIO). This helper
 * never grants by role alone beyond the same platform-admin rule
 * Auth::requireAppAccess applies, and TV/display accounts are jailed
 * out of app routes exactly as there.
 */
if (!function_exists('hr_require_access')) {
    function hr_require_access(): void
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
        if (in_array('hr', $assigned, true) || in_array('sbaio', $assigned, true)) {
            return;
        }
        http_response_code(403);
        echo 'Access denied.';
        exit;
    }
}
