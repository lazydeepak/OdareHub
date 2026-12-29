<?php

declare(strict_types=1);

use App\Core\Auth;

/**
 * Catalog screen admission (Pass 231). Platform admins and admin-like
 * roles pass (parity with Auth::requireAppAccess); otherwise the user
 * needs the Catalog app assignment or an explicit catalog.view/access
 * ACL permission. Levels: view (screens/reports), manage (mutations),
 * export (CSV/report export; requires export/manage permission even
 * for catalog-assigned users). TV/display accounts are jailed out.
 */
if (!function_exists('catalog_user_has_access')) {
    /**
     * Bool form of the catalog admission policy (Slice B): single policy
     * source shared by catalog_require_access() below and authorized
     * consumers (Shell report builder merged products provider).
     * Fail-closed: ACL/assignment resolution errors deny.
     */
    function catalog_user_has_access(?array $user, string $level = 'view', string $module = 'products'): bool
    {
        if ($user === null) {
            return false;
        }
        $authorityRole = strtolower(trim((string)($user['authority_role'] ?? '')));
        if ($authorityRole === 'tv_display') {
            return false;
        }
        if ($authorityRole === 'platform_admin') {
            return true;
        }
        $roleSlug = str_replace([' ', '_', '-'], '', strtolower(trim((string)($user['role'] ?? ''))));
        if (in_array($roleSlug, ['admin', 'itadmin', 'itadministrator', 'sysadmin', 'systemadmin', 'systemadministrator'], true)) {
            return true;
        }
        $module = strtolower(trim($module));
        $permissionKeys = match ($level) {
            'manage' => array_filter([$module !== '' ? 'catalog.' . $module . '.manage' : null, 'catalog.manage']),
            'export' => array_filter([$module !== '' ? 'catalog.' . $module . '.export' : null, 'catalog.manage', 'catalog.export']),
            default => array_filter([$module !== '' ? 'catalog.' . $module . '.view' : null, 'catalog.view', 'catalog.access']),
        };
        if ($permissionKeys !== []) {
            try {
                if (\App\Core\AclPolicy::canAny(array_values($permissionKeys), $user)) {
                    return true;
                }
            } catch (\Throwable) {
                // Fail closed: continue to assignment check, then deny.
            }
        }
        $assigned = [];
        if (class_exists('\\Plugins\\Base\\Services\\UserDashboardAssignmentService')) {
            try {
                $ctx = \Plugins\Base\Services\UserDashboardAssignmentService::resolveUserContext($user);
                $assigned = array_values((array)($ctx['assigned_apps'] ?? $ctx['active_assigned_apps'] ?? []));
            } catch (\Throwable) {
                $assigned = [];
            }
        }
        if (function_exists('platform_user_context_contract')) {
            try {
                $ctx = platform_user_context_contract()->resolveUserContext($user);
                $assigned = array_merge($assigned, array_values((array)($ctx['active_assigned_apps'] ?? [])));
            } catch (\Throwable) {
                // Fail closed: keep whatever assignment evidence was already resolved.
            }
        }
        $assigned = array_map(static fn ($app): string => strtolower(trim((string)$app)), $assigned);
        return in_array('catalog', $assigned, true) && $level !== 'export';
    }
}

if (!function_exists('catalog_require_access')) {
    function catalog_require_access(string $level = 'view', string $module = 'products'): void
    {
        Auth::bootSession();
        $user = Auth::user();
        if ($user === null) {
            header('Location: /login');
            exit;
        }
        $userArr = is_array($user) ? $user : (array)$user;
        if (catalog_user_has_access($userArr, $level, $module)) {
            return;
        }
        http_response_code(403);
        echo 'Access denied.';
        exit;
    }
}
