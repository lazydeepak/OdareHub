<?php

declare(strict_types=1);

namespace Plugins\ProductionPlans\Services;

use App\Core\Auth;
use App\Core\EntityContext;
use Apps\Platform\Services\OrganizationMembershipContext;
use Plugins\InjectionMolding\Services\MoldMaterialContextService;
use Plugins\InjectionMolding\Services\MoldProductionRequirementCalculator;
use Plugins\InjectionMolding\Services\MoldRevisionReadService;
use Plugins\Products\Services\ProductOrganizationScope;

require_once APP_ROOT . '/apps/Manufacturing/modules/InjectionMolding/Services/MoldRevisionReadService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/InjectionMolding/Services/MoldProductionRequirementCalculator.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/InjectionMolding/Services/MoldMaterialContextService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/Products/Services/ProductOrganizationScope.php';
require_once __DIR__ . '/RevisionAdmissionException.php';

/**
 * ProductionPlans admission seam for an explicitly requested IPM revision.
 *
 * Ordinary plans do not enter this service. A pinned plan is admitted only
 * when the authenticated user has validated membership in the selected
 * organization and the exact mold/revision/Product identities agree.
 */
final class InjectionMoldingPlanAdmissionService
{
    public const CONTRACT_VERSION = 'ipm-036-v1';

    /**
     * @param array<string,mixed> $data
     * @param null|callable(int):array<string,mixed> $organizationScopeResolver
     * @param null|callable(int, int, OrganizationMembershipContext):?array<string,mixed> $revisionReader
     * @return array<string,mixed>
     */
    public static function admit(
        array $data,
        EntityContext $entityContext,
        ?callable $organizationScopeResolver = null,
        ?callable $revisionReader = null
    ): array {
        $organizationId = self::positiveId($data['organization_id'] ?? null);
        $moldId = self::positiveId($data['mold_id'] ?? null);
        $revisionId = self::positiveId($data['mold_revision_id'] ?? null);
        $productId = self::positiveId($data['product_id'] ?? null);
        if ($organizationId === null || $moldId === null || $revisionId === null || $productId === null) {
            throw new RevisionAdmissionException('Complete organization, Product, mold, and revision identities are required.');
        }
        if ($entityContext->userId <= 0) {
            throw new RevisionAdmissionException('Authenticated identity is required for revision admission.');
        }

        $scope = $organizationScopeResolver !== null
            ? $organizationScopeResolver($organizationId)
            : ProductOrganizationScope::resolve(
                $organizationId,
                static fn (): ?array => Auth::user()
            );
        $context = $scope['context'] ?? null;
        if (($scope['allowed'] ?? false) !== true || !$context instanceof OrganizationMembershipContext) {
            throw new RevisionAdmissionException('Organization membership does not authorize this revision admission.');
        }
        if ($context->userId() !== $entityContext->userId
            || $context->organizationId() !== $organizationId) {
            throw new RevisionAdmissionException('Organization context does not match the authenticated identity.');
        }

        $revision = $revisionReader !== null
            ? $revisionReader($revisionId, $moldId, $context)
            : MoldRevisionReadService::findByRevisionId($revisionId, $moldId, $context);
        if (!is_array($revision)
            || strtolower(trim((string)($revision['status'] ?? ''))) !== 'released'
            || trim((string)($revision['released_at'] ?? '')) === ''
            || self::positiveId($revision['released_by_user_id'] ?? null) === null) {
            throw new RevisionAdmissionException('Only a genuinely released mold revision can be pinned.');
        }
        if ((int)($revision['product_id'] ?? 0) !== $productId
            || (int)($revision['mold_id'] ?? 0) !== $moldId
            || (int)($revision['organization_id'] ?? 0) !== $organizationId
            || (int)($revision['revision_id'] ?? 0) !== $revisionId) {
            throw new RevisionAdmissionException('Mold revision and Product identities do not agree.');
        }

        $assumptions = self::assumptions($data['ipm_assumptions'] ?? []);
        $calculation = MoldProductionRequirementCalculator::calculate(
            $revision,
            $data['planned_qty'] ?? null,
            $assumptions,
            null
        );
        if (($calculation['status'] ?? '') === 'invalid') {
            throw new RevisionAdmissionException('IPM-035 calculation inputs are invalid.');
        }

        $materialRequirement = self::materialRequirementEstimate($revision, $context, $data['planned_qty'] ?? null);

        try {
            return self::buildPinnedFields($revision, $context, $assumptions, $calculation, $materialRequirement);
        } catch (\InvalidArgumentException | \RuntimeException $e) {
            throw new RevisionAdmissionException($e->getMessage(), 0, $e);
        }
    }

    /**
     * Material requirement estimate from the established InjectionMolding
     * material calculator. Read-only: no inventory is consulted or mutated,
     * and an unavailable mapping never blocks plan admission.
     *
     * @param array<string,mixed> $revision
     * @return array<string,mixed>
     */
    private static function materialRequirementEstimate(array $revision, OrganizationMembershipContext $context, mixed $plannedQty): array
    {
        $canonical = [
            'status' => 'unresolved',
            'reason' => 'material_master_and_inventory_authority_not_integrated',
        ];
        try {
            $mold = [
                'product_id' => (int)($revision['product_id'] ?? 0),
                'organization_id' => (int)($revision['organization_id'] ?? 0),
            ];
            $materialContext = MoldMaterialContextService::forRevision($mold, $revision, $context, $plannedQty);
        } catch (\Throwable) {
            return $canonical;
        }
        $calculation = is_array($materialContext['calculation'] ?? null) ? $materialContext['calculation'] : [];
        if (($calculation['status'] ?? '') !== 'calculated') {
            $mappingStatus = (string)($materialContext['mapping_status'] ?? '');
            $reason = match ($mappingStatus) {
                'not_configured' => 'material_mapping_not_configured',
                'unavailable' => 'material_mapping_unavailable',
                'ineffective' => 'material_mapping_ineffective',
                default => 'material_master_and_inventory_authority_not_integrated',
            };
            if ($reason === 'material_master_and_inventory_authority_not_integrated'
                && ($calculation['reasons'][0] ?? '') !== '') {
                $reason = (string)$calculation['reasons'][0];
            }
            return ['status' => 'unresolved', 'reason' => $reason];
        }

        return [
            'status' => 'calculated',
            'reason' => 'revision_pinned_material_estimate',
            'gross_material' => $calculation['gross_material'] ?? null,
            'net_material' => $calculation['net_material'] ?? null,
            'virgin_material' => $calculation['virgin_material'] ?? null,
            'regrind_material' => $calculation['regrind_material'] ?? null,
            'unit' => $calculation['unit'] ?? null,
            'mode' => $calculation['mode'] ?? null,
            'target_good_parts' => $calculation['target_good_parts'] ?? null,
        ];
    }

    /**
     * Pure snapshot builder used by admission and database-free contract tests.
     *
     * @param array<string,mixed> $revision
     * @param array<string,mixed> $assumptions
     * @param array<string,mixed> $calculation
     * @return array<string,mixed>
     */
    public static function buildPinnedFields(
        array $revision,
        OrganizationMembershipContext $context,
        array $assumptions,
        array $calculation,
        ?array $materialRequirement = null
    ): array {
        $revisionId = self::positiveId($revision['revision_id'] ?? null);
        $moldId = self::positiveId($revision['mold_id'] ?? null);
        $organizationId = self::positiveId($revision['organization_id'] ?? null);
        $revisionNo = self::positiveId($revision['revision_no'] ?? null);
        $releasedBy = self::positiveId($revision['released_by_user_id'] ?? null);
        $productId = self::positiveId($revision['product_id'] ?? null);
        if ($revisionId === null || $moldId === null || $organizationId === null
            || $revisionNo === null || $releasedBy === null || $productId === null
            || $context->userId() <= 0 || $context->organizationId() !== $organizationId) {
            throw new \InvalidArgumentException('Revision snapshot identities are incomplete.');
        }
        if (strtolower(trim((string)($revision['status'] ?? ''))) !== 'released'
            || trim((string)($revision['released_at'] ?? '')) === '') {
            throw new \InvalidArgumentException('Revision snapshot lacks release evidence.');
        }

        try {
            $engineering = json_encode([
                'revision' => $revision,
                'identity' => [
                    'organization_id' => $organizationId,
                    'mold_id' => $moldId,
                    'mold_revision_id' => $revisionId,
                    'product_id' => $productId,
                    'revision_no' => $revisionNo,
                ],
                'release' => [
                    'released_at' => (string)$revision['released_at'],
                    'released_by_user_id' => $releasedBy,
                ],
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
            $assumptionSnapshot = json_encode($assumptions, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
            $calculationSnapshot = json_encode([
                'contract_version' => self::CONTRACT_VERSION,
                'production_requirement' => $calculation,
                'material_requirement' => $materialRequirement ?? [
                    'status' => 'unresolved',
                    'reason' => 'material_master_and_inventory_authority_not_integrated',
                ],
            ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        } catch (\JsonException $e) {
            throw new \RuntimeException('IPM-035 snapshot serialization failed.', 0, $e);
        }

        return [
            'organization_id' => $organizationId,
            'mold_revision_id' => $revisionId,
            'mold_id' => $moldId,
            'mold_revision_no' => $revisionNo,
            'ipm_revision_released_at' => (string)$revision['released_at'],
            'ipm_revision_released_by_user_id' => $releasedBy,
            'ipm_contract_version' => self::CONTRACT_VERSION,
            'ipm_engineering_snapshot' => $engineering,
            'ipm_assumptions_snapshot' => $assumptionSnapshot,
            'ipm_calculation_snapshot' => $calculationSnapshot,
        ];
    }

    /** @return array<string,mixed> */
    private static function assumptions(mixed $value): array
    {
        if ($value === null || $value === '') {
            return [];
        }
        if (!is_array($value)) {
            throw new RevisionAdmissionException('IPM assumptions must be an object.');
        }
        $allowed = [
            'yield_pct' => true,
            'utilization_pct' => true,
            'shift_duration_hours' => true,
            'operators_per_machine' => true,
            'available_machine_hours' => true,
        ];
        foreach ($value as $key => $assumption) {
            if (!isset($allowed[$key]) || is_array($assumption) || is_object($assumption) || is_bool($assumption)) {
                throw new RevisionAdmissionException('IPM assumptions contain an unsupported value.');
            }
        }
        return $value;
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
