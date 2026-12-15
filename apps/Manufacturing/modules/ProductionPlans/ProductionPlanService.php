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
        return self::getStore()->update('ProductionPlan', $id, $data, $context, $original);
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

        if ($reason !== '') {
            $data['status_reason'] = $reason;
        }
        if ($note !== '') {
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

        if ($reason !== '') {
            $data['status_reason'] = $reason;
        }
        if ($note !== '') {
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
