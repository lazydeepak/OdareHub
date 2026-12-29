<?php

declare(strict_types=1);

namespace Apps\Catalog\Services;

use App\Core\DB;
use Apps\Platform\Services\OrganizationMembershipContext;

/**
 * Catalog-owned product-master write boundary (Pass 232).
 *
 * Creation/import require opaque Platform organization context
 * evidence (raw request organization ids are never ownership proof).
 * Update/delete/lifecycle writes are id-based to preserve the
 * semantics the Manufacturing ProductsController applied (caller
 * retains lead/lifecycle assertions); when a context is supplied
 * and the product carries a different organization, the write is
 * refused so foreign-organization masters stay protected.
 * Manufacturing subordinate extensions (molds, maps, BOM, execution)
 * are never written through this service.
 */
class ProductWriteService
{
    /**
     * Insert one new product atomically with its verified owner.
     *
     * @param array<string,mixed> $columns
     */
    public static function create(array $columns, OrganizationMembershipContext $context): int
    {
        $conn = DB::conn();
        $conn->begin_transaction();
        try {
            $id = self::insert($columns, $context);
            $conn->commit();
            return $id;
        } catch (\Throwable $e) {
            $conn->rollback();
            throw $e;
        }
    }

    /**
     * Insert or update one import row inside the caller's transaction.
     * Existing NULL-owned or differently owned products are never claimed.
     *
     * @param array<string,mixed> $columns
     */
    public static function upsertOwned(array $columns, OrganizationMembershipContext $context): int
    {
        $organizationId = $context->organizationId();
        $partsNumber = trim((string)($columns['parts_number'] ?? ''));
        if ($partsNumber === '') {
            throw new \InvalidArgumentException('Product parts number is required.');
        }

        $existing = DB::fetchOne(
            'SELECT id, organization_id FROM products WHERE parts_number=? LIMIT 1 FOR UPDATE',
            [$partsNumber]
        );
        if (is_array($existing)) {
            if ((int)($existing['organization_id'] ?? 0) !== $organizationId) {
                throw new \RuntimeException('Product ownership conflict for parts number: ' . $partsNumber);
            }

            $updates = self::filteredColumns($columns, false);
            unset($updates['parts_number']);
            if ($updates !== []) {
                $set = [];
                $params = [];
                foreach ($updates as $field => $value) {
                    $set[] = self::quoteField($field) . '=?';
                    $params[] = $value;
                }
                $params[] = (int)$existing['id'];
                DB::query(
                    'UPDATE products SET ' . implode(', ', $set) . ', updated_at=NOW() WHERE id=? LIMIT 1',
                    $params
                );
            }
            return (int)$existing['id'];
        }

        return self::insert($columns, $context);
    }

    /**
     * Update master fields by id. When a context is supplied, a
     * product owned by another organization is refused; legacy
     * NULL-owned products remain writable (prior behavior).
     *
     * @param array<string,mixed> $columns
     */
    public static function updateById(int $productId, array $columns, ?OrganizationMembershipContext $context = null): bool
    {
        if ($productId <= 0) {
            return false;
        }
        self::assertContextOwnsProduct($productId, $context);
        $updates = self::filteredColumns($columns, false);
        if (array_key_exists('parts_number', $columns)) {
            $updates['parts_number'] = $columns['parts_number'];
        }
        unset($updates['organization_id']);
        if ($updates === []) {
            return false;
        }
        $set = [];
        $params = [];
        foreach ($updates as $field => $value) {
            $set[] = self::quoteField($field) . '=?';
            $params[] = $value;
        }
        $params[] = $productId;
        DB::query('UPDATE products SET ' . implode(', ', $set) . ', updated_at=NOW() WHERE id=? LIMIT 1', $params);
        return true;
    }

    /**
     * Delete one product master row by id.
     *
     * False for non-positive ids (no query). With a membership context,
     * ownership is asserted first (foreign-owned throws; legacy NULL-org
     * rows pass, matching update semantics); a null context is the
     * trusted-caller path and must be gated by the caller.
     *
     * @throws \RuntimeException When a supplied context does not own the product (or it does not exist).
     */
    public static function deleteById(int $productId, ?OrganizationMembershipContext $context = null): bool
    {
        if ($productId <= 0) {
            return false;
        }
        self::assertContextOwnsProduct($productId, $context);
        DB::query('DELETE FROM products WHERE id=? LIMIT 1', [$productId]);
        return true;
    }

    /**
     * Activate/deactivate one product by id.
     *
     * False for non-positive or missing products. With a context,
     * ownership is asserted first (foreign-owned throws; legacy NULL-org
     * passes); a null context is trusted-caller only.
     */
    public static function setActiveStateById(int $productId, bool $isActive, ?OrganizationMembershipContext $context = null): bool
    {
        if ($productId <= 0) {
            return false;
        }
        self::assertContextOwnsProduct($productId, $context);
        if (!DB::fetchOne('SELECT id FROM products WHERE id=? LIMIT 1', [$productId])) {
            return false;
        }
        DB::query('UPDATE products SET is_active=?, updated_at=NOW() WHERE id=? LIMIT 1', [$isActive ? 1 : 0, $productId]);
        return true;
    }

    /**
     * Manufacturing machine-assignment designation (compatibility
     * semantics owned by Manufacturing; the master write itself is
     * Catalog-owned). Null clears the assignment.
     */
    public static function setActiveMachineById(int $productId, ?int $machineId): bool
    {
        if ($productId <= 0) {
            return false;
        }
        DB::query('UPDATE products SET active_machine_id=?, updated_at=NOW() WHERE id=? LIMIT 1', [
            $machineId !== null && $machineId > 0 ? $machineId : null,
            $productId,
        ]);
        return true;
    }

    /**
     * Ownership guard for id-based writes: null context means trusted caller (no check).
     *
     * With a context, a missing product throws not-found and a
     * foreign-owned product (organization_id != 0 and != context org)
     * throws; legacy NULL/0-org products pass for pre-org compatibility.
     */
    private static function assertContextOwnsProduct(int $productId, ?OrganizationMembershipContext $context): void
    {
        if ($context === null) {
            return;
        }
        $row = DB::fetchOne('SELECT organization_id FROM products WHERE id=? LIMIT 1', [$productId]);
        if (!is_array($row)) {
            throw new \RuntimeException('Product not found.');
        }
        $owner = (int)($row['organization_id'] ?? 0);
        if ($owner !== 0 && $owner !== $context->organizationId()) {
            throw new \RuntimeException('Product belongs to another organization.');
        }
    }

    /**
     * @param array<string,mixed> $columns
     */
    private static function insert(array $columns, OrganizationMembershipContext $context): int
    {
        $columns = self::filteredColumns($columns, true);
        $columns['organization_id'] = $context->organizationId();
        $fields = array_keys($columns);
        $quotedFields = array_map([self::class, 'quoteField'], $fields);
        $placeholders = implode(', ', array_fill(0, count($fields), '?'));
        DB::query(
            'INSERT INTO products (' . implode(', ', $quotedFields) . ') VALUES (' . $placeholders . ')',
            array_values($columns)
        );
        $id = (int)DB::conn()->insert_id;
        if ($id <= 0) {
            throw new \RuntimeException('Product insert did not return a valid identity.');
        }
        return $id;
    }

    /**
     * @param array<string,mixed> $columns
     * @return array<string,mixed>
     */
    private static function filteredColumns(array $columns, bool $includePartsNumber): array
    {
        $allowed = [
            'parts_name', 'parts_number', 'model', 'producer', 'lead', 'cycle_time',
            'qc_time_per_item', 'notes', 'is_active', 'supply_mode', 'fulfillment_mode',
            'requires_ipm_qc', 'default_supplier', 'stocked_at_ipm',
            'default_procurement_lead_days', 'default_supply_note', 'requires_assembly',
            'requires_processing', 'dispatch_mode', 'dispatch_as_is', 'activity_type',
            'essential_stock_qty', 'planning_window_days', 'max_buffer_qty',
            'safety_stock_qty', 'active_machine_id', 'qty_per_case', 'case_spec',
            'case_type', 'default_case_number', 'cases_per_pallet', 'production_source',
            'requires_qc', 'delivery_flow',
        ];
        $result = [];
        foreach ($allowed as $field) {
            if ($field === 'parts_number' && !$includePartsNumber) {
                continue;
            }
            if (array_key_exists($field, $columns)) {
                $result[$field] = $columns[$field];
            }
        }
        if ($includePartsNumber) {
            if (!array_key_exists('parts_name', $result)) {
                throw new \InvalidArgumentException('Product identity fields are required.');
            }
            if (!array_key_exists('parts_number', $result)) {
                throw new \InvalidArgumentException('Product parts number is required.');
            }
        } elseif ($result === []) {
            throw new \InvalidArgumentException('Product identity fields are required.');
        }
        return $result;
    }

    /** Quote the reserved `lead` column name; all other allowlisted fields are plain identifiers. */
    private static function quoteField(string $field): string
    {
        return $field === 'lead' ? '`lead`' : $field;
    }
}
