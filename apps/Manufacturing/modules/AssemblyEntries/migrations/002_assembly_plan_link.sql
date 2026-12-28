-- AssemblyEntries: explicit production-plan link (Proposal A, Owner
-- approval OWNER-DEC-20261228T095030Z-01). Additive and nullable: rows
-- captured without an explicit admitted plan selection keep NULL and
-- their impact lane stays unknown. Qualified on disposable databases
-- only; persistent execution requires separate authorization.
ALTER TABLE mfg_assembly_entries
    ADD COLUMN production_plan_id INT NULL AFTER assembly_plan_id,
    ADD KEY idx_mfg_assembly_production_plan (production_plan_id);
