<?php
declare(strict_types=1);

namespace Apps\Manufacturing\Modules\Bom;

use App\Core\DB;

/**
 * Bounded, non-mutating BOM reference read for one organization-owned Product.
 *
 * BOM component item references are not material identities. This service does
 * not initialize schema, mutate BOMs, or feed BOM quantities into IPM material
 * calculations.
 */
final class BomReadService
{
    private const MAX_LINES = 200;

    /** @return array<string,mixed> */
    public static function forProduct(int $productId, int $organizationId): array
    {
        $unavailable = static fn (string $reason): array => [
            'available' => false,
            'status' => $reason,
            'bom' => null,
            'lines' => [],
            'truncated' => false,
            'material_identity_status' => 'unverified',
        ];
        if ($productId <= 0 || $organizationId <= 0 || !self::storageAvailable()) {
            return $unavailable('bom_storage_unavailable');
        }

        try {
            $product = DB::fetchOne(
                'SELECT item_ref FROM products WHERE id=? AND organization_id=? LIMIT 1',
                [$productId, $organizationId]
            );
            if (!is_array($product) || (int)($product['item_ref'] ?? 0) <= 0) {
                return $unavailable('product_item_reference_unavailable');
            }
            $itemRef = (int)$product['item_ref'];
            $bom = DB::fetchOne(
                "SELECT b.id, b.finished_item_ref, b.version, b.revision, b.status,
                        b.notes, b.created_at, b.updated_at
                 FROM manufacturing_bom b
                 INNER JOIN products p ON p.item_ref=b.finished_item_ref
                 WHERE p.id=? AND p.organization_id=? AND b.status='released'
                 ORDER BY b.revision DESC, b.id DESC
                 LIMIT 1",
                [$productId, $organizationId]
            );
            if (!is_array($bom)) {
                return $unavailable('released_bom_unavailable');
            }
            $rows = DB::fetchAll(
                'SELECT id, bom_id, component_item_ref, quantity, unit, sequence
                 FROM manufacturing_bom_line
                 WHERE bom_id=?
                 ORDER BY sequence ASC, id ASC
                 LIMIT ?',
                [(int)$bom['id'], self::MAX_LINES + 1]
            );
        } catch (\Throwable) {
            return $unavailable('bom_storage_unavailable');
        }

        $truncated = count($rows) > self::MAX_LINES;
        if ($truncated) {
            array_pop($rows);
        }
        return [
            'available' => true,
            'status' => 'available',
            'product_item_ref' => $itemRef,
            'bom' => $bom,
            'lines' => array_values($rows),
            'truncated' => $truncated,
            'material_identity_status' => 'unverified',
        ];
    }

    private static function storageAvailable(): bool
    {
        $required = [
            'products' => ['id', 'organization_id', 'item_ref'],
            'manufacturing_bom' => [
                'id', 'finished_item_ref', 'version', 'revision', 'status',
                'notes', 'created_at', 'updated_at',
            ],
            'manufacturing_bom_line' => [
                'id', 'bom_id', 'component_item_ref', 'quantity', 'unit', 'sequence',
            ],
        ];
        foreach ($required as $table => $columns) {
            if (!self::tableExists($table)) {
                return false;
            }
            $present = self::columns($table);
            foreach ($columns as $column) {
                if (!in_array($column, $present, true)) {
                    return false;
                }
            }
        }
        return true;
    }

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
