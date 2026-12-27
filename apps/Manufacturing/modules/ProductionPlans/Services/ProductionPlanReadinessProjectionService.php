<?php

declare(strict_types=1);

namespace Plugins\ProductionPlans\Services;

use Apps\Platform\Services\OrganizationMembershipContext;
use App\Core\DB;
use App\Core\EntityContext;
use Plugins\InjectionMolding\Services\MoldMachineCompatibilityEvidenceService;
use Plugins\InjectionMolding\Services\MoldMaterialContextService;
use Plugins\InjectionMolding\Services\MoldProductionRequirementCalculator;
use Plugins\InjectionMolding\Services\MoldRevisionReadService;
use Plugins\Machines\Services\MachineAvailabilityReadService;
use Plugins\Machines\Services\MachineEvidenceReadService;
use Plugins\PartMachineMap\Services\PartMachineEligibilityReadService;
use Plugins\ProductionEntries\Services\ProductionEntryMonitoringService;
use Plugins\ProductionEntries\Services\ProductionEntryPlanReportingService;

$readinessRoot = defined('APP_ROOT') ? constant('APP_ROOT') : dirname(__DIR__, 5);
require_once $readinessRoot . '/apps/Platform/Services/OrganizationMembershipContext.php';
require_once $readinessRoot . '/apps/Manufacturing/modules/InjectionMolding/Services/MoldRevisionReadService.php';
require_once $readinessRoot . '/apps/Manufacturing/modules/ProductionEntries/Services/ProductionEntryMonitoringService.php';
require_once $readinessRoot . '/apps/Manufacturing/modules/ProductionEntries/Services/ProductionEntryPlanReportingService.php';
require_once $readinessRoot . '/apps/Manufacturing/modules/Machines/Services/MachineEvidenceReadService.php';
require_once $readinessRoot . '/apps/Manufacturing/modules/Machines/Services/MachineAvailabilityReadService.php';
require_once $readinessRoot . '/apps/Manufacturing/modules/PartMachineMap/Services/PartMachineEligibilityReadService.php';
require_once $readinessRoot . '/apps/Manufacturing/modules/InjectionMolding/Services/MoldMachineCompatibilityEvidenceService.php';
require_once $readinessRoot . '/apps/Manufacturing/modules/InjectionMolding/Services/MoldMaterialContextService.php';
require_once $readinessRoot . '/apps/Manufacturing/modules/InjectionMolding/Services/MoldProductionRequirementCalculator.php';

/**
 * ProductionPlans-owned, read-only readiness projection.
 *
 * This is an observational packet, not a readiness engine. It composes the
 * organization-scoped ProductionEntries monitoring seam and the
 * InjectionMolding historical read seam. It never persists state, allocates a
 * resource, or grants release authority.
 */
final class ProductionPlanReadinessProjectionService
{
    public const SNAPSHOT_CONTRACT = 'ipm-036-v1';

    /**
     * Read one exact, organization-admitted plan and compose its packet.
     *
     * The plan is selected by persisted organization identity; callers cannot
     * provide an organization override independently of the plan.
     *
     * @return array<string,mixed>
     */
    public static function build(
        int $planId,
        ?OrganizationMembershipContext $context,
        ?EntityContext $entityContext = null
    ): array {
        if ($planId <= 0 || !$context instanceof OrganizationMembershipContext
            || $context->userId() <= 0 || $context->organizationId() <= 0
            || trim($context->evidenceFingerprint()) === '') {
            return self::unavailable('organization_context_unavailable');
        }

        try {
            $plan = DB::fetchOne(
                'SELECT pp.*, p.parts_name, p.parts_number,
                        m.mold_code, m.mold_name
                 FROM production_plans pp
                 INNER JOIN products p
                    ON p.id=pp.product_id
                   AND p.organization_id=pp.organization_id
                 LEFT JOIN part_molds m
                    ON m.id=pp.mold_id
                   AND m.organization_id=pp.organization_id
                   AND m.product_id=pp.product_id
                 WHERE pp.id=? AND pp.organization_id=? AND p.organization_id=?
                 LIMIT 1',
                [$planId, $context->organizationId(), $context->organizationId()]
            );
        } catch (\Throwable) {
            return self::unavailable('plan_read_unavailable');
        }

        if (!is_array($plan)) {
            return self::unavailable('plan_not_available');
        }

        // The existing detail route is the record-level admission boundary.
        // This projection adds the persisted organization and Product parity
        // predicates above; no new permission is invented here.
        if ($entityContext !== null && ($entityContext->userId ?? 0) <= 0) {
            return self::unavailable('record_authorization_unavailable');
        }

        $entries = [];
        try {
            $entries = ProductionEntryMonitoringService::entriesForPlan($context, $planId);
        } catch (\Throwable) {
            return self::unavailable('execution_evidence_unavailable');
        }

        $engineeringSnapshot = self::decodeObject($plan['ipm_engineering_snapshot'] ?? null);
        $assumptionSnapshot = self::decodeObject($plan['ipm_assumptions_snapshot'] ?? null);
        $calculationSnapshot = self::decodeObject($plan['ipm_calculation_snapshot'] ?? null);

        $liveIdentity = [
            'revision' => null,
            'mold' => null,
        ];
        $revisionId = self::positiveId($plan['mold_revision_id'] ?? null);
        $moldId = self::positiveId($plan['mold_id'] ?? null);
        if ($revisionId !== null && $moldId !== null) {
            try {
                $liveIdentity['revision'] = MoldRevisionReadService::findByRevisionId(
                    $revisionId,
                    $moldId,
                    $context
                );
                $liveIdentity['mold'] = MoldRevisionReadService::findMold($moldId, $context);
            } catch (\Throwable) {
                // Historical snapshot evidence remains reportable; live
                // verification is explicitly marked unavailable below.
            }
        }

        // Compatibility and changeover evidence are admitted only for the
        // exact Product-mold-revision identity the plan pins.
        $machineEvidence = self::machineEvidence($plan, $context, $liveIdentity);

        $packet = self::buildProjection(
            $plan,
            $entries,
            $engineeringSnapshot,
            $assumptionSnapshot,
            $calculationSnapshot,
            $liveIdentity,
            $machineEvidence
        );
        $packet['resources']['material_live_estimate'] = self::liveMaterialEstimate($plan, $liveIdentity, $context);
        $packet['resources']['production_capacity_live'] = self::liveCapacityEstimate($plan, $liveIdentity, $assumptionSnapshot);

        // SBAIO-owned scheduled-staff evidence seam (Pass 3): descriptive
        // scheduled count for the plan date only. The staffing lane's
        // requirement/authorization semantics are unchanged; absence of
        // SBAIO evidence leaves the unavailable stub intact.
        try {
            require_once APP_ROOT . '/apps/SBAIO/Services/StaffingAvailabilityReadService.php';
            $scheduledStaffing = \SBAIO\Services\StaffingAvailabilityReadService::scheduledForDate((string)($plan['plan_date'] ?? ''));
            if (($scheduledStaffing['state'] ?? '') === 'recorded') {
                $packet['resources']['staffing']['scheduled_count'] = $scheduledStaffing['scheduled_count'] ?? null;
                $packet['resources']['staffing']['scheduled_date'] = $scheduledStaffing['scheduled_date'] ?? null;
                $packet['resources']['staffing']['scheduled_semantics'] = $scheduledStaffing['semantics'] ?? null;
            }
        } catch (\Throwable) {
            // Staffing lane remains in its unavailable stub state.
        }

        return $packet;
    }

    /**
     * Pure projection builder used by database-free contract coverage.
     *
     * @param array<string,mixed> $plan
     * @param array<int,array<string,mixed>> $entries
     * @param array<string,mixed>|null $engineeringSnapshot
     * @param array<string,mixed>|null $assumptionSnapshot
     * @param array<string,mixed>|null $calculationSnapshot
     * @param array<string,mixed> $liveIdentity
     * @param array<string,mixed> $machineEvidence
     * @return array<string,mixed>
     */
    public static function buildProjection(
        array $plan,
        array $entries,
        ?array $engineeringSnapshot,
        ?array $assumptionSnapshot,
        ?array $calculationSnapshot,
        array $liveIdentity = [],
        array $machineEvidence = []
    ): array {
        $organizationId = self::positiveId($plan['organization_id'] ?? null);
        $productId = self::positiveId($plan['product_id'] ?? null);
        $moldId = self::positiveId($plan['mold_id'] ?? null);
        $revisionId = self::positiveId($plan['mold_revision_id'] ?? null);
        $revisionNo = self::positiveId($plan['mold_revision_no'] ?? null);
        $planId = self::positiveId($plan['id'] ?? null);

        $target = self::quantityEvidence($plan['planned_qty'] ?? null, true);
        $engineering = self::engineeringEvidence(
            $plan,
            $engineeringSnapshot,
            $assumptionSnapshot,
            $calculationSnapshot,
            $liveIdentity
        );

        $posted = ProductionEntryPlanReportingService::summarizePosted($plan, $entries);
        $execution = self::executionEvidence($plan, $posted, $target);

        $material = self::materialEvidence($calculationSnapshot);
        $identityComplete = $planId !== null && $organizationId !== null
            && $productId !== null && $moldId !== null
            && $revisionId !== null && $revisionNo !== null;

        return [
            'state' => 'available',
            'plan' => [
                'id' => $planId,
                'plan_date' => (string)($plan['plan_date'] ?? ''),
                'status' => (string)($plan['status'] ?? ''),
                'organization_id' => $organizationId,
                'product_id' => $productId,
                'product_name' => (string)($plan['parts_name'] ?? ''),
                'product_number' => (string)($plan['parts_number'] ?? ''),
                'mold_id' => $moldId,
                'mold_code' => (string)($plan['mold_code'] ?? ''),
                'mold_name' => (string)($plan['mold_name'] ?? ''),
                'revision_id' => $revisionId,
                'revision_no' => $revisionNo,
                'identity_state' => $identityComplete ? 'complete' : 'incomplete',
                'target' => $target,
            ],
            'engineering' => $engineering,
            'execution' => $execution,
            'resources' => [
                'machine_compatibility' => self::machineCompatibilityEvidence($machineEvidence),
                'machine_availability' => self::machineAvailabilityEvidence($machineEvidence),
                'mold_changeover' => self::moldChangeoverEvidence($machineEvidence),
                'material_requirements' => $material,
                'production_capacity' => self::capacityEvidence($calculationSnapshot, $machineEvidence),
                'inventory' => [
                    'state' => 'unavailable',
                    'reason' => 'inventory_authority_not_available',
                ],
                'staffing' => [
                    'state' => 'unavailable',
                    'reason' => 'production_staffing_authority_not_available',
                ],
            ],
            'release' => [
                'state' => 'not_authorized',
                'reason' => 'production_release_authority_not_established',
            ],
        ];
    }

    /** @return array<string,mixed> */
    private static function engineeringEvidence(
        array $plan,
        ?array $engineering,
        ?array $assumptions,
        ?array $calculation,
        array $liveIdentity
    ): array {
        if (self::positiveId($plan['mold_revision_id'] ?? null) === null) {
            return [
                'state' => 'unavailable',
                'reason' => 'legacy_plan_has_no_pinned_revision',
                'snapshot_contract' => null,
                'snapshot_identity_state' => 'unavailable',
                'assumptions_state' => 'unavailable',
                'calculation_state' => 'unavailable',
                'live_identity_state' => 'unavailable',
            ];
        }

        $identity = is_array($engineering['identity'] ?? null)
            ? $engineering['identity']
            : null;
        $identityMatches = $identity !== null
            && self::sameId($identity['organization_id'] ?? null, $plan['organization_id'] ?? null)
            && self::sameId($identity['product_id'] ?? null, $plan['product_id'] ?? null)
            && self::sameId($identity['mold_id'] ?? null, $plan['mold_id'] ?? null)
            && self::sameId($identity['mold_revision_id'] ?? null, $plan['mold_revision_id'] ?? null)
            && self::sameId($identity['revision_no'] ?? null, $plan['mold_revision_no'] ?? null);

        $snapshotComplete = $engineering !== null
            && $assumptions !== null
            && $calculation !== null
            && trim((string)($plan['ipm_contract_version'] ?? '')) === self::SNAPSHOT_CONTRACT;
        $liveRevision = is_array($liveIdentity['revision'] ?? null) ? $liveIdentity['revision'] : null;
        $liveMold = is_array($liveIdentity['mold'] ?? null) ? $liveIdentity['mold'] : null;
        $liveMatches = $liveRevision !== null
            && self::sameId($liveRevision['organization_id'] ?? null, $plan['organization_id'] ?? null)
            && self::sameId($liveRevision['product_id'] ?? null, $plan['product_id'] ?? null)
            && self::sameId($liveRevision['mold_id'] ?? null, $plan['mold_id'] ?? null)
            && self::sameId($liveRevision['revision_id'] ?? null, $plan['mold_revision_id'] ?? null)
            && ($liveMold === null || self::sameId($liveMold['product_id'] ?? null, $plan['product_id'] ?? null));

        $state = !$snapshotComplete
            ? 'incomplete'
            : (!$identityMatches ? 'inconsistent' : 'complete');

        return [
            'state' => $state,
            'reason' => $state === 'complete'
                ? 'historical_pinned_snapshot'
                : ($state === 'inconsistent' ? 'snapshot_identity_mismatch' : 'snapshot_fields_incomplete'),
            'snapshot_contract' => (string)($plan['ipm_contract_version'] ?? ''),
            'snapshot_identity_state' => $identityMatches ? 'consistent' : 'inconsistent',
            'assumptions_state' => $assumptions !== null ? 'complete' : 'incomplete',
            'calculation_state' => $calculation !== null ? 'complete' : 'incomplete',
            'live_identity_state' => $liveMatches
                ? 'verified'
                : ($liveRevision === null ? 'unavailable' : 'inconsistent'),
        ];
    }

    /** @return array<string,mixed> */
    private static function executionEvidence(array $plan, array $posted, array $target): array
    {
        $good = $posted['good_qty'] ?? null;
        $remaining = null;
        $overrun = null;
        if ($good !== null && $target['state'] === 'complete') {
            $targetUnits = self::decimalUnits($target['value']);
            $goodUnits = self::decimalUnits($good);
            if ($targetUnits !== null && $goodUnits !== null) {
                $remaining = self::formatUnits(max(0, $targetUnits - $goodUnits));
                $overrun = self::formatUnits(max(0, $goodUnits - $targetUnits));
            }
        }

        return [
            'state' => $posted['state'] === 'incomplete_posted_quantities'
                ? 'incomplete'
                : ($posted['state'] === 'posted' ? 'posted' : 'unrecorded'),
            'posted_entry_count' => (int)($posted['entry_count'] ?? 0),
            'incomplete_entry_count' => (int)($posted['incomplete_count'] ?? 0),
            'posted_good_qty' => $good,
            'posted_rejected_qty' => $posted['rejected_qty'] ?? null,
            'remaining_target_qty' => $remaining,
            'overrun_qty' => $overrun,
            'semantics' => 'posted_only',
        ];
    }

    /** @return array<string,mixed> */
    /**
     * Test-only public accessor for materialEvidence.
     * @param array<string,mixed>|null $calculation
     * @param array<string,mixed>|null $materialContext
     * @return array<string,mixed>
     */
    private static function materialEvidence(?array $calculation): array
    {
        if ($calculation === null) {
            return [
                'state' => 'unavailable',
                'reason' => 'historical_calculation_snapshot_unavailable',
            ];
        }
        $material = $calculation['material_requirement'] ?? null;
        if (!is_array($material)) {
            return [
                'state' => 'incomplete',
                'reason' => 'historical_material_requirement_not_recorded',
            ];
        }
        if ((string)($material['status'] ?? '') === 'calculated') {
            return [
                'state' => 'historical_evidence',
                'reason' => (string)($material['reason'] ?? 'revision_pinned_material_estimate'),
                'semantics' => 'material_estimate_only',
                'estimate' => [
                    'gross_material' => $material['gross_material'] ?? null,
                    'net_material' => $material['net_material'] ?? null,
                    'virgin_material' => $material['virgin_material'] ?? null,
                    'regrind_material' => $material['regrind_material'] ?? null,
                    'unit' => $material['unit'] ?? null,
                    'mode' => $material['mode'] ?? null,
                    'target_good_parts' => $material['target_good_parts'] ?? null,
                ],
            ];
        }

        return [
            'state' => (string)($material['status'] ?? '') === 'unresolved'
                ? 'unresolved'
                : 'historical_evidence',
            'reason' => (string)($material['reason'] ?? 'historical_requirement_only'),
        ];
    }

    /** @return array{state:string,value:?string,reason:string} */
    private static function quantityEvidence(mixed $value, bool $positiveRequired): array
    {
        if ($value === null || $value === '') {
            return ['state' => 'unavailable', 'value' => null, 'reason' => 'quantity_not_recorded'];
        }
        $text = is_string($value) ? trim($value) : (is_int($value) || is_float($value) ? (string)$value : '');
        if (preg_match('/^(?:0|[1-9][0-9]*)(?:\.[0-9]{1,4})?$/', $text) !== 1) {
            return ['state' => 'invalid', 'value' => null, 'reason' => 'quantity_invalid'];
        }
        $units = self::decimalUnits($text);
        if ($units === null || ($positiveRequired && $units <= 0)) {
            return [
                'state' => $units === 0 ? 'zero' : 'invalid',
                'value' => $text,
                'reason' => $units === 0 ? 'zero_target_not_executable' : 'quantity_invalid',
            ];
        }
        return ['state' => 'complete', 'value' => $text, 'reason' => 'quantity_recorded'];
    }

    private static function decodeObject(mixed $value): ?array
    {
        if (!is_string($value) || trim($value) === '') {
            return null;
        }
        try {
            $decoded = json_decode($value, true, 512, JSON_THROW_ON_ERROR);
        } catch (\Throwable) {
            return null;
        }
        return is_array($decoded) ? $decoded : null;
    }

    private static function sameId(mixed $left, mixed $right): bool
    {
        $leftId = self::positiveId($left);
        $rightId = self::positiveId($right);
        return $leftId !== null && $rightId !== null && $leftId === $rightId;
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

    private static function decimalUnits(mixed $value): ?int
    {
        $text = is_string($value) ? trim($value) : (is_int($value) || is_float($value) ? (string)$value : '');
        if (preg_match('/^(?:0|[1-9][0-9]*)(?:\.[0-9]{1,4})?$/', $text) !== 1) {
            return null;
        }
        [$whole, $fraction] = array_pad(explode('.', $text, 2), 2, '');
        return ((int)$whole * 10000) + (int)str_pad(substr($fraction, 0, 4), 4, '0');
    }

    private static function formatUnits(int $units): string
    {
        return number_format($units / 10000, 4, '.', '');
    }

    /**
     * Compose the machine evidence chain for one admitted plan.
     *
     * Catalog, eligibility, and engineering compatibility stay separate. No
     * state claims availability, allocation, schedule, release, or execution.
     *
     * @return array<string,mixed>
     */
    private static function machineEvidence(
        array $plan,
        OrganizationMembershipContext $context,
        array $liveIdentity = []
    ): array {
        $machineId = self::positiveId($plan['machine_id'] ?? null);
        if ($machineId === null) {
            return [
                'state' => 'unavailable',
                'reason' => 'plan_has_no_machine_reference',
                'safety_certified' => false,
                'availability' => ['state' => 'unavailable', 'reason' => 'plan_has_no_machine_reference'],
            ];
        }

        $availability = self::machineAvailabilityEvidenceForPlan($plan, $context, $machineId);
        $catalog = MachineEvidenceReadService::findForOrganization($machineId, $context);
        if (($catalog['state'] ?? '') !== 'available') {
            return [
                'state' => 'machine_catalog_unavailable',
                'reason' => (string)($catalog['reason'] ?? 'machine_catalog_unavailable'),
                'safety_certified' => false,
                'availability' => $availability,
            ];
        }

        $productId = self::positiveId($plan['product_id'] ?? null);
        if ($productId === null) {
            return [
                'state' => 'eligibility_unavailable',
                'reason' => 'product_identity_unavailable',
                'safety_certified' => false,
                'availability' => $availability,
            ];
        }

        $eligibility = PartMachineEligibilityReadService::forProductMachine($productId, $machineId, $context);
        if (($eligibility['state'] ?? '') === 'unavailable') {
            return [
                'state' => 'eligibility_unavailable',
                'reason' => (string)($eligibility['reason'] ?? 'eligibility_evidence_unavailable'),
                'safety_certified' => false,
                'availability' => $availability,
            ];
        }
        if (($eligibility['state'] ?? '') !== 'eligible') {
            return [
                'state' => 'not_eligible',
                'reason' => 'product_machine_not_eligible_in_organization',
                'safety_certified' => false,
                'availability' => $availability,
            ];
        }

        $moldId = self::positiveId($plan['mold_id'] ?? null);
        $revisionId = self::positiveId($plan['mold_revision_id'] ?? null);
        if ($moldId === null || $revisionId === null) {
            return [
                'state' => 'compatibility_unresolved',
                'reason' => 'released_revision_not_pinned',
                'safety_certified' => false,
                'availability' => $availability,
            ];
        }

        // Exact identity gate: organization agreement alone does not make a
        // mold or revision this plan's engineering evidence.
        $liveRevision = is_array($liveIdentity['revision'] ?? null) ? $liveIdentity['revision'] : null;
        $liveMold = is_array($liveIdentity['mold'] ?? null) ? $liveIdentity['mold'] : null;
        $pinnedIdentityMatches = $liveRevision !== null
            && self::sameId($liveRevision['organization_id'] ?? null, $plan['organization_id'] ?? null)
            && self::sameId($liveRevision['product_id'] ?? null, $plan['product_id'] ?? null)
            && self::sameId($liveRevision['mold_id'] ?? null, $plan['mold_id'] ?? null)
            && self::sameId($liveRevision['revision_id'] ?? null, $plan['mold_revision_id'] ?? null)
            && ($liveMold === null || self::sameId($liveMold['product_id'] ?? null, $plan['product_id'] ?? null));
        if (!$pinnedIdentityMatches) {
            return [
                'state' => 'compatibility_unresolved',
                'reason' => 'pinned_revision_identity_mismatch',
                'safety_certified' => false,
                'availability' => $availability,
                'machine_id' => $machineId,
                'product_id' => $productId,
                'eligibility_state' => 'eligible',
                'eligibility_semantics' => PartMachineEligibilityReadService::SEMANTICS,
            ];
        }

        $compatibility = MoldMachineCompatibilityEvidenceService::assess(
            $revisionId,
            $moldId,
            $context,
            is_array($catalog['machine'] ?? null) ? $catalog['machine'] : null
        );

        return array_merge($compatibility, [
            'availability' => $availability,
            'catalog_capacity_per_hour' => is_array($catalog['machine'] ?? null) ? ($catalog['machine']['capacity_per_hour'] ?? null) : null,
            'machine_id' => $machineId,
            'product_id' => $productId,
            'eligibility_state' => 'eligible',
            'eligibility_semantics' => PartMachineEligibilityReadService::SEMANTICS,
        ]);
    }

    /**
     * Live descriptive material estimate for the exact pinned revision.
     * Separately labeled from the historical snapshot; never persisted.
     *
     * @param array<string,mixed> $plan
     * @param array<string,mixed> $liveIdentity
     * @return array<string,mixed>
     */
    private static function liveMaterialEstimate(array $plan, array $liveIdentity, OrganizationMembershipContext $context): array
    {
        $unavailable = static fn (string $reason): array => [
            'state' => 'unavailable',
            'reason' => $reason,
            'semantics' => 'live_material_estimate_only',
            'safety_certified' => false,
            'mapping' => null,
            'material_master_scope' => 'unverified_global_material_master',
            'calculation' => null,
            'assumptions' => null,
            'reference_date' => null,
            'discrepancies' => [],
        ];

        $liveRevision = is_array($liveIdentity['revision'] ?? null) ? $liveIdentity['revision'] : null;
        $liveMold = is_array($liveIdentity['mold'] ?? null) ? $liveIdentity['mold'] : null;
        $identityMatches = $liveRevision !== null
            && self::sameId($liveRevision['organization_id'] ?? null, $plan['organization_id'] ?? null)
            && self::sameId($liveRevision['product_id'] ?? null, $plan['product_id'] ?? null)
            && self::sameId($liveRevision['mold_id'] ?? null, $plan['mold_id'] ?? null)
            && self::sameId($liveRevision['revision_id'] ?? null, $plan['mold_revision_id'] ?? null)
            && ($liveMold === null || self::sameId($liveMold['product_id'] ?? null, $plan['product_id'] ?? null));
        if (!$identityMatches) {
            return $unavailable($liveRevision === null
                ? 'pinned_revision_evidence_unavailable'
                : 'pinned_revision_identity_mismatch');
        }
        if (strtolower(trim((string)($liveRevision['status'] ?? ''))) !== 'released') {
            return $unavailable('revision_not_released');
        }

        try {
            $materialContext = MoldMaterialContextService::forRevision($liveMold ?? [], $liveRevision, $context, $plan['planned_qty'] ?? null);
        } catch (\Throwable) {
            return $unavailable('live_material_evidence_unavailable');
        }

        $calculation = is_array($materialContext['calculation'] ?? null) ? $materialContext['calculation'] : [];
        $mapping = is_array($materialContext['mapping'] ?? null) ? $materialContext['mapping'] : null;
        $status = (string)($calculation['status'] ?? '');
        $state = $status === 'calculated' ? 'available' : 'unresolved';
        $reason = $status === 'calculated'
            ? 'live_material_estimate'
            : ((string)($calculation['reasons'][0] ?? '') !== ''
                ? (string)$calculation['reasons'][0]
                : (string)($materialContext['mapping_status'] ?? 'material_evidence_unavailable'));

        return [
            'state' => $state,
            'reason' => $reason,
            'semantics' => 'live_material_estimate_only',
            'safety_certified' => false,
            'mapping' => $mapping === null ? null : [
                'id' => (int)($mapping['id'] ?? 0),
                'material_id' => isset($mapping['material_id']) ? (int)$mapping['material_id'] : null,
                'rate' => $mapping['qty_per_part'] ?? null,
                'unit' => $mapping['uom'] ?? ($calculation['unit'] ?? null),
            ],
            'calculation' => $status === 'calculated' ? [
                'gross_material' => $calculation['gross_material'] ?? null,
                'net_material' => $calculation['net_material'] ?? null,
                'virgin_material' => $calculation['virgin_material'] ?? null,
                'regrind_material' => $calculation['regrind_material'] ?? null,
                'mapping_scrap_allowance' => $calculation['mapping_scrap_allowance'] ?? null,
                'rejection_allowance' => $calculation['rejection_allowance'] ?? null,
                'runner_sprue_material' => $calculation['runner_sprue_material'] ?? null,
                'process_loss_allowance' => $calculation['process_loss_allowance'] ?? null,
                'unit' => $calculation['unit'] ?? null,
                'mode' => $calculation['mode'] ?? null,
                'target_good_parts' => $calculation['target_good_parts'] ?? null,
            ] : null,
            'assumptions' => is_array($calculation['inputs'] ?? null) ? $calculation['inputs'] : null,
            'reference_date' => $materialContext['reference_date'] ?? null,
            'discrepancies' => array_values(array_map(
                static fn (mixed $row): string => is_array($row) ? (string)($row['code'] ?? '') : (string)$row,
                (array)($materialContext['discrepancies'] ?? [])
            )),
            'mapping_status' => (string)($materialContext['mapping_status'] ?? ''),
            'material_master_scope' => (string)($materialContext['material_master_scope'] ?? 'unverified_global_material_master'),
        ];
    }

    /**
     * Descriptive engineering capacity from the pinned IPM-035 calculation.
     * Never a schedule, allocation or operational feasibility conclusion.
     *
     * @param array<string,mixed> $machineEvidence
     * @return array<string,mixed>
     */
    private static function capacityEvidence(?array $calculation, array $machineEvidence): array
    {
        $base = [
            'semantics' => 'engineering_capacity_only',
            'safety_certified' => false,
            'catalog_capacity_per_hour' => $machineEvidence['catalog_capacity_per_hour'] ?? null,
        ];
        if ($calculation === null) {
            return $base + ['state' => 'unavailable', 'reason' => 'historical_calculation_snapshot_unavailable'];
        }
        $requirement = is_array($calculation['production_requirement'] ?? null) ? $calculation['production_requirement'] : null;
        if ($requirement === null) {
            return $base + ['state' => 'incomplete', 'reason' => 'historical_production_requirement_not_recorded'];
        }
        $quantity = is_array($requirement['quantity'] ?? null) ? $requirement['quantity'] : [];
        $time = is_array($requirement['time'] ?? null) ? $requirement['time'] : [];
        $capacity = is_array($requirement['capacity'] ?? null) ? $requirement['capacity'] : [];
        $machine = is_array($requirement['machine'] ?? null) ? $requirement['machine'] : [];
        $feasibility = is_array($requirement['feasibility'] ?? null) ? $requirement['feasibility'] : [];
        $calculated = (string)($feasibility['theoretical_calculation'] ?? '') === 'calculated';

        return $base + [
            'state' => $calculated ? 'calculated' : 'incomplete',
            'reason' => $calculated ? 'theoretical_engineering_capacity' : 'theoretical_inputs_incomplete',
            'theoretical_output_per_hour' => $capacity['theoretical_output_per_hour'] ?? null,
            'expected_good_output_per_hour' => $capacity['expected_good_output_per_hour'] ?? null,
            'effective_output_per_hour' => $capacity['effective_output_per_hour'] ?? null,
            'required_cycles' => $quantity['required_cycles'] ?? null,
            'planned_good_positions' => $quantity['planned_good_positions'] ?? null,
            'running_hours' => $time['theoretical_running_hours'] ?? null,
            'setup_hours' => $time['setup_hours'] ?? null,
            'changeover_hours' => $time['changeover_hours'] ?? null,
            'total_hours' => $time['total_production_hours'] ?? null,
            'running_hours_with_yield' => $time['theoretical_running_hours_with_yield'] ?? null,
            'total_hours_with_yield' => $time['total_production_hours_with_yield'] ?? null,
            'margin' => [
                'available_machine_hours' => $machine['available_machine_hours'] ?? null,
                'margin_hours' => $capacity['capacity_margin_hours'] ?? null,
                'state' => $capacity['capacity_margin_state'] ?? null,
                'semantics' => ($machine['available_machine_hours'] ?? null) === null
                    ? 'available_machine_hours_not_recorded'
                    : 'recorded_assumption_scenario_only',
            ],
            'assumptions_applied' => (array)($requirement['assumptions'] ?? []),
            'missing' => (array)($requirement['missing'] ?? []),
            'unresolved' => array_values(array_unique(array_merge(
                (array)($requirement['unresolved'] ?? []),
                (array)($feasibility['operational_reasons'] ?? [])
            ))),
            'operational_feasibility' => (string)($feasibility['operational_feasibility'] ?? 'unresolved'),
            'labor' => self::laborEvidence(
                is_array($requirement['labor'] ?? null) ? $requirement['labor'] : [],
                is_array($requirement['assumptions'] ?? null) ? $requirement['assumptions'] : [],
                $time['total_production_hours'] ?? null
            ),
        ];
    }

    /**
     * @param array<string,mixed> $plan
     * @return array<string,mixed>
     */
    private static function machineAvailabilityEvidenceForPlan(array $plan, OrganizationMembershipContext $context, int $machineId): array
    {
        $windowStart = trim((string)($plan['plan_date'] ?? ''));
        $runtime = trim((string)($plan['runtime'] ?? ''));
        $windowEnd = null;
        if ($windowStart !== '' && $runtime !== '' && is_numeric($runtime) && (float)$runtime > 0) {
            $windowEnd = date('Y-m-d H:i:s', strtotime($windowStart . ' 00:00:00') + (int)round((float)$runtime * 3600));
        }

        $availability = MachineAvailabilityReadService::forOrganization(
            $machineId,
            $context,
            $windowStart === '' ? null : $windowStart,
            $windowEnd
        );
        $availability['window']['runtime_hours'] = $runtime === '' ? null : $runtime;
        $availability['window']['runtime_unit'] = 'hours';
        $availability['window']['timezone'] = date_default_timezone_get();
        $availability['window']['end_semantics'] = 'descriptive_estimate_only';

        return $availability;
    }

    /**
     * @param array<string,mixed> $evidence
     * @return array<string,mixed>
     */
    private static function machineAvailabilityEvidence(array $evidence): array
    {
        $availability = is_array($evidence['availability'] ?? null) ? $evidence['availability'] : [];
        if ($availability === []) {
            return ['state' => 'unavailable', 'reason' => 'machine_availability_authority_not_available'];
        }

        return [
            'state' => (string)($availability['state'] ?? 'unavailable'),
            'reason' => (string)($availability['reason'] ?? 'machine_availability_unavailable'),
            'operational_state' => $availability['operational_state'] ?? null,
            'observed_at' => $availability['operational_state_observed_at'] ?? null,
            'open_intervention' => $availability['open_intervention'] ?? null,
            'window' => is_array($availability['window'] ?? null) ? $availability['window'] : [],
            'semantics' => 'operational_evidence_only',
            'safety_certified' => false,
        ];
    }

    /**
     * Live capacity/workforce estimate for the current planned quantity,
     * recomputed through the established IPM-035 calculator using the
     * recorded snapshot assumptions. Separately labeled; never persisted.
     *
     * @param array<string,mixed> $plan
     * @param array<string,mixed> $liveIdentity
     * @param array<string,mixed>|null $assumptions
     * @return array<string,mixed>
     */
    private static function liveCapacityEstimate(array $plan, array $liveIdentity, ?array $assumptions): array
    {
        $unavailable = static fn (string $reason): array => [
            'state' => 'unavailable',
            'reason' => $reason,
            'semantics' => 'live_capacity_estimate_only',
            'safety_certified' => false,
            'calculation' => null,
            'labor' => null,
        ];

        $liveRevision = is_array($liveIdentity['revision'] ?? null) ? $liveIdentity['revision'] : null;
        $liveMold = is_array($liveIdentity['mold'] ?? null) ? $liveIdentity['mold'] : null;
        $identityMatches = $liveRevision !== null
            && self::sameId($liveRevision['organization_id'] ?? null, $plan['organization_id'] ?? null)
            && self::sameId($liveRevision['product_id'] ?? null, $plan['product_id'] ?? null)
            && self::sameId($liveRevision['mold_id'] ?? null, $plan['mold_id'] ?? null)
            && self::sameId($liveRevision['revision_id'] ?? null, $plan['mold_revision_id'] ?? null)
            && ($liveMold === null || self::sameId($liveMold['product_id'] ?? null, $plan['product_id'] ?? null));
        if (!$identityMatches) {
            return $unavailable($liveRevision === null
                ? 'pinned_revision_evidence_unavailable'
                : 'pinned_revision_identity_mismatch');
        }
        if (strtolower(trim((string)($liveRevision['status'] ?? ''))) !== 'released') {
            return $unavailable('revision_not_released');
        }

        $calculation = MoldProductionRequirementCalculator::calculate(
            $liveRevision,
            $plan['planned_qty'] ?? null,
            is_array($assumptions) ? $assumptions : [],
            null
        );
        if (($calculation['status'] ?? '') === 'invalid') {
            return $unavailable('live_capacity_inputs_invalid');
        }
        $quantity = is_array($calculation['quantity'] ?? null) ? $calculation['quantity'] : [];
        $time = is_array($calculation['time'] ?? null) ? $calculation['time'] : [];
        $capacity = is_array($calculation['capacity'] ?? null) ? $calculation['capacity'] : [];
        $calculated = ($calculation['status'] ?? '') === 'calculated';

        return [
            'state' => $calculated ? 'available' : 'incomplete',
            'reason' => $calculated ? 'live_capacity_estimate' : 'live_capacity_inputs_incomplete',
            'semantics' => 'live_capacity_estimate_only',
            'safety_certified' => false,
            'calculation' => [
                'theoretical_output_per_hour' => $capacity['theoretical_output_per_hour'] ?? null,
                'expected_good_output_per_hour' => $capacity['expected_good_output_per_hour'] ?? null,
                'effective_output_per_hour' => $capacity['effective_output_per_hour'] ?? null,
                'required_cycles' => $quantity['required_cycles'] ?? null,
                'planned_good_positions' => $quantity['planned_good_positions'] ?? null,
                'running_hours' => $time['theoretical_running_hours'] ?? null,
                'setup_hours' => $time['setup_hours'] ?? null,
                'changeover_hours' => $time['changeover_hours'] ?? null,
                'total_hours' => $time['total_production_hours'] ?? null,
                'running_hours_with_yield' => $time['theoretical_running_hours_with_yield'] ?? null,
                'total_hours_with_yield' => $time['total_production_hours_with_yield'] ?? null,
                'target_good_parts' => $quantity['required_good_parts'] ?? null,
                'margin_hours' => $capacity['capacity_margin_hours'] ?? null,
                'margin_state' => $capacity['capacity_margin_state'] ?? null,
            ],
            'assumptions_applied' => (array)($calculation['assumptions'] ?? []),
            'missing' => (array)($calculation['missing'] ?? []),
            'labor' => self::laborEvidence(
                is_array($calculation['labor'] ?? null) ? $calculation['labor'] : [],
                is_array($assumptions) ? $assumptions : [],
                $time['total_production_hours'] ?? null
            ),
        ];
    }

    /**
     * Workforce requirement from explicitly recorded assumptions only.
     * Requirement evidence never asserts workforce availability.
     *
     * @param array<string,mixed> $labor
     * @param array<string,mixed> $assumptions
     * @return array<string,mixed>
     */
    private static function laborEvidence(array $labor, array $assumptions, mixed $totalHours): array
    {
        $operators = $assumptions['operators_per_machine'] ?? ($labor['required_staff_per_machine_shift'] ?? null);
        // Operator-hours come only from the IPM-035 calculator. When its
        // required inputs (e.g. shift duration) are absent it reports
        // unresolved, and that unresolved result is preserved verbatim
        // instead of being bypassed by local multiplication.
        $operatorHours = $labor['required_operator_hours'] ?? null;
        $unresolvedReason = (string)($labor['reasons'][0] ?? '');

        return [
            'state' => $operatorHours !== null ? 'recorded' : 'unavailable',
            'reason' => $operatorHours !== null
                ? 'recorded_staffing_assumption_applied'
                : ($unresolvedReason !== '' ? $unresolvedReason : 'staffing_assumption_not_recorded'),
            'operators_per_machine' => $operators !== null && is_numeric($operators) ? (int)$operators : null,
            'required_operator_hours' => $operatorHours,
            'availability' => 'unavailable',
            'availability_reason' => 'staff_hours_not_authorized',
        ];
    }

    /**
     * @param array<string,mixed> $evidence
     * @return array<string,mixed>
     */
    private static function machineCompatibilityEvidence(array $evidence): array
    {
        if ($evidence === []) {
            return [
                'state' => 'unresolved',
                'reason' => 'machine_engineering_snapshot_not_supplied',
            ];
        }

        $allowed = [
            'machine_catalog_unavailable',
            'eligibility_unavailable',
            'not_eligible',
            'compatibility_unresolved',
            'confirmed_incompatible',
            'engineering_evidence_only',
        ];
        $state = (string)($evidence['state'] ?? '');
        if (!in_array($state, $allowed, true)) {
            $state = 'machine_catalog_unavailable';
        }

        return [
            'state' => $state,
            'reason' => (string)($evidence['reason'] ?? 'machine_evidence_unavailable'),
            'safety_certified' => false,
            'semantics' => in_array($state, [
                'compatibility_unresolved',
                'confirmed_incompatible',
                'engineering_evidence_only',
            ], true)
                ? 'engineering_evidence_only'
                : 'catalog_or_eligibility_only',
        ];
    }

    /**
     * Descriptive mold-changeover engineering evidence.
     *
     * Durations are engineering estimates from the released revision, never a
     * schedule, reservation, or availability window.
     *
     * @param array<string,mixed> $evidence
     * @return array<string,mixed>
     */
    private static function moldChangeoverEvidence(array $evidence): array
    {
        $revisionStatus = strtolower(trim((string)($evidence['revision_status'] ?? '')));
        $setup = self::durationSeconds($evidence['setup_duration_sec'] ?? null);
        $changeover = self::durationSeconds($evidence['mold_changeover_duration_sec'] ?? null);
        $total = ($setup !== null && $changeover !== null)
            ? self::formatSeconds($setup + $changeover)
            : null;

        $base = [
            'compatibility_state' => (string)($evidence['state'] ?? 'unavailable'),
            'setup_duration_sec' => $setup === null ? null : self::formatSeconds($setup),
            'mold_changeover_duration_sec' => $changeover === null ? null : self::formatSeconds($changeover),
            'total_duration_sec' => $total,
            'semantics' => 'engineering_estimate_only',
        ];

        if ($revisionStatus === '') {
            return [
                'state' => 'unavailable',
                'reason' => (string)($evidence['reason'] ?? 'revision_evidence_unavailable'),
            ] + $base;
        }

        if ($revisionStatus !== 'released') {
            return ['state' => 'revision_not_released', 'reason' => 'released_revision_required'] + $base;
        }

        return [
            'state' => 'engineering_evidence_only',
            'reason' => 'released_revision_engineering_estimate',
        ] + $base;
    }

    private static function durationSeconds(mixed $value): ?float
    {
        $text = is_string($value) ? trim($value) : (is_int($value) || is_float($value) ? (string)$value : '');
        if ($text === '' || preg_match('/^(?:0|[1-9][0-9]*)(?:\.[0-9]{1,2})?$/', $text) !== 1) {
            return null;
        }
        return (float)$text;
    }

    private static function formatSeconds(float $seconds): string
    {
        return rtrim(rtrim(number_format($seconds, 2, '.', ''), '0'), '.');
    }

    /** @return array<string,mixed> */
    private static function unavailable(string $reason): array
    {
        return [
            'state' => 'unavailable',
            'reason' => $reason,
            'plan' => [],
            'engineering' => ['state' => 'unavailable'],
            'execution' => ['state' => 'unavailable'],
            'resources' => [
                'machine_compatibility' => ['state' => 'unavailable'],
                'machine_availability' => ['state' => 'unavailable'],
                'material_requirements' => ['state' => 'unavailable'],
                'material_live_estimate' => ['state' => 'unavailable'],
                'production_capacity' => ['state' => 'unavailable'],
                'production_capacity_live' => ['state' => 'unavailable'],
                'inventory' => ['state' => 'unavailable'],
                'staffing' => ['state' => 'unavailable'],
            ],
            'release' => ['state' => 'not_authorized'],
        ];
    }
}
