<?php

declare(strict_types=1);

namespace Plugins\QCEntries\Services;

use Apps\Platform\Services\OrganizationMembershipContext;
use App\Core\DB;

require_once APP_ROOT . '/apps/Platform/Services/OrganizationMembershipContext.php';
require_once APP_ROOT . '/apps/Catalog/Services/ProductOrganizationScope.php';

/**
 * IPM-040's bounded QC read/admission seam.
 *
 * QC remains the inspection and quality-decision owner. This service only
 * admits an exact persisted execution reference and projects evidence through
 * the immutable ProductionEntry -> ProductionPlan snapshot chain.
 */
final class QcTraceabilityService
{
    private const MAX_LIMIT = 200;

    /**
     * Parse an optional identifier without lossy coercion.
     *
     * Null/empty mean "absent" (0); positive ints and canonical decimal
     * strings are accepted, while floats, signed/zero-padded strings, and
     * out-of-range values throw so callers fail closed instead of silently
     * treating a malformed reference as no reference.
     *
     * @throws \InvalidArgumentException When a present value is not a positive integer identifier.
     */
    public static function optionalPositiveId(mixed $value): int
    {
        if ($value === null || $value === '') {
            return 0;
        }
        if (is_int($value) && $value > 0) {
            return $value;
        }
        if (!is_string($value) || preg_match('/^[1-9][0-9]*$/', $value) !== 1) {
            throw new \InvalidArgumentException('QC traceability identifiers must be positive integers.');
        }
        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            throw new \InvalidArgumentException('QC traceability identifier is out of range.');
        }
        return (int)$id;
    }

    /**
     * Admission for an UNLINKED defect report against a product (the
     * confined Work Entry surface). Exact-linked inspection recording
     * remains the authoritative path when a production entry is known;
     * this seam only decides whether the named product may be reported
     * against at all. Owned products require an identity-matching
     * membership; legacy (NULL-organization) products require assignment
     * part-scope admission. The caller loads the product row
     * (id, organization_id, is_active); this method performs no reads.
     *
     * @param array<string,mixed>|null $product
     * @param array<string,mixed>|null $operatorScope
     * @return array{allowed:bool,reason:string,organization_id:int}
     */
    public static function authorizeDefectReportProduct(
        ?array $product,
        ?array $user = null,
        ?array $operatorScope = null,
        ?callable $organizationScopeResolver = null
    ): array {
        if ($product === null) {
            return ['allowed' => false, 'reason' => 'record_missing', 'organization_id' => 0];
        }
        $productId = (int)($product['id'] ?? 0);
        if ($productId <= 0) {
            return ['allowed' => false, 'reason' => 'record_identity_missing', 'organization_id' => 0];
        }
        if ((int)($product['is_active'] ?? 0) !== 1) {
            return ['allowed' => false, 'reason' => 'record_missing', 'organization_id' => 0];
        }
        if ($operatorScope !== null) {
            if (($operatorScope['denied'] ?? false) || !($operatorScope['can_mutate'] ?? false)) {
                return ['allowed' => false, 'reason' => 'assignment_scope_denied', 'organization_id' => 0];
            }
            $partIds = array_map('intval', (array)($operatorScope['part_ids'] ?? []));
            if ($partIds !== [] && !in_array($productId, $partIds, true)) {
                return ['allowed' => false, 'reason' => 'assignment_scope_denied', 'organization_id' => 0];
            }
        }

        $organizationId = (int)($product['organization_id'] ?? 0);
        if ($organizationId <= 0) {
            return ['allowed' => true, 'reason' => '', 'organization_id' => 0];
        }
        $resolveOrganization = $organizationScopeResolver
            ?? static fn (int $requestedOrganizationId, array $actor): array => \Apps\Catalog\Services\ProductOrganizationScope::resolve(
                $requestedOrganizationId,
                static fn (): array => $actor
            );
        $scope = $resolveOrganization($organizationId, is_array($user) ? $user : []);
        $membership = $scope['context'] ?? null;
        if (($scope['allowed'] ?? false) !== true
            || !$membership instanceof OrganizationMembershipContext
            || $membership->organizationId() !== $organizationId) {
            return ['allowed' => false, 'reason' => 'organization_scope_denied', 'organization_id' => 0];
        }
        return ['allowed' => true, 'reason' => '', 'organization_id' => $organizationId];
    }

    /**
     * @return array<string,mixed>
     */
    public static function admitProductionEntry(
        OrganizationMembershipContext $context,
        int $productionEntryId,
        int $productId,
        int $productionPlanId = 0,
        bool $lock = false
    ): array {
        if ($productionEntryId <= 0 || $productId <= 0) {
            throw new \InvalidArgumentException('An exact ProductionEntry and Product identity are required.');
        }

        $row = DB::fetchOne(
            'SELECT pe.id, pe.production_plan_id, pe.organization_id, pe.product_id,
                    pe.ipm_mold_id, pe.ipm_mold_revision_id, pe.ipm_mold_revision_no,
                    pe.ipm_contract_version, pe.ipm_engineering_snapshot,
                    pe.ipm_assumptions_snapshot, pe.ipm_calculation_snapshot,
                    pp.organization_id AS plan_organization_id,
                    pp.product_id AS plan_product_id,
                    pp.machine_id AS plan_machine_id,
                    pp.mold_id AS plan_mold_id,
                    pp.mold_revision_id AS plan_mold_revision_id,
                    pp.mold_revision_no AS plan_mold_revision_no,
                    pp.ipm_contract_version AS plan_contract_version,
                    pp.ipm_engineering_snapshot AS plan_engineering_snapshot,
                    pp.ipm_assumptions_snapshot AS plan_assumptions_snapshot,
                    pp.ipm_calculation_snapshot AS plan_calculation_snapshot
             FROM production_entries pe
             INNER JOIN production_plans pp ON pp.id = pe.production_plan_id
             WHERE pe.id = ?
               AND pe.organization_id = ?
               AND pp.organization_id = pe.organization_id
             LIMIT 1' . ($lock ? ' FOR UPDATE' : ''),
            [$productionEntryId, $context->organizationId()]
        );

        if (!is_array($row)) {
            throw new \RuntimeException('The ProductionEntry is not admitted in the authenticated organization.');
        }
        if ((int)$row['product_id'] !== $productId || (int)$row['plan_product_id'] !== $productId) {
            throw new \RuntimeException('QC Product does not match the exact ProductionEntry chain.');
        }
        if ($productionPlanId > 0 && (int)$row['production_plan_id'] !== $productionPlanId) {
            throw new \RuntimeException('QC production-plan reference does not match the exact ProductionEntry.');
        }

        self::assertSnapshotChain($row);

        return [
            'production_entry_id' => $productionEntryId,
            'production_plan_id' => (int)$row['production_plan_id'],
            'organization_id' => (int)$row['organization_id'],
            'product_id' => $productId,
            'plan_machine_id' => (int)$row['plan_machine_id'],
            'ipm_mold_id' => (int)$row['ipm_mold_id'],
            'ipm_mold_revision_id' => (int)$row['ipm_mold_revision_id'],
            'ipm_mold_revision_no' => (int)$row['ipm_mold_revision_no'],
            'ipm_contract_version' => (string)$row['ipm_contract_version'],
        ];
    }

    /**
     * Pure exact-inspection quantity validation from RAW submitted values
     * (OH-MFG-QC-EXACT-RECORDING-01 correction). Validation happens before
     * any lossy float conversion: only canonical decimal strings within
     * DECIMAL(14,2) representable range are accepted (malformed strings,
     * arrays, non-finite and overflowing values fail closed instead of
     * coercing to a valid-looking number). Omitted pass/fail keep their
     * established unclassified-zero semantics; a pass+fail sum below checked
     * (not-yet-classified remainder) remains legitimate and is never
     * fabricated into a pass result by this validator.
     *
     * @return array{0:string,1:string,2:string} canonical DECIMAL(14,2) texts
     */
    public static function validateExactQuantities(mixed $checked, mixed $pass, mixed $fail): array
    {
        $checkedText = self::exactDecimalText($checked, true);
        $passText = self::exactDecimalText($pass, false);
        $failText = self::exactDecimalText($fail, false);
        if (self::exactCents($checkedText) <= 0) {
            throw new \InvalidArgumentException('Exact inspection checked quantity must be positive.');
        }
        if (self::exactCents($passText) + self::exactCents($failText) > self::exactCents($checkedText)) {
            throw new \InvalidArgumentException('Passed and failed quantities cannot exceed the checked quantity.');
        }

        return [$checkedText, $passText, $failText];
    }

    /**
     * Authoritative interpretation of QC approval evidence, mirrored by
     * the entries() SQL derivation. Explicit governance state takes
     * precedence: only approved/finalized workflow states (or an Approved
     * approval_status when workflow state is genuinely absent) yield
     * 'approved'. Any other explicit governance signal — reopened,
     * rejected, cancelled, submitted, draft, or an unrecognized value —
     * blocks stale legacy signals. The legacy entity status fallback
     * applies only when both governance signals are genuinely absent.
     *
     * @return 'approved'|'not_final'
     */
    public static function qualityStateFor(mixed $workflowState, mixed $approvalStatus, mixed $status): string
    {
        $workflow = is_scalar($workflowState)
            ? strtolower(trim((string)$workflowState))
            : ($workflowState === null ? '' : '?');
        if ($workflow === 'approved' || $workflow === 'finalized') {
            return 'approved';
        }
        if ($workflow !== '') {
            return 'not_final';
        }

        $approval = is_scalar($approvalStatus)
            ? trim((string)$approvalStatus)
            : ($approvalStatus === null ? '' : '?');
        if (strcasecmp($approval, 'Approved') === 0) {
            return 'approved';
        }
        if ($approval !== '') {
            return 'not_final';
        }

        $legacy = is_scalar($status) ? trim((string)$status) : '';

        return strcasecmp($legacy, 'Approved') === 0 ? 'approved' : 'not_final';
    }

    /**
     * Canonicalize a raw quantity to DECIMAL(14,2) text without float drift.
     *
     * Accepted inputs are bounded ints, finite floats formatted to cents,
     * or canonical decimal strings with at most two fraction digits. Missing
     * optional values are the established unclassified zero (`0.00`); all
     * malformed, negative, non-finite, or >12-digit whole parts fail closed.
     */
    private static function exactDecimalText(mixed $value, bool $required): string
    {
        if ($value === null || $value === '') {
            if ($required) {
                throw new \InvalidArgumentException('Exact inspection quantities must be explicit decimal values.');
            }

            return '0.00';
        }
        if (is_int($value)) {
            if ($value < 0 || $value > 999999999999) {
                throw new \InvalidArgumentException('Exact inspection quantity is outside the representable DECIMAL(14,2) range.');
            }

            return $value . '.00';
        }
        if (is_float($value)) {
            if (!is_finite($value) || $value < 0) {
                throw new \InvalidArgumentException('Exact inspection quantities must be finite and non-negative.');
            }
            $text = sprintf('%.2F', $value);
            if (preg_match('/^\d+$/', $text) !== 1 && preg_match('/^(\d+)\.(\d{2})$/', $text, $m) !== 1) {
                throw new \InvalidArgumentException('Exact inspection quantity is malformed.');
            }
            $whole = explode('.', $text)[0];
            if (strlen(ltrim($whole, '0') ?: '0') > 12) {
                throw new \InvalidArgumentException('Exact inspection quantity is outside the representable DECIMAL(14,2) range.');
            }

            return $text;
        }
        if (is_string($value)) {
            $text = trim($value);
            if (preg_match('/^(0|[1-9][0-9]*)(?:\.([0-9]{1,2}))?$/', $text, $matches) !== 1) {
                throw new \InvalidArgumentException('Exact inspection quantity is malformed.');
            }
            if (strlen($matches[1]) > 12) {
                throw new \InvalidArgumentException('Exact inspection quantity is outside the representable DECIMAL(14,2) range.');
            }

            return $matches[1] . '.' . str_pad($matches[2] ?? '', 2, '0');
        }

        throw new \InvalidArgumentException('Exact inspection quantity is malformed.');
    }

    /**
     * Convert canonical DECIMAL(14,2) text to integer cents for exact comparisons.
     *
     * Callers must pass canonical text from exactDecimalText(); this helper
     * deliberately avoids float arithmetic for pass/fail <= checked checks.
     */
    private static function exactCents(string $canonicalText): int
    {
        [$whole, $fraction] = array_pad(explode('.', $canonicalText, 2), 2, '0');

        return ((int)$whole * 100) + (int)$fraction;
    }

    /**
     * Pure QC form-context resolution (OH-MFG-QC-EXACT-RECORDING-01),
     * mirroring the ProductionEntries pattern: explicit navigation to a
     * different exact entry drops previous-attempt state; malformed explicit
     * references are flagged and retained raw so submission fails closed
     * through strict sanitization instead of downgrading to generic creation;
     * same-entry retries preserve rejected input; organization switches drop
     * organization-bound state only.
     *
     * @param array<string,mixed> $sessionOld
     * @param array<string,mixed> $query
     * @return array{old:array<string,mixed>,explicit_entry_invalid:bool,explicit_organization_invalid:bool}
     */
    public static function resolveFormContext(array $sessionOld, array $query): array
    {
        $old = $sessionOld;
        $explicitEntryInvalid = false;
        $explicitOrganizationInvalid = false;

        if (array_key_exists('production_entry_id', $query)) {
            $rawEntryId = $query['production_entry_id'];
            if ($rawEntryId === 0 || $rawEntryId === '0' || $rawEntryId === '') {
                $explicitEntryId = 0;
            } else {
                try {
                    $explicitEntryId = self::optionalPositiveId($rawEntryId);
                } catch (\Throwable) {
                    $explicitEntryId = -1;
                }
            }
            $sessionEntryId = (int)($old['production_entry_id'] ?? 0);
            if ($explicitEntryId < 0) {
                $explicitEntryInvalid = true;
                $old = ['production_entry_id' => $rawEntryId];
            } elseif ($explicitEntryId > 0 && $sessionEntryId !== $explicitEntryId) {
                $old = [];
            } elseif ($explicitEntryId === 0 && $sessionEntryId > 0) {
                unset($old['production_entry_id'], $old['organization_id'], $old['production_plan_id']);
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
            if ($explicitOrganizationId < 0) {
                $explicitOrganizationInvalid = true;
                unset($old['organization_id']);
            } elseif ($explicitOrganizationId > 0 && $sessionOrganizationId > 0 && $sessionOrganizationId !== $explicitOrganizationId) {
                unset($old['organization_id']);
            }
        }

        return [
            'old' => $old,
            'explicit_entry_invalid' => $explicitEntryInvalid,
            'explicit_organization_invalid' => $explicitOrganizationInvalid,
        ];
    }

    /**
     * Existing linked rows must remain linked to the same immutable execution.
     */
    public static function assertImmutableLink(
        array $existing,
        int $submittedProductionEntryId,
        int $submittedProductionPlanId
    ): void {
        $existingEntryId = (int)($existing['production_entry_id'] ?? 0);
        if ($existingEntryId <= 0) {
            if ($submittedProductionEntryId > 0) {
                throw new \RuntimeException('Legacy QC entries cannot receive retroactive IPM attribution.');
            }
            return;
        }
        if ($submittedProductionEntryId > 0 && $submittedProductionEntryId !== $existingEntryId) {
            throw new \RuntimeException('The QC ProductionEntry reference is immutable.');
        }
        $existingPlanId = (int)($existing['production_plan_id'] ?? 0);
        if ($submittedProductionPlanId > 0 && $submittedProductionPlanId !== $existingPlanId) {
            throw new \RuntimeException('The QC production-plan reference is immutable.');
        }
    }

    /**
     * The one authoritative quality-state SQL expression (aliases q).
     * Explicit governance state takes precedence: approved/finalized
     * workflow states are approved; any other explicit workflow signal
     * blocks; then approval_status Approved approves and any other
     * explicit approval signal blocks; legacy entity status Approved is
     * only a fallback when both governance signals are absent. Mirrored
     * by qualityStateFor() for non-SQL consumers.
     */
    public static function qualityStateCaseSql(): string
    {
        return 'CASE
                        WHEN LOWER(COALESCE(q.workflow_state, \'\')) IN (\'approved\', \'finalized\') THEN \'approved\'
                        WHEN COALESCE(q.workflow_state, \'\') != \'\' THEN \'not_final\'
                        WHEN q.approval_status = \'Approved\' THEN \'approved\'
                        WHEN COALESCE(q.approval_status, \'\') != \'\' THEN \'not_final\'
                        WHEN q.status = \'Approved\' THEN \'approved\'
                        ELSE \'not_final\'
                    END';
    }

    /**
     * The one historical-attribution SQL expression (aliases pe/pp):
     * attributed only when the immutable entry/plan snapshot chain is
     * complete and in parity, otherwise incomplete_snapshot_chain.
     */
    public static function attributionCaseSql(): string
    {
        return 'CASE
                        WHEN pe.ipm_mold_id IS NOT NULL
                         AND pe.ipm_mold_revision_id IS NOT NULL
                         AND pe.ipm_mold_revision_no IS NOT NULL
                         AND pe.ipm_contract_version = pp.ipm_contract_version
                         AND pe.ipm_engineering_snapshot = pp.ipm_engineering_snapshot
                         AND pe.ipm_assumptions_snapshot = pp.ipm_assumptions_snapshot
                         AND pe.ipm_calculation_snapshot = pp.ipm_calculation_snapshot
                        THEN \'attributed\'
                        ELSE \'incomplete_snapshot_chain\'
                    END';
    }

    /**
     * Organization-scoped, exact-link read model. No inferred joins by
     * Product/date/quantity are permitted.
     *
     * @param array{production_entry_id?:int,status?:string,from_date?:string,to_date?:string,limit?:int} $filters
     * @return array<int,array<string,mixed>>
     */
    public static function entries(OrganizationMembershipContext $context, array $filters = []): array
    {
        $conditions = [
            'q.production_entry_id IS NOT NULL',
            'pe.id = q.production_entry_id',
            'pe.organization_id = ?',
            'pp.organization_id = pe.organization_id',
            'q.product_id = pe.product_id',
            'pp.product_id = pe.product_id',
            'q.production_plan_id = pe.production_plan_id',
        ];
        $params = [$context->organizationId()];

        $entryId = (int)($filters['production_entry_id'] ?? 0);
        if ($entryId > 0) {
            $conditions[] = 'q.production_entry_id = ?';
            $params[] = $entryId;
        }
        $status = trim((string)($filters['status'] ?? ''));
        if ($status !== '') {
            $conditions[] = 'q.status = ?';
            $params[] = $status;
        }
        $from = trim((string)($filters['from_date'] ?? ''));
        if ($from !== '') {
            $conditions[] = 'pe.production_date >= ?';
            $params[] = $from;
        }
        $to = trim((string)($filters['to_date'] ?? ''));
        if ($to !== '') {
            $conditions[] = 'pe.production_date <= ?';
            $params[] = $to;
        }

        $limit = min(self::MAX_LIMIT, max(1, (int)($filters['limit'] ?? self::MAX_LIMIT)));
        return DB::fetchAll(
            'SELECT q.id AS qc_entry_id, q.production_entry_id, q.production_plan_id,
                    q.product_id, q.qc_type, q.checked_qty, q.pass_qty, q.fail_qty,
                    q.status AS qc_status, q.approval_status, q.workflow_state, q.locked_at, q.created_at, q.updated_at,
                    pe.production_date, pe.status AS production_status,
                    pe.produced_qty, pe.rejected_qty, pe.good_qty,
                    pp.mold_id, pp.mold_revision_id, pp.mold_revision_no,
                    pp.ipm_contract_version, ' . self::qualityStateCaseSql() . ' AS quality_state,
                    ' . self::attributionCaseSql() . ' AS historical_ipm_state,
                    CASE WHEN pe.produced_qty IS NULL OR pe.good_qty IS NULL OR pe.rejected_qty IS NULL
                         THEN 1 ELSE 0 END AS production_quantity_incomplete
             FROM qc_entries q
             INNER JOIN production_entries pe ON pe.id = q.production_entry_id
             INNER JOIN production_plans pp ON pp.id = pe.production_plan_id
             WHERE ' . implode(' AND ', $conditions) . '
             ORDER BY pe.production_date DESC, q.id DESC
             LIMIT ' . $limit,
            $params
        ) ?: [];
    }

    /**
     * @param array<string,mixed> $row
     */
    private static function assertSnapshotChain(array $row): void
    {
        $required = [
            'ipm_mold_id', 'ipm_mold_revision_id', 'ipm_mold_revision_no',
            'ipm_contract_version', 'ipm_engineering_snapshot',
            'ipm_assumptions_snapshot', 'ipm_calculation_snapshot',
            'plan_mold_id', 'plan_mold_revision_id', 'plan_mold_revision_no',
            'plan_contract_version', 'plan_engineering_snapshot',
            'plan_assumptions_snapshot', 'plan_calculation_snapshot',
        ];
        foreach ($required as $field) {
            if ($row[$field] === null || trim((string)$row[$field]) === '' || (is_numeric($row[$field]) && (int)$row[$field] <= 0)) {
                throw new \RuntimeException('The ProductionEntry IPM snapshot chain is incomplete.');
            }
        }

        foreach ([
            ['ipm_mold_id', 'plan_mold_id'],
            ['ipm_mold_revision_id', 'plan_mold_revision_id'],
            ['ipm_mold_revision_no', 'plan_mold_revision_no'],
            ['ipm_contract_version', 'plan_contract_version'],
            ['ipm_engineering_snapshot', 'plan_engineering_snapshot'],
            ['ipm_assumptions_snapshot', 'plan_assumptions_snapshot'],
            ['ipm_calculation_snapshot', 'plan_calculation_snapshot'],
        ] as [$entryField, $planField]) {
            if ((string)$row[$entryField] !== (string)$row[$planField]) {
                throw new \RuntimeException('The ProductionEntry and ProductionPlan IPM snapshots do not match.');
            }
        }
        foreach (['ipm_engineering_snapshot', 'ipm_assumptions_snapshot', 'ipm_calculation_snapshot'] as $field) {
            if (!is_array(json_decode((string)$row[$field], true))) {
                throw new \RuntimeException('The IPM snapshot chain contains invalid JSON.');
            }
        }
    }
}
