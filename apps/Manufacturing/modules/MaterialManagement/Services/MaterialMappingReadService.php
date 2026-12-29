<?php

declare(strict_types=1);

namespace Plugins\MaterialManagement\Services;

use App\Core\DB;

/**
 * Read-only MaterialManagement seam for Product-linked material mappings.
 *
 * materials/part_material_map have no organization column. This service never
 * infers material ownership: every row is admitted only through an
 * organization-owned Product and the master scope remains explicitly
 * unverified. It performs no schema initialization or inventory reads.
 */
final class MaterialMappingReadService
{
    private const REQUIRED_COLUMNS = [
        'part_material_map' => [
            'id', 'product_id', 'material_id', 'qty_per_part', 'usage_qty',
            'uom', 'usage_unit', 'scrap_pct', 'is_active', 'effective_from',
            'effective_to', 'sequence_no', 'is_primary',
        ],
        'materials' => [
            'id', 'material_number', 'material_code', 'material_name', 'uom',
            'unit', 'is_active',
        ],
        'products' => ['id', 'organization_id'],
    ];

    /** @return array<int,array<string,mixed>> */
    public static function forProduct(
        int $productId,
        int $organizationId,
        ?string $referenceDate = null,
        int $limit = 200
    ): array {
        if ($productId <= 0 || $organizationId <= 0 || !self::storageAvailable()) {
            return [];
        }
        $referenceDate = self::referenceDate($referenceDate);
        $limit = max(1, min(500, $limit));
        try {
            $rows = DB::fetchAll(
                'SELECT pm.id, pm.product_id, pm.material_id,
                        COALESCE(NULLIF(pm.qty_per_part, 0), pm.usage_qty, 0) AS qty_per_part,
                        COALESCE(NULLIF(pm.uom, \'\'), NULLIF(pm.usage_unit, \'\'),
                                 NULLIF(m.uom, \'\'), NULLIF(m.unit, \'\')) AS uom,
                        pm.scrap_pct, pm.is_active, m.is_active AS material_active,
                        pm.effective_from, pm.effective_to, pm.sequence_no, pm.is_primary,
                        COALESCE(NULLIF(m.material_number, \'\'), m.material_code) AS material_number,
                        m.material_name,
                        \'unverified_global_material_master\' AS material_master_scope
                 FROM part_material_map pm
                 INNER JOIN materials m ON m.id=pm.material_id
                 INNER JOIN products p ON p.id=pm.product_id AND p.organization_id=?
                 WHERE pm.product_id=? AND p.organization_id=?
                   AND pm.is_active=1 AND m.is_active=1
                   AND (pm.effective_from IS NULL OR pm.effective_from <= ?)
                   AND (pm.effective_to IS NULL OR pm.effective_to >= ?)
                 ORDER BY pm.is_primary DESC, pm.sequence_no ASC, pm.id ASC
                 LIMIT ?',
                [$organizationId, $productId, $organizationId, $referenceDate, $referenceDate, $limit]
            );
        } catch (\Throwable) {
            return [];
        }

        return array_map(static function (array $row) use ($referenceDate): array {
            $row['eligible'] = true;
            $row['reference_date'] = $referenceDate;
            $row['material_master_scope'] = 'unverified_global_material_master';
            return $row;
        }, $rows);
    }

    /**
     * Return the exact live mapping for display, including ineligible historical
     * references. Callers must check eligible before calculation or mutation.
     *
     * @return array<string,mixed>|null
     */
    public static function find(
        int $mappingId,
        int $productId,
        int $organizationId,
        ?string $referenceDate = null
    ): ?array {
        if ($mappingId <= 0 || $productId <= 0 || $organizationId <= 0 || !self::storageAvailable()) {
            return null;
        }
        $referenceDate = self::referenceDate($referenceDate);
        try {
            $row = DB::fetchOne(
                'SELECT pm.id, pm.product_id, pm.material_id,
                        COALESCE(NULLIF(pm.qty_per_part, 0), pm.usage_qty, 0) AS qty_per_part,
                        COALESCE(NULLIF(pm.uom, \'\'), NULLIF(pm.usage_unit, \'\'),
                                 NULLIF(m.uom, \'\'), NULLIF(m.unit, \'\')) AS uom,
                        pm.scrap_pct, pm.is_active, m.is_active AS material_active,
                        pm.effective_from, pm.effective_to, pm.sequence_no, pm.is_primary,
                        COALESCE(NULLIF(m.material_number, \'\'), m.material_code) AS material_number,
                        m.material_name,
                        \'unverified_global_material_master\' AS material_master_scope
                 FROM part_material_map pm
                 INNER JOIN materials m ON m.id=pm.material_id
                 INNER JOIN products p ON p.id=pm.product_id AND p.organization_id=?
                 WHERE pm.id=? AND pm.product_id=? AND p.organization_id=?
                 LIMIT 1',
                [$organizationId, $mappingId, $productId, $organizationId]
            );
        } catch (\Throwable) {
            return null;
        }
        if (!is_array($row)) {
            return null;
        }

        $from = trim((string)($row['effective_from'] ?? ''));
        $to = trim((string)($row['effective_to'] ?? ''));
        $row['eligible'] = (int)($row['is_active'] ?? 0) === 1
            && (int)($row['material_active'] ?? 0) === 1
            && ($from === '' || $from <= $referenceDate)
            && ($to === '' || $to >= $referenceDate);
        $row['reference_date'] = $referenceDate;
        $row['material_master_scope'] = 'unverified_global_material_master';
        return $row;
    }

    /**
     * Whether all tables/columns required by this read seam exist.
     *
     * This service never initializes schema: missing storage makes reads
     * unavailable ([]/null), preserving the no-inferred-ownership contract.
     */
    public static function storageAvailable(): bool
    {
        foreach (self::REQUIRED_COLUMNS as $table => $required) {
            if (!self::tableExists($table)) {
                return false;
            }
            $columns = self::columns($table);
            foreach ($required as $column) {
                if (!in_array($column, $columns, true)) {
                    return false;
                }
            }
        }
        return true;
    }

    /**
     * Strict Y-m-d reference date, defaulting to today for null/empty/malformed values.
     *
     * Malformed references degrade to today here because this is a read
     * projection, not a write admission decision.
     */
    private static function referenceDate(mixed $value): string
    {
        if ($value === null || $value === '') {
            return date('Y-m-d');
        }
        if (!is_string($value)
            || preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1
            || !\DateTimeImmutable::createFromFormat('!Y-m-d', $value)
            || \DateTimeImmutable::createFromFormat('!Y-m-d', $value)->format('Y-m-d') !== $value) {
            return date('Y-m-d');
        }
        return $value;
    }

    /** Fail-closed table probe; lookup errors are treated as "absent". */
    private static function tableExists(string $table): bool
    {
        try {
            return DB::fetchOne("SHOW TABLES LIKE '" . $table . "'") !== null;
        } catch (\Throwable) {
            return false;
        }
    }

    /** @return array<int,string> */
    private static function columns(string $table): array
    {
        try {
            $rows = DB::fetchAll('SHOW COLUMNS FROM `' . $table . '`');
        } catch (\Throwable) {
            return [];
        }
        $columns = [];
        foreach ($rows as $row) {
            $columns[] = strtolower(trim((string)($row['Field'] ?? '')));
        }
        return $columns;
    }
}
