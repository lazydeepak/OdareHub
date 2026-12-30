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

    /**
     * Multi-line transfer documents (Pass 488, admin-only slice): one
     * header (shared organization/source/destination) with per-product
     * lines. Posting locks distinct products in ascending ID order, then
     * the document, and posts per-line OUT/IN legs under
     * (StockTransferDocuments, line_id, OUT|IN) identities inside one
     * transaction — uniq_source has no product component, so identities
     * are per line, never per document. Reversal is full-document only
     * via a linked compensating document with its own lines.
     *
     * @param array<string,mixed> $input from_location_id (optional), to_location_id (required), reference_no (optional), lines: array<int,array{product_id:int,qty:float}>
     * @param array<string,mixed> $actor authenticated actor row
     */
    public static function createDocumentDraft(array $input, array $actor): int
    {
        LedgerMaintenance::ensureSchema();

        $fromRaw = trim((string)($input['from_location_id'] ?? ''));
        $fromLocationId = $fromRaw === '' ? null : (int)$fromRaw;
        $toLocationId = (int)($input['to_location_id'] ?? 0);
        if ($toLocationId <= 0) {
            throw new \InvalidArgumentException('Transfer destination location is required.');
        }
        if ($fromLocationId !== null && $fromLocationId <= 0) {
            throw new \InvalidArgumentException('Transfer source location is invalid.');
        }
        if ($fromLocationId === $toLocationId) {
            throw new \InvalidArgumentException('Transfer source and destination must differ.');
        }

        $rawLines = $input['lines'] ?? null;
        if (!is_array($rawLines) || $rawLines === []) {
            throw new \InvalidArgumentException('Transfer document requires at least one line.');
        }
        $lines = [];
        $seenProducts = [];
        foreach ($rawLines as $rawLine) {
            if (!is_array($rawLine)) {
                throw new \InvalidArgumentException('Transfer document line is invalid.');
            }
            $lineProductId = (int)($rawLine['product_id'] ?? 0);
            $lineQty = round((float)($rawLine['qty'] ?? 0), 2);
            if ($lineProductId <= 0 || $lineQty <= 0) {
                throw new \InvalidArgumentException('Transfer document lines require a product and positive quantity.');
            }
            if (isset($seenProducts[$lineProductId])) {
                throw new \InvalidArgumentException('Duplicate product in transfer document.');
            }
            $seenProducts[$lineProductId] = true;
            $lines[] = ['product_id' => $lineProductId, 'qty' => $lineQty];
        }

        $organizationId = null;
        foreach ($lines as $line) {
            $product = DB::fetchOne('SELECT id, organization_id FROM products WHERE id=? LIMIT 1', [$line['product_id']]);
            if (!is_array($product)) {
                throw new \RuntimeException('Transfer product was not found.');
            }
            $productOrganizationId = (int)($product['organization_id'] ?? 0);
            if ($productOrganizationId <= 0) {
                throw new \RuntimeException('Stock transfers require an organization-owned product.');
            }
            if ($organizationId === null) {
                $organizationId = $productOrganizationId;
            } elseif ($organizationId !== $productOrganizationId) {
                throw new \RuntimeException('Transfer document products must share one organization.');
            }
        }
        self::assertActorInOrganization($actor, $organizationId);
        if ($fromLocationId !== null) {
            self::assertUsableLocation($fromLocationId, $organizationId);
        }
        self::assertUsableLocation($toLocationId, $organizationId);

        $db = DB::conn();
        if (!$db->begin_transaction()) {
            throw new \RuntimeException('Could not begin the stock transfer document transaction.');
        }
        try {
            DB::query(
                'INSERT INTO stock_transfer_documents (organization_id, from_location_id, to_location_id, status, reference_no, created_by) VALUES (?, ?, ?, ?, ?, ?)',
                [$organizationId, $fromLocationId, $toLocationId, 'draft', self::nullIfBlank((string)($input['reference_no'] ?? '')), self::nullIfBlank((string)($actor['email'] ?? $actor['username'] ?? ''))]
            );
            $documentId = (int)DB::conn()->insert_id;
            foreach ($lines as $line) {
                DB::query(
                    'INSERT INTO stock_transfer_document_lines (document_id, product_id, qty) VALUES (?, ?, ?)',
                    [$documentId, $line['product_id'], $line['qty']]
                );
            }
            if (!$db->commit()) {
                throw new \RuntimeException('Could not commit the stock transfer document transaction.');
            }
            return $documentId;
        } catch (\Throwable $e) {
            try {
                $db->rollback();
            } catch (\Throwable) {
            }
            throw $e;
        }
    }

    /**
     * Post a multi-line document atomically (all lines or none).
     *
     * @param array<string,mixed> $actor authenticated actor row
     * @return array{posted:bool,replayed:bool,document_id:int,lines:int}
     */
    public static function postDocument(int $documentId, array $actor): array
    {
        LedgerMaintenance::ensureSchema();

        if ($documentId <= 0) {
            throw new \InvalidArgumentException('Transfer document identity is required.');
        }
        $discovered = DB::fetchAll('SELECT product_id FROM stock_transfer_document_lines WHERE document_id=? ORDER BY product_id ASC', [$documentId]) ?: [];
        $productIds = [];
        foreach ($discovered as $row) {
            $productIds[(int)$row['product_id']] = true;
        }
        $productIds = array_keys($productIds);
        sort($productIds, SORT_NUMERIC);

        $db = DB::conn();
        if (!$db->begin_transaction()) {
            throw new \RuntimeException('Could not begin the stock transfer document posting transaction.');
        }
        try {
            $lockedProducts = [];
            foreach ($productIds as $productId) {
                $lockedProduct = DB::fetchOne('SELECT id, organization_id FROM products WHERE id=? LIMIT 1 FOR UPDATE', [$productId]);
                if (!is_array($lockedProduct)) {
                    throw new \RuntimeException('Transfer product was not found.');
                }
                $lockedProducts[$productId] = $lockedProduct;
            }
            $document = DB::fetchOne('SELECT * FROM stock_transfer_documents WHERE id=? LIMIT 1 FOR UPDATE', [$documentId]);
            if (!is_array($document)) {
                throw new \RuntimeException('Stock transfer document was not found.');
            }
            $lines = DB::fetchAll('SELECT * FROM stock_transfer_document_lines WHERE document_id=? ORDER BY id ASC FOR UPDATE', [$documentId]) ?: [];
            if ($lines === []) {
                throw new \RuntimeException('Stock transfer document has no lines.');
            }
            // Replay authorization (Pass 489): organization membership is
            // validated before any posted-replay return, so a foreign actor
            // cannot probe document state through this service.
            $documentOrganizationId = (int)($document['organization_id'] ?? 0);
            if ($documentOrganizationId <= 0) {
                throw new \RuntimeException('Stock transfer document organization is invalid.');
            }
            self::assertActorInOrganization($actor, $documentOrganizationId);
            $status = strtolower(trim((string)($document['status'] ?? '')));
            if ($status === 'posted') {
                $db->commit();
                return ['posted' => false, 'replayed' => true, 'document_id' => $documentId, 'lines' => count($lines)];
            }
            if ($status !== 'draft') {
                throw new \RuntimeException('Stock transfer document is not in a draft state.');
            }
            [$organizationId, $fromLocationId, $toLocationId] = self::validatedDocumentContext($document, $lockedProducts, $actor, false);
            foreach ($lines as $line) {
                $lineProductId = (int)$line['product_id'];
                $lineQty = round((float)$line['qty'], 2);
                if ($lineQty <= 0) {
                    throw new \RuntimeException('Transfer document line quantity must be positive.');
                }
                if (self::locationBalance($lineProductId, $fromLocationId) + 0.0001 < $lineQty) {
                    throw new \RuntimeException('Insufficient stock at the source location.');
                }
            }
            self::postDocumentLegs($document, $lines, $fromLocationId, $toLocationId, $actor, false);
            DB::query(
                "UPDATE stock_transfer_documents SET status='posted', posted_by=?, posted_at=NOW() WHERE id=?",
                [self::nullIfBlank((string)($actor['email'] ?? $actor['username'] ?? '')), $documentId]
            );
            if (!$db->commit()) {
                throw new \RuntimeException('Could not commit the stock transfer document posting transaction.');
            }
            return ['posted' => true, 'replayed' => false, 'document_id' => $documentId, 'lines' => count($lines)];
        } catch (\Throwable $e) {
            try {
                $db->rollback();
            } catch (\Throwable) {
            }
            throw $e;
        }
    }

    /**
     * Reverse a posted multi-line document in full via a compensating
     * document (distinct per-line identities; originals never edited).
     *
     * @param array<string,mixed> $actor authenticated actor row
     * @return array{posted:bool,replayed:bool,document_id:int,reversal_id:int|null}
     */
    public static function reverseDocument(int $documentId, array $actor): array
    {
        LedgerMaintenance::ensureSchema();

        if ($documentId <= 0) {
            throw new \InvalidArgumentException('Transfer document identity is required.');
        }
        $reversalOnly = DB::fetchOne('SELECT id FROM stock_transfer_documents WHERE reversal_of_id=? LIMIT 1', [$documentId]);
        $discovered = DB::fetchAll('SELECT product_id FROM stock_transfer_document_lines WHERE document_id=? ORDER BY product_id ASC', [$documentId]) ?: [];
        $productIds = [];
        foreach ($discovered as $row) {
            $productIds[(int)$row['product_id']] = true;
        }
        $productIds = array_keys($productIds);
        sort($productIds, SORT_NUMERIC);

        $db = DB::conn();
        if (!$db->begin_transaction()) {
            throw new \RuntimeException('Could not begin the stock transfer document reversal transaction.');
        }
        try {
            $lockedProducts = [];
            foreach ($productIds as $productId) {
                $lockedProduct = DB::fetchOne('SELECT id, organization_id FROM products WHERE id=? LIMIT 1 FOR UPDATE', [$productId]);
                if (!is_array($lockedProduct)) {
                    throw new \RuntimeException('Transfer product was not found.');
                }
                $lockedProducts[$productId] = $lockedProduct;
            }
            $original = DB::fetchOne('SELECT * FROM stock_transfer_documents WHERE id=? LIMIT 1 FOR UPDATE', [$documentId]);
            if (!is_array($original)) {
                if (is_array($reversalOnly)) {
                    throw new \RuntimeException('A reversal transfer document cannot be reversed.');
                }
                throw new \RuntimeException('Stock transfer document was not found.');
            }
            $organizationId = (int)($original['organization_id'] ?? 0);
            if ($organizationId <= 0) {
                throw new \RuntimeException('Stock transfer document organization is invalid.');
            }
            self::assertActorInOrganization($actor, $organizationId);
            if (($original['reversal_of_id'] ?? null) !== null) {
                throw new \RuntimeException('A reversal transfer document cannot be reversed.');
            }
            if (strtolower(trim((string)($original['status'] ?? ''))) !== 'posted') {
                throw new \RuntimeException('Only a posted stock transfer document can be reversed.');
            }
            $existingReversal = DB::fetchOne('SELECT id FROM stock_transfer_documents WHERE reversal_of_id=? LIMIT 1 FOR UPDATE', [$documentId]);
            if (is_array($existingReversal)) {
                $db->commit();
                return ['posted' => false, 'replayed' => true, 'document_id' => $documentId, 'reversal_id' => (int)$existingReversal['id']];
            }
            $lines = DB::fetchAll('SELECT * FROM stock_transfer_document_lines WHERE document_id=? ORDER BY id ASC FOR UPDATE', [$documentId]) ?: [];
            if ($lines === []) {
                throw new \RuntimeException('Stock transfer document has no lines.');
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
            foreach ($lines as $line) {
                $lockedProduct = $lockedProducts[(int)$line['product_id']] ?? null;
                if (!is_array($lockedProduct) || (int)($lockedProduct['organization_id'] ?? 0) !== $organizationId) {
                    throw new \RuntimeException('Stock transfer document organization does not match the product organization.');
                }
                $lineQty = round((float)$line['qty'], 2);
                if ($lineQty <= 0) {
                    throw new \RuntimeException('Transfer document line quantity must be positive.');
                }
                if (self::locationBalance((int)$line['product_id'], $toLocationId) + 0.0001 < $lineQty) {
                    throw new \RuntimeException('Insufficient stock at the original destination to reverse this transfer.');
                }
            }

            $actorLabel = self::nullIfBlank((string)($actor['email'] ?? $actor['username'] ?? ''));
            $referenceBase = 'REV-DOC-' . $documentId;
            // Keep the ORIGINAL endpoints on the reversal header (Pass 489):
            // to_location_id is NOT NULL, so a NULL-source put-away cannot
            // store swapped endpoints. reversal_of_id identifies the
            // compensating document and postDocumentLegs() below posts the
            // legs in reverse direction (OUT at original destination, IN
            // at original source).
            DB::query(
                'INSERT INTO stock_transfer_documents (organization_id, from_location_id, to_location_id, status, reference_no, reversal_of_id, created_by, posted_by, posted_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())',
                [$organizationId, $fromLocationId, $toLocationId, 'posted', $referenceBase, $documentId, $actorLabel, $actorLabel]
            );
            $reversalId = (int)DB::conn()->insert_id;
            $reversalLines = [];
            foreach ($lines as $line) {
                DB::query(
                    'INSERT INTO stock_transfer_document_lines (document_id, product_id, qty) VALUES (?, ?, ?)',
                    [$reversalId, (int)$line['product_id'], round((float)$line['qty'], 2)]
                );
                $reversalLines[] = ['id' => (int)DB::conn()->insert_id, 'product_id' => (int)$line['product_id'], 'qty' => round((float)$line['qty'], 2)];
            }
            $reversalDocument = $original;
            $reversalDocument['reference_no'] = $referenceBase;
            self::postDocumentLegs($reversalDocument, $reversalLines, $toLocationId, $fromLocationId, $actor, true);
            if (!$db->commit()) {
                throw new \RuntimeException('Could not commit the stock transfer document reversal transaction.');
            }
            return ['posted' => true, 'replayed' => false, 'document_id' => $documentId, 'reversal_id' => $reversalId];
        } catch (\Throwable $e) {
            try {
                $db->rollback();
            } catch (\Throwable) {
            }
            throw $e;
        }
    }

    /**
     * Document-level posting context validation against locked products.
     *
     * @param array<string,mixed> $document
     * @param array<int,array<string,mixed>> $lockedProducts
     * @param array<string,mixed> $actor
     * @return array{0:int,1:int|null,2:int}
     */
    private static function validatedDocumentContext(array $document, array $lockedProducts, array $actor, bool $allowInactiveLocations): array
    {
        $organizationId = (int)($document['organization_id'] ?? 0);
        if ($organizationId <= 0) {
            throw new \RuntimeException('Stock transfer document organization is invalid.');
        }
        foreach ($lockedProducts as $lockedProduct) {
            if ((int)($lockedProduct['organization_id'] ?? 0) !== $organizationId) {
                throw new \RuntimeException('Stock transfer document organization does not match the product organization.');
            }
        }
        self::assertActorInOrganization($actor, $organizationId);
        $fromLocationId = $document['from_location_id'] === null ? null : (int)$document['from_location_id'];
        $toLocationId = (int)$document['to_location_id'];
        if ($fromLocationId === $toLocationId) {
            throw new \RuntimeException('Transfer source and destination must differ.');
        }
        if ($allowInactiveLocations) {
            self::assertReversalUsableLocation($toLocationId, $organizationId);
            if ($fromLocationId !== null) {
                self::assertReversalUsableLocation($fromLocationId, $organizationId);
            }
        } else {
            if ($fromLocationId !== null) {
                self::assertUsableLocation($fromLocationId, $organizationId);
            }
            self::assertUsableLocation($toLocationId, $organizationId);
        }
        return [$organizationId, $fromLocationId, $toLocationId];
    }

    /**
     * Post OUT/IN leg pairs for every line (caller transaction/locks held).
     *
     * @param array<string,mixed> $document
     * @param array<int,array<string,mixed>> $lines
     * @param array<string,mixed> $actor
     */
    private static function postDocumentLegs(array $document, array $lines, ?int $fromLocationId, ?int $toLocationId, array $actor, bool $allowInactiveLocation): void
    {
        $documentId = (int)($document['id'] ?? 0);
        $referenceBase = trim((string)($document['reference_no'] ?? '')) !== ''
            ? trim((string)$document['reference_no'])
            : 'TD-' . $documentId;
        foreach ($lines as $line) {
            $lineId = (int)$line['id'];
            $lineProductId = (int)$line['product_id'];
            $lineQty = round((float)$line['qty'], 2);
            LedgerMutationService::post(
                $lineProductId, 'OUT', -$lineQty, $referenceBase . '-L' . $lineId . '-OUT', 'StockTransferDocuments', $lineId,
                'Stock transfer document out.', null, false, null, null, null, null, null, null, true,
                $fromLocationId, $actor, $allowInactiveLocation
            );
            LedgerMutationService::post(
                $lineProductId, 'IN', $lineQty, $referenceBase . '-L' . $lineId . '-IN', 'StockTransferDocuments', $lineId,
                'Stock transfer document in.', null, false, null, null, null, null, null, null, true,
                $toLocationId, $actor, $allowInactiveLocation
            );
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
