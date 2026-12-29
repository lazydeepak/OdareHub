<?php

declare(strict_types=1);

namespace Apps\Studio\Services;

/**
 * Responsibility: Studio rollback planning and execution
 * (extracted Pass 266 from GuiStudioService; behavior verbatim).
 * Effect: mutating only through governed rollback steps confined by
 * isSafePath to app/plugin/storage prefixes under APP_ROOT (reverse
 * order, stop-on-failure, history events via the snapshot
 * persistence service); planning itself is read-only apart from
 * backup-content capture. GuiStudioService keeps delegating facades
 * so rollback integrity and the Analyze -> Apply -> History
 * workflow are unchanged.
 */
final class GuiStudioRollbackService
{
    /**
     * Prefix allowlist for rollback/apply confinement.
     *
     * Only apps/, plugins/, and storage/appstudio/ targets (optional
     * leading slash) are safe. This is a prefix check only — no `..`
     * canonicalization — so callers must pass governed relative paths.
     */
    public static function isSafePath(string $path): bool
    {
        return (
            str_starts_with($path, 'apps/')
            || str_starts_with($path, '/apps/')
            || str_starts_with($path, 'plugins/')
            || str_starts_with($path, '/plugins/')
            || str_starts_with($path, 'storage/appstudio/')
            || str_starts_with($path, '/storage/appstudio/')
        );
    }

    /**
     * Attach a prebuilt rollback plan to an apply record as bound_not_executed.
     *
     * Copies rollback_id/snapshot_id/artifacts/summary verbatim so later
     * rollback execution consumes the exact plan captured before writes.
     *
     * @param array<string,mixed> $apply
     * @param array<string,mixed> $rollbackPlan
     * @return array<string,mixed>
     */
    public static function bindRollbackToApply(array $apply, array $rollbackPlan): array
    {
        $apply['rollback_binding'] = [
            'rollback_id' => (string)($rollbackPlan['rollback_id'] ?? ''),
            'snapshot_id' => (string)($rollbackPlan['snapshot_id'] ?? ''),
            'bound_at' => gmdate('c'),
            'status' => 'bound_not_executed',
            'artifacts' => is_array($rollbackPlan['artifacts'] ?? null) ? $rollbackPlan['artifacts'] : [],
            'summary' => is_array($rollbackPlan['summary'] ?? null) ? $rollbackPlan['summary'] : [],
        ];
        return $apply;
    }

    /**
     * Execute a bound rollback plan in reverse order, stop-on-first-failure.
     *
     * Preflight failures (missing apply_id, no rollback_binding, or any
     * non-empty unsafe target_path in the binding) return FAILED with no
     * steps and no history event. Otherwise steps run reversed (undo
     * newest first) and stop at the first failed step; a history event is
     * recorded for the executed outcome. Step-level skips report
     * result=done (message distinguishes), so summary.skipped stays 0 in
     * current step semantics.
     *
     * @param array<string,mixed> $applyRecord
     * @return array<string,mixed>
     */
    public static function executeRollback(array $applyRecord): array
    {
        $rollbackId = GuiStudioApprovalSnapshotService::previewUuid('rollback_exec:' . (string)($applyRecord['apply_id'] ?? ''));
        $startedAt = gmdate('c');
        $applyId = (string)($applyRecord['apply_id'] ?? '');
        $snapshotId = (string)($applyRecord['snapshot_id'] ?? '');

        if ($applyId === '') {
            return [
                'rollback_id' => $rollbackId,
                'apply_id' => '',
                'snapshot_id' => $snapshotId,
                'status' => 'FAILED',
                'started_at' => $startedAt,
                'completed_at' => gmdate('c'),
                'steps' => [],
                'summary' => ['total' => 0, 'done' => 0, 'failed' => 0, 'skipped' => 0],
                'message' => 'invalid_apply_record',
            ];
        }

        $rollbackBinding = is_array($applyRecord['rollback_binding'] ?? null) ? $applyRecord['rollback_binding'] : [];
        if ($rollbackBinding === []) {
            return [
                'rollback_id' => $rollbackId,
                'apply_id' => $applyId,
                'snapshot_id' => $snapshotId,
                'status' => 'FAILED',
                'started_at' => $startedAt,
                'completed_at' => gmdate('c'),
                'steps' => [],
                'summary' => ['total' => 0, 'done' => 0, 'failed' => 0, 'skipped' => 0],
                'message' => 'no_rollback_binding',
            ];
        }

        $bindingArtifacts = is_array($rollbackBinding['artifacts'] ?? null) ? $rollbackBinding['artifacts'] : [];

        // Safety guard: block if any unsafe path detected in rollback binding
        foreach ($bindingArtifacts as $step) {
            if (!is_array($step)) {
                continue;
            }
            $targetPath = (string)($step['target_path'] ?? '');
            if ($targetPath !== '' && !self::isSafePath($targetPath)) {
                return [
                    'rollback_id' => $rollbackId,
                    'apply_id' => $applyId,
                    'snapshot_id' => $snapshotId,
                    'status' => 'FAILED',
                    'started_at' => $startedAt,
                    'completed_at' => gmdate('c'),
                    'steps' => [],
                    'summary' => ['total' => 0, 'done' => 0, 'failed' => 0, 'skipped' => 0],
                    'message' => 'unsafe_path_detected',
                ];
            }
        }

        // Execute steps in REVERSE order; stop on first failure
        $reversedSteps = array_reverse($bindingArtifacts);
        $steps = [];
        $overallFailed = false;

        foreach ($reversedSteps as $step) {
            if (!is_array($step)) {
                continue;
            }
            $stepResult = self::executeRollbackStep($step);
            $steps[] = $stepResult;
            if ($stepResult['result'] === 'failed') {
                $overallFailed = true;
                break; // stop immediately on failure
            }
        }

        $done = count(array_filter($steps, static fn (array $s): bool => ($s['result'] ?? '') === 'done'));
        $failed = count(array_filter($steps, static fn (array $s): bool => ($s['result'] ?? '') === 'failed'));
        $skipped = count(array_filter($steps, static fn (array $s): bool => ($s['result'] ?? '') === 'skipped'));

        $result = [
            'rollback_id' => $rollbackId,
            'apply_id' => $applyId,
            'snapshot_id' => $snapshotId,
            'status' => $overallFailed ? 'FAILED' : 'COMPLETED',
            'started_at' => $startedAt,
            'completed_at' => gmdate('c'),
            'steps' => $steps,
            'summary' => [
                'total' => count($steps),
                'done' => $done,
                'failed' => $failed,
                'skipped' => $skipped,
            ],
            'message' => $overallFailed ? 'rollback_failed' : 'rollback_completed',
        ];

        GuiStudioSnapshotPersistenceService::recordHistoryEvent([
            'event' => 'rollback_' . strtolower($overallFailed ? 'FAILED' : 'COMPLETED'),
            'rollback_id' => $rollbackId,
            'apply_id' => $applyId,
            'snapshot_id' => $snapshotId,
            'status' => $overallFailed ? 'FAILED' : 'COMPLETED',
            'occurred_at' => gmdate('c'),
        ]);

        return $result;
    }

    /**
     * Execute one rollback step; only real delete/restore failures fail.
     *
     * Non-reversible, noop, unknown-action, and restore-without-backup
     * steps are skipped as done (never failed). delete unlinks via
     * deleteFileSafe(); restore writes backup content via restoreFileSafe().
     *
     * @param array<string,mixed> $step
     * @return array<string,mixed>
     */
    public static function executeRollbackStep(array $step): array
    {
        $artifact = (string)($step['artifact'] ?? '');
        $rollbackAction = strtolower((string)($step['rollback_action'] ?? 'noop'));
        $reversible = !empty($step['reversible']);

        // Non-reversible steps are skipped, not failed
        if (!$reversible) {
            return [
                'artifact' => $artifact,
                'rollback_action' => $rollbackAction,
                'reversible' => false,
                'result' => 'done',
                'message' => 'non_reversible_skipped',
            ];
        }

        if ($rollbackAction === 'noop') {
            return [
                'artifact' => $artifact,
                'rollback_action' => 'noop',
                'reversible' => $reversible,
                'result' => 'done',
                'message' => 'noop',
            ];
        }

        // delete: undo a create — remove the file
        if ($rollbackAction === 'delete') {
            $targetPath = (string)($step['target_path'] ?? '');
            $deleted = self::deleteFileSafe($targetPath);
            return [
                'artifact' => $artifact,
                'rollback_action' => 'delete',
                'reversible' => $reversible,
                'result' => $deleted ? 'done' : 'failed',
                'message' => $deleted ? 'file_deleted' : 'file_delete_failed',
            ];
        }

        // restore: undo an update — write back the backup content
        if ($rollbackAction === 'restore') {
            $backup = is_array($step['backup'] ?? null) ? $step['backup'] : [];
            if ($backup === []) {
                // No backup captured; treat as non-reversible, skip without failure
                return [
                    'artifact' => $artifact,
                    'rollback_action' => 'restore',
                    'reversible' => $reversible,
                    'result' => 'done',
                    'message' => 'no_backup_non_reversible',
                ];
            }
            $restored = self::restoreFileSafe($backup);
            return [
                'artifact' => $artifact,
                'rollback_action' => 'restore',
                'reversible' => $reversible,
                'result' => $restored ? 'done' : 'failed',
                'message' => $restored ? 'file_restored' : 'file_restore_failed',
            ];
        }

        return [
            'artifact' => $artifact,
            'rollback_action' => $rollbackAction,
            'reversible' => $reversible,
            'result' => 'done',
            'message' => 'noop_unknown_action',
        ];
    }

    /**
     * Delete one regular file under a safe prefix (never recursive directories).
     *
     * Empty/unsafe paths and non-files return false without touching disk.
     */
    public static function deleteFileSafe(string $path): bool
    {
        if ($path === '' || !self::isSafePath($path)) {
            return false;
        }
        $absPath = rtrim((string)(defined('APP_ROOT') ? APP_ROOT : ''), '/') . '/' . ltrim($path, '/');
        // Only delete regular files; never recursive directory removal
        if (!is_file($absPath)) {
            return false;
        }
        return unlink($absPath);
    }

    /**
     * Restore a backup's content atomically (temp file + rename in target dir).
     *
     * Requires a safe path, non-empty string content, and an existing
     * parent directory (directories are never created here).
     *
     * @param array<string,mixed> $backup
     */
    public static function restoreFileSafe(array $backup): bool
    {
        $path = (string)($backup['path'] ?? '');
        $content = $backup['content'] ?? null;
        if ($path === '' || !is_string($content) || $content === '' || !self::isSafePath($path)) {
            return false;
        }
        $absPath = rtrim((string)(defined('APP_ROOT') ? APP_ROOT : ''), '/') . '/' . ltrim($path, '/');
        $dir = dirname($absPath);
        if (!is_dir($dir)) {
            return false;
        }
        // Atomic write: temp file → rename
        $tmpFile = $dir . '/.' . bin2hex(random_bytes(4)) . '.tmp';
        if (file_put_contents($tmpFile, $content, LOCK_EX) === false) {
            return false;
        }
        return rename($tmpFile, $absPath);
    }

    /**
     * Build the rollback plan for a snapshot before any apply writes.
     *
     * Per artifact, determineRollbackAction() decides delete/restore/noop;
     * restore steps capture the current file content as backup only when
     * the target is a safe path and a readable regular file (missing
     * targets simply get no backup). rollback_id is a random preview UUID.
     *
     * @param array<string,mixed> $snapshot
     * @return array<string,mixed>
     */
    public static function buildRollbackPlan(array $snapshot): array
    {
        $snapshotId = (string)($snapshot['snapshot_id'] ?? '');
        $rollbackId = GuiStudioApprovalSnapshotService::previewUuid('rollback:' . $snapshotId);
        $artifacts = is_array($snapshot['artifacts'] ?? null) ? $snapshot['artifacts'] : [];
        $rollbackArtifacts = [];

        foreach ($artifacts as $artifact) {
            if (!is_array($artifact)) {
                continue;
            }
            $plannedAction = strtolower((string)($artifact['change_type'] ?? $artifact['action'] ?? 'unknown'));
            $rb = self::determineRollbackAction(array_merge($artifact, ['planned_action' => $plannedAction]));
            $targetPath = (string)($artifact['target_path'] ?? '');
            $backup = [];
            // For restore action: capture current file content before any writes
            if ($rb['rollback_action'] === 'restore' && $targetPath !== '' && self::isSafePath($targetPath)) {
                $absPath = rtrim((string)(defined('APP_ROOT') ? APP_ROOT : ''), '/') . '/' . ltrim($targetPath, '/');
                if (is_file($absPath)) {
                    $content = @file_get_contents($absPath);
                    if ($content !== false) {
                        $backup = [
                            'path' => $targetPath,
                            'content' => $content,
                            'captured_at' => gmdate('c'),
                        ];
                    }
                }
            }
            $rollbackArtifacts[] = [
                'artifact' => (string)($artifact['artifact_id'] ?? ''),
                'target_path' => $targetPath,
                'planned_action' => $plannedAction,
                'rollback_action' => $rb['rollback_action'],
                'reversible' => $rb['reversible'],
                'backup' => $backup,
            ];
        }

        return [
            'rollback_id' => $rollbackId,
            'snapshot_id' => $snapshotId,
            'artifacts' => $rollbackArtifacts,
            'summary' => self::summarizeRollback(['artifacts' => $rollbackArtifacts]),
        ];
    }

    /**
     * Map a planned action to its rollback inverse.
     *
     * create->delete, update/conflict->restore, else noop. Non-reversible
     * when ownership is unmanaged/external or the planned action is
     * unknown (note: unknown ownership alone stays reversible).
     *
     * @param array<string,mixed> $artifact
     * @return array{rollback_action:string,reversible:bool}
     */
    public static function determineRollbackAction(array $artifact): array
    {
        $plannedAction = strtolower((string)($artifact['planned_action'] ?? $artifact['change_type'] ?? 'unknown'));
        $ownershipScope = strtolower((string)($artifact['ownership_scope'] ?? 'unknown'));

        // Non-reversible conditions
        $nonReversible = in_array($ownershipScope, ['unmanaged', 'external'], true) || $plannedAction === 'unknown';

        $rollbackAction = match ($plannedAction) {
            'create' => 'delete',
            'update', 'conflict' => 'restore',
            default => 'noop',
        };

        return [
            'rollback_action' => $rollbackAction,
            'reversible' => !$nonReversible,
        ];
    }

    /** Count plan artifacts by reversible flag (total/reversible/non_reversible). */
    public static function summarizeRollback(array $plan): array
    {
        $artifacts = is_array($plan['artifacts'] ?? null) ? $plan['artifacts'] : [];
        $reversible = 0;
        $nonReversible = 0;

        foreach ($artifacts as $artifact) {
            if (!is_array($artifact)) {
                continue;
            }
            if (!empty($artifact['reversible'])) {
                $reversible++;
            } else {
                $nonReversible++;
            }
        }

        return [
            'total' => count($artifacts),
            'reversible' => $reversible,
            'non_reversible' => $nonReversible,
        ];
    }
}
