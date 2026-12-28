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
if (!function_exists('catalog_require_access')) {
    function catalog_require_access(string $level = 'view', string $module = 'products'): void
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
        $roleSlug = str_replace([' ', '_', '-'], '', strtolower(trim((string)($user['role'] ?? ''))));
        if (in_array($roleSlug, ['admin', 'itadmin', 'itadministrator', 'sysadmin', 'systemadmin', 'systemadministrator'], true)) {
            return;
        }
        $module = strtolower(trim($module));
        $permissionKeys = match ($level) {
            'manage' => array_filter([$module !== '' ? 'catalog.' . $module . '.manage' : null, 'catalog.manage']),
            'export' => array_filter([$module !== '' ? 'catalog.' . $module . '.export' : null, 'catalog.manage', 'catalog.export']),
            default => array_filter([$module !== '' ? 'catalog.' . $module . '.view' : null, 'catalog.view', 'catalog.access']),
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
        if (in_array('catalog', $assigned, true) && $level !== 'export') {
            return;
        }
        http_response_code(403);
        echo 'Access denied.';
        exit;
    }
}
