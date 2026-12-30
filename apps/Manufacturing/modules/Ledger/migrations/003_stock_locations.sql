-- Pass 453/457 slice 1: additive warehouse location foundation.
-- Historical ledger rows keep location_id NULL (Unlocated legacy bucket);
-- product-level balances are unchanged by this migration.
CREATE TABLE IF NOT EXISTS stock_locations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    organization_id INT NOT NULL,
    code VARCHAR(60) NOT NULL,
    name VARCHAR(160) NOT NULL DEFAULT '',
    location_type ENUM('warehouse','zone','bin') NOT NULL DEFAULT 'bin',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_stock_location_code (organization_id, code),
    KEY idx_stock_locations_org (organization_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
ALTER TABLE stock_ledger_entries ADD COLUMN location_id INT NULL AFTER product_id;
ALTER TABLE stock_ledger_entries ADD INDEX idx_stock_ledger_product_location (product_id, location_id);
