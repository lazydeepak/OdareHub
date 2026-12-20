<?php
declare(strict_types=1);

namespace Apps\Studio\Services;

/**
 * Responsibility: Compiles Studio bundles into the governed compile plan (artifacts, conflicts, dependencies, drift and summary).
 * Layer: Apps\Studio\Services
 * Dependencies: StudioMetadataService for shared naming, taxonomy, identity and classification; APP_ROOT for target existence checks.
 * Key Side Effects: Read-only filesystem existence checks under APP_ROOT; returns the plan array.
 */
final class StudioCompilePlanService
{
    /**
     * @param array<string,array<string,mixed>> $decoded
     * @return array{
     *   schema_version:string,
     *   generated_by:string,
     *   studio_project_id:string,
     *   studio_draft_id:string,
     *   artifact_taxonomy:array<int,string>,
     *   compile_snapshot:array<string,mixed>,
     *   summary_groups:array<string,array<int,string>>,
     *   layers:array<string,array<int,array<string,mixed>>>,
     *   dependency_checks:array<int,array<string,mixed>>,
     *   conflict_checks:array<int,array<string,mixed>>,
     *   drift_checks:array<int,array<string,mixed>>,
     *   diff_readiness:array<int,array<string,mixed>>,
     *   artifacts:array<int,array{
     *   artifact_id:string,
     *   artifact_type:string,
     *   owning_app:string,
     *   owning_module:string,
     *   target_path:string,
     *   source_template:string,
     *   template_version:string,
     *   change_type:string,
     *   risk_level:string,
     *   dependencies:array<int,string>,
     *   generated_by:string,
     *   studio_project_id:string,
     *   studio_draft_id:string,
     *   ownership_scope:string,
     *   upgrade_safe:bool,
     *   customization_zone:string,
     *   content_hash:string,
     *   before_hash:string,
     *   after_hash:string,
     *   target_exists:bool,
     *   drift_status:string,
     *   diff_status:string,
     *   diff_summary:string,
     *   human_diff_summary:string,
     *   machine_diff_summary:array<string,mixed>,
     *   human_summary:string,
     *   machine_summary:array<string,mixed>
     * }>}
     */
    public static function buildCompilePlan(array $decoded): array
    {
        $appKey = trim((string)($decoded['app_manifest']['app']['app_key'] ?? ''));
        $moduleKey = trim((string)($decoded['module_manifest']['module']['module_key'] ?? ''));
        $routePath = trim((string)($decoded['view_definition']['view']['route_path'] ?? ''));
        $navUrl = trim((string)($decoded['navigation_definition']['navigation']['url'] ?? ''));
        $appPathKey = StudioMetadataService::studlyPathSegment($appKey !== '' ? $appKey : 'DraftApp');
        $modulePathKey = $moduleKey !== '' ? $moduleKey : 'DraftModule';
        $viewKey = trim((string)($decoded['view_definition']['view']['view_key'] ?? 'draft_view'));
        $navKey = trim((string)($decoded['navigation_definition']['navigation']['key'] ?? 'draft_navigation'));
        $studioProjectId = StudioMetadataService::studioProjectId($decoded, $appKey, $moduleKey);
        $moduleTemplate = StudioMetadataService::inferModuleTemplate($decoded);
        $viewTemplate = StudioMetadataService::inferViewTemplate($decoded);
        $studioDraftId = StudioMetadataService::studioDraftId($decoded, $studioProjectId);

        $seedArtifacts = [
            'app_layer' => [
                ['app', 'apps/' . $appPathKey . '/manifest.json', StudioMetadataService::inferAppTemplate($decoded), [], 'Plan app manifest metadata for ' . ($appKey !== '' ? $appKey : 'draft app') . '.'],
                ['route', 'apps/' . $appPathKey . '/routes.php', StudioMetadataService::inferAppTemplate($decoded), ['app'], 'Plan app route declarations for ' . ($routePath !== '' ? $routePath : 'draft route') . '.'],
            ],
            'module_layer' => [
                ['module', 'apps/' . $appPathKey . '/modules/' . $modulePathKey . '/plugin.json', $moduleTemplate, ['app'], 'Plan module manifest metadata for ' . ($moduleKey !== '' ? $moduleKey : 'draft module') . '.'],
                ['controller', 'apps/' . $appPathKey . '/modules/' . $modulePathKey . '/Controllers/' . StudioMetadataService::studlyPathSegment($moduleKey) . 'Controller.php', $moduleTemplate, ['module', 'route'], 'Plan controller target for module routing.'],
                ['service', 'apps/' . $appPathKey . '/modules/' . $modulePathKey . '/Services/' . StudioMetadataService::studlyPathSegment($moduleKey) . 'Service.php', $moduleTemplate, ['module'], 'Plan service target for module-owned behavior.'],
                ['migration_file', 'apps/' . $appPathKey . '/modules/' . $modulePathKey . '/migrations/000000_000000_draft.sql', $moduleTemplate, ['module'], 'Plan migration file placeholder only; migrations are not executed.'],
            ],
            'view_layer' => [
                ['view', 'apps/' . $appPathKey . '/modules/' . $modulePathKey . '/Views/' . $viewKey . '.php', $viewTemplate, ['module', 'route'], 'Plan view target for route ' . ($routePath !== '' ? $routePath : '[missing route]') . '.'],
                [self::surfaceArtifactType($moduleTemplate), 'apps/' . $appPathKey . '/modules/' . $modulePathKey . '/Views/surfaces/' . $viewKey . '.json', $viewTemplate, ['view'], 'Plan surface metadata for future UI composition.'],
                ['translation', 'apps/' . $appPathKey . '/modules/' . $modulePathKey . '/lang/en.php', $viewTemplate, ['view'], 'Plan localization target for view labels and empty states.'],
            ],
            'navigation_layer' => [
                ['navigation', 'apps/' . $appPathKey . '/navigation.php', 'navigation_entry', ['app', 'route', 'view'], 'Plan navigation entry ' . ($navKey !== '' ? $navKey : 'draft navigation') . '.'],
            ],
            'permission_layer' => [
                ['permission', 'apps/' . $appPathKey . '/modules/' . $modulePathKey . '/Policies/' . StudioMetadataService::studlyPathSegment($moduleKey) . 'Policy.php', $moduleTemplate, ['module', 'view'], 'Plan permission policy target for view and action gates.'],
            ],
            'package_layer' => [
                ['package_manifest', 'packages/dry-run/' . ($appKey !== '' ? $appKey : 'draft-app') . '/artifact-manifest.json', 'artifact_manifest', ['app', 'module'], 'Plan package metadata only; publish remains locked.'],
            ],
        ];

        $layers = [];
        $artifacts = [];
        foreach ($seedArtifacts as $layer => $rows) {
            $layers[$layer] = [];
            foreach ($rows as $row) {
                [$type, $targetPath, $template, $dependencyTypes, $summary] = $row;
                $artifact = self::normalizeArtifact(
                    (string)$type,
                    (string)$targetPath,
                    (string)$template,
                    array_map('strval', (array)$dependencyTypes),
                    (string)$summary,
                    $appKey,
                    $moduleKey,
                    $studioProjectId,
                    $studioDraftId,
                    $decoded
                );
                $layers[$layer][] = $artifact;
                $artifacts[] = $artifact;
            }
        }

        $dependencyChecks = self::dependencyChecks($artifacts, $appKey, $moduleKey);
        $conflictChecks = self::conflictChecks($artifacts, $appKey, $moduleKey);
        $normalizedConflicts = self::normalizeConflicts($conflictChecks);
        $driftChecks = self::driftChecks($artifacts);
        $diffReadiness = array_map(static fn(array $artifact): array => [
            'artifact_id' => $artifact['artifact_id'],
            'target_path' => $artifact['target_path'],
            'target_exists' => $artifact['target_exists'],
            'before_hash' => $artifact['before_hash'],
            'after_hash' => $artifact['after_hash'],
            'drift_status' => $artifact['drift_status'],
            'diff_status' => $artifact['diff_status'],
            'diff_summary' => $artifact['diff_summary'],
            'human_diff_summary' => $artifact['human_diff_summary'],
            'machine_diff_summary' => $artifact['machine_diff_summary'],
        ], $artifacts);
        $summaryGroups = self::summaryGroups($artifacts, $dependencyChecks, $conflictChecks, $driftChecks);
        $compileSnapshot = self::compileSnapshot($studioProjectId, $studioDraftId, $artifacts, $dependencyChecks, $conflictChecks, $driftChecks);
        $compileMeta = [
            'compile_id' => (string)($compileSnapshot['compile_id'] ?? ''),
            'parent_compile_id' => null,
            'bundle_hash' => (string)($compileSnapshot['bundle_hash'] ?? ''),
            'schema_version' => 'v1',
        ];

        return [
            'schema_version' => 'studio.compile-plan.v1',
            'generated_by' => StudioMetadataService::GENERATOR_ID,
            'studio_project_id' => $studioProjectId,
            'studio_draft_id' => $studioDraftId,
            'artifact_taxonomy' => StudioMetadataService::ARTIFACT_TYPES,
            'compile_snapshot' => $compileSnapshot,
            'compile_meta' => $compileMeta,
            'summary_groups' => $summaryGroups,
            'layers' => $layers,
            'dependency_checks' => $dependencyChecks,
            'conflict_checks' => $conflictChecks,
            'normalized_conflicts' => $normalizedConflicts,
            'drift_checks' => $driftChecks,
            'diff_readiness' => $diffReadiness,
            'artifacts' => $artifacts,
        ];
    }

    /**
     * @param array<int,string> $dependencyTypes
     * @param array<string,array<string,mixed>> $decoded
     * @return array<string,mixed>
     */
    private static function normalizeArtifact(
        string $type,
        string $targetPath,
        string $template,
        array $dependencyTypes,
        string $summary,
        string $appKey,
        string $moduleKey,
        string $studioProjectId,
        string $studioDraftId,
        array $decoded
    ): array {
        $safeTarget = self::isSafeTargetPath($targetPath);
        $supported = in_array($type, StudioMetadataService::ARTIFACT_TYPES, true);
        $targetExists = $safeTarget && (is_file(APP_ROOT . '/' . $targetPath) || is_dir(APP_ROOT . '/' . $targetPath));
        $ownershipScope = self::ownershipScope($targetPath, $type, $appKey, $moduleKey, $safeTarget, $supported, $targetExists);
        $customizationZone = StudioMetadataService::customizationZone($type, $safeTarget, $supported);
        $driftStatus = self::driftStatus($targetExists, $safeTarget, $supported, $ownershipScope, $customizationZone);
        $artifactId = StudioMetadataService::artifactId($type, $appKey, $moduleKey, '');
        $dependencies = array_map(
            static fn(string $dependencyType): string => StudioMetadataService::artifactId($dependencyType, $appKey, $moduleKey, ''),
            $dependencyTypes
        );
        $missingDependency = self::hasMissingRequiredDraftDependency($type, $dependencyTypes, $appKey, $moduleKey);
        $hasHardConflict = !$safeTarget || !$supported || $ownershipScope === 'external' || $missingDependency;
        $changeType = $hasHardConflict || $targetExists ? 'conflict' : 'create';
        $riskLevel = self::escalatedRiskLevel($type, $safeTarget, $supported, $ownershipScope, $driftStatus, $missingDependency);
        $riskMeta = self::riskMeta($type, $riskLevel, $safeTarget, $supported, $ownershipScope, $driftStatus, $missingDependency);
        $diffStatus = self::diffStatus($safeTarget, $supported, $targetExists, $ownershipScope, $driftStatus, $missingDependency);
        $upgradeSafe = $riskLevel !== 'blocked' && $ownershipScope === 'managed' && $driftStatus === 'clean';
        $diffSummary = self::diffSummary($changeType, $driftStatus, $ownershipScope, $targetExists);
        $driftInterpretation = StudioMetadataService::interpretDrift($driftStatus);
        $machineSummary = [
            'route_path' => (string)($decoded['view_definition']['view']['route_path'] ?? ''),
            'navigation_url' => (string)($decoded['navigation_definition']['navigation']['url'] ?? ''),
            'target_exists' => $targetExists,
            'safe_target_path' => $safeTarget,
            'supported_artifact_type' => $supported,
            'ownership_scope' => $ownershipScope,
            'customization_zone' => $customizationZone,
            'drift_status' => $driftStatus,
            'missing_dependency' => $missingDependency,
            'upgrade_safe' => $upgradeSafe,
            'risk_meta' => $riskMeta,
            'drift_interpretation' => $driftInterpretation,
        ];
        $hashSeed = json_encode([$artifactId, $targetPath, $template, $summary, $machineSummary], JSON_UNESCAPED_SLASHES);
        $afterHash = 'placeholder:after:' . substr(sha1((string)$hashSeed), 0, 16);
        $machineDiffSummary = [
            'artifact_id' => $artifactId,
            'before_hash' => $targetExists ? 'placeholder:before:target-exists' : 'placeholder:before:empty',
            'after_hash' => $afterHash,
            'drift_status' => $driftStatus,
            'change_type' => $changeType,
            'risk_level' => $riskLevel,
            'risk_meta' => $riskMeta,
        ];

        return [
            'artifact_id' => $artifactId,
            'artifact_type' => $type,
            'owning_app' => $appKey !== '' ? $appKey : 'draft_app',
            'owning_module' => $moduleKey !== '' ? $moduleKey : '',
            'ownership_scope' => $ownershipScope,
            'upgrade_safe' => $upgradeSafe,
            'customization_zone' => $customizationZone,
            'target_path' => $targetPath,
            'source_template' => $template,
            'template_version' => StudioMetadataService::TEMPLATE_VERSION,
            'change_type' => $changeType,
            'risk_level' => $riskLevel,
            'risk_meta' => $riskMeta,
            'dependencies' => array_values($dependencies),
            'generated_by' => StudioMetadataService::GENERATOR_ID,
            'studio_project_id' => $studioProjectId,
            'studio_draft_id' => $studioDraftId,
            'content_hash' => $afterHash,
            'before_hash' => $targetExists ? 'placeholder:before:target-exists' : 'placeholder:before:empty',
            'after_hash' => $afterHash,
            'target_exists' => $targetExists,
            'drift_status' => $driftStatus,
            'drift_interpretation' => $driftInterpretation,
            'diff_status' => $diffStatus,
            'diff_summary' => $diffSummary,
            'human_diff_summary' => $diffSummary,
            'machine_diff_summary' => $machineDiffSummary,
            'human_summary' => $summary,
            'machine_summary' => $machineSummary,
        ];
    }

    /**
     * @param array<int,array<string,mixed>> $artifacts
     * @param array<int,array<string,mixed>> $dependencyChecks
     * @param array<int,array<string,mixed>> $conflictChecks
     * @param array<int,array<string,mixed>> $driftChecks
     * @return array<string,array<int,string>>
     */
    private static function summaryGroups(array $artifacts, array $dependencyChecks, array $conflictChecks, array $driftChecks): array
    {
        $groups = [
            'added_artifacts' => [],
            'changed_artifacts' => [],
            'noop_artifacts' => [],
            'conflicts' => [],
            'blocked_items' => [],
            'ownership_warnings' => [],
            'drift_warnings' => [],
        ];

        foreach ($artifacts as $artifact) {
            $summary = (string)($artifact['artifact_id'] ?? '') . ' -> ' . (string)($artifact['target_path'] ?? '');
            $changeType = (string)($artifact['change_type'] ?? '');
            if ($changeType === 'create') {
                $groups['added_artifacts'][] = $summary;
            } elseif ($changeType === 'update') {
                $groups['changed_artifacts'][] = $summary;
            } elseif ($changeType === 'noop') {
                $groups['noop_artifacts'][] = $summary;
            } elseif ($changeType === 'conflict') {
                $groups['conflicts'][] = $summary;
            }

            if ((string)($artifact['risk_level'] ?? '') === 'blocked') {
                $groups['blocked_items'][] = $summary;
            }
            if ((string)($artifact['ownership_scope'] ?? 'unknown') !== 'managed') {
                $groups['ownership_warnings'][] = $summary . ' ownership=' . (string)($artifact['ownership_scope'] ?? 'unknown');
            }
            if ((string)($artifact['drift_status'] ?? 'unknown') !== 'clean') {
                $groups['drift_warnings'][] = $summary . ' drift=' . (string)($artifact['drift_status'] ?? 'unknown');
            }
        }

        foreach ([$dependencyChecks, $conflictChecks, $driftChecks] as $checkSet) {
            foreach ($checkSet as $check) {
                if (!empty($check['pass'])) {
                    continue;
                }
                $groups['conflicts'][] = (string)($check['check_key'] ?? 'check') . ': ' . (string)($check['summary'] ?? '');
            }
        }

        return $groups;
    }

    private static function normalizeConflicts(array $conflicts): array
    {
        $grouped = [];
        $total = 0;

        foreach ($conflicts as $conflict) {
            if (!is_array($conflict) || !empty($conflict['pass'])) {
                continue;
            }

            $total++;
            $type = self::conflictType((string)($conflict['check_key'] ?? 'unknown_conflict'));
            $artifactId = (string)($conflict['artifact_id'] ?? '');
            if (!isset($grouped[$type])) {
                $grouped[$type] = [
                    'type' => $type,
                    'count' => 0,
                    'artifacts' => [],
                ];
            }
            if ($artifactId !== '' && !in_array($artifactId, $grouped[$type]['artifacts'], true)) {
                $grouped[$type]['artifacts'][] = $artifactId;
            }
        }

        foreach ($grouped as &$group) {
            $group['count'] = count($group['artifacts']);
        }
        unset($group);

        ksort($grouped);

        return [
            'total_instances' => $total,
            'unique_conflicts' => count($grouped),
            'grouped' => array_values($grouped),
        ];
    }

    /**
     * @param array<int,array<string,mixed>> $artifacts
     * @param array<int,array<string,mixed>> $dependencyChecks
     * @param array<int,array<string,mixed>> $conflictChecks
     * @param array<int,array<string,mixed>> $driftChecks
     * @return array<string,mixed>
     */
    private static function compileSnapshot(
        string $studioProjectId,
        string $studioDraftId,
        array $artifacts,
        array $dependencyChecks,
        array $conflictChecks,
        array $driftChecks
    ): array {
        $bundleSeed = [
            'schema_version' => 'studio.compile-plan.v1',
            'generated_by' => StudioMetadataService::GENERATOR_ID,
            'studio_project_id' => $studioProjectId,
            'studio_draft_id' => $studioDraftId,
            'artifacts' => array_map(static fn(array $artifact): array => [
                'artifact_id' => (string)($artifact['artifact_id'] ?? ''),
                'artifact_type' => (string)($artifact['artifact_type'] ?? ''),
                'target_path' => (string)($artifact['target_path'] ?? ''),
                'change_type' => (string)($artifact['change_type'] ?? ''),
                'risk_level' => (string)($artifact['risk_level'] ?? ''),
                'drift_status' => (string)($artifact['drift_status'] ?? ''),
                'after_hash' => (string)($artifact['after_hash'] ?? ''),
            ], $artifacts),
        ];
        $bundleHash = 'placeholder:bundle:' . substr(hash('sha256', (string)json_encode($bundleSeed, JSON_UNESCAPED_SLASHES)), 0, 24);

        return [
            'schema_version' => 'studio.compile-plan.v1',
            'compile_id' => 'compile:' . substr(sha1($bundleHash), 0, 16),
            'bundle_hash' => $bundleHash,
            'artifact_count' => count($artifacts),
            'dependency_check_count' => count($dependencyChecks),
            'conflict_check_count' => count($conflictChecks),
            'drift_check_count' => count($driftChecks),
            'generated_at' => 'deterministic:dry-run-not-persisted',
        ];
    }

    /** @param array<int,array<string,mixed>> $artifacts */
    private static function dependencyChecks(array $artifacts, string $appKey, string $moduleKey): array
    {
        $ids = array_fill_keys(array_map(static fn(array $artifact): string => (string)$artifact['artifact_id'], $artifacts), true);
        $checks = [
            self::dependencyCheck('module_requires_app', $appKey !== '', 'Module layer requires app metadata.'),
            self::dependencyCheck('view_requires_module', $moduleKey !== '', 'View layer requires module metadata.'),
            self::dependencyCheck('navigation_requires_route_view', self::hasType($artifacts, 'route') && self::hasType($artifacts, 'view'), 'Navigation requires route and view targets.'),
            self::dependencyCheck('permission_requires_surface_view_action', self::hasType($artifacts, 'view') && self::hasType($artifacts, 'permission'), 'Permission requires view/action target metadata.'),
            self::dependencyCheck('package_manifest_requires_app_module', $appKey !== '' && $moduleKey !== '', 'Package manifest requires app and module metadata.'),
        ];

        foreach ($artifacts as $artifact) {
            foreach ((array)($artifact['dependencies'] ?? []) as $dependencyId) {
                $checks[] = self::dependencyCheck(
                    'artifact_dependency:' . (string)$artifact['artifact_id'],
                    isset($ids[(string)$dependencyId]),
                    'Artifact dependency ' . (string)$dependencyId . ' is declared.'
                );
            }
        }

        return $checks;
    }

    /** @param array<int,array<string,mixed>> $artifacts */
    private static function conflictChecks(array $artifacts, string $appKey, string $moduleKey): array
    {
        $checks = [];
        foreach ($artifacts as $artifact) {
            $type = (string)($artifact['artifact_type'] ?? '');
            $targetPath = (string)($artifact['target_path'] ?? '');
            $checks[] = self::conflictCheck('target_path_exists', !(bool)($artifact['target_exists'] ?? false), $artifact, 'Target path already exists.');
            $checks[] = self::conflictCheck('unsafe_target_path', self::isSafeTargetPath($targetPath), $artifact, 'Target path is safe and inside an allowed dry-run root.');
            $checks[] = self::conflictCheck('unsupported_artifact_type', in_array($type, StudioMetadataService::ARTIFACT_TYPES, true), $artifact, 'Artifact type is supported.');
            $checks[] = self::conflictCheck('target_owned_by_declared_scope', StudioMetadataService::targetOwnedByScope($targetPath, $appKey, $moduleKey), $artifact, 'Target path stays inside declared app/module ownership.');
            $checks[] = self::conflictCheck('missing_dependency', empty(array_filter((array)($artifact['dependencies'] ?? []), static fn($dep): bool => trim((string)$dep) === '')), $artifact, 'Dependencies are explicit.');
            $checks[] = self::conflictCheck('ownership_scope_managed', (string)($artifact['ownership_scope'] ?? 'unknown') === 'managed', $artifact, 'Artifact has managed Studio ownership scope.');
            $checks[] = self::conflictCheck('unmanaged_target', (string)($artifact['ownership_scope'] ?? '') !== 'unmanaged', $artifact, 'Target is not an unmanaged user-editable artifact.');
            $checks[] = self::conflictCheck('external_artifact', (string)($artifact['ownership_scope'] ?? '') !== 'external', $artifact, 'Target is not owned by another app/module scope.');
            $checks[] = self::conflictCheck('modified_generated_artifact', (string)($artifact['drift_status'] ?? '') !== 'modified', $artifact, 'Generated artifact is not modified from Studio ownership metadata.');
        }

        return $checks;
    }

    /** @param array<int,array<string,mixed>> $artifacts */
    private static function driftChecks(array $artifacts): array
    {
        $checks = [];
        foreach ($artifacts as $artifact) {
            $status = (string)($artifact['drift_status'] ?? 'unknown');
            $checks[] = [
                'check_key' => 'drift_status',
                'artifact_id' => (string)($artifact['artifact_id'] ?? ''),
                'target_path' => (string)($artifact['target_path'] ?? ''),
                'pass' => $status === 'clean',
                'status' => $status,
                'summary' => self::driftSummary($status),
            ];
        }

        return $checks;
    }

    /** @param array<string,mixed> $artifact */
    private static function conflictCheck(string $key, bool $pass, array $artifact, string $summary): array
    {
        return [
            'check_key' => $key,
            'artifact_id' => (string)($artifact['artifact_id'] ?? ''),
            'target_path' => (string)($artifact['target_path'] ?? ''),
            'pass' => $pass,
            'status' => $pass ? 'pass' : 'conflict',
            'summary' => $summary,
        ];
    }

    private static function conflictType(string $checkKey): string
    {
        return match ($checkKey) {
            'target_owned_by_declared_scope', 'ownership_scope_managed', 'external_artifact' => 'ownership_conflict',
            'target_path_exists', 'modified_generated_artifact', 'unmanaged_target' => 'drift_conflict',
            'unsafe_target_path' => 'unsafe_target_path',
            'unsupported_artifact_type' => 'unsupported_artifact_type',
            'missing_dependency' => 'missing_dependency',
            default => $checkKey !== '' ? $checkKey : 'unknown_conflict',
        };
    }

    private static function dependencyCheck(string $key, bool $pass, string $summary): array
    {
        return [
            'check_key' => $key,
            'pass' => $pass,
            'status' => $pass ? 'pass' : 'missing_dependency',
            'summary' => $summary,
        ];
    }

    private static function diffStatus(
        bool $safeTarget,
        bool $supported,
        bool $targetExists,
        string $ownershipScope,
        string $driftStatus,
        bool $missingDependency
    ): string {
        if (!$safeTarget || !$supported || $ownershipScope === 'external' || $missingDependency || in_array($driftStatus, ['conflict', 'modified', 'unmanaged', 'external'], true)) {
            return 'conflict-ready';
        }
        if ($targetExists || $driftStatus === 'unknown') {
            return 'unavailable';
        }

        return 'pending';
    }

    private static function diffSummary(string $changeType, string $driftStatus, string $ownershipScope, bool $targetExists): string
    {
        if ($changeType === 'conflict') {
            return 'Diff preview requires human review because ownership or drift checks found a conflict.';
        }
        if ($targetExists) {
            return 'Target exists; future diff preview must compare the current target with the planned artifact.';
        }
        if ($ownershipScope === 'managed' && $driftStatus === 'clean') {
            return 'New managed artifact target is ready for future diff preview.';
        }

        return 'Diff preview metadata is available, but visual diff remains locked for a later phase.';
    }

    private static function driftStatus(
        bool $targetExists,
        bool $safeTarget,
        bool $supported,
        string $ownershipScope,
        string $customizationZone
    ): string {
        if (!$safeTarget || !$supported) {
            return 'conflict';
        }
        if ($ownershipScope === 'external') {
            return 'external';
        }
        if ($ownershipScope === 'unmanaged') {
            return 'unmanaged';
        }
        if (!$targetExists) {
            return 'clean';
        }
        if (in_array($customizationZone, ['generated', 'protected'], true)) {
            return 'modified';
        }

        return 'unknown';
    }

    private static function driftSummary(string $status): string
    {
        return match ($status) {
            'clean' => 'No existing target or ownership drift detected.',
            'modified' => 'Generated or protected target already exists and needs human diff review.',
            'external' => 'Target path is outside the declared app/module ownership scope.',
            'conflict' => 'Target cannot be classified because path or artifact type is blocked.',
            'unmanaged' => 'Target exists in a user-editable zone without Studio ownership metadata.',
            default => 'Drift status is unknown until ownership metadata is available.',
        };
    }

    private static function escalatedRiskLevel(
        string $type,
        bool $safeTarget,
        bool $supported,
        string $ownershipScope,
        string $driftStatus,
        bool $missingDependency
    ): string {
        if (!$safeTarget || !$supported || $missingDependency || $ownershipScope === 'external' || $driftStatus === 'conflict') {
            return 'blocked';
        }
        if ($ownershipScope === 'unmanaged' || $driftStatus === 'unmanaged' || $driftStatus === 'modified') {
            return 'blocked';
        }
        if ($ownershipScope === 'unknown' || $driftStatus === 'unknown') {
            return 'high';
        }

        return self::defaultRiskLevel($type);
    }

    /** @param array<int,string> $dependencyTypes */
    private static function hasMissingRequiredDraftDependency(string $type, array $dependencyTypes, string $appKey, string $moduleKey): bool
    {
        if (in_array('app', $dependencyTypes, true) && $appKey === '') {
            return true;
        }
        if (in_array('module', $dependencyTypes, true) && $moduleKey === '') {
            return true;
        }

        return $type === 'package_manifest' && ($appKey === '' || $moduleKey === '');
    }

    /** @param array<int,array<string,mixed>> $artifacts */
    private static function hasType(array $artifacts, string $type): bool
    {
        foreach ($artifacts as $artifact) {
            if (($artifact['artifact_type'] ?? '') === $type) {
                return true;
            }
        }

        return false;
    }

    private static function isSafeTargetPath(string $targetPath): bool
    {
        if ($targetPath === '' || str_starts_with($targetPath, '/') || str_contains($targetPath, '\\') || str_contains($targetPath, '..')) {
            return false;
        }

        return str_starts_with($targetPath, 'apps/') || str_starts_with($targetPath, 'packages/dry-run/');
    }

    private static function ownershipScope(
        string $targetPath,
        string $type,
        string $appKey,
        string $moduleKey,
        bool $safeTarget,
        bool $supported,
        bool $targetExists
    ): string {
        if (!$safeTarget || !$supported) {
            return 'unknown';
        }
        if (!StudioMetadataService::targetOwnedByScope($targetPath, $appKey, $moduleKey)) {
            return 'external';
        }
        if ($targetExists && in_array(StudioMetadataService::customizationZone($type, $safeTarget, $supported), ['user_editable'], true)) {
            return 'unmanaged';
        }

        return 'managed';
    }

    private static function riskMeta(
        string $type,
        string $riskLevel,
        bool $safeTarget,
        bool $supported,
        string $ownershipScope,
        string $driftStatus,
        bool $missingDependency
    ): array {
        $reasons = [];
        $addReason = static function (array &$items, string $level, string $reason): void {
            $items[] = [
                'risk_level' => strtoupper($level),
                'risk_score' => StudioMetadataService::riskScore($level),
                'reason' => $reason,
            ];
        };

        $addReason($reasons, $riskLevel, 'artifact_type:' . $type);
        if (!$safeTarget) {
            $addReason($reasons, 'blocked', 'unsafe_path');
        }
        if (!$supported) {
            $addReason($reasons, 'blocked', 'blocked_artifact_type');
        }
        if ($missingDependency) {
            $addReason($reasons, 'blocked', 'missing_dependency');
        }
        if ($ownershipScope === 'external') {
            $addReason($reasons, 'blocked', 'ownership_conflict');
        }
        if ($ownershipScope === 'unmanaged') {
            $addReason($reasons, 'blocked', 'unmanaged_target');
        }
        if ($driftStatus === 'modified') {
            $addReason($reasons, 'blocked', 'modified_generated_artifact');
        }
        if ($driftStatus === 'external') {
            $addReason($reasons, 'blocked', 'external_artifact');
        }
        if ($driftStatus === 'conflict') {
            $addReason($reasons, 'blocked', 'drift_conflict');
        }
        if ($ownershipScope === 'unknown' || $driftStatus === 'unknown') {
            $addReason($reasons, 'high', 'unknown_ownership_or_drift');
        }

        usort($reasons, static fn(array $a, array $b): int => (int)($b['risk_score'] ?? 0) <=> (int)($a['risk_score'] ?? 0));
        $dominant = is_array($reasons[0] ?? null) ? $reasons[0] : ['risk_level' => strtoupper($riskLevel), 'risk_score' => StudioMetadataService::riskScore($riskLevel), 'reason' => 'artifact_type:' . $type];

        return [
            'risk_level' => (string)$dominant['risk_level'],
            'risk_score' => (int)$dominant['risk_score'],
            'dominant_reason' => (string)$dominant['reason'],
            'reasons' => $reasons,
        ];
    }

    private static function surfaceArtifactType(string $moduleTemplate): string
    {
        return $moduleTemplate === 'queue_workflow_module' ? 'workflow_surface' : 'dashboard_surface';
    }

private static function defaultRiskLevel(string $type): string
    {
        return match ($type) {
            'navigation', 'translation' => 'low',
            'controller', 'service', 'permission', 'route', 'migration_file' => 'high',
            'package_manifest' => 'blocked',
            default => 'medium',
        };
    }
}
