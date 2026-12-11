-- IPM-044A: additive machine ownership preparation (D1 organization-owned).
-- Existing rows remain NULL/unresolved; no backfill or inferred ownership.
ALTER TABLE machines
    ADD COLUMN organization_id INT NULL AFTER id,
    ADD KEY idx_machines_organization (organization_id),
    ADD CONSTRAINT fk_machines_organization
        FOREIGN KEY (organization_id) REFERENCES org_companies(id)
        ON DELETE RESTRICT ON UPDATE CASCADE;
