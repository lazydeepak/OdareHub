-- Pass 464 slice 1: physical stock cycle counts (Ledger-owned).
-- Expected quantities are frozen per line at count start together with
-- the scoped ledger max-id watermark; posting is rejected as stale when
-- any counted product/location moved after its snapshot. Historical
-- unlocated stock is counted in its own NULL-location bucket.
CREATE TABLE IF NOT EXISTS stock_counts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    organization_id INT NOT NULL,
    location_id INT NULL,
    status ENUM('draft','counting','review','approved','posted','cancelled') NOT NULL DEFAULT 'draft',
    reference_no VARCHAR(120) NULL,
    review_note VARCHAR(500) NULL,
    created_by VARCHAR(190) NULL,
    submitted_by VARCHAR(190) NULL,
    approved_by VARCHAR(190) NULL,
    posted_by VARCHAR(190) NULL,
    posted_at DATETIME NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_stock_counts_org (organization_id),
    KEY idx_stock_counts_status (status),
    KEY idx_stock_counts_location (location_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS stock_count_lines (
    id INT AUTO_INCREMENT PRIMARY KEY,
    count_id INT NOT NULL,
    product_id INT NOT NULL,
    expected_qty DECIMAL(14,2) NOT NULL DEFAULT 0,
    counted_qty DECIMAL(14,2) NULL,
    snapshot_ledger_max_id INT NOT NULL DEFAULT 0,
    notes TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_stock_count_line (count_id, product_id),
    KEY idx_stock_count_lines_count (count_id),
    KEY idx_stock_count_lines_product (product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
