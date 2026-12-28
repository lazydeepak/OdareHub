<?php

declare(strict_types=1);

namespace Apps\Studio\Services;

/**
 * Responsibility: Studio snapshot package export, HMAC signing and
 * local package registry persistence (extracted Pass 263 from
 * GuiStudioService; behavior verbatim).
 * Effect: mutating (package ZIP + signature files, signing-key file
 * and registry.json under storage/appstudio; history events recorded
 * via GuiStudioSnapshotPersistenceService). GuiStudioService keeps
 * delegating facades so the governed Analyze -> Apply -> History
 * workflow, snapshot integrity checks and rollback behavior are
 * unchanged.
 */
final class GuiStudioPackageRegistryService
{
    public static function packagesDir(): string
    {
        return rtrim((string)(defined('APP_ROOT') ? APP_ROOT : ''), '/')
            . '/storage/appstudio/packages';
    }

    public static function packageSigningKeyPath(): string
    {
        return rtrim((string)(defined('APP_ROOT') ? APP_ROOT : ''), '/')
            . '/storage/appstudio/.package_signing.key';
    }

    public static function packageSigningKey(): ?string
    {
        $keyPath = self::packageSigningKeyPath();
        $dir = dirname($keyPath);
        if (!is_dir($dir) && !mkdir($dir, 0775, true)) {
            return null;
        }

        if (is_file($keyPath)) {
            $stored = trim((string)@file_get_contents($keyPath));
            if ($stored !== '') {
                $decoded = base64_decode($stored, true);
                if (is_string($decoded) && $decoded !== '') {
                    return $decoded;
                }
            }
        }

        try {
            $key = random_bytes(32);
        } catch (\Throwable $e) {
            return null;
        }

        $encoded = base64_encode($key);
        if (@file_put_contents($keyPath, $encoded, LOCK_EX) === false) {
            return null;
        }
        @chmod($keyPath, 0600);
        return $key;
    }

    public static function packageSignaturePath(string $zipPath): string
    {
        return preg_replace('/\.zip$/', '.sig.json', $zipPath) ?: ($zipPath . '.sig.json');
    }

    public static function signPackageFile(string $zipPath, array $manifest): ?array
    {
        if (!is_file($zipPath)) {
            return null;
        }

        $key = self::packageSigningKey();
        if ($key === null || $key === '') {
            return null;
        }

        $packageHash = hash_file('sha256', $zipPath);
        if (!is_string($packageHash) || $packageHash === '') {
            return null;
        }

        $manifestJson = json_encode($manifest, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if (!is_string($manifestJson)) {
            return null;
        }

        $record = [
            'schema_version' => 'studio.package-signature.v1',
            'package_filename' => basename($zipPath),
            'package_sha256' => $packageHash,
            'manifest_sha256' => hash('sha256', $manifestJson),
            'signature_algorithm' => 'hmac-sha256',
            'signed_at' => gmdate('c'),
        ];
        $record['signature'] = base64_encode(hash_hmac(
            'sha256',
            json_encode($record, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '',
            $key,
            true
        ));

        $signaturePath = self::packageSignaturePath($zipPath);
        $written = @file_put_contents(
            $signaturePath,
            json_encode($record, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            LOCK_EX
        );
        if ($written === false || $written <= 0) {
            return null;
        }

        GuiStudioSnapshotPersistenceService::recordHistoryEvent([
            'event' => 'package_signed',
            'snapshot_id' => (string)($manifest['snapshot_id'] ?? ''),
            'apply_id' => '',
            'status' => 'SIGNED',
            'occurred_at' => gmdate('c'),
        ]);

        return $record;
    }

    public static function verifyPackageSignature(string $zipPath): array
    {
        $signaturePath = self::packageSignaturePath($zipPath);
        $signatureRecord = GuiStudioSnapshotPersistenceService::readJsonFileSafely($signaturePath);
        if (!is_array($signatureRecord)) {
            return [
                'status' => 'UNSIGNED',
                'signature_path' => basename($signaturePath),
                'signed_at' => '',
            ];
        }

        $key = self::packageSigningKey();
        $packageHash = is_file($zipPath) ? hash_file('sha256', $zipPath) : false;
        $expectedPackageHash = (string)($signatureRecord['package_sha256'] ?? '');
        $signature = (string)($signatureRecord['signature'] ?? '');
        $signedAt = (string)($signatureRecord['signed_at'] ?? '');
        $recordForSigning = $signatureRecord;
        unset($recordForSigning['signature']);
        $signingPayload = json_encode($recordForSigning, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $expectedSignature = is_string($signingPayload) && is_string($key) && $key !== ''
            ? base64_encode(hash_hmac('sha256', $signingPayload, $key, true))
            : '';

        $valid = is_string($packageHash)
            && $packageHash !== ''
            && hash_equals($expectedPackageHash, $packageHash)
            && $expectedSignature !== ''
            && hash_equals($signature, $expectedSignature);

        return [
            'status' => $valid ? 'VALID' : 'INVALID',
            'signature_path' => basename($signaturePath),
            'signed_at' => $signedAt,
        ];
    }

    public static function exportSnapshotPackage(array $snapshot): array
    {
        $snapshotId = (string)($snapshot['snapshot_id'] ?? '');
        $compileId = (string)($snapshot['compile_id'] ?? '');
        $snapshotHash = (string)($snapshot['snapshot_hash'] ?? '');
        $artifacts = is_array($snapshot['artifacts'] ?? null) ? $snapshot['artifacts'] : [];

        $artifactMeta = array_map(static function (array $a): array {
            return [
                'artifact_id' => (string)($a['artifact_id'] ?? ''),
                'target_path' => (string)($a['target_path'] ?? ''),
                'change_type' => (string)($a['change_type'] ?? ''),
                'risk_level' => (string)($a['risk_level'] ?? ''),
                'ownership_scope' => (string)($a['ownership_scope'] ?? ''),
                'owning_app' => (string)($a['owning_app'] ?? ''),
            ];
        }, array_filter($artifacts, 'is_array'));

        $manifest = [
            'package_version' => '1.0',
            'package_type' => 'gui_studio_snapshot',
            'snapshot_id' => $snapshotId,
            'compile_id' => $compileId,
            'snapshot_hash' => $snapshotHash,
            'artifact_count' => count($artifactMeta),
            'created_at' => gmdate('c'),
            'approval_valid' => !empty($snapshot['approval_valid']),
            'approval_decision' => (string)(
                ($snapshot['approval_summary'] ?? [])['decision'] ?? ''
            ),
        ];

        return [
            'manifest' => $manifest,
            'artifacts' => array_values($artifactMeta),
        ];
    }

    public static function persistSnapshotPackage(array $snapshot): ?string
    {
        if (!class_exists('ZipArchive')) {
            return null;
        }

        $packDir = self::packagesDir();
        if (!is_dir($packDir)) {
            mkdir($packDir, 0775, true);
        }

        $package = self::exportSnapshotPackage($snapshot);
        $snapshotId = (string)($package['manifest']['snapshot_id'] ?? '');
        if ($snapshotId === '') {
            return null;
        }
        $safeId = preg_replace('/[^a-zA-Z0-9\-_]/', '_', $snapshotId);
        $zipPath = $packDir . '/package_' . $safeId . '.zip';

        $zip = new \ZipArchive();
        $result = $zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
        if ($result !== true) {
            return null;
        }

        $zip->addFromString('manifest.json', (string)json_encode($package['manifest'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        $zip->addFromString('artifacts.json', (string)json_encode($package['artifacts'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        $zip->addFromString('snapshot_summary.json', (string)json_encode([
            'snapshot_id' => $snapshotId,
            'compile_id' => (string)($snapshot['compile_id'] ?? ''),
            'snapshot_hash' => (string)($snapshot['snapshot_hash'] ?? ''),
            'approval_valid' => !empty($snapshot['approval_valid']),
            'created_at' => gmdate('c'),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        $zip->close();

        $signatureRecord = self::signPackageFile($zipPath, is_array($package['manifest'] ?? null) ? $package['manifest'] : []);
        if ($signatureRecord === null) {
            @unlink($zipPath);
            @unlink(self::packageSignaturePath($zipPath));
            return null;
        }

        // Record packaging event in history
        GuiStudioSnapshotPersistenceService::recordHistoryEvent([
            'event' => 'package_created',
            'snapshot_id' => $snapshotId,
            'apply_id' => '',
            'status' => 'OK',
            'package_path' => 'storage/appstudio/packages/package_' . $safeId . '.zip',
            'occurred_at' => gmdate('c'),
        ]);

        return 'storage/appstudio/packages/package_' . $safeId . '.zip';
    }

    public static function loadPackageHistory(): array
    {
        $packDir = self::packagesDir();
        if (!is_dir($packDir)) {
            return [];
        }
        $files = glob($packDir . '/package_*.zip');
        if ($files === false || $files === []) {
            return [];
        }
        $results = [];
        foreach ($files as $filePath) {
            $filename = basename($filePath);
            $signature = self::verifyPackageSignature($filePath);
            $results[] = [
                'filename' => $filename,
                'path' => 'storage/appstudio/packages/' . $filename,
                'size_bytes' => (int)filesize($filePath),
                'modified_at' => gmdate('c', (int)filemtime($filePath)),
                'signature_status' => (string)($signature['status'] ?? 'UNSIGNED'),
                'signature_path' => (string)($signature['signature_path'] ?? ''),
                'signed_at' => (string)($signature['signed_at'] ?? ''),
            ];
        }
        usort($results, static fn (array $a, array $b): int => strcmp(
            (string)($b['modified_at'] ?? ''),
            (string)($a['modified_at'] ?? '')
        ));
        return $results;
    }

    public static function registryPath(): string
    {
        return rtrim((string)(defined('APP_ROOT') ? APP_ROOT : ''), '/')
            . '/storage/appstudio/registry.json';
    }

    public static function loadRegistry(): array
    {
        $path = self::registryPath();
        if (!is_file($path)) {
            return [];
        }
        $raw = @file_get_contents($path);
        if ($raw === false || $raw === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    public static function persistRegistry(array $registry): void
    {
        $path = self::registryPath();
        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $tmp = $path . '.tmp.' . bin2hex(random_bytes(4));
        file_put_contents($tmp, (string)json_encode(array_values($registry), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        rename($tmp, $path);
    }

    public static function registerPackage(array $manifest, string $packagePath): array
    {
        $snapshotId = (string)($manifest['snapshot_id'] ?? '');
        $packageId = 'pkg_' . preg_replace('/[^a-zA-Z0-9\-_]/', '_', $snapshotId);
        $registry = self::loadRegistry();
        $displayName = trim((string)($manifest['display_name'] ?? ''));
        if ($displayName === '') {
            $displayName = 'Studio App ' . substr($snapshotId, 0, 8);
        }
        $version = trim((string)($manifest['version'] ?? ''));
        if ($version === '') {
            $version = 'snapshot-' . substr($snapshotId, 0, 8);
        }

        $routePath = trim((string)($manifest['route_path'] ?? ''));
        if ($routePath === '') {
            $slug = self::studioSlugFromAppKey($packageId);
            $routePath = '/apps/' . $slug;
        }

        // Prevent duplicate registration
        foreach ($registry as $entry) {
            if (is_array($entry) && (string)($entry['package_id'] ?? '') === $packageId) {
                return $entry; // already registered
            }
        }

        $entry = [
            'package_id' => $packageId,
            'app_key' => $packageId,
            'display_name' => $displayName,
            'source' => 'studio',
            'snapshot_id' => $snapshotId,
            'compile_id' => (string)($manifest['compile_id'] ?? ''),
            'snapshot_hash' => (string)($manifest['snapshot_hash'] ?? ''),
            'version' => $version,
            'route_path' => $routePath,
            'package_path' => $packagePath,
            'status' => 'enabled',
            'installed_at' => gmdate('c'),
            'artifact_count' => (int)($manifest['artifact_count'] ?? 0),
            'approval_valid' => !empty($manifest['approval_valid']),
            'view_manifest' => [
                'view_key' => 'studio_table_' . substr($snapshotId, 0, 8),
                'view_kind' => 'table',
                'data_source' => 'provider',
                'data_provider' => 'OrdersProvider',
                'adapter' => 'TableAdapter',
                'fields' => [
                    ['key' => 'order_no'],
                    ['key' => 'customer'],
                    ['key' => 'state'],
                    ['key' => 'status'],
                    ['key' => 'next_actions_text'],
                ],
                'actions' => [
                    ['action_key' => 'submit_order', 'handler' => 'OrderSubmitHandler'],
                    ['action_key' => 'transition_order', 'handler' => 'OrderTransitionHandler'],
                ],
                'data' => [
                    'rows' => [],
                ],
            ],
        ];

        $registry[] = $entry;
        self::persistRegistry($registry);

        GuiStudioSnapshotPersistenceService::recordHistoryEvent([
            'event' => 'package_registered',
            'snapshot_id' => $snapshotId,
            'apply_id' => '',
            'status' => 'enabled',
            'package_id' => $packageId,
            'occurred_at' => gmdate('c'),
        ]);

        return $entry;
    }

    public static function enablePackage(string $packageId): bool
    {
        return self::setPackageStatus($packageId, 'enabled');
    }

    public static function disablePackage(string $packageId): bool
    {
        return self::setPackageStatus($packageId, 'disabled');
    }

    public static function setPackageStatus(string $packageId, string $status): bool
    {
        $registry = self::loadRegistry();
        $found = false;
        foreach ($registry as &$entry) {
            if (is_array($entry) && (string)($entry['package_id'] ?? '') === $packageId) {
                $entry['status'] = $status;
                $found = true;
                break;
            }
        }
        unset($entry);
        if ($found) {
            self::persistRegistry($registry);
        }
        return $found;
    }

    public static function studioSlugFromAppKey(string $appKey): string
    {
        $slug = strtolower((string)preg_replace('/[^a-z0-9]+/i', '-', $appKey));
        $slug = trim($slug, '-');
        return $slug !== '' ? $slug : 'studio-app';
    }
}
