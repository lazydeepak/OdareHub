<?php

declare(strict_types=1);

namespace Plugins\MaterialManagement\Services;

use App\Core\AclPolicy;
use App\Core\Auth;

/**
 * Responsibility: Actor/context resolution for MaterialManagement
 * callers — current user, resolved assignment context, and ACL
 * checks shared by the module's controllers and services.
 * Layer: Plugins\MaterialManagement\Services
 * Dependencies: App\Core\Auth, App\Core\AclPolicy, platform
 * user-context contract.
 * Authorization: resolution only — denials fail closed (empty
 * context / false) and callers must not widen them; no writes here.
 * Tables: none (identity/context reads via platform contracts).
 */
final class MaterialAccessService
{
    /**
     * @return array<string,mixed>|null
     */
    public static function user(): ?array
    {
        return Auth::user();
    }

    /**
     * @return array<string,mixed>
     */
    public static function context(): array
    {
        $user = self::user();
        if (!$user) {
            return [];
        }

        return platform_user_context_contract()->resolveUserContext($user);
    }

    /**
     * Whether the current user may manage material masters/planning/stock.
     *
     * Any materials manage/stock-adjust ACL grant admits; otherwise only
     * platform_admin, or app_admin assigned to manufacturing, via the
     * resolved context (user-row authority_role is the fallback). No user
     * means false.
     */
    public static function canManage(): bool
    {
        $user = self::user();
        if (!$user) {
            return false;
        }

        if (AclPolicy::canAny([
            'materials.admin',
            'materials.master.manage',
            'materials.planning.manage',
            'materials.orders.manage',
            'materials.stock.adjust',
            'materials.capacity.manage',
            'materials.cost.manage',
        ], $user)) {
            return true;
        }

        $ctx = self::context();
        $authorityRole = strtolower(trim((string)($ctx['authority_role'] ?? $user['authority_role'] ?? '')));
        $assignedApps = array_map('strval', (array)($ctx['assigned_apps'] ?? []));
        if ($authorityRole === 'platform_admin') {
            return true;
        }

        return $authorityRole === 'app_admin' && in_array('manufacturing', $assignedApps, true);
    }

    /** Manage capability, or the narrower materials.stock.view grant; anonymous is false. */
    public static function canViewStock(): bool
    {
        $user = self::user();
        return self::canManage() || ($user !== null && AclPolicy::can('materials.stock.view', $user));
    }

    /** Manage capability, or the narrower materials.coverage.view grant; anonymous is false. */
    public static function canViewCoverage(): bool
    {
        $user = self::user();
        return self::canManage() || ($user !== null && AclPolicy::can('materials.coverage.view', $user));
    }

    /** Any material surface access: manage, stock view, or coverage view. */
    public static function canAccessAny(): bool
    {
        return self::canManage() || self::canViewStock() || self::canViewCoverage();
    }

    /**
     * Section capability map (fail-closed for unknown sections).
     *
     * Dashboard needs any access; master/mapping/planning/orders/capacity/
     * cost/receipt are manage-only; stock and coverage have their own view
     * grants. Receipt is intentionally manage-only, not stock-view.
     */
    public static function canViewSection(string $section): bool
    {
        return match ($section) {
            'dashboard' => self::canAccessAny(),
            'master', 'mapping', 'planning', 'orders', 'capacity', 'cost', 'receipt' => self::canManage(),
            'stock' => self::canViewStock(),
            'coverage' => self::canViewCoverage(),
            default => false,
        };
    }

    /**
     * @return array<int,array<string,string>>
     */
    public static function navigation(): array
    {
        $items = [
            ['key' => 'dashboard', 'label' => 'Materials Workspace', 'url' => '/apps/manufacturing/materials'],
            ['key' => 'master', 'label' => 'Material Master', 'url' => '/apps/manufacturing/materials/master'],
            ['key' => 'stock', 'label' => 'Material Stock', 'url' => '/apps/manufacturing/materials/stock'],
            ['key' => 'coverage', 'label' => 'Coverage', 'url' => '/apps/manufacturing/materials/coverage'],
            ['key' => 'planning', 'label' => 'Planning', 'url' => '/apps/manufacturing/materials/planning'],
            ['key' => 'mapping', 'label' => 'Part Mapping', 'url' => '/apps/manufacturing/materials/mapping'],
            ['key' => 'capacity', 'label' => 'Storage Capacity', 'url' => '/apps/manufacturing/materials/capacity'],
            ['key' => 'cost', 'label' => 'Material Cost', 'url' => '/apps/manufacturing/materials/cost'],
            ['key' => 'receipt', 'label' => 'Material Receipt', 'url' => '/apps/manufacturing/materials/receipt'],
            ['key' => 'orders', 'label' => 'Material Orders', 'url' => '/apps/manufacturing/materials/orders'],
        ];

        return array_values(array_filter($items, static fn (array $item): bool => self::canViewSection((string)$item['key'])));
    }

    /**
     * Controller gate: remember intended URL and redirect anonymous users
     * to /login; authenticated-but-unauthorized users get 403. Exits.
     */
    public static function requireAnyAccess(?string $intendedUrl = null): void
    {
        Auth::bootSession();
        if (!Auth::isLoggedIn()) {
            Auth::rememberIntendedUrl($intendedUrl);
            header('Location: /login');
            exit;
        }

        if (!self::canAccessAny()) {
            http_response_code(403);
            echo 'Access denied.';
            exit;
        }
    }

    /**
     * requireAnyAccess() plus the section capability; exits 403 when the
     * section is denied (unknown sections deny via canViewSection()).
     */
    public static function requireSection(string $section, ?string $intendedUrl = null): void
    {
        self::requireAnyAccess($intendedUrl);
        if (!self::canViewSection($section)) {
            http_response_code(403);
            echo 'Access denied.';
            exit;
        }
    }
}
