<?php

declare(strict_types=1);

namespace Apps\Studio\Services;

/**
 * Responsibility: Studio generated-module submission and workflow
 * writes (extracted Pass 275 from GuiStudioService; behavior
 * verbatim). Handles runtime row submissions (provider delegation
 * or JSON row persistence with field validation), workflow
 * transitions with role authorization and history audit, and
 * generated-app lifecycle commands (enable/disable/uninstall with
 * structured audit logging). Validation/authorization denials
 * persist nothing. Planning, runtime reads, execution and rollback
 * stay in their owning services; GuiStudioService keeps delegating
 * facades. GENERATED_ROOT is mirrored and must stay in sync with
 * the facade copy.
 */
final class GuiStudioGeneratedModuleSubmissionService
{
    private const GENERATED_ROOT = 'apps/Generated';

    public static function handleGeneratedModuleSubmission(array $module, array $post, array $context = []): array
    {
        $appKey = StudioMetadataService::generatedKey((string)($module['app_key'] ?? ''));
        $moduleKey = StudioMetadataService::generatedKey((string)($module['module_key'] ?? ''));
        $runtimeRole = strtolower(trim((string)($context['runtime_role'] ?? 'read_only')));
        $runtimeActor = GuiStudioGeneratedRuntimeReadService::safeGeneratedAuditActor((string)($context['runtime_actor'] ?? 'system'));
        $action = StudioMetadataService::generatedKey((string)($post['runtime_action'] ?? ''));
        $fields = GuiStudioGeneratedApplyPlanService::normalizeGeneratedFields(is_array($module['fields'] ?? null) ? $module['fields'] : []);
        if ($appKey === '' || $moduleKey === '' || $fields === []) {
            return ['ok' => false, 'message' => 'generated_module_not_editable'];
        }

        if ($action === 'workflow_transition') {
            return self::applyGeneratedWorkflowTransition($appKey, $moduleKey, $post, $runtimeRole, $runtimeActor);
        }

        if (!GuiStudioGeneratedRuntimeReadService::generatedRuntimeCanEdit($runtimeRole)) {
            return ['ok' => false, 'message' => 'runtime_read_only'];
        }

        $provider = GuiStudioGeneratedRuntimeReadService::generatedModuleProvider($module);
        if ($provider !== null) {
            $result = $provider::save($post);
            if (!empty($result['ok'])) {
                self::ensureGeneratedWorkflowStatusForRecord($appKey, $moduleKey, (string)($result['row_id'] ?? ''));
            }
            return $result;
        }

        $rows = GuiStudioGeneratedRuntimeReadService::loadGeneratedModuleRows($appKey, $moduleKey);
        $rowId = self::generatedRecordId((string)($post['row_id'] ?? ''));
        $row = $rowId !== '' ? self::findGeneratedModuleRow($rows, $rowId) : [];
        $row['id'] = $rowId !== '' ? $rowId : GuiStudioApprovalSnapshotService::previewUuid('generated-row:' . $appKey . ':' . $moduleKey . ':' . microtime(true));
        $row['updated_at'] = gmdate('c');
        if (!isset($row['created_at'])) {
            $row['created_at'] = gmdate('c');
        }
        $row['status'] = GuiStudioGeneratedRuntimeReadService::normalizeGeneratedWorkflowStatus((string)($row['status'] ?? 'draft'));
        $row['history'] = GuiStudioGeneratedRuntimeReadService::normalizeGeneratedWorkflowHistory($row['history'] ?? []);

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
            $row[$key] = GuiStudioGeneratedApplyPlanService::safeGeneratedCellValue($value);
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

    public static function applyGeneratedWorkflowTransition(string $appKey, string $moduleKey, array $post, string $runtimeRole, string $runtimeActor): array
    {
        $rowId = self::generatedRecordId((string)($post['row_id'] ?? ''));
        $targetStatus = GuiStudioGeneratedRuntimeReadService::normalizeGeneratedWorkflowStatus((string)($post['target_status'] ?? ''));
        if ($rowId === '' || $targetStatus === '') {
            return ['ok' => false, 'message' => 'generated_workflow_invalid_payload'];
        }

        $rows = GuiStudioGeneratedRuntimeReadService::loadGeneratedModuleRows($appKey, $moduleKey);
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
            $currentStatus = GuiStudioGeneratedRuntimeReadService::normalizeGeneratedWorkflowStatus((string)($row['status'] ?? 'draft'));
            break;
        }
        if ($index < 0) {
            return ['ok' => false, 'message' => 'generated_workflow_row_not_found'];
        }

        $workflow = GuiStudioGeneratedRuntimeReadService::generatedRuntimeWorkflow();
        $transitions = is_array($workflow['transitions'] ?? null) ? $workflow['transitions'] : [];
        $allowedTargets = array_values(array_filter((array)($transitions[$currentStatus] ?? []), 'is_string'));
        if (!in_array($targetStatus, $allowedTargets, true)) {
            return ['ok' => false, 'message' => 'generated_workflow_transition_invalid'];
        }

        $roleAllowedTargets = GuiStudioGeneratedRuntimeReadService::generatedRuntimeAllowedTransitions($runtimeRole, $currentStatus);
        if (!in_array($targetStatus, $roleAllowedTargets, true)) {
            return ['ok' => false, 'message' => 'generated_workflow_transition_unauthorized'];
        }

        $history = GuiStudioGeneratedRuntimeReadService::normalizeGeneratedWorkflowHistory($rows[$index]['history'] ?? []);
        $currentRow = is_array($rows[$index] ?? null) ? $rows[$index] : [];
        $enteredAtTs = self::inferGeneratedStateEnteredAt($currentRow, $currentStatus, $history);
        $nowTs = time();
        $durationSeconds = max(0, $nowTs - $enteredAtTs);
        $history[] = [
            'from_status' => $currentStatus,
            'to_status' => $targetStatus,
            'role' => strtolower(trim($runtimeRole)) !== '' ? strtolower(trim($runtimeRole)) : 'read_only',
            'timestamp' => gmdate('c'),
            'actor' => GuiStudioGeneratedRuntimeReadService::safeGeneratedAuditActor($runtimeActor),
            'duration_in_previous_state_seconds' => $durationSeconds,
            'duration_in_previous_state_label' => GuiStudioGeneratedRuntimeReadService::formatGeneratedDurationLabel($durationSeconds),
        ];

        $rows[$index]['status'] = $targetStatus;
        $rows[$index]['history'] = array_values($history);
        $rows[$index]['updated_at'] = gmdate('c');
        return self::persistGeneratedModuleRows($appKey, $moduleKey, $rows)
            ? ['ok' => true, 'message' => 'generated_workflow_transition_saved', 'row_id' => $rowId]
            : ['ok' => false, 'message' => 'generated_row_save_failed'];
    }

    public static function ensureGeneratedWorkflowStatusForRecord(string $appKey, string $moduleKey, string $rowId): void
    {
        $safeRowId = self::generatedRecordId($rowId);
        if ($safeRowId === '') {
            return;
        }

        $rows = GuiStudioGeneratedRuntimeReadService::loadGeneratedModuleRows($appKey, $moduleKey);
        $updated = false;
        foreach ($rows as $index => $row) {
            if (!is_array($row) || (string)($row['id'] ?? '') !== $safeRowId) {
                continue;
            }
            $normalized = GuiStudioGeneratedRuntimeReadService::normalizeGeneratedWorkflowStatus((string)($row['status'] ?? 'draft'));
            if ((string)($row['status'] ?? '') !== $normalized) {
                $rows[$index]['status'] = $normalized;
                $rows[$index]['updated_at'] = gmdate('c');
                $updated = true;
            }
            $history = GuiStudioGeneratedRuntimeReadService::normalizeGeneratedWorkflowHistory($row['history'] ?? []);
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

    public static function setGeneratedAppLifecycleStatus(string $appKey, string $status): array
    {
        $appKey = StudioMetadataService::generatedKey($appKey);
        $status = strtolower(trim($status));
        if ($appKey === '' || !in_array($status, ['enabled', 'disabled'], true)) {
            return ['ok' => false, 'status' => 'FAILED', 'message' => 'invalid_lifecycle_request'];
        }

        $registry = GuiStudioApplyExecutionService::loadGeneratedAppRegistry();
        if (!isset($registry[$appKey]) || !is_array($registry[$appKey])) {
            return ['ok' => false, 'status' => 'FAILED', 'message' => 'app_not_found'];
        }
        if ($status === 'enabled' && !self::generatedAppFilesPresent($appKey, $registry[$appKey])) {
            return ['ok' => false, 'status' => 'FAILED', 'message' => 'module_files_missing'];
        }

        $registry[$appKey]['status'] = $status;
        $registry[$appKey]['updated_at'] = gmdate('c');
        $persisted = GuiStudioGeneratedApplyService::persistGeneratedAppRegistry($registry);
        $result = [
            'ok' => $persisted,
            'status' => $persisted ? 'UPDATED' : 'FAILED',
            'message' => $persisted ? 'lifecycle_' . $status : 'registry_write_failed',
            'app_key' => $appKey,
            'lifecycle_status' => $status,
        ];
        GuiStudioGeneratedApplyService::appendStructuredApplyLog('lifecycle_' . ($persisted ? $status : 'failed'), [
            'compile_id' => (string)($registry[$appKey]['current_version'] ?? ''),
            'snapshot_id' => '',
            'status' => $result['status'],
            'completed_at' => gmdate('c'),
        ], ['app_key' => $appKey, 'module_key' => implode(',', (array)($registry[$appKey]['modules'] ?? []))]);
        return $result;
    }

    public static function uninstallGeneratedApp(string $appKey): array
    {
        $appKey = StudioMetadataService::generatedKey($appKey);
        if ($appKey === '') {
            return ['ok' => false, 'status' => 'FAILED', 'message' => 'invalid_lifecycle_request'];
        }
        if (GuiStudioGeneratedApplyService::generatedRollbackInProgress()) {
            return ['ok' => false, 'status' => 'FAILED', 'message' => 'rollback_in_progress'];
        }

        $registry = GuiStudioApplyExecutionService::loadGeneratedAppRegistry();
        if (!isset($registry[$appKey]) || !is_array($registry[$appKey])) {
            return ['ok' => false, 'status' => 'FAILED', 'message' => 'app_not_found'];
        }
        $entry = $registry[$appKey];
        $modules = is_array($entry['modules'] ?? null) ? $entry['modules'] : [];
        $preconditions = [];
        foreach ($modules as $moduleKey) {
            $relativePath = self::GENERATED_ROOT . '/' . $appKey . '/' . StudioMetadataService::generatedKey((string)$moduleKey);
            if (!GuiStudioGeneratedApplyPlanService::isSafeGeneratedLivePath($relativePath)) {
                $preconditions[] = 'unsafe_live_path';
            }
        }
        if ($preconditions !== []) {
            return ['ok' => false, 'status' => 'FAILED', 'message' => 'uninstall_blocked', 'preconditions' => array_values(array_unique($preconditions))];
        }

        $registry[$appKey]['status'] = 'disabled';
        $registry[$appKey]['updated_at'] = gmdate('c');
        if (!GuiStudioGeneratedApplyService::persistGeneratedAppRegistry($registry)) {
            return ['ok' => false, 'status' => 'FAILED', 'message' => 'registry_write_failed'];
        }

        $removed = [];
        foreach ($modules as $moduleKey) {
            $relativePath = self::GENERATED_ROOT . '/' . $appKey . '/' . StudioMetadataService::generatedKey((string)$moduleKey);
            GuiStudioGeneratedApplyService::deleteGeneratedLiveTree($relativePath);
            $removed[] = $relativePath;
        }

        unset($registry[$appKey]);
        $persisted = GuiStudioGeneratedApplyService::persistGeneratedAppRegistry($registry);
        $result = [
            'ok' => $persisted,
            'status' => $persisted ? 'REMOVED' : 'FAILED',
            'message' => $persisted ? 'lifecycle_removed' : 'registry_write_failed',
            'app_key' => $appKey,
            'removed_paths' => $removed,
        ];
        GuiStudioGeneratedApplyService::appendStructuredApplyLog($persisted ? 'lifecycle_removed' : 'lifecycle_failed', [
            'compile_id' => (string)($entry['current_version'] ?? ''),
            'snapshot_id' => '',
            'status' => $result['status'],
            'completed_at' => gmdate('c'),
        ], ['app_key' => $appKey, 'module_key' => implode(',', $modules)]);
        return $result;
    }

    public static function inferGeneratedStateEnteredAt(array $row, string $currentStatus, array $history): int
    {
        $enteredAtTs = GuiStudioGeneratedRuntimeReadService::parseGeneratedIsoTimestamp((string)($row['created_at'] ?? ''));
        if ($enteredAtTs <= 0) {
            $enteredAtTs = time();
        }

        foreach ($history as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $toState = GuiStudioGeneratedRuntimeReadService::normalizeGeneratedWorkflowStatus((string)($entry['to_status'] ?? 'draft'));
            $entryTs = GuiStudioGeneratedRuntimeReadService::parseGeneratedIsoTimestamp((string)($entry['timestamp'] ?? ''));
            if ($entryTs <= 0) {
                continue;
            }
            if ($toState === $currentStatus) {
                $enteredAtTs = $entryTs;
            }
        }

        return $enteredAtTs;
    }

    public static function generatedRecordId(string $value): string
    {
        $value = trim($value);
        return preg_match('/^[a-f0-9\\-]{16,64}$/i', $value) ? $value : '';
    }

    public static function findGeneratedModuleRow(array $rows, string $rowId): array
    {
        foreach ($rows as $row) {
            if (is_array($row) && (string)($row['id'] ?? '') === $rowId) {
                return $row;
            }
        }
        return [];
    }

    public static function persistGeneratedModuleRows(string $appKey, string $moduleKey, array $rows): bool
    {
        $relativePath = GuiStudioGeneratedRuntimeReadService::generatedModuleDataPath($appKey, $moduleKey);
        if ($relativePath === '') {
            return false;
        }
        $path = GuiStudioSnapshotPersistenceService::storageAbsolutePath($relativePath);
        $dir = dirname($path);
        if (!is_dir($dir) && !mkdir($dir, 0775, true)) {
            return false;
        }
        $payload = [
            'schema_version' => 'studio.generated-data.v1',
            'app_key' => StudioMetadataService::generatedKey($appKey),
            'module_key' => StudioMetadataService::generatedKey($moduleKey),
            'updated_at' => gmdate('c'),
            'rows' => array_values($rows),
        ];
        $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($json === false || json_decode($json, true) === null) {
            return false;
        }
        $tmp = $dir . '/.' . StudioMetadataService::generatedKey($moduleKey) . '.' . bin2hex(random_bytes(4)) . '.tmp';
        return file_put_contents($tmp, $json, LOCK_EX) !== false && rename($tmp, $path);
    }

    public static function generatedAppFilesPresent(string $appKey, array $entry): bool
    {
        $modules = is_array($entry['modules'] ?? null) ? $entry['modules'] : [];
        if ($modules === []) {
            return false;
        }
        foreach ($modules as $moduleKey) {
            $relativePath = self::GENERATED_ROOT . '/' . StudioMetadataService::generatedKey($appKey) . '/' . StudioMetadataService::generatedKey((string)$moduleKey);
            if (!GuiStudioGeneratedApplyPlanService::isSafeGeneratedLivePath($relativePath)) {
                return false;
            }
            $base = GuiStudioGeneratedApplyPlanService::absolutePath($relativePath);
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
}
