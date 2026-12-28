<?php

declare(strict_types=1);

namespace Plugins\ProductionPlans;

use Plugins\ProductionPlans\Services\InjectionMoldingPlanAdmissionService;

require_once __DIR__ . '/Services/InjectionMoldingPlanAdmissionService.php';

use App\Core\EntityContext;
use App\Core\EntityRegistry;
use App\Core\EntityStore;
use App\Core\EntityHookRunner;
use App\Core\EntityPolicyResolver;
use App\Core\EntitySlaEngine;
use App\Core\EntityWorkflowGuard;
use App\Core\EntityDefinitionValidator;
use App\Core\ManufacturingGateway;
use App\Core\DB;

/**
 * Responsibility: EntityStore facade for the ProductionPlan entity
 * used by admin CRUD and confined planning paths.
 * Layer: Plugins\ProductionPlans
 * Dependencies: App\Core EntityStore stack (registry, hooks, policy,
 * SLA, workflow guard, validator, ManufacturingGateway),
 * InjectionMoldingPlanAdmissionService.
 * Lifecycle: operational `status` (Draft/Planned/InProgress/Hold/
 * Completed/Cancelled) advances through the confined surface;
 * `workflow_state` advances only via workflow transitions — the
 * duality is documented in the architecture audit (A6).
 * Tables: production_plans (master owned by this module).
 */
class ProductionPlanService
{
    private static ?EntityStore $store = null;
    private static ?EntityHookRunner $hookRunner = null;
    private static ?EntityPolicyResolver $policyResolver = null;
    private static ?EntitySlaEngine $slaEngine = null;
    private static ?EntityWorkflowGuard $workflowGuard = null;
    private static ?EntityDefinitionValidator $validator = null;

    public static function setStore(object $store): void
    {
        self::$store = $store instanceof EntityStore ? $store : null;
    }

    public static function getStore(): EntityStore
    {
        if (self::$store === null) {
            self::ensureStore();
        }
        return self::$store;
    }

    private static function ensureStore(): void
    {
        if (self::$hookRunner === null) {
            self::$hookRunner = new EntityHookRunner();
        }
        if (self::$policyResolver === null) {
            self::$policyResolver = new EntityPolicyResolver();
        }
        if (self::$slaEngine === null) {
            self::$slaEngine = new EntitySlaEngine();
        }
        if (self::$workflowGuard === null) {
            self::$workflowGuard = new EntityWorkflowGuard();
        }
        if (self::$validator === null) {
            self::$validator = new EntityDefinitionValidator();
        }

        self::$store = new EntityStore(
            new EntityRegistry(),
            ManufacturingGateway::getInstance(),
            self::$hookRunner,
            self::$policyResolver,
            self::$slaEngine,
            self::$workflowGuard,
            self::$validator
        );
    }

    public static function reset(): void
    {
        self::$store = null;
        self::$hookRunner = null;
        self::$policyResolver = null;
        self::$slaEngine = null;
        self::$workflowGuard = null;
        self::$validator = null;
    }

    /**
     * Machine time-slot guard (Pass 7): a machine cannot carry two
     * non-terminal plans in the same sequence slot on the same date,
     * and known runtimes for that machine/date may not exceed 24h.
     * Sequence is the schema's time-order field; when runtimes are
     * unknown the day-overflow check is skipped (cannot prove overlap).
     * Returns a conflict reason code, or null when the slot is free.
     * System coverage drafts (placeholder sequence) bypass this guard
     * by using the direct controller insert path.
     *
     * @param array<string,mixed> $data
     */
    public static function machineSlotConflict(array $data, ?int $excludeId = null): ?string
    {
        $machineId = (int)($data['machine_id'] ?? 0);
        $planDate = trim((string)($data['plan_date'] ?? ''));
        if ($machineId <= 0 || preg_match('/^\d{4}-\d{2}-\d{2}$/', $planDate) !== 1) {
            return null;
        }
        $sequence = max(1, (int)($data['sequence_no'] ?? 1));
        $runtimeRaw = $data['runtime'] ?? null;
        $newRuntime = is_numeric($runtimeRaw) ? (float)$runtimeRaw : null;
        try {
            $rows = DB::fetchAll(
                "SELECT id, sequence_no, runtime FROM production_plans
                 WHERE machine_id = ? AND plan_date = ?
                   AND LOWER(COALESCE(status, '')) NOT IN ('completed', 'closed', 'cancelled', 'canceled')",
                [$machineId, $planDate]
            ) ?: [];
        } catch (\Throwable) {
            return null;
        }
        $totalRuntime = $newRuntime ?? 0.0;
        $runtimeKnown = $newRuntime !== null;
        foreach ($rows as $row) {
            if (!is_array($row) || ($excludeId !== null && (int)($row['id'] ?? 0) === $excludeId)) {
                continue;
            }
            if ((int)($row['sequence_no'] ?? 0) === $sequence) {
                return 'production_plan_machine_slot_conflict';
            }
            if (is_numeric($row['runtime'] ?? null)) {
                $totalRuntime += (float)$row['runtime'];
            } else {
                $runtimeKnown = false;
            }
        }
        if ($runtimeKnown && $totalRuntime > 24.0) {
            return 'production_plan_machine_day_overflow';
        }
        return null;
    }

    public static function create(array $data, EntityContext $context): int
    {
        if (self::hasRevisionAdmissionInput($data)) {
            $admitted = InjectionMoldingPlanAdmissionService::admit($data, $context);
            unset(
                $data['organization_id'],
                $data['mold_revision_id'],
                $data['mold_id'],
                $data['ipm_assumptions']
            );
            $data = array_merge($data, $admitted);
        }
        $slotConflict = self::machineSlotConflict($data);
        if ($slotConflict !== null) {
            throw new \RuntimeException($slotConflict);
        }
        return self::getStore()->create('ProductionPlan', $data, $context);
    }

    public static function update(int $id, array $data, EntityContext $context, ?array $original = null): bool
    {
        if ($original === null) {
            $original = self::find($id, $context);
        }
        if ($original !== null) {
            self::assertPinnedFieldsImmutable($data, $original);
        }
        $mergedForSlot = array_merge(is_array($original) ? $original : [], $data);
        $slotConflict = self::machineSlotConflict($mergedForSlot, $id);
        if ($slotConflict !== null) {
            throw new \RuntimeException($slotConflict);
        }
        return self::getStore()->update('ProductionPlan', $id, $data, $context, $original);
    }

    private static function hasColumn(string $column): bool
    {
        static $cache = [];
        if (!array_key_exists($column, $cache)) {
            $found = false;
            try {
                foreach (DB::fetchAll('SHOW COLUMNS FROM production_plans') ?: [] as $col) {
                    if ((string)($col['Field'] ?? '') === $column) {
                        $found = true;
                        break;
                    }
                }
            } catch (\Throwable) {
                $found = false;
            }
            $cache[$column] = $found;
        }
        return $cache[$column];
    }

    public static function transitionStatus(int $id, string $newStatus, EntityContext $context, string $reason = '', string $note = ''): bool
    {
        $row = self::find($id, $context);
        if (!$row) {
            throw new \RuntimeException('Production plan not found.');
        }

        $data = [
            'status' => $newStatus,
            'approval_status' => self::mapStatusToApprovalStatus($newStatus),
        ];

        if ($reason !== '' && self::hasColumn('status_reason')) {
            $data['status_reason'] = $reason;
        }
        if ($note !== '' && self::hasColumn('status_note')) {
            $data['status_note'] = $note;
        }

        return self::getStore()->update('ProductionPlan', $id, $data, $context, $row);
    }

    public static function delete(int $id, EntityContext $context): bool
    {
        return self::getStore()->delete('ProductionPlan', $id, $context);
    }

    public static function find(int $id, EntityContext $context): ?array
    {
        return self::getStore()->find('ProductionPlan', $id, $context);
    }

    public static function canEdit(array $row, EntityContext $context): bool
    {
        return self::getStore()->canEdit('ProductionPlan', $row, $context);
    }

    public static function canView(array $row, EntityContext $context): bool
    {
        return self::getStore()->canView('ProductionPlan', $row, $context);
    }

    public static function quickStatusUpdate(int $id, string $newStatus, EntityContext $context, string $reason = '', string $note = ''): bool
    {
        $row = self::find($id, $context);
        if (!$row) {
            throw new \RuntimeException('Production plan not found.');
        }

        $data = [
            'status' => $newStatus,
            'approval_status' => self::mapStatusToApprovalStatus($newStatus),
        ];

        if ($reason !== '' && self::hasColumn('status_reason')) {
            $data['status_reason'] = $reason;
        }
        if ($note !== '' && self::hasColumn('status_note')) {
            $data['status_note'] = $note;
        }

        return self::getStore()->update('ProductionPlan', $id, $data, $context, $row);
    }

    public static function actionToStatus(string $action): ?string
    {
        return match (strtolower($action)) {
            'submit' => 'Planned',
            'approve' => 'InProgress',
            'reject' => 'Reopened',
            'reopen' => 'Planned',
            'finalize' => 'Completed',
            'cancel' => 'Cancelled',
            default => null,
        };
    }

    private static function mapStatusToApprovalStatus(string $status): string
    {
        return match (strtolower($status)) {
            'draft' => 'Draft',
            'planned' => 'Pending',
            'submitted' => 'Pending',
            'approved' => 'Approved',
            'rejected' => 'Rejected',
            'reopened' => 'Reopened',
            'held' => 'Held',
            'finalized' => 'Finalized',
            'cancelled' => 'Cancelled',
            default => 'Pending',
        };
    }

    private static function hasRevisionAdmissionInput(array $data): bool
    {
        return array_key_exists('mold_revision_id', $data)
            || array_key_exists('mold_id', $data)
            || array_key_exists('organization_id', $data)
            || array_key_exists('ipm_assumptions', $data);
    }

    private static function assertPinnedFieldsImmutable(array $data, array $original): void
    {
        if (self::pinnedFieldViolation($original, $data) !== null) {
            throw new \RuntimeException('Pinned InjectionMolding identity and snapshots are immutable.');
        }
    }

    /**
     * Pure pinned-field validation (OH-MFG-RECORD-AUTH-01): returns the first
     * pinned field whose submitted value differs from the persisted original,
     * or null when the plan is unpinned or every pinned value is unchanged.
     * Product identity compares as an integer and planned quantity compares
     * as a normalized decimal, so equivalent representations (persisted
     * DECIMAL string vs sanitized float) never falsely reject a legitimate
     * unchanged edit. No persistence is invoked; canonical handlers that do
     * not route through EntityStore reuse this same guard.
     *
     * @param array<string,mixed> $original
     * @param array<string,mixed> $submitted
     */
    public static function pinnedFieldViolation(array $original, array $submitted): ?string
    {
        if ((int)($original['mold_revision_id'] ?? 0) <= 0) {
            return null;
        }
        foreach ([
            'product_id',
            'planned_qty',
            'organization_id',
            'mold_revision_id',
            'mold_id',
            'mold_revision_no',
            'ipm_revision_released_at',
            'ipm_revision_released_by_user_id',
            'ipm_contract_version',
            'ipm_engineering_snapshot',
            'ipm_assumptions_snapshot',
            'ipm_calculation_snapshot',
        ] as $field) {
            if (!array_key_exists($field, $submitted)) {
                continue;
            }
            $equal = match ($field) {
                'planned_qty' => self::decimalValuesEqual($submitted[$field], $original[$field] ?? ''),
                'product_id', 'organization_id', 'mold_revision_id', 'mold_id',
                'ipm_revision_released_by_user_id' => self::identityValuesEqual($submitted[$field], $original[$field] ?? ''),
                default => (string)$submitted[$field] === (string)($original[$field] ?? ''),
            };
            if (!$equal) {
                return $field;
            }
        }

        return null;
    }

    private static function identityValuesEqual(mixed $submitted, mixed $original): bool
    {
        if ((is_int($submitted) || is_string($submitted)) && (is_int($original) || is_string($original))) {
            $submittedNormalized = self::normalizeIdentityText(trim((string)$submitted));
            $originalNormalized = self::normalizeIdentityText(trim((string)$original));
            if ($submittedNormalized !== null && $originalNormalized !== null) {
                // String-normalized comparison: no integer cast, so distinct
                // identities beyond PHP_INT_MAX can never saturate-equal.
                return $submittedNormalized === $originalNormalized;
            }
        }

        return (string)$submitted === (string)$original;
    }

    private static function normalizeIdentityText(string $text): ?string
    {
        if (preg_match('/^(-?)([0-9]+)$/', $text, $matches) !== 1) {
            return null;
        }
        $digits = ltrim($matches[2], '0');
        $digits = $digits === '' ? '0' : $digits;

        return ($matches[1] === '-' && $digits !== '0' ? '-' : '') . $digits;
    }

    private static function decimalValuesEqual(mixed $submitted, mixed $original): bool
    {
        $submittedNormalized = self::normalizeDecimal($submitted);
        $originalNormalized = self::normalizeDecimal($original);
        if ($submittedNormalized !== null && $originalNormalized !== null) {
            return $submittedNormalized === $originalNormalized;
        }

        return (string)$submitted === (string)$original;
    }

    private static function normalizeDecimal(mixed $value): ?string
    {
        if (is_int($value)) {
            return (string)$value;
        }
        if (is_float($value)) {
            if (!is_finite($value)) {
                return null;
            }
            // planned_qty is DECIMAL(14,2): formatting at the column scale
            // keeps legitimate large values exact (a wider format exposes
            // binary-float residue such as 999999999999.9899902344).
            $text = sprintf('%.2F', $value);

            return self::normalizeDecimalText($text);
        }
        if (is_string($value)) {
            return self::normalizeDecimalText(trim($value));
        }

        return null;
    }

    private static function normalizeDecimalText(string $text): ?string
    {
        if (preg_match('/^([+-]?)([0-9]+)(?:\.([0-9]+))?$/', $text, $matches) !== 1) {
            return null;
        }
        $whole = ltrim($matches[2], '0');
        $whole = $whole === '' ? '0' : $whole;
        $fraction = isset($matches[3]) ? rtrim($matches[3], '0') : '';
        $sign = ($matches[1] === '-' && ($whole !== '0' || $fraction !== '')) ? '-' : '';

        return $sign . $whole . ($fraction === '' ? '' : '.' . $fraction);
    }
}
