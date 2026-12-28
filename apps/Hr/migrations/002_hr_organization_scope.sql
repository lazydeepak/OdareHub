-- HR organization isolation (Pass 239): additive, nullable engagement
-- organization on the person-owned workforce masters. NULL preserves
-- every historical row exactly (legacy unscoped); no backfill.
-- Rollback: drop the three FK constraints, three indexes and three
-- columns (reverse order). Schedules already carry organization_id
-- (Pass 209); the holiday calendar stays site-global by decision.

ALTER TABLE sbaio_staff
    ADD COLUMN organization_id INT NULL AFTER id,
    ADD KEY idx_sbaio_staff_organization (organization_id),
    ADD CONSTRAINT fk_sbaio_staff_organization
        FOREIGN KEY (organization_id) REFERENCES org_companies(id)
        ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE sbaio_attendance_daily
    ADD COLUMN organization_id INT NULL AFTER staff_id,
    ADD KEY idx_sbaio_attendance_organization (organization_id),
    ADD CONSTRAINT fk_sbaio_attendance_organization
        FOREIGN KEY (organization_id) REFERENCES org_companies(id)
        ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE sbaio_leave_requests
    ADD COLUMN organization_id INT NULL AFTER staff_id,
    ADD KEY idx_sbaio_leave_organization (organization_id),
    ADD CONSTRAINT fk_sbaio_leave_organization
        FOREIGN KEY (organization_id) REFERENCES org_companies(id)
        ON DELETE RESTRICT ON UPDATE CASCADE;
