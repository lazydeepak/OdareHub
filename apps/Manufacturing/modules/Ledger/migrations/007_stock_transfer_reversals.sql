-- Pass 468: compensating transfer-reversal documents (additive).
-- A reversal is its own document linked to the original transfer;
-- to_location_id is nullable from creation so put-away reversals can
-- return stock to the Unlocated bucket without altering the existing
-- stock_transfers column definitions. Legs post under
-- (StockTransferReversals, reversal_id, OUT|IN) identities.
CREATE TABLE IF NOT EXISTS stock_transfer_reversals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transfer_id INT NOT NULL,
    organization_id INT NOT NULL,
    product_id INT NOT NULL,
    from_location_id INT NOT NULL,
    to_location_id INT NULL,
    qty DECIMAL(14,2) NOT NULL DEFAULT 0,
    reference_no VARCHAR(120) NULL,
    created_by VARCHAR(190) NULL,
    posted_by VARCHAR(190) NULL,
    posted_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_stock_transfer_reversal_transfer (transfer_id),
    KEY idx_stock_transfer_reversals_org (organization_id),
    KEY idx_stock_transfer_reversals_product (product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
