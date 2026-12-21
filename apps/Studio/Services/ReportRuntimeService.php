<?php

declare(strict_types=1);

namespace Apps\Studio\Services;

use App\Core\DB;
use Platform\Reports\ReportDefinitionRepository;
use Apps\Studio\Tools\ReportDesigner\Services\ReportDesignerApprovedReportCatalogService;

require_once APP_ROOT . '/apps/Studio/Tools/ReportDesigner/Services/ReportDesignerApprovedReportCatalogService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/Products/Services/ProductOrganizationScope.php';

/**
 * Responsibility: Execute saved Report Designer definitions against approved module report providers with current-user authorization.
 * Layer: Apps\Studio\Tools\ReportDesigner\Services
 * Dependencies: Platform\Reports\ReportDefinitionRepository, approved report catalog, ACL and organization membership contracts.
 * Key Side Effects: Reads saved definitions and module report rows; performs no writes.
 */
final class ReportRuntimeService
{
    public const MAX_ROWS = 500;

    /**
     * @return array<string,mixed>|null
     */
    public static function findDefinition(string $reportKey): ?array
    {
        foreach (ReportDefinitionRepository::all() as $definition) {
            if ((string)($definition['report_key'] ?? '') === $reportKey) {
                return $definition;
            }
        }

        return null;
    }

    /**
     * @return array<string,mixed>|null
     */
    public static function approvedReport(string $reportKey): ?array
    {
        $catalog = ReportDesignerApprovedReportCatalogService::catalog();
        foreach ((array)($catalog['suites'] ?? []) as $suite) {
            foreach ((array)($suite['sources'] ?? []) as $sourceKey => $source) {
                if ((string)$sourceKey === $reportKey) {
                    $source['suite'] = (string)($suite['key'] ?? '');
                    return $source;
                }
            }
        }

        return null;
    }

    /**
     * Execute one saved definition. Authorization is re-evaluated on every
     * call; module activation, report permission, organization membership,
     * field/sort eligibility and the row bound are all enforced here.
     *
     * @param array<string,mixed> $definition
     * @param array<string,mixed> $overrides organization_id, filters, sort
     * @param array{report?:array<string,mixed>,authorize?:callable,membership?:callable,module_active?:callable,provider?:callable} $seams
     *        Test-only boundaries. Production defaults use the real catalog,
     *        ACL, membership resolver, module status and provider.
     * @return array{ok:bool,errors:array<int,string>,fields:array<string,string>,presentation?:array{orientation:string},rows:array<int,array<string,mixed>>,meta:array<string,mixed>}
     */
    public static function execute(array $definition, ?array $user, array $overrides = [], array $seams = []): array
    {
        $error = static fn (string $message): array => [
            'ok' => false,
            'errors' => [$message],
            'fields' => [],
            'rows' => [],
            'meta' => [],
        ];

        $reportKey = trim((string)($definition['selected_sources'][0] ?? ''));
        if ($reportKey === '') {
            return $error('A report source is required.');
        }
        if (!is_array($user) || (int)($user['id'] ?? 0) <= 0) {
            return $error('An authenticated report user is required.');
        }
        $report = is_array($seams['report'] ?? null) ? $seams['report'] : self::approvedReport($reportKey);
        if (!is_array($report)) {
            return $error('The selected report is not approved or its module is inactive.');
        }

        $moduleActive = $seams['module_active'] ?? static function (string $module): bool {
            $row = DB::fetchOne('SELECT status FROM installed_plugins WHERE name=? LIMIT 1', [$module]);
            return is_array($row) && strtolower(trim((string)($row['status'] ?? ''))) === 'active';
        };
        $moduleName = trim((string)($report['module'] ?? ''));
        if ($moduleName !== '' && !$moduleActive($moduleName)) {
            return $error('The selected report module is inactive.');
        }

        // Saved definitions never grant access: authorization is re-evaluated now.
        $authorize = $seams['authorize'] ?? static fn (string $permission, ?array $actor): bool
            => is_array($actor) && self::permissionGranted($permission, $actor);
        $permission = trim((string)($report['permission'] ?? ''));
        if ($permission === '' || !$authorize($permission, $user)) {
            return $error('You are not authorized to view this report.');
        }

        $presentation = is_array($definition['presentation_configuration'] ?? null)
            ? $definition['presentation_configuration']
            : [];
        $orientation = strtolower(trim((string)($presentation['orientation'] ?? '')));
        if ($orientation === '') {
            $orientation = 'portrait';
        }
        if (!in_array($orientation, ['portrait', 'landscape'], true)) {
            return $error('Invalid print orientation.');
        }

        $contextInputs = self::contextInputs($definition);
        $organizationId = (int)($overrides['organization_id'] ?? $contextInputs['organization_id'] ?? 0);
        if ($organizationId <= 0) {
            return $error('An organization is required.');
        }

        $membershipResolver = $seams['membership'] ?? static function (int $organizationId, array $actor): array {
            $membership = \Plugins\Products\Services\ProductOrganizationScope::resolve(
                $organizationId,
                static fn (): array => $actor
            );
            $context = $membership['context'] ?? null;
            $contextOrganizationId = $context instanceof \Apps\Platform\Services\OrganizationMembershipContext
                ? $context->organizationId()
                : 0;

            return [
                'allowed' => ($membership['allowed'] ?? false) === true
                    && $contextOrganizationId === $organizationId,
                'organization_id' => $contextOrganizationId,
            ];
        };
        $membership = $membershipResolver($organizationId, $user);
        if (($membership['allowed'] ?? false) !== true
            || (int)($membership['organization_id'] ?? 0) !== $organizationId) {
            return $error('You are not a member of this organization.');
        }

        $provider = trim((string)($report['provider'] ?? ''));
        $providerClass = str_contains($provider, '::') ? explode('::', $provider)[0] : $provider;
        $providerMethod = str_contains($provider, '::') ? explode('::', $provider)[1] : 'provide';
        if ($providerClass === '' || !class_exists($providerClass) || !method_exists($providerClass, $providerMethod)) {
            return $error('The report provider is unavailable.');
        }
        $invokeProvider = $seams['provider'] ?? static function (string $class, string $method, array $context): array {
            return (array)$class::$method($context);
        };

        $filters = is_array($overrides['filters'] ?? null) ? $overrides['filters'] : ($contextInputs['filters'] ?? []);
        $filters = is_array($filters) ? $filters : [];
        try {
            $result = $invokeProvider($providerClass, $providerMethod, [
                'organization_id' => $organizationId,
                'user' => $user,
                'filters' => $filters,
            ]);
        } catch (\Throwable $e) {
            return $error('The report could not be produced: ' . $e->getMessage());
        }
        if (($result['ok'] ?? false) !== true) {
            $providerErrors = is_array($result['errors'] ?? null) ? $result['errors'] : [];
            return $error($providerErrors === [] ? 'The report could not be produced.' : implode(' ', array_map('strval', $providerErrors)));
        }

        $fields = [];
        foreach ((array)($result['fields'] ?? []) as $key => $field) {
            $fields[(string)$key] = (string)(is_array($field) ? ($field['label'] ?? $key) : $key);
        }

        $selected = [];
        foreach ((array)($definition['selected_fields'] ?? []) as $field) {
            if (is_array($field) && trim((string)($field['key'] ?? '')) !== '') {
                $selected[] = (string)$field['key'];
            }
        }
        $selected = array_values(array_unique($selected));
        $invalid = array_values(array_diff($selected, array_keys($fields)));
        if ($invalid !== []) {
            return $error('Selected fields are not permitted: ' . implode(', ', $invalid));
        }

        $rows = array_values(array_filter((array)($result['rows'] ?? []), 'is_array'));
        $sort = trim((string)($overrides['sort'] ?? ($definition['presentation_configuration']['sort_key'] ?? '')));
        if ($sort !== '') {
            if (!isset($fields[$sort])) {
                return $error('The sort field is not permitted.');
            }
            usort($rows, static fn (array $left, array $right): int => strnatcasecmp(
                (string)($left[$sort] ?? ''),
                (string)($right[$sort] ?? '')
            ));
        }

        $total = count($rows);
        $rows = array_slice($rows, 0, self::MAX_ROWS);
        $visible = $selected !== [] ? $selected : array_keys($fields);
        $orderedFields = [];
        foreach ($visible as $key) {
            $orderedFields[$key] = $fields[$key];
        }
        $rows = array_map(static function (array $row) use ($visible): array {
            $projected = [];
            foreach ($visible as $key) {
                $projected[$key] = $row[$key] ?? null;
            }
            return $projected;
        }, $rows);

        return [
            'ok' => true,
            'errors' => [],
            'fields' => $orderedFields,
            'presentation' => ['orientation' => $orientation],
            'rows' => $rows,
            'meta' => [
                'organization_id' => $organizationId,
                'total_rows' => $total,
                'returned_rows' => count($rows),
                'truncated' => $total > self::MAX_ROWS,
                'provider_meta' => (array)($result['meta'] ?? []),
            ],
        ];
    }

    /**
     * App-access pseudo-permission key (`app.<app_key>.access`) or null.
     */
    public static function appAccessKey(string $permission): ?string
    {
        return preg_match('/^app\.([a-z0-9_]+)\.access$/', strtolower(trim($permission)), $matches) === 1
            ? $matches[1]
            : null;
    }

    /**
     * Mirrors the established Auth::requireAppAccess contract for declared
     * report permissions: platform admin admits, tv_display never does, and
     * otherwise the app must be in the user's resolved active assignments.
     *
     * @param array<int,mixed> $assignedApps
     */
    public static function appAccessDecision(string $permission, bool $platformAdmin, bool $tvDisplay, array $assignedApps): bool
    {
        $appKey = self::appAccessKey($permission);
        if ($appKey === null || $tvDisplay) {
            return false;
        }
        if ($platformAdmin) {
            return true;
        }
        $assigned = array_map(static fn ($value): string => strtolower(trim((string)$value)), $assignedApps);

        return in_array($appKey, $assigned, true);
    }

    /**
     * The one permission decision for a report execution: app-access
     * pseudo-permissions use the established app assignment contract; every
     * other key uses the ACL.
     */
    private static function permissionGranted(string $permission, array $user): bool
    {
        if (self::appAccessKey($permission) === null) {
            return \App\Core\AclPolicy::can($permission, $user);
        }
        $context = platform_user_context_contract()->resolveUserContext($user);
        $authorityRole = strtolower(trim((string)($user['authority_role'] ?? $context['authority_role'] ?? '')));
        $roleForAdmin = $authorityRole !== '' ? $authorityRole : (string)($user['role'] ?? '');
        $platformAdmin = \App\Core\AclPolicy::normalizeRole($roleForAdmin) === 'platform_admin';

        return self::appAccessDecision(
            $permission,
            $platformAdmin,
            $authorityRole === 'tv_display',
            (array)($context['active_assigned_apps'] ?? [])
        );
    }

    /**
     * Header plus neutralized data lines for the authorized CSV export.
     *
     * @param array<string,string> $fields
     * @param array<int,array<string,mixed>> $rows
     * @return array<int,array<int,string>>
     */
    public static function csvLines(array $fields, array $rows): array
    {
        $headers = array_keys($fields);
        $lines = [$headers];
        foreach ($rows as $row) {
            $row = (array)$row;
            $line = [];
            foreach ($headers as $key) {
                $line[] = self::csvSafeText($row[$key] ?? '');
            }
            $lines[] = $line;
        }

        return $lines;
    }

    /**
     * @param array<string,mixed> $definition
     * @return array<string,mixed>
     */
    private static function contextInputs(array $definition): array
    {
        $raw = $definition['context_inputs'] ?? [];
        if (!is_array($raw)) {
            return [];
        }
        $flat = [];
        foreach ($raw as $key => $value) {
            if (is_array($value) && in_array((string)$key, ['filters', 'context'], true)) {
                foreach ($value as $nestedKey => $nestedValue) {
                    $flat[(string)$nestedKey] = $nestedValue;
                }
                continue;
            }
            $flat[(string)$key] = $value;
        }

        return $flat;
    }

    public static function csvSafeText(mixed $value): string
    {
        $text = (string)($value ?? '');
        return preg_match('/^[\x00-\x20]*[=+\\-@]/', $text) === 1 ? "'" . $text : $text;
    }
}
