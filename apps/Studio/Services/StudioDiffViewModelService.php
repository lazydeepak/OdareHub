<?php
declare(strict_types=1);

namespace Apps\Studio\Services;

/**
 * Responsibility: Projects a compile plan into the Studio diff view model (artifact groups, filters, risk labels, ownership and drift presentation, summary).
 * Layer: Apps\Studio\Services
 * Dependencies: StudioMetadataService for shared naming, risk scoring and drift interpretation.
 * Key Side Effects: None; pure array projection.
 */
final class StudioDiffViewModelService
{
    /** @return array<string,mixed> */
    public static function buildDiffViewModel(array $compilePlan): array
    {
        $groups = [];
        $riskLevels = [];
        $ownership = [];
        $driftStatuses = [];
        $summary = [
            'total_artifacts' => 0,
            'created' => 0,
            'updated' => 0,
            'blocked' => 0,
            'risky' => 0,
        ];

        $artifacts = is_array($compilePlan['artifacts'] ?? null) ? $compilePlan['artifacts'] : [];
        foreach ($artifacts as $artifact) {
            if (!is_array($artifact)) {
                continue;
            }

            $app = StudioMetadataService::displayName((string)($artifact['owning_app'] ?? 'draft_app'));
            $module = StudioMetadataService::displayName((string)($artifact['owning_module'] ?? 'app'));
            $type = strtolower((string)($artifact['artifact_type'] ?? 'artifact'));
            $risk = strtoupper((string)($artifact['risk_level'] ?? 'medium'));
            $changeType = strtoupper((string)($artifact['change_type'] ?? 'create'));
            $drift = (string)($artifact['drift_status'] ?? 'unknown');
            $ownershipFilter = self::diffOwnershipFilter($artifact);
            $targetPath = (string)($artifact['target_path'] ?? '');
            $name = basename($targetPath) !== '' ? basename($targetPath) : (string)($artifact['artifact_id'] ?? 'artifact');

            $riskLevels[$risk] = true;
            $ownership[$ownershipFilter] = true;
            $driftStatuses[$drift] = true;

            $summary['total_artifacts']++;
            if ($changeType === 'CREATE') {
                $summary['created']++;
            }
            if ($changeType === 'UPDATE' || $changeType === 'CONFLICT') {
                $summary['updated']++;
            }
            if ($risk === 'BLOCKED') {
                $summary['blocked']++;
            }
            if ($risk === 'HIGH' || $risk === 'BLOCKED') {
                $summary['risky']++;
            }

            $groups[$app][$module][$type][] = [
                'artifact' => (string)($artifact['artifact_id'] ?? ''),
                'artifact_name' => $name,
                'target_path' => $targetPath,
                'type' => $type,
                'change_type' => $changeType,
                'risk' => $risk,
                'risk_score' => (int)($artifact['risk_meta']['risk_score'] ?? StudioMetadataService::riskScore(strtolower($risk))),
                'dominant_reason' => (string)($artifact['risk_meta']['dominant_reason'] ?? ''),
                'ownership' => $ownershipFilter,
                'ownership_scope' => (string)($artifact['ownership_scope'] ?? 'unknown'),
                'drift' => $drift,
                'drift_interpretation' => is_array($artifact['drift_interpretation'] ?? null) ? $artifact['drift_interpretation'] : StudioMetadataService::interpretDrift($drift),
                'summary' => (string)($artifact['human_diff_summary'] ?? $artifact['human_summary'] ?? ''),
                'symbol' => self::diffSymbol($changeType, $risk),
            ];
        }

        ksort($groups);
        foreach ($groups as &$modules) {
            ksort($modules);
            foreach ($modules as &$types) {
                ksort($types);
            }
        }
        unset($modules, $types);

        return [
            'groups' => $groups,
            'filters' => [
                'risk_levels' => array_values(array_unique(array_merge(['ALL', 'HIGH', 'BLOCKED'], array_keys($riskLevels)))),
                'ownership' => array_values(array_unique(array_merge(['ALL', 'APP', 'SYSTEM', 'EXTERNAL'], array_keys($ownership)))),
                'drift_status' => array_values(array_unique(array_merge(['ALL', 'modified', 'external', 'conflict'], array_keys($driftStatuses)))),
            ],
            'summary' => $summary,
        ];
    }

    private static function diffSymbol(string $changeType, string $risk): string
    {
        if ($risk === 'BLOCKED') {
            return '✕';
        }
        if ($risk === 'HIGH') {
            return '!';
        }

        return match ($changeType) {
            'UPDATE', 'CONFLICT' => '~',
            default => '+',
        };
    }

    /** @param array<string,mixed> $artifact */
    private static function diffOwnershipFilter(array $artifact): string
    {
        if ((string)($artifact['ownership_scope'] ?? '') === 'external') {
            return 'EXTERNAL';
        }
        $template = strtolower((string)($artifact['source_template'] ?? ''));
        $owningApp = strtolower((string)($artifact['owning_app'] ?? ''));
        if ($template === 'system_app' || in_array($owningApp, ['platform', 'shell', 'susankhya_os'], true)) {
            return 'SYSTEM';
        }

        return 'APP';
    }
}
