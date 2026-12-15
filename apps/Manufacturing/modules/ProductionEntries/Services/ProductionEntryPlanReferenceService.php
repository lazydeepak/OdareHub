<?php
declare(strict_types=1);

namespace Plugins\ProductionEntries\Services;

use Apps\Platform\Services\OrganizationMembershipContext;

$applicationRoot = defined('APP_ROOT') ? constant('APP_ROOT') : dirname(__DIR__, 5);
require_once $applicationRoot . '/apps/Platform/Services/OrganizationMembershipContext.php';

/**
 * Pure IPM-037 boundary for associating an execution record with an
 * IPM-036 planning reference.
 *
 * The reference is deliberately named planning_reference: the current
 * ProductionPlans workflow has no independently proven production-order
 * release boundary.
 */
final class ProductionEntryPlanReferenceService
{
    public const REFERENCE_STATE = 'planning_reference';
    public const CONTRACT_VERSION = 'ipm-036-v1';

    public static function optionalPositiveId(mixed $value): int
    {
        if ($value === null || $value === '') {
            return 0;
        }
        $id = self::positiveId($value);
        if ($id === null) {
            throw new \InvalidArgumentException('IPM plan and organization identifiers must be positive integers.');
        }
        return $id;
    }

    /**
     * @param array<string,mixed> $plan
     * @return array<string,mixed>
     */
    public static function buildReference(
        array $plan,
        OrganizationMembershipContext $context,
        int $submittedProductId
    ): array {
        $planId = self::positiveId($plan['id'] ?? null);
        $organizationId = self::positiveId($plan['organization_id'] ?? null);
        $productId = self::positiveId($plan['product_id'] ?? null);
        $machineId = self::positiveId($plan['machine_id'] ?? null);
        $moldId = self::positiveId($plan['mold_id'] ?? null);
        $revisionId = self::positiveId($plan['mold_revision_id'] ?? null);
        $revisionNo = self::positiveId($plan['mold_revision_no'] ?? null);

        if ($planId === null || $organizationId === null || $productId === null
            || $machineId === null || $moldId === null || $revisionId === null
            || $revisionNo === null || $submittedProductId <= 0) {
            throw new \InvalidArgumentException('IPM plan reference identities are incomplete.');
        }
        if ($context->organizationId() !== $organizationId) {
            throw new \RuntimeException('IPM plan organization does not match the authenticated organization.');
        }
        if ($productId !== $submittedProductId) {
            throw new \RuntimeException('IPM plan Product does not match the production entry Product.');
        }
        if (strtolower(trim((string)($plan['status'] ?? ''))) !== 'inprogress') {
            throw new \RuntimeException('Only an in-progress planning record may be referenced for execution recording.');
        }
        if (trim((string)($plan['ipm_contract_version'] ?? '')) !== self::CONTRACT_VERSION
            || !self::jsonObject((string)($plan['ipm_engineering_snapshot'] ?? ''))
            || !self::jsonObject((string)($plan['ipm_assumptions_snapshot'] ?? ''))
            || !self::jsonObject((string)($plan['ipm_calculation_snapshot'] ?? ''))) {
            throw new \RuntimeException('IPM plan engineering snapshots are incomplete.');
        }

        $plannedQty = self::decimal((string)($plan['planned_qty'] ?? ''));
        if ($plannedQty === null || self::cents($plannedQty) <= 0) {
            throw new \InvalidArgumentException('IPM plan target quantity is invalid.');
        }

        return [
            'production_plan_id' => $planId,
            'organization_id' => $organizationId,
            'planned_machine_id' => $machineId,
            'planned_qty_snapshot' => $plannedQty,
            'execution_reference_state' => self::REFERENCE_STATE,
            'ipm_mold_id' => $moldId,
            'ipm_mold_revision_id' => $revisionId,
            'ipm_mold_revision_no' => $revisionNo,
            'ipm_contract_version' => self::CONTRACT_VERSION,
            'ipm_engineering_snapshot' => (string)$plan['ipm_engineering_snapshot'],
            'ipm_assumptions_snapshot' => (string)$plan['ipm_assumptions_snapshot'],
            'ipm_calculation_snapshot' => (string)$plan['ipm_calculation_snapshot'],
        ];
    }

    /**
     * @return array{produced_qty:string,rejected_qty:string,good_qty:string}
     */
    public static function validateQuantities(mixed $produced, mixed $rejected): array
    {
        $produced = self::decimal($produced);
        $rejected = self::decimal($rejected);
        if ($produced === null || $rejected === null || self::cents($rejected) > self::cents($produced)) {
            throw new \InvalidArgumentException('Total quantity and rejection quantity must be non-negative and consistent.');
        }

        return [
            'produced_qty' => $produced,
            'rejected_qty' => $rejected,
            'good_qty' => self::formatCents(self::cents($produced) - self::cents($rejected)),
        ];
    }

    /**
     * Whether a persisted plan satisfies the completeness conditions for
     * linked execution recording (OH-MFG-EXECUTION-NAV-01), independent of
     * caller membership and submitted Product (both still enforced by
     * buildReference at form/resolve/submit time). Used only to decide
     * whether a recording link may be presented; it grants no authority.
     *
     * @param array<string,mixed> $plan
     */
    public static function isRecordablePlan(array $plan): bool
    {
        if (self::positiveId($plan['id'] ?? null) === null
            || self::positiveId($plan['organization_id'] ?? null) === null
            || self::positiveId($plan['product_id'] ?? null) === null
            || self::positiveId($plan['machine_id'] ?? null) === null
            || self::positiveId($plan['mold_id'] ?? null) === null
            || self::positiveId($plan['mold_revision_id'] ?? null) === null
            || self::positiveId($plan['mold_revision_no'] ?? null) === null) {
            return false;
        }
        if (strtolower(trim((string)($plan['status'] ?? ''))) !== 'inprogress') {
            return false;
        }
        if (trim((string)($plan['ipm_contract_version'] ?? '')) !== self::CONTRACT_VERSION
            || !self::jsonObject((string)($plan['ipm_engineering_snapshot'] ?? ''))
            || !self::jsonObject((string)($plan['ipm_assumptions_snapshot'] ?? ''))
            || !self::jsonObject((string)($plan['ipm_calculation_snapshot'] ?? ''))) {
            return false;
        }
        $plannedQty = self::decimal((string)($plan['planned_qty'] ?? ''));

        return $plannedQty !== null && self::cents($plannedQty) > 0;
    }

    /**
     * Pure production-entry form-context resolution
     * (OH-MFG-EXECUTION-NAV-01). Explicit navigation in the query establishes
     * the intended record context:
     *
     * - Same plan as rejected-input session state: state (including the
     *   submission identity) is preserved for the existing feedback loop.
     * - A different explicit plan: all previous-attempt values are dropped
     *   so they cannot contaminate the new plan's form; a fresh submission
     *   identity is generated downstream for the new context.
     * - Malformed explicit plan: previous state is dropped and the raw
     *   value is retained in the returned old-input so submission still
     *   fails closed through normal sanitization instead of silently
     *   downgrading to generic unlinked creation.
     * - Explicit zero plan with plan-bound state: plan/organization-bound
     *   fields are dropped, other typed values are kept.
     * - Explicit organization differing from session state: organization
     *   and submission identity are dropped (plan identity is kept and
     *   downstream resolution fails closed on mismatch).
     *
     * @param array<string,mixed> $sessionOld
     * @param array<string,mixed> $query
     * @return array{old:array<string,mixed>,explicit_plan_invalid:bool}
     */
    public static function resolveFormContext(array $sessionOld, array $query): array
    {
        $old = $sessionOld;
        $explicitPlanInvalid = false;
        $planBoundKeys = [
            'production_plan_id',
            'organization_id',
            'submission_identity',
            'submission_fingerprint',
        ];

        if (array_key_exists('production_plan_id', $query)) {
            $rawPlanId = $query['production_plan_id'];
            if ($rawPlanId === 0 || $rawPlanId === '0' || $rawPlanId === '') {
                $explicitPlanId = 0;
            } else {
                try {
                    $explicitPlanId = self::optionalPositiveId($rawPlanId);
                } catch (\Throwable) {
                    $explicitPlanId = -1;
                }
            }
            $sessionPlanId = (int)($old['production_plan_id'] ?? 0);
            if ($explicitPlanId < 0) {
                $explicitPlanInvalid = true;
                $old = ['production_plan_id' => $query['production_plan_id']];
            } elseif ($explicitPlanId > 0 && $sessionPlanId !== $explicitPlanId) {
                $old = [];
            } elseif ($explicitPlanId === 0 && $sessionPlanId > 0) {
                foreach ($planBoundKeys as $key) {
                    unset($old[$key]);
                }
            }
        }

        if (array_key_exists('organization_id', $query)) {
            $rawOrganizationId = $query['organization_id'];
            if ($rawOrganizationId === 0 || $rawOrganizationId === '0' || $rawOrganizationId === '') {
                $explicitOrganizationId = 0;
            } else {
                try {
                    $explicitOrganizationId = self::optionalPositiveId($rawOrganizationId);
                } catch (\Throwable) {
                    $explicitOrganizationId = -1;
                }
            }
            $sessionOrganizationId = (int)($old['organization_id'] ?? 0);
            if ($explicitOrganizationId < 0
                || ($explicitOrganizationId > 0 && $sessionOrganizationId > 0 && $sessionOrganizationId !== $explicitOrganizationId)) {
                unset($old['organization_id'], $old['submission_identity'], $old['submission_fingerprint']);
            }
        }

        return ['old' => $old, 'explicit_plan_invalid' => $explicitPlanInvalid];
    }

    /**
     * @param array<string,mixed> $data
     */
    public static function validateExecutionDetails(array $data): void
    {
        foreach ([
            'duration_minutes',
            'setup_minutes',
            'changeover_minutes',
            'downtime_minutes',
            'recorded_cycles',
        ] as $field) {
            if (($data[$field] ?? '') !== '' && self::decimal($data[$field]) === null) {
                throw new \InvalidArgumentException('Execution duration and cycle values must be non-negative decimals.');
            }
        }

        $start = trim((string)($data['start_at'] ?? ''));
        $finish = trim((string)($data['finish_at'] ?? ''));
        if ($start !== '' && $finish !== '') {
            try {
                if (new \DateTimeImmutable($finish) < new \DateTimeImmutable($start)) {
                    throw new \InvalidArgumentException('Finish time cannot precede start time.');
                }
            } catch (\Exception $e) {
                if ($e instanceof \InvalidArgumentException) {
                    throw $e;
                }
                throw new \InvalidArgumentException('Execution timestamps are invalid.', 0, $e);
            }
        }
    }

    /**
     * @param array<string,mixed> $data
     * @param array<string,mixed> $original
     */
    public static function assertReferenceImmutable(array $data, array $original): void
    {
        if (self::positiveId($original['production_plan_id'] ?? null) === null) {
            return;
        }

        foreach ([
            'production_plan_id',
            'organization_id',
            'submission_identity',
            'submission_fingerprint',
            'planned_machine_id',
            'planned_qty_snapshot',
            'execution_reference_state',
            'ipm_mold_id',
            'ipm_mold_revision_id',
            'ipm_mold_revision_no',
            'ipm_contract_version',
            'ipm_engineering_snapshot',
            'ipm_assumptions_snapshot',
            'ipm_calculation_snapshot',
        ] as $field) {
            if (array_key_exists($field, $data)
                && (string)$data[$field] !== (string)($original[$field] ?? '')) {
                throw new \RuntimeException('IPM plan and engineering references are immutable after entry creation.');
            }
        }
    }

    private static function jsonObject(string $value): bool
    {
        if (trim($value) === '') {
            return false;
        }
        $decoded = json_decode($value, true);
        return is_array($decoded);
    }

    private static function decimal(mixed $value): ?string
    {
        if (is_int($value) || is_float($value)) {
            $value = number_format((float)$value, 2, '.', '');
        }
        if (!is_string($value) || preg_match('/^(?:0|[1-9][0-9]*)(?:\.[0-9]{1,2})?$/', $value) !== 1) {
            return null;
        }
        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');
        if (strlen($whole) > 12) {
            return null;
        }
        return $whole . '.' . str_pad($fraction, 2, '0');
    }

    private static function cents(string $value): int
    {
        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '0');
        return ((int)$whole * 100) + (int)str_pad($fraction, 2, '0');
    }

    private static function formatCents(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }

    private static function positiveId(mixed $value): ?int
    {
        if (is_int($value)) {
            return $value > 0 ? $value : null;
        }
        if (!is_string($value) || preg_match('/^[1-9][0-9]*$/', $value) !== 1) {
            return null;
        }
        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $id === false ? null : (int)$id;
    }
}
