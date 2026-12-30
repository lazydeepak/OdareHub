<?php

declare(strict_types=1);

namespace Plugins\Ledger\Services;

use App\Core\DB;
use Plugins\Ledger\LedgerMaintenance;

/**
 * Physical stock cycle counting (Pass 464 slice 1): count documents and
 * lines scoped by organization/product/location, frozen expected
 * quantities with per-line ledger-max-id watermarks, maker≠approver and
 * maker≠poster separation, stale-count rejection, and idempotent
 * per-line ADJUST posting through LedgerMutationService. Administrator
 * surfaces only in this slice; granular count/approve capabilities are
 * recorded for a later authorization decision and are not provisioned
 * here. The Unlocated legacy bucket is counted explicitly via a NULL
 * count location.
 */
final class StockCountService
{
    /**
     * @param array<string,mixed> $input organization_id, location_id (optional), reference_no (optional)
     * @param array<string,mixed> $actor authenticated actor row
     */
    public static function createCount(array $input, array $actor): int
    {
        LedgerMaintenance::ensureSchema();

        $organizationId = (int)($input['organization_id'] ?? 0);
        $locationRaw = trim((string)($input['location_id'] ?? ''));
        $locationId = $locationRaw === '' ? null : (int)$locationRaw;
        if ($organizationId <= 0) {
            throw new \InvalidArgumentException('Count organization is required.');
        }
        if ($locationRaw !== '' && $locationId !== null && $locationId <= 0) {
            throw new \InvalidArgumentException('Count location is invalid.');
        }
        self::assertActorInOrganization($actor, $organizationId);
        if ($locationId !== null) {
            self::assertUsableLocation($locationId, $organizationId);
        }

        // Blind mode (Pass 492): selected at creation, persisted, immutable.
        // Normalized strictly server-side; default remains visible (0).
        $isBlind = in_array($input['is_blind'] ?? 0, [1, '1', true, 'true', 'on'], true) ? 1 : 0;
        DB::query(
            'INSERT INTO stock_counts (organization_id, location_id, is_blind, status, reference_no, created_by) VALUES (?, ?, ?, ?, ?, ?)',
            [$organizationId, $locationId, $isBlind, 'draft', self::nullIfBlank((string)($input['reference_no'] ?? '')), self::actorLabel($actor)]
        );
        return (int)DB::conn()->insert_id;
    }

    /**
     * Freeze expected quantities: locks every in-scope product in
     * ascending id order and snapshots its scoped balance + scoped
     * ledger max id. Products with no scoped ledger activity get no
     * line until capture adds one (expected = current scoped balance).
     *
     * @param array<string,mixed> $actor
     */
    public static function startCount(int $countId, array $actor): void
    {
        LedgerMaintenance::ensureSchema();

        $count = DB::fetchOne('SELECT * FROM stock_counts WHERE id=? LIMIT 1', [$countId]);
        if (!is_array($count)) {
            throw new \RuntimeException('Stock count was not found.');
        }
        self::assertActorInOrganization($actor, (int)$count['organization_id']);
        if (($count['status'] ?? '') !== 'draft') {
            throw new \RuntimeException('Stock count is not in a draft state.');
        }

        $db = DB::conn();
        if (!$db->begin_transaction()) {
            throw new \RuntimeException('Could not begin the stock count snapshot transaction.');
        }
        try {
            $locked = DB::fetchOne('SELECT * FROM stock_counts WHERE id=? LIMIT 1 FOR UPDATE', [$countId]);
            if (!is_array($locked) || ($locked['status'] ?? '') !== 'draft') {
                throw new \RuntimeException('Stock count is not in a draft state.');
            }
            $locationId = $locked['location_id'] === null ? null : (int)$locked['location_id'];
            $productIds = array_map(
                static fn (array $row): int => (int)$row['product_id'],
                DB::fetchAll(
                    'SELECT DISTINCT product_id FROM stock_ledger_entries WHERE product_id IN (SELECT id FROM products WHERE organization_id = ?) ORDER BY product_id ASC',
                    [(int)$locked['organization_id']]
                ) ?: []
            );
            foreach ($productIds as $productId) {
                DB::fetchOne('SELECT id FROM products WHERE id=? LIMIT 1 FOR UPDATE', [$productId]);
                [$expected, $maxId] = self::scopedSnapshot($productId, $locationId);
                DB::query(
                    'INSERT INTO stock_count_lines (count_id, product_id, expected_qty, snapshot_ledger_max_id) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE expected_qty=VALUES(expected_qty), snapshot_ledger_max_id=VALUES(snapshot_ledger_max_id)',
                    [$countId, $productId, $expected, $maxId]
                );
            }
            DB::query("UPDATE stock_counts SET status='counting' WHERE id=?", [$countId]);
            if (!$db->commit()) {
                throw new \RuntimeException('Could not commit the stock count snapshot transaction.');
            }
        } catch (\Throwable $e) {
            try {
                $db->rollback();
            } catch (\Throwable) {
            }
            throw $e;
        }
    }

    /**
     * Capture a physical quantity for one line (counting state only).
     * A product absent from the snapshot is added with its current
     * scoped balance/max-id as the frozen expectation.
     *
     * @param array<string,mixed> $actor
     */
    public static function captureLine(int $countId, int $productId, float $countedQty, array $actor): void
    {
        LedgerMaintenance::ensureSchema();

        if ($countedQty < 0) {
            throw new \InvalidArgumentException('Counted quantity cannot be negative.');
        }
        $count = DB::fetchOne('SELECT * FROM stock_counts WHERE id=? LIMIT 1', [$countId]);
        if (!is_array($count) || ($count['status'] ?? '') !== 'counting') {
            throw new \RuntimeException('Stock count is not in a counting state.');
        }
        self::assertActorInOrganization($actor, (int)$count['organization_id']);
        // Blind counts (Pass 492): only the creator may capture, so no
        // reviewer who has seen expected quantities can recapture blind.
        if ((int)($count['is_blind'] ?? 0) === 1 && self::actorLabel($actor) !== (string)($count['created_by'] ?? '')) {
            throw new \RuntimeException('Only the count creator may capture quantities on a blind count.');
        }
        $product = DB::fetchOne('SELECT id, organization_id FROM products WHERE id=? LIMIT 1', [$productId]);
        if (!is_array($product) || (int)($product['organization_id'] ?? 0) !== (int)$count['organization_id']) {
            throw new \RuntimeException('Counted product does not belong to the count organization.');
        }
        $locationId = $count['location_id'] === null ? null : (int)$count['location_id'];
        $existing = DB::fetchOne('SELECT id FROM stock_count_lines WHERE count_id=? AND product_id=? LIMIT 1', [$countId, $productId]);
        if ($existing === null) {
            [$expected, $maxId] = self::scopedSnapshot($productId, $locationId);
            DB::query(
                'INSERT INTO stock_count_lines (count_id, product_id, expected_qty, counted_qty, snapshot_ledger_max_id) VALUES (?, ?, ?, ?, ?)',
                [$countId, $productId, $expected, round($countedQty, 2), $maxId]
            );
            return;
        }
        DB::query('UPDATE stock_count_lines SET counted_qty=? WHERE count_id=? AND product_id=?', [round($countedQty, 2), $countId, $productId]);
    }

    /** @param array<string,mixed> $actor */
    public static function submitForReview(int $countId, array $actor): void
    {
        LedgerMaintenance::ensureSchema();
        $count = DB::fetchOne('SELECT * FROM stock_counts WHERE id=? LIMIT 1', [$countId]);
        if (!is_array($count) || ($count['status'] ?? '') !== 'counting') {
            throw new \RuntimeException('Stock count is not in a counting state.');
        }
        self::assertActorInOrganization($actor, (int)$count['organization_id']);
        $uncounted = (int)(DB::fetchOne('SELECT COUNT(*) AS c FROM stock_count_lines WHERE count_id=? AND counted_qty IS NULL', [$countId])['c'] ?? 0);
        $total = (int)(DB::fetchOne('SELECT COUNT(*) AS c FROM stock_count_lines WHERE count_id=?', [$countId])['c'] ?? 0);
        if ($total === 0 || $uncounted > 0) {
            throw new \RuntimeException('Every count line requires a physical quantity before review.');
        }
        DB::query("UPDATE stock_counts SET status='review', submitted_by=? WHERE id=?", [self::actorLabel($actor), $countId]);
    }

    /** @param array<string,mixed> $actor */
    public static function approve(int $countId, array $actor): void
    {
        LedgerMaintenance::ensureSchema();
        $count = DB::fetchOne('SELECT * FROM stock_counts WHERE id=? LIMIT 1', [$countId]);
        if (!is_array($count) || ($count['status'] ?? '') !== 'review') {
            throw new \RuntimeException('Stock count is not in a review state.');
        }
        self::assertActorInOrganization($actor, (int)$count['organization_id']);
        if (self::actorLabel($actor) === (string)($count['created_by'] ?? '')) {
            throw new \RuntimeException('The count creator cannot approve their own count.');
        }
        DB::query("UPDATE stock_counts SET status='approved', approved_by=? WHERE id=?", [self::actorLabel($actor), $countId]);
    }

    /** @param array<string,mixed> $actor */
    public static function reject(int $countId, array $actor, string $reason): void
    {
        LedgerMaintenance::ensureSchema();
        $count = DB::fetchOne('SELECT * FROM stock_counts WHERE id=? LIMIT 1', [$countId]);
        if (!is_array($count) || ($count['status'] ?? '') !== 'review') {
            throw new \RuntimeException('Stock count is not in a review state.');
        }
        self::assertActorInOrganization($actor, (int)$count['organization_id']);
        DB::query(
            "UPDATE stock_counts SET status='counting', review_note=? WHERE id=?",
            [self::nullIfBlank($reason), $countId]
        );
    }

    /** @param array<string,mixed> $actor */
    public static function cancel(int $countId, array $actor): void
    {
        LedgerMaintenance::ensureSchema();
        $count = DB::fetchOne('SELECT * FROM stock_counts WHERE id=? LIMIT 1', [$countId]);
        if (!is_array($count)) {
            throw new \RuntimeException('Stock count was not found.');
        }
        self::assertActorInOrganization($actor, (int)$count['organization_id']);
        if (in_array((string)($count['status'] ?? ''), ['approved', 'posted'], true)) {
            throw new \RuntimeException('Approved or posted stock counts cannot be cancelled.');
        }
        DB::query("UPDATE stock_counts SET status='cancelled' WHERE id=?", [$countId]);
    }

    /**
     * Post approved adjustments atomically: products are locked in
     * ascending id order, every line is staleness-checked against its
     * frozen watermark inside the lock, and varied lines post one
     * ADJUST movement each under (StockCounts, line_id, ADJUST).
     * Any failure rolls back the whole count.
     *
     * @param array<string,mixed> $actor
     * @return array{posted:bool,replayed:bool,count_id:int,adjustments:int}
     */
    public static function postCount(int $countId, array $actor): array
    {
        LedgerMaintenance::ensureSchema();

        $discovered = DB::fetchOne('SELECT organization_id FROM stock_counts WHERE id=? LIMIT 1', [$countId]);
        if (!is_array($discovered)) {
            throw new \RuntimeException('Stock count was not found.');
        }
        self::assertActorInOrganization($actor, (int)$discovered['organization_id']);

        $db = DB::conn();
        if (!$db->begin_transaction()) {
            throw new \RuntimeException('Could not begin the stock count posting transaction.');
        }
        try {
            $count = DB::fetchOne('SELECT * FROM stock_counts WHERE id=? LIMIT 1 FOR UPDATE', [$countId]);
            if (!is_array($count)) {
                throw new \RuntimeException('Stock count was not found.');
            }
            if (($count['status'] ?? '') === 'posted') {
                if (self::actorLabel($actor) === (string)($count['created_by'] ?? '')) {
                    throw new \RuntimeException('The count creator cannot post their own count.');
                }
                $db->commit();
                return ['posted' => false, 'replayed' => true, 'count_id' => $countId, 'adjustments' => 0];
            }
            if (($count['status'] ?? '') !== 'approved') {
                throw new \RuntimeException('Stock count is not in an approved state.');
            }
            if (self::actorLabel($actor) === (string)($count['created_by'] ?? '')) {
                throw new \RuntimeException('The count creator cannot post their own count.');
            }
            $organizationId = (int)$count['organization_id'];
            $locationId = $count['location_id'] === null ? null : (int)$count['location_id'];
            if ($locationId !== null) {
                self::assertUsableLocation($locationId, $organizationId);
            }

            $lines = DB::fetchAll(
                'SELECT * FROM stock_count_lines WHERE count_id=? ORDER BY product_id ASC, id ASC FOR UPDATE',
                [$countId]
            ) ?: [];
            if ($lines === []) {
                throw new \RuntimeException('Stock count has no lines to post.');
            }

            $adjustments = 0;
            foreach ($lines as $line) {
                $productId = (int)$line['product_id'];
                $product = DB::fetchOne('SELECT id, organization_id FROM products WHERE id=? LIMIT 1 FOR UPDATE', [$productId]);
                if (!is_array($product) || (int)($product['organization_id'] ?? 0) !== $organizationId) {
                    throw new \RuntimeException('Counted product organization mismatch.');
                }
                [$currentBalance, $currentMaxId] = self::scopedSnapshot($productId, $locationId);
                if ($currentMaxId > (int)$line['snapshot_ledger_max_id']) {
                    throw new \RuntimeException('Stale stock count: movements after the snapshot require a fresh count.');
                }
                $counted = round((float)($line['counted_qty'] ?? 0), 2);
                $delta = round($counted - $currentBalance, 2);
                if ($delta === 0.0) {
                    continue;
                }
                LedgerMutationService::post(
                    $productId,
                    'ADJUST',
                    $delta,
                    'COUNT-' . $countId . '-' . (int)$line['id'],
                    'StockCounts',
                    (int)$line['id'],
                    'Cycle count adjustment.',
                    null,
                    false,
                    null,
                    null,
                    null,
                    null,
                    null,
                    null,
                    true,
                    $locationId,
                    $actor
                );
                $adjustments++;
            }

            DB::query(
                "UPDATE stock_counts SET status='posted', posted_by=?, posted_at=NOW() WHERE id=?",
                [self::actorLabel($actor), $countId]
            );
            if (!$db->commit()) {
                throw new \RuntimeException('Could not commit the stock count posting transaction.');
            }
            return ['posted' => true, 'replayed' => false, 'count_id' => $countId, 'adjustments' => $adjustments];
        } catch (\Throwable $e) {
            try {
                $db->rollback();
            } catch (\Throwable) {
            }
            throw $e;
        }
    }

    /**
     * Frozen expectation + watermark for one product/location scope,
     * read inside the caller's transaction (product lock held by caller
     * on the start/posting paths).
     *
     * @return array{0:float,1:int}
     */
    private static function scopedSnapshot(int $productId, ?int $locationId): array
    {
        $row = $locationId === null
            ? DB::fetchOne('SELECT COALESCE(SUM(qty_delta),0) AS balance, COALESCE(MAX(id),0) AS max_id FROM stock_ledger_entries WHERE product_id=? AND location_id IS NULL', [$productId])
            : DB::fetchOne('SELECT COALESCE(SUM(qty_delta),0) AS balance, COALESCE(MAX(id),0) AS max_id FROM stock_ledger_entries WHERE product_id=? AND location_id=?', [$productId, $locationId]);
        return [round((float)($row['balance'] ?? 0), 2), (int)($row['max_id'] ?? 0)];
    }

    private static function assertUsableLocation(int $locationId, int $organizationId): void
    {
        $location = DB::fetchOne('SELECT id, organization_id, is_active FROM stock_locations WHERE id=? LIMIT 1', [$locationId]);
        if (!is_array($location) || (int)($location['is_active'] ?? 0) !== 1) {
            throw new \RuntimeException('Stock location was not found or inactive.');
        }
        if ((int)($location['organization_id'] ?? 0) !== $organizationId) {
            throw new \RuntimeException('Stock location organization does not match the count organization.');
        }
    }

    /**
     * @param array<string,mixed> $actor
     */
    private static function assertActorInOrganization(array $actor, int $organizationId): void
    {
        if ((int)($actor['id'] ?? 0) <= 0) {
            throw new \RuntimeException('Stock counts require an authenticated actor.');
        }
        $scope = \Apps\Catalog\Services\ProductOrganizationScope::resolve(
            $organizationId,
            static fn (): array => $actor
        );
        $context = $scope['context'] ?? null;
        if (($scope['allowed'] ?? false) !== true
            || !$context instanceof \Apps\Platform\Services\OrganizationMembershipContext
            || $context->organizationId() !== $organizationId) {
            throw new \RuntimeException('Stock count organization scope denied.');
        }
    }

    /**
     * @param array<string,mixed> $actor
     */
    private static function actorLabel(array $actor): string
    {
        $label = trim((string)($actor['email'] ?? $actor['username'] ?? ''));
        return $label !== '' ? $label : ('user:' . (int)($actor['id'] ?? 0));
    }

    private static function nullIfBlank(string $value): ?string
    {
        $value = trim($value);
        return $value === '' ? null : $value;
    }
}
