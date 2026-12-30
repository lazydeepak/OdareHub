<?php

declare(strict_types=1);

namespace Plugins\Base\Services;

use App\Core\DB;
use App\Services\InviteLifecycleService;

/**
 * User lifecycle writes for dashboard assignments (extracted
 * Pass 270 from UserDashboardAssignmentService; behavior verbatim).
 * Owns lifecycle listing, user creation/basic updates/status
 * changes and full assignment saves (scope-row persistence,
 * provisioning-role resolution, platform-admin demotion and
 * last-active-admin guards). Defaults/normalization are consumed
 * from UserAccessDefaultsService, audit token filtering from
 * UserPermissionAuditService, and experience-block resolution from
 * the assignment service's public catalog APIs. The assignment
 * service keeps same-signature delegates. EXPERIENCE_LAYOUT_NONE
 * is mirrored here (same value as the facade copy).
 */
final class UserLifecycleWriteService
{
    private const EXPERIENCE_LAYOUT_NONE = '__none';

    public static function listLifecycleUsers(array $filters = []): array
    {
        UserDashboardAssignmentService::ensureSchema();

        $where = [];
        $params = [];

        $search = trim((string)($filters['search'] ?? ''));
        if ($search !== '') {
            $where[] = "(LOWER(u.email) LIKE ? OR LOWER(COALESCE(u.display_name, '')) LIKE ? OR LOWER(COALESCE(u.username, '')) LIKE ?)";
            $needle = '%' . strtolower($search) . '%';
            $params[] = $needle;
            $params[] = $needle;
            $params[] = $needle;
        }

        $accountClassFilter = strtolower(trim((string)($filters['account_class'] ?? '')));
        if ($accountClassFilter !== '') {
            $where[] = 'LOWER(COALESCE(NULLIF(TRIM(a.account_class), ""), "")) = ?';
            $params[] = $accountClassFilter;
        }

        $assignedAppFilter = strtolower(trim((string)($filters['assigned_app'] ?? '')));
        if ($assignedAppFilter !== '') {
            $where[] = 'LOWER(COALESCE(a.assigned_apps, "")) LIKE ?';
            $params[] = '%' . $assignedAppFilter . '%';
        }

        $rolePackFilter = strtolower(trim((string)($filters['role_pack'] ?? '')));
        if ($rolePackFilter !== '') {
            $where[] = '(LOWER(COALESCE(a.selected_role_packs, "")) LIKE ? OR LOWER(COALESCE(a.access_profiles, "")) LIKE ?)';
            $params[] = '%' . $rolePackFilter . '%';
            $params[] = '%' . $rolePackFilter . '%';
        }

        $status = self::normalizeAccountStatus((string)($filters['status'] ?? ''));
        if ($status !== '' && $status !== 'all') {
            $where[] = "LOWER(COALESCE(NULLIF(TRIM(u.account_status), ''), 'active')) = ?";
            $params[] = $status;
        }

        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        $rows = DB::fetchAll(
            "SELECT u.id,
                    u.email,
                    COALESCE(u.display_name, '') AS display_name,
                    COALESCE(u.username, '') AS username,
                    COALESCE(u.department, '') AS department,
                    u.role,
                    u.role AS operational_role,
                    COALESCE(NULLIF(TRIM(u.authority_role), ''), '') AS authority_role,
                    COALESCE(NULLIF(TRIM(u.role_tier), ''), '') AS role_tier,
                    COALESCE(NULLIF(TRIM(u.account_status), ''), 'active') AS account_status,
                    COALESCE(NULLIF(TRIM(u.verification_status), ''), 'ready') AS verification_status,
                    COALESCE(NULLIF(TRIM(u.security_status), ''), 'standard') AS security_status,
                    COALESCE(a.dashboard_type, '') AS dashboard_type,
                    COALESCE(a.default_app, '') AS default_app,
                    u.created_at
             FROM users u
             LEFT JOIN user_dashboard_assignments a ON a.user_id = u.id
             {$whereSql}
             ORDER BY u.email ASC",
            $params
        );

        foreach ($rows as &$row) {
            $row['authority_role'] = UserAccessDefaultsService::normalizeAccountType(
                (string)($row['authority_role'] ?? ''),
                (string)($row['role'] ?? ''),
                (string)($row['role_tier'] ?? ''),
                (string)($row['default_app'] ?? '')
            );
            $row['operational_role'] = UserAccessDefaultsService::normalizeOperationalRole((string)($row['operational_role'] ?? ($row['role'] ?? '')));
            $row['verification_status'] = self::normalizeVerificationStatus((string)($row['verification_status'] ?? 'ready'));
            $row['security_status'] = self::normalizeSecurityStatus((string)($row['security_status'] ?? 'standard'));
        }
        unset($row);

        return $rows;
    }

    public static function createUserFromInput(array $input, ?array $actor): array
    {
        UserDashboardAssignmentService::ensureSchema();

        $email = strtolower(trim((string)($input['email'] ?? '')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('Invalid email address.');
        }

        $exists = DB::fetchOne('SELECT id FROM users WHERE email=? LIMIT 1', [$email]);
        if ($exists) {
            throw new \RuntimeException('Email already exists.');
        }

        $authorityRole = UserAccessDefaultsService::normalizeAccountType(
            (string)($input['authority_role'] ?? ''),
            (string)($input['operational_role'] ?? ($input['role'] ?? '')),
            (string)($input['role_tier'] ?? ''),
            (string)($input['default_app'] ?? '')
        );
        $role = self::resolveProvisioningRole($input, $authorityRole);
        $accountClass = UserAccessDefaultsService::normalizeAccountClass((string)($input['account_class'] ?? ''), $authorityRole, $role);
        $authorityRole = UserAccessDefaultsService::accountTypeForAccountClass($accountClass, $authorityRole);
        $roleTier = UserAccessDefaultsService::legacyTierForAccountType($authorityRole);
        $status = self::normalizeAccountStatus((string)($input['account_status'] ?? 'active'));
        if ($status === '') {
            $status = 'active';
        }

        $displayName = self::sanitizeOptionalText((string)($input['display_name'] ?? ''), 190);
        $username = self::sanitizeOptionalText((string)($input['username'] ?? ''), 120);
        $department = self::sanitizeOptionalText((string)($input['department'] ?? ''), 120);
        $actorId = (int)($actor['id'] ?? 0);
        $actorId = (int)($actor['id'] ?? 0);
        $actorId = (int)($actor['id'] ?? 0);
        $actorLabel = self::actorLabel($actor);

        $sendSetupLink = !empty($input['send_setup_link']);
        $requirePasswordSetup = $sendSetupLink || !empty($input['require_password_setup']);
        $temporaryPassword = self::generateTemporaryPassword();
        $passwordHash = password_hash($temporaryPassword, PASSWORD_DEFAULT);
        $verificationStatus = $sendSetupLink ? 'invite_pending' : ($requirePasswordSetup ? 'setup_pending' : 'ready');
        $securityStatus = $requirePasswordSetup ? 'password_setup_pending' : 'standard';
        if ($requirePasswordSetup && $status !== 'disabled') {
            $status = 'pending';
        }

        DB::query(
            'INSERT INTO users (email, display_name, username, department, password_hash, role, role_tier, authority_role, account_status, verification_status, security_status, twofa_enabled, twofa_secret) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, NULL)',
            [
                $email,
                UserAccessDefaultsService::nullIfEmpty($displayName),
                UserAccessDefaultsService::nullIfEmpty($username),
                UserAccessDefaultsService::nullIfEmpty($department),
                $passwordHash,
                $role,
                $roleTier,
                $authorityRole,
                $status,
                $verificationStatus,
                $securityStatus,
            ]
        );

        $created = DB::fetchOne('SELECT id FROM users WHERE email=? LIMIT 1', [$email]);
        $userId = (int)($created['id'] ?? 0);
        if ($userId <= 0) {
            throw new \RuntimeException('User creation failed.');
        }

        $savePayload = $input;
        $savePayload['user_id'] = $userId;
        $savePayload['account_class'] = $accountClass;
        $savePayload['authority_role'] = $authorityRole;
        if (trim((string)($savePayload['operational_role'] ?? '')) === '') {
            $savePayload['operational_role'] = $role;
        }
        self::saveFromInput($savePayload, $actor);

        $setupLink = '';
        $inviteSent = false;
        $inviteError = '';
        if ($sendSetupLink) {
            try {
                $inviteService = new InviteLifecycleService();
                $invite = $inviteService->issueSetupLinkForUser($userId, true);
                $setupLink = (string)($invite['setup_url'] ?? '');
                $inviteSent = true;
            } catch (\Throwable $e) {
                $inviteError = $e->getMessage();
            }
        }

        return [
            'id' => $userId,
            'email' => $email,
            'status' => $status,
            'verification_status' => $verificationStatus,
            'security_status' => $securityStatus,
            'setup_link' => $setupLink,
            'invite_sent' => $inviteSent,
            'invite_error' => $inviteError,
        ];
    }

    public static function updateBasicUserFromInput(array $input, ?array $actor): void
    {
        UserDashboardAssignmentService::ensureSchema();

        $userId = (int)($input['user_id'] ?? 0);
        if ($userId <= 0) {
            throw new \InvalidArgumentException('Invalid user id.');
        }

        $current = DB::fetchOne('SELECT id, email, role, authority_role, account_status FROM users WHERE id=? LIMIT 1', [$userId]);
        if (!$current) {
            throw new \RuntimeException('User not found.');
        }

        $email = strtolower(trim((string)($input['email'] ?? '')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('Invalid email address.');
        }

        $dup = DB::fetchOne('SELECT id FROM users WHERE email=? AND id<>? LIMIT 1', [$email, $userId]);
        if ($dup) {
            throw new \RuntimeException('Email already exists.');
        }

        $status = self::normalizeAccountStatus((string)($input['account_status'] ?? 'active'));
        if ($status === '') {
            $status = 'active';
        }

        $actorId = (int)($actor['id'] ?? 0);
        if ($actorId > 0 && $actorId === $userId && $status !== 'active') {
            throw new \RuntimeException('Cannot deactivate your own account.');
        }

        self::assertLastPlatformAdminActiveGuard($userId, (string)($current['authority_role'] ?? ''), $status);

        $displayName = self::sanitizeOptionalText((string)($input['display_name'] ?? ''), 190);
        $username = self::sanitizeOptionalText((string)($input['username'] ?? ''), 120);
        $department = self::sanitizeOptionalText((string)($input['department'] ?? ''), 120);

        DB::query(
            'UPDATE users SET email=?, display_name=?, username=?, department=?, account_status=? WHERE id=? LIMIT 1',
            [
                $email,
                UserAccessDefaultsService::nullIfEmpty($displayName),
                UserAccessDefaultsService::nullIfEmpty($username),
                UserAccessDefaultsService::nullIfEmpty($department),
                $status,
                $userId,
            ]
        );
    }

    public static function setUserStatusFromInput(array $input, ?array $actor): string
    {
        UserDashboardAssignmentService::ensureSchema();

        $userId = (int)($input['user_id'] ?? 0);
        if ($userId <= 0) {
            throw new \InvalidArgumentException('Invalid user id.');
        }

        $nextStatus = self::normalizeAccountStatus((string)($input['account_status'] ?? ''));
        if (!in_array($nextStatus, ['active', 'disabled', 'pending'], true)) {
            throw new \InvalidArgumentException('Invalid account status.');
        }

        $current = DB::fetchOne('SELECT id, role, authority_role FROM users WHERE id=? LIMIT 1', [$userId]);
        if (!$current) {
            throw new \RuntimeException('User not found.');
        }

        $actorId = (int)($actor['id'] ?? 0);
        if ($actorId > 0 && $actorId === $userId && $nextStatus !== 'active') {
            throw new \RuntimeException('Cannot deactivate your own account.');
        }

        self::assertLastPlatformAdminActiveGuard($userId, (string)($current['authority_role'] ?? ''), $nextStatus);

        DB::query('UPDATE users SET account_status=? WHERE id=? LIMIT 1', [$nextStatus, $userId]);
        return $nextStatus;
    }

    public static function saveFromInput(array $input, ?array $actor): void
    {
        UserDashboardAssignmentService::ensureSchema();

        $userId = (int)($input['user_id'] ?? 0);
        if ($userId <= 0) {
            throw new \InvalidArgumentException('Invalid user id.');
        }

        $user = DB::fetchOne('SELECT id, role, authority_role FROM users WHERE id=? LIMIT 1', [$userId]);
        if (!$user) {
            throw new \RuntimeException('User not found.');
        }

        $actorId = (int)($actor['id'] ?? 0);
        $actorLabel = self::actorLabel($actor);
        $workspaceProfileProvided = array_key_exists('workspace_profile_key', $input);
        $workspaceProfileKey = strtolower(trim((string)($input['workspace_profile_key'] ?? '')));
        if ($workspaceProfileProvided && $workspaceProfileKey !== '' && !preg_match('/^[a-z0-9_]+$/', $workspaceProfileKey)) {
            throw new \InvalidArgumentException('Invalid workspace profile key format.');
        }
        if ($workspaceProfileProvided && $workspaceProfileKey !== '') {
            $profileRow = DB::fetchOne(
                "SELECT profile_key FROM workspace_profiles WHERE profile_key = ? AND is_active = 1 LIMIT 1",
                [$workspaceProfileKey]
            );
            if (!is_array($profileRow) || $profileRow === []) {
                throw new \InvalidArgumentException('Workspace profile not found or is inactive.');
            }
        }

        $accountTypeRaw = UserAccessDefaultsService::normalizeAccountType(
            (string)($input['authority_role'] ?? ''),
            (string)($input['operational_role'] ?? ($input['legacy_role'] ?? (string)($user['role'] ?? ''))),
            (string)($input['role_tier'] ?? ''),
            (string)($input['default_app'] ?? '')
        );

        // FIX: Make authority_role (from top Primary Access select) authoritative
        // Auto-sync account_class to match when authority_role is explicitly provided
        $accountTypeExplicit = (string)($input['authority_role'] ?? '');
        $accountTypeWasExplicit = $accountTypeExplicit !== '' && in_array($accountTypeExplicit, UserAccessDefaultsService::VALID_ACCOUNT_TYPES, true);
        $provisioningRole = self::resolveProvisioningRole($input, $accountTypeRaw, (string)($user['role'] ?? ''));

        if ($accountTypeWasExplicit) {
            // User explicitly chose via top Primary Access select - make it authoritative
            $authorityRole = $accountTypeRaw;
            // Auto-sync account_class to match the authority_role
            $accountClass = UserAccessDefaultsService::accountClassForAccountType($authorityRole);
        } else {
            // authority_role was not explicitly provided - derive from account_class or role (legacy path)
            $accountClass = UserAccessDefaultsService::normalizeAccountClass((string)($input['account_class'] ?? ''), $accountTypeRaw, $provisioningRole);
            $authorityRole = UserAccessDefaultsService::accountTypeForAccountClass($accountClass, $accountTypeRaw);
        }

        $assignableRole = self::resolveProvisioningRole($input, $authorityRole, (string)($user['role'] ?? ''));
        $targetRoleSlug = UserAccessDefaultsService::roleSlug($assignableRole);

        $defaults = UserAccessDefaultsService::suggestedDefaultsForRole($assignableRole, $authorityRole);
        $canonical = UserAccessDefaultsService::canonicalMappingForProfileAccount($assignableRole, $authorityRole);
        $accountClassDefaults = UserAccessDefaultsService::composeAccountClassDefaults($accountClass);

        $dashboardMode = UserAccessDefaultsService::normalizeMode((string)($input['dashboard_mode'] ?? 'auto'));
        $defaultAppMode = UserAccessDefaultsService::normalizeMode((string)($input['default_app_mode'] ?? 'auto'));
        $landingMode = UserAccessDefaultsService::normalizeMode((string)($input['landing_mode'] ?? 'auto'));
        $accessProfilesMode = UserAccessDefaultsService::normalizeMode((string)($input['access_profiles_mode'] ?? 'auto'));
        $moduleVisibilityMode = UserAccessDefaultsService::normalizeMode((string)($input['module_visibility_mode'] ?? 'auto'));

        $requestedDashboard = strtolower(trim((string)($input['dashboard_type'] ?? '')));
        if ($dashboardMode === 'auto' && $canonical !== null) {
            $requestedDashboard = strtolower(trim((string)($canonical['dashboard_type'] ?? '')));
        }
        if ($requestedDashboard === '') {
            $requestedDashboard = strtolower(trim((string)($defaults['dashboard_type'] ?? 'my_work')));
        }
        $provisionalDashboardType = UserAccessDefaultsService::normalizeDashboardType($requestedDashboard, $authorityRole, $targetRoleSlug);
        if ($provisionalDashboardType === '') {
            $provisionalDashboardType = UserAccessDefaultsService::normalizeDashboardType((string)($defaults['dashboard_type'] ?? 'my_work'), $authorityRole, $targetRoleSlug);
        }

        $templateSelectionCsv = UserAccessDefaultsService::mergeTokenCsv(
            (string)($input['selected_role_packs'] ?? ''),
            UserAccessDefaultsService::mergeTokenCsv((string)($input['suite_role_templates'] ?? ''), (string)($input['module_permission_templates'] ?? ''))
        );
        $selectedRolePackKeys = UserAccessDefaultsService::resolveRolePackKeys($templateSelectionCsv);
        $profileKeys = [];
        if ($accessProfilesMode === 'auto' && $canonical !== null) {
            $profileKeys = UserAccessDefaultsService::resolveAccessProfileKeys(implode(',', (array)($canonical['recommended_access_profiles'] ?? [])));
        }
        if (!empty($selectedRolePackKeys)) {
            $profileKeys = $selectedRolePackKeys;
        }
        if (empty($profileKeys)) {
            $profileKeys = UserAccessDefaultsService::resolveAccessProfileKeys((string)($input['access_profiles'] ?? ($defaults['access_profiles'] ?? '')));
        }
        $profileKeys = UserAccessDefaultsService::normalizeAccessProfileKeysForContext($profileKeys, $authorityRole, $provisionalDashboardType);
        $profileDefaults = UserAccessDefaultsService::composeAccessProfileDefaults($profileKeys);
        $crossAccess = UserAccessDefaultsService::parseCrossFunctionalAccess((string)($input['cross_functional_access'] ?? ''));
        $crossDefaults = UserAccessDefaultsService::composeCrossFunctionalDefaults($crossAccess);

        $roleTier = UserAccessDefaultsService::legacyTierForAccountType($authorityRole);
        if ($requestedDashboard === '') {
            $requestedDashboard = strtolower(trim((string)($profileDefaults['default_dashboard_type'] ?? ($defaults['dashboard_type'] ?? ''))));
        }
        $dashboardType = $dashboardMode === 'auto'
            ? UserAccessDefaultsService::normalizeDashboardType($requestedDashboard, $authorityRole, $targetRoleSlug)
            : $requestedDashboard;
        if ($dashboardType === '') {
            $dashboardType = UserAccessDefaultsService::normalizeDashboardType((string)($defaults['dashboard_type'] ?? 'my_work'), $authorityRole, $targetRoleSlug);
        }

        $defaultApp = UserAccessDefaultsService::nullIfEmpty((string)($input['default_app'] ?? ''));
        if ($defaultAppMode === 'auto' && $canonical !== null) {
            $defaultApp = UserAccessDefaultsService::nullIfEmpty((string)($canonical['default_app'] ?? ''));
        }
        if ($defaultApp === null) {
            $defaultApp = UserAccessDefaultsService::nullIfEmpty((string)($profileDefaults['default_app'] ?? ($defaults['default_app'] ?? '')));
        }
        // Platform-admin governance can carry cross-app assignments; keep default app stable.
        // Coerce unsupported manual picks back to platform to avoid false save failures.
        if ($authorityRole === 'platform_admin' && $defaultApp !== null) {
            $normalizedDefaultApp = strtolower(trim($defaultApp));
            if (!in_array($normalizedDefaultApp, ['platform', 'erp_core'], true)) {
                $defaultApp = 'platform';
            }
        }

        $defaultLanding = UserAccessDefaultsService::nullIfEmpty((string)($input['default_landing_page'] ?? ''));
        if ($landingMode === 'auto') {
            $defaultLanding = '/';
        }
        if ($defaultLanding === null) {
            $defaultLanding = UserDashboardAssignmentService::routeForDashboardType($dashboardType);
        }

        if (!UserDashboardAssignmentService::isDashboardCompatibleWithAccount($dashboardType, $authorityRole)) {
            throw new \InvalidArgumentException('Invalid combination: selected dashboard is incompatible with account type.');
        }
        if (!UserDashboardAssignmentService::isLandingCompatibleWithDashboard((string)($defaultLanding ?? ''), $dashboardType)) {
            throw new \InvalidArgumentException('Route mismatch: selected landing route is incompatible with dashboard.');
        }
        if (!UserDashboardAssignmentService::isDefaultAppCompatible((string)($defaultApp ?? ''), $authorityRole, $canonical)) {
            $defaultAppLabel = UserAccessDefaultsService::appDisplayLabel((string)($defaultApp ?? ''));
            $authorityLabel = match ($authorityRole) {
                'platform_admin' => 'Platform Admin',
                'app_admin' => 'App Admin',
                default => 'App User',
            };

            $profileLabel = 'default profile model';
            if (!empty($profileKeys)) {
                $registry = UserAccessDefaultsService::accessProfileRegistry();
                $firstProfile = strtolower(trim((string)$profileKeys[0]));
                if ($firstProfile !== '' && isset($registry[$firstProfile])) {
                    $profileLabel = (string)($registry[$firstProfile]['label'] ?? $firstProfile);
                } elseif ($firstProfile !== '') {
                    $profileLabel = $firstProfile;
                }
            }

            $requiredDefault = strtolower(trim((string)($canonical['default_app'] ?? '')));
            if ($requiredDefault !== '') {
                $requiredLabel = UserAccessDefaultsService::appDisplayLabel($requiredDefault);
                throw new \InvalidArgumentException(
                    'Cannot save: profile `' . $profileLabel . '` requires default app `' . $requiredLabel . '`, but current default app is `' . $defaultAppLabel . '` for access authority `' . $authorityLabel . '`.'
                );
            }

            throw new \InvalidArgumentException(
                'Cannot save: default app `' . $defaultAppLabel . '` is incompatible with profile `' . $profileLabel . '` for access authority `' . $authorityLabel . '`.'
            );
        }

        // Merge order (deterministic): account class baseline -> assigned apps -> selected role packs -> cross grants -> manual overrides.
        $assignedAppList = UserAccessDefaultsService::resolveAssignedApps(
            UserAccessDefaultsService::mergeTokenCsv(
                UserAccessDefaultsService::mergeTokenCsv(
                    UserAccessDefaultsService::mergeTokenCsv((string)($accountClassDefaults['assigned_apps'] ?? ''), (string)($profileDefaults['assigned_apps'] ?? '')),
                    (string)($crossDefaults['assigned_apps'] ?? '')
                ),
                (string)($input['assigned_apps'] ?? '')
            ),
            (string)($defaultApp ?? ''),
            (string)($defaults['assigned_apps'] ?? '')
        );
        if ($authorityRole === 'platform_admin') {
            $assignedAppList = UserAccessDefaultsService::resolveAssignedApps(UserAccessDefaultsService::ALL_ENABLED_APPS_TOKEN, (string)($defaultApp ?? ''), '');
        }
        $assignedApps = implode(',', $assignedAppList);
        if ($authorityRole !== 'platform_admin' && empty($assignedAppList)) {
            throw new \InvalidArgumentException('Select at least one assigned app for this user.');
        }
        $assignedAppsDefaults = UserAccessDefaultsService::normalizeAssignedAppDefaultsForContext(
            UserAccessDefaultsService::composeAssignedAppsDefaults($assignedAppList),
            $authorityRole,
            $dashboardType
        );
        $effectiveProfileKeys = UserAccessDefaultsService::normalizeAccessProfileKeysForContext(array_values(array_unique(array_merge($profileKeys, UserAccessDefaultsService::resolveAccessProfileKeys((string)($crossDefaults['access_profiles'] ?? ''))))), $authorityRole, $dashboardType);
        $accessProfiles = implode(',', $effectiveProfileKeys);
        $rawMeDashboardBlocks = (string)($input['me_dashboard_blocks'] ?? '');
        $rawMePluginCards = (string)($input['me_plugin_cards'] ?? '');
        $meDashboardBlocks = self::hasExplicitExperienceLayoutNone($rawMeDashboardBlocks)
            ? self::EXPERIENCE_LAYOUT_NONE
            : UserAccessDefaultsService::nullIfEmpty(implode(',', UserDashboardAssignmentService::normalizeMeDashboardBlocksForAccountType(
                UserDashboardAssignmentService::resolveMeDashboardBlocks($rawMeDashboardBlocks),
                $authorityRole
            )));
        $mePluginCards = self::hasExplicitExperienceLayoutNone($rawMePluginCards)
            ? self::EXPERIENCE_LAYOUT_NONE
            : UserAccessDefaultsService::nullIfEmpty(implode(',', UserDashboardAssignmentService::normalizeMePluginCardsForContext(
                UserDashboardAssignmentService::resolveMePluginCards($rawMePluginCards),
                $authorityRole,
                $dashboardType,
                $assignedAppList
            )));
        $inlineWritePolicy = UserSurfaceOverrideService::inlineWritePolicy();
        $inlineMeDashboardBlocks = ($inlineWritePolicy['me_dashboard_blocks'] ?? true) ? $meDashboardBlocks : null;
        $inlineMePluginCards = ($inlineWritePolicy['me_plugin_cards'] ?? true) ? $mePluginCards : null;
        $basePermissionTokens = UserAccessDefaultsService::normalizePermissionTokensForContext(UserPermissionAuditService::filterGeneratedTokensForAccountType(UserAccessDefaultsService::csvTokens(UserAccessDefaultsService::mergeTokenCsv(
            UserAccessDefaultsService::mergeTokenCsv(UserAccessDefaultsService::mergeTokenCsv((string)($accountClassDefaults['permissions'] ?? ''), (string)($assignedAppsDefaults['permissions'] ?? '')), (string)($profileDefaults['permissions'] ?? '')),
            (string)($crossDefaults['permissions'] ?? '')
        )), 'permission', $authorityRole), $authorityRole, $dashboardType);
        $permissions = implode(',', UserAccessDefaultsService::normalizePermissionTokensForContext(
            UserAccessDefaultsService::csvTokens(UserAccessDefaultsService::mergeTokenCsv(implode(',', $basePermissionTokens), (string)($input['permissions'] ?? ($defaults['permissions'] ?? '')))),
            $authorityRole,
            $dashboardType
        ));

        $baseViewTokens = UserPermissionAuditService::filterGeneratedTokensForAccountType(UserAccessDefaultsService::csvTokens(UserAccessDefaultsService::mergeTokenCsv(
            UserAccessDefaultsService::mergeTokenCsv(UserAccessDefaultsService::mergeTokenCsv((string)($accountClassDefaults['view_access'] ?? ''), (string)($assignedAppsDefaults['view_access'] ?? '')), (string)($profileDefaults['view_access'] ?? '')),
            (string)($crossDefaults['view_access'] ?? '')
        )), 'view', $authorityRole);
        $effectiveViewAccess = UserAccessDefaultsService::nullIfEmpty(implode(',', UserAccessDefaultsService::csvTokens(UserAccessDefaultsService::mergeTokenCsv(implode(',', $baseViewTokens), (string)($input['view_access'] ?? '')))));

        $baseTableTokens = UserPermissionAuditService::filterGeneratedTokensForAccountType(UserAccessDefaultsService::csvTokens(UserAccessDefaultsService::mergeTokenCsv(
            UserAccessDefaultsService::mergeTokenCsv(UserAccessDefaultsService::mergeTokenCsv((string)($accountClassDefaults['table_access'] ?? ''), (string)($assignedAppsDefaults['table_access'] ?? '')), (string)($profileDefaults['table_access'] ?? '')),
            (string)($crossDefaults['table_access'] ?? '')
        )), 'table', $authorityRole);
        $effectiveTableAccess = UserAccessDefaultsService::nullIfEmpty(implode(',', UserAccessDefaultsService::csvTokens(UserAccessDefaultsService::mergeTokenCsv(implode(',', $baseTableTokens), (string)($input['table_access'] ?? '')))));

        $baseChartTokens = UserPermissionAuditService::filterGeneratedTokensForAccountType(UserAccessDefaultsService::csvTokens(UserAccessDefaultsService::mergeTokenCsv(
            UserAccessDefaultsService::mergeTokenCsv(UserAccessDefaultsService::mergeTokenCsv((string)($accountClassDefaults['chart_access'] ?? ''), (string)($assignedAppsDefaults['chart_access'] ?? '')), (string)($profileDefaults['chart_access'] ?? '')),
            (string)($crossDefaults['chart_access'] ?? '')
        )), 'chart', $authorityRole);
        $effectiveChartAccess = UserAccessDefaultsService::nullIfEmpty(implode(',', UserAccessDefaultsService::csvTokens(UserAccessDefaultsService::mergeTokenCsv(implode(',', $baseChartTokens), (string)($input['chart_access'] ?? '')))));

        $baseDutyCodeTokens = UserPermissionAuditService::filterGeneratedTokensForAccountType(UserAccessDefaultsService::csvTokens(UserAccessDefaultsService::mergeTokenCsv(
            UserAccessDefaultsService::mergeTokenCsv(UserAccessDefaultsService::mergeTokenCsv((string)($accountClassDefaults['duty_codes'] ?? ''), (string)($assignedAppsDefaults['duty_codes'] ?? '')), (string)($profileDefaults['duty_codes'] ?? '')),
            (string)($crossDefaults['duty_codes'] ?? '')
        )), 'duty_code', $authorityRole);
        $effectiveDutyCodes = UserAccessDefaultsService::nullIfEmpty(implode(',', UserAccessDefaultsService::csvTokens(UserAccessDefaultsService::mergeTokenCsv(implode(',', $baseDutyCodeTokens), (string)($input['duty_codes'] ?? '')))));

        self::assertPlatformAdminDemotionAllowed((int)$user['id'], (string)($user['authority_role'] ?? ''), $authorityRole, $actorId);
        DB::query('UPDATE users SET role_tier=?, authority_role=?, role=? WHERE id=?', [$roleTier, $authorityRole, $assignableRole, $userId]);

        DB::query(
            "INSERT INTO user_dashboard_assignments (user_id, dashboard_type, authority_role, default_app, default_landing_page, assigned_apps, access_profiles, permissions, view_access, table_access, chart_access, module_visibility, dashboard_mode, default_app_mode, landing_mode, access_profiles_mode, module_visibility_mode, account_class, selected_role_packs, cross_functional_access, me_dashboard_blocks, me_plugin_cards, updated_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                dashboard_type=VALUES(dashboard_type),
                authority_role=VALUES(authority_role),
                default_app=VALUES(default_app),
                default_landing_page=VALUES(default_landing_page),
                assigned_apps=VALUES(assigned_apps),
                access_profiles=VALUES(access_profiles),
                permissions=VALUES(permissions),
                view_access=VALUES(view_access),
                table_access=VALUES(table_access),
                chart_access=VALUES(chart_access),
                module_visibility=VALUES(module_visibility),
                dashboard_mode=VALUES(dashboard_mode),
                default_app_mode=VALUES(default_app_mode),
                landing_mode=VALUES(landing_mode),
                access_profiles_mode=VALUES(access_profiles_mode),
                module_visibility_mode=VALUES(module_visibility_mode),
                account_class=VALUES(account_class),
                selected_role_packs=VALUES(selected_role_packs),
                cross_functional_access=VALUES(cross_functional_access),
                me_dashboard_blocks=VALUES(me_dashboard_blocks),
                me_plugin_cards=VALUES(me_plugin_cards),
                updated_by=VALUES(updated_by),
                updated_at=NOW()",
            [
                $userId,
                $dashboardType,
                $authorityRole,
                $defaultApp,
                $defaultLanding,
                UserAccessDefaultsService::nullIfEmpty($assignedApps),
                UserAccessDefaultsService::nullIfEmpty($accessProfiles),
                UserAccessDefaultsService::nullIfEmpty($permissions),
                $effectiveViewAccess,
                $effectiveTableAccess,
                $effectiveChartAccess,
                null,
                $dashboardMode,
                $defaultAppMode,
                $landingMode,
                $accessProfilesMode,
                $moduleVisibilityMode,
                $accountClass,
                UserAccessDefaultsService::nullIfEmpty(implode(',', $profileKeys)),
                UserAccessDefaultsService::nullIfEmpty(UserAccessDefaultsService::serializeCrossFunctionalAccess($crossAccess)),
                $inlineMeDashboardBlocks,
                $inlineMePluginCards,
                $actorLabel,
            ]
        );

        UserSurfaceOverrideService::saveField($userId, 'me_dashboard_blocks', $meDashboardBlocks);
        UserSurfaceOverrideService::saveField($userId, 'me_plugin_cards', $mePluginCards);

        if (array_key_exists('display_surfaces', $input)) {
            $displaySurfacesValue = UserAccessDefaultsService::nullIfEmpty(implode(',', UserAccessDefaultsService::csvTokens((string)$input['display_surfaces'])));
            if (($inlineWritePolicy['display_surfaces'] ?? true) === true) {
                DB::query(
                    'UPDATE user_dashboard_assignments SET display_surfaces = ?, updated_by = ?, updated_at = NOW() WHERE user_id = ?',
                    [
                        $displaySurfacesValue,
                        $actorLabel,
                        $userId,
                    ]
                );
            }
            UserSurfaceOverrideService::saveField($userId, 'display_surfaces', $displaySurfacesValue);
        }
        if (array_key_exists('operator_views', $input)) {
            $operatorViewsValue = UserPermissionAuditService::normalizeOperatorViewsCsv((string)$input['operator_views']);
            if (($inlineWritePolicy['operator_views'] ?? true) === true) {
                DB::query(
                    'UPDATE user_dashboard_assignments SET operator_views = ?, updated_by = ?, updated_at = NOW() WHERE user_id = ?',
                    [
                        $operatorViewsValue,
                        $actorLabel,
                        $userId,
                    ]
                );
            }
            UserSurfaceOverrideService::saveField($userId, 'operator_views', $operatorViewsValue);
        }

        if ($workspaceProfileProvided) {
            DB::query(
                'UPDATE user_dashboard_assignments
                    SET workspace_profile_key = ?,
                        updated_by = ?,
                        updated_at = NOW()
                  WHERE user_id = ?',
                [$workspaceProfileKey !== '' ? $workspaceProfileKey : null, $actorLabel, $userId]
            );
        }

        DB::query('DELETE FROM user_operational_scopes WHERE user_id=?', [$userId]);
        $scopeInput = $input;
        if (trim((string)($scopeInput['scope_task_types'] ?? '')) === '') {
            $scopeInput['scope_task_types'] = UserAccessDefaultsService::mergeTokenCsv(
                (string)($accountClassDefaults['task_types'] ?? ''),
                (string)($profileDefaults['task_types'] ?? '')
            );
        }
        self::insertScopeRows($userId, $scopeInput, $actorLabel);

        DB::query(
            "INSERT INTO user_role_duties (user_id, duty_codes, duty_notes, updated_by)
             VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                duty_codes=VALUES(duty_codes),
                duty_notes=VALUES(duty_notes),
                updated_by=VALUES(updated_by),
                updated_at=NOW()",
            [
                $userId,
                $effectiveDutyCodes,
                UserAccessDefaultsService::nullIfEmpty(self::sanitizeDutyNotes((string)($input['duty_notes'] ?? ''))),
                $actorLabel,
            ]
        );

        // Sync primary app operational role to user_app_roles (new model).
        // admin-level authority roles don't have operational roles.
        if ($defaultApp !== null && $defaultApp !== '' && !in_array($authorityRole, ['platform_admin', 'app_admin'], true)) {
            DB::query(
                'INSERT INTO user_app_roles (user_id, app_key, operational_role, is_primary) VALUES (?, ?, ?, 1)
                 ON DUPLICATE KEY UPDATE operational_role = VALUES(operational_role), is_primary = 1, updated_at = NOW()',
                [$userId, $defaultApp, $dashboardType]
            );
        }

        DB::query('DELETE FROM user_module_visibility WHERE user_id=?', [$userId]);
        $moduleSeed = ($moduleVisibilityMode === 'auto' && $canonical !== null)
            ? implode(',', (array)($canonical['baseline_module_visibility'] ?? []))
            : (string)($input['module_visibility'] ?? '');
        $moduleSeed = implode(',', UserPermissionAuditService::filterGeneratedTokensForAccountType(UserAccessDefaultsService::csvTokens($moduleSeed), 'module', $authorityRole));
        $baseModuleKeys = UserPermissionAuditService::filterGeneratedTokensForAccountType(UserAccessDefaultsService::csvTokens(UserAccessDefaultsService::mergeTokenCsv(
            UserAccessDefaultsService::mergeTokenCsv(UserAccessDefaultsService::mergeTokenCsv((string)($accountClassDefaults['module_visibility'] ?? ''), (string)($assignedAppsDefaults['module_visibility'] ?? '')), (string)($profileDefaults['module_visibility'] ?? '')),
            (string)($crossDefaults['module_visibility'] ?? '')
        )), 'module', $authorityRole);
        $moduleKeys = UserAccessDefaultsService::csvTokens(UserAccessDefaultsService::mergeTokenCsv(implode(',', $baseModuleKeys), $moduleSeed));
        foreach ($moduleKeys as $moduleKey) {
            DB::query(
                'INSERT INTO user_module_visibility (user_id, module_key, is_enabled, updated_by) VALUES (?, ?, 1, ?)',
                [$userId, $moduleKey, $actorLabel]
            );
        }
        DB::query(
            'UPDATE user_dashboard_assignments SET module_visibility = ?, updated_by = ?, updated_at = NOW() WHERE user_id = ?',
            [UserAccessDefaultsService::nullIfEmpty(implode(',', $moduleKeys)), $actorLabel, $userId]
        );
    }

    public static function insertScopeRows(int $userId, array $input, string $actor): void
    {
        $machineIds = self::csvInts((string)($input['scope_machine_ids'] ?? ''));
        $partIds = self::csvInts((string)($input['scope_part_ids'] ?? ''));
        $taskTypes = UserAccessDefaultsService::csvTokens((string)($input['scope_task_types'] ?? ''));
        $departmentCode = trim((string)($input['scope_department_code'] ?? ''));
        $branchCode = trim((string)($input['scope_branch_code'] ?? ''));
        $ownershipRole = trim((string)($input['scope_ownership_role'] ?? ''));

        foreach ($machineIds as $machineId) {
            DB::query(
                'INSERT INTO user_operational_scopes (user_id, machine_id, updated_by) VALUES (?, ?, ?)',
                [$userId, $machineId, $actor]
            );
        }
        foreach ($partIds as $partId) {
            DB::query(
                'INSERT INTO user_operational_scopes (user_id, part_id, updated_by) VALUES (?, ?, ?)',
                [$userId, $partId, $actor]
            );
        }
        foreach ($taskTypes as $taskType) {
            DB::query(
                'INSERT INTO user_operational_scopes (user_id, task_type, updated_by) VALUES (?, ?, ?)',
                [$userId, $taskType, $actor]
            );
        }

        if ($departmentCode !== '' || $branchCode !== '' || $ownershipRole !== '') {
            DB::query(
                'INSERT INTO user_operational_scopes (user_id, department_code, branch_code, ownership_role, updated_by) VALUES (?, ?, ?, ?, ?)',
                [
                    $userId,
                    UserAccessDefaultsService::nullIfEmpty($departmentCode),
                    UserAccessDefaultsService::nullIfEmpty($branchCode),
                    UserAccessDefaultsService::nullIfEmpty($ownershipRole),
                    $actor,
                ]
            );
        }
    }

    public static function csvInts(string $csv): array
    {
        $parts = preg_split('/\s*,\s*/', trim($csv)) ?: [];
        $ints = [];
        foreach ($parts as $part) {
            $v = (int)$part;
            if ($v > 0) {
                $ints[$v] = $v;
            }
        }
        return array_values($ints);
    }

    public static function hasExplicitExperienceLayoutNone(string $csv): bool
    {
        return in_array(self::EXPERIENCE_LAYOUT_NONE, UserAccessDefaultsService::csvTokens($csv), true);
    }

    public static function actorLabel(?array $actor): string
    {
        $email = trim((string)($actor['email'] ?? ''));
        if ($email !== '') {
            return $email;
        }
        return 'system';
    }

    public static function sanitizeAssignableRole(string $role): string
    {
        return UserAccessDefaultsService::normalizeOperationalRole($role);
    }

    public static function resolveProvisioningRole(array $input, string $authorityRole, string $fallbackRole = ''): string
    {
        $explicitRole = trim((string)($input['operational_role'] ?? ($input['legacy_role'] ?? ($input['role'] ?? ''))));
        if ($explicitRole !== '') {
            return self::sanitizeAssignableRole($explicitRole);
        }

        $dashboardType = strtolower(trim((string)($input['dashboard_type'] ?? '')));
        $defaultApp = strtolower(trim((string)($input['default_app'] ?? '')));

        if ($authorityRole === 'platform_admin') {
            return 'Platform Operations';
        }
        if ($authorityRole === 'app_admin') {
            return 'Application Administrator';
        }

        return match ($dashboardType) {
            'production_leader' => 'Production',
            'assembly_leader' => 'Assembly',
            'qc_leader' => 'QC',
            'dispatch_leader' => 'Dispatch',
            default => match ($defaultApp) {
                'accounting' => 'Accounting Followup',
                'hr' => 'HR Processing',
                default => trim($fallbackRole) !== '' ? self::sanitizeAssignableRole($fallbackRole) : 'General User',
            },
        };
    }

    public static function assertPlatformAdminDemotionAllowed(int $userId, string $currentAccountType, string $targetAccountType, int $actorId = 0): void
    {
        if ($currentAccountType !== 'platform_admin' || $targetAccountType === 'platform_admin') {
            return;
        }

        if ($actorId > 0 && $actorId === $userId) {
            throw new \RuntimeException('Cannot demote your own platform admin account. Ask another platform admin to change your access level.');
        }

        $row = DB::fetchOne(
            "SELECT COUNT(*) AS c
             FROM users
             WHERE id <> ?
               AND COALESCE(NULLIF(TRIM(authority_role), ''), '') = 'platform_admin'",
            [$userId]
        );
        $otherPlatformAdmins = (int)($row['c'] ?? 0);
        if ($otherPlatformAdmins <= 0) {
            throw new \RuntimeException('Cannot demote the only platform admin account. Create or promote another platform admin first.');
        }
    }

    public static function assertLastPlatformAdminActiveGuard(int $userId, string $currentAccountType, string $targetStatus): void
    {
        if ($targetStatus === 'active' || $currentAccountType !== 'platform_admin') {
            return;
        }

        $row = DB::fetchOne(
            "SELECT COUNT(*) AS c
             FROM users
             WHERE id <> ?
               AND LOWER(COALESCE(NULLIF(TRIM(account_status), ''), 'active')) = 'active'
               AND COALESCE(NULLIF(TRIM(authority_role), ''), '') = 'platform_admin'",
            [$userId]
        );

        $otherActivePlatformAdmins = (int)($row['c'] ?? 0);
        if ($otherActivePlatformAdmins <= 0) {
            throw new \RuntimeException('Cannot deactivate the last active platform admin account.');
        }
    }

    public static function sanitizeDutyNotes(string $notes): string
    {
        $notes = trim($notes);
        if ($notes === '') {
            return '';
        }
        return substr($notes, 0, 2000);
    }

    public static function normalizeAccountStatus(string $status): string
    {
        $s = strtolower(trim($status));
        return match ($s) {
            'active', 'disabled', 'pending', 'all' => $s,
            default => '',
        };
    }

    public static function normalizeVerificationStatus(string $status): string
    {
        $value = strtolower(trim($status));
        return match ($value) {
            'invite_pending', 'setup_pending', 'ready' => $value,
            default => 'ready',
        };
    }

    public static function normalizeSecurityStatus(string $status, bool $twoFactorEnabled = false, string $verificationStatus = 'ready'): string
    {
        $value = strtolower(trim($status));
        if ($twoFactorEnabled) {
            return '2fa_enabled';
        }

        if (in_array($value, ['password_setup_pending', 'standard', '2fa_enabled', 'security_attention'], true)) {
            return $value;
        }

        if (in_array(strtolower(trim($verificationStatus)), ['invite_pending', 'setup_pending'], true)) {
            return 'password_setup_pending';
        }

        return 'standard';
    }

    public static function sanitizeOptionalText(string $v, int $maxLen): string
    {
        $v = trim($v);
        if ($v === '') {
            return '';
        }
        $v = preg_replace('/\s+/', ' ', $v) ?? '';
        return substr($v, 0, $maxLen);
    }

    public static function generateTemporaryPassword(): string
    {
        return 'Tmp-' . substr(bin2hex(random_bytes(8)), 0, 16);
    }
}
