<?php
declare(strict_types=1);

namespace Plugins\PartMachineMap\Services;

use App\Core\DB;
use Apps\Platform\Services\OrganizationMembershipContext;

$eligibilityRoot = defined('APP_ROOT') ? constant('APP_ROOT') : dirname(__DIR__, 5);
require_once $eligibilityRoot . '/apps/Platform/Services/OrganizationMembershipContext.php';

/**
 * Organization-admitted, read-only Product-Machine eligibility seam (IPM-044A).
 *
 * PartMachineMap remains the owner of the Product-Machine association. This is
 * eligibility evidence only (D3): it is never mold/revision engineering
 * compatibility, availability, allocation, or scheduling authority.
 *
 * The map, Product, and Machine must agree on the same persisted organization.
 * NULL-owned legacy rows and cross-organization rows are not disclosed.
 */
final class PartMachineEligibilityReadService
{
    public const SEMANTICS = 'product_machine_eligibility_only';

    /**
     * @return array{state:string,reason:string,semantics:string,map:array<string,mixed>|null}
     */
    public static function forProductMachine(
        int $productId,
        int $machineId,
        ?OrganizationMembershipContext $context
    ): array {
        if ($productId <= 0 || $machineId <= 0) {
            return self::unavailable('product_or_machine_identity_invalid');
        }
        if (!self::usableContext($context)) {
            return self::unavailable('organization_context_unavailable');
        }

        try {
            $row = DB::fetchOne(
                'SELECT pmm.id, pmm.product_id, pmm.machine_id, pmm.organization_id, pmm.is_active
                 FROM part_machine_map pmm
                 INNER JOIN products p
                    ON p.id=pmm.product_id
                   AND p.organization_id=pmm.organization_id
                 INNER JOIN machines m
                    ON m.id=pmm.machine_id
                   AND m.organization_id=pmm.organization_id
                 WHERE pmm.product_id=? AND pmm.machine_id=?
                   AND pmm.organization_id=? AND pmm.is_active=1
                 LIMIT 1',
                [$productId, $machineId, $context->organizationId()]
            );
        } catch (\Throwable) {
            return self::unavailable('eligibility_evidence_unavailable');
        }

        if (!is_array($row)) {
            return [
                'state' => 'not_eligible',
                'reason' => 'no_active_eligibility_in_organization',
                'semantics' => self::SEMANTICS,
                'map' => null,
            ];
        }

        return [
            'state' => 'eligible',
            'reason' => 'active_product_machine_eligibility',
            'semantics' => self::SEMANTICS,
            'map' => $row,
        ];
    }

    private static function usableContext(?OrganizationMembershipContext $context): bool
    {
        return $context instanceof OrganizationMembershipContext
            && $context->userId() > 0
            && $context->organizationId() > 0
            && trim($context->evidenceFingerprint()) !== '';
    }

    /**
     * @return array{state:string,reason:string,semantics:string,map:null}
     */
    private static function unavailable(string $reason): array
    {
        return [
            'state' => 'unavailable',
            'reason' => $reason,
            'semantics' => self::SEMANTICS,
            'map' => null,
        ];
    }
}
