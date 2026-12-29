<?php

declare(strict_types=1);

namespace Apps\Studio\Services;

/**
 * Responsibility: Studio generated-module first-apply orchestration
 * (extracted Pass 269 from GuiStudioService; behavior verbatim).
 * Effect: mutating only inside safe generated paths under APP_ROOT —
 * temp-tree staging and validation, live commit with backup/restore
 * on failure, generated snapshot persistence, app registry version
 * registration, structured apply logging and generated rollback
 * locks/restoration. Approval/hash/publish preconditions, template
 * generation, verification and persistence are consumed from their
 * owning services. GuiStudioService keeps delegating facades.
 * Compile/storage constants are mirrored here and must stay in sync
 * with facade copies.
 */
final class GuiStudioGeneratedApplyService
{
    private const FIRST_APPLY_GENERATOR_ID = 'erp_app_studio.first_apply.v1';

    private const GENERATED_ROOT = 'apps/Generated';

    private const GENERATED_TMP_ROOT = 'apps/Generated/tmp';

    private const GENERATED_APP_STATUSES = ['installed', 'enabled', 'disabled', 'removed'];

    private const APPSTUDIO_STORAGE_ROOT = 'storage/appstudio';

    private const APPSTUDIO_SNAPSHOT_SCHEMA = 'studio.generated-snapshot.v1';

    private const APPSTUDIO_APPLY_LOG_SCHEMA = 'studio.apply-log-entry.v1';

    /**
     * First-apply a generated module: stage in temp, validate, backup+commit live, persist, register, verify.
     *
     * Preconditions (context errors, approval/decision/blocked, recomputed hash,
     * publish gate, already-applied same compile, non-generated live target ->
     * upgrade_required, route conflicts) persist a FAILED apply record + log and
     * mutate nothing live. Success stages template files in the compile temp tree
     * (create-only writes), validates the tree, backs up any same-target live dir,
     * renames temp -> live, ensures app files, persists the generated snapshot
     * (failure deletes the just-committed live tree), registers the app version,
     * and verifies post-publish. Failed runs delete the temp tree; successful
     * runs delete the backup tree.
     *
     * @param array<string,mixed> $snapshot
     * @param array<string,mixed> $decoded
     * @return array<string,mixed>
     */
    public static function applyGeneratedSnapshot(array $snapshot, array $decoded): array
    {
        $context = GuiStudioGeneratedApplyPlanService::generatedApplyContext($decoded);
        $snapshot = self::bindGeneratedSnapshotContext($snapshot, $context);
        $applyId = GuiStudioApprovalSnapshotService::previewUuid('first-apply:' . (string)($snapshot['snapshot_id'] ?? '') . ':' . (string)($context['route_path'] ?? ''));
        $startedAt = gmdate('c');
        $compileId = (string)($snapshot['compile_id'] ?? '');
        $tmpRelativePath = self::generatedTempRelativePath($compileId);
        $backupRelativePath = self::generatedTempRelativePath('apply_backup_' . $compileId);
        $tmpAbsolutePath = GuiStudioGeneratedApplyPlanService::absolutePath($tmpRelativePath);
        $backupAbsolutePath = GuiStudioGeneratedApplyPlanService::absolutePath($backupRelativePath);
        $liveRelativePath = (string)($context['relative_path'] ?? '');
        $liveAbsolutePath = GuiStudioGeneratedApplyPlanService::absolutePath($liveRelativePath);
        $approvalSummary = is_array($snapshot['approval_summary'] ?? null) ? $snapshot['approval_summary'] : [];
        $snapshotHash = (string)($snapshot['snapshot_hash'] ?? '');
        $hashVerified = $snapshotHash !== '' && hash_equals($snapshotHash, GuiStudioApprovalSnapshotService::computeSnapshotHash($snapshot));
        $preconditions = $context['errors'];
        $publishFailures = GuiStudioApprovalSnapshotService::publishGatePreconditionFailures($snapshot);
        $liveManifest = GuiStudioApplyExecutionService::loadGeneratedLiveManifest($liveRelativePath);
        $liveCompileId = (string)($liveManifest['compile_id'] ?? '');
        $sameGeneratedTarget = $liveManifest !== []
            && (string)($liveManifest['generator_id'] ?? '') === self::FIRST_APPLY_GENERATOR_ID
            && (string)($liveManifest['app_key'] ?? '') === (string)($context['app_key'] ?? '')
            && (string)($liveManifest['module_key'] ?? '') === (string)($context['module_key'] ?? '');

        if (empty($snapshot['approval_valid'])) {
            $preconditions[] = 'approval_invalid';
        }
        if (strtolower((string)($approvalSummary['decision'] ?? '')) !== 'approved') {
            $preconditions[] = 'decision_not_approved';
        }
        if ((int)($approvalSummary['blocked_count'] ?? 0) > 0) {
            $preconditions[] = 'blocked_items_present';
        }
        if (!$hashVerified) {
            $preconditions[] = 'snapshot_hash_mismatch';
        }
        foreach ($publishFailures as $failure) {
            $preconditions[] = $failure;
        }
        if ($liveCompileId !== '' && $liveCompileId === $compileId) {
            $preconditions[] = 'snapshot_already_applied';
        }
        if ((is_dir($liveAbsolutePath) || is_file($liveAbsolutePath)) && !$sameGeneratedTarget) {
            $preconditions[] = 'upgrade_required';
        }
        if (self::generatedRouteExists((string)($context['route_path'] ?? ''), $liveRelativePath)) {
            $preconditions[] = 'route_conflict';
        }

        if ($preconditions !== []) {
            $apply = [
                'apply_id' => $applyId,
                'snapshot_id' => (string)($snapshot['snapshot_id'] ?? ''),
                'compile_id' => $compileId,
                'approval_id' => (string)($snapshot['approval_id'] ?? ''),
                'status' => 'FAILED',
                'started_at' => $startedAt,
                'completed_at' => gmdate('c'),
                'results' => [],
                'steps' => [],
                'integrity' => ['snapshot_hash' => $snapshotHash, 'verified' => $hashVerified],
                'precondition_failures' => array_values(array_unique($preconditions)),
                'generated_module' => [],
            ];
            GuiStudioSnapshotPersistenceService::persistApplyRecord($apply);
            self::appendApplyLog($apply, $context);
            return $apply;
        }

        self::deleteGeneratedTempTree($tmpRelativePath);
        self::deleteGeneratedTempTree($backupRelativePath);
        $files = GuiStudioGeneratedFileTemplateService::generatedModuleFiles($context, $snapshot, $tmpRelativePath);
        $steps = [];
        $failed = false;
        foreach ($files as $relativePath => $content) {
            $writeResult = self::writeGeneratedTempFile((string)$relativePath, (string)$content);
            $written = $writeResult === 'created';
            $steps[] = [
                'artifact' => (string)$relativePath,
                'action' => 'create',
                'result' => $written ? 'applied' : 'failed',
                'message' => $written ? 'generated_file_' . $writeResult : 'generated_file_create_failed',
            ];
            if (!$written) {
                $failed = true;
                break;
            }
        }

        $tempValidation = $failed
            ? ['valid' => false, 'errors' => ['temp_generation_failed']]
            : self::validateGeneratedTempTree($tmpRelativePath);
        if (!$failed && empty($tempValidation['valid'])) {
            $failed = true;
            foreach ((array)($tempValidation['errors'] ?? []) as $error) {
                $steps[] = [
                    'artifact' => $tmpRelativePath,
                    'action' => 'validate',
                    'result' => 'failed',
                    'message' => (string)$error,
                ];
            }
        }

        $backupCreated = false;
        if (!$failed && is_dir($liveAbsolutePath)) {
            $backupParent = dirname($backupAbsolutePath);
            if (!is_dir($backupParent)) {
                mkdir($backupParent, 0775, true);
            }
            if (!rename($liveAbsolutePath, $backupAbsolutePath)) {
                $failed = true;
                $steps[] = [
                    'artifact' => $liveRelativePath,
                    'action' => 'backup_current',
                    'result' => 'failed',
                    'message' => 'current_module_backup_failed',
                ];
            } else {
                $backupCreated = true;
                $steps[] = [
                    'artifact' => $liveRelativePath,
                    'action' => 'backup_current',
                    'result' => 'applied',
                    'message' => 'current_module_backed_up',
                ];
            }
        }

        if (!$failed) {
            $parentDir = dirname($liveAbsolutePath);
            if ((file_exists($parentDir) && !is_dir($parentDir)) || (!is_dir($parentDir) && !mkdir($parentDir, 0775, true)) || !rename($tmpAbsolutePath, $liveAbsolutePath)) {
                $failed = true;
                $steps[] = [
                    'artifact' => $liveRelativePath,
                    'action' => 'commit',
                    'result' => 'failed',
                    'message' => 'live_move_failed',
                ];
                if ($backupCreated && !is_dir($liveAbsolutePath) && is_dir($backupAbsolutePath)) {
                    rename($backupAbsolutePath, $liveAbsolutePath);
                }
            } else {
                $steps[] = [
                    'artifact' => $liveRelativePath,
                    'action' => 'commit',
                    'result' => 'applied',
                    'message' => 'temp_moved_to_live',
                ];
                self::ensureGeneratedAppFiles($context);
            }
        }

        $snapshotPersisted = false;
        if (!$failed) {
            $snapshotPersisted = self::persistGeneratedSnapshot($snapshot, $context);
            if (!$snapshotPersisted) {
                self::deleteGeneratedLiveTree($liveRelativePath);
                $failed = true;
                $steps[] = [
                    'artifact' => GuiStudioApplyExecutionService::snapshotPathForCompileId($compileId),
                    'action' => 'persist_snapshot',
                    'result' => 'failed',
                    'message' => 'snapshot_persist_failed',
                ];
            } else {
                $steps[] = [
                    'artifact' => GuiStudioApplyExecutionService::snapshotPathForCompileId($compileId),
                    'action' => 'persist_snapshot',
                    'result' => 'applied',
                    'message' => 'snapshot_persisted',
                ];
            }
        }

        if ($failed) {
            self::deleteGeneratedTempTree($tmpRelativePath);
        } else {
            self::deleteGeneratedTempTree($backupRelativePath);
        }

        $status = $failed ? 'FAILED' : 'APPLIED';

        $apply = [
            'apply_id' => $applyId,
            'snapshot_id' => (string)($snapshot['snapshot_id'] ?? ''),
            'compile_id' => $compileId,
            'approval_id' => (string)($snapshot['approval_id'] ?? ''),
            'publish_approved' => !empty($snapshot['publish_approved']),
            'publish_gate_status' => (string)($snapshot['publish_gate_status'] ?? ''),
            'publish_decision_id' => (string)($snapshot['publish_decision_id'] ?? ''),
            'approved_by' => (string)($snapshot['approved_by'] ?? ''),
            'approval_timestamp' => (string)($snapshot['approval_timestamp'] ?? ''),
            'status' => $status,
            'started_at' => $startedAt,
            'completed_at' => gmdate('c'),
            'results' => array_map(static fn (array $step): array => [
                'artifact' => (string)($step['artifact'] ?? ''),
                'action' => (string)($step['action'] ?? ''),
                'status' => (string)($step['result'] ?? ''),
                'message' => (string)($step['message'] ?? ''),
            ], $steps),
            'steps' => $steps,
            'integrity' => ['snapshot_hash' => $snapshotHash, 'verified' => $hashVerified],
            'precondition_failures' => $failed ? ['apply_failed'] : [],
            'snapshot_persisted' => $snapshotPersisted,
            'generated_module' => [
                'app_key' => (string)$context['app_key'],
                'module_key' => (string)$context['module_key'],
                'route_path' => (string)$context['route_path'],
                'relative_path' => $liveRelativePath,
                'temp_path' => $tmpRelativePath,
            ],
        ];
        if ($status === 'APPLIED') {
            $apply['registry_updated'] = self::registerGeneratedAppVersion($context, $compileId, $snapshot);
            $apply['post_publish_verification'] = GuiStudioApplyExecutionService::verifyPostPublishState($snapshot, $apply, $context);
        }
        GuiStudioSnapshotPersistenceService::persistApplyRecord($apply);
        self::appendApplyLog($apply, $context);
        return $apply;
    }

    /**
     * Roll back a generated module to its compile-keyed stored snapshot files.
     *
     * Serialized by the global generated-rollback lock (300s stale). Preconditions
     * (snapshot found, generator match, valid context, safe live/route paths) fail
     * closed with a structured log. Restore files are re-staged from stored
     * module_files (live-prefix remapped into the restore temp tree), validated
     * (empty file set fails), the current live dir backed up, restore renamed
     * live (backup restored on rename failure), registry re-registered on
     * success, structured log appended, and the lock always released.
     *
     * @return array<string,mixed>
     */
    public static function rollbackGeneratedSnapshot(string $compileId): array
    {
        if (!self::acquireGeneratedRollbackLock()) {
            return [
                'rollback_id' => GuiStudioApprovalSnapshotService::previewUuid('generated-rollback:' . $compileId . ':locked'),
                'compile_id' => $compileId,
                'snapshot_id' => '',
                'status' => 'FAILED',
                'started_at' => gmdate('c'),
                'completed_at' => gmdate('c'),
                'steps' => [],
                'summary' => ['total' => 0, 'done' => 0, 'failed' => 0, 'skipped' => 0],
                'precondition_failures' => ['rollback_in_progress'],
                'message' => 'rollback_blocked',
            ];
        }

        try {
            $snapshotRecord = GuiStudioApplyExecutionService::loadGeneratedSnapshotByCompileId($compileId);
            $rollbackId = GuiStudioApprovalSnapshotService::previewUuid('generated-rollback:' . $compileId . ':' . gmdate('c'));
            $startedAt = gmdate('c');
            $steps = [];
            $preconditions = [];

            if ($snapshotRecord === []) {
                $preconditions[] = 'snapshot_not_found';
            }

            $context = is_array($snapshotRecord['generated_context'] ?? null) ? $snapshotRecord['generated_context'] : [];
            $modulePaths = is_array($snapshotRecord['module_paths'] ?? null) ? $snapshotRecord['module_paths'] : [];
            $storedCompileId = (string)($snapshotRecord['compile_id'] ?? $compileId);
            $snapshotId = (string)($snapshotRecord['snapshot_id'] ?? '');
            $generatorId = (string)($snapshotRecord['generated_by'] ?? '');
            $liveRelativePath = (string)($modulePaths['live_path'] ?? $context['relative_path'] ?? '');
            $liveAbsolutePath = GuiStudioGeneratedApplyPlanService::absolutePath($liveRelativePath);
            $restoreTmpRelativePath = self::generatedTempRelativePath('rollback_restore_' . $storedCompileId);
            $backupTmpRelativePath = self::generatedTempRelativePath('rollback_backup_' . $storedCompileId);
            $restoreTmpAbsolutePath = GuiStudioGeneratedApplyPlanService::absolutePath($restoreTmpRelativePath);
            $backupTmpAbsolutePath = GuiStudioGeneratedApplyPlanService::absolutePath($backupTmpRelativePath);

            if ($snapshotRecord !== [] && $generatorId !== self::FIRST_APPLY_GENERATOR_ID) {
                $preconditions[] = 'generator_mismatch';
            }
            if (!is_array($context) || $context === [] || !empty($context['errors'])) {
                $preconditions[] = 'invalid_snapshot_context';
            }
            if (!GuiStudioGeneratedApplyPlanService::isSafeGeneratedLivePath($liveRelativePath)) {
                $preconditions[] = 'unsafe_live_path';
            }
            if (!GuiStudioGeneratedApplyPlanService::isSafeGeneratedRoutePath((string)($context['route_path'] ?? ''))) {
                $preconditions[] = 'unsafe_route_path';
            }

            if ($preconditions !== []) {
                $result = [
                    'rollback_id' => $rollbackId,
                    'compile_id' => $storedCompileId,
                    'snapshot_id' => $snapshotId,
                    'status' => 'FAILED',
                    'started_at' => $startedAt,
                    'completed_at' => gmdate('c'),
                    'steps' => [],
                    'summary' => ['total' => 0, 'done' => 0, 'failed' => 0, 'skipped' => 0],
                    'precondition_failures' => array_values(array_unique($preconditions)),
                    'message' => 'rollback_blocked',
                ];
                self::appendStructuredApplyLog('rollback_failed', $result, $context);
                return $result;
            }

            self::deleteGeneratedTempTree($restoreTmpRelativePath);
            self::deleteGeneratedTempTree($backupTmpRelativePath);

            $files = self::snapshotModuleFilesForRestore($snapshotRecord, $restoreTmpRelativePath, $liveRelativePath);
            $failed = false;
            foreach ($files as $relativePath => $content) {
                $writeResult = self::writeGeneratedTempFile((string)$relativePath, (string)$content);
                $ok = $writeResult === 'created';
                $steps[] = [
                    'artifact' => (string)$relativePath,
                    'rollback_action' => 'restore',
                    'reversible' => true,
                    'result' => $ok ? 'done' : 'failed',
                    'message' => $ok ? 'restore_file_staged' : 'restore_file_stage_failed',
                ];
                if (!$ok) {
                    $failed = true;
                    break;
                }
            }

            $tempValidation = $failed
                ? ['valid' => false, 'errors' => ['restore_stage_failed']]
                : self::validateGeneratedTempTree($restoreTmpRelativePath);
            if (!$failed && empty($tempValidation['valid'])) {
                $failed = true;
                foreach ((array)($tempValidation['errors'] ?? []) as $error) {
                    $steps[] = [
                        'artifact' => $restoreTmpRelativePath,
                        'rollback_action' => 'validate',
                        'reversible' => true,
                        'result' => 'failed',
                        'message' => (string)$error,
                    ];
                }
            }

            if (!$failed && $files === []) {
                $failed = true;
                $steps[] = [
                    'artifact' => $restoreTmpRelativePath,
                    'rollback_action' => 'validate',
                    'reversible' => true,
                    'result' => 'failed',
                    'message' => 'snapshot_files_missing',
                ];
            }

            $backupCreated = false;
            if (!$failed && is_dir($liveAbsolutePath)) {
                $backupParent = dirname($backupTmpAbsolutePath);
                if (!is_dir($backupParent)) {
                    mkdir($backupParent, 0775, true);
                }
                if (!rename($liveAbsolutePath, $backupTmpAbsolutePath)) {
                    $failed = true;
                    $steps[] = [
                        'artifact' => $liveRelativePath,
                        'rollback_action' => 'backup_current',
                        'reversible' => true,
                        'result' => 'failed',
                        'message' => 'current_module_backup_failed',
                    ];
                } else {
                    $backupCreated = true;
                    $steps[] = [
                        'artifact' => $liveRelativePath,
                        'rollback_action' => 'backup_current',
                        'reversible' => true,
                        'result' => 'done',
                        'message' => 'current_module_backed_up',
                    ];
                }
            }

            if (!$failed) {
                $parentDir = dirname($liveAbsolutePath);
                if ((file_exists($parentDir) && !is_dir($parentDir)) || (!is_dir($parentDir) && !mkdir($parentDir, 0775, true)) || !rename($restoreTmpAbsolutePath, $liveAbsolutePath)) {
                    $failed = true;
                    $steps[] = [
                        'artifact' => $liveRelativePath,
                        'rollback_action' => 'restore_snapshot',
                        'reversible' => true,
                        'result' => 'failed',
                        'message' => 'snapshot_restore_failed',
                    ];
                    if ($backupCreated && !is_dir($liveAbsolutePath) && is_dir($backupTmpAbsolutePath)) {
                        rename($backupTmpAbsolutePath, $liveAbsolutePath);
                    }
                } else {
                    $steps[] = [
                        'artifact' => $liveRelativePath,
                        'rollback_action' => 'restore_snapshot',
                        'reversible' => true,
                        'result' => 'done',
                        'message' => 'snapshot_restored',
                    ];
                }
            }

            if ($failed) {
                self::deleteGeneratedTempTree($restoreTmpRelativePath);
            } else {
                self::deleteGeneratedTempTree($backupTmpRelativePath);
            }

            $summary = self::summarizeGeneratedRollbackSteps($steps);
            $result = [
                'rollback_id' => $rollbackId,
                'compile_id' => $storedCompileId,
                'snapshot_id' => $snapshotId,
                'status' => $failed ? 'FAILED' : 'COMPLETED',
                'started_at' => $startedAt,
                'completed_at' => gmdate('c'),
                'steps' => $steps,
                'summary' => $summary,
                'precondition_failures' => $failed ? ['rollback_failed'] : [],
                'message' => $failed ? 'rollback_failed' : 'rollback_completed',
                'generated_module' => [
                    'app_key' => (string)($context['app_key'] ?? ''),
                    'module_key' => (string)($context['module_key'] ?? ''),
                    'route_path' => (string)($context['route_path'] ?? ''),
                    'relative_path' => $liveRelativePath,
                ],
            ];
            if (!$failed) {
                self::registerGeneratedAppVersion($context, $storedCompileId, $snapshotRecord);
            }
            self::appendStructuredApplyLog($failed ? 'rollback_failed' : 'rollback_completed', $result, $context);
            return $result;
        } finally {
            self::releaseGeneratedRollbackLock();
        }
    }

    /** Generated app dir allowlist: apps/Generated/<[a-z0-9_]+> only (no leading slash, backslash, or '..'). */
    public static function isSafeGeneratedAppPath(string $path): bool
    {
        if ($path === '' || str_starts_with($path, '/') || str_contains($path, '\\') || str_contains($path, '..')) {
            return false;
        }
        return (bool)preg_match('#^apps/Generated/[a-z0-9_]+$#', $path);
    }

    /**
     * Ensure app-level manifest.json/styles.css exist for a committed generated app.
     *
     * No-ops for invalid app keys, unsafe app paths, or missing app dirs;
     * existing files are never overwritten (operator edits preserved).
     *
     * @param array<string,mixed> $context
     */
    public static function ensureGeneratedAppFiles(array $context): void
    {
        $appKey = (string)$context['app_key'];
        if ($appKey === '' || !preg_match('#^[a-z0-9_]+$#', $appKey)) {
            return;
        }
        $appRelative = self::GENERATED_ROOT . '/' . $appKey;
        if (!self::isSafeGeneratedAppPath($appRelative)) {
            return;
        }
        $appAbsolute = GuiStudioGeneratedApplyPlanService::absolutePath($appRelative);
        if (!is_dir($appAbsolute)) {
            return;
        }
        $manifestAbsolute = $appAbsolute . '/manifest.json';
        if (!is_file($manifestAbsolute)) {
            $appDisplayName = (string)($context['app_display_name'] ?? $appKey);
            file_put_contents($manifestAbsolute, GuiStudioGeneratedFileTemplateService::generatedAppManifestFile($appKey, $appDisplayName), LOCK_EX);
        }
        $stylesAbsolute = $appAbsolute . '/styles.css';
        if (!is_file($stylesAbsolute)) {
            file_put_contents($stylesAbsolute, GuiStudioGeneratedFileTemplateService::generatedAppStylesFile($appKey), LOCK_EX);
        }
    }

    /**
     * Create-only temp file write returning created|failed.
     *
     * Rejects unsafe temp paths and any pre-existing file (staging must start
     * clean — callers delete the temp tree first); creates parent dirs (0775)
     * and writes with LOCK_EX.
     */
    public static function writeGeneratedTempFile(string $relativePath, string $content): string
    {
        if (!self::isSafeGeneratedTempFilePath($relativePath)) {
            return 'failed';
        }
        $root = rtrim((string)(defined('APP_ROOT') ? APP_ROOT : ''), '/');
        $absolutePath = $root . '/' . $relativePath;
        if (is_file($absolutePath)) {
            return 'failed';
        }
        $dir = dirname($absolutePath);
        if (!is_dir($dir) && !mkdir($dir, 0775, true)) {
            return 'failed';
        }
        return file_put_contents($absolutePath, $content, LOCK_EX) !== false ? 'created' : 'failed';
    }

    /**
     * Exact generated-template allowlist under apps/Generated/tmp/<stem>/.
     *
     * Only manifest.json, module.json, routes.php, navigation.php, styles.css,
     * lang/<xx>.php, Controllers/<Class>.php, Providers/<Name>Provider.php, and
     * Views/<view>.php may be staged; everything else is unsafe.
     */
    public static function isSafeGeneratedTempFilePath(string $path): bool
    {
        if ($path === '' || str_starts_with($path, '/') || str_contains($path, '\\') || str_contains($path, '..')) {
            return false;
        }
        return (bool)preg_match('#^apps/Generated/tmp/[a-zA-Z0-9_\\-]+/(manifest\\.json|module\\.json|routes\\.php|navigation\\.php|styles\\.css|lang/[a-z]{2}\\.php|Controllers/[A-Za-z0-9_]+\\.php|Providers/[A-Za-z0-9_]+Provider\\.php|Views/[a-z0-9_]+\\.php)$#', $path);
    }

    /** Compile-keyed temp-tree relative path (sanitized stem; empty falls back to compile_unknown). */
    public static function generatedTempRelativePath(string $compileId): string
    {
        $safe = preg_replace('/[^a-zA-Z0-9_\\-]/', '_', $compileId) ?? '';
        $safe = trim($safe, '_-');
        if ($safe === '') {
            $safe = 'compile_unknown';
        }
        return self::GENERATED_TMP_ROOT . '/' . $safe;
    }

    /**
     * Validate a staged temp tree before commit/restore.
     *
     * Requires manifest.json/module.json/routes.php/navigation.php, parseable
     * JSON manifests, and PHP templates free of eval/shell_exec/proc_open (and
     * readable). An unsafe temp dir short-circuits to unsafe_temp_path.
     *
     * @return array{valid:bool,errors:array<int,string>}
     */
    public static function validateGeneratedTempTree(string $tmpRelativePath): array
    {
        $errors = [];
        if (!self::isSafeGeneratedTempDir($tmpRelativePath)) {
            return ['valid' => false, 'errors' => ['unsafe_temp_path']];
        }
        $base = GuiStudioGeneratedApplyPlanService::absolutePath($tmpRelativePath);
        $required = [
            'manifest.json',
            'module.json',
            'routes.php',
            'navigation.php',
        ];
        foreach ($required as $file) {
            if (!is_file($base . '/' . $file)) {
                $errors[] = 'missing_temp_file:' . $file;
            }
        }
        foreach (['manifest.json', 'module.json'] as $file) {
            $raw = is_file($base . '/' . $file) ? @file_get_contents($base . '/' . $file) : false;
            if ($raw === false || !is_array(json_decode((string)$raw, true))) {
                $errors[] = 'invalid_json:' . $file;
            }
        }
        foreach (glob($base . '/{routes.php,navigation.php,Controllers/*.php,Providers/*.php,Views/*.php}', GLOB_BRACE) ?: [] as $file) {
            $content = @file_get_contents($file);
            if ($content === false || str_contains($content, 'eval(') || str_contains($content, 'shell_exec') || str_contains($content, 'proc_open')) {
                $errors[] = 'unsafe_php_template:' . basename($file);
            }
        }

        return [
            'valid' => $errors === [],
            'errors' => array_values(array_unique($errors)),
        ];
    }

    /** Recursively delete a temp tree (safe-temp-dir gated, child-first; unsafe/missing paths are no-ops). */
    public static function deleteGeneratedTempTree(string $tmpRelativePath): void
    {
        if (!self::isSafeGeneratedTempDir($tmpRelativePath)) {
            return;
        }
        $base = GuiStudioGeneratedApplyPlanService::absolutePath($tmpRelativePath);
        if (!is_dir($base)) {
            return;
        }
        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($base, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($files as $fileInfo) {
            $path = $fileInfo->getPathname();
            if ($fileInfo->isDir()) {
                @rmdir($path);
            } elseif ($fileInfo->isFile()) {
                @unlink($path);
            }
        }
        @rmdir($base);
    }

    /** Temp-dir allowlist: apps/Generated/tmp/<stem> only (no leading slash, backslash, or '..'). */
    public static function isSafeGeneratedTempDir(string $path): bool
    {
        if ($path === '' || str_starts_with($path, '/') || str_contains($path, '\\') || str_contains($path, '..')) {
            return false;
        }
        return (bool)preg_match('#^apps/Generated/tmp/[a-zA-Z0-9_\\-]+$#', $path);
    }

    /**
     * Whether another generated module/app already owns $routePath.
     *
     * The same live manifest's own route is ignored (idempotent re-apply);
     * definitions come from the GuiStudioService facade reads.
     */
    public static function generatedRouteExists(string $routePath, string $liveRelativePath): bool
    {
        $sameManifestPath = rtrim($liveRelativePath, '/') . '/manifest.json';
        foreach (GuiStudioService::generatedModuleDefinitions(false) as $module) {
            if (!is_array($module)) {
                continue;
            }
            if ((string)($module['route_path'] ?? '') === $routePath) {
                if ((string)($module['manifest_path'] ?? '') === $sameManifestPath) {
                    continue;
                }
                return true;
            }
        }
        foreach (GuiStudioService::studioRegistryApps() as $app) {
            if (is_array($app) && (string)($app['route_path'] ?? '') === $routePath) {
                return true;
            }
        }
        return false;
    }

    /**
     * Register/refresh the generated app version in apps_registry after apply/rollback.
     *
     * Requires sanitized app+module keys and a compile id; sets
     * current_version, enabled status, deduped modules, and publish/approval
     * provenance from the snapshot (module_origin defaults to the first-apply
     * generator). Returns registry persistence success.
     *
     * @param array<string,mixed> $context
     * @param array<string,mixed> $snapshot
     */
    public static function registerGeneratedAppVersion(array $context, string $compileId, array $snapshot = []): bool
    {
        $appKey = StudioMetadataService::generatedKey((string)($context['app_key'] ?? ''));
        $moduleKey = StudioMetadataService::generatedKey((string)($context['module_key'] ?? ''));
        if ($appKey === '' || $moduleKey === '' || $compileId === '') {
            return false;
        }
        $registry = GuiStudioApplyExecutionService::loadGeneratedAppRegistry();
        $now = gmdate('c');
        $entry = is_array($registry[$appKey] ?? null) ? $registry[$appKey] : [
            'current_version' => '',
            'status' => 'installed',
            'modules' => [],
            'created_at' => $now,
            'updated_at' => $now,
        ];
        $modules = is_array($entry['modules'] ?? null) ? $entry['modules'] : [];
        $modules[] = $moduleKey;
        $entry['current_version'] = $compileId;
        $entry['status'] = 'enabled';
        $entry['modules'] = array_values(array_unique(array_map('strval', $modules)));
        $entry['publish_approved'] = !empty($snapshot['publish_approved']);
        $entry['publish_gate_status'] = (string)($snapshot['publish_gate_status'] ?? '');
        $entry['publish_decision_id'] = (string)($snapshot['publish_decision_id'] ?? '');
        $entry['approved_by'] = (string)($snapshot['approved_by'] ?? '');
        $entry['approval_timestamp'] = (string)($snapshot['approval_timestamp'] ?? '');
        $entry['module_origin'] = (string)($snapshot['generated_by'] ?? self::FIRST_APPLY_GENERATOR_ID);
        $entry['created_at'] = (string)($entry['created_at'] ?? $now);
        $entry['updated_at'] = $now;
        $registry[$appKey] = $entry;
        return self::persistGeneratedAppRegistry($registry);
    }

    /**
     * Normalize + atomically persist the generated-apps registry.
     *
     * Sanitizes app/module keys (empty/`tmp` apps skipped), whitelists
     * statuses (unknown -> disabled), dedupes modules, round-trip-validates
     * the JSON, then temp+rename writes it.
     *
     * @param array<string,mixed> $registry
     */
    public static function persistGeneratedAppRegistry(array $registry): bool
    {
        $normalized = [];
        foreach ($registry as $appKey => $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $safeAppKey = StudioMetadataService::generatedKey((string)$appKey);
            if ($safeAppKey === '' || $safeAppKey === 'tmp') {
                continue;
            }
            $status = strtolower((string)($entry['status'] ?? 'disabled'));
            if (!in_array($status, self::GENERATED_APP_STATUSES, true)) {
                $status = 'disabled';
            }
            $modules = [];
            foreach ((array)($entry['modules'] ?? []) as $moduleKey) {
                $safeModuleKey = StudioMetadataService::generatedKey((string)$moduleKey);
                if ($safeModuleKey !== '') {
                    $modules[] = $safeModuleKey;
                }
            }
            $normalized[$safeAppKey] = [
                'current_version' => (string)($entry['current_version'] ?? ''),
                'status' => $status,
                'modules' => array_values(array_unique($modules)),
                'publish_approved' => !empty($entry['publish_approved']),
                'publish_gate_status' => (string)($entry['publish_gate_status'] ?? ''),
                'publish_decision_id' => (string)($entry['publish_decision_id'] ?? ''),
                'approved_by' => (string)($entry['approved_by'] ?? ''),
                'approval_timestamp' => (string)($entry['approval_timestamp'] ?? ''),
                'module_origin' => (string)($entry['module_origin'] ?? ''),
                'created_at' => (string)($entry['created_at'] ?? gmdate('c')),
                'updated_at' => (string)($entry['updated_at'] ?? gmdate('c')),
            ];
        }

        $path = GuiStudioApplyExecutionService::generatedAppsRegistryPath();
        $dir = dirname($path);
        if (!is_dir($dir) && !mkdir($dir, 0775, true)) {
            return false;
        }
        $json = json_encode($normalized, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($json === false || json_decode($json, true) === null) {
            return false;
        }
        $tmp = $dir . '/.apps_registry.' . bin2hex(random_bytes(4)) . '.tmp';
        return file_put_contents($tmp, $json, LOCK_EX) !== false && rename($tmp, $path);
    }

    /** Absolute path of the global generated-rollback lock file. */
    public static function generatedRollbackLockPath(): string
    {
        return GuiStudioSnapshotPersistenceService::storageAbsolutePath(self::APPSTUDIO_STORAGE_ROOT . '/.generated_rollback.lock');
    }

    /** Whether a generated rollback lock is live; locks older than 300s are stale-unlinked and reported free. */
    public static function generatedRollbackInProgress(): bool
    {
        $path = self::generatedRollbackLockPath();
        if (!is_file($path)) {
            return false;
        }
        $mtime = @filemtime($path);
        if ($mtime !== false && (time() - $mtime) > 300) {
            @unlink($path);
            return false;
        }
        return true;
    }

    /** Acquire the global generated-rollback lock via O_EXCL create (pid recorded); false when already held. */
    public static function acquireGeneratedRollbackLock(): bool
    {
        if (self::generatedRollbackInProgress()) {
            return false;
        }
        $path = self::generatedRollbackLockPath();
        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $handle = @fopen($path, 'x');
        if ($handle === false) {
            return false;
        }
        fwrite($handle, (string)getmypid());
        fclose($handle);
        return true;
    }

    /** Release the generated-rollback lock by unlinking its path (no ownership token). */
    public static function releaseGeneratedRollbackLock(): void
    {
        $path = self::generatedRollbackLockPath();
        if (is_file($path)) {
            @unlink($path);
        }
    }

    /**
     * Stamp first-apply provenance + derived module paths onto the snapshot.
     *
     * generated_by is forced to FIRST_APPLY_GENERATOR_ID, parent_compile_id is
     * resolved from context, and module_paths precomputes live/manifest/module/
     * routes/navigation/view/controller paths used by rollback restore.
     *
     * @param array<string,mixed> $snapshot
     * @param array<string,mixed> $context
     * @return array<string,mixed>
     */
    public static function bindGeneratedSnapshotContext(array $snapshot, array $context): array
    {
        $snapshot['generated_by'] = self::FIRST_APPLY_GENERATOR_ID;
        $snapshot['parent_compile_id'] = GuiStudioGeneratedApplyPlanService::findGeneratedParentCompileId($context);
        $snapshot['generated_context'] = $context;
        $snapshot['module_paths'] = [
            'live_path' => (string)($context['relative_path'] ?? ''),
            'route_path' => (string)($context['route_path'] ?? ''),
            'manifest_path' => (string)($context['relative_path'] ?? '') . '/manifest.json',
            'module_path' => (string)($context['relative_path'] ?? '') . '/module.json',
            'routes_path' => (string)($context['relative_path'] ?? '') . '/routes.php',
            'navigation_path' => (string)($context['relative_path'] ?? '') . '/navigation.php',
            'view_path' => (string)($context['relative_path'] ?? '') . '/Views/' . (string)($context['view_file'] ?? 'index.php'),
            'controller_path' => (string)($context['relative_path'] ?? '') . '/Controllers/' . (string)($context['controller_class'] ?? '') . '.php',
        ];
        return $snapshot;
    }

    /**
     * Append one schema-versioned NDJSON apply/rollback log entry.
     *
     * The entry whitelists identity/publish/verification/app-module fields;
     * timestamp prefers the payload completed_at. JSON failure skips silently.
     *
     * @param array<string,mixed> $payload
     * @param array<string,mixed> $context
     */
    public static function appendStructuredApplyLog(string $event, array $payload, array $context): void
    {
        $storageDir = GuiStudioSnapshotPersistenceService::storageAbsolutePath(self::APPSTUDIO_STORAGE_ROOT);
        if (!is_dir($storageDir)) {
            mkdir($storageDir, 0775, true);
        }
        $entry = [
            'schema_version' => self::APPSTUDIO_APPLY_LOG_SCHEMA,
            'event' => $event,
            'compile_id' => (string)($payload['compile_id'] ?? ''),
            'snapshot_id' => (string)($payload['snapshot_id'] ?? ''),
            'apply_id' => (string)($payload['apply_id'] ?? ''),
            'rollback_id' => (string)($payload['rollback_id'] ?? ''),
            'publish_approved' => !empty($payload['publish_approved']),
            'publish_gate_status' => (string)($payload['publish_gate_status'] ?? ''),
            'publish_decision_id' => (string)($payload['publish_decision_id'] ?? ''),
            'approved_by' => (string)($payload['approved_by'] ?? ''),
            'approval_timestamp' => (string)($payload['approval_timestamp'] ?? ''),
            'verification_status' => (string)($payload['post_publish_verification']['status'] ?? ''),
            'app_key' => (string)($context['app_key'] ?? ''),
            'module_key' => (string)($context['module_key'] ?? ''),
            'timestamp' => (string)($payload['completed_at'] ?? gmdate('c')),
            'status' => (string)($payload['status'] ?? 'UNKNOWN'),
        ];
        $line = json_encode($entry, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($line === false) {
            return;
        }
        file_put_contents($storageDir . '/apply_log.ndjson', $line . "\n", FILE_APPEND | LOCK_EX);
    }

    /** Append an apply log entry named apply_<lowercased status> via the structured logger. */
    public static function appendApplyLog(array $apply, array $context): void
    {
        self::appendStructuredApplyLog('apply_' . strtolower((string)($apply['status'] ?? 'unknown')), $apply, $context);
    }

    /**
     * Persist the compile-keyed generated snapshot record (full module_files included).
     *
     * Requires a compile id + safe live path. The schema-versioned record carries
     * approval/publish provenance, artifacts, module_paths/context, and regenerated
     * module_files for rollback restore. Atomic temp+rename; history event only on
     * persisted success. False on validation/encode/write failure (caller fails apply).
     *
     * @param array<string,mixed> $snapshot
     * @param array<string,mixed> $context
     */
    public static function persistGeneratedSnapshot(array $snapshot, array $context): bool
    {
        $compileId = (string)($snapshot['compile_id'] ?? '');
        if ($compileId === '' || !GuiStudioGeneratedApplyPlanService::isSafeGeneratedLivePath((string)($context['relative_path'] ?? ''))) {
            return false;
        }

        $relativePath = GuiStudioApplyExecutionService::snapshotPathForCompileId($compileId);
        $targetFile = GuiStudioSnapshotPersistenceService::storageAbsolutePath($relativePath);
        $dir = dirname($targetFile);
        if (!is_dir($dir) && !mkdir($dir, 0775, true)) {
            return false;
        }

        $record = [
            'schema_version' => self::APPSTUDIO_SNAPSHOT_SCHEMA,
            'compile_id' => $compileId,
            'parent_compile_id' => $snapshot['parent_compile_id'] ?? null,
            'snapshot_id' => (string)($snapshot['snapshot_id'] ?? ''),
            'approval_id' => (string)($snapshot['approval_id'] ?? ''),
            'snapshot_hash' => (string)($snapshot['snapshot_hash'] ?? ''),
            'generated_by' => self::FIRST_APPLY_GENERATOR_ID,
            'timestamp' => gmdate('c'),
            'created_at' => (string)($snapshot['created_at'] ?? gmdate('c')),
            'approval_valid' => !empty($snapshot['approval_valid']),
            'publish_approved' => !empty($snapshot['publish_approved']),
            'publish_gate_status' => (string)($snapshot['publish_gate_status'] ?? ''),
            'publish_decision_id' => (string)($snapshot['publish_decision_id'] ?? ''),
            'approved_by' => (string)($snapshot['approved_by'] ?? ''),
            'approval_timestamp' => (string)($snapshot['approval_timestamp'] ?? ''),
            'approval_summary' => is_array($snapshot['approval_summary'] ?? null) ? $snapshot['approval_summary'] : [],
            'risk_summary' => is_array($snapshot['risk_summary'] ?? null) ? $snapshot['risk_summary'] : [],
            'integrity' => is_array($snapshot['integrity'] ?? null) ? $snapshot['integrity'] : [],
            'artifacts' => is_array($snapshot['artifacts'] ?? null) ? array_values(array_filter($snapshot['artifacts'], 'is_array')) : [],
            'module_paths' => is_array($snapshot['module_paths'] ?? null) ? $snapshot['module_paths'] : [],
            'generated_context' => $context,
            'module_files' => GuiStudioGeneratedFileTemplateService::generatedModuleFiles($context, $snapshot),
        ];

        $json = json_encode($record, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            return false;
        }
        $tmpFile = $dir . '/.' . GuiStudioApplyExecutionService::safeStorageId($compileId) . '.' . bin2hex(random_bytes(4)) . '.tmp';
        $persisted = file_put_contents($tmpFile, $json, LOCK_EX) !== false && rename($tmpFile, $targetFile);
        if ($persisted) {
            GuiStudioSnapshotPersistenceService::recordHistoryEvent([
                'event' => 'generated_snapshot_persisted',
                'snapshot_id' => (string)($snapshot['snapshot_id'] ?? ''),
                'compile_id' => $compileId,
                'parent_compile_id' => $snapshot['parent_compile_id'] ?? null,
                'snapshot_hash' => (string)($snapshot['snapshot_hash'] ?? ''),
                'occurred_at' => gmdate('c'),
            ]);
        }
        return $persisted;
    }

    /**
     * Remap stored live module_files into the restore temp tree.
     *
     * Only string contents under the live-path prefix are kept (suffix
     * preserved); foreign entries are dropped so a tampered snapshot cannot
     * stage writes outside the restore tree (temp writes revalidate anyway).
     *
     * @param array<string,mixed> $snapshotRecord
     * @return array<string,string>
     */
    public static function snapshotModuleFilesForRestore(array $snapshotRecord, string $restoreTmpRelativePath, string $liveRelativePath): array
    {
        $storedFiles = is_array($snapshotRecord['module_files'] ?? null) ? $snapshotRecord['module_files'] : [];
        $files = [];
        foreach ($storedFiles as $relativePath => $content) {
            $sourcePath = (string)$relativePath;
            if (!is_string($content) || !str_starts_with($sourcePath, rtrim($liveRelativePath, '/') . '/')) {
                continue;
            }
            $suffix = substr($sourcePath, strlen(rtrim($liveRelativePath, '/') . '/'));
            $files[rtrim($restoreTmpRelativePath, '/') . '/' . $suffix] = $content;
        }
        return $files;
    }

    /** Recursively delete a live generated tree (safe-live-path gated; used when snapshot persistence fails post-commit). */
    public static function deleteGeneratedLiveTree(string $liveRelativePath): void
    {
        if (!GuiStudioGeneratedApplyPlanService::isSafeGeneratedLivePath($liveRelativePath)) {
            return;
        }
        $base = GuiStudioGeneratedApplyPlanService::absolutePath($liveRelativePath);
        if (!is_dir($base)) {
            return;
        }
        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($base, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($files as $fileInfo) {
            $path = $fileInfo->getPathname();
            if ($fileInfo->isDir()) {
                @rmdir($path);
            } elseif ($fileInfo->isFile()) {
                @unlink($path);
            }
        }
        @rmdir($base);
    }

    /** Tally generated rollback steps (done/skipped exact; anything else counts failed — fail-closed). */
    public static function summarizeGeneratedRollbackSteps(array $steps): array
    {
        $summary = ['total' => 0, 'done' => 0, 'failed' => 0, 'skipped' => 0];
        foreach ($steps as $step) {
            if (!is_array($step)) {
                continue;
            }
            $summary['total']++;
            $result = strtolower((string)($step['result'] ?? 'failed'));
            if ($result === 'done') {
                $summary['done']++;
            } elseif ($result === 'skipped') {
                $summary['skipped']++;
            } else {
                $summary['failed']++;
            }
        }
        return $summary;
    }
}
