-- Leader authority C1-C2: append-only disposition evidence for rejected quantities.
-- Exactly linked to one production entry; optional exact QC link; no derived metrics.
CREATE TABLE IF NOT EXISTS production_dispositions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    organization_id INT NULL,
    production_entry_id INT NOT NULL,
    qc_entry_id INT NULL,
    quantity DECIMAL(14,4) NOT NULL,
    disposition VARCHAR(20) NOT NULL,
    reason_code VARCHAR(40) NOT NULL,
    note VARCHAR(255) NULL,
    decided_by_user_id INT NOT NULL,
    decided_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_production_dispositions_entry (production_entry_id),
    KEY idx_production_dispositions_org (organization_id),
    CONSTRAINT fk_production_dispositions_entry
        FOREIGN KEY (production_entry_id) REFERENCES production_entries(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_production_dispositions_organization
        FOREIGN KEY (organization_id) REFERENCES org_companies(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_production_dispositions_qc
        FOREIGN KEY (qc_entry_id) REFERENCES qc_entries(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_production_dispositions_user
        FOREIGN KEY (decided_by_user_id) REFERENCES users(id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
