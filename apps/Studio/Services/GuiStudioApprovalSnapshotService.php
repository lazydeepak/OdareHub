<?php

declare(strict_types=1);

namespace Apps\Studio\Services;

/**
 * Responsibility: Studio approval/snapshot/execution planning
 * (extracted Pass 264 from GuiStudioService; behavior verbatim).
 * Effect: planning-only and read-only over structured arrays — builds
 * and validates approval payloads, constructs integrity-hashed
 * snapshots, checks publish-gate preconditions and simulates
 * execution actions. No filesystem persistence (snapshot/package
 * persistence lives in GuiStudioSnapshotPersistenceService /
 * GuiStudioPackageRegistryService). GuiStudioService keeps delegating
 * facades so the governed Analyze -> Apply -> History workflow,
 * snapshot integrity and rollback behavior are unchanged.
 */
final class GuiStudioApprovalSnapshotService
{
    private const ARTIFACT_TYPES = StudioMetadataService::ARTIFACT_TYPES;

    /**
     * Build the governed approval payload for a compile plan.
     *
     * Decision defaults/collapses to rejected (only approved/rejected
     * survive); high-risk items collect HIGH artifacts plus structured
     * field_removed and view.route_path changes, and blocked items collect
     * BLOCKED artifacts. approval_id is content-derived from
     * compile/approver/decision/reason. Planning-only: validation and
     * persistence live in validateApproval()/the persistence service.
     */
    public static function buildApprovalPayload(array $compilePlan, array $input, array $changeIntelligence = [], array $migrationPlan = [], array $impactAnalysis = [], array $simulationPreview = []): array
    {
        $compileMeta = is_array($compilePlan['compile_meta'] ?? null) ? $compilePlan['compile_meta'] : [];
        $compileSnapshot = is_array($compilePlan['compile_snapshot'] ?? null) ? $compilePlan['compile_snapshot'] : [];
        $compileId = (string)($compileMeta['compile_id'] ?? $compileSnapshot['compile_id'] ?? '');
        $decision = strtolower(trim((string)($input['decision'] ?? 'rejected')));
        if (!in_array($decision, ['approved', 'rejected'], true)) {
            $decision = 'rejected';
        }

        $reason = trim((string)($input['reason'] ?? ''));
        $riskAcknowledged = !empty($input['risk_acknowledged']);
        $approvedBy = trim((string)($input['approved_by'] ?? ''));
        $approvedAt = trim((string)($input['approved_at'] ?? ''));
        if ($approvedAt === '') {
            $approvedAt = gmdate('c');
        }

        $highRiskItems = [];
        $blockedItems = [];
        $artifacts = is_array($compilePlan['artifacts'] ?? null) ? $compilePlan['artifacts'] : [];
        foreach ($artifacts as $artifact) {
            if (!is_array($artifact)) {
                continue;
            }

            $riskLevel = strtoupper((string)($artifact['risk_level'] ?? ''));
            $summary = self::approvalArtifactSummary($artifact);
            if ($riskLevel === 'HIGH') {
                $highRiskItems[] = $summary;
            }
            if ($riskLevel === 'BLOCKED') {
                $blockedItems[] = $summary;
            }
        }

        $changes = is_array($changeIntelligence['changes'] ?? null) ? $changeIntelligence['changes'] : [];
        foreach ($changes as $change) {
            if (!is_array($change)) {
                continue;
            }
            $type = (string)($change['type'] ?? '');
            $path = (string)($change['path'] ?? '');
            if ($type === 'field_removed' || ($type === 'view_changed' && $path === 'view.route_path')) {
                $highRiskItems[] = [
                    'artifact_id' => 'structured:' . ($path !== '' ? $path : $type),
                    'artifact_type' => 'structured_change',
                    'target_path' => $path,
                    'risk_level' => 'HIGH',
                    'change_type' => strtoupper($type),
                    'summary' => $type . ' at ' . $path,
                ];
            }
        }
        $highRiskItems = array_values(array_unique($highRiskItems, SORT_REGULAR));

        return [
            'approval_id' => self::approvalId($compileId, $approvedBy, $decision, $reason),
            'compile_id' => $compileId,
            'approved_by' => $approvedBy,
            'approved_at' => $approvedAt,
            'decision' => $decision,
            'reason' => $reason,
            'risk_acknowledged' => $riskAcknowledged,
            'high_risk_items' => $highRiskItems,
            'blocked_items' => $blockedItems,
            'total_artifacts' => count($artifacts),
            'change_intelligence' => $changeIntelligence,
            'migration_plan' => $migrationPlan,
            'impact_analysis' => $impactAnalysis,
            'simulation_preview' => $simulationPreview,
        ];
    }

    /**
     * Validate an approval payload before snapshot/apply use (stable error keys).
     *
     * Approved decisions are refused with blocked items present, and
     * approved-with-high-risk additionally requires risk_acknowledged plus
     * a non-empty reason. Rejected decisions need no risk evidence.
     */
    public static function validateApproval(array $approvalPayload): array
    {
        $errors = [];
        $decision = strtolower((string)($approvalPayload['decision'] ?? ''));
        $highRiskItems = is_array($approvalPayload['high_risk_items'] ?? null) ? $approvalPayload['high_risk_items'] : [];
        $blockedItems = is_array($approvalPayload['blocked_items'] ?? null) ? $approvalPayload['blocked_items'] : [];

        if (!in_array($decision, ['approved', 'rejected'], true)) {
            $errors[] = 'ops.gui_studio.approval.error.invalid_decision';
        }

        if ($decision === 'approved' && $blockedItems !== []) {
            $errors[] = 'ops.gui_studio.approval.error.blocked_present';
        }

        if ($decision === 'approved' && $highRiskItems !== []) {
            if (empty($approvalPayload['risk_acknowledged'])) {
                $errors[] = 'ops.gui_studio.approval.error.risk_ack_required';
            }
            if (trim((string)($approvalPayload['reason'] ?? '')) === '') {
                $errors[] = 'ops.gui_studio.approval.error.reason_required';
            }
        }

        return [
            'valid' => $errors === [],
            'errors' => array_values(array_unique($errors)),
        ];
    }

    /** Approval counters/decision projection for snapshot summaries (counts only; no validation). */
    public static function summarizeApproval(array $approvalPayload): array
    {
        $highRiskItems = is_array($approvalPayload['high_risk_items'] ?? null) ? $approvalPayload['high_risk_items'] : [];
        $blockedItems = is_array($approvalPayload['blocked_items'] ?? null) ? $approvalPayload['blocked_items'] : [];

        return [
            'total_artifacts' => (int)($approvalPayload['total_artifacts'] ?? 0),
            'high_risk_count' => count($highRiskItems),
            'blocked_count' => count($blockedItems),
            'decision' => strtolower((string)($approvalPayload['decision'] ?? 'rejected')),
        ];
    }

    /**
     * Build the integrity-hashed snapshot for a compile plan + approval.
     *
     * Artifacts are projected to the snapshot schema and sorted by
     * artifact_id so the hash is independent of compile order; risk_summary
     * counts normalized levels (unknown -> low). snapshot_hash binds
     * compile/approval ids to artifact content hashes and is self-verified
     * by recomputation + hash_equals. Migration/impact/simulation fall back
     * to the approval payload when absent from the compile plan.
     */
    public static function buildSnapshot(array $compilePlan, array $approvalPayload): array
    {
        $compileMeta = is_array($compilePlan['compile_meta'] ?? null) ? $compilePlan['compile_meta'] : [];
        $compileSnapshot = is_array($compilePlan['compile_snapshot'] ?? null) ? $compilePlan['compile_snapshot'] : [];
        $compileId = (string)($compileMeta['compile_id'] ?? $compileSnapshot['compile_id'] ?? '');
        $approvalId = (string)($approvalPayload['approval_id'] ?? '');
        $artifacts = [];
        $riskSummary = [
            'low' => 0,
            'medium' => 0,
            'high' => 0,
            'blocked' => 0,
        ];

        $compileArtifacts = is_array($compilePlan['artifacts'] ?? null) ? $compilePlan['artifacts'] : [];
        foreach ($compileArtifacts as $artifact) {
            if (!is_array($artifact)) {
                continue;
            }

            $riskLevel = strtolower((string)($artifact['risk_level'] ?? 'low'));
            if (!array_key_exists($riskLevel, $riskSummary)) {
                $riskLevel = 'low';
            }
            $riskSummary[$riskLevel]++;

            $artifacts[] = [
                'artifact_id' => (string)($artifact['artifact_id'] ?? ''),
                'artifact_type' => (string)($artifact['artifact_type'] ?? ''),
                'owning_app' => (string)($artifact['owning_app'] ?? ''),
                'owning_module' => (string)($artifact['owning_module'] ?? ''),
                'target_path' => (string)($artifact['target_path'] ?? ''),
                'change_type' => (string)($artifact['change_type'] ?? ''),
                'risk_level' => strtoupper((string)($artifact['risk_level'] ?? '')),
                'ownership_scope' => (string)($artifact['ownership_scope'] ?? ''),
                'customization_zone' => (string)($artifact['customization_zone'] ?? ''),
                'drift_status' => (string)($artifact['drift_status'] ?? ''),
                'generated_by' => (string)($artifact['generated_by'] ?? ''),
                'content_hash' => (string)($artifact['content_hash'] ?? $artifact['after_hash'] ?? ''),
                'before_hash' => (string)($artifact['before_hash'] ?? ''),
                'after_hash' => (string)($artifact['after_hash'] ?? ''),
                'summary' => (string)($artifact['human_diff_summary'] ?? $artifact['human_summary'] ?? ''),
            ];
        }

        usort($artifacts, static fn (array $a, array $b): int => strcmp((string)($a['artifact_id'] ?? ''), (string)($b['artifact_id'] ?? '')));
        $migrationPlan = is_array($compilePlan['migration_plan'] ?? null)
            ? $compilePlan['migration_plan']
            : (is_array($approvalPayload['migration_plan'] ?? null) ? $approvalPayload['migration_plan'] : []);
        $impactAnalysis = is_array($compilePlan['impact_analysis'] ?? null)
            ? $compilePlan['impact_analysis']
            : (is_array($approvalPayload['impact_analysis'] ?? null) ? $approvalPayload['impact_analysis'] : []);
        $simulationPreview = is_array($compilePlan['simulation_preview'] ?? null)
            ? $compilePlan['simulation_preview']
            : (is_array($approvalPayload['simulation_preview'] ?? null) ? $approvalPayload['simulation_preview'] : []);

        $snapshot = [
            'snapshot_id' => self::previewUuid('snapshot:' . $compileId . ':' . $approvalId),
            'compile_id' => $compileId,
            'approval_id' => $approvalId,
            'snapshot_hash' => '',
            'created_at' => gmdate('c'),
            'approval_valid' => true,
            'publish_approved' => !empty($approvalPayload['publish_approved']),
            'publish_gate_status' => (string)($approvalPayload['publish_gate_status'] ?? 'PENDING'),
            'publish_decision_id' => (string)($approvalPayload['publish_decision_id'] ?? ''),
            'approved_by' => (string)($approvalPayload['approved_by'] ?? ''),
            'approval_timestamp' => (string)($approvalPayload['approval_timestamp'] ?? $approvalPayload['approved_at'] ?? gmdate('c')),
            'artifacts' => $artifacts,
            'migration_plan' => $migrationPlan,
            'impact_analysis' => $impactAnalysis,
            'simulation_preview' => $simulationPreview,
            'risk_summary' => $riskSummary,
            'approval_summary' => self::summarizeApproval($approvalPayload),
            'integrity' => [
                'artifact_count' => count($artifacts),
                'hash_verified' => false,
            ],
        ];
        $snapshot['snapshot_hash'] = self::computeSnapshotHash($snapshot);
        $snapshot['integrity']['hash_verified'] = hash_equals($snapshot['snapshot_hash'], self::computeSnapshotHash($snapshot));

        return $snapshot;
    }

    /**
     * Publish-gate precondition failures for a snapshot (empty = gate passed).
     *
     * publish_approved, gate status PASSED, decision id, approver, and
     * approval timestamp are checked independently so callers see every
     * missing precondition at once (deduped stable keys).
     */
    public static function publishGatePreconditionFailures(array $snapshot): array
    {
        $failures = [];
        if (empty($snapshot['publish_approved'])) {
            $failures[] = 'publish_not_approved';
        }
        if (strtoupper(trim((string)($snapshot['publish_gate_status'] ?? ''))) !== 'PASSED') {
            $failures[] = 'publish_gate_not_passed';
        }
        if (trim((string)($snapshot['publish_decision_id'] ?? '')) === '') {
            $failures[] = 'publish_decision_missing';
        }
        if (trim((string)($snapshot['approved_by'] ?? '')) === '') {
            $failures[] = 'approved_by_missing';
        }
        if (trim((string)($snapshot['approval_timestamp'] ?? '')) === '') {
            $failures[] = 'approval_timestamp_missing';
        }
        return array_values(array_unique($failures));
    }

    /**
     * Simulate execution actions without mutating any files.
     *
     * can_execute requires approval_valid + approved decision + zero
     * blocked items; when preconditions fail every non-blocked action is
     * forced to blocked, and any blocked result makes the overall status
     * BLOCKED. execution_id is a random preview UUID, not a replay key.
     */
    public static function simulateExecution(array $snapshot): array
    {
        $artifacts = is_array($snapshot['artifacts'] ?? null) ? $snapshot['artifacts'] : [];
        $approvalSummary = is_array($snapshot['approval_summary'] ?? null) ? $snapshot['approval_summary'] : [];
        $approvalValid = !empty($snapshot['approval_valid']);
        $approved = strtolower((string)($approvalSummary['decision'] ?? '')) === 'approved';
        $blockedItems = (int)($approvalSummary['blocked_count'] ?? 0);
        $canExecute = $approvalValid && $approved && $blockedItems === 0;
        $results = [];

        foreach ($artifacts as $artifact) {
            if (!is_array($artifact)) {
                continue;
            }

            $action = self::determineExecutionAction($artifact);
            if (!$canExecute && $action['action'] !== 'blocked') {
                $action = [
                    'action' => 'blocked',
                    'reason' => 'execution_precondition_failed',
                ];
            }

            $status = match ($action['action']) {
                'create', 'update' => 'ok',
                'skip' => 'skipped',
                default => 'blocked',
            };

            $results[] = [
                'artifact' => (string)($artifact['artifact_id'] ?? ''),
                'target_path' => (string)($artifact['target_path'] ?? ''),
                'artifact_type' => (string)($artifact['artifact_type'] ?? ''),
                'action' => $action['action'],
                'status' => $status,
                'reason' => $action['reason'],
            ];
        }

        $summary = self::summarizeExecution($results);
        $status = $canExecute ? 'SIMULATED' : 'BLOCKED';
        if ($canExecute && $summary['blocked'] > 0) {
            $status = 'BLOCKED';
        }

        return [
            'execution_id' => self::previewUuid('execution:' . (string)($snapshot['snapshot_id'] ?? '')),
            'snapshot_id' => (string)($snapshot['snapshot_id'] ?? ''),
            'compile_id' => (string)($snapshot['compile_id'] ?? ''),
            'approval_id' => (string)($snapshot['approval_id'] ?? ''),
            'status' => $status,
            'can_execute' => $canExecute && $summary['blocked'] === 0,
            'artifacts' => $artifacts,
            'results' => $results,
            'summary' => $summary,
        ];
    }

    /** Snapshot summary projection (artifact total prefers the integrity count; includes approval flag, risk counts, hash). */
    public static function summarizeSnapshot(array $snapshot): array
    {
        $riskSummary = is_array($snapshot['risk_summary'] ?? null) ? $snapshot['risk_summary'] : [];
        $approvalSummary = is_array($snapshot['approval_summary'] ?? null) ? $snapshot['approval_summary'] : [];

        return [
            'total_artifacts' => (int)($snapshot['integrity']['artifact_count'] ?? count((array)($snapshot['artifacts'] ?? []))),
            'approved' => strtolower((string)($approvalSummary['decision'] ?? '')) === 'approved',
            'high_risk' => (int)($riskSummary['high'] ?? 0),
            'blocked' => (int)($riskSummary['blocked'] ?? 0),
            'hash' => (string)($snapshot['snapshot_hash'] ?? ''),
        ];
    }

    /** Tally simulation results into total/ok/skipped/blocked (unknown statuses count as blocked — fail-closed). */
    public static function summarizeExecution(array $results): array
    {
        $summary = [
            'total' => 0,
            'ok' => 0,
            'skipped' => 0,
            'blocked' => 0,
        ];

        foreach ($results as $result) {
            if (!is_array($result)) {
                continue;
            }

            $summary['total']++;
            $status = strtolower((string)($result['status'] ?? 'blocked'));
            if ($status === 'ok') {
                $summary['ok']++;
                continue;
            }
            if ($status === 'skipped') {
                $summary['skipped']++;
                continue;
            }
            $summary['blocked']++;
        }

        return $summary;
    }

    /**
     * Per-artifact simulated action with governed precedence.
     *
     * Core-owned (owning_app=core or app/ target) and BLOCKED-risk artifacts
     * block; unmanaged drift and unsupported types skip; create maps to
     * simulation-create and update/conflict to simulation-update; anything
     * else is a noop skip. Reasons are simulation markers, not authority.
     */
    public static function determineExecutionAction(array $artifact): array
    {
        $owner = strtolower((string)($artifact['owning_app'] ?? ''));
        $riskLevel = strtoupper((string)($artifact['risk_level'] ?? ''));
        $drift = strtolower((string)($artifact['drift_status'] ?? ''));
        $type = (string)($artifact['artifact_type'] ?? '');
        $changeType = strtolower((string)($artifact['change_type'] ?? ''));

        if ($owner === 'core' || str_starts_with(strtolower((string)($artifact['target_path'] ?? '')), 'app/')) {
            return ['action' => 'blocked', 'reason' => 'core_artifact_blocked'];
        }
        if ($riskLevel === 'BLOCKED') {
            return ['action' => 'blocked', 'reason' => 'blocked_risk_level'];
        }
        if ($drift === 'unmanaged') {
            return ['action' => 'skip', 'reason' => 'unmanaged_drift_skipped'];
        }
        if (!in_array($type, self::ARTIFACT_TYPES, true)) {
            return ['action' => 'skip', 'reason' => 'unsupported_artifact_type_skipped'];
        }
        if ($changeType === 'create') {
            return ['action' => 'create', 'reason' => 'simulation_create_only'];
        }
        if ($changeType === 'update' || $changeType === 'conflict') {
            return ['action' => 'update', 'reason' => 'simulation_update_only'];
        }

        return ['action' => 'skip', 'reason' => 'noop_or_unknown_change'];
    }

    /**
     * Content hash binding compile+approval to artifact content hashes.
     *
     * Hashes (content_hash ?? after_hash) are taken in snapshot order —
     * buildSnapshot sorts first for stability. Any content/compile/approval
     * change alters the hash (tamper evidence for apply/rollback binding).
     */
    public static function computeSnapshotHash(array $snapshot): string
    {
        $artifactHashes = [];
        $artifacts = is_array($snapshot['artifacts'] ?? null) ? $snapshot['artifacts'] : [];
        foreach ($artifacts as $artifact) {
            if (!is_array($artifact)) {
                continue;
            }
            $artifactHashes[] = (string)($artifact['content_hash'] ?? $artifact['after_hash'] ?? '');
        }

        return 'snapshot:' . hash('sha256', implode('|', array_merge([
            (string)($snapshot['compile_id'] ?? ''),
            (string)($snapshot['approval_id'] ?? ''),
        ], $artifactHashes)));
    }

    /** Compact approval-facing artifact projection (identity/owner/path/risk/dominant reason/human summary). */
    public static function approvalArtifactSummary(array $artifact): array
    {
        return [
            'artifact_id' => (string)($artifact['artifact_id'] ?? ''),
            'artifact_type' => (string)($artifact['artifact_type'] ?? ''),
            'owning_app' => (string)($artifact['owning_app'] ?? ''),
            'owning_module' => (string)($artifact['owning_module'] ?? ''),
            'target_path' => (string)($artifact['target_path'] ?? ''),
            'risk_level' => strtoupper((string)($artifact['risk_level'] ?? '')),
            'dominant_reason' => (string)($artifact['risk_meta']['dominant_reason'] ?? ''),
            'summary' => (string)($artifact['human_diff_summary'] ?? $artifact['human_summary'] ?? ''),
        ];
    }

    /** Deterministic approval UUID from sha1 of the JSON [compile, approver, decision, reason] tuple. */
    public static function approvalId(string $compileId, string $approvedBy, string $decision, string $reason): string
    {
        $hash = sha1(json_encode([$compileId, $approvedBy, $decision, $reason], JSON_UNESCAPED_SLASHES) ?: '');
        return self::uuidFromHash($hash);
    }

    /** Random preview UUID (seed + 8 random bytes): unique per call and deliberately non-deterministic, so previews are never replay/idempotency keys. */
    public static function previewUuid(string $seed): string
    {
        return self::uuidFromHash(sha1($seed . ':' . bin2hex(random_bytes(8))));
    }

    /** Format a hex hash as a version-5 UUID string (variant bits forced); callers pass sha1-length hashes. */
    public static function uuidFromHash(string $hash): string
    {
        return sprintf(
            '%s-%s-5%s-%s%s-%s',
            substr($hash, 0, 8),
            substr($hash, 8, 4),
            substr($hash, 13, 3),
            dechex((hexdec($hash[16]) & 0x3) | 0x8),
            substr($hash, 17, 3),
            substr($hash, 20, 12)
        );
    }
}
