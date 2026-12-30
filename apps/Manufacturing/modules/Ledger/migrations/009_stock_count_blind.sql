-- Pass 492: optional blind counting mode on stock counts (additive).
-- Existing counts default to visible (0) and are unchanged. Blind counts
-- hide expected quantities from the creator at every state and from
-- everyone before submission; the frozen snapshot itself is unchanged.
ALTER TABLE stock_counts ADD COLUMN is_blind TINYINT(1) NOT NULL DEFAULT 0 AFTER location_id;
