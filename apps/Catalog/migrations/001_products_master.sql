-- Product Catalog-owned core table (Pass 231).
-- Ownership transfer: the Catalog App now owns the products master.
-- This consolidated CREATE matches the live schema produced by the
-- Manufacturing Products migrations 001-016 plus install-time column
-- additions (verified against the identified local target SHOW CREATE
-- TABLE). Physical table name and product IDs are preserved. The
-- Manufacturing Products installer remains compatible (additive
-- IF-MISSING column/index guards). Manufacturing-specific subordinate
-- tables (part_molds, mold revisions, part_machine_map,
-- part_material_map, BOM/routing, execution records) stay
-- Manufacturing-owned and are NOT created here.
-- Executed by the app migration runner on Catalog install (disposable-
-- qualified in the catalog-independence probe).

CREATE TABLE IF NOT EXISTS products (
    id INT NOT NULL AUTO_INCREMENT,
    organization_id INT DEFAULT NULL,
    parts_name VARCHAR(255) NOT NULL,
    parts_number VARCHAR(100) NOT NULL,
    model VARCHAR(190) DEFAULT NULL,
    producer VARCHAR(190) DEFAULT NULL,
    `lead` VARCHAR(120) DEFAULT NULL,
    cycle_time DECIMAL(10,2) DEFAULT NULL,
    qc_time_per_item DECIMAL(10,2) DEFAULT NULL,
    notes TEXT,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    supply_mode VARCHAR(40) NOT NULL DEFAULT 'in_house',
    fulfillment_mode VARCHAR(40) NOT NULL DEFAULT 'via_ipm',
    requires_ipm_qc TINYINT(1) NOT NULL DEFAULT 1,
    default_supplier VARCHAR(190) DEFAULT NULL,
    stocked_at_ipm TINYINT(1) NOT NULL DEFAULT 1,
    default_procurement_lead_days DECIMAL(10,2) DEFAULT NULL,
    default_supply_note TEXT,
    requires_assembly TINYINT(1) NOT NULL DEFAULT 0,
    requires_processing TINYINT(1) NOT NULL DEFAULT 1,
    dispatch_mode ENUM('internal','direct_supplier','hybrid') DEFAULT NULL,
    dispatch_as_is TINYINT(1) NOT NULL DEFAULT 0,
    activity_type ENUM('active','passive') NOT NULL DEFAULT 'active',
    essential_stock_qty DECIMAL(12,2) DEFAULT NULL,
    planning_window_days INT DEFAULT NULL,
    max_buffer_qty DECIMAL(12,2) DEFAULT NULL,
    safety_stock_qty DECIMAL(12,2) DEFAULT NULL,
    active_machine_id INT DEFAULT NULL,
    qty_per_case INT DEFAULT NULL,
    case_spec VARCHAR(190) DEFAULT NULL,
    case_type VARCHAR(120) DEFAULT NULL,
    default_case_number VARCHAR(120) DEFAULT NULL,
    cases_per_pallet INT DEFAULT NULL,
    created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    item_ref INT DEFAULT NULL,
    production_source ENUM('in_house','third_party') NOT NULL DEFAULT 'in_house',
    requires_qc TINYINT(1) NOT NULL DEFAULT 0,
    delivery_flow ENUM('company_to_destination','third_party_to_destination','third_party_to_company_to_destination') NOT NULL DEFAULT 'company_to_destination',
    PRIMARY KEY (id),
    UNIQUE KEY uniq_parts_number (parts_number),
    KEY idx_products_active (is_active),
    KEY idx_products_model (model),
    KEY idx_products_producer (producer),
    KEY idx_products_cycle_time (cycle_time),
    KEY idx_products_supply_mode (supply_mode),
    KEY idx_products_fulfillment_mode (fulfillment_mode),
    KEY idx_products_qc_time (qc_time_per_item),
    KEY idx_products_requires_assembly (requires_assembly),
    KEY idx_products_activity_type (activity_type),
    KEY idx_products_essential_stock_qty (essential_stock_qty),
    KEY idx_products_planning_window_days (planning_window_days),
    KEY idx_products_max_buffer_qty (max_buffer_qty),
    KEY idx_products_requires_processing (requires_processing),
    KEY idx_products_dispatch_mode (dispatch_mode),
    KEY idx_products_active_machine_id (active_machine_id),
    KEY idx_products_qty_per_case (qty_per_case),
    KEY idx_products_item_ref (item_ref),
    KEY idx_products_organization (organization_id),
    KEY idx_products_safety_stock_qty (safety_stock_qty),
    CONSTRAINT fk_products_organization FOREIGN KEY (organization_id) REFERENCES org_companies(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
