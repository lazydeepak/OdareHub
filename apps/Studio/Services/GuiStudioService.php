<?php

declare(strict_types=1);

namespace Apps\Studio\Services;

/**
 * Responsibility: Studio GUI orchestration facade: loads templates, maps and decodes structured editor payloads, validates flow modes, computes structured diffs, escalates risk and builds migration plans.
 * Layer: Apps\Studio\Services
 * Dependencies: No file-level imports; collaborators are resolved inline.
 * Key Side Effects: Reads request input, performs file I/O, renders views and encodes/decodes JSON.
 */

final class GuiStudioService
{
    /** @param array<string,mixed> $bundle @return array<string,mixed> */
    public static function validateBundle(array $bundle): array
    {
        return StudioValidationService::validateBundle($bundle);
    }
    private static function generatedKey(string $value): string
    {
        return StudioMetadataService::generatedKey($value);
    }

    /**
     * @param array<int,array<string,mixed>> $tasks
     * @return array<string,mixed>
     */
    public static function computeNextBestAction(string $dashboardType, array $tasks): array
    {
        return StudioNextActionService::computeNextBestAction($dashboardType, $tasks);
    }
    /** @param array<string,mixed> $compilePlan @return array<string,mixed> */
    public static function buildDiffViewModel(array $compilePlan): array
    {
        return StudioDiffViewModelService::buildDiffViewModel($compilePlan);
    }
    private static function displayName(string $key): string
    {
        return StudioMetadataService::displayName($key);
    }

    private static function riskScore(string $riskLevel): int
    {
        return GuiStudioGeneratedApplyPlanService::riskScore($riskLevel);
    }

    /** @param array<string,array<string,mixed>> $decoded @return array<string,mixed> */
    public static function buildCompilePlan(array $decoded): array
    {
        return StudioCompilePlanService::buildCompilePlan($decoded);
    }
    public const APPLY_MODE = 'simulation'; // disabled | simulation | real

    private const FIRST_APPLY_GENERATOR_ID = 'erp_app_studio.first_apply.v1';
    private const TEMPLATE_VERSION = StudioMetadataService::TEMPLATE_VERSION;
    private const GENERATED_ROOT = 'apps/Generated';
    private const GENERATED_TMP_ROOT = 'apps/Generated/tmp';
    private const APPSTUDIO_STORAGE_ROOT = 'storage/appstudio';
    private const APPSTUDIO_SNAPSHOT_SCHEMA = 'studio.generated-snapshot.v1';
    private const APPSTUDIO_APPLY_LOG_SCHEMA = 'studio.apply-log-entry.v1';
    private const APPSTUDIO_APPS_REGISTRY_SCHEMA = 'studio.apps-registry.v1';
    /** @var array<int,string> */
    private const GENERATED_APP_STATUSES = ['installed', 'enabled', 'disabled', 'removed'];
    /** @var array<int,string> */
    private const FIRST_APPLY_TEMPLATES = [
        'business_app',
        'system_app',
        'crud_module',
        'dashboard_module',
        'queue_workflow_module',
        'table_view',
        'form_view',
        'detail_view',
        'navigation_entry',
    ];
    /** @var array<int,string> */
    private const ARTIFACT_TYPES = StudioMetadataService::ARTIFACT_TYPES;

    /** @return array<string,string> */
    public static function loadTemplates(): array
    {
        return StudioMetadataService::loadTemplates();
    }

    /** @param array<string,mixed> $post @return array<string,string> */
    public static function mapStructuredEditorPayload(array $post): array
    {
        return GuiStudioStructuredDiffService::mapStructuredEditorPayload($post);
    }
    /** @param array<string,string> $payload @return array<string,array<string,mixed>> */
    public static function decodeStructuredBundlePayload(array $payload): array
    {
        return GuiStudioStructuredDiffService::decodeStructuredBundlePayload($payload);
    }
    /**
     * @param array<string,mixed> $post
     * @param array<string,array<string,mixed>> $fallbackCurrentBundle
     * @return array<string,array<string,mixed>>
     */
    public static function resolveStructuredPreviousBundle(array $post, array $fallbackCurrentBundle): array
    {
        return GuiStudioStructuredDiffService::resolveStructuredPreviousBundle($post, $fallbackCurrentBundle);
    }
    /**
     * @param array<string,mixed> $post
     * @return array{valid:bool,mode:string,errors:array<int,string>}
     */
    public static function validateStudioFlowMode(array $post): array
    {
        return GuiStudioStructuredDiffService::validateStudioFlowMode($post);
    }
    /**
     * @param array<string,array<string,mixed>> $previousBundle
     * @param array<string,array<string,mixed>> $currentBundle
     * @return array{changes:array<int,array{type:string,path:string,before:mixed,after:mixed,impact:string}>,summary:array{total:int,high:int,medium:int,low:int}}
     */
    public static function computeStructuredDiff(array $previousBundle, array $currentBundle): array
    {
        return GuiStudioStructuredDiffService::computeStructuredDiff($previousBundle, $currentBundle);
    }
    /**
     * @param array{changes?:array<int,array{type?:string,path?:string,impact?:string}>} $changeIntelligence
     * @param array<string,mixed> $input
     * @return array{requires_escalation:bool,triggers:array<int,string>,reason:string,risk_acknowledged:bool,valid:bool,errors:array<int,string>}
     */
    public static function buildStructuredRiskEscalation(array $changeIntelligence, array $input = []): array
    {
        return GuiStudioStructuredDiffService::buildStructuredRiskEscalation($changeIntelligence, $input);
    }
    /**
     * @param array{changes?:array<int,array{type?:string,path?:string,before?:mixed,after?:mixed,impact?:string}>} $diff
     * @return array<int,array{action:string,field:string,strategy:string,risk:string}>
     */
    public static function buildMigrationPlan(array $diff): array
    {
        return GuiStudioStructuredDiffService::buildMigrationPlan($diff);
    }
    /**
     * @param array<string,array<string,mixed>> $bundle
     * @return array<string,mixed>
     */
    public static function buildDependencyGraph(array $bundle): array
    {
        return GuiStudioStructuredDiffService::buildDependencyGraph($bundle);
    }
    /**
     * @param array{changes?:array<int,array{type?:string,path?:string,before?:mixed,after?:mixed,impact?:string}>} $diff
     * @param array<string,mixed> $graph
     * @return array<int,array<string,mixed>>
     */
    public static function computeImpact(array $diff, array $graph): array
    {
        return GuiStudioStructuredDiffService::computeImpact($diff, $graph);
    }
    /**
     * @param array<int,array<string,mixed>> $impactAnalysis
     * @param array<string,mixed> $input
     * @return array{requires_acknowledgment:bool,has_high_impact:bool,confirmed:bool,acknowledged:bool,valid:bool,errors:array<int,string>}
     */
    public static function validateImpactAcknowledgment(array $impactAnalysis, array $input = []): array
    {
        return GuiStudioStructuredDiffService::validateImpactAcknowledgment($impactAnalysis, $input);
    }
    /**
     * @param array<string,array<string,mixed>> $previousBundle
     * @param array<string,array<string,mixed>> $currentBundle
     * @param array{changes?:array<int,array{type?:string,path?:string,before?:mixed,after?:mixed,impact?:string}>} $diff
     * @return array<string,mixed>
     */
    public static function simulateFutureState(array $previousBundle, array $currentBundle, array $diff): array
    {
        return GuiStudioStructuredDiffService::simulateFutureState($previousBundle, $currentBundle, $diff);
    }
    /**
     * @param array<string,mixed> $simulationPreview
     * @param array<string,mixed> $input
     * @return array{requires_override:bool,has_broken_views:bool,override:bool,reason:string,valid:bool,errors:array<int,string>}
     */
    public static function validateSimulationOverride(array $simulationPreview, array $input = []): array
    {
        return GuiStudioStructuredDiffService::validateSimulationOverride($simulationPreview, $input);
    }
    /**
     * @param array<int,array{strategy?:string}> $migrationPlan
     * @param array<string,mixed> $input
     * @return array{requires_override:bool,has_destructive:bool,override:bool,reason:string,valid:bool,errors:array<int,string>}
     */
    public static function validateMigrationPlanOverride(array $migrationPlan, array $input = []): array
    {
        return GuiStudioStructuredDiffService::validateMigrationPlanOverride($migrationPlan, $input);
    }
    /** @return array<string,mixed> */
    public static function studioProjectModel(): array
    {
        return StudioMetadataService::studioProjectModel();
    }

    /** @return array<int,array<string,mixed>> */
    public static function templateLibrary(): array
    {
        return StudioMetadataService::templateLibrary();
    }

    /** @return array<int,array{key:string,label:string,status:string,implemented:bool}> */
    public static function draftLifecycle(): array
    {
        return StudioMetadataService::draftLifecycle();
    }

    /** @return array<int,string> */
    public static function artifactTypes(): array
    {
        return self::ARTIFACT_TYPES;
    }

    /**
     * Artifact kinds that can be loaded into the Studio editor (loadable affordance).
     * All other known kinds are inspect-only.
     */
    public const LOADABLE_KINDS = ['app', 'module', 'view', 'dashboard'];

    /**
     * Resolve the normalized artifact kind from a library node array.
     *
     * @param array{type?:string,id?:string} $node
     * @return string One of: 'app'|'module'|'view'|'dashboard'|'nav'|'route'|'unknown'
     */
    public static function resolveArtifactKindFromNode(array $node): string
    {
        $typeRaw = strtolower(trim((string)($node['type'] ?? '')));
        $idRaw   = strtolower(trim((string)($node['id'] ?? '')));

        if ($typeRaw === 'dashboard' || str_starts_with($idRaw, 'dashboard:')) {
            return 'dashboard';
        }
        if (str_starts_with($idRaw, 'nav:') || str_contains($typeRaw, 'nav')) {
            return 'nav';
        }
        if (str_starts_with($idRaw, 'route:') || str_starts_with($idRaw, 'route_file:') || str_contains($typeRaw, 'route')) {
            return 'route';
        }
        if (str_starts_with($idRaw, 'module:') || str_contains($typeRaw, 'module')) {
            return 'module';
        }
        if (str_starts_with($idRaw, 'app:') || $typeRaw === 'app') {
            return 'app';
        }
        return 'view';
    }

    /**
     * Return the library_kind string ('views'|'modules'|'routes') for a resolved artifact kind and node id.
     *
     * @param string $artifactKind Result of resolveArtifactKindFromNode()
     * @param string $nodeId       Raw node id (lowercase)
     */
    public static function resolveLibraryKind(string $artifactKind, string $nodeId = ''): string
    {
        if ($artifactKind === 'route' || $artifactKind === 'nav' || str_contains($nodeId, '/apps/')) {
            return 'routes';
        }
        if ($artifactKind === 'module') {
            return 'modules';
        }
        return 'views';
    }

    /**
     * Return true when an artifact kind is loadable into the Studio editor.
     */
    public static function isArtifactKindLoadable(string $artifactKind): bool
    {
        return in_array($artifactKind, self::LOADABLE_KINDS, true);
    }







    /** @param array<string,mixed> $input @return array<string,mixed> */
    public static function buildApprovalPayload(array $compilePlan, array $input, array $changeIntelligence = [], array $migrationPlan = [], array $impactAnalysis = [], array $simulationPreview = []): array
    {
        return GuiStudioApprovalSnapshotService::buildApprovalPayload($compilePlan, $input, $changeIntelligence, $migrationPlan, $impactAnalysis, $simulationPreview);
    }

    /** @return array{valid:bool,errors:array<int,string>} */
    public static function validateApproval(array $approvalPayload): array
    {
        return GuiStudioApprovalSnapshotService::validateApproval($approvalPayload);
    }

    /** @return array{total_artifacts:int,high_risk_count:int,blocked_count:int,decision:string} */
    public static function summarizeApproval(array $approvalPayload): array
    {
        return GuiStudioApprovalSnapshotService::summarizeApproval($approvalPayload);
    }

    /** @return array<string,mixed> */
    public static function buildSnapshot(array $compilePlan, array $approvalPayload): array
    {
        return GuiStudioApprovalSnapshotService::buildSnapshot($compilePlan, $approvalPayload);
    }

    /** @param array<string,mixed> $snapshot @return array<int,string> */
    private static function publishGatePreconditionFailures(array $snapshot): array
    {
        return GuiStudioApprovalSnapshotService::publishGatePreconditionFailures($snapshot);
    }

    /** @return array<string,mixed> */
    public static function simulateExecution(array $snapshot): array
    {
        return GuiStudioApprovalSnapshotService::simulateExecution($snapshot);
    }

    /** @return array{total_artifacts:int,approved:bool,high_risk:int,blocked:int,hash:string} */
    public static function summarizeSnapshot(array $snapshot): array
    {
        return GuiStudioApprovalSnapshotService::summarizeSnapshot($snapshot);
    }

    /** @param array<int,array<string,mixed>> $results @return array{total:int,ok:int,skipped:int,blocked:int} */
    public static function summarizeExecution(array $results): array
    {
        return GuiStudioApprovalSnapshotService::summarizeExecution($results);
    }

    /** @return array{action:string,reason:string} */
    private static function determineExecutionAction(array $artifact): array
    {
        return GuiStudioApprovalSnapshotService::determineExecutionAction($artifact);
    }

    private static function computeSnapshotHash(array $snapshot): string
    {
        return GuiStudioApprovalSnapshotService::computeSnapshotHash($snapshot);
    }

    private static function studlyPathSegment(string $value): string
    {
        return StudioMetadataService::studlyPathSegment($value);
    }



    private static function artifactId(string $type, string $appKey, string $moduleKey, string $targetPath): string
    {
        return GuiStudioGeneratedApplyPlanService::artifactId($type, $appKey, $moduleKey, $targetPath);
    }











    /** @return array<string,mixed> */
    private static function approvalArtifactSummary(array $artifact): array
    {
        return GuiStudioApprovalSnapshotService::approvalArtifactSummary($artifact);
    }

    private static function approvalId(string $compileId, string $approvedBy, string $decision, string $reason): string
    {
        return GuiStudioApprovalSnapshotService::approvalId($compileId, $approvedBy, $decision, $reason);
    }

    private static function previewUuid(string $seed): string
    {
        return GuiStudioApprovalSnapshotService::previewUuid($seed);
    }

    private static function uuidFromHash(string $hash): string
    {
        return GuiStudioApprovalSnapshotService::uuidFromHash($hash);
    }

















































    /** @param array<string,array<string,mixed>> $decoded */
    private static function inferAppTemplate(array $decoded): string
    {
        return GuiStudioGeneratedApplyPlanService::inferAppTemplate($decoded);
    }

    /** @param array<string,array<string,mixed>> $decoded */
    private static function inferModuleTemplate(array $decoded): string
    {
        return GuiStudioGeneratedApplyPlanService::inferModuleTemplate($decoded);
    }

    /** @param array<string,array<string,mixed>> $decoded */
    private static function inferViewTemplate(array $decoded): string
    {
        return GuiStudioGeneratedApplyPlanService::inferViewTemplate($decoded);
    }

    /** @param array<string,array<string,mixed>> $decoded @return array<string,mixed> */
    public static function buildGeneratedApplyPlan(array $decoded): array
    {
        return GuiStudioGeneratedApplyPlanService::buildGeneratedApplyPlan($decoded);
    }

    /** @param array<string,mixed> $snapshot @param array<string,array<string,mixed>> $decoded @return array<string,mixed> */
    public static function applyGeneratedSnapshot(array $snapshot, array $decoded): array
    {
        return GuiStudioGeneratedApplyService::applyGeneratedSnapshot($snapshot, $decoded);
    }

    /** @return array<string,mixed> */
    public static function rollbackGeneratedSnapshot(string $compileId): array
    {
        return GuiStudioGeneratedApplyService::rollbackGeneratedSnapshot($compileId);
    }

    /** @return array<int,array<string,mixed>> */
    public static function generatedModuleDefinitions(bool $enabledOnly = true): array
    {
        return GuiStudioGeneratedRuntimeReadService::generatedModuleDefinitions($enabledOnly);
    }

    /** @return array<string,mixed>|null */
    public static function generatedModuleDefinitionByKeys(string $appKey, string $moduleKey, bool $enabledOnly = true): ?array
    {
        return GuiStudioGeneratedRuntimeReadService::generatedModuleDefinitionByKeys($appKey, $moduleKey, $enabledOnly);
    }

    /** @param array<string,mixed> $user */
    public static function resolveGeneratedRuntimeRole(array $user): string
    {
        return GuiStudioGeneratedRuntimeReadService::resolveGeneratedRuntimeRole($user);
    }

    /** @return array<string,mixed> */
    public static function generatedRuntimeWorkflow(array $module = []): array
    {
        return GuiStudioGeneratedRuntimeReadService::generatedRuntimeWorkflow($module);
    }

    public static function generatedRuntimeCanEdit(string $runtimeRole): bool
    {
        return GuiStudioGeneratedRuntimeReadService::generatedRuntimeCanEdit($runtimeRole);
    }

    /** @return array<int,string> */
    public static function generatedRuntimeAllowedTransitions(string $runtimeRole, string $fromStatus): array
    {
        return GuiStudioGeneratedRuntimeReadService::generatedRuntimeAllowedTransitions($runtimeRole, $fromStatus);
    }

    /**
     * Build runtime layout/components contract for generated module execution pages.
     *
     * @param array<string,mixed> $module
     * @param array<string,mixed> $runtimeData
     * @return array<string,mixed>
     */
    public static function generatedRuntimeContract(array $module, array $runtimeData): array
    {
        return GuiStudioGeneratedRuntimeReadService::generatedRuntimeContract($module, $runtimeData);
    }

    /** @return array<string,array<string,mixed>> */
    public static function loadGeneratedAppRegistry(): array
    {
        return GuiStudioApplyExecutionService::loadGeneratedAppRegistry();
    }

    /** @return array<int,array<string,mixed>> */
    public static function generatedAppLifecycleEntries(): array
    {
        return GuiStudioGeneratedRuntimeReadService::generatedAppLifecycleEntries();
    }

    /** @return array<int,array<string,mixed>> */
    public static function listGeneratedAppsWithModules(): array
    {
        return GuiStudioGeneratedRuntimeReadService::listGeneratedAppsWithModules();
    }

    /** @return array<string,mixed>|null */
    public static function loadGeneratedModuleDefinition(string $appKey, string $moduleKey): ?array
    {
        return GuiStudioGeneratedRuntimeReadService::loadGeneratedModuleDefinition($appKey, $moduleKey);
    }

    /** @param array<string,mixed> $module @param array<string,mixed> $query @return array<string,mixed> */
    public static function generatedModuleRuntimeData(array $module, array $query = []): array
    {
        return GuiStudioGeneratedRuntimeReadService::generatedModuleRuntimeData($module, $query);
    }

    /** @param array<string,mixed> $module @param array<string,mixed> $post @param array<string,mixed> $context @return array<string,mixed> */
    public static function handleGeneratedModuleSubmission(array $module, array $post, array $context = []): array
    {
        $appKey = self::generatedKey((string)($module['app_key'] ?? ''));
        $moduleKey = self::generatedKey((string)($module['module_key'] ?? ''));
        $runtimeRole = strtolower(trim((string)($context['runtime_role'] ?? 'read_only')));
        $runtimeActor = self::safeGeneratedAuditActor((string)($context['runtime_actor'] ?? 'system'));
        $action = self::generatedKey((string)($post['runtime_action'] ?? ''));
        $fields = self::normalizeGeneratedFields(is_array($module['fields'] ?? null) ? $module['fields'] : []);
        if ($appKey === '' || $moduleKey === '' || $fields === []) {
            return ['ok' => false, 'message' => 'generated_module_not_editable'];
        }

        if ($action === 'workflow_transition') {
            return self::applyGeneratedWorkflowTransition($appKey, $moduleKey, $post, $runtimeRole, $runtimeActor);
        }

        if (!self::generatedRuntimeCanEdit($runtimeRole)) {
            return ['ok' => false, 'message' => 'runtime_read_only'];
        }

        $provider = self::generatedModuleProvider($module);
        if ($provider !== null) {
            $result = $provider::save($post);
            if (!empty($result['ok'])) {
                self::ensureGeneratedWorkflowStatusForRecord($appKey, $moduleKey, (string)($result['row_id'] ?? ''));
            }
            return $result;
        }

        $rows = self::loadGeneratedModuleRows($appKey, $moduleKey);
        $rowId = self::generatedRecordId((string)($post['row_id'] ?? ''));
        $row = $rowId !== '' ? self::findGeneratedModuleRow($rows, $rowId) : [];
        $row['id'] = $rowId !== '' ? $rowId : self::previewUuid('generated-row:' . $appKey . ':' . $moduleKey . ':' . microtime(true));
        $row['updated_at'] = gmdate('c');
        if (!isset($row['created_at'])) {
            $row['created_at'] = gmdate('c');
        }
        $row['status'] = self::normalizeGeneratedWorkflowStatus((string)($row['status'] ?? 'draft'));
        $row['history'] = self::normalizeGeneratedWorkflowHistory($row['history'] ?? []);

        $errors = [];
        foreach ($fields as $field) {
            $key = (string)($field['key'] ?? '');
            if ($key === '') {
                continue;
            }
            $value = trim((string)($post[$key] ?? ''));
            if ($key === 'status') {
                continue;
            }
            if (!empty($field['required']) && $value === '') {
                $errors[] = 'missing_' . $key;
            }
            if ((string)($field['type'] ?? '') === 'integer') {
                $row[$key] = $value === '' ? '' : (string)max(0, (int)$value);
                continue;
            }
            if ((string)($field['type'] ?? '') === 'select') {
                $options = array_map('strval', (array)($field['options'] ?? []));
                $row[$key] = in_array($value, $options, true) ? $value : (string)($options[0] ?? '');
                continue;
            }
            $row[$key] = self::safeGeneratedCellValue($value);
        }
        if ($errors !== []) {
            return ['ok' => false, 'message' => implode(',', array_values(array_unique($errors)))];
        }

        $upserted = false;
        foreach ($rows as $index => $existing) {
            if ((string)($existing['id'] ?? '') === (string)$row['id']) {
                $rows[$index] = $row;
                $upserted = true;
                break;
            }
        }
        if (!$upserted) {
            $rows[] = $row;
        }

        return self::persistGeneratedModuleRows($appKey, $moduleKey, $rows)
            ? ['ok' => true, 'message' => 'generated_row_saved', 'row_id' => (string)$row['id']]
            : ['ok' => false, 'message' => 'generated_row_save_failed'];
    }

    /** @param array<string,mixed> $post @return array<string,mixed> */
    private static function applyGeneratedWorkflowTransition(string $appKey, string $moduleKey, array $post, string $runtimeRole, string $runtimeActor): array
    {
        $rowId = self::generatedRecordId((string)($post['row_id'] ?? ''));
        $targetStatus = self::normalizeGeneratedWorkflowStatus((string)($post['target_status'] ?? ''));
        if ($rowId === '' || $targetStatus === '') {
            return ['ok' => false, 'message' => 'generated_workflow_invalid_payload'];
        }

        $rows = self::loadGeneratedModuleRows($appKey, $moduleKey);
        if ($rows === []) {
            return ['ok' => false, 'message' => 'generated_workflow_row_not_found'];
        }

        $index = -1;
        $currentStatus = 'draft';
        foreach ($rows as $rowIndex => $row) {
            if (!is_array($row) || (string)($row['id'] ?? '') !== $rowId) {
                continue;
            }
            $index = (int)$rowIndex;
            $currentStatus = self::normalizeGeneratedWorkflowStatus((string)($row['status'] ?? 'draft'));
            break;
        }
        if ($index < 0) {
            return ['ok' => false, 'message' => 'generated_workflow_row_not_found'];
        }

        $workflow = self::generatedRuntimeWorkflow();
        $transitions = is_array($workflow['transitions'] ?? null) ? $workflow['transitions'] : [];
        $allowedTargets = array_values(array_filter((array)($transitions[$currentStatus] ?? []), 'is_string'));
        if (!in_array($targetStatus, $allowedTargets, true)) {
            return ['ok' => false, 'message' => 'generated_workflow_transition_invalid'];
        }

        $roleAllowedTargets = self::generatedRuntimeAllowedTransitions($runtimeRole, $currentStatus);
        if (!in_array($targetStatus, $roleAllowedTargets, true)) {
            return ['ok' => false, 'message' => 'generated_workflow_transition_unauthorized'];
        }

        $history = self::normalizeGeneratedWorkflowHistory($rows[$index]['history'] ?? []);
        $currentRow = is_array($rows[$index] ?? null) ? $rows[$index] : [];
        $enteredAtTs = self::inferGeneratedStateEnteredAt($currentRow, $currentStatus, $history);
        $nowTs = time();
        $durationSeconds = max(0, $nowTs - $enteredAtTs);
        $history[] = [
            'from_status' => $currentStatus,
            'to_status' => $targetStatus,
            'role' => strtolower(trim($runtimeRole)) !== '' ? strtolower(trim($runtimeRole)) : 'read_only',
            'timestamp' => gmdate('c'),
            'actor' => self::safeGeneratedAuditActor($runtimeActor),
            'duration_in_previous_state_seconds' => $durationSeconds,
            'duration_in_previous_state_label' => self::formatGeneratedDurationLabel($durationSeconds),
        ];

        $rows[$index]['status'] = $targetStatus;
        $rows[$index]['history'] = array_values($history);
        $rows[$index]['updated_at'] = gmdate('c');
        return self::persistGeneratedModuleRows($appKey, $moduleKey, $rows)
            ? ['ok' => true, 'message' => 'generated_workflow_transition_saved', 'row_id' => $rowId]
            : ['ok' => false, 'message' => 'generated_row_save_failed'];
    }

    private static function ensureGeneratedWorkflowStatusForRecord(string $appKey, string $moduleKey, string $rowId): void
    {
        $safeRowId = self::generatedRecordId($rowId);
        if ($safeRowId === '') {
            return;
        }

        $rows = self::loadGeneratedModuleRows($appKey, $moduleKey);
        $updated = false;
        foreach ($rows as $index => $row) {
            if (!is_array($row) || (string)($row['id'] ?? '') !== $safeRowId) {
                continue;
            }
            $normalized = self::normalizeGeneratedWorkflowStatus((string)($row['status'] ?? 'draft'));
            if ((string)($row['status'] ?? '') !== $normalized) {
                $rows[$index]['status'] = $normalized;
                $rows[$index]['updated_at'] = gmdate('c');
                $updated = true;
            }
            $history = self::normalizeGeneratedWorkflowHistory($row['history'] ?? []);
            if (($row['history'] ?? null) !== $history) {
                $rows[$index]['history'] = $history;
                $rows[$index]['updated_at'] = gmdate('c');
                $updated = true;
            }
            break;
        }

        if ($updated) {
            self::persistGeneratedModuleRows($appKey, $moduleKey, $rows);
        }
    }

    private static function generatedModuleProvider(array $module): ?string
    {
        return GuiStudioGeneratedRuntimeReadService::generatedModuleProvider($module);
    }

    /** @return array<string,mixed> */
    public static function setGeneratedAppLifecycleStatus(string $appKey, string $status): array
    {
        $appKey = self::generatedKey($appKey);
        $status = strtolower(trim($status));
        if ($appKey === '' || !in_array($status, ['enabled', 'disabled'], true)) {
            return ['ok' => false, 'status' => 'FAILED', 'message' => 'invalid_lifecycle_request'];
        }

        $registry = self::loadGeneratedAppRegistry();
        if (!isset($registry[$appKey]) || !is_array($registry[$appKey])) {
            return ['ok' => false, 'status' => 'FAILED', 'message' => 'app_not_found'];
        }
        if ($status === 'enabled' && !self::generatedAppFilesPresent($appKey, $registry[$appKey])) {
            return ['ok' => false, 'status' => 'FAILED', 'message' => 'module_files_missing'];
        }

        $registry[$appKey]['status'] = $status;
        $registry[$appKey]['updated_at'] = gmdate('c');
        $persisted = self::persistGeneratedAppRegistry($registry);
        $result = [
            'ok' => $persisted,
            'status' => $persisted ? 'UPDATED' : 'FAILED',
            'message' => $persisted ? 'lifecycle_' . $status : 'registry_write_failed',
            'app_key' => $appKey,
            'lifecycle_status' => $status,
        ];
        self::appendStructuredApplyLog('lifecycle_' . ($persisted ? $status : 'failed'), [
            'compile_id' => (string)($registry[$appKey]['current_version'] ?? ''),
            'snapshot_id' => '',
            'status' => $result['status'],
            'completed_at' => gmdate('c'),
        ], ['app_key' => $appKey, 'module_key' => implode(',', (array)($registry[$appKey]['modules'] ?? []))]);
        return $result;
    }

    /** @return array<string,mixed> */
    public static function uninstallGeneratedApp(string $appKey): array
    {
        $appKey = self::generatedKey($appKey);
        if ($appKey === '') {
            return ['ok' => false, 'status' => 'FAILED', 'message' => 'invalid_lifecycle_request'];
        }
        if (self::generatedRollbackInProgress()) {
            return ['ok' => false, 'status' => 'FAILED', 'message' => 'rollback_in_progress'];
        }

        $registry = self::loadGeneratedAppRegistry();
        if (!isset($registry[$appKey]) || !is_array($registry[$appKey])) {
            return ['ok' => false, 'status' => 'FAILED', 'message' => 'app_not_found'];
        }
        $entry = $registry[$appKey];
        $modules = is_array($entry['modules'] ?? null) ? $entry['modules'] : [];
        $preconditions = [];
        foreach ($modules as $moduleKey) {
            $relativePath = self::GENERATED_ROOT . '/' . $appKey . '/' . self::generatedKey((string)$moduleKey);
            if (!self::isSafeGeneratedLivePath($relativePath)) {
                $preconditions[] = 'unsafe_live_path';
            }
        }
        if ($preconditions !== []) {
            return ['ok' => false, 'status' => 'FAILED', 'message' => 'uninstall_blocked', 'preconditions' => array_values(array_unique($preconditions))];
        }

        $registry[$appKey]['status'] = 'disabled';
        $registry[$appKey]['updated_at'] = gmdate('c');
        if (!self::persistGeneratedAppRegistry($registry)) {
            return ['ok' => false, 'status' => 'FAILED', 'message' => 'registry_write_failed'];
        }

        $removed = [];
        foreach ($modules as $moduleKey) {
            $relativePath = self::GENERATED_ROOT . '/' . $appKey . '/' . self::generatedKey((string)$moduleKey);
            self::deleteGeneratedLiveTree($relativePath);
            $removed[] = $relativePath;
        }

        unset($registry[$appKey]);
        $persisted = self::persistGeneratedAppRegistry($registry);
        $result = [
            'ok' => $persisted,
            'status' => $persisted ? 'REMOVED' : 'FAILED',
            'message' => $persisted ? 'lifecycle_removed' : 'registry_write_failed',
            'app_key' => $appKey,
            'removed_paths' => $removed,
        ];
        self::appendStructuredApplyLog($persisted ? 'lifecycle_removed' : 'lifecycle_failed', [
            'compile_id' => (string)($entry['current_version'] ?? ''),
            'snapshot_id' => '',
            'status' => $result['status'],
            'completed_at' => gmdate('c'),
        ], ['app_key' => $appKey, 'module_key' => implode(',', $modules)]);
        return $result;
    }

    /** @param array<string,array<string,mixed>> $decoded @return array<string,mixed> */
    private static function generatedApplyContext(array $decoded): array
    {
        return GuiStudioGeneratedApplyPlanService::generatedApplyContext($decoded);
    }

    /** @param array<string,array<string,mixed>> $decoded @return array<int,array<string,mixed>> */
    private static function extractGeneratedFields(array $decoded): array
    {
        return GuiStudioGeneratedApplyPlanService::extractGeneratedFields($decoded);
    }

    /** @param array<int|string,mixed> $fields @return array<int,array<string,mixed>> */
    private static function normalizeGeneratedFields(array $fields): array
    {
        return GuiStudioGeneratedApplyPlanService::normalizeGeneratedFields($fields);
    }

    private static function generatedApplyArtifact(string $type, string $appKey, string $moduleKey, string $targetPath, string $template, string $riskLevel, string $summary): array
    {
        return GuiStudioGeneratedApplyPlanService::generatedApplyArtifact($type, $appKey, $moduleKey, $targetPath, $template, $riskLevel, $summary);
    }

    /** @return array<string,string> */
    private static function generatedModuleFiles(array $context, array $snapshot, ?string $baseOverride = null): array
    {
        return GuiStudioGeneratedFileTemplateService::generatedModuleFiles($context, $snapshot, $baseOverride);
    }

    private static function generatedRoutesFile(array $context): string
    {
        return GuiStudioGeneratedFileTemplateService::generatedRoutesFile($context);
    }

    private static function generatedModuleStylesFile(array $context): string
    {
        return GuiStudioGeneratedFileTemplateService::generatedModuleStylesFile($context);
    }

    private static function extractUserStylesBlock(string $liveAbsolutePath): string
    {
        return GuiStudioGeneratedFileTemplateService::extractUserStylesBlock($liveAbsolutePath);
    }

    private static function generatedAppStylesFile(string $appKey): string
    {
        return GuiStudioGeneratedFileTemplateService::generatedAppStylesFile($appKey);
    }

    private static function generatedAppManifestFile(string $appKey, string $appDisplayName): string
    {
        return GuiStudioGeneratedFileTemplateService::generatedAppManifestFile($appKey, $appDisplayName);
    }

    private static function isSafeGeneratedAppPath(string $path): bool
    {
        return GuiStudioGeneratedApplyService::isSafeGeneratedAppPath($path);
    }

    private static function ensureGeneratedAppFiles(array $context): void
    {
        GuiStudioGeneratedApplyService::ensureGeneratedAppFiles($context);
    }

    private static function generatedNavigationFile(array $context): string
    {
        return GuiStudioGeneratedFileTemplateService::generatedNavigationFile($context);
    }

    private static function generatedControllerFile(array $context): string
    {
        return GuiStudioGeneratedFileTemplateService::generatedControllerFile($context);
    }

    private static function generatedProviderFile(array $context): string
    {
        return GuiStudioGeneratedFileTemplateService::generatedProviderFile($context);
    }

    private static function generatedViewFile(array $context): string
    {
        return GuiStudioGeneratedFileTemplateService::generatedViewFile($context);
    }

    private static function generatedLocaleFile(array $context, string $locale): string
    {
        return GuiStudioGeneratedFileTemplateService::generatedLocaleFile($context, $locale);
    }

    private static function writeGeneratedTempFile(string $relativePath, string $content): string
    {
        return GuiStudioGeneratedApplyService::writeGeneratedTempFile($relativePath, $content);
    }

    private static function isSafeGeneratedTempFilePath(string $path): bool
    {
        return GuiStudioGeneratedApplyService::isSafeGeneratedTempFilePath($path);
    }

    private static function isSafeGeneratedLivePath(string $path): bool
    {
        return GuiStudioGeneratedApplyPlanService::isSafeGeneratedLivePath($path);
    }

    private static function isSafeGeneratedRoutePath(string $routePath): bool
    {
        return GuiStudioGeneratedApplyPlanService::isSafeGeneratedRoutePath($routePath);
    }







    private static function safeDisplayText(string $value): string
    {
        return GuiStudioGeneratedApplyPlanService::safeDisplayText($value);
    }

    private static function safeGeneratedCellValue(string $value): string
    {
        return GuiStudioGeneratedApplyPlanService::safeGeneratedCellValue($value);
    }

    private static function normalizeGeneratedWorkflowStatus(string $status): string
    {
        return GuiStudioGeneratedRuntimeReadService::normalizeGeneratedWorkflowStatus($status);
    }

    /** @param mixed $historyRaw @return array<int,array<string,mixed>> */
    private static function normalizeGeneratedWorkflowHistory(mixed $historyRaw): array
    {
        return GuiStudioGeneratedRuntimeReadService::normalizeGeneratedWorkflowHistory($historyRaw);
    }

    private static function safeGeneratedAuditActor(string $value): string
    {
        return GuiStudioGeneratedRuntimeReadService::safeGeneratedAuditActor($value);
    }

    /** @param array<string,mixed> $module @return array<string,int> */
    private static function generatedRuntimeSlaConfig(array $module): array
    {
        return GuiStudioGeneratedRuntimeReadService::generatedRuntimeSlaConfig($module);
    }

    /** @param mixed $value */
    private static function parseGeneratedDurationSeconds(mixed $value): int
    {
        return GuiStudioGeneratedRuntimeReadService::parseGeneratedDurationSeconds($value);
    }

    private static function parseGeneratedIsoTimestamp(string $value): int
    {
        return GuiStudioGeneratedRuntimeReadService::parseGeneratedIsoTimestamp($value);
    }

    private static function formatGeneratedDurationLabel(int $seconds): string
    {
        return GuiStudioGeneratedRuntimeReadService::formatGeneratedDurationLabel($seconds);
    }

    /** @param array<string,mixed> $row @param array<int,array<string,mixed>> $history */
    private static function inferGeneratedStateEnteredAt(array $row, string $currentStatus, array $history): int
    {
        $enteredAtTs = self::parseGeneratedIsoTimestamp((string)($row['created_at'] ?? ''));
        if ($enteredAtTs <= 0) {
            $enteredAtTs = time();
        }

        foreach ($history as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $toState = self::normalizeGeneratedWorkflowStatus((string)($entry['to_status'] ?? 'draft'));
            $entryTs = self::parseGeneratedIsoTimestamp((string)($entry['timestamp'] ?? ''));
            if ($entryTs <= 0) {
                continue;
            }
            if ($toState === $currentStatus) {
                $enteredAtTs = $entryTs;
            }
        }

        return $enteredAtTs;
    }

    /** @param array<string,mixed> $row @param array<string,int> $slaConfig @return array<string,mixed> */
    private static function enrichGeneratedRuntimeTimeIntelligence(array $row, array $slaConfig, int $nowTs): array
    {
        return GuiStudioGeneratedRuntimeReadService::enrichGeneratedRuntimeTimeIntelligence($row, $slaConfig, $nowTs);
    }

    private static function generatedRecordId(string $value): string
    {
        $value = trim($value);
        return preg_match('/^[a-f0-9\\-]{16,64}$/i', $value) ? $value : '';
    }

    /** @param array<int,array<string,mixed>> $rows @return array<string,mixed> */
    private static function findGeneratedModuleRow(array $rows, string $rowId): array
    {
        foreach ($rows as $row) {
            if (is_array($row) && (string)($row['id'] ?? '') === $rowId) {
                return $row;
            }
        }
        return [];
    }

    private static function generatedModuleDataPath(string $appKey, string $moduleKey): string
    {
        return GuiStudioGeneratedRuntimeReadService::generatedModuleDataPath($appKey, $moduleKey);
    }

    /** @return array<int,array<string,mixed>> */
    private static function loadGeneratedModuleRows(string $appKey, string $moduleKey): array
    {
        return GuiStudioGeneratedRuntimeReadService::loadGeneratedModuleRows($appKey, $moduleKey);
    }

    /** @param array<int,array<string,mixed>> $rows */
    private static function persistGeneratedModuleRows(string $appKey, string $moduleKey, array $rows): bool
    {
        $relativePath = self::generatedModuleDataPath($appKey, $moduleKey);
        if ($relativePath === '') {
            return false;
        }
        $path = self::storageAbsolutePath($relativePath);
        $dir = dirname($path);
        if (!is_dir($dir) && !mkdir($dir, 0775, true)) {
            return false;
        }
        $payload = [
            'schema_version' => 'studio.generated-data.v1',
            'app_key' => self::generatedKey($appKey),
            'module_key' => self::generatedKey($moduleKey),
            'updated_at' => gmdate('c'),
            'rows' => array_values($rows),
        ];
        $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($json === false || json_decode($json, true) === null) {
            return false;
        }
        $tmp = $dir . '/.' . self::generatedKey($moduleKey) . '.' . bin2hex(random_bytes(4)) . '.tmp';
        return file_put_contents($tmp, $json, LOCK_EX) !== false && rename($tmp, $path);
    }

    private static function generatedTempRelativePath(string $compileId): string
    {
        return GuiStudioGeneratedApplyService::generatedTempRelativePath($compileId);
    }

    private static function absolutePath(string $relativePath): string
    {
        return GuiStudioGeneratedApplyPlanService::absolutePath($relativePath);
    }

    /** @return array{valid:bool,errors:array<int,string>} */
    private static function validateGeneratedTempTree(string $tmpRelativePath): array
    {
        return GuiStudioGeneratedApplyService::validateGeneratedTempTree($tmpRelativePath);
    }

    private static function deleteGeneratedTempTree(string $tmpRelativePath): void
    {
        GuiStudioGeneratedApplyService::deleteGeneratedTempTree($tmpRelativePath);
    }

    private static function isSafeGeneratedTempDir(string $path): bool
    {
        return GuiStudioGeneratedApplyService::isSafeGeneratedTempDir($path);
    }

    private static function generatedRouteExists(string $routePath, string $liveRelativePath): bool
    {
        return GuiStudioGeneratedApplyService::generatedRouteExists($routePath, $liveRelativePath);
    }

    /** @return array<string,mixed> */
    private static function loadGeneratedLiveManifest(string $liveRelativePath): array
    {
        return GuiStudioApplyExecutionService::loadGeneratedLiveManifest($liveRelativePath);
    }

    private static function findGeneratedParentCompileId(array $context): ?string
    {
        return GuiStudioGeneratedApplyPlanService::findGeneratedParentCompileId($context);
    }

    private static function registerGeneratedAppVersion(array $context, string $compileId, array $snapshot = []): bool
    {
        return GuiStudioGeneratedApplyService::registerGeneratedAppVersion($context, $compileId, $snapshot);
    }

    private static function generatedAppsRegistryPath(): string
    {
        return GuiStudioApplyExecutionService::generatedAppsRegistryPath();
    }

    /** @param array<string,array<string,mixed>> $registry */
    private static function persistGeneratedAppRegistry(array $registry): bool
    {
        return GuiStudioGeneratedApplyService::persistGeneratedAppRegistry($registry);
    }

    private static function generatedAppFilesPresent(string $appKey, array $entry): bool
    {
        $modules = is_array($entry['modules'] ?? null) ? $entry['modules'] : [];
        if ($modules === []) {
            return false;
        }
        foreach ($modules as $moduleKey) {
            $relativePath = self::GENERATED_ROOT . '/' . self::generatedKey($appKey) . '/' . self::generatedKey((string)$moduleKey);
            if (!self::isSafeGeneratedLivePath($relativePath)) {
                return false;
            }
            $base = self::absolutePath($relativePath);
            foreach (['manifest.json', 'module.json', 'routes.php', 'navigation.php'] as $file) {
                if (!is_file($base . '/' . $file)) {
                    return false;
                }
            }
            if (glob($base . '/Controllers/*.php') === [] || glob($base . '/Providers/*Provider.php') === [] || glob($base . '/Views/*.php') === []) {
                return false;
            }
        }
        return true;
    }

    private static function generatedRollbackLockPath(): string
    {
        return GuiStudioGeneratedApplyService::generatedRollbackLockPath();
    }

    private static function generatedRollbackInProgress(): bool
    {
        return GuiStudioGeneratedApplyService::generatedRollbackInProgress();
    }

    private static function acquireGeneratedRollbackLock(): bool
    {
        return GuiStudioGeneratedApplyService::acquireGeneratedRollbackLock();
    }

    private static function releaseGeneratedRollbackLock(): void
    {
        GuiStudioGeneratedApplyService::releaseGeneratedRollbackLock();
    }

    private static function bindGeneratedSnapshotContext(array $snapshot, array $context): array
    {
        return GuiStudioGeneratedApplyService::bindGeneratedSnapshotContext($snapshot, $context);
    }

    private static function snapshotPathForCompileId(string $compileId): string
    {
        return GuiStudioApplyExecutionService::snapshotPathForCompileId($compileId);
    }

    private static function safeStorageId(string $value): string
    {
        return GuiStudioApplyExecutionService::safeStorageId($value);
    }

    private static function storageAbsolutePath(string $relativePath): string
    {
        return GuiStudioSnapshotPersistenceService::storageAbsolutePath($relativePath);
    }

    private static function appendStructuredApplyLog(string $event, array $payload, array $context): void
    {
        GuiStudioGeneratedApplyService::appendStructuredApplyLog($event, $payload, $context);
    }

    private static function appendApplyLog(array $apply, array $context): void
    {
        GuiStudioGeneratedApplyService::appendApplyLog($apply, $context);
    }

    private static function persistGeneratedSnapshot(array $snapshot, array $context): bool
    {
        return GuiStudioGeneratedApplyService::persistGeneratedSnapshot($snapshot, $context);
    }

    /** @return array<string,mixed> */
    public static function loadGeneratedSnapshotByCompileId(string $compileId): array
    {
        return GuiStudioApplyExecutionService::loadGeneratedSnapshotByCompileId($compileId);
    }

    /** @return array<string,mixed> */
    private static function findGeneratedSnapshotByModule(string $appKey, string $moduleKey): array
    {
        return GuiStudioGeneratedRuntimeReadService::findGeneratedSnapshotByModule($appKey, $moduleKey);
    }

    /** @return array<string,mixed>|null */
    private static function readJsonFileSafely(string $filePath): ?array
    {
        return GuiStudioSnapshotPersistenceService::readJsonFileSafely($filePath);
    }

    private static function extractGeneratedRoutePathFromFile(string $filePath): string
    {
        return GuiStudioGeneratedRuntimeReadService::extractGeneratedRoutePathFromFile($filePath);
    }

    /** @return array<string,mixed> */
    private static function extractGeneratedNavigationContractFromFile(string $filePath): array
    {
        return GuiStudioGeneratedRuntimeReadService::extractGeneratedNavigationContractFromFile($filePath);
    }

    private static function generatedAppRoutePrefix(string $appKey): string
    {
        return GuiStudioGeneratedRuntimeReadService::generatedAppRoutePrefix($appKey);
    }

    private static function inferStudioModuleTypeFromTemplate(string $template): string
    {
        return GuiStudioGeneratedRuntimeReadService::inferStudioModuleTypeFromTemplate($template);
    }

    private static function inferStudioViewKindFromTemplate(string $template): string
    {
        return GuiStudioGeneratedRuntimeReadService::inferStudioViewKindFromTemplate($template);
    }

    /** @return array<string,string> */
    private static function snapshotModuleFilesForRestore(array $snapshotRecord, string $restoreTmpRelativePath, string $liveRelativePath): array
    {
        return GuiStudioGeneratedApplyService::snapshotModuleFilesForRestore($snapshotRecord, $restoreTmpRelativePath, $liveRelativePath);
    }

    private static function deleteGeneratedLiveTree(string $liveRelativePath): void
    {
        GuiStudioGeneratedApplyService::deleteGeneratedLiveTree($liveRelativePath);
    }

    /** @param array<int,array<string,mixed>> $steps @return array{total:int,done:int,failed:int,skipped:int} */
    private static function summarizeGeneratedRollbackSteps(array $steps): array
    {
        return GuiStudioGeneratedApplyService::summarizeGeneratedRollbackSteps($steps);
    }

    // -------------------------------------------------------------------------
    // Phase 9 — Controlled Apply
    // -------------------------------------------------------------------------

    /** @return array<string,mixed> */
    public static function applySnapshot(array $snapshot): array
    {
        if (self::APPLY_MODE === 'disabled') {
            return [
                'status' => 'DISABLED',
                'message' => 'Apply is disabled. Set APPLY_MODE to simulation or real to enable.',
                'can_apply' => false,
                'results' => [],
                'summary' => ['total' => 0, 'applied' => 0, 'failed' => 0],
            ];
        }

        if (self::APPLY_MODE === 'simulation') {
            $publishFailures = self::publishGatePreconditionFailures($snapshot);
            if ($publishFailures !== []) {
                return [
                    'status' => 'BLOCKED',
                    'message' => 'Publish gate not passed. Apply requires publish approval.',
                    'can_apply' => false,
                    'results' => [],
                    'summary' => ['total' => 0, 'applied' => 0, 'failed' => 0],
                    'precondition_failures' => $publishFailures,
                ];
            }
            return self::simulateExecution($snapshot);
        }

        // self::APPLY_MODE === 'real'
        return self::applyWithTransaction($snapshot);
    }

    /** @return array<string,mixed> */
    public static function applyWithTransaction(array $snapshot): array
    {
        return GuiStudioApplyExecutionService::applyWithTransaction($snapshot);
    }

    /** @return array{artifact:string,action:string,status:string,message:string} */

    private static function isSafePath(string $path): bool
    {
        return GuiStudioRollbackService::isSafePath($path);
    }

    /** @return array{artifact:string,action:string,result:string,message:string,rollback:array<string,mixed>} */
    private static function executeArtifactSafely(array $artifact): array
    {
        return GuiStudioApplyExecutionService::executeArtifactSafely($artifact);
    }

    /** @return array<string,mixed> */
    private static function bindRollbackToApply(array $apply, array $rollbackPlan): array
    {
        return GuiStudioRollbackService::bindRollbackToApply($apply, $rollbackPlan);
    }

    private static function persistApplyRecord(array $apply): void
    {
        GuiStudioSnapshotPersistenceService::persistApplyRecord($apply);
    }

    // -------------------------------------------------------------------------
    // Phase 11 — Rollback Execution Engine
    // -------------------------------------------------------------------------

    /** @return array<string,mixed> */
    public static function loadApplyRecord(string $applyId): array
    {
        return GuiStudioSnapshotPersistenceService::loadApplyRecord($applyId);
    }

    /** @return array<string,mixed> */
    public static function executeRollback(array $applyRecord): array
    {
        return GuiStudioRollbackService::executeRollback($applyRecord);
    }

    /** @return array{artifact:string,rollback_action:string,reversible:bool,result:string,message:string} */
    private static function executeRollbackStep(array $step): array
    {
        return GuiStudioRollbackService::executeRollbackStep($step);
    }

    private static function deleteFileSafe(string $path): bool
    {
        return GuiStudioRollbackService::deleteFileSafe($path);
    }

    private static function restoreFileSafe(array $backup): bool
    {
        return GuiStudioRollbackService::restoreFileSafe($backup);
    }

    // -------------------------------------------------------------------------
    // Phase 9 Correction — Rollback Foundation (preview only, no execution)
    // -------------------------------------------------------------------------

    /** @return array<string,mixed> */
    public static function buildRollbackPlan(array $snapshot): array
    {
        return GuiStudioRollbackService::buildRollbackPlan($snapshot);
    }

    /** @return array{rollback_action:string,reversible:bool} */
    private static function determineRollbackAction(array $artifact): array
    {
        return GuiStudioRollbackService::determineRollbackAction($artifact);
    }

    /** @return array{total:int,reversible:int,non_reversible:int} */
    public static function summarizeRollback(array $plan): array
    {
        return GuiStudioRollbackService::summarizeRollback($plan);
    }

    // -------------------------------------------------------------------------
    // Phase 12 — Snapshot History
    // -------------------------------------------------------------------------

    public static function persistSnapshot(array $snapshot): void
    {
        GuiStudioSnapshotPersistenceService::persistSnapshot($snapshot);
    }

    public static function loadSnapshotRecord(string $snapshotId): array
    {
        return GuiStudioSnapshotPersistenceService::loadSnapshotRecord($snapshotId);
    }

    /** @return array<int,array<string,mixed>> */
    public static function loadSnapshotHistory(): array
    {
        return GuiStudioSnapshotPersistenceService::loadSnapshotHistory();
    }

    public static function recordHistoryEvent(array $event): void
    {
        GuiStudioSnapshotPersistenceService::recordHistoryEvent($event);
    }

    /** @return array<int,array<string,mixed>> */
    public static function loadHistory(): array
    {
        return GuiStudioSnapshotPersistenceService::loadHistory();
    }

    /** @return array<int,array<string,mixed>> */
    public static function loadApplyHistory(): array
    {
        return GuiStudioSnapshotPersistenceService::loadApplyHistory();
    }

    private static function backfillLegacyApplyRecords(?string $targetApplyId = null): void
    {
        GuiStudioSnapshotPersistenceService::backfillLegacyApplyRecords($targetApplyId);
    }

    /** @param array<string,mixed> $entry @return array<string,mixed> */
    private static function legacyApplyRecordFromLogEntry(array $entry): array
    {
        return GuiStudioSnapshotPersistenceService::legacyApplyRecordFromLogEntry($entry);
    }

    // -------------------------------------------------------------------------
    // Phase 13 — Apply Hardening
    // -------------------------------------------------------------------------

    /** @return array{applied:bool,apply_id:string} */
    public static function isSnapshotAlreadyApplied(string $snapshotId): array
    {
        return GuiStudioSnapshotPersistenceService::isSnapshotAlreadyApplied($snapshotId);
    }

    private static function applyLockPath(string $snapshotId): string
    {
        return GuiStudioApplyExecutionService::applyLockPath($snapshotId);
    }

    /** @param array<string,mixed> $snapshot @param array<string,mixed> $apply @param array<string,mixed> $context @return array<string,mixed> */
    private static function verifyPostPublishState(array $snapshot, array $apply, array $context = []): array
    {
        return GuiStudioApplyExecutionService::verifyPostPublishState($snapshot, $apply, $context);
    }

    /** @return array{name:string,pass:bool,detail:string} */
    private static function verificationCheck(string $name, bool $pass, string $detail = ''): array
    {
        return GuiStudioApplyExecutionService::verificationCheck($name, $pass, $detail);
    }

    /** Returns true if lock was acquired; false if another apply is in progress */
    private static function acquireApplyLock(string $snapshotId): bool
    {
        return GuiStudioApplyExecutionService::acquireApplyLock($snapshotId);
    }

    private static function releaseApplyLock(string $snapshotId): void
    {
        GuiStudioApplyExecutionService::releaseApplyLock($snapshotId);
    }

    // -------------------------------------------------------------------------
    // Phase 14 — Packaging
    // -------------------------------------------------------------------------

    private static function packagesDir(): string
    {
        return GuiStudioPackageRegistryService::packagesDir();
    }

    private static function packageSigningKeyPath(): string
    {
        return GuiStudioPackageRegistryService::packageSigningKeyPath();
    }

    private static function packageSigningKey(): ?string
    {
        return GuiStudioPackageRegistryService::packageSigningKey();
    }

    private static function packageSignaturePath(string $zipPath): string
    {
        return GuiStudioPackageRegistryService::packageSignaturePath($zipPath);
    }

    /** @param array<string,mixed> $manifest @return array<string,mixed>|null */
    private static function signPackageFile(string $zipPath, array $manifest): ?array
    {
        return GuiStudioPackageRegistryService::signPackageFile($zipPath, $manifest);
    }

    /** @return array<string,mixed> */
    private static function verifyPackageSignature(string $zipPath): array
    {
        return GuiStudioPackageRegistryService::verifyPackageSignature($zipPath);
    }

    /**
     * Build a package manifest from a snapshot (no file content, metadata only).
     * Safe to call without isSafePath — reads no filesystem paths.
     *
     * @return array<string,mixed>
     */
    public static function exportSnapshotPackage(array $snapshot): array
    {
        return GuiStudioPackageRegistryService::exportSnapshotPackage($snapshot);
    }

    /**
     * Persist a snapshot package ZIP to storage/appstudio/packages/.
     * Returns the relative package path or null on failure.
     * Does NOT embed raw file content — only metadata is packaged.
     */
    public static function persistSnapshotPackage(array $snapshot): ?string
    {
        return GuiStudioPackageRegistryService::persistSnapshotPackage($snapshot);
    }

    /** @return array<int,array<string,mixed>> */
    public static function loadPackageHistory(): array
    {
        return GuiStudioPackageRegistryService::loadPackageHistory();
    }

    // -------------------------------------------------------------------------
    // Phase 15 — Registry Integration
    // -------------------------------------------------------------------------

    private static function registryPath(): string
    {
        return GuiStudioPackageRegistryService::registryPath();
    }

    /** @return array<int,array<string,mixed>> */
    public static function loadRegistry(): array
    {
        return GuiStudioPackageRegistryService::loadRegistry();
    }

    private static function persistRegistry(array $registry): void
    {
        GuiStudioPackageRegistryService::persistRegistry($registry);
    }

    /**
     * Register a package into the local registry.
     *
     * @return array<string,mixed> registry entry
     */
    public static function registerPackage(array $manifest, string $packagePath): array
    {
        return GuiStudioPackageRegistryService::registerPackage($manifest, $packagePath);
    }

    public static function enablePackage(string $packageId): bool
    {
        return GuiStudioPackageRegistryService::enablePackage($packageId);
    }

    public static function disablePackage(string $packageId): bool
    {
        return GuiStudioPackageRegistryService::disablePackage($packageId);
    }

    private static function setPackageStatus(string $packageId, string $status): bool
    {
        return GuiStudioPackageRegistryService::setPackageStatus($packageId, $status);
    }

    private static function studioSlugFromAppKey(string $appKey): string
    {
        return GuiStudioPackageRegistryService::studioSlugFromAppKey($appKey);
    }

    /**
     * Normalize studio registry entries for runtime/UI usage.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function studioRegistryApps(): array
    {
        return GuiStudioGeneratedRuntimeReadService::studioRegistryApps();
    }

    public static function isStudioAppEnabled(string $appKey): bool
    {
        return GuiStudioGeneratedRuntimeReadService::isStudioAppEnabled($appKey);
    }

    public static function setStudioAppEnabled(string $appKey, bool $enabled): bool
    {
        return $enabled ? self::enablePackage($appKey) : self::disablePackage($appKey);
    }

    /**
     * @param array<int,array<string,mixed>> $coreApps
     * @return array<int,array<string,mixed>>
     */
    public static function mergeAppsForManager(array $coreApps): array
    {
        $merged = [];
        $seen = [];

        foreach ($coreApps as $row) {
            if (!is_array($row)) {
                continue;
            }
            $appKey = trim((string)($row['app_key'] ?? ''));
            if ($appKey === '') {
                continue;
            }
            $seen[$appKey] = true;
            $row['source'] = (string)($row['source'] ?? 'core');
            $merged[] = $row;
        }

        foreach (self::studioRegistryApps() as $studioApp) {
            $appKey = (string)($studioApp['app_key'] ?? '');
            if ($appKey === '' || isset($seen[$appKey])) {
                continue;
            }
            $merged[] = $studioApp;
            $seen[$appKey] = true;
        }

        return $merged;
    }

    /** @return array<int,array<string,string>> */
    public static function adminSidebarStudioEntries(): array
    {
        $entries = [];
        foreach (self::generatedModuleDefinitions() as $module) {
            if (!is_array($module)) {
                continue;
            }
            $entries[] = [
                'key' => (string)($module['app_key'] ?? '') . '.' . (string)($module['module_key'] ?? ''),
                'label' => (string)($module['label'] ?? $module['display_name'] ?? ''),
                'url' => (string)($module['route_path'] ?? ''),
            ];
        }

        foreach (self::studioRegistryApps() as $app) {
            if ((string)($app['status'] ?? 'disabled') !== 'enabled') {
                continue;
            }
            $entries[] = [
                'key' => (string)($app['app_key'] ?? ''),
                'label' => (string)($app['display_name'] ?? ''),
                'url' => (string)($app['route_path'] ?? ''),
            ];
        }
        return $entries;
    }

    /**
     * Generate role-based operational dashboard data with aggregation and prioritization.
     * @param string $dashboardType operator|qc|dispatch|admin
     * @param array<string,mixed> $user Current user context
     * @return array<string,mixed>
     */
    public static function generatedDashboardData(string $dashboardType, array $user = []): array
    {
        return GuiStudioGeneratedRuntimeReadService::generatedDashboardData($dashboardType, $user);
    }

    /**
     * Aggregate tasks across all modules for a specific role and user.
     * @return array<int,array<string,mixed>>
     */
    private static function aggregateDashboardTasks(string $dashboardType, string $userId, string $userEmail): array
    {
        return GuiStudioGeneratedRuntimeReadService::aggregateDashboardTasks($dashboardType, $userId, $userEmail);
    }

    /**
     * Determine if task should appear in dashboard based on role and user.
     */
    private static function shouldShowTaskInDashboard(array $row, string $dashboardType, string $userId): bool
    {
        return GuiStudioGeneratedRuntimeReadService::shouldShowTaskInDashboard($row, $dashboardType, $userId);
    }

    /**
     * Compute KPI aggregates from task list.
     * @param array<int,array<string,mixed>> $tasks
     * @return array<string,int>
     */
    private static function computeDashboardKpis(array $tasks): array
    {
        return GuiStudioGeneratedRuntimeReadService::computeDashboardKpis($tasks);
    }

    /**
     * Sort and prioritize tasks: overdue > near SLA breach > normal.
     * @param array<int,array<string,mixed>> $tasks
     * @return array<int,array<string,mixed>>
     */
    private static function prioritizeDashboardTasks(array $tasks, int $nowTs): array
    {
        return GuiStudioGeneratedRuntimeReadService::prioritizeDashboardTasks($tasks, $nowTs);
    }

    /**
     * Enrich task with UI rendering context (actions, highlights, display hints).
     */
    private static function enrichDashboardTaskUI(array $task, string $dashboardType, int $nowTs): array
    {
        return GuiStudioGeneratedRuntimeReadService::enrichDashboardTaskUI($task, $dashboardType, $nowTs);
    }







    /**
     * Generate explanation text for why a task is the next best action.
     * @param array<string,mixed> $nextAction
     * @return string
     */
    public static function computeTaskExplanation(array $nextAction): string
    {
        return GuiStudioGeneratedRuntimeReadService::computeTaskExplanation($nextAction);
    }

    /**
     * Map user account type to dashboard type.
     * Used to determine which dashboard interface a user sees.
     *
     * @param string $accountType The user's account type (platform_admin, app_admin, operator, etc.)
     * @return string The dashboard type (admin, operator, qc, dispatch, etc.)
     */
    public static function mapUserRoleToDashboardType(string $accountType): string
    {
        return GuiStudioGeneratedRuntimeReadService::mapUserRoleToDashboardType($accountType);
    }
}
