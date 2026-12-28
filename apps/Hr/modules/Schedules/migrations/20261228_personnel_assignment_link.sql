-- Schedules: recorded personnel assignment link (Proposal B, Owner
-- approval OWNER-DEC-20261228T095030Z-01). Additive and nullable:
-- assignments captured without an explicit organization/machine/role
-- selection keep NULL and stay out of the recorded-assignment lane.
-- Qualified on disposable databases only; persistent execution
-- requires separate authorization. Production assignments remain
-- Manufacturing-owned (production_plans); these columns only record
-- which SBAIO assignment rows were made against an organization,
-- machine, and role.
ALTER TABLE sbaio_schedule_assignments
    ADD COLUMN organization_id INT NULL AFTER staff_id,
    ADD COLUMN machine_id INT NULL AFTER organization_id,
    ADD COLUMN assignment_role VARCHAR(40) NULL AFTER machine_id,
    ADD KEY idx_sbaio_assignment_org_machine_date (organization_id, machine_id, schedule_date);
