-- Pass 462 slice 1: single-product stock transfer documents.
-- Paired legs post through LedgerMutationService under stable
-- (StockTransfers, transfer_id, OUT|IN) source identities inside one
-- transaction; reversal documents are a separate later slice.
CREATE TABLE IF NOT EXISTS stock_transfers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    organization_id INT NOT NULL,
    product_id INT NOT NULL,
    from_location_id INT NULL,
    to_location_id INT NOT NULL,
    qty DECIMAL(14,2) NOT NULL DEFAULT 0,
    status ENUM('draft','posted','cancelled') NOT NULL DEFAULT 'draft',
    reference_no VARCHAR(120) NULL,
    reversal_of_id INT NULL,
    created_by VARCHAR(190) NULL,
    posted_by VARCHAR(190) NULL,
    posted_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_stock_transfers_org (organization_id),
    KEY idx_stock_transfers_product (product_id),
    KEY idx_stock_transfers_status (status),
    KEY idx_stock_transfers_from (from_location_id),
    KEY idx_stock_transfers_to (to_location_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
