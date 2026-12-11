-- IPM-044A: additive Product-Machine eligibility ownership preparation.
-- Existing rows remain NULL/unresolved; no backfill or inferred ownership.
ALTER TABLE part_machine_map
    ADD COLUMN organization_id INT NULL AFTER id,
    ADD KEY idx_pmm_organization (organization_id),
    ADD CONSTRAINT fk_pmm_organization
        FOREIGN KEY (organization_id) REFERENCES org_companies(id)
        ON DELETE RESTRICT ON UPDATE CASCADE;
