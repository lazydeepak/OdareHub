<?php
declare(strict_types=1);

namespace Plugins\Products\Services;

use Apps\Platform\Services\OrganizationMembershipContext;

require_once APP_ROOT . '/apps/Platform/Services/OrganizationMembershipContext.php';

/**
 * Products-owned, organization-scoped mold projection for future Part 360 use.
 *
 * This service is intentionally not connected to the Part 360 controller.
 * Every read requires opaque Platform membership evidence and applies both
 * Product and mold ownership predicates in SQL. NULL-owned legacy molds never
 * enter this projection.
 */
final class PartMoldScopedReadService
{
    private const MOLD_COLUMNS = 'm.id,
        m.product_id,
        m.organization_id,
        m.mold_code,
        m.mold_name,
        m.cavity_count,
        m.is_family_mold,
        m.tool_weight_kg,
        m.mold_width_mm,
        m.mold_height_mm,
        m.mold_thickness_mm,
        m.min_clamp_ton_required,
        m.min_shot_g_required,
        m.runner_type,
        m.cycle_time_sec,
        m.preferred_machine_group,
        m.preferred_machine_type,
        m.status,
        m.notes,
        m.created_at,
        m.updated_at';

    /**
     * @return array<int,array<string,mixed>>
     */
    public static function listForProduct(
        int $productId,
        ?OrganizationMembershipContext $context
    ): array {
        if ($productId <= 0 || !$context instanceof OrganizationMembershipContext
            || $context->organizationId() <= 0
        ) {
            return [];
        }

        try {
            return \App\Core\DB::fetchAll(
                'SELECT '
                     . self::MOLD_COLUMNS . ',
                     p.parts_name AS product_parts_name,
                     p.parts_number AS product_parts_number
                 FROM part_molds m
                 INNER JOIN products p
                     ON p.id = m.product_id
                    AND p.organization_id = m.organization_id
                 WHERE m.product_id = ?
                   AND p.id = ?
                   AND m.organization_id = ?
                   AND p.organization_id = ?
                 ORDER BY
                     CASE LOWER(m.status)
                         WHEN \'active\' THEN 0
                         WHEN \'standby\' THEN 1
                         ELSE 2
                     END,
                     m.mold_code ASC,
                     m.id ASC',
                [
                    $productId,
                    $productId,
                    $context->organizationId(),
                    $context->organizationId(),
                ]
            );
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Resolve one canonical mold identity only when its Product relationship
     * and both authoritative organization owners match the context.
     *
     * @return array<string,mixed>|null
     */
    public static function findForProduct(
        int $productId,
        int $moldId,
        ?OrganizationMembershipContext $context
    ): ?array {
        if ($productId <= 0 || $moldId <= 0
            || !$context instanceof OrganizationMembershipContext
            || $context->organizationId() <= 0
        ) {
            return null;
        }

        try {
            return \App\Core\DB::fetchOne(
                'SELECT '
                     . self::MOLD_COLUMNS . ',
                     p.parts_name AS product_parts_name,
                     p.parts_number AS product_parts_number
                 FROM part_molds m
                 INNER JOIN products p
                     ON p.id = m.product_id
                    AND p.organization_id = m.organization_id
                 WHERE m.id = ?
                   AND m.product_id = ?
                   AND p.id = ?
                   AND m.organization_id = ?
                   AND p.organization_id = ?
                 LIMIT 1',
                [
                    $moldId,
                    $productId,
                    $productId,
                    $context->organizationId(),
                    $context->organizationId(),
                ]
            );
        } catch (\Throwable) {
            return null;
        }
    }
}
