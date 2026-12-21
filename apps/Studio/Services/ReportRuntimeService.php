<?php

declare(strict_types=1);

namespace Apps\Studio\Services;

use App\Core\DB;
use Platform\Reports\ReportDefinitionRepository;
use Apps\Studio\Tools\ReportDesigner\Services\ReportDesignerApprovedReportCatalogService;

require_once APP_ROOT . '/apps/Studio/Tools/ReportDesigner/Services/ReportDesignerApprovedReportCatalogService.php';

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
     * @param array<string,mixed> $definition
     * @param array<string,mixed> $overrides organization_id, filters, sort
     * @return array{ok:bool,errors:array<int,string>,fields:array<string,string>,rows:array<int,array<string,mixed>>,meta:array<string,mixed>}
     */
    public static function execute(array $definition, ?array $user, array $overrides = []): array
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
        $report = self::approvedReport($reportKey);
        if ($report === null) {
            return $error('The selected report is not approved or its module is inactive.');
        }
        $moduleName = trim((string)($report['module'] ?? ''));
        if ($moduleName !== '') {
            $moduleRow = DB::fetchOne('SELECT status FROM installed_plugins WHERE name=? LIMIT 1', [$moduleName]);
            if (!is_array($moduleRow) || strtolower(trim((string)($moduleRow['status'] ?? ''))) !== 'active') {
                return $error('The selected report module is inactive.');
            }
        }

        // Saved definitions never grant access: authorization is re-evaluated now.
        $permission = trim((string)($report['permission'] ?? ''));
        if ($permission === '' || !\App\Core\AclPolicy::can($permission, $user)) {
            return $error('You are not authorized to view this report.');
        }

        $contextInputs = self::contextInputs($definition);
        $organizationId = (int)($overrides['organization_id'] ?? $contextInputs['organization_id'] ?? 0);
        if ($organizationId <= 0) {
            return $error('An organization is required.');
        }
        $membership = \Plugins\Products\Services\ProductOrganizationScope::resolve(
            $organizationId,
            static fn (): array => $user
        );
        $membershipContext = $membership['context'] ?? null;
        if (($membership['allowed'] ?? false) !== true
            || !$membershipContext instanceof \Apps\Platform\Services\OrganizationMembershipContext
            || $membershipContext->organizationId() !== $organizationId) {
            return $error('You are not a member of this organization.');
        }

        $provider = trim((string)($report['provider'] ?? ''));
        $providerClass = str_contains($provider, '::') ? explode('::', $provider)[0] : $provider;
        $providerMethod = str_contains($provider, '::') ? explode('::', $provider)[1] : 'provide';
        if ($providerClass === '' || !class_exists($providerClass) || !method_exists($providerClass, $providerMethod)) {
            return $error('The report provider is unavailable.');
        }

        $filters = is_array($overrides['filters'] ?? null) ? $overrides['filters'] : ($contextInputs['filters'] ?? []);
        $filters = is_array($filters) ? $filters : [];
        try {
            $result = $providerClass::$providerMethod([
                'organization_id' => $organizationId,
                'user' => $user,
                'filters' => $filters,
            ]);
        } catch (\Throwable $e) {
            return $error('The report could not be produced: ' . $e->getMessage());
        }
        if (!is_array($result) || ($result['ok'] ?? false) !== true) {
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
            'fields' => array_intersect_key($fields, array_flip($visible)),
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
        return preg_match('/^[=+\\-@]/', ltrim($text)) === 1 ? "'" . $text : $text;
    }
}
