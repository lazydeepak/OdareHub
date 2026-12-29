<?php

declare(strict_types=1);

namespace Apps\Studio\Services;

/**
 * Responsibility: Studio snapshot/apply/history filesystem persistence
 * (extracted Pass 260 from GuiStudioService; behavior verbatim).
 * Effect: mutating for persist/record calls (atomic JSON writes under
 * storage/appstudio); read calls return structured arrays, except the
 * apply-history/load paths which keep the existing legacy apply-log
 * backfill behavior. GuiStudioService keeps delegating facades so the
 * governed analyze -> diff -> approval -> snapshot -> apply lifecycle
 * and all route/controller callers are unchanged.
 */
final class GuiStudioSnapshotPersistenceService
{
    private const APPSTUDIO_STORAGE_ROOT = 'storage/appstudio';

    /** Join APP_ROOT (when defined) with a storage-relative path; leading slashes on the relative part are stripped. */
    public static function storageAbsolutePath(string $relativePath): string
    {
        return rtrim((string)(defined('APP_ROOT') ? APP_ROOT : ''), '/') . '/' . ltrim($relativePath, '/');
    }

    /**
     * Persist the snapshot index record atomically under storage/appstudio/snapshots.
     *
     * The filename is sanitized from snapshot_id and the payload is the
     * index projection (ids/hash/summaries/integrity/artifact_ids), not
     * full artifact bodies. Written via temp file + rename (LOCK_EX);
     * JSON-encode failure returns without writing or recording history.
     * A snapshot_persisted history event is recorded afterwards.
     */
    public static function persistSnapshot(array $snapshot): void
    {
        $snapshotId = preg_replace('/[^a-zA-Z0-9\-:_]/', '_', (string)($snapshot['snapshot_id'] ?? 'unknown'));
        $storageDir = rtrim((string)(defined('APP_ROOT') ? APP_ROOT : ''), '/') . '/storage/appstudio/snapshots';

        if (!is_dir($storageDir)) {
            mkdir($storageDir, 0775, true);
        }

        $filename = 'snapshot_' . preg_replace('/[^a-zA-Z0-9\-_]/', '_', $snapshotId) . '.json';
        $targetFile = $storageDir . '/' . $filename;
        $tmpFile = $storageDir . '/.' . bin2hex(random_bytes(4)) . '.tmp';

        $payload = [
            'snapshot_id' => (string)($snapshot['snapshot_id'] ?? ''),
            'compile_id' => (string)($snapshot['compile_id'] ?? ''),
            'approval_id' => (string)($snapshot['approval_id'] ?? ''),
            'snapshot_hash' => (string)($snapshot['snapshot_hash'] ?? ''),
            'created_at' => (string)($snapshot['created_at'] ?? gmdate('c')),
            'approval_valid' => !empty($snapshot['approval_valid']),
            'risk_summary' => is_array($snapshot['risk_summary'] ?? null) ? $snapshot['risk_summary'] : [],
            'approval_summary' => is_array($snapshot['approval_summary'] ?? null) ? $snapshot['approval_summary'] : [],
            'integrity' => is_array($snapshot['integrity'] ?? null) ? $snapshot['integrity'] : [],
            'artifact_ids' => array_values(array_map(
                static fn (array $a): string => (string)($a['artifact_id'] ?? ''),
                array_filter(is_array($snapshot['artifacts'] ?? null) ? $snapshot['artifacts'] : [], 'is_array')
            )),
        ];

        $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            return;
        }

        if (file_put_contents($tmpFile, $json, LOCK_EX) !== false) {
            rename($tmpFile, $targetFile);
        }

        self::recordHistoryEvent([
            'event' => 'snapshot_persisted',
            'snapshot_id' => (string)($snapshot['snapshot_id'] ?? ''),
            'compile_id' => (string)($snapshot['compile_id'] ?? ''),
            'snapshot_hash' => (string)($snapshot['snapshot_hash'] ?? ''),
            'occurred_at' => gmdate('c'),
        ]);
    }

    /**
     * Load one persisted snapshot record by snapshot_id or compile_id.
     *
     * Fast path is the sanitized direct filename; on miss, snapshot JSONs
     * are scanned for a snapshot_id/compile_id match (legacy/manual
     * placements). Empty/missing/corrupt storage returns [] — unavailable,
     * never an exception.
     */
    public static function loadSnapshotRecord(string $snapshotId): array
    {
        $safeId = preg_replace('/[^a-zA-Z0-9\-:_]/', '_', $snapshotId);
        if ($safeId === '') {
            return [];
        }
        $storageDir = rtrim((string)(defined('APP_ROOT') ? APP_ROOT : ''), '/') . '/storage/appstudio/snapshots';
        $filename = 'snapshot_' . preg_replace('/[^a-zA-Z0-9\-_]/', '_', $safeId) . '.json';
        $targetFile = $storageDir . '/' . $filename;
        if (!is_file($targetFile)) {
            foreach (glob($storageDir . '/*.json') ?: [] as $candidate) {
                $candidateContent = @file_get_contents($candidate);
                $candidateRecord = $candidateContent !== false ? json_decode((string)$candidateContent, true) : null;
                if (
                    is_array($candidateRecord)
                    && (
                        (string)($candidateRecord['snapshot_id'] ?? '') === $snapshotId
                        || (string)($candidateRecord['compile_id'] ?? '') === $snapshotId
                    )
                ) {
                    return $candidateRecord;
                }
            }
            return [];
        }
        $content = file_get_contents($targetFile);
        if ($content === false) {
            return [];
        }
        $record = json_decode($content, true);
        return is_array($record) ? $record : [];
    }

    /** @return array<int,array<string,mixed>> */
    public static function loadSnapshotHistory(): array
    {
        $storageDir = rtrim((string)(defined('APP_ROOT') ? APP_ROOT : ''), '/') . '/storage/appstudio/snapshots';
        if (!is_dir($storageDir)) {
            return [];
        }
        $results = [];
        foreach (glob($storageDir . '/*.json') ?: [] as $file) {
            $content = @file_get_contents($file);
            if ($content === false) {
                continue;
            }
            $record = json_decode($content, true);
            if (is_array($record)) {
                $results[] = $record;
            }
        }
        usort($results, static fn (array $a, array $b): int => strcmp(
            (string)($b['created_at'] ?? ''),
            (string)($a['created_at'] ?? '')
        ));
        return $results;
    }

    /**
     * Append one event to storage/appstudio/history.json (atomic rewrite, last 500 kept).
     *
     * Corrupt/missing history restarts from [] rather than fataling; event
     * defaults are merged under caller keys. The read-modify-write cycle
     * is not cross-process locked — last writer wins (single-host tooling).
     */
    public static function recordHistoryEvent(array $event): void
    {
        $storageDir = rtrim((string)(defined('APP_ROOT') ? APP_ROOT : ''), '/') . '/storage/appstudio';
        if (!is_dir($storageDir)) {
            mkdir($storageDir, 0775, true);
        }

        $historyFile = $storageDir . '/history.json';
        $tmpFile = $storageDir . '/.history.' . bin2hex(random_bytes(4)) . '.tmp';

        // Load existing history (single JSON array)
        $history = [];
        if (is_file($historyFile)) {
            $raw = @file_get_contents($historyFile);
            if ($raw !== false) {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    $history = $decoded;
                }
            }
        }

        $history[] = array_merge(['event' => 'unknown', 'occurred_at' => gmdate('c')], $event);

        // Keep last 500 events
        if (count($history) > 500) {
            $history = array_slice($history, -500);
        }

        $json = json_encode(array_values($history), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            return;
        }
        if (file_put_contents($tmpFile, $json, LOCK_EX) !== false) {
            rename($tmpFile, $historyFile);
        }
    }

    /** @return array<int,array<string,mixed>> */
    public static function loadHistory(): array
    {
        $historyFile = rtrim((string)(defined('APP_ROOT') ? APP_ROOT : ''), '/') . '/storage/appstudio/history.json';
        if (!is_file($historyFile)) {
            return [];
        }
        $raw = @file_get_contents($historyFile);
        if ($raw === false) {
            return [];
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? array_values($decoded) : [];
    }

    /** @return array<int,array<string,mixed>> */
    public static function loadApplyHistory(): array
    {
        self::backfillLegacyApplyRecords();
        $storageDir = rtrim((string)(defined('APP_ROOT') ? APP_ROOT : ''), '/') . '/storage/appstudio/applies';
        $resultsById = [];
        if (is_dir($storageDir)) {
            foreach (glob($storageDir . '/apply_*.json') ?: [] as $file) {
                $content = @file_get_contents($file);
                if ($content === false) {
                    continue;
                }
                $record = json_decode($content, true);
                if (is_array($record)) {
                    $normalized = [
                    'apply_id' => (string)($record['apply_id'] ?? ''),
                    'snapshot_id' => (string)($record['snapshot_id'] ?? ''),
                    'status' => (string)($record['status'] ?? ''),
                    'started_at' => (string)($record['started_at'] ?? ''),
                    'completed_at' => (string)($record['completed_at'] ?? ''),
                    'has_rollback_binding' => !empty($record['rollback_binding']),
                    'verification_status' => (string)($record['post_publish_verification']['status'] ?? ''),
                    ];
                    $applyId = $normalized['apply_id'];
                    if ($applyId !== '') {
                        $resultsById[$applyId] = $normalized;
                    }
                }
            }
        }
        $results = array_values($resultsById);
        usort($results, static fn (array $a, array $b): int => strcmp(
            (string)($b['started_at'] ?? ''),
            (string)($a['started_at'] ?? '')
        ));
        return $results;
    }

    /** @return array<string,mixed> */
    public static function loadApplyRecord(string $applyId): array
    {
        $safeId = preg_replace('/[^a-zA-Z0-9\-]/', '', $applyId);
        if ($safeId === '') {
            return [];
        }
        $storageDir = rtrim((string)(defined('APP_ROOT') ? APP_ROOT : ''), '/') . '/storage/appstudio/applies';
        $targetFile = $storageDir . '/apply_' . $safeId . '.json';
        if (!is_file($targetFile)) {
            self::backfillLegacyApplyRecords($safeId);
        }
        if (!is_file($targetFile)) {
            return [];
        }
        $content = file_get_contents($targetFile);
        if ($content === false) {
            return [];
        }
        $record = json_decode($content, true);
        return is_array($record) ? $record : [];
    }

    /** @return array{applied:bool,apply_id:string} */
    public static function isSnapshotAlreadyApplied(string $snapshotId): array
    {
        if ($snapshotId === '') {
            return ['applied' => false, 'apply_id' => ''];
        }
        $applyHistory = self::loadApplyHistory();
        foreach ($applyHistory as $record) {
            if (
                is_array($record)
                && (string)($record['snapshot_id'] ?? '') === $snapshotId
                && strtoupper((string)($record['status'] ?? '')) === 'APPLIED'
            ) {
                return ['applied' => true, 'apply_id' => (string)($record['apply_id'] ?? '')];
            }
        }
        return ['applied' => false, 'apply_id' => ''];
    }

    /**
     * Persist one apply record atomically under storage/appstudio/applies.
     *
     * Filename is sanitized from apply_id; the payload whitelists
     * identity/status/integrity/results/steps/rollback_binding/
     * verification fields only. Temp file + rename (LOCK_EX); JSON
     * failure silently skips the write.
     */
    public static function persistApplyRecord(array $apply): void
    {
        $applyId = preg_replace('/[^a-zA-Z0-9\-]/', '_', (string)($apply['apply_id'] ?? 'unknown'));
        $storageDir = rtrim((string)(defined('APP_ROOT') ? APP_ROOT : ''), '/') . '/storage/appstudio/applies';

        if (!is_dir($storageDir)) {
            mkdir($storageDir, 0775, true);
        }

        $filename = 'apply_' . $applyId . '.json';
        $targetFile = $storageDir . '/' . $filename;
        $tmpFile = $storageDir . '/.' . $applyId . '.tmp.' . bin2hex(random_bytes(4));

        $payload = [
            'apply_id' => (string)($apply['apply_id'] ?? ''),
            'snapshot_id' => (string)($apply['snapshot_id'] ?? ''),
            'compile_id' => (string)($apply['compile_id'] ?? ''),
            'approval_id' => (string)($apply['approval_id'] ?? ''),
            'status' => (string)($apply['status'] ?? 'UNKNOWN'),
            'started_at' => (string)($apply['started_at'] ?? ''),
            'completed_at' => (string)($apply['completed_at'] ?? ''),
            'integrity' => is_array($apply['integrity'] ?? null) ? $apply['integrity'] : [],
            'results' => is_array($apply['results'] ?? null) ? $apply['results'] : [],
            'steps' => is_array($apply['steps'] ?? null) ? $apply['steps'] : [],
            'rollback_binding' => is_array($apply['rollback_binding'] ?? null) ? $apply['rollback_binding'] : [],
            'post_publish_verification' => is_array($apply['post_publish_verification'] ?? null) ? $apply['post_publish_verification'] : [],
        ];

        $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            return;
        }

        // Atomic write: temp file → rename
        if (file_put_contents($tmpFile, $json, LOCK_EX) !== false) {
            rename($tmpFile, $targetFile);
        }
    }

    /**
     * Backfill per-apply JSON records from legacy apply_log.ndjson events.
     *
     * Only apply_applied/apply_failed lines with an apply_id convert, and
     * existing per-apply files are never overwritten. With $targetApplyId
     * only that record is considered and the scan returns after
     * creating/finding it. Idempotent across repeated loads.
     */
    public static function backfillLegacyApplyRecords(?string $targetApplyId = null): void
    {
        $logPath = self::storageAbsolutePath(self::APPSTUDIO_STORAGE_ROOT . '/apply_log.ndjson');
        if (!is_file($logPath)) {
            return;
        }
        $lines = @file($logPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (!is_array($lines) || $lines === []) {
            return;
        }

        $storageDir = rtrim((string)(defined('APP_ROOT') ? APP_ROOT : ''), '/') . '/storage/appstudio/applies';
        if (!is_dir($storageDir)) {
            mkdir($storageDir, 0775, true);
        }

        foreach ($lines as $line) {
            $decoded = json_decode((string)$line, true);
            if (!is_array($decoded)) {
                continue;
            }
            $event = strtolower((string)($decoded['event'] ?? ''));
            if (!in_array($event, ['apply_applied', 'apply_failed'], true)) {
                continue;
            }
            $applyId = trim((string)($decoded['apply_id'] ?? ''));
            if ($applyId === '') {
                continue;
            }
            if ($targetApplyId !== null && $applyId !== $targetApplyId) {
                continue;
            }

            $targetFile = $storageDir . '/apply_' . preg_replace('/[^a-zA-Z0-9\-]/', '_', $applyId) . '.json';
            if (is_file($targetFile)) {
                if ($targetApplyId !== null) {
                    return;
                }
                continue;
            }

            self::persistApplyRecord(self::legacyApplyRecordFromLogEntry($decoded));

            if ($targetApplyId !== null) {
                return;
            }
        }
    }

    /** @param array<string,mixed> $entry @return array<string,mixed> */
    public static function legacyApplyRecordFromLogEntry(array $entry): array
    {
        $timestamp = (string)($entry['timestamp'] ?? '');
        $verificationStatus = trim((string)($entry['verification_status'] ?? ''));

        return [
            'apply_id' => (string)($entry['apply_id'] ?? ''),
            'snapshot_id' => (string)($entry['snapshot_id'] ?? ''),
            'compile_id' => (string)($entry['compile_id'] ?? ''),
            'approval_id' => '',
            'status' => (string)($entry['status'] ?? 'UNKNOWN'),
            'started_at' => $timestamp,
            'completed_at' => $timestamp,
            'integrity' => [],
            'results' => [],
            'steps' => [],
            'rollback_binding' => [],
            'post_publish_verification' => $verificationStatus === '' ? [] : [
                'status' => $verificationStatus,
                'checks' => [],
                'source' => 'legacy_apply_log',
            ],
        ];
    }
    /** Read + decode a JSON file to an array, or null for missing/unreadable/blank/non-array payloads (never throws). */
    public static function readJsonFileSafely(string $filePath): ?array
    {
        if (!is_file($filePath)) {
            return null;
        }
        $raw = @file_get_contents($filePath);
        if ($raw === false || trim($raw) === '') {
            return null;
        }
        $decoded = json_decode((string)$raw, true);
        return is_array($decoded) ? $decoded : null;
    }
}
