-- Leader authority A1-A2: controlled machine operational state and
-- append-only intervention evidence.
-- Existing rows keep 'unknown'; no state is inferred from status or is_active.
ALTER TABLE machines
    ADD COLUMN operational_state VARCHAR(20) NOT NULL DEFAULT 'unknown' AFTER status,
    ADD COLUMN operational_state_updated_at DATETIME NULL AFTER operational_state,
    ADD COLUMN operational_state_updated_by INT NULL AFTER operational_state_updated_at,
    ADD KEY idx_machines_operational_state (operational_state),
    ADD CONSTRAINT fk_machines_operational_state_by
        FOREIGN KEY (operational_state_updated_by) REFERENCES users(id)
        ON DELETE RESTRICT ON UPDATE CASCADE;

CREATE TABLE IF NOT EXISTS machine_interventions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    organization_id INT NULL,
    machine_id INT NOT NULL,
    reason_code VARCHAR(30) NOT NULL,
    intervention_state VARCHAR(20) NOT NULL DEFAULT 'open',
    prior_operational_state VARCHAR(20) NULL,
    note VARCHAR(255) NULL,
    opened_at DATETIME NOT NULL,
    opened_by_user_id INT NOT NULL,
    closed_at DATETIME NULL,
    closed_by_user_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_machine_interventions_machine_state (machine_id, intervention_state),
    KEY idx_machine_interventions_org_state (organization_id, intervention_state),
    CONSTRAINT fk_machine_interventions_machine
        FOREIGN KEY (machine_id) REFERENCES machines(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_machine_interventions_organization
        FOREIGN KEY (organization_id) REFERENCES org_companies(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_machine_interventions_opened_by
        FOREIGN KEY (opened_by_user_id) REFERENCES users(id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_machine_interventions_closed_by
        FOREIGN KEY (closed_by_user_id) REFERENCES users(id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
