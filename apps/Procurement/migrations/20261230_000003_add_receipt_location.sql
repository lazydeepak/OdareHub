-- Pass 457/460: optional stock location on single-line receipts.
-- Additive only: existing receipts keep location_id NULL (Unlocated bucket)
-- and reversal resolves the original location from the posted ledger
-- movement, never from later receipt edits. No FK: stock_locations is
-- Manufacturing Ledger-owned; organization alignment is enforced by the
-- governed posting validation (LedgerMutationService::validateLocation).
ALTER TABLE procurement_receipts
    ADD COLUMN location_id INT NULL AFTER po_line_id,
    ADD KEY idx_procurement_receipts_location (location_id);
