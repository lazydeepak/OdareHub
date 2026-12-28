<?php

declare(strict_types=1);

namespace Plugins\Products\Services;

use App\Core\DB;
use Apps\Platform\Services\OrganizationMembershipContext;

/**
 * Products-owned organization-scoped read seam — the Product Catalog
 * read contract (Pass 225, ownership map).
 *
 * Ownership terms: Manufacturing owns the `products` master and every
 * subordinate extension (part_molds + mold revisions, part_machine_map,
 * part_material_map, BOM/routing, execution records). Independent Apps
 * consume catalog data only through this seam and must tolerate
 * unavailable evidence when Manufacturing is absent. The single
 * documented exception is `activeProductOptions()` for admin-gated
 * label/stock utilities. Catalog extraction to a shared owner remains
 * trigger-based (a second real consumer); master IDs are stable and
 * subordinate tables stay Manufacturing-owned regardless.
 *
 * Callers must already hold an opaque, membership-validated context. This
 * service does not resolve request organization IDs and does not offer an
 * unrestricted Product read fallback.
 */
final class ProductReadService
{
    /**
     * @return array<string,mixed>|null
     */
    public static function findById(
        int $productId,
        OrganizationMembershipContext $context
    ): ?array {
        if ($productId <= 0) {
            return null;
        }

        return DB::fetchOne(
            'SELECT * FROM products
             WHERE id=? AND organization_id=?
             LIMIT 1',
            [$productId, $context->organizationId()]
        );
    }

    /**
     * Bounded active-product option list for admin label/stock
     * utilities (QRCode module). This is the one deliberately
     * unscoped read on this seam: callers must already sit behind an
     * admin gate (the QRCode routes require admin), and the result is
     * display options only (id, parts_name, parts_number) — never a
     * substitute for the organization-scoped reads above. Returns []
     * when the products table is unavailable.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function activeProductOptions(): array
    {
        try {
            return DB::fetchAll(
                'SELECT id, parts_name, parts_number FROM products WHERE is_active = 1 ORDER BY parts_name ASC LIMIT 1000'
            ) ?: [];
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return array<string,mixed>|null
     */
    public static function findByPartNumber(
        string $partNumber,
        OrganizationMembershipContext $context
    ): ?array {
        $partNumber = trim($partNumber);
        if ($partNumber === '') {
            return null;
        }

        return DB::fetchOne(
            'SELECT * FROM products
             WHERE parts_number=? AND organization_id=?
             LIMIT 1',
            [$partNumber, $context->organizationId()]
        );
    }

    /**
     * Resolve the QR identity while keeping both supplied identifiers
     * consistent when both are present.
     *
     * @return array<string,mixed>|null
     */
    public static function findByQrIdentity(
        int $productId,
        string $partNumber,
        OrganizationMembershipContext $context
    ): ?array {
        $partNumber = trim($partNumber);
        if ($productId > 0 && $partNumber !== '') {
            $product = self::findById($productId, $context);
            return $product !== null
                && (string)($product['parts_number'] ?? '') === $partNumber
                ? $product
                : null;
        }

        if ($productId > 0) {
            return self::findById($productId, $context);
        }

        return self::findByPartNumber($partNumber, $context);
    }
}
