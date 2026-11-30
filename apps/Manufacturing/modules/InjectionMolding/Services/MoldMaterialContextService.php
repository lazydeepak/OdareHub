<?php
declare(strict_types=1);

namespace Plugins\InjectionMolding\Services;

use Apps\Manufacturing\Modules\Bom\BomReadService;
use Apps\Platform\Services\OrganizationMembershipContext;
use Plugins\MaterialManagement\Services\MaterialMappingReadService;

require_once APP_ROOT . '/apps/Manufacturing/modules/MaterialManagement/Services/MaterialMappingReadService.php';
require_once APP_ROOT . '/apps/Manufacturing/modules/Bom/BomReadService.php';
require_once __DIR__ . '/MoldMaterialRequirementsCalculator.php';

/**
 * InjectionMolding orchestration over owner-controlled, read-only material and
 * BOM seams. No inventory or operational movement source is consulted.
 */
final class MoldMaterialContextService
{
    /**
     * @param array<string,mixed> $mold
     * @param array<string,mixed> $revision
     * @return array<string,mixed>
     */
    public static function forRevision(
        array $mold,
        array $revision,
        ?OrganizationMembershipContext $context,
        mixed $targetGoodParts = null
    ): array {
        $empty = self::emptyContext();
        if (!self::usableContext($context)) {
            $empty['status'] = 'organization_context_unavailable';
            return $empty;
        }
        $productId = (int)($mold['product_id'] ?? 0);
        $organizationId = $context->organizationId();
        if ($productId <= 0 || (int)($mold['organization_id'] ?? 0) !== $organizationId) {
            $empty['status'] = 'product_scope_unavailable';
            return $empty;
        }

        $referenceDate = trim((string)($revision['effective_from'] ?? '')) ?: null;
        $mappingId = (int)($revision['material_mapping_id'] ?? 0);
        $mapping = $mappingId > 0
            ? MaterialMappingReadService::find($mappingId, $productId, $organizationId, $referenceDate)
            : null;
        $mappingStatus = $mappingId <= 0
            ? 'not_configured'
            : (!is_array($mapping) ? 'unavailable' : ((bool)$mapping['eligible'] ? 'linked' : 'ineffective'));
        $bom = BomReadService::forProduct($productId, $organizationId);
        $summary = MoldMaterialRequirementsCalculator::summarize($revision, $mapping ?? []);
        $calculation = MoldMaterialRequirementsCalculator::calculate($revision, $mapping ?? [], $targetGoodParts);

        return array_merge($empty, [
            'status' => $mappingStatus === 'linked' ? 'linked' : $mappingStatus,
            'mapping_status' => $mappingStatus,
            'mapping' => $mapping,
            'material_summary' => $summary,
            'calculation' => $calculation,
            'bom_context' => $bom,
            'discrepancies' => MoldMaterialRequirementsCalculator::discrepancies(
                $revision,
                $mapping ?? [],
                $bom
            ),
            'reference_date' => $referenceDate ?: date('Y-m-d'),
        ]);
    }

    /**
     * @param array<string,mixed> $mold
     * @return array<int,array<string,mixed>>
     */
    public static function optionsForMold(
        array $mold,
        ?OrganizationMembershipContext $context,
        ?string $referenceDate = null
    ): array {
        if (!self::usableContext($context)) {
            return [];
        }
        $productId = (int)($mold['product_id'] ?? 0);
        $organizationId = $context->organizationId();
        if ($productId <= 0 || (int)($mold['organization_id'] ?? 0) !== $organizationId) {
            return [];
        }
        return MaterialMappingReadService::forProduct($productId, $organizationId, $referenceDate);
    }

    /**
     * @param array<string,mixed> $mold
     * @param array<string,mixed> $revision
     * @return array<int,array<string,mixed>>
     */
    public static function optionsForRevision(
        array $mold,
        array $revision,
        ?OrganizationMembershipContext $context
    ): array {
        $options = self::optionsForMold(
            $mold,
            $context,
            trim((string)($revision['effective_from'] ?? '')) ?: null
        );
        $mappingId = (int)($revision['material_mapping_id'] ?? 0);
        if ($mappingId <= 0 || !self::usableContext($context)) {
            return $options;
        }
        foreach ($options as $option) {
            if ((int)($option['id'] ?? 0) === $mappingId) {
                return $options;
            }
        }
        $current = MaterialMappingReadService::find(
            $mappingId,
            (int)($mold['product_id'] ?? 0),
            $context->organizationId(),
            trim((string)($revision['effective_from'] ?? '')) ?: null
        );
        if (is_array($current)) {
            $options[] = $current;
        }
        return $options;
    }

    /** @return array<string,mixed> */
    private static function emptyContext(): array
    {
        return [
            'status' => 'unavailable',
            'mapping_status' => 'unavailable',
            'mapping' => null,
            'material_summary' => MoldMaterialRequirementsCalculator::summarize([], []),
            'calculation' => MoldMaterialRequirementsCalculator::calculate([], [], null),
            'bom_context' => [
                'available' => false,
                'status' => 'bom_storage_unavailable',
                'bom' => null,
                'lines' => [],
                'truncated' => false,
                'material_identity_status' => 'unverified',
            ],
            'discrepancies' => [],
            'inventory' => [
                'status' => 'unavailable',
                'reason' => 'material_master_organization_scope_unverified',
                'quantity' => null,
            ],
            'reference_boundary' => 'revision_values_historical_master_references_live',
            'material_master_scope' => 'unverified_global_material_master',
        ];
    }

    private static function usableContext(?OrganizationMembershipContext $context): bool
    {
        return $context instanceof OrganizationMembershipContext
            && $context->userId() > 0
            && $context->organizationId() > 0
            && trim($context->evidenceFingerprint()) !== '';
    }
}
