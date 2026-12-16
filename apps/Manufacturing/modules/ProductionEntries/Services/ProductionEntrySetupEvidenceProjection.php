<?php
declare(strict_types=1);

namespace Plugins\ProductionEntries\Services;

/**
 * Manufacturing-owned read-only projection for pinned IPM engineering evidence
 * on ProductionEntry surfaces (OH-IPM-SETUP-EVIDENCE-01).
 *
 * Consolidates snapshot decoding, identity validation, field extraction and
 * type/range checking into one authoritative interpretation. Controllers and
 * operation services prepare display data; views render it. No database
 * queries, no mutation, no live-master fallback.
 *
 * Historical integrity: persisted reference identities are authoritative.
 * Embedded snapshot identities are validated against them; missing or
 * contradictory identity evidence suppresses all engineering attributes.
 */
final class ProductionEntrySetupEvidenceProjection
{
    public const CONTRACT = 'ipm-setup-evidence-v1';

    /** Supported ipm_contract_version values from the canonical writer. */
    private const SUPPORTED_CONTRACT_VERSIONS = ['ipm-036-v1'];

    /** Fields that must be positive integers when present. */
    private const INT_FIELDS = ['cavity_count', 'effective_cavity_count'];

    /** Fields that must be non-negative decimals when present. */
    private const DECIMAL_FIELDS = [
        'cycle_time_sec',
        'min_shot_g_required',
        'part_weight_g',
        'runner_sprue_weight_g',
        'min_clamp_ton_required',
        'mold_width_mm',
        'mold_height_mm',
        'mold_thickness_mm',
        'mold_changeover_duration_sec',
        'setup_duration_sec',
    ];

    /** Fields that may be any non-negative decimal (including 0) when present. */
    private const DECIMAL_FIELDS_ALLOW_ZERO = [
        'expected_process_loss_pct',
    ];

    /** String fields that must be non-empty trimmed strings when present. */
    private const STRING_FIELDS = ['runner_type'];

    /**
     * Build setup evidence from a persisted production entry row.
     *
     * @param array<string,mixed> $entry Persisted production_entries row
     * @return array<string,mixed>
     */
    public static function fromEntry(array $entry): array
    {
        $persisted = [
            'revision_id' => self::positiveInt($entry['ipm_mold_revision_id'] ?? null),
            'mold_id' => self::positiveInt($entry['ipm_mold_id'] ?? null),
            'plan_id' => self::positiveInt($entry['production_plan_id'] ?? null),
            'product_id' => self::positiveInt($entry['product_id'] ?? null),
            'organization_id' => self::positiveInt($entry['organization_id'] ?? null),
        ];
        $snapshotRaw = (string)($entry['ipm_engineering_snapshot'] ?? '');
        $persistedContractVersion = trim((string)($entry['ipm_contract_version'] ?? ''));

        return self::resolve($persisted, $snapshotRaw, $persistedContractVersion);
    }

    /**
     * Build setup evidence from an admitted production plan row.
     *
     * @param array<string,mixed> $plan Admitted production_plans row
     * @return array<string,mixed>
     */
    public static function fromPlan(array $plan): array
    {
        $persisted = [
            'revision_id' => self::positiveInt($plan['mold_revision_id'] ?? null),
            'mold_id' => self::positiveInt($plan['mold_id'] ?? null),
            'plan_id' => self::positiveInt($plan['id'] ?? null),
            'product_id' => self::positiveInt($plan['product_id'] ?? null),
            'organization_id' => self::positiveInt($plan['organization_id'] ?? null),
        ];
        $snapshotRaw = (string)($plan['ipm_engineering_snapshot'] ?? '');
        $persistedContractVersion = trim((string)($plan['ipm_contract_version'] ?? ''));

        return self::resolve($persisted, $snapshotRaw, $persistedContractVersion);
    }

    /**
     * Shared validation path for both entry and plan references.
     *
     * @param array{revision_id:?int,mold_id:?int,plan_id:?int,product_id:?int,organization_id:?int} $persisted
     * @return array<string,mixed>
     */
    private static function resolve(array $persisted, string $snapshotRaw, string $persistedContractVersion): array
    {
        $revisionId = $persisted['revision_id'];
        $moldId = $persisted['mold_id'];
        $planId = $persisted['plan_id'];
        $productId = $persisted['product_id'];
        $orgId = $persisted['organization_id'];

        // Require all applicable persisted reference identities
        if ($revisionId === null || $moldId === null || $planId === null
            || $productId === null || $orgId === null) {
            return self::unavailable('unlinked', $revisionId, $moldId, $planId);
        }

        if ($snapshotRaw === '') {
            return self::unavailable('missing_snapshot', $revisionId, $moldId, $planId);
        }

        $snapshot = self::decodeSnapshot($snapshotRaw);
        if ($snapshot === null) {
            return self::unavailable('malformed_snapshot', $revisionId, $moldId, $planId);
        }

        $identity = is_array($snapshot['identity'] ?? null) ? $snapshot['identity'] : null;
        $revision = is_array($snapshot['revision'] ?? null) ? $snapshot['revision'] : null;

        if ($identity === null || $revision === null) {
            return self::unavailable('incomplete_snapshot', $revisionId, $moldId, $planId);
        }

        // Contract version: require at least one, validate both if present
        $snapshotContractVersion = trim((string)($snapshot['contract_version'] ?? ''));
        $effectiveContractVersion = $snapshotContractVersion !== '' ? $snapshotContractVersion : $persistedContractVersion;

        if ($effectiveContractVersion === '') {
            return self::unavailable('unsupported_contract', $revisionId, $moldId, $planId);
        }
        if (!in_array($effectiveContractVersion, self::SUPPORTED_CONTRACT_VERSIONS, true)) {
            return self::unavailable('unsupported_contract', $revisionId, $moldId, $planId);
        }
        // If both present, they must agree
        if ($snapshotContractVersion !== '' && $persistedContractVersion !== ''
            && $snapshotContractVersion !== $persistedContractVersion) {
            return self::unavailable('unsupported_contract', $revisionId, $moldId, $planId);
        }

        // Validate embedded identities — all must be present and match
        $embeddedRevisionId = self::positiveInt($identity['mold_revision_id'] ?? null);
        $embeddedMoldId = self::positiveInt($identity['mold_id'] ?? null);
        $embeddedProductId = self::positiveInt($identity['product_id'] ?? null);
        $embeddedOrgId = self::positiveInt($identity['organization_id'] ?? null);

        if ($embeddedRevisionId === null || $embeddedMoldId === null
            || $embeddedProductId === null || $embeddedOrgId === null) {
            return self::unavailable('incomplete_snapshot', $revisionId, $moldId, $planId);
        }
        if ($embeddedRevisionId !== $revisionId) {
            return self::unavailable('identity_mismatch', $revisionId, $moldId, $planId);
        }
        if ($embeddedMoldId !== $moldId) {
            return self::unavailable('identity_mismatch', $revisionId, $moldId, $planId);
        }
        if ($embeddedProductId !== $productId) {
            return self::unavailable('identity_mismatch', $revisionId, $moldId, $planId);
        }
        if ($embeddedOrgId !== $orgId) {
            return self::unavailable('identity_mismatch', $revisionId, $moldId, $planId);
        }

        $fields = self::extractFields($revision);

        return [
            'available' => true,
            'reason' => 'ok',
            'persisted_revision_id' => $revisionId,
            'persisted_mold_id' => $moldId,
            'persisted_plan_id' => $planId,
            'revision_id' => $revisionId,
            'mold_id' => $moldId,
            'revision_no' => self::positiveInt($identity['revision_no'] ?? $revision['revision_no'] ?? null),
            'organization_id' => $orgId,
            'product_id' => $productId,
            'contract_version' => $effectiveContractVersion,
            'fields' => $fields,
        ];
    }

    /**
     * @param array<string,mixed> $revision
     * @return array<string,mixed>
     */
    private static function extractFields(array $revision): array
    {
        $fields = [];

        // Integer fields
        foreach (self::INT_FIELDS as $field) {
            $raw = $revision[$field] ?? null;
            if ($raw === null || $raw === '') {
                $fields[$field] = null;
                continue;
            }
            if (is_bool($raw) || is_array($raw) || is_object($raw)) {
                $fields[$field] = null;
                continue;
            }
            if (is_int($raw)) {
                $fields[$field] = $raw >= 0 ? $raw : null;
                continue;
            }
            if (is_string($raw) && preg_match('/^[0-9]+$/', trim($raw)) === 1) {
                $fields[$field] = (int)trim($raw);
                continue;
            }
            $fields[$field] = null;
        }

        // Decimal fields (non-negative)
        $allDecimalFields = array_merge(self::DECIMAL_FIELDS, self::DECIMAL_FIELDS_ALLOW_ZERO);
        foreach ($allDecimalFields as $field) {
            $raw = $revision[$field] ?? null;
            if ($raw === null || $raw === '') {
                $fields[$field] = null;
                continue;
            }
            if (is_bool($raw) || is_array($raw) || is_object($raw)) {
                $fields[$field] = null;
                continue;
            }
            $allowNegative = in_array($field, self::DECIMAL_FIELDS_ALLOW_ZERO, true);
            if (is_int($raw) || is_float($raw)) {
                $val = (float)$raw;
                if (!$allowNegative && $val < 0) {
                    $fields[$field] = null;
                    continue;
                }
                $fields[$field] = number_format($val, 4, '.', '');
                continue;
            }
            if (is_string($raw)) {
                $trimmed = trim($raw);
                if (preg_match('/^-?(?:0|[1-9][0-9]*)(?:\.[0-9]+)?$/', $trimmed) === 1) {
                    $val = (float)$trimmed;
                    if (!$allowNegative && $val < 0) {
                        $fields[$field] = null;
                        continue;
                    }
                    $fields[$field] = number_format($val, 4, '.', '');
                    continue;
                }
            }
            $fields[$field] = null;
        }

        // String fields
        foreach (self::STRING_FIELDS as $field) {
            $raw = $revision[$field] ?? null;
            if ($raw === null || $raw === '') {
                $fields[$field] = null;
                continue;
            }
            if (is_bool($raw) || is_array($raw) || is_object($raw)) {
                $fields[$field] = null;
                continue;
            }
            $fields[$field] = trim((string)$raw);
        }

        return $fields;
    }

    private static function decodeSnapshot(string $raw): ?array
    {
        try {
            $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            return null;
        }
        return is_array($decoded) ? $decoded : null;
    }

    private static function positiveInt(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value > 0 ? $value : null;
        }
        if (is_string($value) && preg_match('/^[1-9][0-9]*$/', $value) === 1) {
            $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            return $id === false ? null : (int)$id;
        }
        return null;
    }

    /**
     * @return array<string,mixed>
     */
    private static function unavailable(
        string $reason,
        ?int $revisionId,
        ?int $moldId,
        ?int $planId
    ): array {
        return [
            'available' => false,
            'reason' => $reason,
            'persisted_revision_id' => $revisionId,
            'persisted_mold_id' => $moldId,
            'persisted_plan_id' => $planId,
            'revision_id' => null,
            'mold_id' => null,
            'revision_no' => null,
            'organization_id' => null,
            'product_id' => null,
            'contract_version' => null,
            'fields' => [],
        ];
    }
}
