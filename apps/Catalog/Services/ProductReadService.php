<?php

declare(strict_types=1);

namespace Apps\Catalog\Services;

use App\Core\DB;
use Apps\Platform\Services\OrganizationMembershipContext;

/**
 * Products-owned organization-scoped read seam — the Product Catalog
 * read contract (Pass 225, ownership map).
 *
 * Ownership terms (Pass 231): the Catalog App owns the `products`
 * master. Manufacturing-specific subordinate extensions stay
 * Manufacturing-owned (part_molds + mold revisions, part_machine_map,
 * part_material_map, BOM/routing, execution records). Independent Apps
 * (Manufacturing, Procurement, Platform/QRCode) consume catalog data
 * only through this seam and must tolerate unavailable evidence when
 * the Catalog App or its table is absent. Documented admin-utility
 * exceptions (admin-gated callers only): `activeProductOptions()`,
 * `findAnyById()`, `findAnyByPartNumber()`, `adminLabelsByIds()`.
 * Master IDs are stable; subordinate tables stay Manufacturing-owned
 * regardless of this transfer.
 *
 * Callers must already hold an opaque, membership-validated context. This
 * service does not resolve request organization IDs and does not offer an
 * unrestricted Product read fallback.
 */
class ProductReadService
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
     * Batch display labels for report consumers in another App
     * (Pass 227): id => {parts_number, parts_name} for products in the
     * given organization (legacy unscoped NULL-organization products
     * included, matching prior report-join behavior). Cross-
     * organization products are never disclosed. Returns [] when the
     * products table is unavailable.
     *
     * @param array<int,int> $productIds
     * @return array<int,array{parts_number:mixed,parts_name:mixed}>
     */
    public static function labelsByIds(array $productIds, int $organizationId): array
    {
        $ids = [];
        foreach ($productIds as $productId) {
            $productId = (int)$productId;
            if ($productId > 0) {
                $ids[$productId] = true;
            }
        }
        if ($ids === [] || $organizationId <= 0) {
            return [];
        }
        try {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $rows = DB::fetchAll(
                "SELECT id, parts_number, parts_name FROM products
                 WHERE id IN ({$placeholders})
                   AND (organization_id = ? OR organization_id IS NULL)",
                [...array_keys($ids), $organizationId]
            ) ?: [];
        } catch (\Throwable) {
            return [];
        }
        $labels = [];
        foreach ($rows as $row) {
            if (is_array($row) && isset($row['id'])) {
                $labels[(int)$row['id']] = [
                    'parts_number' => $row['parts_number'] ?? null,
                    'parts_name' => $row['parts_name'] ?? null,
                ];
            }
        }
        return $labels;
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

    /**
     * Admin-utility lookup by id (Pass 231; QRCode label workflows).
     * Deliberately unscoped like activeProductOptions(): callers must
     * sit behind the QRCode admin gate. Returns null when unavailable.
     *
     * @return array<string,mixed>|null
     */
    public static function findAnyById(int $productId): ?array
    {
        if ($productId <= 0) {
            return null;
        }
        try {
            return DB::fetchOne('SELECT * FROM products WHERE id=? LIMIT 1', [$productId]);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Admin-utility lookup by part number (Pass 231; QRCode label
     * workflows). Same admin-gate precondition as findAnyById().
     *
     * @return array<string,mixed>|null
     */
    public static function findAnyByPartNumber(string $partNumber): ?array
    {
        $partNumber = trim($partNumber);
        if ($partNumber === '') {
            return null;
        }
        try {
            return DB::fetchOne('SELECT * FROM products WHERE parts_number=? LIMIT 1', [$partNumber]);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Admin-utility lookup by part name (Pass 313; Shell data-exchange
     * import identity resolution). Same admin-gate precondition and
     * unscoped semantics as findAnyByPartNumber().
     *
     * @return array<string,mixed>|null
     */
    public static function findAnyByName(string $partName): ?array
    {
        $partName = trim($partName);
        if ($partName === '') {
            return null;
        }
        try {
            return DB::fetchOne('SELECT * FROM products WHERE parts_name=? LIMIT 1', [$partName]);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Admin-utility batch labels without organization scoping
     * (Pass 231; QRCode stock history). Same admin-gate precondition.
     *
     * @param array<int,int> $productIds
     * @return array<int,array{parts_number:mixed,parts_name:mixed}>
     */
    public static function adminLabelsByIds(array $productIds): array
    {
        $ids = [];
        foreach ($productIds as $productId) {
            $productId = (int)$productId;
            if ($productId > 0) {
                $ids[$productId] = true;
            }
        }
        if ($ids === []) {
            return [];
        }
        try {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $rows = DB::fetchAll(
                "SELECT id, parts_number, parts_name FROM products WHERE id IN ({$placeholders})",
                array_keys($ids)
            ) ?: [];
        } catch (\Throwable) {
            return [];
        }
        $labels = [];
        foreach ($rows as $row) {
            if (is_array($row) && isset($row['id'])) {
                $labels[(int)$row['id']] = [
                    'parts_number' => $row['parts_number'] ?? null,
                    'parts_name' => $row['parts_name'] ?? null,
                ];
            }
        }
        return $labels;
    }

    /**
     * Entry-form product options for an actor scope (Pass 256):
     * organization predicate (member orgs plus legacy NULL-owned)
     * intersected with assignment part scope, mirroring the former
     * Shell Work Entry loader SQL verbatim.
     *
     * @param array<int,int> $organizationIds
     * @param array<int,int> $scopeIds
     * @return array<int,array<string,mixed>>
     */
    public static function optionsForScope(array $organizationIds, array $scopeIds): array
    {
        $orgIds = [];
        foreach ($organizationIds as $organizationId) {
            $organizationId = (int)$organizationId;
            if ($organizationId > 0) {
                $orgIds[] = $organizationId;
            }
        }
        $params = [];
        if ($orgIds === []) {
            $orgSql = '(organization_id IS NULL)';
        } else {
            $orgSql = '(organization_id IN (' . implode(',', array_fill(0, count($orgIds), '?')) . ') OR organization_id IS NULL)';
            $params = $orgIds;
        }
        $ids = [];
        foreach ($scopeIds as $scopeId) {
            $scopeId = (int)$scopeId;
            if ($scopeId > 0) {
                $ids[] = $scopeId;
            }
        }
        $sql = $orgSql;
        if ($ids !== []) {
            $sql .= ' AND id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')';
            $params = array_merge($params, $ids);
        }
        try {
            return DB::fetchAll(
                'SELECT id, parts_name, parts_number FROM products WHERE ' . $sql . ' ORDER BY parts_name, parts_number LIMIT 300',
                $params
            ) ?: [];
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Active product count for catalog home/admin surfaces, or null
     * when the products table is unavailable (Pass 231).
     */
    public static function countActiveProducts(): ?int
    {
        try {
            $row = DB::fetchOne('SELECT COUNT(*) AS n FROM products WHERE is_active = 1') ?: [];
            return isset($row['n']) ? (int)$row['n'] : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
