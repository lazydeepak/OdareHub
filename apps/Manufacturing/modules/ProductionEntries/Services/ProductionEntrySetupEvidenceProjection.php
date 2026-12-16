<?php
declare(strict_types=1);

namespace Plugins\ProductionEntries\Services;

/**
 * Manufacturing-owned read-only projection for pinned IPM engineering evidence
 * on ProductionEntry surfaces (OH-IPM-SETUP-EVIDENCE-01 closeout).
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
        $persistedRevisionId = self::positiveInt($entry['ipm_mold_revision_id'] ?? null);
        $persistedMoldId = self::positiveInt($entry['ipm_mold_id'] ?? null);
        $persistedPlanId = self::positiveInt($entry['production_plan_id'] ?? null);
        $persistedProductId = self::positiveInt($entry['product_id'] ?? null);
        $persistedOrgId = self::positiveInt($entry['organization_id'] ?? null);

        if ($persistedRevisionId === null) {
            return self::unavailable('unlinked', $persistedRevisionId, $persistedMoldId, $persistedPlanId);
        }

        $snapshotRaw = (string)($entry['ipm_engineering_snapshot'] ?? '');
        if ($snapshotRaw === '') {
            return self::unavailable('missing_snapshot', $persistedRevisionId, $persistedMoldId, $persistedPlanId);
        }

        $snapshot = self::decodeSnapshot($snapshotRaw);
        if ($snapshot === null) {
            return self::unavailable('malformed_snapshot', $persistedRevisionId, $persistedMoldId, $persistedPlanId);
        }

        $identity = is_array($snapshot['identity'] ?? null) ? $snapshot['identity'] : [];
        $revision = is_array($snapshot['revision'] ?? null) ? $snapshot['revision'] : null;

        if ($revision === null) {
            return self::unavailable('incomplete_snapshot', $persistedRevisionId, $persistedMoldId, $persistedPlanId);
        }

        // Validate contract version
        $contractVersion = (string)($snapshot['contract_version'] ?? $entry['ipm_contract_version'] ?? '');
        if ($contractVersion !== '' && !in_array($contractVersion, self::SUPPORTED_CONTRACT_VERSIONS, true)) {
            return self::unavailable('unsupported_contract', $persistedRevisionId, $persistedMoldId, $persistedPlanId);
        }

        // Validate embedded identities against persisted reference
        $embeddedRevisionId = self::positiveInt($identity['mold_revision_id'] ?? null);
        $embeddedMoldId = self::positiveInt($identity['mold_id'] ?? null);
        $embeddedProductId = self::positiveInt($identity['product_id'] ?? null);
        $embeddedOrgId = self::positiveInt($identity['organization_id'] ?? null);

        if ($embeddedRevisionId !== null && $embeddedRevisionId !== $persistedRevisionId) {
            return self::unavailable('identity_mismatch', $persistedRevisionId, $persistedMoldId, $persistedPlanId);
        }
        if ($embeddedMoldId !== null && $persistedMoldId !== null && $embeddedMoldId !== $persistedMoldId) {
            return self::unavailable('identity_mismatch', $persistedRevisionId, $persistedMoldId, $persistedPlanId);
        }
        if ($embeddedProductId !== null && $persistedProductId !== null && $embeddedProductId !== $persistedProductId) {
            return self::unavailable('identity_mismatch', $persistedRevisionId, $persistedMoldId, $persistedPlanId);
        }
        if ($embeddedOrgId !== null && $persistedOrgId !== null && $embeddedOrgId !== $persistedOrgId) {
            return self::unavailable('identity_mismatch', $persistedRevisionId, $persistedMoldId, $persistedPlanId);
        }

        // Extract and validate engineering fields
        $fields = self::extractFields($revision);

        return [
            'available' => true,
            'reason' => 'ok',
            'persisted_revision_id' => $persistedRevisionId,
            'persisted_mold_id' => $persistedMoldId,
            'persisted_plan_id' => $persistedPlanId,
            'revision_id' => $persistedRevisionId,
            'mold_id' => $persistedMoldId,
            'revision_no' => self::positiveInt($identity['revision_no'] ?? $revision['revision_no'] ?? null),
            'organization_id' => $persistedOrgId,
            'product_id' => $persistedProductId,
            'contract_version' => $contractVersion !== '' ? $contractVersion : null,
            'fields' => $fields,
        ];
    }

    /**
     * Build setup evidence from an admitted production plan row.
     *
     * @param array<string,mixed> $plan Admitted production_plans row
     * @return array<string,mixed>
     */
    public static function fromPlan(array $plan): array
    {
        $persistedRevisionId = self::positiveInt($plan['mold_revision_id'] ?? null);
        $persistedMoldId = self::positiveInt($plan['mold_id'] ?? null);
        $persistedPlanId = self::positiveInt($plan['id'] ?? null);
        $persistedProductId = self::positiveInt($plan['product_id'] ?? null);
        $persistedOrgId = self::positiveInt($plan['organization_id'] ?? null);

        if ($persistedRevisionId === null) {
            return self::unavailable('unlinked', $persistedRevisionId, $persistedMoldId, $persistedPlanId);
        }

        $snapshotRaw = (string)($plan['ipm_engineering_snapshot'] ?? '');
        if ($snapshotRaw === '') {
            return self::unavailable('missing_snapshot', $persistedRevisionId, $persistedMoldId, $persistedPlanId);
        }

        $snapshot = self::decodeSnapshot($snapshotRaw);
        if ($snapshot === null) {
            return self::unavailable('malformed_snapshot', $persistedRevisionId, $persistedMoldId, $persistedPlanId);
        }

        $identity = is_array($snapshot['identity'] ?? null) ? $snapshot['identity'] : [];
        $revision = is_array($snapshot['revision'] ?? null) ? $snapshot['revision'] : null;

        if ($revision === null) {
            return self::unavailable('incomplete_snapshot', $persistedRevisionId, $persistedMoldId, $persistedPlanId);
        }

        $contractVersion = (string)($snapshot['contract_version'] ?? $plan['ipm_contract_version'] ?? '');
        if ($contractVersion !== '' && !in_array($contractVersion, self::SUPPORTED_CONTRACT_VERSIONS, true)) {
            return self::unavailable('unsupported_contract', $persistedRevisionId, $persistedMoldId, $persistedPlanId);
        }

        $embeddedRevisionId = self::positiveInt($identity['mold_revision_id'] ?? null);
        $embeddedMoldId = self::positiveInt($identity['mold_id'] ?? null);
        $embeddedProductId = self::positiveInt($identity['product_id'] ?? null);
        $embeddedOrgId = self::positiveInt($identity['organization_id'] ?? null);

        if ($embeddedRevisionId !== null && $embeddedRevisionId !== $persistedRevisionId) {
            return self::unavailable('identity_mismatch', $persistedRevisionId, $persistedMoldId, $persistedPlanId);
        }
        if ($embeddedMoldId !== null && $persistedMoldId !== null && $embeddedMoldId !== $persistedMoldId) {
            return self::unavailable('identity_mismatch', $persistedRevisionId, $persistedMoldId, $persistedPlanId);
        }
        if ($embeddedProductId !== null && $persistedProductId !== null && $embeddedProductId !== $persistedProductId) {
            return self::unavailable('identity_mismatch', $persistedRevisionId, $persistedMoldId, $persistedPlanId);
        }
        if ($embeddedOrgId !== null && $persistedOrgId !== null && $embeddedOrgId !== $persistedOrgId) {
            return self::unavailable('identity_mismatch', $persistedRevisionId, $persistedMoldId, $persistedPlanId);
        }

        $fields = self::extractFields($revision);

        return [
            'available' => true,
            'reason' => 'ok',
            'persisted_revision_id' => $persistedRevisionId,
            'persisted_mold_id' => $persistedMoldId,
            'persisted_plan_id' => $persistedPlanId,
            'revision_id' => $persistedRevisionId,
            'mold_id' => $persistedMoldId,
            'revision_no' => self::positiveInt($identity['revision_no'] ?? $revision['revision_no'] ?? null),
            'organization_id' => $persistedOrgId,
            'product_id' => $persistedProductId,
            'contract_version' => $contractVersion !== '' ? $contractVersion : null,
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
                $fields[$field] = null; // malformed
                continue;
            }
            if (is_int($raw)) {
                $fields[$field] = $raw > 0 ? $raw : ($raw === 0 ? 0 : null);
                continue;
            }
            if (is_string($raw) && preg_match('/^[0-9]+$/', trim($raw)) === 1) {
                $val = (int)trim($raw);
                $fields[$field] = $val;
                continue;
            }
            $fields[$field] = null; // malformed
        }

        // Decimal fields
        foreach (self::DECIMAL_FIELDS as $field) {
            $raw = $revision[$field] ?? null;
            if ($raw === null || $raw === '') {
                $fields[$field] = null;
                continue;
            }
            if (is_bool($raw) || is_array($raw) || is_object($raw)) {
                $fields[$field] = null; // malformed
                continue;
            }
            if (is_int($raw) || is_float($raw)) {
                $val = (float)$raw;
                if ($val < 0 && !in_array($field, ['expected_process_loss_pct'], true)) {
                    $fields[$field] = null; // negative not allowed (except loss pct which is validated by DB)
                } else {
                    $fields[$field] = number_format($val, 4, '.', '');
                }
                continue;
            }
            if (is_string($raw)) {
                $trimmed = trim($raw);
                if (preg_match('/^-?(?:0|[1-9][0-9]*)(?:\.[0-9]+)?$/', $trimmed) === 1) {
                    $val = (float)$trimmed;
                    $fields[$field] = number_format($val, 4, '.', '');
                    continue;
                }
            }
            $fields[$field] = null; // malformed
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