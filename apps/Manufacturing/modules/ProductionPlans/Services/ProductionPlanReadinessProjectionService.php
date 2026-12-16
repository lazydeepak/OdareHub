<?php
declare(strict_types=1);

namespace Plugins\ProductionPlans\Services;

use Apps\Platform\Services\OrganizationMembershipContext;
use App\Core\DB;
use App\Core\EntityContext;
use Plugins\InjectionMolding\Services\MoldRevisionReadService;
use Plugins\ProductionEntries\Services\ProductionEntryMonitoringService;
use Plugins\ProductionEntries\Services\ProductionEntryPlanReportingService;

$readinessRoot = defined('APP_ROOT') ? constant('APP_ROOT') : dirname(__DIR__, 5);
require_once $readinessRoot . '/apps/Platform/Services/OrganizationMembershipContext.php';
require_once $readinessRoot . '/apps/Manufacturing/modules/InjectionMolding/Services/MoldRevisionReadService.php';
require_once $readinessRoot . '/apps/Manufacturing/modules/ProductionEntries/Services/ProductionEntryMonitoringService.php';
require_once $readinessRoot . '/apps/Manufacturing/modules/ProductionEntries/Services/ProductionEntryPlanReportingService.php';
require_once $readinessRoot . '/apps/Manufacturing/modules/Machines/Services/MachineEvidenceReadService.php';
require_once $readinessRoot . '/apps/Manufacturing/modules/PartMachineMap/Services/PartMachineEligibilityReadService.php';
require_once $readinessRoot . '/apps/Manufacturing/modules/InjectionMolding/Services/MoldMachineCompatibilityEvidenceService.php';
require_once $readinessRoot . '/apps/Manufacturing/modules/InjectionMolding/Services/MoldMaterialContextService.php';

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

        $machineEvidence = self::machineEvidence($plan, $context);

        $engineeringSnapshot = self::decodeObject($plan['ipm_engineering_snapshot'] ?? null);
        $assumptionSnapshot = self::decodeObject($plan['ipm_assumptions_snapshot'] ?? null);
        $calculationSnapshot = self::decodeObject($plan['ipm_calculation_snapshot'] ?? null);

        $liveIdentity = [
            'revision' => null,
            'mold' => null,
        ];
        $revisionId = self::positiveId($plan['mold_revision_id'] ?? null);
        $moldId = self::positiveId($plan['mold_id'] ?? null);
        $materialContext = null;
        if ($revisionId !== null && $moldId !== null) {
            try {
                $liveIdentity['revision'] = MoldRevisionReadService::findByRevisionId(
                    $revisionId,
                    $moldId,
                    $context
                );
                $liveIdentity['mold'] = MoldRevisionReadService::findMold($moldId, $context);
                if (is_array($liveIdentity['revision']) && is_array($liveIdentity['mold'])) {
                    $targetGoodParts = $plan['planned_qty'] ?? null;
                    $materialContext = MoldMaterialContextService::forRevision(
                        $liveIdentity['mold'],
                        $liveIdentity['revision'],
                        $context,
                        $targetGoodParts
                    );
                }
            } catch (\Throwable) {
                // Historical snapshot evidence remains reportable; live
                // verification is explicitly marked unavailable below.
            }
        }

        return self::buildProjection(
            $plan,
            $entries,
            $engineeringSnapshot,
            $assumptionSnapshot,
            $calculationSnapshot,
            $liveIdentity,
            $machineEvidence,
            $materialContext
        );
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
        array $machineEvidence = [],
        ?array $materialContext = null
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

        $material = self::materialEvidence($calculationSnapshot, $materialContext);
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
                'machine_availability' => [
                    'state' => 'unavailable',
                    'reason' => 'machine_availability_authority_not_available',
                ],
                'mold_changeover' => self::moldChangeoverEvidence($machineEvidence),
                'material_requirements' => $material,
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
    public static function materialEvidenceForTest(?array $calculation, ?array $materialContext = null): array
    {
        return self::materialEvidence($calculation, $materialContext);
    }

    private static function materialEvidence(?array $calculation, ?array $materialContext = null): array
    {
        // Base state from historical snapshot
        if ($calculation === null) {
            $base = [
                'state' => 'unavailable',
                'reason' => 'historical_calculation_snapshot_unavailable',
            ];
        } else {
            $material = $calculation['material_requirement'] ?? null;
            if (!is_array($material)) {
                $base = [
                    'state' => 'incomplete',
                    'reason' => 'historical_material_requirement_not_recorded',
                ];
            } else {
                $base = [
                    'state' => (string)($material['status'] ?? '') === 'unresolved'
                        ? 'unresolved'
                        : 'historical_evidence',
                    'reason' => (string)($material['reason'] ?? 'historical_requirement_only'),
                ];
            }
        }

        // Enrich with live material context if available
        if (is_array($materialContext) && ($materialContext['status'] ?? '') !== 'unavailable') {
            $calc = is_array($materialContext['calculation'] ?? null) ? $materialContext['calculation'] : [];
            $mapping = is_array($materialContext['mapping'] ?? null) ? $materialContext['mapping'] : null;
            $bom = is_array($materialContext['bom_context'] ?? null) ? $materialContext['bom_context'] : null;
            $discrepancies = is_array($materialContext['discrepancies'] ?? null) ? $materialContext['discrepancies'] : [];

            $base['material_status'] = (string)($materialContext['mapping_status'] ?? 'unavailable');
            $base['material_name'] = is_array($mapping) ? (string)($mapping['material_name'] ?? '') : '';
            $base['material_uom'] = is_array($mapping) ? (string)($mapping['uom'] ?? '') : '';
            $base['gross_material'] = $calc['gross_material'] ?? null;
            $base['net_material'] = $calc['net_material'] ?? null;
            $base['regrind_material'] = $calc['regrind_material'] ?? null;
            $base['virgin_material'] = $calc['virgin_material'] ?? null;
            $base['regrind_status'] = (string)($calc['regrind_status'] ?? 'unavailable');
            $base['target_good_parts'] = $calc['target_good_parts'] ?? null;
            $base['required_cycles'] = $calc['required_cycles'] ?? null;
            $base['loss_mode'] = (string)($calc['loss_mode'] ?? '');
            $base['bom_available'] = is_array($bom) && ($bom['available'] ?? false) === true;
            $base['bom_identity'] = is_array($bom) ? (string)($bom['bom']['identity'] ?? '') : '';
            $base['discrepancy_count'] = count($discrepancies);
            $base['discrepancies'] = $discrepancies;
            $base['reference_boundary'] = 'historical_engineering_reference_live_material_master';
        } else {
            $base['material_status'] = 'unavailable';
            $base['material_name'] = '';
            $base['material_uom'] = '';
            $base['gross_material'] = null;
            $base['net_material'] = null;
            $base['regrind_material'] = null;
            $base['virgin_material'] = null;
            $base['regrind_status'] = 'unavailable';
            $base['target_good_parts'] = null;
            $base['required_cycles'] = null;
            $base['loss_mode'] = '';
            $base['bom_available'] = false;
            $base['bom_identity'] = '';
            $base['discrepancy_count'] = 0;
            $base['discrepancies'] = [];
            $base['reference_boundary'] = 'historical_engineering_reference_live_material_master';
        }

        return $base;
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
    private static function machineEvidence(array $plan, OrganizationMembershipContext $context): array
    {
        $machineId = self::positiveId($plan['machine_id'] ?? null);
        if ($machineId === null) {
            return [
                'state' => 'unavailable',
                'reason' => 'plan_has_no_machine_reference',
                'safety_certified' => false,
            ];
        }

        $catalog = MachineEvidenceReadService::findForOrganization($machineId, $context);
        if (($catalog['state'] ?? '') !== 'available') {
            return [
                'state' => 'machine_catalog_unavailable',
                'reason' => (string)($catalog['reason'] ?? 'machine_catalog_unavailable'),
                'safety_certified' => false,
            ];
        }

        $productId = self::positiveId($plan['product_id'] ?? null);
        if ($productId === null) {
            return [
                'state' => 'eligibility_unavailable',
                'reason' => 'product_identity_unavailable',
                'safety_certified' => false,
            ];
        }

        $eligibility = PartMachineEligibilityReadService::forProductMachine($productId, $machineId, $context);
        if (($eligibility['state'] ?? '') === 'unavailable') {
            return [
                'state' => 'eligibility_unavailable',
                'reason' => (string)($eligibility['reason'] ?? 'eligibility_evidence_unavailable'),
                'safety_certified' => false,
            ];
        }
        if (($eligibility['state'] ?? '') !== 'eligible') {
            return [
                'state' => 'not_eligible',
                'reason' => 'product_machine_not_eligible_in_organization',
                'safety_certified' => false,
            ];
        }

        $moldId = self::positiveId($plan['mold_id'] ?? null);
        $revisionId = self::positiveId($plan['mold_revision_id'] ?? null);
        if ($moldId === null || $revisionId === null) {
            return [
                'state' => 'compatibility_unresolved',
                'reason' => 'released_revision_not_pinned',
                'safety_certified' => false,
            ];
        }

        $compatibility = MoldMachineCompatibilityEvidenceService::assess(
            $revisionId,
            $moldId,
            $context,
            is_array($catalog['machine'] ?? null) ? $catalog['machine'] : null
        );

        return array_merge($compatibility, [
            'machine_id' => $machineId,
            'product_id' => $productId,
            'eligibility_state' => 'eligible',
            'eligibility_semantics' => PartMachineEligibilityReadService::SEMANTICS,
        ]);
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
                'inventory' => ['state' => 'unavailable'],
                'staffing' => ['state' => 'unavailable'],
            ],
            'release' => ['state' => 'not_authorized'],
        ];
    }
}
