<?php

declare(strict_types=1);

namespace Plugins\Ledger\Services;

use App\Core\DB;
use Plugins\Ledger\LedgerMaintenance;

/**
 * Slice-1 stock transfers (Pass 462): single-product documents moving
 * quantity between two locations of one organization through the
 * governed LedgerMutationService. Both legs post inside one caller
 * transaction under the product-row lock: OUT at the source under
 * (StockTransfers, transfer_id, OUT), IN at the destination under
 * (StockTransfers, transfer_id, IN) — replay of a posted transfer is a
 * no-op, and any leg failure rolls back both legs. Unlocated source
 * (from_location_id NULL) is the legacy put-away path; named → NULL and
 * same-location transfers are denied. Compensating reversal documents
 * live in the additive stock_transfer_reversals table and are created
 * only by reversePosted() (Passes 467-468), never by post().
 */
final class StockTransferService
{
    /**
     * @param array<string,mixed> $input product_id, qty, from_location_id (optional), to_location_id (required), reference_no (optional)
     * @param array<string,mixed> $actor authenticated actor row
     */
    public static function createDraft(array $input, array $actor): int
    {
        LedgerMaintenance::ensureSchema();

        $productId = (int)($input['product_id'] ?? 0);
        $qty = round((float)($input['qty'] ?? 0), 2);
        $fromRaw = trim((string)($input['from_location_id'] ?? ''));
        $fromLocationId = $fromRaw === '' ? null : (int)$fromRaw;
        $toLocationId = (int)($input['to_location_id'] ?? 0);
        if ($productId <= 0 || $qty <= 0) {
            throw new \InvalidArgumentException('Transfer product and positive quantity are required.');
        }
        if ($toLocationId <= 0) {
            throw new \InvalidArgumentException('Transfer destination location is required.');
        }
        if ($fromLocationId !== null && $fromLocationId <= 0) {
            throw new \InvalidArgumentException('Transfer source location is invalid.');
        }
        if ($fromLocationId === $toLocationId) {
            throw new \InvalidArgumentException('Transfer source and destination must differ.');
        }

        $product = DB::fetchOne('SELECT id, organization_id FROM products WHERE id=? LIMIT 1', [$productId]);
        if (!is_array($product)) {
            throw new \RuntimeException('Transfer product was not found.');
        }
        $organizationId = (int)($product['organization_id'] ?? 0);
        if ($organizationId <= 0) {
            throw new \RuntimeException('Stock transfers require an organization-owned product.');
        }
        self::assertActorInOrganization($actor, $organizationId);
        if ($fromLocationId !== null) {
            self::assertUsableLocation($fromLocationId, $organizationId);
        }
        self::assertUsableLocation($toLocationId, $organizationId);

        DB::query(
            'INSERT INTO stock_transfers (organization_id, product_id, from_location_id, to_location_id, qty, status, reference_no, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $organizationId,
                $productId,
                $fromLocationId,
                $toLocationId,
                $qty,
                'draft',
                self::nullIfBlank((string)($input['reference_no'] ?? '')),
                self::nullIfBlank((string)($actor['email'] ?? $actor['username'] ?? '')),
            ]
        );
        return (int)DB::conn()->insert_id;
    }

    /**
     * Post a draft transfer atomically (both legs or neither).
     *
     * @param array<string,mixed> $actor authenticated actor row
     * @return array{posted:bool,replayed:bool,transfer_id:int}
     */
    public static function post(int $transferId, array $actor): array
    {
        LedgerMaintenance::ensureSchema();

        if ($transferId <= 0) {
            throw new \InvalidArgumentException('Transfer identity is required.');
        }
        $discovered = DB::fetchOne('SELECT product_id FROM stock_transfers WHERE id=? LIMIT 1', [$transferId]);
        if (!is_array($discovered)) {
            throw new \RuntimeException('Stock transfer was not found.');
        }
        $productId = (int)$discovered['product_id'];

        $db = DB::conn();
        if (!$db->begin_transaction()) {
            throw new \RuntimeException('Could not begin the stock transfer transaction.');
        }
        try {
            $product = DB::fetchOne('SELECT id, organization_id FROM products WHERE id=? LIMIT 1 FOR UPDATE', [$productId]);
            if (!is_array($product)) {
                throw new \RuntimeException('Transfer product was not found.');
            }
            $transfer = DB::fetchOne('SELECT * FROM stock_transfers WHERE id=? LIMIT 1 FOR UPDATE', [$transferId]);
            if (!is_array($transfer)) {
                throw new \RuntimeException('Stock transfer was not found.');
            }
            $status = strtolower(trim((string)($transfer['status'] ?? '')));
            if ($status === 'posted') {
                $db->commit();
                return ['posted' => false, 'replayed' => true, 'transfer_id' => $transferId];
            }
            if ($status !== 'draft') {
                throw new \RuntimeException('Stock transfer is not in a draft state.');
            }

            $organizationId = (int)($transfer['organization_id'] ?? 0);
            if ((int)($product['organization_id'] ?? 0) !== $organizationId || $organizationId <= 0) {
                throw new \RuntimeException('Stock transfer organization does not match the product organization.');
            }
            self::assertActorInOrganization($actor, $organizationId);
            $fromLocationId = $transfer['from_location_id'] === null ? null : (int)$transfer['from_location_id'];
            $toLocationId = (int)$transfer['to_location_id'];
            if ($fromLocationId === $toLocationId) {
                throw new \RuntimeException('Transfer source and destination must differ.');
            }
            if ($fromLocationId !== null) {
                self::assertUsableLocation($fromLocationId, $organizationId);
            }
            self::assertUsableLocation($toLocationId, $organizationId);

            $qty = round((float)$transfer['qty'], 2);
            if ($qty <= 0) {
                throw new \RuntimeException('Transfer quantity must be positive.');
            }
            $sourceBalance = self::locationBalance($productId, $fromLocationId);
            if ($sourceBalance + 0.0001 < $qty) {
                throw new \RuntimeException('Insufficient stock at the source location.');
            }

            $referenceBase = trim((string)($transfer['reference_no'] ?? '')) !== ''
                ? trim((string)$transfer['reference_no'])
                : 'TR-' . $transferId;
            LedgerMutationService::post(
                $productId, 'OUT', -$qty, $referenceBase . '-OUT', 'StockTransfers', $transferId,
                'Stock transfer out.', null, false, null, null, null, null, null, null, true,
                $fromLocationId, $actor
            );
            LedgerMutationService::post(
                $productId, 'IN', $qty, $referenceBase . '-IN', 'StockTransfers', $transferId,
                'Stock transfer in.', null, false, null, null, null, null, null, null, true,
                $toLocationId, $actor
            );

            DB::query(
                "UPDATE stock_transfers SET status='posted', posted_by=?, posted_at=NOW() WHERE id=?",
                [self::nullIfBlank((string)($actor['email'] ?? $actor['username'] ?? '')), $transferId]
            );
            if (!$db->commit()) {
                throw new \RuntimeException('Could not commit the stock transfer transaction.');
            }
            return ['posted' => true, 'replayed' => false, 'transfer_id' => $transferId];
        } catch (\Throwable $e) {
            try {
                $db->rollback();
            } catch (\Throwable) {
            }
            throw $e;
        }
    }

    /**
     * Reverse a posted transfer with a compensating document (Pass 467):
     * locks product + original transfer, checks remaining reversible
     * quantity and destination sufficiency in-lock, then posts mirrored
     * legs under the reversal document's own (StockTransferReversals,
     * reversal_id, OUT|IN) identities in one transaction. The reversal
     * document lives in stock_transfer_reversals (Pass 468) so the
     * existing stock_transfers columns are never altered. Original legs are never
     * edited. Reversal-only handling permits locations deactivated since
     * the original posting and Unlocated (NULL) returns of put-aways;
     * normal placements keep the existing denials. Full quantity only.
     *
     * @param array<string,mixed> $actor authenticated actor row
     * @return array{posted:bool,replayed:bool,transfer_id:int,reversal_id:int|null}
     */
    public static function reversePosted(int $transferId, array $actor): array
    {
        LedgerMaintenance::ensureSchema();

        if ($transferId <= 0) {
            throw new \InvalidArgumentException('Transfer identity is required.');
        }
        $discovered = DB::fetchOne('SELECT product_id FROM stock_transfers WHERE id=? LIMIT 1', [$transferId]);
        if (!is_array($discovered)) {
            $reversalOnly = DB::fetchOne('SELECT id FROM stock_transfer_reversals WHERE id=? LIMIT 1', [$transferId]);
            if (is_array($reversalOnly)) {
                throw new \RuntimeException('A reversal transfer cannot be reversed.');
            }
            throw new \RuntimeException('Stock transfer was not found.');
        }
        $productId = (int)$discovered['product_id'];

        $db = DB::conn();
        if (!$db->begin_transaction()) {
            throw new \RuntimeException('Could not begin the stock transfer reversal transaction.');
        }
        try {
            $product = DB::fetchOne('SELECT id, organization_id FROM products WHERE id=? LIMIT 1 FOR UPDATE', [$productId]);
            if (!is_array($product)) {
                throw new \RuntimeException('Transfer product was not found.');
            }
            $original = DB::fetchOne('SELECT * FROM stock_transfers WHERE id=? LIMIT 1 FOR UPDATE', [$transferId]);
            if (!is_array($original)) {
                throw new \RuntimeException('Stock transfer was not found.');
            }
            $organizationId = (int)($original['organization_id'] ?? 0);
            if ((int)($product['organization_id'] ?? 0) !== $organizationId || $organizationId <= 0) {
                throw new \RuntimeException('Stock transfer organization does not match the product organization.');
            }
            self::assertActorInOrganization($actor, $organizationId);

            if (($original['reversal_of_id'] ?? null) !== null) {
                throw new \RuntimeException('A reversal transfer cannot be reversed.');
            }
            if (strtolower(trim((string)($original['status'] ?? ''))) !== 'posted') {
                throw new \RuntimeException('Only a posted stock transfer can be reversed.');
            }
            $existingReversal = DB::fetchOne(
                'SELECT id FROM stock_transfer_reversals WHERE transfer_id=? LIMIT 1 FOR UPDATE',
                [$transferId]
            );
            if (is_array($existingReversal)) {
                $db->commit();
                return ['posted' => false, 'replayed' => true, 'transfer_id' => $transferId, 'reversal_id' => (int)$existingReversal['id']];
            }

            $fromLocationId = $original['from_location_id'] === null ? null : (int)$original['from_location_id'];
            $toLocationId = (int)$original['to_location_id'];
            if ($fromLocationId === $toLocationId) {
                throw new \RuntimeException('Transfer source and destination must differ.');
            }
            self::assertReversalUsableLocation($toLocationId, $organizationId);
            if ($fromLocationId !== null) {
                self::assertReversalUsableLocation($fromLocationId, $organizationId);
            }

            $qty = round((float)$original['qty'], 2);
            if ($qty <= 0) {
                throw new \RuntimeException('Transfer quantity must be positive.');
            }
            $destinationBalance = self::locationBalance($productId, $toLocationId);
            if ($destinationBalance + 0.0001 < $qty) {
                throw new \RuntimeException('Insufficient stock at the original destination to reverse this transfer.');
            }

            $actorLabel = self::nullIfBlank((string)($actor['email'] ?? $actor['username'] ?? ''));
            $referenceBase = 'REV-' . $transferId;
            DB::query(
                'INSERT INTO stock_transfer_reversals (transfer_id, organization_id, product_id, from_location_id, to_location_id, qty, reference_no, created_by, posted_by, posted_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())',
                [$transferId, $organizationId, $productId, $toLocationId, $fromLocationId, $qty, $referenceBase, $actorLabel, $actorLabel]
            );
            $reversalId = (int)DB::conn()->insert_id;

            LedgerMutationService::post(
                $productId, 'OUT', -$qty, $referenceBase . '-OUT', 'StockTransferReversals', $reversalId,
                'Stock transfer reversal out (reverses transfer #' . $transferId . ').', null, false, null, null, null, null, null, null, true,
                $toLocationId, $actor, true
            );
            LedgerMutationService::post(
                $productId, 'IN', $qty, $referenceBase . '-IN', 'StockTransferReversals', $reversalId,
                'Stock transfer reversal in (reverses transfer #' . $transferId . ').', null, false, null, null, null, null, null, null, true,
                $fromLocationId, $actor, true
            );

            if (!$db->commit()) {
                throw new \RuntimeException('Could not commit the stock transfer reversal transaction.');
            }
            return ['posted' => true, 'replayed' => false, 'transfer_id' => $transferId, 'reversal_id' => $reversalId];
        } catch (\Throwable $e) {
            try {
                $db->rollback();
            } catch (\Throwable) {
            }
            throw $e;
        }
    }

    private static function locationBalance(int $productId, ?int $locationId): float
    {
        $row = $locationId === null
            ? DB::fetchOne('SELECT COALESCE(SUM(qty_delta),0) AS balance FROM stock_ledger_entries WHERE product_id=? AND location_id IS NULL', [$productId])
            : DB::fetchOne('SELECT COALESCE(SUM(qty_delta),0) AS balance FROM stock_ledger_entries WHERE product_id=? AND location_id=?', [$productId, $locationId]);
        return round((float)($row['balance'] ?? 0), 2);
    }

    /**
     * Reversal-only location check: the location must exist and belong to
     * the organization, but deactivation since the original posting does
     * not trap stock — compensating movements must be able to return.
     * Used solely by reversePosted; placements keep assertUsableLocation.
     */
    private static function assertReversalUsableLocation(int $locationId, int $organizationId): void
    {
        $location = DB::fetchOne('SELECT id, organization_id FROM stock_locations WHERE id=? LIMIT 1', [$locationId]);
        if (!is_array($location)) {
            throw new \RuntimeException('Stock location was not found.');
        }
        if ((int)($location['organization_id'] ?? 0) !== $organizationId) {
            throw new \RuntimeException('Stock location organization does not match the product organization.');
        }
    }

    private static function assertUsableLocation(int $locationId, int $organizationId): void
    {
        $location = DB::fetchOne('SELECT id, organization_id, is_active FROM stock_locations WHERE id=? LIMIT 1', [$locationId]);
        if (!is_array($location) || (int)($location['is_active'] ?? 0) !== 1) {
            throw new \RuntimeException('Stock location was not found or inactive.');
        }
        if ((int)($location['organization_id'] ?? 0) !== $organizationId) {
            throw new \RuntimeException('Stock location organization does not match the product organization.');
        }
    }

    /**
     * @param array<string,mixed> $actor
     */
    private static function assertActorInOrganization(array $actor, int $organizationId): void
    {
        if ((int)($actor['id'] ?? 0) <= 0) {
            throw new \RuntimeException('Stock transfers require an authenticated actor.');
        }
        $scope = \Apps\Catalog\Services\ProductOrganizationScope::resolve(
            $organizationId,
            static fn (): array => $actor
        );
        $context = $scope['context'] ?? null;
        if (($scope['allowed'] ?? false) !== true
            || !$context instanceof \Apps\Platform\Services\OrganizationMembershipContext
            || $context->organizationId() !== $organizationId) {
            throw new \RuntimeException('Stock transfer organization scope denied.');
        }
    }

    private static function nullIfBlank(string $value): ?string
    {
        $value = trim($value);
        return $value === '' ? null : $value;
    }
}
