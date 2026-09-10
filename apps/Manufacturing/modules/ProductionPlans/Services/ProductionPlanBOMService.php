<?php
declare(strict_types=1);

namespace Apps\Manufacturing\Module\ProductionPlans\Services;

/**
 * Manufacturing BOM / Recipe reference service.
 * Session A shared-items extension — resolves BOM version/revision for ProductionPlan.
 */
class ProductionPlanBOMService
{
    public function resolveBomForPlan(array $plan): ?array
    {
        $bomRef = $plan['bom_ref'] ?? null;
        $bomVersion = $plan['bom_version'] ?? null;
        if ($bomRef === null || $bomRef <= 0) {
            return null; // legacy unlinked
        }
        return [
            'bom_ref' => $bomRef,
            'bom_version' => $bomVersion,
            'status' => 'pinned',
            'immutable_since_plan_release' => (($plan['status'] ?? '') === 'released' || ($plan['status'] ?? '') === 'started'),
        ];
    }

    public function isBomRevisionCompatible(array $plan, int $bomRef, ?string $bomVersion, ?int $bomRevision): bool
    {
        $currentBomRef = $plan['bom_ref'] ?? null;
        $currentBomVersion = $plan['bom_version'] ?? null;
        $currentBomRevision = $plan['bom_revision'] ?? null;

        if (in_array($plan['status'] ?? 'Planned', ['released', 'started', 'executed'], true)) {
            if ($currentBomRef !== null && $currentBomRef !== $bomRef) {
                return false;
            }
            if ($currentBomVersion !== null && $currentBomVersion !== $bomVersion) {
                return false;
            }
            if ($currentBomRevision !== null && $currentBomRevision !== $bomRevision) {
                return false;
            }
        }
        return $currentBomRef === $bomRef
            && ($bomVersion === null || $currentBomVersion === $bomVersion)
            && ($bomRevision === null || $currentBomRevision === $bomRevision);
    }

    public function canAssignBom(int $bomRef, ?string $version, ?int $revision, string $planStatus): bool
    {
        if (in_array($planStatus, ['released', 'started', 'executed'], true) && $bomRef <= 0) {
            return false;
        }
        return $bomRef > 0;
    }
}
