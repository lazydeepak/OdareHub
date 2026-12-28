<?php

declare(strict_types=1);

namespace Apps\Studio\Services;

/**
 * Responsibility: Studio governed apply execution engine
 * (extracted Pass 267 from GuiStudioService; behavior verbatim).
 * Effect: executes snapshot applies as recorded steps confined by
 * rollback-service safe paths — precondition denials (approval,
 * stale snapshot hash, publish gate), idempotency and concurrency
 * locks, stop-on-failure step execution, rollback binding and
 * post-publish verification — persisting apply/snapshot records and
 * history events through the snapshot persistence service. Approval
 * planning, rollback execution and persistence stay in their owning
 * services; GuiStudioService keeps delegating facades. Compile
 * constants are mirrored here and must stay in sync with facade
 * copies. The legacy non-safe executeArtifact() duplicate (zero
 * callers) was removed in this pass.
 */
final class GuiStudioApplyExecutionService
{
    private const GENERATED_APP_STATUSES = ['installed', 'enabled', 'disabled', 'removed'];

    private const APPSTUDIO_STORAGE_ROOT = 'storage/appstudio';

    public static function loadGeneratedAppRegistry(): array
    {
        $path = self::generatedAppsRegistryPath();
        if (!is_file($path)) {
            return [];
        }
        $raw = @file_get_contents($path);
        $decoded = $raw !== false ? json_decode((string)$raw, true) : null;
        if (!is_array($decoded)) {
            return [];
        }

        $entries = is_array($decoded['apps'] ?? null) ? $decoded['apps'] : $decoded;
        $registry = [];
        foreach ($entries as $appKey => $entry) {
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
            $registry[$safeAppKey] = [
                'current_version' => (string)($entry['current_version'] ?? ''),
                'status' => $status,
                'modules' => array_values(array_unique($modules)),
                'publish_approved' => !empty($entry['publish_approved']),
                'publish_gate_status' => (string)($entry['publish_gate_status'] ?? ''),
                'publish_decision_id' => (string)($entry['publish_decision_id'] ?? ''),
                'approved_by' => (string)($entry['approved_by'] ?? ''),
                'approval_timestamp' => (string)($entry['approval_timestamp'] ?? ''),
                'module_origin' => (string)($entry['module_origin'] ?? ''),
                'created_at' => (string)($entry['created_at'] ?? ''),
                'updated_at' => (string)($entry['updated_at'] ?? ''),
            ];
        }

        return $registry;
    }

    public static function loadGeneratedLiveManifest(string $liveRelativePath): array
    {
        if (!GuiStudioGeneratedApplyPlanService::isSafeGeneratedLivePath($liveRelativePath)) {
            return [];
        }
        $manifestFile = GuiStudioGeneratedApplyPlanService::absolutePath(rtrim($liveRelativePath, '/') . '/manifest.json');
        if (!is_file($manifestFile)) {
            return [];
        }
        $raw = @file_get_contents($manifestFile);
        $manifest = $raw !== false ? json_decode((string)$raw, true) : null;
        return is_array($manifest) ? $manifest : [];
    }

    public static function generatedAppsRegistryPath(): string
    {
        return GuiStudioSnapshotPersistenceService::storageAbsolutePath(self::APPSTUDIO_STORAGE_ROOT . '/apps_registry.json');
    }

    public static function snapshotPathForCompileId(string $compileId): string
    {
        $safeCompileId = self::safeStorageId($compileId);
        if ($safeCompileId === '') {
            $safeCompileId = 'compile_unknown';
        }
        return self::APPSTUDIO_STORAGE_ROOT . '/snapshots/' . $safeCompileId . '.json';
    }

    public static function safeStorageId(string $value): string
    {
        $safe = preg_replace('/[^a-zA-Z0-9_\\-]/', '_', $value) ?? '';
        return trim($safe, '_-');
    }

    public static function loadGeneratedSnapshotByCompileId(string $compileId): array
    {
        $targetFile = GuiStudioSnapshotPersistenceService::storageAbsolutePath(self::snapshotPathForCompileId($compileId));
        if (!is_file($targetFile)) {
            return [];
        }
        $raw = @file_get_contents($targetFile);
        $record = $raw !== false ? json_decode((string)$raw, true) : null;
        return is_array($record) ? $record : [];
    }

    public static function applyWithTransaction(array $snapshot): array
    {
        $applyId = GuiStudioApprovalSnapshotService::previewUuid('apply:' . (string)($snapshot['snapshot_id'] ?? '') . ':' . gmdate('c'));
        $startedAt = gmdate('c');

        // --- Precondition checks ---
        $approvalSummary = is_array($snapshot['approval_summary'] ?? null) ? $snapshot['approval_summary'] : [];
        $approvalValid = !empty($snapshot['approval_valid']);
        $decision = strtolower((string)($approvalSummary['decision'] ?? ''));
        $blockedItems = (int)($approvalSummary['blocked_count'] ?? 0);
        $snapshotHash = (string)($snapshot['snapshot_hash'] ?? '');
        $recomputedHash = GuiStudioApprovalSnapshotService::computeSnapshotHash($snapshot);
        $hashVerified = $snapshotHash !== '' && hash_equals($snapshotHash, $recomputedHash);
        $publishFailures = GuiStudioApprovalSnapshotService::publishGatePreconditionFailures($snapshot);

        $preconditionFailed = !$approvalValid || $decision !== 'approved' || $blockedItems > 0 || !$hashVerified || $publishFailures !== [];

        if ($preconditionFailed) {
            $reasons = [];
            if (!$approvalValid) {
                $reasons[] = 'approval_invalid';
            }
            if ($decision !== 'approved') {
                $reasons[] = 'decision_not_approved';
            }
            if ($blockedItems > 0) {
                $reasons[] = 'blocked_items_present';
            }
            if (!$hashVerified) {
                $reasons[] = 'snapshot_hash_mismatch';
            }
            foreach ($publishFailures as $failure) {
                $reasons[] = $failure;
            }

            return [
                'apply_id' => $applyId,
                'snapshot_id' => (string)($snapshot['snapshot_id'] ?? ''),
                'compile_id' => (string)($snapshot['compile_id'] ?? ''),
                'approval_id' => (string)($snapshot['approval_id'] ?? ''),
                'status' => 'FAILED',
                'started_at' => $startedAt,
                'completed_at' => gmdate('c'),
                'steps' => [],
                'results' => [],
                'integrity' => [
                    'snapshot_hash' => $snapshotHash,
                    'verified' => $hashVerified,
                ],
                'precondition_failures' => $reasons,
                'rollback_binding' => [],
            ];
        }

        // --- Phase 13: Idempotency guard ---
        $snapshotIdForHardening = (string)($snapshot['snapshot_id'] ?? '');
        $alreadyApplied = GuiStudioSnapshotPersistenceService::isSnapshotAlreadyApplied($snapshotIdForHardening);
        if ($alreadyApplied['applied']) {
            return [
                'apply_id' => $applyId,
                'snapshot_id' => $snapshotIdForHardening,
                'compile_id' => (string)($snapshot['compile_id'] ?? ''),
                'approval_id' => (string)($snapshot['approval_id'] ?? ''),
                'status' => 'FAILED',
                'started_at' => $startedAt,
                'completed_at' => gmdate('c'),
                'steps' => [],
                'results' => [],
                'integrity' => ['snapshot_hash' => $snapshotHash, 'verified' => $hashVerified],
                'precondition_failures' => ['snapshot_already_applied'],
                'duplicate_of_apply_id' => $alreadyApplied['apply_id'],
                'rollback_binding' => [],
            ];
        }

        // --- Phase 13: Concurrency lock ---
        if (!self::acquireApplyLock($snapshotIdForHardening)) {
            return [
                'apply_id' => $applyId,
                'snapshot_id' => $snapshotIdForHardening,
                'compile_id' => (string)($snapshot['compile_id'] ?? ''),
                'approval_id' => (string)($snapshot['approval_id'] ?? ''),
                'status' => 'FAILED',
                'started_at' => $startedAt,
                'completed_at' => gmdate('c'),
                'steps' => [],
                'results' => [],
                'integrity' => ['snapshot_hash' => $snapshotHash, 'verified' => $hashVerified],
                'precondition_failures' => ['concurrent_apply_in_progress'],
                'rollback_binding' => [],
            ];
        }

        // --- Build rollback plan upfront (no side effects) ---
        $rollbackPlan = GuiStudioRollbackService::buildRollbackPlan($snapshot);

        // --- Persist snapshot record (history) ---
        GuiStudioSnapshotPersistenceService::persistSnapshot($snapshot);
        $artifacts = is_array($snapshot['artifacts'] ?? null) ? $snapshot['artifacts'] : [];
        $steps = [];
        $overallFailed = false;

        try {
            foreach ($artifacts as $artifact) {
                if (!is_array($artifact)) {
                    continue;
                }
                $step = self::executeArtifactSafely($artifact);
                $steps[] = $step;
                if ($step['result'] === 'failed') {
                    $overallFailed = true;
                    break; // stop immediately on failure
                }
            }

            $status = $overallFailed ? 'FAILED' : 'APPLIED';

            $apply = [
                'apply_id' => $applyId,
                'snapshot_id' => (string)($snapshot['snapshot_id'] ?? ''),
                'compile_id' => (string)($snapshot['compile_id'] ?? ''),
                'approval_id' => (string)($snapshot['approval_id'] ?? ''),
                'status' => $status,
                'started_at' => $startedAt,
                'completed_at' => gmdate('c'),
                'steps' => $steps,
                'results' => array_map(static fn (array $s): array => [
                    'artifact' => (string)($s['artifact'] ?? ''),
                    'action' => (string)($s['action'] ?? ''),
                    'status' => $s['result'] === 'applied' ? 'applied' : 'failed',
                    'message' => (string)($s['message'] ?? ''),
                ], $steps),
                'integrity' => [
                    'snapshot_hash' => $snapshotHash,
                    'verified' => $hashVerified,
                ],
            ];

            $apply = GuiStudioRollbackService::bindRollbackToApply($apply, $rollbackPlan);

            if ($status === 'APPLIED') {
                $apply['post_publish_verification'] = self::verifyPostPublishState($snapshot, $apply);
            }

            GuiStudioSnapshotPersistenceService::persistApplyRecord($apply);

            GuiStudioSnapshotPersistenceService::recordHistoryEvent([
                'event' => 'apply_' . strtolower($status),
                'apply_id' => $applyId,
                'snapshot_id' => (string)($snapshot['snapshot_id'] ?? ''),
                'status' => $status,
                'occurred_at' => gmdate('c'),
            ]);

        } finally {
            self::releaseApplyLock($snapshotIdForHardening);
        }

        return $apply;
    }

    public static function executeArtifactSafely(array $artifact): array
    {
        $artifactId = (string)($artifact['artifact_id'] ?? '');
        $targetPath = (string)($artifact['target_path'] ?? '');
        $riskLevel = strtoupper((string)($artifact['risk_level'] ?? ''));
        $ownershipScope = strtolower((string)($artifact['ownership_scope'] ?? 'unknown'));
        $changeType = strtolower((string)($artifact['change_type'] ?? 'create'));

        // Block Core (/app/*)
        if (
            str_starts_with($targetPath, 'app/')
            || str_starts_with($targetPath, '/app/')
            || strtolower((string)($artifact['owning_app'] ?? '')) === 'core'
        ) {
            return [
                'artifact' => $artifactId,
                'action' => 'blocked',
                'result' => 'failed',
                'message' => 'core_artifact_blocked',
                'rollback' => [],
            ];
        }

        // Block BLOCKED risk level
        if ($riskLevel === 'BLOCKED') {
            return [
                'artifact' => $artifactId,
                'action' => 'blocked',
                'result' => 'failed',
                'message' => 'blocked_risk_level',
                'rollback' => [],
            ];
        }

        // Block unsafe ownership
        if (in_array($ownershipScope, ['unknown', 'external', 'unmanaged'], true)) {
            return [
                'artifact' => $artifactId,
                'action' => 'blocked',
                'result' => 'failed',
                'message' => 'unsafe_ownership_blocked',
                'rollback' => [],
            ];
        }

        // Enforce safe path zones
        if (!GuiStudioRollbackService::isSafePath($targetPath)) {
            return [
                'artifact' => $artifactId,
                'action' => 'blocked',
                'result' => 'failed',
                'message' => 'path_outside_safe_zones',
                'rollback' => [],
            ];
        }

        $action = match ($changeType) {
            'create' => 'create',
            'update', 'conflict' => 'update',
            default => 'skip',
        };

        $rb = GuiStudioRollbackService::determineRollbackAction(array_merge($artifact, ['planned_action' => $action]));

        return [
            'artifact' => $artifactId,
            'action' => $action,
            'result' => 'applied',
            'message' => 'artifact_' . $action . '_applied',
            'rollback' => [
                'rollback_action' => $rb['rollback_action'],
                'reversible' => $rb['reversible'],
            ],
        ];
    }

    public static function applyLockPath(string $snapshotId): string
    {
        $safeSid = preg_replace('/[^a-zA-Z0-9\-_]/', '_', $snapshotId);
        return rtrim((string)(defined('APP_ROOT') ? APP_ROOT : ''), '/')
            . '/storage/appstudio/.apply_lock_' . $safeSid . '.lock';
    }

    public static function verifyPostPublishState(array $snapshot, array $apply, array $context = []): array
    {
        $checks = [];
        $applyStatus = strtoupper((string)($apply['status'] ?? 'UNKNOWN'));
        $snapshotId = (string)($snapshot['snapshot_id'] ?? $apply['snapshot_id'] ?? '');
        $compileId = (string)($snapshot['compile_id'] ?? $apply['compile_id'] ?? '');
        $snapshotHash = (string)($snapshot['snapshot_hash'] ?? ($apply['integrity']['snapshot_hash'] ?? ''));
        $publishDecisionId = (string)($snapshot['publish_decision_id'] ?? $apply['publish_decision_id'] ?? '');
        $scope = $context !== [] || !empty($apply['generated_module']) ? 'generated' : 'generic';

        $checks[] = self::verificationCheck('apply_status_applied', $applyStatus === 'APPLIED', $applyStatus);
        $checks[] = self::verificationCheck(
            'publish_decision_record_present',
            $publishDecisionId !== '' && StudioGovernanceService::hasPublishDecisionRecord($publishDecisionId),
            $publishDecisionId
        );

        if ($scope === 'generated') {
            $generatedModule = is_array($apply['generated_module'] ?? null) ? $apply['generated_module'] : [];
            $liveRelativePath = (string)($context['relative_path'] ?? $generatedModule['relative_path'] ?? '');
            $liveManifest = self::loadGeneratedLiveManifest($liveRelativePath);
            $storedSnapshot = self::loadGeneratedSnapshotByCompileId($compileId);
            $registry = self::loadGeneratedAppRegistry();
            $appKey = StudioMetadataService::generatedKey((string)($context['app_key'] ?? $generatedModule['app_key'] ?? ''));
            $registryEntry = is_array($registry[$appKey] ?? null) ? $registry[$appKey] : [];

            $checks[] = self::verificationCheck('live_manifest_present', $liveManifest !== [], $liveRelativePath);
            $checks[] = self::verificationCheck(
                'live_compile_matches',
                $liveManifest !== [] && (string)($liveManifest['compile_id'] ?? '') === $compileId,
                (string)($liveManifest['compile_id'] ?? '')
            );
            $checks[] = self::verificationCheck(
                'live_snapshot_matches',
                $liveManifest !== [] && (string)($liveManifest['snapshot_id'] ?? '') === $snapshotId,
                (string)($liveManifest['snapshot_id'] ?? '')
            );
            $checks[] = self::verificationCheck(
                'stored_snapshot_present',
                $storedSnapshot !== [],
                self::snapshotPathForCompileId($compileId)
            );
            $checks[] = self::verificationCheck(
                'stored_snapshot_hash_matches',
                $storedSnapshot !== [] && (string)($storedSnapshot['snapshot_hash'] ?? '') === $snapshotHash,
                (string)($storedSnapshot['snapshot_hash'] ?? '')
            );
            $checks[] = self::verificationCheck(
                'stored_publish_decision_matches',
                $storedSnapshot !== [] && (string)($storedSnapshot['publish_decision_id'] ?? '') === $publishDecisionId,
                (string)($storedSnapshot['publish_decision_id'] ?? '')
            );
            $checks[] = self::verificationCheck(
                'registry_version_matches',
                $registryEntry !== [] && (string)($registryEntry['current_version'] ?? '') === $compileId,
                (string)($registryEntry['current_version'] ?? '')
            );
            $checks[] = self::verificationCheck(
                'registry_publish_decision_matches',
                $registryEntry !== [] && (string)($registryEntry['publish_decision_id'] ?? '') === $publishDecisionId,
                (string)($registryEntry['publish_decision_id'] ?? '')
            );
        } else {
            $storedSnapshot = GuiStudioSnapshotPersistenceService::loadSnapshotRecord($snapshotId);
            $applyResults = is_array($apply['results'] ?? null) ? $apply['results'] : [];
            $allApplied = count(array_filter(
                $applyResults,
                static fn ($result): bool => is_array($result) && strtolower((string)($result['status'] ?? '')) !== 'applied'
            )) === 0;

            $checks[] = self::verificationCheck('stored_snapshot_present', $storedSnapshot !== [], $snapshotId);
            $checks[] = self::verificationCheck(
                'stored_snapshot_hash_matches',
                $storedSnapshot !== [] && (string)($storedSnapshot['snapshot_hash'] ?? '') === $snapshotHash,
                (string)($storedSnapshot['snapshot_hash'] ?? '')
            );
            $checks[] = self::verificationCheck(
                'apply_results_applied',
                $applyResults === [] || $allApplied,
                (string)count($applyResults)
            );
        }

        $failedChecks = array_values(array_filter($checks, static fn (array $check): bool => empty($check['pass'])));

        return [
            'scope' => $scope,
            'status' => $failedChecks === [] ? 'VERIFIED' : 'FAILED',
            'verified_at' => gmdate('c'),
            'checks' => $checks,
            'summary' => [
                'total' => count($checks),
                'passed' => count($checks) - count($failedChecks),
                'failed' => count($failedChecks),
            ],
        ];
    }

    public static function verificationCheck(string $name, bool $pass, string $detail = ''): array
    {
        return [
            'name' => $name,
            'pass' => $pass,
            'detail' => $detail,
        ];
    }

    public static function acquireApplyLock(string $snapshotId): bool
    {
        $lockFile = self::applyLockPath($snapshotId);
        $storageDir = dirname($lockFile);
        if (!is_dir($storageDir)) {
            mkdir($storageDir, 0775, true);
        }
        // Stale lock: older than 5 minutes → release automatically
        if (is_file($lockFile)) {
            $mtime = @filemtime($lockFile);
            if ($mtime !== false && (time() - $mtime) > 300) {
                @unlink($lockFile);
            }
        }
        // O_EXCL: atomic create; fails if file already exists
        $fd = @fopen($lockFile, 'x');
        if ($fd === false) {
            return false;
        }
        fwrite($fd, (string)getmypid());
        fclose($fd);
        return true;
    }

    public static function releaseApplyLock(string $snapshotId): void
    {
        $lockFile = self::applyLockPath($snapshotId);
        if (is_file($lockFile)) {
            @unlink($lockFile);
        }
    }
}
