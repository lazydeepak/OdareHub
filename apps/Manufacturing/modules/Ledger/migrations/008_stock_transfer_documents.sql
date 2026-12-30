-- Pass 488: multi-line stock transfer documents (additive, admin-only slice).
-- One header (shared organization/source/destination) with per-product
-- lines. Legs post per line under (StockTransferDocuments, line_id, OUT|IN)
-- identities because uniq_source has no product component. Existing
-- single-product stock_transfers tables are unchanged.
CREATE TABLE IF NOT EXISTS stock_transfer_documents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    organization_id INT NOT NULL,
    from_location_id INT NULL,
    to_location_id INT NOT NULL,
    status ENUM('draft','posted','cancelled') NOT NULL DEFAULT 'draft',
    reference_no VARCHAR(120) NULL,
    reversal_of_id INT NULL,
    created_by VARCHAR(190) NULL,
    posted_by VARCHAR(190) NULL,
    posted_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_stock_transfer_document_reversal (reversal_of_id),
    KEY idx_stock_transfer_documents_org (organization_id),
    KEY idx_stock_transfer_documents_status (status),
    KEY idx_stock_transfer_documents_from (from_location_id),
    KEY idx_stock_transfer_documents_to (to_location_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS stock_transfer_document_lines (
    id INT AUTO_INCREMENT PRIMARY KEY,
    document_id INT NOT NULL,
    product_id INT NOT NULL,
    qty DECIMAL(14,2) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_stock_transfer_document_line_product (document_id, product_id),
    KEY idx_stock_transfer_document_lines_document (document_id),
    KEY idx_stock_transfer_document_lines_product (product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
