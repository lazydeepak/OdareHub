<?php

declare(strict_types=1);

use App\Core\Auth;

/**
 * Catalog screen admission (Pass 231). Platform admins and admin-like
 * roles pass (parity with Auth::requireAppAccess); otherwise the user
 * needs the Catalog app assignment or an explicit catalog.view/access
 * ACL permission. TV/display accounts are jailed out.
 */
if (!function_exists('catalog_require_access')) {
    function catalog_require_access(): void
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
        if (\App\Core\AclPolicy::canAny(['catalog.view', 'catalog.access'], $user)) {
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
        if (in_array('catalog', $assigned, true)) {
            return;
        }
        http_response_code(403);
        echo 'Access denied.';
        exit;
    }
}
