<?php
declare(strict_types=1);

namespace Plugins\Machines\Services;

use App\Core\DB;
use Apps\Platform\Services\OrganizationMembershipContext;

$machineEvidenceRoot = defined('APP_ROOT') ? constant('APP_ROOT') : dirname(__DIR__, 5);
require_once $machineEvidenceRoot . '/apps/Platform/Services/OrganizationMembershipContext.php';

/**
 * Organization-admitted, read-only machine evidence seam (IPM-044A).
 *
 * Machines remains the canonical machine/specification owner. The caller must
 * provide opaque Platform membership evidence; rows are selected only by exact
 * identity AND persisted organization ownership. NULL-owned legacy rows,
 * cross-organization rows, and missing rows are indistinguishable to the caller.
 *
 * This service never writes, allocates, reserves, schedules, or claims machine
 * availability. `status` and `is_active` are descriptive catalog fields only.
 */
final class MachineEvidenceReadService
{
    public const PROJECTION = 'machine-evidence-v1';

    private const MACHINE_PROJECTION = <<<'SQL'
m.id,
m.organization_id,
m.machine_no,
m.machine_name,
m.machine_group,
m.machine_type,
m.status,
m.is_active,
m.capacity_per_hour,
m.clamping_force_ton,
m.shot_capacity_g,
m.tie_bar_spacing_mm,
m.platen_size_mm,
m.min_mold_height_mm,
m.max_mold_height_mm
SQL;

    /**
     * Read one exact organization-owned machine.
     *
     * @return array{state:string,reason:string,projection:string,machine:array<string,mixed>|null}
     */
    public static function findForOrganization(int $machineId, ?OrganizationMembershipContext $context): array
    {
        if ($machineId <= 0) {
            return self::unavailable('machine_identity_invalid');
        }
        if (!self::usableContext($context)) {
            return self::unavailable('organization_context_unavailable');
        }

        try {
            $row = DB::fetchOne(
                'SELECT ' . self::MACHINE_PROJECTION . '
                 FROM machines m
                 WHERE m.id=? AND m.organization_id=?
                 LIMIT 1',
                [$machineId, $context->organizationId()]
            );
        } catch (\Throwable) {
            return self::unavailable('machine_catalog_unavailable');
        }

        if (!is_array($row)) {
            // Deliberately identical for missing, NULL-owned, and other-org rows.
            return self::unavailable('machine_not_available_in_organization');
        }

        return [
            'state' => 'available',
            'reason' => 'organization_admitted_machine',
            'projection' => self::PROJECTION,
            'machine' => $row,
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
     * @return array{state:string,reason:string,projection:string,machine:null}
     */
    private static function unavailable(string $reason): array
    {
        return [
            'state' => 'unavailable',
            'reason' => $reason,
            'projection' => self::PROJECTION,
            'machine' => null,
        ];
    }
}
